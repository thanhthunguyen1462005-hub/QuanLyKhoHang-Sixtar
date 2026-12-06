<?php
/**
 * TRANG CHỦ / BẢNG ĐIỀU KHIỂN CHÍNH (MAIN DASHBOARD)
 * Trung tâm điều phối hệ thống WMS Nhà máy - Đáp ứng FR-01 -> FR-20
 */

$pageTitle = 'Tổng Quan Coca-Cola WMS';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
requirePageAccess('dashboard');
$currentUser = currentUser();

$blindAudit = staffAuditRestricted();

if (
    $blindAudit
    || hasRole(
        ROLE_QC,
        ROLE_PROCUREMENT,
        ROLE_PLANNING,
        ROLE_SALES
    )
) {

    $pageTitle = $blindAudit
        ? 'Kho đang kiểm kê'
        : 'Bảng điều khiển';

    include __DIR__ . '/../../includes/header.php';
    include __DIR__ . '/../../includes/sidebar.php';
    include __DIR__ . '/../../includes/navbar.php';

    ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h4 class="fw-bold mb-2">

                <?= $blindAudit
                    ? 'Kho đang thực hiện kiểm kê'
                    : htmlspecialchars(
                        $currentUser['role_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

            </h4>

            <div class="text-muted">

                Xin chào
                <?= htmlspecialchars(
                    $currentUser['fullname'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        </div>
    </div>

    <?php if ($blindAudit): ?>

        <div class="alert alert-warning">

            <h5 class="fw-bold">
                <i class="fa-solid fa-lock me-2"></i>
                Đang áp dụng kiểm kê mù
            </h5>

            <p>
                Tạm thời không được tra cứu tồn kho,
                xem số lượng sổ sách hoặc thực hiện
                nhập, xuất, điều chuyển hàng hóa.
            </p>

            <p>
                Hãy kiểm đếm hàng hóa thực tế
                và nhập số lượng đã đếm.
                Quyền nghiệp vụ sẽ tự động trở lại
                sau khi kiểm kê hoàn tất
                và kho được mở khóa.
            </p>

            <a class="btn btn-primary"
               href="<?= BASE_URL ?>/pages/audits/">

                <i class="fa-solid fa-clipboard-check me-2"></i>
                Thực hiện kiểm kê

            </a>

        </div>

    <?php else: ?>

        <?php

        $actions = [
            [
                'inventory',
                '/pages/inventory/',
                'Tra cứu tồn kho',
                'fa-cubes'
            ],
            [
                'production_planning',
                '/pages/production_planning/',
                'Kế hoạch sản xuất',
                'fa-calendar-days'
            ],
            [
                'material_requests',
                '/pages/material_requests/',
                'Yêu cầu nguyên liệu',
                'fa-file-lines'
            ],
            [
                'po',
                '/pages/po/',
                'Đơn mua hàng',
                'fa-cart-shopping'
            ],
            [
                'sales_orders',
                '/pages/sales_orders/',
                'Đơn bán hàng',
                'fa-truck-fast'
            ],
            [
                'qaqc',
                '/pages/qaqc/',
                'Kiểm định chất lượng',
                'fa-microscope'
            ],
            [
                'qaqc',
                '/pages/qaqc/production_output.php',
                'Kiểm định thành phẩm',
                'fa-clipboard-check'
            ],
            [
                'products',
                '/pages/products/',
                'Hàng hóa và số lô',
                'fa-boxes-stacked'
            ],
            [
                'partners',
                '/pages/partners/',
                'Đối tác',
                'fa-handshake'
            ],
            [
                'defective',
                '/pages/defective/',
                'Hàng lỗi và trả về',
                'fa-triangle-exclamation'
            ],
            [
                'documents',
                '/pages/documents/',
                'Kho chứng từ và tiến độ',
                'fa-folder-open'
            ]
        ];

        ?>

        <h5 class="fw-bold mb-3">
            Chức năng nghiệp vụ
        </h5>

        <div class="row g-3">

            <?php foreach ($actions as $action): ?>

                <?php if (!canAccessPage($action[0])) continue; ?>

                <div class="col-md-6 col-xl-4">

                    <a class="card border-0 shadow-sm h-100 text-decoration-none text-dark"
                       href="<?= BASE_URL . $action[1] ?>">

                        <div class="card-body p-4">

                            <i class="fa-solid <?= $action[3] ?> fa-2x text-danger mb-3"></i>

                            <h5 class="fw-bold mb-0">
                                <?= $action[2] ?>
                            </h5>

                        </div>

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <?php

    include __DIR__ . '/../../includes/footer.php';

    exit;
}

// DASHBOARD RIENG CHO 5 PHAN XUONG
if ($currentUser['role'] === ROLE_WORKSHOP) {

    $pageTitle = 'Bảng điều khiển phân xưởng';
    $pdo = Database::getConnection();
    $workshopId = (int) ($currentUser['workshop_id'] ?? 0);

    $workshop = null;
    $plans = [];
    $dashboardError = '';

    $esc = static function ($value): string {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    };

    try {
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
        }

        if ($workshopId <= 0) {
            throw new DomainException(
                'Tài khoản chưa được phân công phân xưởng.'
            );
        }

        $stmt = $pdo->prepare(
            'SELECT id, workshop_code, workshop_name, status
             FROM workshops WHERE id = ?'
        );

        $stmt->execute([$workshopId]);
        $workshop = $stmt->fetch();

        if (!$workshop) {
            throw new DomainException('Không tìm thấy phân xưởng.');
        }

        $stmt = $pdo->prepare(
            "SELECT pp.id,
                    pp.plan_code,
                    pp.planned_quantity,
                    pp.completed_quantity,
                    pp.start_date,
                    pp.end_date,
                    pp.status,
                    p.sku,
                    p.name AS product_name,
                    p.unit,
                    (
                        SELECT mr.status
                        FROM material_requests mr
                        WHERE mr.production_plan_id = pp.id
                          AND (
                              mr.workshop_id IS NULL
                              OR mr.workshop_id = pp.workshop_id
                          )
                        ORDER BY mr.id DESC
                        LIMIT 1
                    ) AS material_status
             FROM production_plans pp
             JOIN products p ON p.id = pp.product_id
             WHERE pp.workshop_id = ?
  AND pp.status <> 'PENDING_APPROVAL'
             ORDER BY
                CASE pp.status
                    WHEN 'PLANNED' THEN 1
                    WHEN 'IN_PROGRESS' THEN 2
                    WHEN 'COMPLETED' THEN 3
                    ELSE 4
                END,
                pp.end_date ASC,
                pp.id DESC"
        );

        $stmt->execute([$workshopId]);
        $plans = $stmt->fetchAll();

    } catch (DomainException $e) {
        $dashboardError = $e->getMessage();

    } catch (Throwable $e) {
        error_log('Workshop dashboard: ' . $e->getMessage());
        $dashboardError = 'Không tải được dữ liệu phân xưởng.';
    }

    $stats = [
        'total' => count($plans),
        'pending' => 0,
        'processing' => 0,
        'completed' => 0
    ];

    foreach ($plans as $plan) {

        if (
            $plan['status'] === 'PLANNED'
            && in_array(
                $plan['material_status'],
                [null, 'REJECTED'],
                true
            )
        ) {
            $stats['pending']++;
        }

        if ($plan['status'] === 'IN_PROGRESS') {
            $stats['processing']++;
        }

        if ($plan['status'] === 'COMPLETED') {
            $stats['completed']++;
        }
    }

    $planStatuses = [
        'PLANNED' => ['Đã lập kế hoạch', 'warning'],
        'IN_PROGRESS' => ['Đang thực hiện', 'primary'],
        'COMPLETED' => ['Hoàn thành', 'success'],
        'CANCELLED' => ['Đã hủy', 'secondary']
    ];

    $materialStatuses = [
        'PENDING' => ['Chờ duyệt cấp NVL', 'warning'],
        'APPROVED' => ['Đã duyệt, chờ cấp phát', 'info'],
        'FULFILLED' => ['Đã cấp nguyên liệu', 'success'],
        'REJECTED' => ['Yêu cầu bị từ chối', 'danger']
    ];

    include __DIR__ . '/../../includes/header.php';
    include __DIR__ . '/../../includes/sidebar.php';
    include __DIR__ . '/../../includes/navbar.php';
    ?>

    <div class="page-container">

        <div class="bg-white border rounded-3 p-4 mb-4">
            <h4 class="fw-bold mb-2">
                <i class="fa-solid fa-industry text-danger me-2"></i>

                <?= $esc(
                    $workshop
                        ? $workshop['workshop_code'] . ' - ' . $workshop['workshop_name']
                        : 'Phân xưởng sản xuất'
                ) ?>
            </h4>

            <div class="text-muted">
                Xin chào <?= $esc($currentUser['fullname']) ?>.
                Theo dõi kế hoạch sản xuất và yêu cầu nguyên liệu
                của phân xưởng được phân công.
            </div>
        </div>

        <?php if ($dashboardError !== ''): ?>
            <div class="alert alert-danger">
                <?= $esc($dashboardError) ?>
            </div>
        <?php else: ?>

        <div class="row g-3 mb-4">

            <?php
            $cards = [
                [
                    'Kế hoạch được giao',
                    $stats['total'],
                    'primary',
                    'fa-calendar-days'
                ],
                [
                    'Chờ lập yêu cầu NVL',
                    $stats['pending'],
                    'warning',
                    'fa-clock'
                ],
                [
                    'Đang thực hiện',
                    $stats['processing'],
                    'info',
                    'fa-industry'
                ],
                [
                    'Đã hoàn thành',
                    $stats['completed'],
                    'success',
                    'fa-circle-check'
                ]
            ];
            ?>

            <?php foreach ($cards as $card): ?>

                <div class="col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="text-muted small mb-2">
                                        <?= $esc($card[0]) ?>
                                    </div>

                                    <h2 class="fw-bold mb-0 text-<?= $esc($card[2]) ?>">
                                        <?= (int) $card[1] ?>
                                    </h2>
                                </div>

                                <i class="fa-solid <?= $esc($card[3]) ?>
                                    fs-3 text-<?= $esc($card[2]) ?>"></i>

                            </div>
                        </div>
                    </div>
                </div>

            <?php endforeach; ?>

        </div>

        <h5 class="fw-bold mb-3">
            <i class="fa-solid fa-list-check text-danger me-2"></i>
            Nghiệp vụ phân xưởng
        </h5>

        <div class="row g-3 mb-4">

            <div class="col-md-6">
                <a href="<?= BASE_URL ?>/pages/material_requests/"
                   class="card text-decoration-none border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <i class="fa-solid fa-file-circle-plus
                            text-primary fs-3 mb-3"></i>

                        <h5 class="fw-bold text-dark">
                            Yêu cầu nhận nguyên liệu
                        </h5>

                        <div class="text-muted">
                            Lập yêu cầu theo kế hoạch được giao.
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-md-6">
                <a href="<?= BASE_URL ?>/pages/production_output/"
                   class="card text-decoration-none border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <i class="fa-solid fa-boxes-stacked
                            text-success fs-3 mb-3"></i>

                        <h5 class="fw-bold text-dark">
                            Báo cáo thành phẩm
                        </h5>

                        <div class="text-muted">
                            Ghi nhận kết quả sản xuất và gửi QA/QC.
                        </div>
                    </div>
                </a>
            </div>

        </div>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-1">
                    <i class="fa-solid fa-calendar-check text-danger me-2"></i>
                    Danh sách kế hoạch sản xuất được giao
                </h5>

                <div class="text-muted small">
                    Chỉ hiển thị kế hoạch thuộc phân xưởng đang đăng nhập.
                    Dữ liệu lấy trực tiếp từ cơ sở dữ liệu.
                </div>
            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">
                        <tr>
                            <th>Mã kế hoạch</th>
                            <th>Thành phẩm</th>
                            <th>Sản lượng kế hoạch</th>
                            <th>Đã nhập kho</th>
                            <th>Thời gian</th>
                            <th>Nguyên liệu</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($plans as $plan): ?>

                        <?php
                        $status = $planStatuses[$plan['status']]
                            ?? [$plan['status'], 'secondary'];

                        $material = $materialStatuses[$plan['material_status'] ?? '']
                            ?? ['Chưa gửi yêu cầu', 'secondary'];
                        ?>

                        <tr>

                            <td class="fw-bold">
                                <?= $esc($plan['plan_code']) ?>
                            </td>

                            <td>
                                <?= $esc($plan['product_name']) ?>
                                <div class="small text-muted">
                                    <?= $esc($plan['sku']) ?>
                                </div>
                            </td>

                            <td>
                                <?= number_format(
                                    (float) $plan['planned_quantity'],
                                    0, ',', '.'
                                ) ?>
                                <?= $esc($plan['unit']) ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (float) $plan['completed_quantity'],
                                    0, ',', '.'
                                ) ?>
                            </td>

                            <td class="small">
                                <?= $esc(date(
                                    'd/m/Y',
                                    strtotime($plan['start_date'])
                                )) ?>

                                &rarr;

                                <?= $esc(date(
                                    'd/m/Y',
                                    strtotime($plan['end_date'])
                                )) ?>
                            </td>

                            <td>
                                <span class="badge text-bg-<?= $esc($material[1]) ?>">
                                    <?= $esc($material[0]) ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge text-bg-<?= $esc($status[1]) ?>">
                                    <?= $esc($status[0]) ?>
                                </span>
                            </td>

                            <td class="text-nowrap">

                                <?php if (
                                    $plan['status'] === 'PLANNED'
                                    && in_array(
                                        $plan['material_status'],
                                        [null, 'REJECTED'],
                                        true
                                    )
                                ): ?>

                                    <a href="<?= BASE_URL ?>/pages/material_requests/"
                                       class="btn btn-sm btn-primary">
                                        Yêu cầu NVL
                                    </a>

                                <?php elseif (
                                    in_array(
                                        $plan['status'],
                                        ['PLANNED', 'IN_PROGRESS'],
                                        true
                                    )
                                    && $plan['material_status'] === 'FULFILLED'
                                    && (float) $plan['completed_quantity'] <
                                       (float) $plan['planned_quantity']
                                ): ?>

                                    <a href="<?= BASE_URL ?>/pages/production_output/"
                                       class="btn btn-sm btn-success">
                                        Báo cáo TP
                                    </a>

                                <?php elseif (
                                    in_array(
                                        $plan['material_status'],
                                        ['PENDING', 'APPROVED'],
                                        true
                                    )
                                ): ?>

                                    <span class="text-muted small">
                                        Chờ cấp phát
                                    </span>

                                <?php else: ?>
                                    —
                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <?php if ($plans === []): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">

                                <i class="fa-solid fa-calendar-xmark
                                    fs-1 mb-3 d-block"></i>

                                Phân xưởng chưa có kế hoạch sản xuất được giao.

                                <div class="small mt-2">
                                    Chờ Bộ phận lập kế hoạch chỉ định phân xưởng.
                                </div>

                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

        <?php endif; ?>

    </div>

    <?php
    include __DIR__ . '/../../includes/footer.php';
    exit;
}

if ($currentUser['role'] === ROLE_STAFF) {
    $warehouseId = staffWarehouseId();
    $pageTitle = 'Bảng điều khiển kho';
    $pdo = Database::getConnection();

    $warehouseName = $currentUser['warehouse_name'];
    $warehouseCode = $currentUser['warehouse_code'];

    $warehouse = null;
    $stats = null;
    $dashboardError = '';

    try {
        if ($pdo === null) {
            throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.');
        }

        $stmt = $pdo->prepare(
            'SELECT id, code, name, status, is_audit_locked
             FROM warehouses
             WHERE id = ?'
        );
        $stmt->execute([$warehouseId]);
        $warehouse = $stmt->fetch();

        if (!$warehouse) {
            throw new DomainException('Không tìm thấy kho được phân công.');
        }

        $stmt = $pdo->prepare(
            'SELECT
                COUNT(DISTINCT product_id) AS total_skus,
                COUNT(DISTINCT location_id) AS total_locations,
                COUNT(DISTINCT lot_id) AS total_lots
             FROM inventory
             WHERE warehouse_id = ?
               AND quantity > 0'
        );
        $stmt->execute([$warehouseId]);
        $stats = $stmt->fetch();

        // ===== DASHBOARD NHÂN VIÊN KHO =====

        $isRaw = strpos($warehouseCode, 'KNL-') === 0;
        $isFinished = strpos($warehouseCode, 'KTP-') === 0;
        $isDefective = strpos($warehouseCode, 'KHL-') === 0;

        $countRows = function ($sql, $params) use ($pdo) {
            $query = $pdo->prepare($sql);
            $query->execute($params);
            return (int) $query->fetchColumn();
        };

        $pendingInbound = 0;
        $pendingOutbound = 0;

        // Yêu cầu nhập, xuất nguyên liệu
        if ($isRaw) {
            $pendingInbound = $countRows(
                "SELECT COUNT(*)
                 FROM raw_material_inbound_requests
                 WHERE warehouse_id = ?
                   AND status = 'WAITING_RECEIPT'",
                [$warehouseId]
            );

            $pendingOutbound = $countRows(
                "SELECT COUNT(*)
                 FROM material_requests
                 WHERE approved_warehouse_id = ?
                   AND status = 'APPROVED'",
                [$warehouseId]
            );
        }

        // Yêu cầu nhập, xuất thành phẩm
        if ($isFinished) {
            $pendingInbound = $countRows(
                "SELECT COUNT(*)
                 FROM finished_goods_inbound_requests
                 WHERE warehouse_id = ?
                   AND status = 'WAITING_RECEIPT'",
                [$warehouseId]
            );

            $pendingOutbound = $countRows(
                "SELECT COUNT(*)
                 FROM sales_orders
                 WHERE approved_warehouse_id = ?
                   AND status = 'APPROVED'",
                [$warehouseId]
            );
        }

        // Điều chuyển đang chờ kho tiếp nhận
        $pendingTransfers = $countRows(
            "SELECT COUNT(*)
             FROM stock_transfers
             WHERE to_warehouse_id = ?
               AND status = 'IN_TRANSIT'",
            [$warehouseId]
        );

        // Kiểm kê chưa kết thúc
        $pendingAudits = $countRows(
            "SELECT COUNT(*)
             FROM inventory_audits
             WHERE warehouse_id = ?
               AND status IN (
                   'IN_PROGRESS',
                   'WAITING_MANAGER',
                   'WAITING_DIRECTOR'
               )",
            [$warehouseId]
        );
        // ===== THỐNG KÊ RIÊNG KHO HÀNG LỖI =====
        $pendingDefectiveQC = 0;
        $pendingDefectiveClose = 0;
        $staffRecentDefective = [];

        if ($isDefective) {
            $defectiveScope = "(
                d.source_warehouse_id = ?
                OR EXISTS (
                    SELECT 1
                    FROM stock_transfers st
                    WHERE st.defective_return_id = d.id
                      AND st.to_warehouse_id = ?
                      AND st.status = 'COMPLETED'
                )
                OR EXISTS (
                    SELECT 1
                    FROM stock_receipts sr
                    WHERE sr.reference_doc = d.record_code
                      AND sr.receipt_type = 'DEFECTIVE_RETURN'
                      AND sr.warehouse_id = ?
                      AND sr.status IN ('PENDING', 'RECEIVED')
                )
            )";

            $defectiveParams = [
                $warehouseId,
                $warehouseId,
                $warehouseId
            ];

            $pendingDefectiveQC = $countRows(
                "SELECT COUNT(*)
                 FROM defective_returns d
                 WHERE $defectiveScope
                   AND d.status = 'OPEN'",
                $defectiveParams
            );

            $pendingDefectiveClose = $countRows(
                "SELECT COUNT(*)
                 FROM defective_returns d
                 WHERE $defectiveScope
                   AND d.status = 'QC_DONE'",
                $defectiveParams
            );

            $stmt = $pdo->prepare(
                "SELECT d.record_code,
                        d.quantity,
                        d.status,
                        d.disposition,
                        d.created_at,
                        p.sku,
                        p.name,
                        p.unit
                 FROM defective_returns d
                 INNER JOIN products p
                    ON p.id = d.product_id
                 WHERE $defectiveScope
                 ORDER BY d.created_at DESC, d.id DESC
                 LIMIT 8"
            );

            $stmt->execute($defectiveParams);
            $staffRecentDefective = $stmt->fetchAll();

            // Thống kê tồn kho cách ly theo QC
            $stmt = $pdo->prepare(
                "SELECT
                    COUNT(DISTINCT CASE WHEN l.qc_status = 'PENDING'
                        THEN l.id END) AS pending_lots,
                    COUNT(DISTINCT CASE WHEN l.qc_status = 'REJECTED'
                        THEN l.id END) AS rejected_lots,
                    COUNT(DISTINCT CASE WHEN l.qc_status = 'PASSED'
                        THEN l.id END) AS passed_lots
                 FROM inventory i
                 JOIN product_lots l ON l.id = i.lot_id
                 WHERE i.warehouse_id = ?
                   AND i.quantity > 0"
            );

            $stmt->execute([$warehouseId]);
            $quarantineStats = $stmt->fetch();

            // Hàng thực tế đang tồn trong kho cách ly
            $stmt = $pdo->prepare(
                "SELECT p.sku, p.name, p.unit,
                        l.lot_number, l.qc_status,
                        l.expiry_date,
                        wl.location_code,
                        i.quantity
                 FROM inventory i
                 JOIN products p ON p.id = i.product_id
                 JOIN product_lots l ON l.id = i.lot_id
                 JOIN warehouse_locations wl ON wl.id = i.location_id
                 WHERE i.warehouse_id = ?
                   AND i.quantity > 0
                 ORDER BY l.expiry_date, p.sku, wl.location_code
                 LIMIT 8"
            );

            $stmt->execute([$warehouseId]);
            $quarantineItems = $stmt->fetchAll();
        }

        // Lô sắp hết hạn trong 60 ngày
        $expiringLots = $countRows(
            "SELECT COUNT(DISTINCT l.id)
             FROM product_lots l
             INNER JOIN inventory i ON i.lot_id = l.id
             WHERE i.warehouse_id = ?
               AND i.quantity > 0
               AND l.expiry_date BETWEEN CURDATE()
                   AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)",
            [$warehouseId]
        );

        // Lô đã hết hạn nhưng vẫn còn tồn
        $expiredLots = $countRows(
            "SELECT COUNT(DISTINCT l.id)
             FROM product_lots l
             INNER JOIN inventory i ON i.lot_id = l.id
             WHERE i.warehouse_id = ?
               AND i.quantity > 0
               AND l.expiry_date < CURDATE()",
            [$warehouseId]
        );

        // Danh sách lô cần chú ý
        $stmt = $pdo->prepare(
            "SELECT p.sku, p.name, p.unit,
                    l.lot_number, l.expiry_date,
                    SUM(i.quantity) AS quantity,
                    DATEDIFF(l.expiry_date, CURDATE()) AS days_left
             FROM inventory i
             INNER JOIN product_lots l ON l.id = i.lot_id
             INNER JOIN products p ON p.id = i.product_id
             WHERE i.warehouse_id = ?
               AND i.quantity > 0
               AND l.expiry_date <= DATE_ADD(
                   CURDATE(), INTERVAL 60 DAY
               )
             GROUP BY l.id, p.sku, p.name, p.unit,
                      l.lot_number, l.expiry_date
             ORDER BY l.expiry_date ASC
             LIMIT 5"
        );

        $stmt->execute([$warehouseId]);
        $staffExpiryAlerts = $stmt->fetchAll();

        // Chứng từ nhập xuất gần đây
        $stmt = $pdo->prepare(
            "SELECT id, receipt_code AS code,
                    'receipt' AS doc_type,
                    status, created_at
             FROM stock_receipts
             WHERE warehouse_id = ?

             UNION ALL

             SELECT id, issue_code AS code,
                    'issue' AS doc_type,
                    status, created_at
             FROM stock_issues
             WHERE warehouse_id = ?

             ORDER BY created_at DESC
             LIMIT 8"
        );

        $stmt->execute([$warehouseId, $warehouseId]);
        $staffRecentDocuments = $stmt->fetchAll();

        // Số phiếu nhập xuất hoàn thành trong 7 ngày
        if (!$isDefective) {
        $stmt = $pdo->prepare(
            "SELECT DATE(receipt_date) AS flow_date,
                    COUNT(*) AS total,
                    'receipt' AS flow_type
             FROM stock_receipts
             WHERE warehouse_id = ?
               AND status = 'RECEIVED'
               AND receipt_date >= DATE_SUB(
                   CURDATE(), INTERVAL 6 DAY
               )
               AND receipt_date < DATE_ADD(
                   CURDATE(), INTERVAL 1 DAY
               )
             GROUP BY DATE(receipt_date)

             UNION ALL

             SELECT DATE(issue_date) AS flow_date,
                    COUNT(*) AS total,
                    'issue' AS flow_type
             FROM stock_issues
             WHERE warehouse_id = ?
               AND status = 'ISSUED'
               AND issue_date >= DATE_SUB(
                   CURDATE(), INTERVAL 6 DAY
               )
               AND issue_date < DATE_ADD(
                   CURDATE(), INTERVAL 1 DAY
               )
             GROUP BY DATE(issue_date)"
        );

        $stmt->execute([$warehouseId, $warehouseId]);

        } else {
            // Thống kê chứng từ thực tế làm biến động kho cách ly
            $stmt = $pdo->prepare(
                "SELECT DATE(created_at) AS flow_date,
                        COUNT(DISTINCT reference_type, reference_id) AS total,
                        CASE
                            WHEN quantity_delta > 0 THEN 'receipt'
                            ELSE 'issue'
                        END AS flow_type
                 FROM stock_movements
                 WHERE warehouse_id = ?
                   AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                   AND created_at < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
                   AND (
                       (
                           movement_type IN (
                               'RECEIPT', 'RETURN_IN', 'TRANSFER_IN'
                           )
                           AND quantity_delta > 0
                       )
                       OR (
                           movement_type IN (
                               'ISSUE', 'DISPOSAL', 'TRANSFER_OUT'
                           )
                           AND quantity_delta < 0
                       )
                   )
                 GROUP BY DATE(created_at), flow_type"
            );

            $stmt->execute([$warehouseId]);
        }

        $staffFlow = [];

        for ($day = 6; $day >= 0; $day--) {
            $date = date('Y-m-d', strtotime("-$day days"));

            $staffFlow[$date] = [
                'receipt' => 0,
                'issue' => 0
            ];
        }

        foreach ($stmt->fetchAll() as $flow) {
            if (isset($staffFlow[$flow['flow_date']])) {
                $staffFlow[$flow['flow_date']][$flow['flow_type']]
                    = (int) $flow['total'];
            }
        }

        $staffChartLabels = [];
        $staffChartReceipts = [];
        $staffChartIssues = [];

        foreach ($staffFlow as $date => $flow) {
            $staffChartLabels[] = date('d/m', strtotime($date));
            $staffChartReceipts[] = $flow['receipt'];
            $staffChartIssues[] = $flow['issue'];
        }


    } catch (Throwable $e) {
        $dashboardError = 'Không thể tải dữ liệu kho.';
        error_log($e->getMessage());
    }

    include __DIR__ . '/../../includes/header.php';
    include __DIR__ . '/../../includes/sidebar.php';
    include __DIR__ . '/../../includes/navbar.php';
    ?>

    <div class="page-container">

        <div class="bg-white p-4 rounded-3 border mb-4">
            <h4 class="fw-bold text-dark">
                <i class="fa-solid fa-warehouse text-danger me-2"></i>
                <?= wmsEsc($warehouseCode . ' - ' . $warehouseName) ?>
            </h4>

            <div class="text-muted">
                Xin chào <?= wmsEsc($currentUser['fullname']) ?>.
                Bạn chỉ được thực hiện nghiệp vụ tại kho được phân công.
            </div>
        </div>

        <?php if ($dashboardError !== ''): ?>

            <div class="alert alert-danger">
                <?= wmsEsc($dashboardError) ?>
            </div>

        <?php else: ?>

            <?php if ((int) $warehouse['is_audit_locked'] === 1): ?>
                <div class="alert alert-warning">
                    Kho đang kiểm kê. Tạm ngừng nghiệp vụ nhập, xuất
                    và điều chuyển hàng hóa.
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3">
                        <div class="text-muted">Mặt hàng đang tồn</div>
                        <h3 class="fw-bold mt-2">
                            <?= (int) $stats['total_skus'] ?>
                        </h3>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3">
                        <div class="text-muted">Vị trí có hàng</div>
                        <h3 class="fw-bold mt-2">
                            <?= (int) $stats['total_locations'] ?>
                        </h3>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3">
                        <div class="text-muted">Số lô đang tồn</div>
                        <h3 class="fw-bold mt-2">
                            <?= (int) $stats['total_lots'] ?>
                        </h3>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3">
                        <div class="text-muted">Trạng thái kho</div>

                        <?php if ((int) $warehouse['is_audit_locked'] === 1): ?>
                            <h5 class="text-warning fw-bold mt-2">
                                Đang kiểm kê
                            </h5>
                        <?php elseif ($warehouse['status'] === 'ACTIVE'): ?>
                            <h5 class="text-success fw-bold mt-2">
                                Hoạt động
                            </h5>
                        <?php else: ?>
                            <h5 class="text-danger fw-bold mt-2">
                                Ngừng hoạt động
                            </h5>
                        <?php endif; ?>

                    </div>
                </div>

            </div>


            <!-- CÔNG VIỆC CẦN XỬ LÝ -->
            <h6 class="fw-bold mb-3">
                <i class="fa-solid fa-list-check text-danger me-2"></i>
                Công việc cần xử lý
            </h6>

            <?php
            $staffTasks = [];
            if ($isDefective) {
                $staffTasks[] = [
                    'label' => 'Hồ sơ chờ kiểm định',
                    'value' => $pendingDefectiveQC,
                    'icon' => 'fa-microscope',
                    'color' => 'primary',
                    'url' => '/pages/defective/'
                ];

                $staffTasks[] = [
                    'label' => 'Hồ sơ đã kiểm định',
                    'value' => $pendingDefectiveClose,
                    'icon' => 'fa-box-open',
                    'color' => 'warning',
                    'url' => '/pages/defective/'
                ];
            }

            if ($isRaw || $isFinished) {
                $type = $isRaw ? 'raw' : 'finished';

                $staffTasks[] = [
                    'label' => $isRaw
                        ? 'Chờ nhập nguyên liệu'
                        : 'Chờ nhập thành phẩm',
                    'value' => $pendingInbound,
                    'icon' => 'fa-truck-ramp-box',
                    'color' => 'primary',
                    'url' => '/pages/receipts/?type=' . $type
                ];

                $staffTasks[] = [
                    'label' => $isRaw
                        ? 'Chờ xuất cho xưởng'
                        : 'Chờ xuất giao khách',
                    'value' => $pendingOutbound,
                    'icon' => 'fa-truck-fast',
                    'color' => 'warning',
                    'url' => '/pages/issues/?type=' . $type
                ];
            }

            $staffTasks[] = [
                'label' => 'Điều chuyển chờ tiếp nhận',
                'value' => $pendingTransfers,
                'icon' => 'fa-right-left',
                'color' => 'info',
                'url' => '/pages/transfers/'
            ];

            $staffTasks[] = [
                'label' => 'Kiểm kê chưa kết thúc',
                'value' => $pendingAudits,
                'icon' => 'fa-clipboard-check',
                'color' => 'success',
                'url' => '/pages/audits/'
            ];
            ?>

            <div class="row g-3 mb-4">
                <?php foreach ($staffTasks as $task): ?>
                    <div class="col-sm-6 col-xl-3">
                        <a href="<?= BASE_URL . $task['url'] ?>" class="text-decoration-none text-reset">
                            <div class="stat-card <?= $task['color'] ?> h-100">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="stat-label">
                                            <?= wmsEsc($task['label']) ?>
                                        </div>

                                        <div class="stat-value mt-2">
                                            <?= (int) $task['value'] ?>
                                        </div>

                                        <div class="small text-muted mt-2">
                                            Xem danh sách &rarr;
                                        </div>
                                    </div>

                                    <div class="icon-box">
                                        <i class="fa-solid <?= $task['icon'] ?>"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- BIỂU ĐỒ VÀ CẢNH BÁO -->
            <div class="row g-3 mb-4">

                <div class="col-xl-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">
                                <i class="fa-solid fa-chart-column text-primary me-2"></i>
                                <?= $isDefective
                                    ? 'Hoạt động tiếp nhận - xuất xử lý hàng lỗi'
                                    : 'Hoạt động nhập - xuất kho' ?>
                            </h6>
                        </div>

                        <div class="card-body">
                            <div style="height: 250px;">
                                <canvas id="staffWeeklyChart"></canvas>
                            </div>

                            <div class="small text-muted text-center mt-3">
                                <?= $isDefective
                                    ? 'Số chứng từ tiếp nhận, xuất xử lý và điều chuyển thực tế trong 7 ngày gần nhất'
                                    : 'Số phiếu nhập, xuất hoàn thành trong 7 ngày gần nhất' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0">
                                <i class="fa-solid fa-bell text-warning me-2"></i>
                                <?= $isDefective
                                    ? 'Tình trạng hàng cách ly'
                                    : 'Cảnh báo kho' ?>
                            </h6>
                        </div>

                        <div class="card-body">

                            <?php if ($isDefective): ?>

                                <div class="d-flex justify-content-between align-items-center bg-light rounded-3 p-3 mb-3">
                                    <div>
                                        <i class="fa-solid fa-microscope text-warning me-2"></i>
                                        Lô chờ QC
                                    </div>
                                    <h3 class="text-warning fw-bold mb-0">
                                        <?= (int) $quarantineStats['pending_lots'] ?>
                                    </h3>
                                </div>

                                <div class="d-flex justify-content-between align-items-center bg-light rounded-3 p-3 mb-3">
                                    <div>
                                        <i class="fa-solid fa-circle-xmark text-danger me-2"></i>
                                        Lô không đạt QC
                                    </div>
                                    <h3 class="text-danger fw-bold mb-0">
                                        <?= (int) $quarantineStats['rejected_lots'] ?>
                                    </h3>
                                </div>

                                <div class="d-flex justify-content-between align-items-center bg-light rounded-3 p-3 mb-3">
                                    <div>
                                        <i class="fa-solid fa-box text-info me-2"></i>
                                        Lô có QC đạt, vẫn đang cách ly
                                    </div>
                                    <h3 class="text-info fw-bold mb-0">
                                        <?= (int) $quarantineStats['passed_lots'] ?>
                                    </h3>
                                </div>

                                <div class="alert alert-warning mb-0 small">
                                    <i class="fa-solid fa-shield-halved me-2"></i>
                                    Hàng trong kho cách ly không được tự ý
                                    cấp phát hoặc xuất bán. Phải xử lý theo
                                    hồ sơ và chứng từ được phê duyệt.
                                </div>

                            <?php else: ?>

                            <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light mb-3">
                                <div>
                                    <i class="fa-solid fa-hourglass-half text-warning me-2"></i>
                                    Lô sắp hết hạn
                                    <div class="small text-muted mt-1">
                                        Trong vòng 60 ngày
                                    </div>
                                </div>

                                <h3 class="fw-bold text-warning mb-0">
                                    <?= (int) $expiringLots ?>
                                </h3>
                            </div>

                            <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light mb-3">
                                <div>
                                    <i class="fa-solid fa-calendar-xmark text-danger me-2"></i>
                                    Lô đã hết hạn
                                    <div class="small text-muted mt-1">
                                        Vẫn còn tồn trong kho
                                    </div>
                                </div>

                                <h3 class="fw-bold text-danger mb-0">
                                    <?= (int) $expiredLots ?>
                                </h3>
                            </div>

                            <?php if ($expiringLots === 0 && $expiredLots === 0): ?>
                                <div class="alert alert-success mb-0">
                                    <i class="fa-solid fa-circle-check me-2"></i>
                                    Không có cảnh báo hạn sử dụng.
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning mb-0">
                                    Cần kiểm tra các lô hàng được cảnh báo.
                                    Không xuất hàng đã hết hạn cho sản xuất
                                    hoặc khách hàng.
                                </div>
                            <?php endif; ?>

                            <?php endif; ?>

                        </div>
                    </div>
                </div>

            </div>

            <?php if ($isDefective): ?>

            <!-- TỒN KHO CÁCH LY -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-boxes-stacked text-danger me-2"></i>
                        Hàng đang tồn trong kho cách ly
                    </h6>

                    <a href="<?= BASE_URL ?>/pages/inventory/"
                       class="small text-decoration-none">
                        Xem toàn bộ tồn kho &rarr;
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" data-paginate="false">
                        <thead>
                            <tr>
                                <th>Mã hàng</th>
                                <th>Tên hàng hóa</th>
                                <th>Số lô</th>
                                <th>Vị trí</th>
                                <th>Số lượng tồn</th>
                                <th>Hạn sử dụng</th>
                                <th>Trạng thái QC</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php
                            $quarantineQcLabels = [
                                'PENDING' => ['Chờ QC', 'warning'],
                                'REJECTED' => ['Không đạt', 'danger'],
                                'PASSED' => ['Đạt QC', 'success']
                            ];
                            ?>

                            <?php foreach ($quarantineItems as $item): ?>

                                <?php
                                $qc = $quarantineQcLabels[$item['qc_status']]
                                    ?? [$item['qc_status'], 'secondary'];
                                ?>

                                <tr>
                                    <td class="fw-semibold">
                                        <?= wmsEsc($item['sku']) ?>
                                    </td>
                                    <td><?= wmsEsc($item['name']) ?></td>
                                    <td><?= wmsEsc($item['lot_number']) ?></td>
                                    <td>
                                        <code><?= wmsEsc($item['location_code']) ?></code>
                                    </td>
                                    <td class="fw-bold text-danger">
                                        <?= number_format((float) $item['quantity'], 0, ',', '.') ?>
                                        <?= wmsEsc($item['unit']) ?>
                                    </td>
                                    <td>
                                        <?= date('d/m/Y', strtotime($item['expiry_date'])) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $qc[1] ?>">
                                            <?= wmsEsc($qc[0]) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                            <?php if (!$quarantineItems): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Hiện chưa có hàng tồn trong kho cách ly.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- HỒ SƠ HÀNG LỖI -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>
                        Hồ sơ hàng lỗi gần đây
                    </h6>

                    <a href="<?= BASE_URL ?>/pages/defective/"
                       class="small text-decoration-none">
                        Xem tất cả &rarr;
                    </a>
                </div>

                <?php
                $defectStatusLabels = [
                    'OPEN' => ['Chờ kiểm định', 'warning'],
                    'QC_DONE' => ['Đã kiểm định', 'primary'],
                    'COMPLETED' => ['Đã đóng hồ sơ', 'success'],
                    'CANCELLED' => ['Đã hủy hồ sơ', 'secondary']
                ];

                $defectDispositionLabels = [
                    'PENDING_QC' => 'Chờ kiểm định',
                    'RETURN_TO_SUPPLIER' => 'Trả nhà cung cấp',
                    'REWORK_WORKSHOP' => 'Chuyển xưởng tái chế',
                    'RESTOCK_GOODS' => 'Đề xuất nhập lại',
                    'MOVE_TO_DEFECTIVE' => 'Chuyển kho cách ly',
                    'DISPOSED' => 'Hủy hàng',
                    'MULTIPLE' => 'Nhiều phương án'
                ];
                ?>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" data-paginate="false">
                        <thead>
                            <tr>
                                <th>Mã hồ sơ</th>
                                <th>Hàng hóa</th>
                                <th>Số lượng hồ sơ</th>
                                <th>Phương án xử lý</th>
                                <th>Ngày lập</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($staffRecentDefective as $item): ?>

                                <?php
                                $status = $defectStatusLabels[$item['status']]
                                    ?? [$item['status'], 'secondary'];
                                ?>

                                <tr>
                                    <td class="fw-semibold text-primary">
                                        <?= wmsEsc($item['record_code']) ?>
                                    </td>
                                    <td>
                                        <strong><?= wmsEsc($item['sku']) ?></strong>
                                        <div class="small text-muted">
                                            <?= wmsEsc($item['name']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?= number_format((float) $item['quantity'], 0, ',', '.') ?>
                                        <?= wmsEsc($item['unit']) ?>
                                    </td>
                                    <td>
                                        <?= wmsEsc(
                                            $defectDispositionLabels[$item['disposition']]
                                            ?? $item['disposition']
                                        ) ?>
                                    </td>
                                    <td>
                                        <?= date('d/m/Y H:i', strtotime($item['created_at'])) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $status[1] ?>">
                                            <?= wmsEsc($status[0]) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                            <?php if (!$staffRecentDefective): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Chưa có hồ sơ hàng lỗi thuộc kho này.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php else: ?>

            <!-- DANH SÁCH LÔ CẬN HẠN -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-hourglass-half text-warning me-2"></i>
                        Lô hàng cần chú ý
                    </h6>

                    <a href="<?= BASE_URL ?>/pages/inventory/" class="small text-decoration-none">
                        Tra cứu tồn kho &rarr;
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" data-paginate="false">
                        <thead>
                            <tr>
                                <th>Mã SKU</th>
                                <th>Tên hàng hóa</th>
                                <th>Số lô</th>
                                <th>Tồn kho</th>
                                <th>Hạn sử dụng</th>
                                <th>Tình trạng</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($staffExpiryAlerts as $item): ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <?= wmsEsc($item['sku']) ?>
                                    </td>

                                    <td><?= wmsEsc($item['name']) ?></td>

                                    <td><?= wmsEsc($item['lot_number']) ?></td>

                                    <td>
                                        <?= number_format((float) $item['quantity'], 0, ',', '.') ?>
                                        <?= wmsEsc($item['unit']) ?>
                                    </td>

                                    <td>
                                        <?= date('d/m/Y', strtotime($item['expiry_date'])) ?>
                                    </td>

                                    <td>
                                        <?php if ((int) $item['days_left'] < 0): ?>
                                            <span class="badge bg-danger">
                                                Đã hết hạn
                                            </span>
                                        <?php elseif ((int) $item['days_left'] === 0): ?>
                                            <span class="badge bg-danger">
                                                Hết hạn hôm nay
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">
                                                Còn <?= (int) $item['days_left'] ?> ngày
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($staffExpiryAlerts)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Không có lô hàng cận hạn hoặc quá hạn.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php endif; ?>

            <!-- CHỨNG TỪ GẦN ĐÂY -->
            <?php
            $staffStatusLabels = [
                'PENDING' => ['Chờ xử lý', 'warning'],
                'DRAFT' => ['Bản nháp', 'secondary'],
                'WAITING_APPROVAL' => ['Chờ phê duyệt', 'warning'],
                'APPROVED' => ['Đã phê duyệt', 'primary'],
                'RECEIVED' => ['Đã nhập kho', 'success'],
                'ISSUED' => ['Đã xuất kho', 'success'],
                'REJECTED' => ['Từ chối', 'danger'],
                'CANCELLED' => ['Đã hủy', 'secondary']
            ];
            ?>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-file-lines text-primary me-2"></i>
                        Chứng từ nhập xuất gần đây
                    </h6>

                    <a href="<?= BASE_URL ?>/pages/documents/" class="small text-decoration-none">
                        Xem tất cả &rarr;
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" data-paginate="false">
                        <thead>
                            <tr>
                                <th>Mã chứng từ</th>
                                <th>Loại chứng từ</th>
                                <th>Thời gian lập</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Chi tiết</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($staffRecentDocuments as $doc): ?>

                                <?php
                                $statusInfo = $staffStatusLabels[$doc['status']]
                                    ?? [$doc['status'], 'secondary'];
                                ?>

                                <tr>
                                    <td class="fw-semibold text-primary">
                                        <?= wmsEsc($doc['code']) ?>
                                    </td>

                                    <td>
                                        <?= $doc['doc_type'] === 'receipt'
                                            ? 'Phiếu nhập kho'
                                            : 'Phiếu xuất kho' ?>
                                    </td>

                                    <td class="text-muted small">
                                        <?= date('d/m/Y H:i', strtotime($doc['created_at'])) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $statusInfo[1] ?>">
                                            <?= wmsEsc($statusInfo[0]) ?>
                                        </span>
                                    </td>

                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>/pages/documents/stock_detail.php?type=<?= $doc['doc_type'] ?>&id=<?= (int) $doc['id'] ?>"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="fa-regular fa-eye"></i>
                                            Xem
                                        </a>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                            <?php if (empty($staffRecentDocuments)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Kho chưa có chứng từ nhập xuất.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- BIỂU ĐỒ DỮ LIỆU THẬT -->
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const canvas = document.getElementById('staffWeeklyChart');

                    if (!canvas) return;

                    if (typeof Chart === 'undefined') {
                        const message = document.createElement('div');
                        message.className = 'text-muted text-center py-4';
                        message.textContent = 'Không thể tải thư viện biểu đồ.';
                        canvas.replaceWith(message);
                        return;
                    }

                    new Chart(canvas, {
                        type: 'bar',
                        data: {
                            labels: <?= json_encode($staffChartLabels) ?>,
                            datasets: [
                                {
                                    label: <?= json_encode($isDefective ? 'Tiếp nhận hàng lỗi' : 'Phiếu nhập') ?>,
                                    data: <?= json_encode($staffChartReceipts) ?>,
                                    backgroundColor: '#2563eb',
                                    borderRadius: 5
                                },
                                {
                                    label: <?= json_encode($isDefective ? 'Xuất xử lý hàng lỗi' : 'Phiếu xuất') ?>,
                                    data: <?= json_encode($staffChartIssues) ?>,
                                    backgroundColor: '#f59e0b',
                                    borderRadius: 5
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            }
                        }
                    });
                });
            </script>

        <?php endif; ?>

    </div>

    <?php
    include __DIR__ . '/../../includes/footer.php';
    exit;
}

$executiveDashboard = null;
$executiveDashboardError = '';
$flashMessage = consumeFlashMessage();
$stats = [
    'total_skus' => 0,
    'inventory_lines' => 0,
    'pending_actions' => 0,
    'fefo_alerts' => 0,
];
$dashboardActions = [];
$fefoAlerts = [];
$recentTransactions = [];
$visibleTransactions = [];
$canViewExecutiveReport = false;

if ($currentUser['role'] === ROLE_ADMIN) {
    include __DIR__ . '/../../includes/header.php';
    include __DIR__ . '/../../includes/sidebar.php';
    include __DIR__ . '/../../includes/navbar.php';
    ?>
    <div class="page-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 bg-white p-3 rounded-3 border mb-4">
            <div>
                <h4 class="fw-bold mb-1">Quản trị hệ thống</h4>
                <div class="small text-muted">Xin chào
                    <?= htmlspecialchars($currentUser['fullname'], ENT_QUOTES, 'UTF-8') ?>. Tài khoản chỉ được quản lý tài
                    khoản và phân quyền.
                </div>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6 col-xl-4">
                <a href="<?= BASE_URL ?>/pages/users/" class="quick-action-btn">
                    <i class="fa-solid fa-users-gear text-danger"></i>
                    <span>Quản lý tài khoản & phân quyền</span>
                    <small class="text-muted">Tạo, khóa và cập nhật tài khoản</small>
                </a>
            </div>
        </div>
    </div>
    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <?php exit; ?>
<?php }

if ($currentUser['role'] === ROLE_DIRECTOR) {
    $pdo = Database::getConnection();
    if ($pdo === null) {
        $executiveDashboardError = 'Không thể kết nối cơ sở dữ liệu để tải số liệu quản trị.';
    } else {
        try {
            $executiveDashboard = $pdo->query(
                "SELECT
                    (SELECT COUNT(*) FROM warehouses WHERE status = 'ACTIVE') AS active_warehouses,
                    (SELECT COUNT(*) FROM products WHERE status = 'ACTIVE') AS active_skus,
                    (SELECT COUNT(*) FROM inventory WHERE quantity > 0 AND warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))) AS stock_positions,
                    (SELECT COALESCE(SUM(i.quantity * p.cost_price), 0)
                     FROM inventory i INNER JOIN products p ON p.id = i.product_id WHERE i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))) AS inventory_value,
                    (SELECT COUNT(*) FROM inventory_audits WHERE status = 'WAITING_DIRECTOR') AS pending_audits,
                    (SELECT COUNT(*) FROM (
                        SELECT p.id
                        FROM products p
                        LEFT JOIN inventory i ON i.product_id = p.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> 'DEFECTIVE_RETURN' AND status = 'ACTIVE' AND is_audit_locked = 0) AND i.lot_id IN (SELECT id FROM product_lots WHERE qc_status = 'PASSED' AND expiry_date >= CURDATE())
                        WHERE p.status = 'ACTIVE'
                        GROUP BY p.id, p.min_stock
                        HAVING COALESCE(SUM(i.quantity - i.reserved_quantity), 0) < p.min_stock
                    ) low_stock_products) AS low_stock_skus,
                    (SELECT COUNT(*) FROM (
                        SELECT l.id
                        FROM product_lots l
                        INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0 AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
                        WHERE l.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                        GROUP BY l.id
                    ) expiring_lots) AS expiring_lots"
            )->fetch();
            $executiveDashboard['overdue_lots'] = $pdo->query(
                'SELECT COUNT(DISTINCT l.id)
                 FROM product_lots l
                 INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0 AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
                 WHERE l.expiry_date < CURDATE()'
            )->fetchColumn();
            $executiveDashboard['recent_logs'] = $pdo->query(
                'SELECT l.action, l.module, l.record_id, l.details, l.created_at, u.fullname
                 FROM audit_logs l
                 LEFT JOIN users u ON u.id = l.user_id
                 ORDER BY l.created_at DESC, l.id DESC
                 LIMIT 5'
            )->fetchAll();
        } catch (Throwable $exception) {
            error_log('Executive dashboard query failed: ' . $exception->getMessage());
            $executiveDashboard = null;
            $executiveDashboardError = 'Không thể tải bảng điều khiển quản trị từ database.';
        }
    }
}

