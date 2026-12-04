<?php
$pageTitle = 'Báo cáo kiểm kê';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('audits');
if (!hasRole(ROLE_MANAGER, ROLE_DIRECTOR)) {
    http_response_code(403);
    exit('Chỉ Quản lý kho hoặc Ban Giám đốc được xem báo cáo kiểm kê.');
}

$today = new DateTimeImmutable('today');
$defaultFrom = $today->modify('-365 days')->format('Y-m-d');
$defaultTo = $today->format('Y-m-d');
$dateFrom = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : $defaultFrom;
$dateTo = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : $defaultTo;
$warehouseId = is_string($_GET['warehouse'] ?? null) ? trim($_GET['warehouse']) : '';
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$pageError = '';
$reportError = '';
$warehouses = [];
$auditRows = [];
$summary = [
    'total_audits' => 0,
    'completed_audits' => 0,
    'open_audits' => 0,
    'total_lines' => 0,
    'counted_lines' => 0,
    'uncounted_lines' => 0,
    'variance_lines' => 0,
    'surplus_lines' => 0,
    'shortage_lines' => 0,
];
$statusLabels = [
    'IN_PROGRESS' => 'Đang kiểm kê',
    'WAITING_MANAGER' => 'Chờ Quản lý kho xác minh',
    'WAITING_DIRECTOR' => 'Chờ Ban Giám đốc duyệt',
    'APPROVED' => 'Đã duyệt',
    'BALANCED' => 'Đã cân bằng',
    'REJECTED' => 'Bị từ chối',
];

