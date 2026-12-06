<?php
/**
 * FR-12, FR-13, FR-14: QUẢN LÝ TỒN KHO & CẢNH BÁO MIN/MAX, CẬN HẠN
 * Tra cứu đa tiêu chí: SKU, Barcode, Số Lô, Vị trí Kệ, Nhà Cung Cấp
 */
$pageTitle = 'Tra Cứu Tồn Kho';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
requirePageAccess('inventory');

$stockWarehouseType = stockLookupWarehouseType();

$inventoryRows = [];
$warehouses = [];
$pageError = '';
$filterError = '';
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$selectedWarehouse = trim(is_string($_GET['warehouse'] ?? null) ? $_GET['warehouse'] : '');
$selectedProductType = is_string($_GET['product_type'] ?? null) ? $_GET['product_type'] : '';
$selectedAlert = is_string($_GET['alert'] ?? null) ? $_GET['alert'] : '';
$expiryFrom = is_string($_GET['expiry_from'] ?? null) ? trim($_GET['expiry_from']) : '';
$expiryTo = is_string($_GET['expiry_to'] ?? null) ? trim($_GET['expiry_to']) : '';
$selectedQcStatus = is_string($_GET['qc_status'] ?? null) ? $_GET['qc_status'] : '';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = $page === false ? 1 : $page;
$pageSize = 25;
$totalRows = 0;
$totalPages = 1;
$exportCsv = ($_GET['export'] ?? '') === 'csv';

if (mb_strlen($search, 'UTF-8') > 100) {
    $search = mb_substr($search, 0, 100, 'UTF-8');
    $filterError = 'Từ khóa tìm kiếm đã được giới hạn tối đa 100 ký tự.';
}
if (!in_array($selectedProductType, ['', 'RAW', 'FINISHED'], true)) {
    $filterError = 'Loại hàng hóa không hợp lệ.';
    $selectedProductType = '';
}
if (!in_array($selectedAlert, ['', 'LOW', 'EXPIRING', 'EXPIRED', 'HIGH'], true)) {
    $filterError = 'Trạng thái cảnh báo không hợp lệ.';
    $selectedAlert = '';
}
if (!in_array($selectedQcStatus, ['', 'PENDING', 'PASSED', 'REJECTED'], true)) {
    $filterError = 'Trạng thái QA/QC không hợp lệ.';
    $selectedQcStatus = '';
}
$isValidDate = static function (string $value): bool {
    if ($value === '') {
        return true;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $dateErrors = DateTimeImmutable::getLastErrors();
    return $date !== false
        && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
};
if (!$isValidDate($expiryFrom) || !$isValidDate($expiryTo)) {
    $filterError = 'Khoảng hạn sử dụng không hợp lệ.';
    $expiryFrom = '';
    $expiryTo = '';
} elseif ($expiryFrom !== '' && $expiryTo !== '' && $expiryFrom > $expiryTo) {
    $filterError = 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
    $expiryFrom = '';
    $expiryTo = '';
}

if ($stockWarehouseType === 'RAW_MATERIAL') {
    $selectedProductType = 'RAW';
} elseif ($stockWarehouseType === 'FINISHED_GOODS') {
    $selectedProductType = 'FINISHED';
}

$pdo = Database::getConnection();
$activeAuditAssignments = getActiveAuditCountingAssignments(
    $pdo,
    (int) (currentUser()['id'] ?? 0)
);
$auditBlindLockActive = $activeAuditAssignments !== [];

if ($auditBlindLockActive && $exportCsv) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Tài khoản của bạn đang trong phiên kiểm kê mù nên tạm khóa xuất dữ liệu tồn kho.');
}