$roleDashboard = [
    ROLE_ADMIN => ['title' => 'Không gian quản trị hệ thống', 'description' => 'Theo dõi tổng quan vận hành và các phân hệ được cấp quyền quản trị.'],
    ROLE_DIRECTOR => ['title' => 'Tổng quan dành cho Ban Giám đốc', 'description' => 'Theo dõi tình hình kho, cảnh báo và các biên bản kiểm kê cần phê duyệt.'],
    ROLE_MANAGER => ['title' => 'Trung tâm điều phối kho', 'description' => 'Điều phối nhập xuất, lập biên bản kiểm kê, xác minh số đếm và duyệt chứng từ kho.'],
    ROLE_STAFF => ['title' => 'Không gian làm việc của Nhân viên kho', 'description' => 'Thực hiện nghiệp vụ nhập xuất được phân công, tra cứu tồn, quét mã và nhập số đếm kiểm kê.'],
    ROLE_QC => ['title' => 'Không gian kiểm soát chất lượng', 'description' => 'Tra cứu lô hàng và theo dõi thông tin nhập kho phục vụ kiểm định QA/QC.'],
    ROLE_PROCUREMENT => ['title' => 'Không gian nghiệp vụ Mua hàng', 'description' => 'Theo dõi tồn kho và thông tin nhập nguyên liệu phục vụ kế hoạch mua hàng.'],
    ROLE_WORKSHOP => ['title' => 'Không gian Xưởng sản xuất', 'description' => 'Theo dõi nguyên liệu cấp cho sản xuất và thông tin nhập thành phẩm.'],
    ROLE_PLANNING => ['title' => 'Không gian Lập kế hoạch', 'description' => 'Theo dõi tồn kho và các lô nguyên liệu phục vụ kế hoạch sản xuất.'],
    ROLE_SALES => ['title' => 'Không gian nghiệp vụ Bán hàng', 'description' => 'Tra cứu tồn thành phẩm và theo dõi thông tin xuất hàng phân phối.'],
];
$executiveActionLabels = [
    'INITIALIZE' => 'Khởi tạo',
    'LOGIN' => 'Đăng nhập',
    'LOGIN_FAILED' => 'Đăng nhập thất bại',
    'LOGOUT' => 'Đăng xuất',
    'APPROVE' => 'Phê duyệt',
    'REJECT' => 'Từ chối',
    'INSERT' => 'Thêm mới',
    'UPDATE' => 'Cập nhật',
    'DELETE' => 'Xóa',
];
$executiveModuleLabels = [
    'SYSTEM' => 'Hệ thống',
    'AUTHENTICATION' => 'Xác thực',
    'WAREHOUSE' => 'Danh mục kho',
    'INVENTORY_AUDIT' => 'Biên bản kiểm kê',
    'PRODUCTION_PLANNING' => 'Kế hoạch sản xuất',
];
$dashboardActions = [
    ['page' => 'receipts_raw', 'label' => 'Nhập nguyên liệu (PO)', 'detail' => 'FR-06', 'icon' => 'fa-cart-flatbed', 'color' => 'primary', 'url' => '/pages/receipts/?type=raw'],
    ['page' => 'issues_raw', 'label' => 'Xuất nguyên liệu (FEFO)', 'detail' => 'FR-07', 'icon' => 'fa-truck-ramp-box', 'color' => 'warning', 'url' => '/pages/issues/?type=raw'],
    ['page' => 'receipts_finished', 'label' => 'Nhập thành phẩm', 'detail' => 'FR-08', 'icon' => 'fa-boxes-packing', 'color' => 'info', 'url' => '/pages/receipts/?type=finished'],
    ['page' => 'issues_finished', 'label' => 'Xuất thành phẩm', 'detail' => 'FR-09', 'icon' => 'fa-truck-fast', 'color' => 'success', 'url' => '/pages/issues/?type=finished'],
    ['page' => 'audits', 'label' => 'Phê duyệt biên bản kiểm kê', 'detail' => 'FR-15', 'icon' => 'fa-clipboard-check', 'color' => 'danger', 'url' => '/pages/audits/'],
    ['page' => 'reports', 'label' => 'Báo cáo quản trị', 'detail' => 'FR-17', 'icon' => 'fa-chart-line', 'color' => 'success', 'url' => '/pages/reports/'],
    ['page' => 'audit_logs', 'label' => 'Nhật ký hệ thống', 'detail' => 'FR-18', 'icon' => 'fa-clock-rotate-left', 'color' => 'dark', 'url' => '/pages/audit_logs/'],
    ['page' => 'warehouses', 'label' => 'Danh mục kho', 'detail' => 'FR-02', 'icon' => 'fa-warehouse', 'color' => 'secondary', 'url' => '/pages/warehouses/'],
    ['page' => 'inventory', 'label' => 'Tra cứu tồn kho', 'detail' => 'FR-12, FR-14', 'icon' => 'fa-cubes', 'color' => 'primary', 'url' => '/pages/inventory/'],
    ['page' => 'scanner', 'label' => 'Quét Barcode/QR', 'detail' => 'NFR-10', 'icon' => 'fa-qrcode', 'color' => 'info', 'url' => '/pages/scanner/'],
];
$auditActionLabels = [
    ROLE_ADMIN => 'Quản lý kiểm kê',
    ROLE_DIRECTOR => 'Phê duyệt biên bản kiểm kê',
    ROLE_MANAGER => 'Lập / xác minh biên bản kiểm kê',
    ROLE_STAFF => 'Nhập kết quả kiểm kê',
];
$roleIntro = $roleDashboard[$currentUser['role']] ?? $roleDashboard[ROLE_STAFF];

