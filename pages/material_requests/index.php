<?php
$pageTitle = 'Lập phiếu yêu cầu nhận nguyên liệu';

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
require_once __DIR__ . '/../../includes/material_allocation_helpers.php';

requirePageAccess('material_requests');

$currentUser = currentUser();
$pdo = Database::getConnection();
$canApprove = hasRole(ROLE_MANAGER);
$isWorkshop = hasRole(ROLE_WORKSHOP);
$workshopId = (int) ($currentUser['workshop_id'] ?? 0);
$canCreate = $isWorkshop && $workshopId > 0;
$workshopParams = $isWorkshop ? ['workshop_id' => $workshopId] : [];
$planScope = $isWorkshop ? ' AND pp.workshop_id = :workshop_id' : '';
$requestScope = $isWorkshop
    ? ' AND pp.workshop_id = :workshop_id
        AND (mr.workshop_id IS NULL OR mr.workshop_id = pp.workshop_id)'
    : '';

$plans = [];
$materialsByPlan = [];
$requests = [];
$selectedRequestId = null;
$selectedRequest = null;
$selectedRequestItems = [];
$selectedRequestHistory = [];
$selectedRequestError = null;
$warehouses = [];
$error = null;
$flashType = null;
$flashText = null;

if (array_key_exists('request_id', $_GET)) {
    $selectedRequestId = filter_var(
        $_GET['request_id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($selectedRequestId === false) {
        $selectedRequestId = null;
        $selectedRequestError = 'Mã phiếu yêu cầu không hợp lệ.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Không kết nối được MySQL.');
        }

        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException(
                'Phiên làm việc không hợp lệ. Hãy tải lại trang.'
            );
        }

        if (!$canApprove) {
            throw new DomainException(
                'Chỉ Quản lý kho mới được duyệt yêu cầu nguyên liệu.'
            );
        }

        $action = is_string($_POST['action'] ?? null)
            ? $_POST['action'] : '';

        $requestId = filter_var(
            $_POST['request_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (
            !in_array($action, ['approve', 'reject'], true)
            || $requestId === false
        ) {
            throw new DomainException(
                'Thao tác hoặc mã yêu cầu không hợp lệ.'
            );
        }

        $pdo->beginTransaction();

        $requestQuery = $pdo->prepare(
            'SELECT id, request_code, status
             FROM material_requests
             WHERE id = :id
             FOR UPDATE'
        );

        $requestQuery->execute(['id' => $requestId]);
        $request = $requestQuery->fetch();

        if (
            $request === false
            || (
                $request['status'] !== 'PENDING'
                && !(
                    $action === 'approve'
                    && $request['status'] === 'APPROVED'
                )
            )
        ) {
            throw new DomainException(
                'Yêu cầu không còn ở trạng thái có thể xử lý.'
            );
        }

        $userId = (int) currentUser()['id'];

        if ($action === 'approve') {
            $warehouseId = filter_var(
                $_POST['warehouse_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($warehouseId === false) {
                throw new DomainException(
                    'Vui lòng chọn kho nguyên liệu.'
                );
            }

            $warehouseQuery = $pdo->prepare(
                "SELECT id, code, status, is_audit_locked
                 FROM warehouses
                 WHERE id = :id
                   AND type = 'RAW_MATERIAL'
                 FOR UPDATE"
            );

            $warehouseQuery->execute([
                'id' => $warehouseId
            ]);

            $warehouse = $warehouseQuery->fetch();

            if (
                $warehouse === false
                || $warehouse['status'] !== 'ACTIVE'
                || (int) $warehouse['is_audit_locked'] === 1
            ) {
                throw new DomainException(
                    'Kho nguyên liệu không hoạt động hoặc đang khóa kiểm kê.'
                );
            }

            $oldIssues = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM stock_issues
                 WHERE reference_doc = ?
                   AND issue_type = 'TO_WORKSHOP'
                   AND defective_return_id IS NULL
                   AND status IN (
                       'WAITING_APPROVAL',
                       'APPROVED',
                       'ISSUED'
                   )"
            );

            $oldIssues->execute([
                $request['request_code']
            ]);

            if ((int) $oldIssues->fetchColumn() > 0) {
                throw new DomainException(
                    'Yêu cầu đã có phiếu xuất. Không thể đổi kho khi còn phiếu đang chờ hoặc đã xuất.'
                );
            }

            $requirements = materialRequestRemaining(
                $pdo,
                $requestId,
                $request['request_code']
            );

            materialAssertWarehouseStock(
                $pdo,
                $warehouseId,
                $requestId,
                $requirements
            );

            $pdo->prepare(
                "UPDATE material_requests
                 SET status = 'APPROVED',
                     approved_warehouse_id = :warehouse_id,
                     approved_by = :user_id,
                     approved_at = NOW(),
                     rejection_reason = NULL
                 WHERE id = :id
                   AND status IN ('PENDING', 'APPROVED')"
            )->execute([
                'warehouse_id' => $warehouseId,
                'user_id' => $userId,
                'id' => $requestId
            ]);

            logStatusHistory(
                $pdo,
                'MATERIAL_REQUEST',
                $request['request_code'],
                $request['status'],
                'APPROVED',
                'Kho'
            );

            logAudit(
                $pdo,
                'APPROVE',
                'MATERIAL_REQUEST',
                (string) $requestId,
                [
                    'code' => $request['request_code'],
                    'warehouse_id' => $warehouseId
                ]
            );

            $flashType = 'success';

            $flashText = 'Đã duyệt yêu cầu '
                . $request['request_code']
                . ' và chỉ định kho '
                . $warehouse['code']
                . '.';

        } else {
            $reason = trim(
                is_string($_POST['reason'] ?? null)
                    ? $_POST['reason'] : ''
            );

            if (
                $reason === ''
                || mb_strlen($reason, 'UTF-8') > 500
            ) {
                throw new DomainException(
                    'Cần nhập lý do từ chối (tối đa 500 ký tự).'
                );
            }

            $pdo->prepare(
                "UPDATE material_requests
                 SET status = 'REJECTED',
                     rejection_reason = :reason,
                     approved_by = :user_id,
                     approved_at = NOW()
                 WHERE id = :id
                   AND status = 'PENDING'"
            )->execute([
                'reason' => $reason,
                'user_id' => $userId,
                'id' => $requestId
            ]);

            logStatusHistory(
                $pdo,
                'MATERIAL_REQUEST',
                $request['request_code'],
                'PENDING',
                'REJECTED',
                'Kho',
                $reason
            );

            logAudit(
                $pdo,
                'REJECT',
                'MATERIAL_REQUEST',
                (string) $requestId,
                ['reason' => $reason]
            );

            $flashType = 'success';
            $flashText = 'Đã từ chối yêu cầu '
                . $request['request_code'] . '.';
        }

        $pdo->commit();

    } catch (DomainException $e) {

        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $flashType = 'warning';
        $flashText = $e->getMessage();

    } catch (Throwable $e) {

        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            '[MATERIAL_REQUEST_REVIEW] ' . $e->getMessage()
        );

        $flashType = 'danger';
        $flashText = 'Không thể cập nhật yêu cầu nguyên liệu do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {
        setFlashMessage($flashType, $flashText);

        header(
            'Location: ' . BASE_URL . '/pages/material_requests/'
        );

        exit;
    }
}