$parseDate = static function (string $value): ?DateTimeImmutable {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    return $date !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $value
            ? $date
            : null;
};
$fromDate = $parseDate($dateFrom);
$toDate = $parseDate($dateTo);
if ($fromDate === null || $toDate === null || $fromDate > $toDate || $fromDate->diff($toDate)->days > 366) {
    $pageError = 'Khoảng thời gian không hợp lệ hoặc vượt quá 366 ngày.';
    $dateFrom = $defaultFrom;
    $dateTo = $defaultTo;
    $fromDate = $parseDate($dateFrom);
    $toDate = $parseDate($dateTo);
}
if (!in_array($status, ['', 'IN_PROGRESS', 'WAITING_MANAGER', 'WAITING_DIRECTOR', 'APPROVED', 'BALANCED', 'REJECTED'], true)) {
    $pageError = 'Trạng thái kiểm kê không hợp lệ.';
    $status = '';
}
$validatedWarehouseId = $warehouseId === ''
    ? ''
    : filter_var($warehouseId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($validatedWarehouseId === false) {
    $pageError = 'Kho được chọn không hợp lệ.';
    $warehouseId = '';
    $validatedWarehouseId = '';
}

$pdo = Database::getConnection();
if (!$pdo instanceof PDO) {
    $reportError = 'Không thể kết nối cơ sở dữ liệu. Báo cáo kiểm kê cần MySQL đang hoạt động.';
} else {
    try {
        $warehouses = $pdo->query('SELECT id, code, name FROM warehouses ORDER BY code')->fetchAll();
        $warehouseIds = array_map('strval', array_column($warehouses, 'id'));
        if ($validatedWarehouseId !== '' && !in_array((string) $validatedWarehouseId, $warehouseIds, true)) {
            $pageError = 'Kho được chọn không tồn tại.';
            $warehouseId = '';
            $validatedWarehouseId = '';
        }

        $conditions = ['a.audit_date >= :date_from', 'a.audit_date <= :date_to'];
        $parameters = ['date_from' => $dateFrom, 'date_to' => $dateTo];
        if ($validatedWarehouseId !== '') {
            $conditions[] = 'a.warehouse_id = :warehouse_id';
            $parameters['warehouse_id'] = (int) $validatedWarehouseId;
        }
        if ($status !== '') {
            $conditions[] = 'a.status = :status';
            $parameters['status'] = $status;
        }
        $whereSql = ' WHERE ' . implode(' AND ', $conditions);

        $summaryQuery = $pdo->prepare(
            'SELECT COUNT(DISTINCT a.id) AS total_audits,
                    COUNT(DISTINCT CASE WHEN a.status IN (\'APPROVED\', \'BALANCED\', \'REJECTED\') THEN a.id END) AS completed_audits,
                    COUNT(DISTINCT CASE WHEN a.status IN (\'IN_PROGRESS\', \'WAITING_MANAGER\', \'WAITING_DIRECTOR\') THEN a.id END) AS open_audits,
                    COUNT(ai.id) AS total_lines,
                    SUM(CASE WHEN ai.actual_quantity IS NOT NULL THEN 1 ELSE 0 END) AS counted_lines,
                    SUM(CASE WHEN ai.actual_quantity IS NULL THEN 1 ELSE 0 END) AS uncounted_lines,
                    SUM(CASE WHEN ai.actual_quantity IS NOT NULL AND ABS(ai.actual_quantity - ai.system_quantity) >= 0.0005 THEN 1 ELSE 0 END) AS variance_lines,
                    SUM(CASE WHEN ai.actual_quantity IS NOT NULL AND ai.actual_quantity - ai.system_quantity >= 0.0005 THEN 1 ELSE 0 END) AS surplus_lines,
                    SUM(CASE WHEN ai.actual_quantity IS NOT NULL AND ai.actual_quantity - ai.system_quantity <= -0.0005 THEN 1 ELSE 0 END) AS shortage_lines
             FROM inventory_audits a
             LEFT JOIN inventory_audit_items ai ON ai.audit_id = a.id'
            . $whereSql
        );
        $summaryQuery->execute($parameters);
        $summary = array_merge($summary, $summaryQuery->fetch() ?: []);

        $auditQuery = $pdo->prepare(
            'SELECT a.id, a.audit_code, a.title, a.audit_date, a.status,
                    b.batch_code, w.code AS warehouse_code, w.name AS warehouse_name,
                    COALESCE(item_stats.line_count, 0) AS line_count,
                    COALESCE(item_stats.counted_lines, 0) AS counted_lines,
                    COALESCE(item_stats.uncounted_lines, 0) AS uncounted_lines,
                    COALESCE(item_stats.variance_lines, 0) AS variance_lines,
                    COALESCE(item_stats.surplus_lines, 0) AS surplus_lines,
                    COALESCE(item_stats.shortage_lines, 0) AS shortage_lines
             FROM inventory_audits a
             LEFT JOIN audit_batches b ON b.id = a.batch_id
             JOIN warehouses w ON w.id = a.warehouse_id
             LEFT JOIN (
                 SELECT audit_id, COUNT(*) AS line_count,
                        SUM(actual_quantity IS NOT NULL) AS counted_lines,
                        SUM(actual_quantity IS NULL) AS uncounted_lines,
                        SUM(actual_quantity IS NOT NULL AND ABS(actual_quantity - system_quantity) >= 0.0005) AS variance_lines,
                        SUM(actual_quantity IS NOT NULL AND actual_quantity - system_quantity >= 0.0005) AS surplus_lines,
                        SUM(actual_quantity IS NOT NULL AND actual_quantity - system_quantity <= -0.0005) AS shortage_lines
                 FROM inventory_audit_items
                 GROUP BY audit_id
             ) item_stats ON item_stats.audit_id = a.id'
            . $whereSql .
            ' ORDER BY a.audit_date DESC, a.id DESC LIMIT 300'
        );
        $auditQuery->execute($parameters);
        $auditRows = $auditQuery->fetchAll();
    } catch (Throwable $e) {
        error_log('[INVENTORY_AUDIT_REPORT] ' . $e->getMessage());
        $reportError = 'Không thể tải báo cáo kiểm kê. Hãy kiểm tra database và schema WMS.';
        $auditRows = [];
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-chart-column text-primary me-2"></i>Báo cáo kiểm kê</h4>
            <p class="text-muted mb-0">Tổng hợp trạng thái và chênh lệch theo biên bản đã ghi nhận; báo cáo chỉ đọc, không cân bằng hay cập nhật tồn kho.</p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/audits/">Quay lại Kiểm kê &amp; Cân bằng</a>
    </div>
    <?php if ($pageError !== ''): ?><div class="alert alert-warning"><?= wmsEsc($pageError) ?></div><?php endif; ?>
    <?php if ($reportError !== ''): ?><div class="alert alert-danger"><?= wmsEsc($reportError) ?></div><?php endif; ?>

    <form method="get" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="auditFrom">Từ ngày</label>
                    <input class="form-control" id="auditFrom" type="date" name="from" value="<?= wmsEsc($dateFrom) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="auditTo">Đến ngày</label>
                    <input class="form-control" id="auditTo" type="date" name="to" value="<?= wmsEsc($dateTo) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="auditWarehouse">Kho</label>
                    <select class="form-select" id="auditWarehouse" name="warehouse">
                        <option value="">Tất cả kho</option>
                        <?php foreach ($warehouses as $warehouse): ?>
                            <option value="<?= (int) $warehouse['id'] ?>" <?= (string) $warehouseId === (string) $warehouse['id'] ? 'selected' : '' ?>>
                                <?= wmsEsc($warehouse['code'] . ' · ' . $warehouse['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="auditStatus">Trạng thái</label>
                    <select class="form-select" id="auditStatus" name="status">
                        <option value="">Tất cả</option>
                        <?php foreach ($statusLabels as $value => $label): ?>
                            <option value="<?= wmsEsc($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= wmsEsc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button class="btn btn-primary" type="submit" aria-label="Xem báo cáo"><i class="fa-solid fa-filter"></i></button>
                </div>
                <div class="col-12 text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/pages/audits/report.php">Xóa bộ lọc</a>
                </div>
            </div>
        </div>
    </form>

    <div class="text-muted small mb-3">
        Kỳ báo cáo: <?= wmsEsc(date('d/m/Y', strtotime($dateFrom))) ?> – <?= wmsEsc(date('d/m/Y', strtotime($dateTo))) ?>.
        Danh sách hiển thị tối đa 300 biên bản mới nhất.
    </div>
    <div class="row g-3 mb-4">
        <?php
        $cards = [
            ['label' => 'Tổng biên bản', 'value' => (int) $summary['total_audits'], 'color' => 'primary'],
            ['label' => 'Đã xử lý', 'value' => (int) $summary['completed_audits'], 'color' => 'success'],
            ['label' => 'Đang xử lý', 'value' => (int) $summary['open_audits'], 'color' => 'warning'],
            ['label' => 'Dòng hàng đã kiểm đếm', 'value' => (int) $summary['counted_lines'] . ' / ' . (int) $summary['total_lines'], 'color' => 'info'],
            ['label' => 'Dòng có chênh lệch', 'value' => (int) $summary['variance_lines'], 'color' => 'danger'],
            ['label' => 'Dòng thừa / thiếu', 'value' => (int) $summary['surplus_lines'] . ' / ' . (int) $summary['shortage_lines'], 'color' => 'secondary'],
        ];
        ?>
        <?php foreach ($cards as $card): ?>
            <div class="col-sm-6 col-xl-4">
                <div class="stat-card <?= wmsEsc($card['color']) ?> h-100">
                    <div class="stat-label"><?= wmsEsc($card['label']) ?></div>
                    <div class="stat-value mt-2"><?= wmsEsc((string) $card['value']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="table-responsive bg-white border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Ngày kiểm kê</th><th>Mã biên bản</th><th>Đợt</th><th>Kho</th><th>Trạng thái</th>
                    <th class="text-end">Đã đếm / Tổng dòng</th><th class="text-end">Chênh lệch</th><th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($auditRows as $audit): ?>
                    <tr>
                        <td class="text-nowrap"><?= wmsEsc(date('d/m/Y', strtotime($audit['audit_date']))) ?></td>
                        <td><div class="fw-semibold"><?= wmsEsc($audit['audit_code']) ?></div><small class="text-muted"><?= wmsEsc($audit['title']) ?></small></td>
                        <td><?= wmsEsc($audit['batch_code'] ?? 'Không gắn đợt') ?></td>
                        <td><?= wmsEsc($audit['warehouse_code'] . ' · ' . $audit['warehouse_name']) ?></td>
                        <td><?= wmsEsc($statusLabels[$audit['status']] ?? $audit['status']) ?></td>
                        <td class="text-end"><?= (int) $audit['counted_lines'] ?> / <?= (int) $audit['line_count'] ?></td>
                        <td class="text-end">
                            <?= (int) $audit['variance_lines'] ?> dòng
                            <small class="d-block text-muted">Thừa <?= (int) $audit['surplus_lines'] ?> · Thiếu <?= (int) $audit['shortage_lines'] ?></small>
                        </td>
                        <td><a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/pages/audits/#audit-<?= (int) $audit['id'] ?>">Mở biên bản</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($auditRows === []): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4"><?= $reportError === '' ? 'Không có biên bản kiểm kê phù hợp với bộ lọc.' : 'Không thể tải dữ liệu báo cáo.' ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