// Các chỉ số và giao dịch trên Dashboard là dữ liệu mẫu phục vụ trình diễn.
$stats = [
    'total_skus' => 5,
    'inventory_lines' => 5,
    'pending_actions' => 2,
    'fefo_alerts' => 2,
];

// 11 Kho chuẩn FR-02
$warehouses = WAREHOUSES_DEF;
$warehouseStats = [
    'KNL-01' => ['used' => 1850, 'cap' => 2500, 'items' => 12],
    'KNL-02' => ['used' => 920, 'cap' => 1800, 'items' => 18],
    'KNL-03' => ['used' => 410, 'cap' => 800, 'items' => 9],
    'KNL-04' => ['used' => 2250, 'cap' => 3000, 'items' => 24],
    'KNL-05' => ['used' => 1340, 'cap' => 2000, 'items' => 16],
    'KTP-01' => ['used' => 2860, 'cap' => 3500, 'items' => 22],
    'KTP-02' => ['used' => 2450, 'cap' => 4000, 'items' => 19],
    'KTP-03' => ['used' => 2180, 'cap' => 3000, 'items' => 27],
    'KTP-04' => ['used' => 510, 'cap' => 900, 'items' => 8],
    'KTP-05' => ['used' => 1720, 'cap' => 2800, 'items' => 14],
    'KHL-01' => ['used' => 180, 'cap' => 1500, 'items' => 5],
];