try {
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Không kết nối được MySQL.');
    }

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Danh sách kế hoạch sản xuất chưa có yêu cầu đang hiệu lực.
    $stmt = $pdo->prepare("
        SELECT
            pp.id,
            pp.plan_code,
            pp.product_id,
            p.sku AS product_sku,
            p.name AS product_name,
            p.unit AS product_unit,
            pp.planned_quantity AS quantity,
            pp.start_date,
            pp.end_date,
            pp.status,
            pp.notes AS note
        FROM production_plans pp
        JOIN products p ON p.id = pp.product_id
        WHERE pp.status = 'PLANNED'
          AND NOT EXISTS (
              SELECT 1
              FROM material_requests mr
              WHERE mr.production_plan_id = pp.id
                AND mr.status IN (
                    'PENDING',
                    'APPROVED',
                    'FULFILLED'
                )
          )
        $planScope
        ORDER BY pp.id DESC
    ");
    $stmt->execute($workshopParams);

    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Danh sách nguyên liệu theo BOM.
    $stmt = $pdo->prepare("
        SELECT
            pp.id AS plan_id,
            b.material_id,
            m.sku AS material_sku,
            m.name AS material_name,
            m.unit,
            b.quantity_per_unit,
            (
                CEIL(pp.planned_quantity * b.quantity_per_unit)
            ) AS quantity_required
        FROM production_plans pp
        JOIN production_bom b
            ON b.product_id = pp.product_id
        JOIN products m
            ON m.id = b.material_id
           AND m.type = 'RAW_MATERIAL'

        WHERE pp.status = 'PLANNED'
        $planScope
        ORDER BY pp.id DESC, b.material_id
    ");
    $stmt->execute($workshopParams);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $materialsByPlan[(string) $item['plan_id']][] = $item;
    }

    // Chi quan ly kho can kiem tra ton de dieu phoi.
    $stockOverview = $canApprove
        ? materialStockOverview($pdo)
        : [];

    // Danh sách phiếu yêu cầu nguyên liệu.
    $requestsQuery = $pdo->prepare(
        'SELECT
            mr.id,
            mr.request_code,
            mr.status,
            mr.approved_warehouse_id,
            mr.needed_date,
            mr.priority,
            mr.note,
            mr.rejection_reason,
            mr.created_at,
            pp.plan_code,
            pp.planned_quantity,
            p.sku,
            p.name AS product_name,
            w.code AS warehouse_code,
            workshop.workshop_name,
            u.fullname AS requester
         FROM material_requests mr
         JOIN production_plans pp
            ON pp.id = mr.production_plan_id
         JOIN products p
            ON p.id = pp.product_id
         LEFT JOIN warehouses w
            ON w.id = mr.approved_warehouse_id
         LEFT JOIN workshops workshop
            ON workshop.id = COALESCE(mr.workshop_id, pp.workshop_id)
         LEFT JOIN users u
            ON u.id = CAST(mr.created_by AS UNSIGNED)
         WHERE 1 = 1' . $requestScope . '
         ORDER BY mr.id DESC
         LIMIT 100'
    );
    $requestsQuery->execute($workshopParams);
    $requests = $requestsQuery->fetchAll(PDO::FETCH_ASSOC);

    $dateShortages = [];
    $dateCanReassign = [];

    if ($canApprove) {

        foreach ($requests as $requestRow) {

            if ($requestRow['status'] !== 'APPROVED') {
                continue;
            }

            $rid = (int)$requestRow['id'];
            $wid = (int)$requestRow['approved_warehouse_id'];

            if ($wid <= 0) {
                continue;
            }

            $needed = materialRequestRemaining(
                $pdo,
                $rid,
                $requestRow['request_code']
            );

            $available = materialWarehouseAvailability(
                $pdo,
                $wid,
                $rid,
                true
            );

            foreach ($needed as $pid => $qty) {

                if (($available[$pid] ?? 0) + 0.0005 < $qty) {
                    $dateShortages[$rid] = true;
                    break;
                }
            }

            if (empty($dateShortages[$rid])) {
                continue;
            }

            $existingIssue = $pdo->prepare("
                SELECT COUNT(*)
                FROM stock_issues
                WHERE reference_doc = ?
                  AND issue_type = 'TO_WORKSHOP'
                  AND defective_return_id IS NULL
                  AND status IN (
                      'DRAFT',
                      'WAITING_APPROVAL',
                      'APPROVED',
                      'ISSUED'
                  )
            ");

            $existingIssue->execute([
                $requestRow['request_code']
            ]);

            $dateCanReassign[$rid] =
                (int)$existingIssue->fetchColumn() === 0;
        }
    }


    // Xem chi tiết phiếu.
    if ($selectedRequestId !== null) {

        $selectedRequestQuery = $pdo->prepare(
            'SELECT
                mr.id,
                mr.request_code,
                mr.status,
                mr.needed_date,
                mr.priority,
                mr.note,
                mr.rejection_reason,
                mr.created_at,
                mr.approved_at,
                pp.plan_code,
                pp.status AS plan_status,
                pp.planned_quantity,
                p.sku,
                p.name AS product_name,
                p.unit AS product_unit,
                w.code AS warehouse_code,
                workshop.workshop_name,
                creator.fullname AS requester,
                requester_role.name AS requester_role_name,
                approver.fullname AS approver
             FROM material_requests mr
             JOIN production_plans pp
                ON pp.id = mr.production_plan_id
             JOIN products p
                ON p.id = pp.product_id
             LEFT JOIN warehouses w
                ON w.id = mr.approved_warehouse_id
             LEFT JOIN workshops workshop
                ON workshop.id = COALESCE(mr.workshop_id, pp.workshop_id)
             LEFT JOIN users creator
                ON creator.id = mr.created_by
             LEFT JOIN roles requester_role
                ON requester_role.id = creator.role_id
             LEFT JOIN users approver
                ON approver.id = mr.approved_by
             WHERE mr.id = :id' . $requestScope
        );

        $selectedRequestQuery->execute([
            'id' => $selectedRequestId
        ] + $workshopParams);

        $selectedRequest = $selectedRequestQuery->fetch(
            PDO::FETCH_ASSOC
        );

        if ($selectedRequest === false) {

            $selectedRequest = null;
            $selectedRequestError = 'Không tìm thấy phiếu yêu cầu.';

        } else {

            $itemsQuery = $pdo->prepare(
                'SELECT
                    p.sku,
                    p.name AS material_name,
                    mri.material_id,
                    mri.requested_quantity,
                    mri.quantity_per_unit,
                    mri.unit
                 FROM material_request_items mri
                 JOIN products p
                    ON p.id = mri.material_id
                 WHERE mri.request_id = :request_id
                 ORDER BY p.sku'
            );

            $itemsQuery->execute([
                'request_id' => $selectedRequestId
            ]);

            $selectedRequestItems = $itemsQuery->fetchAll(
                PDO::FETCH_ASSOC
            );

            $historyQuery = $pdo->prepare(
                'SELECT
                    h.old_status,
                    h.new_status,
                    h.department,
                    h.reason,
                    h.changed_at,
                    u.fullname AS changed_by
                 FROM request_status_history h
                 LEFT JOIN users u
                    ON u.id = h.changed_by
                 WHERE h.doc_type = :doc_type
                   AND h.doc_code = :doc_code
                 ORDER BY h.changed_at, h.id'
            );

            $historyQuery->execute([
                'doc_type' => 'MATERIAL_REQUEST',
                'doc_code' => $selectedRequest['request_code']
            ]);

            $selectedRequestHistory = $historyQuery->fetchAll(
                PDO::FETCH_ASSOC
            );
        }
    }

    // Chỉ lấy kho nguyên liệu hoạt động và không bị khóa kiểm kê.
    if ($canApprove) {

        $warehouses = $pdo->query(
            "SELECT id, code, name
             FROM warehouses
             WHERE type = 'RAW_MATERIAL'
               AND status = 'ACTIVE'
               AND is_audit_locked = 0
             ORDER BY code"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (Throwable $e) {

    error_log(
        '[MATERIAL_REQUEST_PAGE] ' . $e->getMessage()
    );

    $error = 'Không thể tải dữ liệu KHSX. Kiểm tra database.';

    $selectedRequest = null;
    $selectedRequestItems = [];
    $selectedRequestHistory = [];
}

$jsonFlags = JSON_UNESCAPED_UNICODE
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT;

$plansJson = json_encode($plans, $jsonFlags) ?: '[]';

$materialsJson = json_encode(
    $materialsByPlan,
    $jsonFlags
) ?: '{}';

$requestStatusLabels = [
    'PENDING' => 'Chờ xử lý',
    'APPROVED' => 'Đã duyệt',
    'REJECTED' => 'Từ chối',
    'FULFILLED' => 'Đã cấp phát'
];

$statusColors = [
    'PENDING' => 'warning',
    'APPROVED' => 'success',
    'REJECTED' => 'danger',
    'FULFILLED' => 'primary'
];

$flash = consumeFlashMessage();

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="fa-solid fa-file-circle-plus text-danger me-2"></i>
                Lập phiếu yêu cầu nhận nguyên liệu
            </h4>

            <p class="text-muted mb-0">
                Tự động lấy nguyên liệu theo kế hoạch sản xuất.
            </p>
        </div>

        <span class="badge bg-<?= $canApprove ? 'warning text-dark' : 'danger' ?> px-3 py-2">
            <?= $canApprove
                ? 'Quản lý kho · Duyệt yêu cầu'
                : (
                    $currentUser['role'] === ROLE_PLANNING
                    ? 'Lập kế hoạch · Theo dõi yêu cầu'
                    : 'Xưởng sản xuất · Gửi yêu cầu'
                )
            ?>
        </span>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= wmsEsc($flash['type']) ?>" role="alert">
            <?= wmsEsc($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <?= wmsEsc($error) ?>
        </div>
    <?php endif; ?>

    <div id="resultMessage" role="status" aria-live="polite"></div>

    <?php if ($isWorkshop && !$canCreate): ?>
        <div class="alert alert-warning">Tài khoản chưa được chỉ định phân xưởng. Vui lòng liên hệ quản trị viên.</div>
    <?php endif; ?>

    <?php if ($canCreate): ?>

    <form id="requestForm">

        <?= csrfField() ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="fa-solid fa-calendar-check text-danger me-2"></i>
                    Chọn kế hoạch sản xuất
                </h6>
            </div>

            <div class="card-body">

                <label for="planSelect" class="form-label fw-semibold">
                    Kế hoạch sản xuất
                    <span class="text-danger">*</span>
                </label>

                <select
                    id="planSelect"
                    name="production_plan_id"
                    class="form-select"
                    required
                    <?= empty($plans) ? 'disabled' : '' ?>
                >
                    <option value="">
                        -- Chọn kế hoạch sản xuất --
                    </option>

                    <?php foreach ($plans as $plan): ?>
                        <option value="<?= (int) $plan['id'] ?>">
                            <?= wmsEsc(
                                $plan['plan_code']
                                . ' - '
                                . $plan['product_name']
                            ) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <?php if (!$plans && !$error): ?>
                    <div class="alert alert-info mt-3 mb-0">
                        Không có KHSX đang chờ lập phiếu.
                    </div>
                <?php endif; ?>

            </div>

        </div>

        <div id="planDetails" class="d-none">

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        Thông tin kế hoạch sản xuất
                    </h6>
                </div>

                <div class="card-body">

                    <div class="row g-3">

                        <?php
                        $planFields = [
                            ['planCode', 'Mã KHSX', 4],
                            ['productSku', 'Mã thành phẩm', 4],
                            ['planStatus', 'Trạng thái KHSX', 4],
                            ['productName', 'Tên thành phẩm', 6],
                            ['planQuantity', 'Số lượng sản xuất', 3],
                            ['productUnit', 'Đơn vị', 3],
                            ['startDate', 'Ngày bắt đầu', 4],
                            ['endDate', 'Ngày kết thúc', 4]
                        ];
                        ?>

                        <?php foreach ($planFields as $field): ?>
                            <div class="col-md-<?= (int) $field[2] ?>">
                                <label class="form-label">
                                    <?= wmsEsc($field[1]) ?>
                                </label>

                                <input
                                    id="<?= wmsEsc($field[0]) ?>"
                                    class="form-control"
                                    readonly
                                >
                            </div>
                        <?php endforeach; ?>

                        <div class="col-md-4">
                            <label class="form-label">
                                Ngày lập phiếu
                            </label>

                            <input
                                class="form-control"
                                value="<?= date('d/m/Y') ?>"
                                readonly
                            >
                        </div>

                        <div class="col-12">
                            <label class="form-label">
                                Ghi chú KHSX
                            </label>

                            <textarea
                                id="planNote"
                                class="form-control"
                                rows="2"
                                readonly
                            ></textarea>
                        </div>

                    </div>

                </div>

            </div>

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-boxes-stacked text-danger me-2"></i>
                        Chi tiết nguyên liệu theo KHSX
                    </h6>
                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Mã NL</th>
                                    <th>Tên nguyên liệu</th>
                                    <th>Định mức / TP</th>
                                    <th>Số lượng cần</th>
                                    <th>ĐVT</th>

                                </tr>
                            </thead>

                            <tbody id="materialsBody"></tbody>

                        </table>

                    </div>

                    <div class="alert alert-info mt-3 mb-0">
                        Số lượng nguyên liệu được tính tự động theo
                        định mức và kế hoạch sản xuất.
                        Quản lý kho sẽ kiểm tra tồn khả dụng
                        và chỉ định kho cấp phát sau khi nhận yêu cầu.
                    </div>

                </div>

            </div>

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        Thông tin phiếu yêu cầu
                    </h6>
                </div>

                <div class="card-body">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label for="neededDate" class="form-label">
                                Ngày cần nhận
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="date"
                                id="neededDate"
                                name="needed_date"
                                class="form-control"
                                min="<?= date('Y-m-d') ?>"
                                value="<?= date('Y-m-d') ?>"
                                required
                            >

                        </div>

                        <div class="col-md-6">

                            <label for="priority" class="form-label">
                                Mức độ ưu tiên
                            </label>

                            <select
                                id="priority"
                                name="priority"
                                class="form-select"
                            >
                                <option value="NORMAL">
                                    Bình thường
                                </option>

                                <option value="HIGH">
                                    Cao
                                </option>

                                <option value="URGENT">
                                    Khẩn cấp
                                </option>

                            </select>

                        </div>

                        <div class="col-12">

                            <label for="requestNote" class="form-label">
                                Ghi chú yêu cầu
                            </label>

                            <textarea
                                id="requestNote"
                                name="note"
                                class="form-control"
                                rows="3"
                                maxlength="1000"
                                placeholder="Ghi chú gửi bộ phận kho..."
                            ></textarea>

                        </div>

                    </div>

                </div>

            </div>

            <div class="d-flex justify-content-end gap-2 mb-4">

                <button
                    type="button"
                    id="clearBtn"
                    class="btn btn-outline-secondary"
                >
                    <i class="fa-solid fa-rotate-left me-1"></i>
                    Chọn lại
                </button>

                <button
                    type="button"
                    id="previewBtn"
                    class="btn btn-outline-primary"
                >
                    <i class="fa-solid fa-eye me-1"></i>
                    Xem trước
                </button>

                <button
                    type="submit"
                    id="submitBtn"
                    class="btn btn-success"
                >
                    <i class="fa-solid fa-paper-plane me-1"></i>
                    Gửi yêu cầu
                </button>

            </div>

        </div>

    </form>

    <?php endif; ?>

    <div class="card border-0 shadow-sm mt-4">

        <div class="card-header bg-white fw-semibold">
            Theo dõi và duyệt yêu cầu nguyên liệu
        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th>Mã yêu cầu / KHSX</th>
                        <th>Thành phẩm</th>
                        <th>Phân xưởng / Người gửi</th>
                        <th>Ngày cần</th>
                        <th>Kho được duyệt</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($requests as $request): ?>

                        <?php
                        $statusBadge = $statusColors[
                            $request['status']
                        ] ?? 'secondary';
                        ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= wmsEsc($request['request_code']) ?>
                                </strong>

                                <small class="d-block text-muted">
                                    <?= wmsEsc($request['plan_code']) ?>
                                </small>
                            </td>

                            <td>
                                <?= wmsEsc(
                                    $request['sku']
                                    . ' · '
                                    . $request['product_name']
                                ) ?>

                                <small class="d-block text-muted">

                                    <?= number_format(
                                        (float) $request['planned_quantity'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>

                                    đơn vị
                                </small>
                            </td>

                            <td>
                                <?= wmsEsc($request['workshop_name'] ?? 'Chưa chỉ định') ?>
                                <div class="small text-muted"><?= wmsEsc($request['requester'] ?? '—') ?></div>
                            </td>

                            <td>
                                <?= wmsEsc($request['needed_date'] ?? '—') ?>
                            </td>

                            <td>
                                <?= wmsEsc(
                                    $request['warehouse_code']
                                    ?? 'Chưa chọn'
                                ) ?>
                            </td>

                            <td>

                                <span class="badge text-bg-<?= $statusBadge ?>">
                                    <?= wmsEsc($request['status']) ?>
                                </span>

                                <?php if (
                                    $canApprove &&
                                    !empty($dateShortages[(int)$request['id']])
                                ): ?>
                                    <small class="d-block text-danger fw-bold mt-1">
                                        Kho chưa đủ nguyên liệu
                                    </small>
                                    <?php if (!empty($dateCanReassign[(int)$request['id']])): ?>
                                        <small class="text-muted">
                                            Có thể chỉ định lại kho
                                        </small>
                                    <?php else: ?>
                                        <small class="text-muted">
                                            Cần xử lý phiếu đã lập hoặc bổ sung hàng
                                        </small>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if (
                                    $request['status'] === 'REJECTED'
                                    && $request['rejection_reason']
                                ): ?>

                                    <small class="d-block text-danger">
                                        <?= wmsEsc($request['rejection_reason']) ?>
                                    </small>

                                <?php endif; ?>

                            </td>

                            <td class="text-nowrap">

                                <a
                                    class="btn btn-sm btn-outline-primary mb-1"
                                    href="?request_id=<?= (int) $request['id'] ?>#request-details"
                                >
                                    <i class="fa-solid fa-eye me-1"></i>
                                    Chi tiết
                                </a>

                                <?php if (
                                    $canApprove
                                    && (
                                        $request['status'] === 'PENDING'
                                        || (
                                            $request['status'] === 'APPROVED'
                                            && !empty($dateCanReassign[(int)$request['id']])
                                        )
                                    )
                                ): ?>

                                    <form
                                        method="post"
                                        class="d-flex gap-1 mb-1"
                                    >

                                        <?= csrfField() ?>

                                        <input
                                            type="hidden"
                                            name="request_id"
                                            value="<?= (int) $request['id'] ?>"
                                        >

                                        <select
                                            name="warehouse_id"
                                            class="form-select form-select-sm"
                                            required
                                            aria-label="Kho nguyên liệu"
                                        >
                                            <option value="">
                                                Chọn kho
                                            </option>

                                            <?php foreach ($warehouses as $warehouse): ?>

                                                <option value="<?= (int) $warehouse['id'] ?>">
                                                    <?= wmsEsc($warehouse['code']) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button
                                            class="btn btn-sm btn-success"
                                            name="action"
                                            value="approve"
                                            <?= !$warehouses ? 'disabled' : '' ?>
                                        >
                                            <?= $request['status'] === 'APPROVED'
                                                ? 'Chỉ định lại'
                                                : 'Duyệt'
                                            ?>
                                        </button>

                                    </form>

                                    <?php if ($request['status'] === 'PENDING'): ?>

                                        <form
                                            method="post"
                                            class="d-flex gap-1"
                                            onsubmit="return this.reason.value.trim() !== '' || (alert('Vui lòng nhập lý do từ chối.'), false)"
                                        >

                                            <?= csrfField() ?>

                                            <input
                                                type="hidden"
                                                name="request_id"
                                                value="<?= (int) $request['id'] ?>"
                                            >

                                            <input
                                                type="text"
                                                name="reason"
                                                class="form-control form-control-sm"
                                                maxlength="500"
                                                placeholder="Lý do từ chối"
                                                required
                                            >

                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                name="action"
                                                value="reject"
                                            >
                                                Từ chối
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if ($requests === []): ?>

                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Chưa có yêu cầu nguyên liệu.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <?php if ($selectedRequestError): ?>

        <div class="alert alert-warning mt-4" role="status">
            <?= wmsEsc($selectedRequestError) ?>
        </div>

    <?php endif; ?>

    <?php if ($selectedRequest): ?>

        <?php
        $selectedStatus = $selectedRequest['status'];

        $selectedStatusLabel =
            $requestStatusLabels[$selectedStatus]
            ?? $selectedStatus;

        $selectedStatusColor =
            $statusColors[$selectedStatus]
            ?? 'secondary';

        $requesterDepartment =
            $selectedRequest['requester_role_name'] ?: '—';
        ?>

        <section
            id="request-details"
            class="card border-0 shadow-sm mt-4"
        >

            <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">

                <h5 class="fw-semibold mb-0">
                    Chi tiết phiếu
                    <?= wmsEsc($selectedRequest['request_code']) ?>
                </h5>

                <a
                    class="btn btn-sm btn-outline-secondary"
                    href="<?= BASE_URL ?>/pages/material_requests/"
                >
                    Đóng chi tiết
                </a>

            </div>

            <div class="card-body">

                <div class="row g-3 mb-4">

                    <div class="col-md-4">
                        <strong>Kế hoạch:</strong>

                        <?= wmsEsc($selectedRequest['plan_code']) ?>

                        (<?= wmsEsc($selectedRequest['plan_status']) ?>)
                    </div>

                    <div class="col-md-4">
                        <strong>Thành phẩm:</strong>

                        <?= wmsEsc(
                            $selectedRequest['sku']
                            . ' · '
                            . $selectedRequest['product_name']
                        ) ?>
                    </div>

                    <div class="col-md-4">
                        <strong>Trạng thái phiếu:</strong>

                        <span class="badge text-bg-<?= wmsEsc($selectedStatusColor) ?>">
                            <?= wmsEsc($selectedStatusLabel) ?>
                            (<?= wmsEsc($selectedStatus) ?>)
                        </span>
                    </div>

                    <div class="col-md-4">
                        <strong>Người gửi:</strong>
                        <?= wmsEsc($selectedRequest['requester'] ?: '—') ?>
                    </div>

                    <div class="col-md-4">
                        <strong>Bộ phận / xưởng:</strong>
                        <?= wmsEsc(
                            $selectedRequest['workshop_name']
                            ?: $requesterDepartment
                        ) ?>
                    </div>

                    <div class="col-md-4">
                        <strong>Ngày gửi:</strong>
                        <?= wmsEsc($selectedRequest['created_at']) ?>
                    </div>

                    <div class="col-md-4">
                        <strong>Ngày cần nhận:</strong>
                        <?= wmsEsc($selectedRequest['needed_date'] ?: '—') ?>
                    </div>

                    <div class="col-md-4">
                        <strong>Ưu tiên:</strong>
                        <?= wmsEsc($selectedRequest['priority']) ?>
                    </div>

                    <div class="col-md-4">
                        <strong>Kho được duyệt:</strong>
                        <?= wmsEsc(
                            $selectedRequest['warehouse_code']
                            ?: 'Chưa chỉ định'
                        ) ?>
                    </div>

                    <div class="col-12">
                        <strong>Ghi chú:</strong>
                        <?= nl2br(
                            wmsEsc($selectedRequest['note'] ?: '—')
                        ) ?>
                    </div>

                    <?php if ($selectedRequest['rejection_reason']): ?>

                        <div class="col-12 text-danger">
                            <strong>Lý do từ chối:</strong>

                            <?= wmsEsc(
                                $selectedRequest['rejection_reason']
                            ) ?>
                        </div>

                    <?php endif; ?>

                    <?php if ($selectedRequest['approver']): ?>

                        <div class="col-md-6">
                            <strong>Người xử lý:</strong>
                            <?= wmsEsc($selectedRequest['approver']) ?>
                        </div>

                        <div class="col-md-6">
                            <strong>Thời điểm xử lý:</strong>

                            <?= wmsEsc(
                                $selectedRequest['approved_at'] ?: '—'
                            ) ?>
                        </div>

                    <?php endif; ?>

                </div>

                <h6 class="fw-semibold">
                    Nguyên liệu yêu cầu
                </h6>

                <?php if ($canApprove && $selectedRequest['status'] === 'PENDING'): ?>

                    <?php
                    $requirements = [];

                    foreach ($selectedRequestItems as $row) {
                        $requirements[(int) $row['material_id']] =
                            (float) $row['requested_quantity'];
                    }

                    $suitableWarehouses = materialSuitableWarehouses(
                        $stockOverview,
                        $requirements
                    );
                    ?>

                    <?php if ($suitableWarehouses): ?>
                        <div class="alert alert-success">
                            Kho đủ toàn bộ yêu cầu:
                            <strong>
                                <?= wmsEsc(implode(', ', $suitableWarehouses)) ?>
                            </strong>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            Chưa có kho riêng lẻ đủ toàn bộ nguyên liệu.
                            Kiểm tra tổng tồn và điều phối bổ sung.
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

                <div class="table-responsive mb-4">

                    <table class="table table-sm table-bordered align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Mã</th>
                                <th>Nguyên liệu</th>
                                <th class="text-end">Định mức / TP</th>
                                <th class="text-end">Số lượng yêu cầu</th>
                                <th>Đơn vị</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($selectedRequestItems as $item): ?>

                                <tr>

                                    <td>
                                        <?= wmsEsc($item['sku']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($item['material_name']) ?>

                                        <?php if ($canApprove && $selectedRequest['status'] === 'PENDING'): ?>

                                            <?php
                                            $stock = materialStockForProduct(
                                                $stockOverview,
                                                (int) $item['material_id']
                                            );

                                            $shortage = max(
                                                0,
                                                (float) $item['requested_quantity']
                                                - $stock['available']
                                            );
                                            ?>

                                            <div class="small mt-2">

                                                <?php foreach ($stock['warehouse_stock'] as $warehouse): ?>
                                                    <div class="<?= $warehouse['eligible'] ? 'text-muted' : 'text-danger' ?>">
                                                        <?= wmsEsc($warehouse['code']) ?>:
                                                        <?= number_format($warehouse['available'], 3, ',', '.') ?>
                                                        <?= wmsEsc($item['unit']) ?>

                                                        <?php if (!$warehouse['eligible']): ?>
                                                            (<?= wmsEsc($warehouse['reason']) ?>)
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>

                                                <strong>
                                                    Tổng khả dụng:
                                                    <?= number_format($stock['available'], 3, ',', '.') ?>
                                                    <?= wmsEsc($item['unit']) ?>
                                                </strong>

                                                <?php if ($shortage > 0.0005): ?>
                                                    <div class="text-danger fw-bold">
                                                        Thiếu
                                                        <?= number_format($shortage, 3, ',', '.') ?>
                                                        <?= wmsEsc($item['unit']) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-success fw-bold">
                                                        Đủ tổng tồn
                                                    </div>
                                                <?php endif; ?>

                                            </div>

                                        <?php endif; ?>
                                    </td>

                                    <td class="text-end">

                                        <?= $item['quantity_per_unit'] === null
                                            ? '—'
                                            : number_format(
                                                (float) $item['quantity_per_unit'],
                                                0,
                                                ',',
                                                '.'
                                            )
                                        ?>

                                    </td>

                                    <td class="text-end">
                                        <?= number_format(
                                            (float) $item['requested_quantity'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($item['unit'] ?: '—') ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <?php if ($selectedRequestItems === []): ?>

                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        Phiếu chưa có dòng nguyên liệu.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <h6 class="fw-semibold">
                    Lịch sử trạng thái
                </h6>

                <div class="table-responsive">

                    <table class="table table-sm table-bordered align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>Thời điểm</th>
                                <th>Trạng thái</th>
                                <th>Bộ phận</th>
                                <th>Người cập nhật</th>
                                <th>Lý do / ghi chú</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($selectedRequestHistory as $history): ?>

                                <?php
                                $oldStatusLabel =
                                    $history['old_status'] === null
                                    ? 'Tạo phiếu'
                                    : (
                                        $requestStatusLabels[$history['old_status']]
                                        ?? $history['old_status']
                                    );

                                $newStatusLabel =
                                    $requestStatusLabels[$history['new_status']]
                                    ?? $history['new_status'];
                                ?>

                                <tr>

                                    <td class="text-nowrap">
                                        <?= wmsEsc($history['changed_at']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($oldStatusLabel) ?>
                                        →
                                        <?= wmsEsc($newStatusLabel) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($history['department'] ?: '—') ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($history['changed_by'] ?: '—') ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($history['reason'] ?: '—') ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <?php if ($selectedRequestHistory === []): ?>

                                <tr>
                                    <td colspan="5" class="text-center text-muted">
                                        Chưa có lịch sử trạng thái được ghi nhận cho phiếu này.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <p class="form-text mt-2 mb-0">
                    Lịch sử chỉ gồm các lần chuyển trạng thái
                    đã được hệ thống ghi nhận; không tự tạo lại
                    dữ liệu quá khứ.
                </p>

            </div>

        </section>

    <?php endif; ?>

</div>

<div
    class="modal fade"
    id="previewModal"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title fw-bold">
                    Xem trước phiếu yêu cầu nhận nguyên liệu
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Đóng"
                ></button>

            </div>

            <div class="modal-body" id="previewContent"></div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Đóng
                </button>

                <button
                    type="button"
                    id="modalSubmitBtn"
                    class="btn btn-success"
                >
                    <i class="fa-solid fa-paper-plane me-1"></i>
                    Xác nhận gửi yêu cầu
                </button>

            </div>

        </div>

    </div>

</div>

<?php if ($canCreate): ?>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const plans = <?= $plansJson ?>;
    const materialsByPlan = <?= $materialsJson ?>;

    const planMap = new Map(
        plans.map(plan => [
            String(plan.id),
            plan
        ])
    );

    const form = document.getElementById('requestForm');
    const planSelect = document.getElementById('planSelect');
    const planDetails = document.getElementById('planDetails');
    const materialsBody = document.getElementById('materialsBody');
    const submitBtn = document.getElementById('submitBtn');
    const modalSubmitBtn = document.getElementById('modalSubmitBtn');
    const resultMessage = document.getElementById('resultMessage');

    let submitting = false;

    function escapeHtml(value) {

        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatNumber(value) {

        return new Intl.NumberFormat('vi-VN', {
            maximumFractionDigits: 3
        }).format(Number(value) || 0);
    }

    function formatDate(value) {

        if (!value) return '---';

        const parts = String(value)
            .slice(0, 10)
            .split('-');

        return parts.length === 3
            ? `${parts[2]}/${parts[1]}/${parts[0]}`
            : value;
    }

    function setField(id, value) {

        document.getElementById(id).value = value ?? '';
    }

    function selectedPlan() {

        return planMap.get(
            String(planSelect.value)
        ) || null;
    }

    function selectedItems() {

        return materialsByPlan[
            String(planSelect.value)
        ] || [];
    }

    function renderPlan() {

        const plan = selectedPlan();

        if (!plan) {

            planDetails.classList.add('d-none');
            materialsBody.innerHTML = '';
            return;
        }

        planDetails.classList.remove('d-none');

        setField('planCode', plan.plan_code);
        setField('productSku', plan.product_sku);
        setField('productName', plan.product_name);
        setField('productUnit', plan.product_unit);
        setField('planQuantity', formatNumber(plan.quantity));
        setField('planStatus', plan.status);
        setField('startDate', formatDate(plan.start_date));
        setField('endDate', formatDate(plan.end_date));
        setField('planNote', plan.note);

        const items = selectedItems();



        if (items.length === 0) {

            materialsBody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        KHSX này chưa có nguyên liệu trong BOM.
                    </td>
                </tr>
            `;

        } else {

            materialsBody.innerHTML = items.map(
                (item, index) => {

                    const required = Number(
                        item.quantity_required
                    );



                    return `
                        <tr>

                            <td>${index + 1}</td>

                            <td>
                                ${escapeHtml(item.material_sku)}
                            </td>

                            <td>
                                ${escapeHtml(item.material_name)}
                            </td>

                            <td class="text-end">
                                ${formatNumber(item.quantity_per_unit)}
                            </td>

                            <td class="text-end fw-bold">
                                ${formatNumber(required)}
                            </td>

                            <td>
                                ${escapeHtml(item.unit)}
                            </td>

                            </tr>
                    `;
                }
            ).join('');
        }


    }

    function validateRequest() {

        if (!selectedPlan()) {

            alert('Vui lòng chọn KHSX.');
            return false;
        }

        if (selectedItems().length === 0) {

            alert('KHSX chưa có nguyên liệu trong BOM.');
            return false;
        }

        if (!form.checkValidity()) {

            form.reportValidity();
            return false;
        }

        return true;
    }

    function setSubmitting(value) {

        submitting = value;

        submitBtn.disabled = value;
        modalSubmitBtn.disabled = value;

        submitBtn.innerHTML = value
            ? '<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang gửi...'
            : '<i class="fa-solid fa-paper-plane me-1"></i> Gửi yêu cầu';

        modalSubmitBtn.textContent = value
            ? 'Đang gửi...'
            : 'Xác nhận gửi yêu cầu';
    }

    async function submitRequest() {

        if (submitting || !validateRequest()) {
            return;
        }

        setSubmitting(true);

        resultMessage.innerHTML = '';

        try {

            const response = await fetch('api.php', {

                method: 'POST',

                body: new FormData(form),

                credentials: 'same-origin',

                headers: {
                    'Accept': 'application/json'
                }
            });

            const raw = await response.text();

            let data;

            try {

                data = JSON.parse(raw);

            } catch (error) {

                throw new Error(
                    'API không trả về JSON hợp lệ. Kiểm tra lỗi PHP trong api.php.'
                );
            }

            if (!response.ok || !data.success) {

                throw new Error(
                    data.message || 'Không thể gửi yêu cầu.'
                );
            }

            const modalElement =
                document.getElementById('previewModal');

            if (typeof bootstrap !== 'undefined') {

                const modal = bootstrap.Modal.getInstance(
                    modalElement
                );

                if (modal) modal.hide();
            }

            resultMessage.innerHTML = `
                <div class="alert alert-success">

                    <strong>
                        Gửi yêu cầu thành công!
                    </strong>

                    <div>
                        Mã phiếu:
                        <strong>
                            ${escapeHtml(data.request_code)}
                        </strong>
                    </div>

                    <div>
                        Số nguyên liệu:
                        ${Number(data.material_count) || 0}
                    </div>

                    <div>
                        Trạng thái: Chờ xử lý (PENDING).
                    </div>

                </div>
            `;

            const option = planSelect.selectedOptions[0];

            if (option && option.value) {
                option.remove();
            }

            planSelect.value = '';

            renderPlan();

            resultMessage.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });

        } catch (error) {

            resultMessage.innerHTML = `
                <div class="alert alert-danger">
                    ${escapeHtml(error.message)}
                </div>
            `;

        } finally {

            setSubmitting(false);
        }
    }

    planSelect.addEventListener(
        'change',
        renderPlan
    );

    document.getElementById('clearBtn')
        .addEventListener('click', function () {

            planSelect.value = '';

            renderPlan();
        });

    document.getElementById('previewBtn')
        .addEventListener('click', function () {

            if (!validateRequest()) return;

            const plan = selectedPlan();
            const items = selectedItems();

            const rows = items.map(
                (item, index) => `
                    <tr>

                        <td>${index + 1}</td>

                        <td>
                            ${escapeHtml(item.material_sku)}
                        </td>

                        <td>
                            ${escapeHtml(item.material_name)}
                        </td>

                        <td class="text-end">
                            ${formatNumber(item.quantity_required)}
                        </td>

                        <td>
                            ${escapeHtml(item.unit)}
                        </td>

                    </tr>
                `
            ).join('');

            document.getElementById('previewContent').innerHTML = `

                <p>
                    <strong>Mã KHSX:</strong>
                    ${escapeHtml(plan.plan_code)}
                </p>

                <p>
                    <strong>Thành phẩm:</strong>
                    ${escapeHtml(plan.product_name)}
                </p>

                <p>
                    <strong>Số lượng sản xuất:</strong>
                    ${formatNumber(plan.quantity)}
                    ${escapeHtml(plan.product_unit)}
                </p>

                <p>
                    <strong>Ngày cần nhận:</strong>
                    ${formatDate(
                        document.getElementById('neededDate').value
                    )}
                </p>

                <p>
                    <strong>Ghi chú:</strong>
                    ${escapeHtml(
                        document.getElementById('requestNote').value
                        || 'Không có'
                    )}
                </p>

                <div class="table-responsive">

                    <table class="table table-bordered">

                        <thead class="table-light">
                            <tr>
                                <th>STT</th>
                                <th>Mã NL</th>
                                <th>Tên nguyên liệu</th>
                                <th>SL cần nhận</th>
                                <th>ĐVT</th>
                            </tr>
                        </thead>

                        <tbody>
                            ${rows}
                        </tbody>

                    </table>

                </div>
            `;

            if (typeof bootstrap === 'undefined') {

                alert('Bootstrap JavaScript chưa được tải.');
                return;
            }

            bootstrap.Modal
                .getOrCreateInstance(
                    document.getElementById('previewModal')
                )
                .show();
        });

    form.addEventListener(
        'submit',
        function (event) {

            event.preventDefault();

            submitRequest();
        }
    );

    modalSubmitBtn.addEventListener(
        'click',
        submitRequest
    );

});

</script>

<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>