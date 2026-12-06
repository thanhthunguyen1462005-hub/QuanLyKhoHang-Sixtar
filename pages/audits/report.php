<?php
$pageTitle = 'Báo cáo kiểm kê';

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';

requirePageAccess('audits');

if (!hasRole(ROLE_MANAGER, ROLE_DIRECTOR)) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập chức năng này.');
}

$pdo = Database::getConnection();
$isManager = hasRole(ROLE_MANAGER);
$pageUrl = BASE_URL . '/pages/audits/report.php';

$pageError = '';
$eligibleBatches = [];
$reportBatches = [];
$reports = [];
$reportData = null;
$selectedReport = null;
$isPreview = false;

$typeLabels = [
    'PERIODIC' => 'Định kỳ',
    'ADHOC' => 'Đột xuất',
];

function auditReportPositiveId($value)
{
    return filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
}

function auditReportValidDate($value): bool
{
    if (!is_string($value) || $value === '') {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

function auditReportQty($value): string
{
    return number_format((float) $value, 3, ',', '.');
}

/*
|--------------------------------------------------------------------------
| Điều kiện lập báo cáo kiểm kê
|--------------------------------------------------------------------------
| - Đợt kiểm kê đã hoàn thành.
| - Có ít nhất một biên bản kiểm kê.
| - Tất cả biên bản đã được phê duyệt.
| - Kết quả kiểm đếm đầy đủ.
| - Các chênh lệch đã được điều chỉnh tồn kho.
| - Chưa có báo cáo tổng hợp.
*/

function auditReportEligibilitySql(): string
{
    return "
        b.status = 'COMPLETED'

        AND EXISTS (
            SELECT 1
            FROM inventory_audits a
            WHERE a.batch_id = b.id
        )

        AND NOT EXISTS (
            SELECT 1
            FROM audit_reports r
            WHERE r.batch_id = b.id
        )

        AND NOT EXISTS (
            SELECT 1
            FROM inventory_audits a
            WHERE a.batch_id = b.id
              AND (
                  a.status IS NULL
                  OR a.status NOT IN ('APPROVED', 'BALANCED')
                  OR a.approved_by_director IS NULL
              )
        )

        AND (
            b.audit_type = 'PERIODIC'
            OR NOT EXISTS (
                SELECT 1
                FROM inventory_audits a
                WHERE a.batch_id = b.id
                  AND NOT EXISTS (
                      SELECT 1
                      FROM inventory_audit_items ai
                      WHERE ai.audit_id = a.id
                  )
            )
        )

        AND NOT EXISTS (
            SELECT 1
            FROM inventory_audits a
            JOIN inventory_audit_items ai
                ON ai.audit_id = a.id
            WHERE a.batch_id = b.id
              AND (
                  ai.actual_quantity IS NULL
                  OR ai.actual_quantity < 0
                  OR ai.system_quantity < 0
              )
        )

        AND NOT EXISTS (
            SELECT 1
            FROM inventory_audits a
            JOIN inventory_audit_items ai
                ON ai.audit_id = a.id
            WHERE a.batch_id = b.id
              AND ai.actual_quantity <> ai.system_quantity
              AND (
                  (
                      ai.lot_id IS NULL
                      AND (
                          ai.item_condition <> 'UNIDENTIFIED'
                          OR ai.system_quantity <> 0
                          OR TRIM(COALESCE(ai.discrepancy_reason, '')) = ''
                      )
                  )
                  OR (
                      ai.lot_id IS NOT NULL
                      AND NOT EXISTS (
                          SELECT 1
                          FROM inventory_adjustments ia
                          WHERE ia.audit_id = a.id
                            AND ia.warehouse_id = a.warehouse_id
                            AND ia.product_id = ai.product_id
                            AND ia.location_id = ai.location_id
                            AND ia.lot_id = ai.lot_id
                            AND ia.quantity_before = ai.system_quantity
                            AND ia.quantity_after = ai.actual_quantity
                            AND ia.quantity_delta =
                                ai.actual_quantity - ai.system_quantity
                      )
                  )
              )
        )
    ";
}

/*
|--------------------------------------------------------------------------
| Tổng hợp dữ liệu kiểm kê theo đợt
|--------------------------------------------------------------------------
*/

function buildAuditReport(PDO $pdo, int $batchId): array
{
    $batchQuery = $pdo->prepare(
        'SELECT b.id,
                b.batch_code,
                b.title,
                b.audit_type,
                b.start_date,
                b.end_date,
                b.status
         FROM audit_batches b
         WHERE b.id = :batch_id
           AND ' . auditReportEligibilitySql()
    );

    $batchQuery->execute([
        'batch_id' => $batchId,
    ]);

    $batch = $batchQuery->fetch(PDO::FETCH_ASSOC);

    if (!$batch) {
        throw new DomainException(
            'Đợt kiểm kê không đủ điều kiện lập báo cáo hoặc đã có báo cáo.'
        );
    }

    $detailQuery = $pdo->prepare(
        "SELECT
            a.id AS audit_id,
            a.audit_code,
            a.warehouse_id,
            w.code AS warehouse_code,
            w.name AS warehouse_name,
            ai.id AS item_id,
            ai.product_id,
            ai.lot_id,
            p.sku,
            p.name AS product_name,
            p.type AS product_type,
            p.unit,
            l.lot_number,
            ai.system_quantity,
            ai.actual_quantity,
            ai.difference,
            ai.discrepancy_reason
         FROM inventory_audits a
         INNER JOIN warehouses w
            ON w.id = a.warehouse_id
         LEFT JOIN inventory_audit_items ai
            ON ai.audit_id = a.id
         LEFT JOIN products p
            ON p.id = ai.product_id
         LEFT JOIN product_lots l
            ON l.id = ai.lot_id
         WHERE a.batch_id = :batch_id
           AND a.status IN ('APPROVED', 'BALANCED')
         ORDER BY
            w.code ASC,
            a.audit_code ASC,
            p.type ASC,
            p.sku ASC,
            l.lot_number ASC,
            ai.id ASC"
    );

    $detailQuery->execute([
        'batch_id' => $batchId,
    ]);

    $rows = $detailQuery->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        throw new DomainException(
            'Không thể tổng hợp kết quả kiểm kê do dữ liệu không đầy đủ.'
        );
    }

    $warehouseSummary = [];
    $auditIds = [];
    $detailGroups = [];

    foreach ($rows as $row) {

        $warehouseId = (int) $row['warehouse_id'];
        $auditId = (int) $row['audit_id'];

        $auditIds[$auditId] = true;

        if (!isset($warehouseSummary[$warehouseId])) {
            $warehouseSummary[$warehouseId] = [
                'warehouse_id' => $warehouseId,
                'warehouse_code' => $row['warehouse_code'],
                'warehouse_name' => $row['warehouse_name'],
                'audit_codes' => [],
                'total_lines' => 0,
                'surplus_lines' => 0,
                'shortage_lines' => 0,
                'matched_lines' => 0,
                'has_difference' => false,
            ];
        }

        $warehouseSummary[$warehouseId]['audit_codes'][$auditId]
            = $row['audit_code'];

        if ($row['item_id'] === null) {
            continue;
        }

        $systemQty = (float) $row['system_quantity'];
        $actualQty = (float) $row['actual_quantity'];

        $difference = round(
            $actualQty - $systemQty,
            3
        );

        $warehouseSummary[$warehouseId]['total_lines']++;

        if ($difference > 0) {

            $warehouseSummary[$warehouseId]['surplus_lines']++;
            $warehouseSummary[$warehouseId]['has_difference'] = true;

        } elseif ($difference < 0) {

            $warehouseSummary[$warehouseId]['shortage_lines']++;
            $warehouseSummary[$warehouseId]['has_difference'] = true;

        } else {

            $warehouseSummary[$warehouseId]['matched_lines']++;
        }

        /*
         * Tổng hợp cùng biên bản, mặt hàng và mã lô.
         * Không cộng chung các mặt hàng khác đơn vị tính.
         */

        $groupKey = implode(':', [
            $auditId,
            $row['product_id'],
            $row['lot_id'] ?? 'UNKNOWN',
        ]);

        if (!isset($detailGroups[$groupKey])) {
            $detailGroups[$groupKey] = [
                'audit_code' => $row['audit_code'],
                'warehouse_code' => $row['warehouse_code'],
                'warehouse_name' => $row['warehouse_name'],
                'lot_number' => $row['lot_number']
                    ?? 'Chưa xác định lô',
                'sku' => $row['sku'],
                'product_name' => $row['product_name'],
                'product_type' => $row['product_type'],
                'unit' => $row['unit'],
                'system_quantity' => 0,
                'actual_quantity' => 0,
                'difference' => 0,
                'reasons' => [],
            ];
        }

        $detailGroups[$groupKey]['system_quantity'] += $systemQty;
        $detailGroups[$groupKey]['actual_quantity'] += $actualQty;

        $reason = trim((string) $row['discrepancy_reason']);

        if ($reason !== '') {
            $detailGroups[$groupKey]['reasons'][] = $reason;
        }
    }

    $warehousesWithDifference = 0;
    $warehousesWithoutDifference = 0;

    foreach ($warehouseSummary as &$warehouse) {

        $warehouse['audit_codes'] = array_values(
            $warehouse['audit_codes']
        );

        if ($warehouse['has_difference']) {
            $warehousesWithDifference++;
        } else {
            $warehousesWithoutDifference++;
        }
    }

    unset($warehouse);

    foreach ($detailGroups as &$detail) {

        $detail['system_quantity'] = round(
            $detail['system_quantity'],
            3
        );

        $detail['actual_quantity'] = round(
            $detail['actual_quantity'],
            3
        );

        $detail['difference'] = round(
            $detail['actual_quantity']
            - $detail['system_quantity'],
            3
        );

        $detail['discrepancy_reason'] = implode(
            '; ',
            array_unique($detail['reasons'])
        );

        unset($detail['reasons']);
    }

    unset($detail);

    return [
        'batch' => $batch,

        'summary' => [
            'total_warehouses' => count($warehouseSummary),
            'total_audits' => count($auditIds),
            'warehouses_with_difference' => $warehousesWithDifference,
            'warehouses_without_difference' => $warehousesWithoutDifference,
        ],

        'warehouses' => array_values($warehouseSummary),

        'details' => array_values($detailGroups),
    ];
}

/*
|--------------------------------------------------------------------------
| Xử lý lưu báo cáo
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$isManager) {
        http_response_code(403);
        exit('Chỉ Quản lý kho được lập báo cáo kiểm kê.');
    }

    try {

        if (!$pdo instanceof PDO) {
            throw new RuntimeException(
                'Không thể kết nối cơ sở dữ liệu.'
            );
        }

        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException(
                'Phiên làm việc không hợp lệ. Vui lòng thử lại.'
            );
        }

        if (($_POST['action'] ?? '') !== 'save_report') {
            throw new DomainException(
                'Thao tác không hợp lệ.'
            );
        }

        $batchId = auditReportPositiveId(
            $_POST['batch_id'] ?? null
        );

        if ($batchId === false) {
            throw new DomainException(
                'Vui lòng chọn đợt kiểm kê.'
            );
        }

        $pdo->beginTransaction();

        // Khóa đợt kiểm kê để tránh lập trùng báo cáo.
        $lockQuery = $pdo->prepare(
            'SELECT id
             FROM audit_batches
             WHERE id = :id
             FOR UPDATE'
        );

        $lockQuery->execute([
            'id' => $batchId,
        ]);

        if (!$lockQuery->fetchColumn()) {
            throw new DomainException(
                'Không tìm thấy đợt kiểm kê.'
            );
        }

        // Kiểm tra và tổng hợp lại dữ liệu trước khi lưu.
        $data = buildAuditReport($pdo, (int) $batchId);

        $reportCode = generateDocCode('BCKK');

        $summaryJson = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        );

        $insertQuery = $pdo->prepare(
            'INSERT INTO audit_reports (
                report_code,
                batch_id,
                total_warehouses,
                total_audits,
                summary_json,
                created_by
            ) VALUES (
                :report_code,
                :batch_id,
                :total_warehouses,
                :total_audits,
                :summary_json,
                :created_by
            )'
        );

        $insertQuery->execute([
            'report_code' => $reportCode,
            'batch_id' => $batchId,
            'total_warehouses' =>
                $data['summary']['total_warehouses'],
            'total_audits' =>
                $data['summary']['total_audits'],
            'summary_json' => $summaryJson,
            'created_by' => currentUser()['id'],
        ]);

        $reportId = (int) $pdo->lastInsertId();

        logAudit(
            $pdo,
            'CREATE',
            'AUDIT_REPORT',
            (string) $reportId,
            [
                'report_code' => $reportCode,
                'batch_id' => $batchId,
                'total_warehouses' =>
                    $data['summary']['total_warehouses'],
                'total_audits' =>
                    $data['summary']['total_audits'],
            ]
        );

        $pdo->commit();

        setFlashMessage(
            'success',
            'Lưu báo cáo kiểm kê thành công: ' . $reportCode
        );

        header(
            'Location: ' . $pageUrl . '?view=' . $reportId
        );

        exit;

    } catch (DomainException $e) {

        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        setFlashMessage('warning', $e->getMessage());

    } catch (Throwable $e) {

        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('[AUDIT_REPORT_SAVE] ' . $e->getMessage());

        setFlashMessage(
            'danger',
            'Không thể lưu báo cáo kiểm kê. Vui lòng thử lại sau.'
        );
    }

    header('Location: ' . $pageUrl);
    exit;
}

/*
|--------------------------------------------------------------------------
| Bộ lọc báo cáo đã lập
|--------------------------------------------------------------------------
*/

$dateFrom = is_string($_GET['from'] ?? null)
    ? trim($_GET['from'])
    : '';

$dateTo = is_string($_GET['to'] ?? null)
    ? trim($_GET['to'])
    : '';

$filterBatch = is_string($_GET['batch'] ?? null)
    ? trim($_GET['batch'])
    : '';

$filterType = is_string($_GET['type'] ?? null)
    ? $_GET['type']
    : '';

$previewBatch = $_GET['preview'] ?? null;
$viewReport = $_GET['view'] ?? null;

$flashMessage = consumeFlashMessage();

if (
    ($dateFrom !== '' && !auditReportValidDate($dateFrom))
    || ($dateTo !== '' && !auditReportValidDate($dateTo))
    || ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo)
) {
    $pageError = 'Khoảng thời gian không hợp lệ.';
    $dateFrom = '';
    $dateTo = '';
}