// Danh sách cảnh báo FEFO (Lô hàng sắp hết hạn) - FR-07, FR-13
$fefoAlerts = [
    [
        'sku' => 'NVL-COCA-01',
        'name' => 'Nước cốt cô đặc hương Coca-Cola',
        'lot' => 'LOT-CONC-2026-044',
        'warehouse' => 'KNL-02',
        'location' => 'KNL02-A-R01-S01-B01',
        'qty' => 240,
        'unit' => 'Kg',
        'expiry' => '2026-11-12',
        'days_left' => 11,
        'priority' => 'CRITICAL'
    ],
    [
        'sku' => 'NVL-SIRO-01',
        'name' => 'Siro nền Coca-Cola',
        'lot' => 'LOT-SIRO-2026-110',
        'warehouse' => 'KNL-01',
        'location' => 'KNL01-A-R01-S01-B01',
        'qty' => 420,
        'unit' => 'Kg',
        'expiry' => '2026-11-20',
        'days_left' => 19,
        'priority' => 'HIGH'
    ],
];

// Danh sách tiến độ phiếu gần đây (FR-19)
$recentTransactions = [
    [
        'code' => 'PN-NVL-2026-1101',
        'type' => 'Nhập đường tinh luyện (PO)',
        'type_badge' => 'primary',
        'ref' => 'PO-2026-11-001',
        'warehouse' => 'Kho nguyên liệu 01 (KNL-01)',
        'creator' => 'Nguyễn Nhân Viên (Thủ kho)',
        'time' => '10 phút trước',
        'status' => 'Đã kiểm định QC Đạt',
        'status_badge' => 'success'
    ],
    [
        'code' => 'PX-NVL-2026-0189',
        'type' => 'Cấp siro cho dây chuyền',
        'type_badge' => 'warning text-dark',
        'ref' => 'YC-PHACHE-042',
        'warehouse' => 'Kho nguyên liệu 02 (KNL-02)',
        'creator' => 'Lê Quản Lý Kho',
        'time' => '45 phút trước',
        'status' => 'Chờ duyệt xuất',
        'status_badge' => 'warning text-dark'
    ],
    [
        'code' => 'PN-TP-2026-0078',
        'type' => 'Nhập Coca-Cola thành phẩm',
        'type_badge' => 'info',
        'ref' => 'LSX-2026-109',
        'warehouse' => 'Kho thành phẩm 01 (KTP-01)',
        'creator' => 'Đặng Quản Đốc (Xưởng 1)',
        'time' => '2 giờ trước',
        'status' => 'Chờ QC kiểm định',
        'status_badge' => 'secondary'
    ],
    [
        'code' => 'PX-TP-2026-0231',
        'type' => 'Xuất nước ngọt phân phối',
        'type_badge' => 'success',
        'ref' => 'DH-NPP-2026-01',
        'warehouse' => 'Kho thành phẩm 03 (KTP-03)',
        'creator' => 'Đỗ Chuyên Viên (Sales)',
        'time' => '4 giờ trước',
        'status' => 'Đã xuất hàng',
        'status_badge' => 'primary'
    ],
    [
        'code' => 'DC-2026-0045',
        'type' => 'Điều chuyển nội bộ',
        'type_badge' => 'dark',
        'ref' => 'DC-KNL01->04',
        'warehouse' => 'KNL-01 &rarr; KNL-04',
        'creator' => 'Lê Quản Lý Kho',
        'time' => 'Hôm qua',
        'status' => 'Đang vận chuyển',
        'status_badge' => 'info'
    ],
];
$transactionsByRole = [
    ROLE_QC => [0, 2],
    ROLE_PROCUREMENT => [0],
    ROLE_WORKSHOP => [1, 2],
    ROLE_PLANNING => [1],
    ROLE_SALES => [3],
];
$visibleTransactions = in_array($currentUser['role'], [ROLE_ADMIN, ROLE_DIRECTOR, ROLE_MANAGER, ROLE_STAFF], true)
    ? $recentTransactions
    : array_intersect_key($recentTransactions, array_flip($transactionsByRole[$currentUser['role']] ?? []));