if ($pdo === null) {
    $pageError = 'Không thể kết nối cơ sở dữ liệu. Tra cứu tồn kho cần MySQL đang hoạt động.';
} elseif (!$auditBlindLockActive) {
    try {
        $staffWarehouse = staffWarehouseId();

        if ($staffWarehouse !== null) {
            $warehouseQuery = $pdo->prepare(
                'SELECT code, name FROM warehouses WHERE id = ?'
            );
            $warehouseQuery->execute([$staffWarehouse]);
            $warehouses = $warehouseQuery->fetchAll();

            if (empty($warehouses)) {
                throw new DomainException(
                    'Không tìm thấy kho được phân công.'
                );
            }

            $selectedWarehouse = $warehouses[0]['code'];
        } else {
            if ($stockWarehouseType !== null) {

                $warehouseQuery = $pdo->prepare(
                    'SELECT code, name
                     FROM warehouses
                     WHERE type = ?
                     ORDER BY code'
                );

                $warehouseQuery->execute([
                    $stockWarehouseType
                ]);

                $warehouses = $warehouseQuery->fetchAll();

            } else {

                $warehouses = $pdo->query(
                    'SELECT code, name
                     FROM warehouses
                     ORDER BY code'
                )->fetchAll();
            }
        }

        $warehouseCodes = array_column($warehouses, 'code');

        if (
            $selectedWarehouse !== '' &&
            !in_array($selectedWarehouse, $warehouseCodes, true)
        ) {
            $filterError = 'Kho được chọn không tồn tại.';
        }

        $scopeSql = $staffWarehouse !== null
            ? ' AND available_inventory.warehouse_id = :scope_total'
            : '';

        if ($stockWarehouseType === 'RAW_MATERIAL') {

            $scopeSql .=
                " AND available_warehouse.type = 'RAW_MATERIAL'";

        } elseif (
            $stockWarehouseType === 'FINISHED_GOODS'
        ) {

            $scopeSql .=
                " AND available_warehouse.type = 'FINISHED_GOODS'";
        }

        $fromSql = '
            FROM inventory i
            INNER JOIN products p ON p.id = i.product_id
            INNER JOIN categories c ON c.id = p.category_id
            INNER JOIN warehouses w ON w.id = i.warehouse_id
            INNER JOIN warehouse_locations wl ON wl.id = i.location_id
            INNER JOIN product_lots l ON l.id = i.lot_id
            LEFT JOIN suppliers s ON s.id = l.supplier_id
            LEFT JOIN (
                SELECT available_inventory.product_id,
                       SUM(GREATEST(
                           available_inventory.quantity -
                           available_inventory.reserved_quantity, 0
                       )) AS available_quantity
                FROM inventory available_inventory
                INNER JOIN product_lots available_lot
                    ON available_lot.id = available_inventory.lot_id
                INNER JOIN warehouses available_warehouse
                    ON available_warehouse.id = available_inventory.warehouse_id
                WHERE available_lot.expiry_date >= CURDATE()
                  AND available_lot.qc_status = \'PASSED\'
                  AND available_warehouse.is_audit_locked = 0 AND available_warehouse.status = \'ACTIVE\' AND available_warehouse.type <> \'DEFECTIVE_RETURN\''
            . $scopeSql . '
                GROUP BY available_inventory.product_id
            ) product_totals ON product_totals.product_id = p.id';

        $conditions = [];
        $parameters = [];

        // Bat buoc gioi han o SQL, ke ca khi sua URL.
        if ($stockWarehouseType !== null) {

            $conditions[] =
                'w.type = :allowed_warehouse_type';

            $conditions[] =
                'p.type = :allowed_product_type';

            $parameters['allowed_warehouse_type'] =
                $stockWarehouseType;

            $parameters['allowed_product_type'] =
                $stockWarehouseType;
        }

        if ($staffWarehouse !== null) {
            $conditions[] = 'i.warehouse_id = :scope_inventory';
            $parameters['scope_inventory'] = $staffWarehouse;
            $parameters['scope_total'] = $staffWarehouse;
        }

        if ($selectedWarehouse !== '') {
            $conditions[] = 'w.code = :warehouse';
            $parameters['warehouse'] = $selectedWarehouse;
        }
        if ($selectedProductType === 'RAW') {
            $conditions[] = "p.type = 'RAW_MATERIAL'";
        } elseif ($selectedProductType === 'FINISHED') {
            $conditions[] = "p.type = 'FINISHED_GOODS'";
        }
        if ($selectedQcStatus !== '') {
            $conditions[] = 'l.qc_status = :qc_status';
            $parameters['qc_status'] = $selectedQcStatus;
        }
        if ($expiryFrom !== '') {
            $conditions[] = 'l.expiry_date >= :expiry_from';
            $parameters['expiry_from'] = $expiryFrom;
        }
        if ($expiryTo !== '') {
            $conditions[] = 'l.expiry_date <= :expiry_to';
            $parameters['expiry_to'] = $expiryTo;
        }
        if ($search !== '') {
            $conditions[] = "(p.sku LIKE :search_sku ESCAPE '!'
                OR p.barcode LIKE :search_barcode ESCAPE '!'
                OR p.name LIKE :search_name ESCAPE '!'
                OR c.name LIKE :search_category ESCAPE '!'
                OR w.code LIKE :search_warehouse_code ESCAPE '!'
                OR w.name LIKE :search_warehouse_name ESCAPE '!'
                OR wl.location_code LIKE :search_location ESCAPE '!'
                OR l.lot_number LIKE :search_lot ESCAPE '!'
                OR s.name LIKE :search_supplier ESCAPE '!')";
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $likeSearch = '%' . $escapedSearch . '%';
            foreach (['sku', 'barcode', 'name', 'category', 'warehouse_code', 'warehouse_name', 'location', 'lot', 'supplier'] as $field) {
                $parameters['search_' . $field] = $likeSearch;
            }
        }
        switch ($selectedAlert) {
            case 'LOW':
                $conditions[] = "w.type <> 'DEFECTIVE_RETURN'";
                $conditions[] = 'COALESCE(product_totals.available_quantity, 0) < p.min_stock';
                break;
            case 'HIGH':
                $conditions[] = "w.type <> 'DEFECTIVE_RETURN'";
                $conditions[] = 'COALESCE(product_totals.available_quantity, 0) > p.max_stock';
                break;
            case 'EXPIRING':
                $conditions[] = 'i.quantity > 0 AND l.expiry_date >= CURDATE() AND l.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)';
                break;
            case 'EXPIRED':
                $conditions[] = 'i.quantity > 0 AND l.expiry_date < CURDATE()';
                break;
        }

        $whereSql = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $selectSql = '
            SELECT p.type, p.sku, p.barcode, p.name, c.name AS category,
                   w.code AS warehouse_code, w.name AS warehouse_name, w.type AS warehouse_type,
                   wl.location_code, l.lot_number, l.mfg_date, l.expiry_date, l.qc_status,
                   s.name AS supplier_name, i.quantity, i.reserved_quantity,
                   p.min_stock, p.max_stock, p.unit, w.is_audit_locked,
                   CASE
                       WHEN l.expiry_date >= CURDATE() AND l.qc_status = \'PASSED\'
                            AND w.is_audit_locked = 0 AND w.status = \'ACTIVE\' AND w.type <> \'DEFECTIVE_RETURN\'
                       THEN GREATEST(i.quantity - i.reserved_quantity, 0)
                       ELSE 0
                   END AS lot_available_quantity,
                   COALESCE(product_totals.available_quantity, 0) AS product_available_quantity'
            . $fromSql . $whereSql;

        $countQuery = $pdo->prepare('SELECT COUNT(*) ' . $fromSql . $whereSql);
        $countQuery->execute($parameters);
        $totalRows = (int) $countQuery->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $pageSize));
        $page = min($page, $totalPages);

        $csvSafe = static function ($value): string {
            $value = (string) $value;
            return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'" . $value : $value;
        };
        if ($exportCsv) {
            $csvQuery = $pdo->prepare($selectSql . ' ORDER BY p.sku, l.expiry_date, w.code, wl.location_code');
            $csvQuery->execute($parameters);
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="tra-cuu-ton-kho-' . date('Ymd-His') . '.csv"');
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new RuntimeException('Không thể tạo nội dung CSV.');
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['SKU', 'Barcode', 'Tên hàng', 'Danh mục', 'Kho', 'Vị trí', 'Số lô', 'Ngày sản xuất', 'Hạn sử dụng', 'Trạng thái QA/QC', 'Nhà cung cấp', 'Tồn tại vị trí', 'Đã giữ', 'Khả dụng lô', 'Khả dụng SKU', 'Kho khóa kiểm kê', 'Min', 'Max', 'Đơn vị']);
            while ($row = $csvQuery->fetch()) {
                fputcsv($output, [
                    $csvSafe($row['sku']),
                    $csvSafe($row['barcode']),
                    $csvSafe($row['name']),
                    $csvSafe($row['category']),
                    $csvSafe($row['warehouse_code'] . ' - ' . $row['warehouse_name']),
                    $csvSafe($row['location_code']),
                    $csvSafe($row['lot_number']),
                    $row['mfg_date'],
                    $row['expiry_date'],
                    $csvSafe($row['qc_status']),
                    $csvSafe($row['supplier_name'] ?? 'Sản xuất nội bộ / chưa xác định NCC'),
                    $row['quantity'],
                    $row['reserved_quantity'],
                    $row['lot_available_quantity'],
                    $row['product_available_quantity'],
                    $row['is_audit_locked'],
                    $row['min_stock'],
                    $row['max_stock'],
                    $csvSafe($row['unit']),
                ]);
            }
            fclose($output);
            exit;
        }

        $inventoryQuery = $pdo->prepare(
            $selectSql . ' ORDER BY p.sku, l.expiry_date, w.code, wl.location_code LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $inventoryQuery->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $inventoryQuery->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $inventoryQuery->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
        $inventoryQuery->execute();
        $inventoryRows = $inventoryQuery->fetchAll();
    } catch (Throwable $exception) {
        error_log('Inventory search query failed: ' . $exception->getMessage());
        $pageError = 'Không thể tải tồn kho từ database.';
        $warehouses = [];
        $inventoryRows = [];
    }
}