if (!in_array($filterType, ['', 'PERIODIC', 'ADHOC'], true)) {
    $filterType = '';
    $pageError = 'Loại kiểm kê không hợp lệ.';
}

if (
    $filterBatch !== ''
    && auditReportPositiveId($filterBatch) === false
) {
    $filterBatch = '';
    $pageError = 'Đợt kiểm kê không hợp lệ.';
}

/*
|--------------------------------------------------------------------------
| Truy xuất dữ liệu
|--------------------------------------------------------------------------
*/

if (!$pdo instanceof PDO) {

    $pageError = 'Không thể kết nối cơ sở dữ liệu.';

} else {

    try {

        // Chỉ Quản lý kho được thấy các đợt có thể lập báo cáo.
        if ($isManager) {

            $eligibleBatches = $pdo->query(
                'SELECT
                    b.id,
                    b.batch_code,
                    b.title,
                    b.audit_type,
                    b.start_date,
                    b.end_date,

                    (
                        SELECT COUNT(DISTINCT a.warehouse_id)
                        FROM inventory_audits a
                        WHERE a.batch_id = b.id
                    ) AS total_warehouses,

                    (
                        SELECT COUNT(*)
                        FROM inventory_audits a
                        WHERE a.batch_id = b.id
                    ) AS total_audits

                 FROM audit_batches b

                 WHERE ' . auditReportEligibilitySql() . '

                 ORDER BY b.start_date DESC, b.id DESC'
            )->fetchAll(PDO::FETCH_ASSOC);
        }

        // Danh sách đợt dùng cho bộ lọc báo cáo đã lưu.
        $reportBatches = $pdo->query(
            'SELECT b.id, b.batch_code, b.title
             FROM audit_batches b
             INNER JOIN audit_reports r
                ON r.batch_id = b.id
             ORDER BY b.start_date DESC, b.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $conditions = [];
        $params = [];

        if ($dateFrom !== '') {
            $conditions[] = 'DATE(r.created_at) >= :date_from';
            $params['date_from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $conditions[] = 'DATE(r.created_at) <= :date_to';
            $params['date_to'] = $dateTo;
        }

        if ($filterBatch !== '') {
            $conditions[] = 'r.batch_id = :batch_id';
            $params['batch_id'] = (int) $filterBatch;
        }

        if ($filterType !== '') {
            $conditions[] = 'b.audit_type = :audit_type';
            $params['audit_type'] = $filterType;
        }

        $whereSql = $conditions
            ? ' WHERE ' . implode(' AND ', $conditions)
            : '';

        $reportQuery = $pdo->prepare(
            'SELECT
                r.id,
                r.report_code,
                r.total_warehouses,
                r.total_audits,
                r.created_at,
                b.batch_code,
                b.title AS batch_title,
                b.audit_type,
                u.fullname AS creator_name

             FROM audit_reports r

             INNER JOIN audit_batches b
                ON b.id = r.batch_id

             INNER JOIN users u
                ON u.id = r.created_by'

            . $whereSql .

            ' ORDER BY r.created_at DESC, r.id DESC'
        );

        $reportQuery->execute($params);

        $reports = $reportQuery->fetchAll(PDO::FETCH_ASSOC);

        /*
         * Xem báo cáo đã lưu.
         * Lấy dữ liệu đã lưu tại thời điểm lập báo cáo.
         */

        if ($viewReport !== null) {

            $reportId = auditReportPositiveId($viewReport);

            if ($reportId === false) {
                throw new DomainException(
                    'Báo cáo kiểm kê không hợp lệ.'
                );
            }

            $viewQuery = $pdo->prepare(
                'SELECT r.*, u.fullname AS creator_name
                 FROM audit_reports r
                 INNER JOIN users u
                    ON u.id = r.created_by
                 WHERE r.id = :id'
            );

            $viewQuery->execute([
                'id' => $reportId,
            ]);

            $selectedReport = $viewQuery->fetch(PDO::FETCH_ASSOC);

            if (!$selectedReport) {
                throw new DomainException(
                    'Không tìm thấy báo cáo kiểm kê.'
                );
            }

            $reportData = json_decode(
                $selectedReport['summary_json'],
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (
                !is_array($reportData)
                || !isset(
                $reportData['batch'],
                $reportData['summary'],
                $reportData['warehouses'],
                $reportData['details']
            )
            ) {
                $reportData = null;

                throw new DomainException(
                    'Dữ liệu báo cáo kiểm kê không hợp lệ.'
                );
            }

        } elseif ($previewBatch !== null && $isManager) {

            $batchId = auditReportPositiveId($previewBatch);

            if ($batchId === false) {
                throw new DomainException(
                    'Vui lòng chọn đợt kiểm kê.'
                );
            }

            $reportData = buildAuditReport(
                $pdo,
                (int) $batchId
            );

            $isPreview = true;
        }

    } catch (DomainException $e) {

        $pageError = $e->getMessage();

    } catch (Throwable $e) {

        error_log('[AUDIT_REPORT] ' . $e->getMessage());

        $pageError = 'Không thể truy xuất dữ liệu kiểm kê. Vui lòng thử lại sau.';
        $reportData = null;
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">

    <!-- Tiêu đề -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <h4 class="fw-bold mb-0">
            <i class="fa-solid fa-chart-column text-primary me-2"></i>
            Báo cáo kiểm kê
        </h4>

        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/audits/">

            <i class="fa-solid fa-arrow-left me-1"></i>
            Quay lại

        </a>

    </div>

    <?php if ($flashMessage !== null): ?>

        <div class="alert alert-<?= wmsEsc($flashMessage['type']) ?> alert-dismissible fade show">

            <?= wmsEsc($flashMessage['message']) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert">
            </button>

        </div>

    <?php endif; ?>

    <?php if ($pageError !== ''): ?>

        <div class="alert alert-warning">
            <?= wmsEsc($pageError) ?>
        </div>

    <?php endif; ?>


    <!-- LẬP BÁO CÁO: Chỉ Quản lý kho -->

    <?php if ($isManager): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white fw-bold">

                <i class="fa-solid fa-file-circle-plus text-primary me-2"></i>
                Lập báo cáo kiểm kê

            </div>

            <div class="card-body">

                <?php if ($eligibleBatches === []): ?>

                    <div class="alert alert-info mb-0">

                        Không có đợt kiểm kê đủ điều kiện lập báo cáo.

                    </div>

                <?php else: ?>

                    <form method="get" action="<?= wmsEsc($pageUrl) ?>">

                        <div class="row g-3 align-items-end">

                            <div class="col-md-9">

                                <label class="form-label">
                                    Đợt kiểm kê
                                </label>

                                <select class="form-select" name="preview" required>

                                    <option value="">
                                        -- Chọn đợt kiểm kê --
                                    </option>

                                    <?php foreach ($eligibleBatches as $batch): ?>

                                        <option value="<?= (int) $batch['id'] ?>" <?= (string) $previewBatch === (string) $batch['id'] ? 'selected' : '' ?>>

                                            <?= wmsEsc(
                                                $batch['batch_code']
                                                . ' - '
                                                . $batch['title']
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-md-3 d-grid">

                                <button class="btn btn-primary" type="submit">

                                    <i class="fa-solid fa-plus me-1"></i>
                                    Lập báo cáo

                                </button>

                            </div>

                        </div>

                    </form>

                    <div class="table-responsive mt-4">

                        <table class="table table-bordered table-hover align-middle mb-0">

                            <thead class="table-light">

                                <tr>
                                    <th>Mã đợt kiểm kê</th>
                                    <th>Tên đợt kiểm kê</th>
                                    <th>Loại kiểm kê</th>
                                    <th>Thời gian kiểm kê</th>
                                    <th class="text-center">Số kho</th>
                                    <th class="text-center">Số biên bản</th>
                                    <th>Trạng thái</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($eligibleBatches as $batch): ?>

                                    <tr>

                                        <td class="fw-semibold">
                                            <?= wmsEsc($batch['batch_code']) ?>
                                        </td>

                                        <td>
                                            <?= wmsEsc($batch['title']) ?>
                                        </td>

                                        <td>
                                            <?= wmsEsc($typeLabels[$batch['audit_type']] ?? $batch['audit_type']) ?>
                                        </td>

                                        <td>
                                            <?= wmsEsc(formatDate($batch['start_date'])) ?>
                                            -
                                            <?= wmsEsc(formatDate($batch['end_date'])) ?>
                                        </td>

                                        <td class="text-center">
                                            <?= (int) $batch['total_warehouses'] ?>
                                        </td>

                                        <td class="text-center">
                                            <?= (int) $batch['total_audits'] ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-success">
                                                Đã hoàn thành
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>


    <!-- CHI TIẾT BÁO CÁO -->

    <?php if ($reportData !== null): ?>

        <?php
        $batch = $reportData['batch'];
        $summary = $reportData['summary'];
        ?>

        <div class="card border-0 shadow-sm mb-4" id="report-detail">

            <div class="card-header bg-white d-flex justify-content-between align-items-center">

                <strong>

                    <?= $isPreview
                        ? 'Xem trước báo cáo kiểm kê'
                        : 'Chi tiết báo cáo kiểm kê' ?>

                </strong>

                <?php if ($isPreview): ?>

                    <span class="badge bg-warning text-dark">
                        Chưa lưu
                    </span>

                <?php else: ?>

                    <span class="badge bg-success">
                        Đã lập báo cáo
                    </span>

                <?php endif; ?>

            </div>

            <div class="card-body">

                <?php if ($selectedReport): ?>

                    <div class="row g-3 mb-4">

                        <div class="col-md-4">

                            <div class="text-muted small">
                                Mã báo cáo
                            </div>

                            <strong>
                                <?= wmsEsc($selectedReport['report_code']) ?>
                            </strong>

                        </div>

                        <div class="col-md-4">

                            <div class="text-muted small">
                                Người lập
                            </div>

                            <strong>
                                <?= wmsEsc($selectedReport['creator_name']) ?>
                            </strong>

                        </div>

                        <div class="col-md-4">

                            <div class="text-muted small">
                                Ngày lập báo cáo
                            </div>

                            <strong>
                                <?= wmsEsc(formatDateTime($selectedReport['created_at'])) ?>
                            </strong>

                        </div>

                    </div>

                    <hr>

                <?php endif; ?>


                <!-- I. Thông tin đợt kiểm kê -->

                <h5 class="fw-bold mb-3">
                    I. Thông tin đợt kiểm kê
                </h5>

                <div class="row g-3 mb-4">

                    <div class="col-md-4">

                        <div class="text-muted small">
                            Mã đợt kiểm kê
                        </div>

                        <strong>
                            <?= wmsEsc($batch['batch_code']) ?>
                        </strong>

                    </div>

                    <div class="col-md-8">

                        <div class="text-muted small">
                            Tên đợt kiểm kê
                        </div>

                        <strong>
                            <?= wmsEsc($batch['title']) ?>
                        </strong>

                    </div>

                    <div class="col-md-3">

                        <div class="text-muted small">
                            Ngày bắt đầu
                        </div>

                        <strong>
                            <?= wmsEsc(formatDate($batch['start_date'])) ?>
                        </strong>

                    </div>

                    <div class="col-md-3">

                        <div class="text-muted small">
                            Ngày kết thúc
                        </div>

                        <strong>
                            <?= wmsEsc(formatDate($batch['end_date'])) ?>
                        </strong>

                    </div>

                    <div class="col-md-3">

                        <div class="text-muted small">
                            Loại kiểm kê
                        </div>

                        <strong>
                            <?= wmsEsc($typeLabels[$batch['audit_type']] ?? $batch['audit_type']) ?>
                        </strong>

                    </div>

                    <div class="col-md-3">

                        <div class="text-muted small mb-1">
                            Trạng thái
                        </div>

                        <span class="badge bg-success">
                            Đã hoàn thành
                        </span>

                    </div>

                </div>

                <hr>


                <!-- II. Thông tin tổng hợp -->

                <h5 class="fw-bold mb-3">
                    II. Tổng hợp kết quả kiểm kê
                </h5>

                <div class="row g-3 mb-4">

                    <div class="col-sm-6 col-xl-3">

                        <div class="stat-card primary h-100">

                            <div class="stat-label">
                                Tổng số kho
                            </div>

                            <div class="stat-value mt-2">
                                <?= (int) $summary['total_warehouses'] ?>
                            </div>

                        </div>

                    </div>

                    <div class="col-sm-6 col-xl-3">

                        <div class="stat-card info h-100">

                            <div class="stat-label">
                                Tổng số biên bản
                            </div>

                            <div class="stat-value mt-2">
                                <?= (int) $summary['total_audits'] ?>
                            </div>

                        </div>

                    </div>

                    <div class="col-sm-6 col-xl-3">

                        <div class="stat-card success h-100">

                            <div class="stat-label">
                                Kho không chênh lệch
                            </div>

                            <div class="stat-value mt-2">
                                <?= (int) $summary['warehouses_without_difference'] ?>
                            </div>

                        </div>

                    </div>

                    <div class="col-sm-6 col-xl-3">

                        <div class="stat-card danger h-100">

                            <div class="stat-label">
                                Kho có chênh lệch
                            </div>

                            <div class="stat-value mt-2">
                                <?= (int) $summary['warehouses_with_difference'] ?>
                            </div>

                        </div>

                    </div>

                </div>

                <h6 class="fw-bold mb-3">
                    Kết quả kiểm kê theo từng kho
                </h6>

                <div class="table-responsive mb-4">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>STT</th>
                                <th>Mã kho</th>
                                <th>Tên kho</th>
                                <th>Mã biên bản</th>
                                <th class="text-center">Dòng khớp</th>
                                <th class="text-center">Dòng thừa</th>
                                <th class="text-center">Dòng thiếu</th>
                                <th>Kết quả</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($reportData['warehouses'] as $index => $warehouse): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($warehouse['warehouse_code']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($warehouse['warehouse_name']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc(implode(', ', $warehouse['audit_codes'])) ?>
                                    </td>

                                    <td class="text-center text-success">
                                        <?= (int) $warehouse['matched_lines'] ?>
                                    </td>

                                    <td class="text-center text-primary">
                                        <?= (int) $warehouse['surplus_lines'] ?>
                                    </td>

                                    <td class="text-center text-danger">
                                        <?= (int) $warehouse['shortage_lines'] ?>
                                    </td>

                                    <td>

                                        <?php if ($warehouse['has_difference']): ?>

                                            <span class="badge bg-warning text-dark">
                                                Có chênh lệch
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-success">
                                                Không chênh lệch
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <hr>


                <!-- III. Chi tiết kết quả kiểm kê -->

                <h5 class="fw-bold mb-3">
                    III. Chi tiết kết quả kiểm kê
                </h5>

                <div class="table-responsive">

                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>Mã biên bản</th>
                                <th>Tên kho</th>
                                <th>Mã lô</th>
                                <th>Mã hàng</th>
                                <th>Tên hàng</th>
                                <th>ĐVT</th>
                                <th class="text-end">SL tồn</th>
                                <th class="text-end">SL thực tế</th>
                                <th class="text-end">Chênh lệch</th>
                                <th>Nguyên nhân</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($reportData['details'] as $detail): ?>

                                <?php
                                $difference = (float) $detail['difference'];

                                $differenceColor = $difference === 0.0
                                    ? 'text-success'
                                    : ($difference > 0
                                        ? 'text-primary'
                                        : 'text-danger');
                                ?>

                                <tr>

                                    <td>
                                        <?= wmsEsc($detail['audit_code']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($detail['warehouse_name']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($detail['lot_number']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($detail['sku']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($detail['product_name']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($detail['unit']) ?>
                                    </td>

                                    <td class="text-end">
                                        <?= auditReportQty($detail['system_quantity']) ?>
                                    </td>

                                    <td class="text-end">
                                        <?= auditReportQty($detail['actual_quantity']) ?>
                                    </td>

                                    <td class="text-end fw-bold <?= $differenceColor ?>">

                                        <?= $difference > 0 ? '+' : '' ?>
                                        <?= auditReportQty($difference) ?>

                                    </td>

                                    <td>
                                        <?= wmsEsc($detail['discrepancy_reason'] ?: '—') ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- Nút lưu hoặc đóng báo cáo -->

                <div class="d-flex justify-content-end gap-2 mt-4">

                    <?php if ($isPreview && $isManager): ?>

                        <a class="btn btn-outline-secondary" href="<?= wmsEsc($pageUrl) ?>">
                            Hủy
                        </a>

                        <form method="post" action="<?= wmsEsc($pageUrl) ?>"
                            onsubmit="return confirm('Xác nhận lưu báo cáo kiểm kê?');">

                            <?= csrfField() ?>

                            <input type="hidden" name="action" value="save_report">

                            <input type="hidden" name="batch_id" value="<?= (int) $batch['id'] ?>">

                            <button class="btn btn-primary" type="submit">

                                <i class="fa-solid fa-floppy-disk me-1"></i>
                                Lưu báo cáo

                            </button>

                        </form>

                    <?php else: ?>

                        <a class="btn btn-outline-secondary" href="<?= wmsEsc($pageUrl) ?>">
                            Đóng
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    <?php endif; ?>


    <!-- DANH SÁCH BÁO CÁO ĐÃ LẬP -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white fw-bold">

            <i class="fa-solid fa-list text-primary me-2"></i>
            Danh sách báo cáo kiểm kê đã lập

        </div>

        <div class="card-body">

            <!-- Thanh tra cứu -->

            <form method="get" action="<?= wmsEsc($pageUrl) ?>" class="mb-4">

                <div class="row g-3 align-items-end">

                    <div class="col-md-3">

                        <label class="form-label">
                            Từ ngày
                        </label>

                        <input class="form-control" type="date" name="from" value="<?= wmsEsc($dateFrom) ?>">

                    </div>

                    <div class="col-md-3">

                        <label class="form-label">
                            Đến ngày
                        </label>

                        <input class="form-control" type="date" name="to" value="<?= wmsEsc($dateTo) ?>">

                    </div>

                    <div class="col-md-3">

                        <label class="form-label">
                            Đợt kiểm kê
                        </label>

                        <select class="form-select" name="batch">

                            <option value="">
                                Tất cả đợt kiểm kê
                            </option>

                            <?php foreach ($reportBatches as $item): ?>

                                <option value="<?= (int) $item['id'] ?>" <?= (string) $filterBatch === (string) $item['id'] ? 'selected' : '' ?>>

                                    <?= wmsEsc(
                                        $item['batch_code']
                                        . ' - '
                                        . $item['title']
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-2">

                        <label class="form-label">
                            Loại kiểm kê
                        </label>

                        <select class="form-select" name="type">

                            <option value="">
                                Tất cả
                            </option>

                            <?php foreach ($typeLabels as $key => $label): ?>

                                <option value="<?= wmsEsc($key) ?>" <?= $filterType === $key ? 'selected' : '' ?>>

                                    <?= wmsEsc($label) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-1 d-grid">

                        <button class="btn btn-primary" type="submit" title="Lọc báo cáo" aria-label="Lọc báo cáo">

                            <i class="fa-solid fa-filter"></i>

                        </button>

                    </div>

                    <div class="col-12 text-end">

                        <a class="btn btn-sm btn-outline-secondary" href="<?= wmsEsc($pageUrl) ?>">

                            Xóa bộ lọc

                        </a>

                    </div>

                </div>

            </form>


            <!-- Bảng danh sách báo cáo -->

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th>STT</th>
                            <th>Mã báo cáo</th>
                            <th>Đợt kiểm kê</th>
                            <th>Loại kiểm kê</th>
                            <th class="text-center">Số kho</th>
                            <th class="text-center">Số biên bản</th>
                            <th>Người lập</th>
                            <th>Ngày lập</th>
                            <th>Thao tác</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if ($reports === []): ?>

                            <tr>

                                <td colspan="9" class="text-center text-muted py-4">

                                    Không có báo cáo kiểm kê phù hợp.

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($reports as $index => $report): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>

                                    <td class="fw-semibold text-primary">
                                        <?= wmsEsc($report['report_code']) ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?= wmsEsc($report['batch_code']) ?>
                                        </strong>

                                        <div class="small text-muted">
                                            <?= wmsEsc($report['batch_title']) ?>
                                        </div>

                                    </td>

                                    <td>
                                        <?= wmsEsc($typeLabels[$report['audit_type']] ?? $report['audit_type']) ?>
                                    </td>

                                    <td class="text-center">
                                        <?= (int) $report['total_warehouses'] ?>
                                    </td>

                                    <td class="text-center">
                                        <?= (int) $report['total_audits'] ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc($report['creator_name']) ?>
                                    </td>

                                    <td>
                                        <?= wmsEsc(formatDateTime($report['created_at'])) ?>
                                    </td>

                                    <td>

                                        <?php
                                        $viewParams = [
                                            'view' => (int) $report['id'],
                                            'from' => $dateFrom,
                                            'to' => $dateTo,
                                            'batch' => $filterBatch,
                                            'type' => $filterType,
                                        ];

                                        $viewUrl = $pageUrl
                                            . '?'
                                            . http_build_query($viewParams)
                                            . '#report-detail';
                                        ?>

                                        <a class="btn btn-sm btn-outline-primary text-nowrap" href="<?= wmsEsc($viewUrl) ?>">

                                            <i class="fa-solid fa-eye me-1"></i>
                                            Xem chi tiết

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>