$canViewExecutiveReport = hasRole(ROLE_DIRECTOR, ROLE_MANAGER);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<?php if ($currentUser['role'] === ROLE_DIRECTOR): ?>
    <div class="page-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 bg-white p-3 rounded-3 border mb-4">
            <div>
                <h4 class="fw-bold mb-1">Tổng quan Ban Giám đốc</h4>
                <div class="small text-muted">
                    Xin chào <?= htmlspecialchars($currentUser['fullname'], ENT_QUOTES, 'UTF-8') ?>.
                    Số liệu được truy vấn trực tiếp từ database; không dùng KPI hoặc giao dịch minh họa.
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/pages/reports/" class="btn btn-primary btn-sm"><i
                        class="fa-solid fa-chart-line me-1"></i>Báo cáo quản trị</a>
                <a href="<?= BASE_URL ?>/pages/audit_logs/" class="btn btn-outline-secondary btn-sm"><i
                        class="fa-solid fa-clock-rotate-left me-1"></i>Nhật ký hệ thống</a>
                <a href="<?= BASE_URL ?>/pages/audits/" class="btn btn-outline-warning btn-sm"><i
                        class="fa-solid fa-clipboard-check me-1"></i>Biên bản chờ duyệt</a>
                <a href="<?= BASE_URL ?>/pages/warehouses/" class="btn btn-outline-primary btn-sm"><i
                        class="fa-solid fa-warehouse me-1"></i>Danh mục kho</a>
                <a href="<?= BASE_URL ?>/pages/inventory/" class="btn btn-outline-primary btn-sm"><i
                        class="fa-solid fa-cubes me-1"></i>Tra cứu tồn kho</a>
            </div>
        </div>

        <?php if ($executiveDashboardError !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($executiveDashboardError, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php elseif ($executiveDashboard !== null): ?>
            <?php
            $executiveCards = [
                ['label' => 'Kho đang hoạt động', 'value' => $executiveDashboard['active_warehouses'], 'icon' => 'fa-warehouse', 'color' => 'primary'],
                ['label' => 'SKU đang hoạt động', 'value' => $executiveDashboard['active_skus'], 'icon' => 'fa-boxes-stacked', 'color' => 'success'],
                ['label' => 'Vị trí có hàng', 'value' => $executiveDashboard['stock_positions'], 'icon' => 'fa-location-dot', 'color' => 'info'],
                ['label' => 'Giá trị tồn theo giá vốn', 'value' => formatCurrency((float) $executiveDashboard['inventory_value']), 'icon' => 'fa-coins', 'color' => 'secondary'],
                ['label' => 'Biên bản chờ duyệt', 'value' => $executiveDashboard['pending_audits'], 'icon' => 'fa-clipboard-check', 'color' => 'warning'],
                ['label' => 'SKU dưới mức tối thiểu', 'value' => $executiveDashboard['low_stock_skus'], 'icon' => 'fa-triangle-exclamation', 'color' => 'danger'],
                ['label' => 'Lô cận hạn trong 60 ngày', 'value' => $executiveDashboard['expiring_lots'], 'icon' => 'fa-hourglass-half', 'color' => 'warning'],
                ['label' => 'Lô đã quá hạn còn tồn', 'value' => $executiveDashboard['overdue_lots'], 'icon' => 'fa-calendar-xmark', 'color' => 'danger'],
            ];
            ?>
            <div class="row g-3 mb-4">
                <?php foreach ($executiveCards as $card): ?>
                    <div class="col-sm-6 col-xl-3">
                        <div class="stat-card <?= $card['color'] ?> h-100">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="stat-label"><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="stat-value mt-2">
                                        <?= htmlspecialchars((string) $card['value'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                                <div class="icon-box"><i
                                        class="fa-solid <?= htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8') ?>"></i></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="row g-3">
                <div class="col-xl-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <strong>Nhật ký thao tác gần đây</strong>
                            <a href="<?= BASE_URL ?>/pages/audit_logs/" class="small text-decoration-none">Xem toàn bộ
                                &rarr;</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" data-paginate="false">
                                <thead>
                                    <tr>
                                        <th>Thời gian</th>
                                        <th>Người thực hiện</th>
                                        <th>Thao tác</th>
                                        <th>Phân hệ</th>
                                        <th>Chi tiết</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($executiveDashboard['recent_logs'] as $log): ?>
                                        <tr>
                                            <td class="text-nowrap small">
                                                <?= htmlspecialchars(date('d/m/Y H:i', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                            <td><?= htmlspecialchars($log['fullname'] ?? 'Hệ thống', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span
                                                    class="badge text-bg-secondary"><?= htmlspecialchars($executiveActionLabels[$log['action']] ?? $log['action'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($executiveModuleLabels[$log['module']] ?? $log['module'], ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                            <td class="small"><?= htmlspecialchars($log['details'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if ($executiveDashboard['recent_logs'] === []): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Chưa có nhật ký hệ thống.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white fw-bold">Truy cập nhanh</div>
                        <div class="list-group list-group-flush">
                            <a href="<?= BASE_URL ?>/pages/reports/" class="list-group-item list-group-item-action"><i
                                    class="fa-solid fa-chart-line text-primary me-2"></i>Báo cáo quản trị</a>
                            <a href="<?= BASE_URL ?>/pages/audit_logs/" class="list-group-item list-group-item-action"><i
                                    class="fa-solid fa-clock-rotate-left text-secondary me-2"></i>Tra cứu nhật ký hệ thống</a>
                            <a href="<?= BASE_URL ?>/pages/audits/" class="list-group-item list-group-item-action"><i
                                    class="fa-solid fa-clipboard-check text-warning me-2"></i>Phê duyệt biên bản kiểm kê</a>
                            <a href="<?= BASE_URL ?>/pages/warehouses/" class="list-group-item list-group-item-action"><i
                                    class="fa-solid fa-warehouse text-primary me-2"></i>Danh mục kho (chỉ xem)</a>
                            <a href="<?= BASE_URL ?>/pages/inventory/" class="list-group-item list-group-item-action"><i
                                    class="fa-solid fa-cubes text-primary me-2"></i>Tra cứu tồn kho</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <?php exit; ?>
<?php endif; ?>

<div class="page-container">
    <?php if ($flashMessage !== null): ?>
        <div class="alert alert-<?= htmlspecialchars($flashMessage['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show"
            role="alert">
            <?= htmlspecialchars($flashMessage['message'], ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    <?php endif; ?>

    <!-- 1. BĂNG CHÀO MỪNG & TRẠNG THÁI HỆ THỐNG -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-3 border">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <?= htmlspecialchars($roleIntro['title']) ?>
            </h4>
            <div class="text-muted small">
                Xin chào <?= htmlspecialchars($currentUser['fullname']) ?>.
                <span
                    class="badge bg-<?= ROLES_LIST[$currentUser['role']]['badge'] ?>"><?= htmlspecialchars($currentUser['role_name']) ?></span>
                &bull; <?= htmlspecialchars($roleIntro['description']) ?>
            </div>
        </div>
        <div class="d-flex gap-2">
            <?php if (canAccessPage('scanner')): ?>
                <a href="<?= BASE_URL ?>/pages/scanner/" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-qrcode me-1"></i> Quét Barcode/QR
                </a>
            <?php endif; ?>
            <?php if (canAccessPage('receipts_raw')): ?>
                <a href="<?= BASE_URL ?>/pages/receipts/?type=raw" class="btn btn-primary btn-sm shadow-sm">
                    <i class="fa-solid fa-plus me-1"></i> Lập Phiếu Nhập
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2. THẺ CHỈ SỐ KPI VẬN HÀNH (EXECUTIVE METRICS) -->
    <div class="row g-3 mb-4">
        <!-- Tổng SKU -->
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card primary">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Mặt hàng & nguyên liệu (SKU)</div>
                        <div class="stat-value mt-2"><?= number_format($stats['total_skus']) ?></div>
                        <div class="small text-muted mt-1">
                            <span class="text-muted fw-semibold">Dữ liệu mẫu</span>
                        </div>
                    </div>
                    <div class="icon-box">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tồn kho tổng -->
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card success">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Dòng tồn kho đang quản lý</div>
                        <div class="stat-value mt-2"><?= number_format($stats['inventory_lines']) ?></div>
                        <div class="small text-muted mt-1">
                            Theo mặt hàng, lô và vị trí
                        </div>
                    </div>
                    <div class="icon-box">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Phiếu chờ xử lý -->
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card warning">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Phiếu Chờ Duyệt (FR-19)</div>
                        <div class="stat-value mt-2"><?= $stats['pending_actions'] ?></div>
                        <div class="small text-warning fw-semibold mt-1">
                            <i class="fa-solid fa-clock"></i> Cần điều phối ngay
                        </div>
                    </div>
                    <div class="icon-box">
                        <i class="fa-solid fa-file-circle-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cảnh báo Cận HSD (FEFO) -->
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card danger">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Lô nguyên liệu cận hạn (FR-13)</div>
                        <div class="stat-value mt-2 text-danger"><?= $stats['fefo_alerts'] ?> Lô</div>
                        <div class="small text-danger fw-semibold mt-1">
                            <i class="fa-solid fa-triangle-exclamation"></i> Ưu tiên xuất FEFO
                        </div>
                    </div>
                    <div class="icon-box">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. THAO TÁC NGHIỆP VỤ NHANH (QUICK ACTIONS FOR TEAM TESTING) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="card-title fw-bold mb-0 text-uppercase"
                    style="font-size: 0.8rem; letter-spacing: 0.05em; color: #64748b;">
                    <i class="fa-solid fa-bolt text-warning me-1"></i> Điều Hướng Thao Tác Nghiệp Vụ Nhanh (FR-06 &rarr;
                    FR-15)
                </h6>
                <span class="text-muted small">Hiển thị theo quyền tài khoản</span>
            </div>
            <div class="row g-2">
                <?php foreach ($dashboardActions as $action): ?>
                    <?php if (canAccessPage($action['page'])): ?>
                        <?php $actionLabel = $action['page'] === 'audits' ? ($auditActionLabels[$currentUser['role']] ?? $action['label']) : $action['label']; ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <a href="<?= BASE_URL . $action['url'] ?>" class="quick-action-btn">
                                <i
                                    class="fa-solid <?= htmlspecialchars($action['icon']) ?> text-<?= htmlspecialchars($action['color']) ?>"></i>
                                <span><?= htmlspecialchars($actionLabel) ?></span>
                                <small class="text-muted"
                                    style="font-size: 0.7rem;"><?= htmlspecialchars($action['detail']) ?></small>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- 4. KHỐI GIỮA: SƠ ĐỒ 11 KHO & CẢNH BÁO FEFO -->
    <div class="row g-3 mb-4">
        <!-- 4.1. TÌNH TRẠNG LẤP ĐẦY 11 KHO (FR-02) -->
        <?php if (canAccessPage('warehouses')): ?>
            <div class="col-xl-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0">
                            <i class="fa-solid fa-warehouse text-primary me-2"></i>Tình Trạng 11 Kho Nguyên liệu & Nước ngọt
                            (FR-02)
                        </h6>
                        <a href="<?= BASE_URL ?>/pages/warehouses/" class="btn btn-sm btn-link text-decoration-none">Xem chi
                            tiết &rarr;</a>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <!-- Nhóm 5 Kho Nguyên Liệu -->
                            <div class="col-12">
                                <div class="small fw-bold text-uppercase text-muted mb-2">
                                    <i class="fa-solid fa-cubes text-secondary me-1"></i> 5 Kho nguyên liệu & bao bì (KNL-01
                                    &rarr; KNL-05)
                                </div>
                                <div class="row g-2">
                                    <?php for ($i = 0; $i < 5; $i++):
                                        $wh = $warehouses[$i];
                                        $st = $warehouseStats[$wh['code']];
                                        $pct = round(($st['used'] / $st['cap']) * 100);
                                        $barColor = $pct > 85 ? 'bg-danger' : ($pct > 70 ? 'bg-warning' : 'bg-primary');
                                        ?>
                                        <div class="col-md-6 col-lg-4">
                                            <div class="warehouse-meter-card">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="badge bg-secondary badge-type"><?= $wh['code'] ?></span>
                                                    <span
                                                        class="small fw-bold <?= $pct > 85 ? 'text-danger' : 'text-dark' ?>"><?= $pct ?>%</span>
                                                </div>
                                                <div class="text-truncate fw-semibold small mb-2" title="<?= $wh['name'] ?>">
                                                    <?= $wh['name'] ?>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar <?= $barColor ?>" style="width: <?= $pct ?>%;">
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-between text-muted"
                                                    style="font-size: 0.7rem; margin-top: 4px;">
                                                    <span><?= number_format($st['used']) ?> / <?= number_format($st['cap']) ?>
                                                        m³</span>
                                                    <span><?= $st['items'] ?> SKU</span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <!-- Nhóm 5 Kho Thành Phẩm & 1 Kho Hàng Lỗi -->
                            <div class="col-12 mt-3">
                                <div class="small fw-bold text-uppercase text-muted mb-2">
                                    <i class="fa-solid fa-boxes-packing text-success me-1"></i> 5 Kho nước ngọt thành phẩm &
                                    1 Kho cách ly (KTP-01..05 & KHL-01)
                                </div>
                                <div class="row g-2">
                                    <?php for ($i = 5; $i < 11; $i++):
                                        $wh = $warehouses[$i];
                                        $st = $warehouseStats[$wh['code']];
                                        $pct = round(($st['used'] / $st['cap']) * 100);
                                        $isDefective = $wh['code'] === 'KHL-01';
                                        $barColor = $isDefective ? 'bg-danger' : ($pct > 85 ? 'bg-danger' : 'bg-success');
                                        ?>
                                        <div class="col-md-6 col-lg-4">
                                            <div
                                                class="warehouse-meter-card <?= $isDefective ? 'border-danger-subtle bg-danger-subtle bg-opacity-10' : '' ?>">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span
                                                        class="badge <?= $isDefective ? 'bg-danger' : 'bg-success' ?> badge-type"><?= $wh['code'] ?></span>
                                                    <span class="small fw-bold text-dark"><?= $pct ?>%</span>
                                                </div>
                                                <div class="text-truncate fw-semibold small mb-2" title="<?= $wh['name'] ?>">
                                                    <?= $wh['name'] ?>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar <?= $barColor ?>" style="width: <?= $pct ?>%;">
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-between text-muted"
                                                    style="font-size: 0.7rem; margin-top: 4px;">
                                                    <span><?= number_format($st['used']) ?> / <?= number_format($st['cap']) ?>
                                                        m³</span>
                                                    <span><?= $st['items'] ?> SKU</span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- 4.2. CẢNH BÁO HẠN DÙNG & GỢI Ý XUẤT FEFO (FR-07, FR-13) -->
        <div class="<?= canAccessPage('warehouses') ? 'col-xl-5' : 'col-xl-12' ?>">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-hourglass-half text-warning me-2"></i>Gợi Ý Xuất FEFO & Cận HSD (FR-07,
                        13)
                    </h6>
                    <span class="badge bg-warning text-dark">FEFO nguyên liệu</span>
                </div>
                <div class="card-body p-3">
                    <p class="small text-muted mb-3">
                        Hệ thống tự động sắp xếp các lô hàng cận ngày hết hạn nhất để nhân viên kho ưu tiên lập phiếu
                        xuất (First Expired, First Out).
                    </p>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($fefoAlerts as $item): ?>
                            <div class="p-3 border rounded-3 bg-light position-relative">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div>
                                        <span class="badge bg-dark me-1"><?= $item['sku'] ?></span>
                                        <span class="fw-bold text-dark small"><?= $item['name'] ?></span>
                                    </div>
                                    <span
                                        class="badge <?= $item['priority'] === 'CRITICAL' ? 'bg-danger' : 'bg-warning text-dark' ?>">
                                        Còn <?= $item['days_left'] ?> ngày
                                    </span>
                                </div>
                                <div class="small text-muted mt-2 d-flex flex-wrap justify-content-between">
                                    <span>Số Lô: <strong><?= $item['lot'] ?></strong></span>
                                    <span>Tồn: <strong class="text-primary"><?= $item['qty'] ?>
                                            <?= $item['unit'] ?></strong></span>
                                </div>
                                <div class="small text-muted mt-1 d-flex justify-content-between align-items-center">
                                    <span>Vị trí: <code><?= $item['location'] ?></code></span>
                                    <?php if (canAccessPage('issues_raw')): ?>
                                        <a href="<?= BASE_URL ?>/pages/issues/?type=raw&auto_lot=<?= rawurlencode($item['lot']) ?>"
                                            class="btn btn-xs btn-outline-warning text-dark py-0 px-2 fw-semibold"
                                            style="font-size: 0.72rem;">
                                            <i class="fa-solid fa-dolly me-1"></i> Xuất Lô Này
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. BẢNG TIẾN ĐỘ CHỨNG TỪ & BIỂU ĐỒ BÁO CÁO BGĐ (FR-17, FR-19) -->
    <div class="row g-3 mb-4">
        <!-- 5.1. BẢNG THEO DÕI TIẾN ĐỘ CHỨNG TỪ GẦN ĐÂY -->
        <div class="<?= $canViewExecutiveReport ? 'col-xl-8' : 'col-xl-12' ?>">
            <div class="custom-table shadow-sm">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-list-check text-primary me-2"></i>Tiến Độ Xử Lý Phiếu Kho Gần Đây (FR-19)
                    </h6>
                    <a href="<?= BASE_URL ?>/pages/inventory/" class="btn btn-sm btn-link text-decoration-none">Tra cứu
                        tồn kho &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" data-paginate="false">
                        <thead>
                            <tr>
                                <th>Mã Phiếu</th>
                                <th>Nghiệp Vụ</th>
                                <th>Kho Thực Hiện</th>
                                <th>Người Lập</th>
                                <th>Thời Gian</th>
                                <th>Trạng Thái</th>
                                <th class="text-end">Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($visibleTransactions as $tx): ?>
                                <tr>
                                    <td>
                                        <span class="fw-bold text-primary"><?= $tx['code'] ?></span>
                                        <div class="text-muted" style="font-size: 0.7rem;"><?= $tx['ref'] ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $tx['type_badge'] ?>"><?= $tx['type'] ?></span>
                                    </td>
                                    <td><?= $tx['warehouse'] ?></td>
                                    <td>
                                        <div class="small fw-semibold"><?= $tx['creator'] ?></div>
                                    </td>
                                    <td class="text-muted small"><?= $tx['time'] ?></td>
                                    <td>
                                        <span class="badge bg-<?= $tx['status_badge'] ?>"><?= $tx['status'] ?></span>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-light border py-1 px-2" title="Xem chi tiết"
                                            onclick="showToast('Xem chứng từ', 'Đang mở phiếu <?= $tx['code'] ?>', 'info')">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 5.2. BIỂU ĐỒ BÁO CÁO BGĐ (FR-17) -->
        <?php if ($canViewExecutiveReport): ?>
            <div class="col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h6 class="fw-bold mb-0">
                            <i class="fa-solid fa-chart-simple text-primary me-2"></i>Báo Cáo Nhập - Xuất Tuần (FR-17)
                        </h6>
                    </div>
                    <div class="card-body p-3 d-flex flex-column justify-content-center">
                        <canvas id="weeklyFlowChart" height="220"></canvas>
                        <div class="mt-3 text-center small text-muted">
                            Dữ liệu biến động xuất nhập tồn 7 ngày gần nhất
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('weeklyFlowChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'],
                    datasets: [
                        {
                            label: 'Nhập kho (Tấn / ĐV)',
                            data: [42, 58, 35, 62, 70, 25, 12],
                            backgroundColor: '#2563eb',
                            borderRadius: 4
                        },
                        {
                            label: 'Xuất kho (Tấn / ĐV)',
                            data: [35, 48, 50, 45, 65, 30, 8],
                            backgroundColor: '#f59e0b',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 12, font: { size: 11 } }
                        }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }
    });
</script>

<?php
include __DIR__ . '/../../includes/footer.php';
?>