$filterParams = [];
if ($search !== '')
    $filterParams['q'] = $search;
if ($selectedWarehouse !== '')
    $filterParams['warehouse'] = $selectedWarehouse;
if ($selectedProductType !== '')
    $filterParams['product_type'] = $selectedProductType;
if ($selectedAlert !== '')
    $filterParams['alert'] = $selectedAlert;
if ($expiryFrom !== '')
    $filterParams['expiry_from'] = $expiryFrom;
if ($expiryTo !== '')
    $filterParams['expiry_to'] = $expiryTo;
if ($selectedQcStatus !== '')
    $filterParams['qc_status'] = $selectedQcStatus;
$exportUrl = BASE_URL . '/pages/inventory/?' . http_build_query($filterParams + ['export' => 'csv']);

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-3 border">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-cubes text-primary me-2"></i>Tra Cứu Tồn Kho & Cảnh Báo (FR-12, FR-13, FR-14)
            </h4>
            <div class="text-muted small">
                Tra cứu theo mã hàng, lô, vị trí và nhà cung cấp; tồn và cảnh báo được lấy trực tiếp từ database.
            </div>
        </div>
        <div class="d-flex gap-2">
            <?php if (canAccessPage('audits')): ?>
                <a href="<?= BASE_URL ?>/pages/audits/" class="btn btn-outline-danger btn-sm">
                    <i class="fa-solid fa-clipboard-check me-1"></i>
                    <?= hasRole(ROLE_DIRECTOR)
                        ? 'Phê duyệt biên bản kiểm kê (FR-15)'
                        : 'Kiểm kê & Cân bằng tồn kho (FR-15)' ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($pageError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($filterError !== ''): ?>
        <div class="alert alert-warning" role="alert"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($auditBlindLockActive): ?>
        <?php
        $assignedCodes = array_map(
            static fn(array $a): string => $a['audit_code'] . ' (' . $a['warehouse_code'] . ')',
            $activeAuditAssignments
        );
        ?>
        <div class="card border-warning shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold text-warning-emphasis mb-2">
                    <i class="fa-solid fa-eye-slash me-2"></i>Tạm khóa tra cứu tồn kho trong lúc kiểm kê
                </h5>
                <p class="mb-2">
                    Tài khoản của bạn hiện đang được phân công kiểm đếm cho biên bản:
                    <strong><?= htmlspecialchars(implode(', ', $assignedCodes), ENT_QUOTES, 'UTF-8') ?></strong>.
                </p>
                <p class="text-muted small mb-3">
                    Để đảm bảo nguyên tắc kiểm đếm mù (không xem trước số lượng tồn kho sổ sách) và phòng chống gian lận,
                    hệ thống tạm ẩn toàn bộ chức năng tra cứu và xuất số liệu tồn kho cho đến khi bạn hoàn tất gửi biên bản kiểm kê.
                </p>
                <a href="<?= BASE_URL ?>/pages/audits/" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-clipboard-check me-1"></i>Đi tới Kiểm kê &amp; Cân bằng để nhập số đếm
                </a>
            </div>
        </div>
    <?php else: ?>

    <form method="get" class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="row g-2">
                <div class="col-md-3">
                    <label for="inventorySearch" class="form-label small fw-bold">Từ khóa tìm kiếm</label>
                    <input type="search" class="form-control form-control-sm" id="inventorySearch" name="q"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" maxlength="100"
                        placeholder="SKU, tên, barcode, lô, vị trí, NCC...">
                </div>
                <div class="col-md-3">
                    <label for="warehouseFilter" class="form-label small fw-bold">Kho lưu trữ (FR-02)</label>
                    <select class="form-select form-select-sm" id="warehouseFilter" name="warehouse">
                        <?php if (!hasRole(ROLE_STAFF)): ?>
                            <option value="">-- Tất cả kho --</option>
                        <?php endif; ?>
                        <?php foreach ($warehouses as $w): ?>
                            <option value="<?= htmlspecialchars($w['code'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $selectedWarehouse === $w['code'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($w['code'] . ' - ' . $w['name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="productTypeFilter" class="form-label small fw-bold">Phân loại hàng hóa</label>
                    <select class="form-select form-select-sm" id="productTypeFilter" name="product_type">
                        <?php if ($stockWarehouseType === null): ?>
<option value="">-- Tất cả chủng loại --</option>
<?php endif; ?>
                        <?php if ($stockWarehouseType !== 'FINISHED_GOODS'): ?>
<option value="RAW" <?= $selectedProductType === 'RAW' ? 'selected' : '' ?>>Nguyên vật liệu (Raw
                            Materials)</option>
<?php endif; ?>
                        <?php if ($stockWarehouseType !== 'RAW_MATERIAL'): ?>
<option value="FINISHED" <?= $selectedProductType === 'FINISHED' ? 'selected' : '' ?>>Thành phẩm
                            (Finished Goods)</option>
<?php endif; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="inventoryAlertFilter" class="form-label small fw-bold">Bộ lọc cảnh báo (FR-13)</label>
                    <select class="form-select form-select-sm" id="inventoryAlertFilter" name="alert">
                        <option value="">-- Tất cả trạng thái --</option>
                        <option value="LOW" <?= $selectedAlert === 'LOW' ? 'selected' : '' ?>>Cảnh báo: Dưới mức tồn Min
                        </option>
                        <option value="EXPIRING" <?= $selectedAlert === 'EXPIRING' ? 'selected' : '' ?>>Cảnh báo: Cận hạn
                            sử dụng (≤ 60 ngày)</option>
                        <option value="EXPIRED" <?= $selectedAlert === 'EXPIRED' ? 'selected' : '' ?>>Cảnh báo: Đã quá hạn
                            sử dụng</option>
                        <option value="HIGH" <?= $selectedAlert === 'HIGH' ? 'selected' : '' ?>>Cảnh báo: Vượt mức tồn Max
                        </option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="expiryFrom" class="form-label small fw-bold">Hạn sử dụng từ</label>
                    <input type="date" class="form-control form-control-sm" id="expiryFrom" name="expiry_from"
                        value="<?= htmlspecialchars($expiryFrom, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-3">
                    <label for="expiryTo" class="form-label small fw-bold">Hạn sử dụng đến</label>
                    <input type="date" class="form-control form-control-sm" id="expiryTo" name="expiry_to"
                        value="<?= htmlspecialchars($expiryTo, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-3">
                    <label for="qcStatusFilter" class="form-label small fw-bold">Trạng thái QA/QC</label>
                    <select class="form-select form-select-sm" id="qcStatusFilter" name="qc_status">
                        <option value="">-- Tất cả trạng thái QC --</option>
                        <option value="PASSED" <?= $selectedQcStatus === 'PASSED' ? 'selected' : '' ?>>Đạt</option>
                        <option value="PENDING" <?= $selectedQcStatus === 'PENDING' ? 'selected' : '' ?>>Chờ kiểm tra
                        </option>
                        <option value="REJECTED" <?= $selectedQcStatus === 'REJECTED' ? 'selected' : '' ?>>Không đạt
                        </option>
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap justify-content-end gap-2 mt-3">
                    <a href="<?= BASE_URL ?>/pages/inventory/" class="btn btn-outline-secondary btn-sm">Xóa bộ lọc</a>
                    <button type="submit" class="btn btn-primary btn-sm"><i
                            class="fa-solid fa-magnifying-glass me-1"></i>Tra cứu</button>
                </div>
            </div>
        </div>
    </form>

    <!-- BẢNG DỮ LIỆU TỒN KHO CHI TIẾT -->
    <div class="custom-table shadow-sm">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
            <div>
                <h6 class="fw-bold mb-1">Danh sách tồn kho theo vị trí và số lô</h6>
                <span class="small text-muted">Hiển thị <?= number_format(count($inventoryRows)) ?> /
                    <?= number_format($totalRows) ?> dòng</span>
            </div>
            <a href="<?= htmlspecialchars($exportUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-success btn-sm">
                <i class="fa-solid fa-file-csv me-1"></i>Xuất CSV
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Mã Hàng / Barcode</th>
                        <th>Tên Hàng Hóa</th>
                        <th>Kho & Vị Trí Kệ</th>
                        <th>Số Lô & HSD (FEFO)</th>
                        <th>Nhà Cung Cấp</th>
                        <th class="text-center">Tồn / Định Mức</th>
                        <th>Cảnh Báo</th>
                        <th class="text-end">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $qcStatusLabels = ['PASSED' => ['Đạt', 'success'], 'PENDING' => ['Chờ QC', 'warning text-dark'], 'REJECTED' => ['Không đạt', 'danger']]; ?>
                    <?php foreach ($inventoryRows as $item):
                        $productType = $item['type'] === 'FINISHED_GOODS' ? 'FINISHED' : 'RAW';
                        $warehouseLabel = $item['warehouse_code'] . ' (' . $item['warehouse_name'] . ')';
                        $supplierLabel = $item['supplier_name'] ?? 'Sản xuất nội bộ / chưa xác định NCC';
                        $isQuarantine = $item['warehouse_type'] === 'DEFECTIVE_RETURN';
                        $isLow = !$isQuarantine && (float) $item['product_available_quantity'] < (float) $item['min_stock'];
                        $isHigh = !$isQuarantine && (float) $item['product_available_quantity'] > (float) $item['max_stock'];
                        $expiryDate = new DateTimeImmutable($item['expiry_date']);
                        $daysToExpiry = (int) (new DateTimeImmutable('today'))->diff($expiryDate)->format('%r%a');
                        $isExpired = $daysToExpiry < 0 && (float) $item['quantity'] > 0;
                        $isExpiring = $daysToExpiry >= 0 && $daysToExpiry <= 60 && (float) $item['quantity'] > 0;
                        $alertCodes = [];
                        if ($isLow)
                            $alertCodes[] = 'LOW';
                        if ($isHigh)
                            $alertCodes[] = 'HIGH';
                        if ($isExpiring)
                            $alertCodes[] = 'EXPIRING';
                        if ($isExpired)
                            $alertCodes[] = 'EXPIRED';
                        ?>
                        <tr>
                            <td>
                                <strong
                                    class="text-dark"><?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div class="text-muted small"><i
                                        class="fa-solid fa-barcode me-1"></i><?= htmlspecialchars($item['barcode'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small
                                    class="text-muted"><?= htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= htmlspecialchars($warehouseLabel, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <span class="badge bg-light text-dark border">
                                    <i
                                        class="fa-solid fa-location-dot text-danger me-1"></i><code><?= htmlspecialchars($item['location_code'], ENT_QUOTES, 'UTF-8') ?></code>
                                </span>
                            </td>
                            <td>
                                <div class="badge bg-dark"><?= htmlspecialchars($item['lot_number'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="small text-muted mt-1">HSD:
                                    <strong><?= htmlspecialchars(date('d/m/Y', strtotime($item['expiry_date'])), ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                                <?php
                                $qcStatus = $qcStatusLabels[$item['qc_status']] ?? [$item['qc_status'], 'secondary'];
                                ?>
                                <span
                                    class="badge text-bg-<?= htmlspecialchars($qcStatus[1], ENT_QUOTES, 'UTF-8') ?> mt-1">QC:
                                    <?= htmlspecialchars($qcStatus[0], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if ((int) $item['is_audit_locked'] === 1): ?>
                                    <span class="badge text-bg-secondary mt-1">Kho khóa kiểm kê</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="small"><?= htmlspecialchars($supplierLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="text-center">
                                <span class="fs-6 fw-bold <?= $isLow ? 'text-danger' : 'text-primary' ?>">
                                    <?= number_format((float) $item['quantity'], 0, ',', '.') ?>
                                    <?= htmlspecialchars($item['unit'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    <?php /* QUARANTINE_DISPLAY_V1 */ ?>
<?php if ($isQuarantine): ?>
    <span class="badge bg-warning text-dark">
        H&#224;ng c&#225;ch ly
    </span>
    <div class="text-danger mt-1">
        Kh&#7843; d&#7909;ng: 0
    </div>
    <div>
        Kh&#244;ng &#273;&#432;&#7907;c c&#7845;p ph&#225;t
    </div>
<?php else: ?>
Khả dụng lô: <?= number_format((float) $item['lot_available_quantity'], 0, ',', '.') ?>
                                    · Khả dụng SKU:
                                    <?= number_format((float) $item['product_available_quantity'], 0, ',', '.') ?>
                                    · Min: <?= number_format((int) $item['min_stock']) ?> | Max:
                                    <?= number_format((int) $item['max_stock']) ?>
<?php endif; ?>
                                    <?php if ((float) $item['reserved_quantity'] > 0): ?>
                                        <div>Đã giữ tại vị trí:
                                            <?= number_format((float) $item['reserved_quantity'], 0, ',', '.') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($isLow): ?>
                                    <span class="badge bg-danger mb-1 d-block">Dưới mức Min</span>
                                <?php endif; ?>
                                <?php if ($isHigh): ?>
                                    <span class="badge bg-danger mb-1 d-block">Vượt mức Max</span>
                                <?php endif; ?>
                                <?php if ($isExpiring): ?>
                                    <span class="badge bg-warning text-dark mb-1 d-block">Cận hạn (<?= $daysToExpiry ?>
                                        ngày)</span>
                                <?php endif; ?>
                                <?php if ($isExpired): ?>
                                    <span class="badge bg-danger mb-1 d-block">Đã quá hạn (<?= abs($daysToExpiry) ?>
                                        ngày)</span>
                                <?php endif; ?>
                                <?php if (!$alertCodes): ?>
                                    <span class="badge bg-success-subtle text-success">An toàn</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <?php $issuePage = $productType === 'FINISHED' ? 'issues_finished' : 'issues_raw'; ?>
                                    <?php if (canAccessPage($issuePage)): ?>
                                        <a href="<?= BASE_URL ?>/pages/issues/?type=<?= $productType === 'FINISHED' ? 'finished' : 'raw' ?>&auto_lot=<?= rawurlencode($item['lot_number']) ?>"
                                            class="btn btn-light border" title="Xuất kho">
                                            <i class="fa-solid fa-share-from-square text-warning"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($inventoryRows === []): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <?= $pageError === '' ? 'Không tìm thấy tồn kho phù hợp với bộ lọc.' : 'Không thể tải dữ liệu tồn kho.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="mt-3" aria-label="Phân trang tồn kho">
            <ul class="pagination pagination-sm justify-content-end">
                <?php
                $pageLink = static function (int $targetPage) use ($filterParams): string {
                    return BASE_URL . '/pages/inventory/?' . http_build_query($filterParams + ['page' => $targetPage]);
                };
                ?>
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($pageLink(max(1, $page - 1)), ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Trang trước">Trước</a>
                </li>
                <li class="page-item disabled"><span class="page-link">Trang <?= number_format($page) ?> /
                        <?= number_format($totalPages) ?></span></li>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link"
                        href="<?= htmlspecialchars($pageLink(min($totalPages, $page + 1)), ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Trang sau">Sau</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php
include __DIR__ . '/../../includes/footer.php';
?>