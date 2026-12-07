<?php
/**
 * FR-04: QUẢN LÝ VỊ TRÍ LƯU TRỮ (KHO -> KHU VỰC -> DÃY -> KỆ -> TẦNG -> Ô)
 * Hỗ trợ thêm mới ô/kệ, tùy chỉnh trạng thái và di chuyển hàng hóa nội bộ trong kho
 */
$pageTitle = 'Quản Lý Vị Trí Lưu Trữ (FR-04)';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
requirePageAccess('locations');

$pdo = Database::getConnection();
$staffWarehouse = staffWarehouseId();

$selectedWhCode = trim(
    is_string($_GET['warehouse'] ?? null)
        ? $_GET['warehouse']
        : ''
);

if ($staffWarehouse !== null) {
    $selectedWhCode = currentUser()['warehouse_code'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flashType = 'warning';
    $flashText = 'Yêu cầu không hợp lệ.';

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $flashText = 'Phiên làm việc không hợp lệ.';
    } elseif ($pdo === null) {
        $flashType = 'danger';
        $flashText = 'Không thể kết nối cơ sở dữ liệu.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create_location') {
                $warehouseId = filter_var($_POST['warehouse_id'] ?? null, FILTER_VALIDATE_INT);
                $zoneId = $_POST['zone_id'] !== '' ? filter_var($_POST['zone_id'], FILTER_VALIDATE_INT) : null;
                $aisle = strtoupper(trim((string) ($_POST['aisle'] ?? '')));
                $rack = strtoupper(trim((string) ($_POST['rack'] ?? '')));
                $shelf = strtoupper(trim((string) ($_POST['shelf'] ?? '')));
                $bin = strtoupper(trim((string) ($_POST['bin'] ?? '')));
                $maxWeight = (float) ($_POST['max_weight_kg'] ?? 1000);
                $code = strtoupper(trim((string) ($_POST['location_code'] ?? '')));

                if (!$warehouseId || $aisle === '' || $rack === '' || $shelf === '' || $bin === '' || $maxWeight <= 0) {
                    throw new DomainException('Vui lòng nhập đầy đủ Kho, Dãy, Kệ, Tầng, Ô và tải trọng hợp lệ.');
                }

                                assertWarehouseAccess((int) $warehouseId);

                if ($zoneId !== null) {

                    if ($zoneId === false || $zoneId <= 0) {
                        throw new DomainException(
                            'Khu vực lưu trữ không hợp lệ.'
                        );
                    }

                    $zoneCheck = $pdo->prepare(
                        'SELECT id FROM warehouse_zones
                         WHERE id = ?
                           AND warehouse_id = ?'
                    );

                    $zoneCheck->execute([
                        $zoneId,
                        $warehouseId,
                    ]);

                    if (!$zoneCheck->fetchColumn()) {
                        throw new DomainException(
                            'Khu vực không thuộc kho đã chọn.'
                        );
                    }
                }

                $whStmt = $pdo->prepare(
                    'SELECT code FROM warehouses WHERE id = ?'
                );
                $whStmt->execute([$warehouseId]);
                $whCode = $whStmt->fetchColumn();
                if (!$whCode) {
                    throw new DomainException('Kho không tồn tại.');
                }
                if ($code === '') {
                    $code = str_replace('-', '', $whCode) . '-' . $aisle . '-' . $rack . '-' . $shelf . '-' . $bin;
                }

                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO warehouse_locations (warehouse_id, zone_id, location_code, aisle, rack, shelf, bin, max_weight_kg, is_occupied, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 1)'
                );
                $stmt->execute([$warehouseId, $zoneId ?: null, $code, $aisle, $rack, $shelf, $bin, $maxWeight]);
                $locId = (int) $pdo->lastInsertId();
                logAudit($pdo, 'INSERT', 'WAREHOUSE_LOCATION', (string) $locId, ['location_code' => $code, 'warehouse_id' => $warehouseId]);
                $pdo->commit();
                $flashType = 'success';
                $flashText = 'Đã thêm vị trí lưu trữ ' . $code . '.';
            } elseif ($action === 'toggle_status') {
                $locId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$locId) {
                    throw new DomainException('Vị trí không hợp lệ.');
                }
                $pdo->beginTransaction();
                                $curStmt = $pdo->prepare(
                    'SELECT warehouse_id,
                            location_code,
                            status,
                            is_occupied
                     FROM warehouse_locations
                     WHERE id = ?
                     FOR UPDATE'
                );
                $curStmt->execute([$locId]);
                $loc = $curStmt->fetch();
                if (!$loc) {
                    throw new DomainException('Không tìm thấy vị trí.');
                }
                                assertWarehouseAccess(
                    (int) $loc['warehouse_id']
                );

                $newStatus = (int) $loc['status'] === 1 ? 0 : 1;
                if ($newStatus === 0 && (int) $loc['is_occupied'] === 1) {
                    throw new DomainException('Vị trí đang chứa hàng, vui lòng chuyển hàng sang ô khác trước khi bảo trì.');
                }
                $pdo->prepare('UPDATE warehouse_locations SET status = ? WHERE id = ?')->execute([$newStatus, $locId]);
                logAudit($pdo, 'UPDATE', 'WAREHOUSE_LOCATION', (string) $locId, ['location_code' => $loc['location_code'], 'status' => $newStatus]);
                $pdo->commit();
                $flashType = 'success';
                $flashText = 'Đã cập nhật trạng thái vị trí ' . $loc['location_code'] . '.';
            } elseif ($action === 'move_bin') {
                $invId = filter_var($_POST['inventory_id'] ?? null, FILTER_VALIDATE_INT);
                $toLocationId = filter_var($_POST['to_location_id'] ?? null, FILTER_VALIDATE_INT);
                $moveQty = wmsParseQuantity($_POST['move_qty'] ?? null);

                if (!$invId || !$toLocationId || $moveQty === null) {
                    throw new DomainException('Thông tin di chuyển vị trí không hợp lệ.');
                }

                $pdo->beginTransaction();
                $invStmt = $pdo->prepare('SELECT * FROM inventory WHERE id = ? FOR UPDATE');
                $invStmt->execute([$invId]);
                $inv = $invStmt->fetch();
                                if (!$inv) {
                    throw new DomainException(
                        'Không tìm thấy dòng tồn kho cần chuyển.'
                    );
                }

                assertWarehouseAccess(
                    (int) $inv['warehouse_id']
                );
                if ((int) $inv['location_id'] === $toLocationId) {
                    throw new DomainException('Vị trí đích phải khác vị trí hiện tại.');
                }
                if ($moveQty > ((float) $inv['quantity'] - (float) $inv['reserved_quantity'] + 0.0005)) {
                    throw new DomainException('Số lượng chuyển vượt quá tồn khả dụng tại vị trí nguồn.');
                }

                // Kiểm tra vị trí đích cùng kho
                $toLocStmt = $pdo->prepare('SELECT warehouse_id, location_code FROM warehouse_locations WHERE id = ? AND status = 1');
                $toLocStmt->execute([$toLocationId]);
                $toLoc = $toLocStmt->fetch();
                if (!$toLoc || (int) $toLoc['warehouse_id'] !== (int) $inv['warehouse_id']) {
                    throw new DomainException('Vị trí đích phải thuộc cùng kho (nếu khác kho hãy dùng chức năng Điều chuyển kho FR-10).');
                }

                $fromChange = adjustInventoryStock($pdo, (int) $inv['warehouse_id'], (int) $inv['location_id'], (int) $inv['product_id'], (int) $inv['lot_id'], -$moveQty);
                $toChange = adjustInventoryStock($pdo, (int) $inv['warehouse_id'], $toLocationId, (int) $inv['product_id'], (int) $inv['lot_id'], $moveQty);
                $moveCode = generateDocCode('VT');
                recordStockMovement($pdo, 'TRANSFER_OUT', (int) $inv['warehouse_id'], (int) $inv['location_id'], (int) $inv['product_id'], (int) $inv['lot_id'], $fromChange['before'], $fromChange['after'], 'LOCATION_MOVE', (int) $invId, $moveCode, 'Sắp xếp lại vị trí trong cùng kho.');
                recordStockMovement($pdo, 'TRANSFER_IN', (int) $inv['warehouse_id'], $toLocationId, (int) $inv['product_id'], (int) $inv['lot_id'], $toChange['before'], $toChange['after'], 'LOCATION_MOVE', (int) $invId, $moveCode, 'Sắp xếp lại vị trí trong cùng kho.');

                logAudit($pdo, 'UPDATE', 'LOCATION_MOVE', (string) $invId, [
                    'from_location_id' => $inv['location_id'],
                    'to_location_id' => $toLocationId,
                    'quantity' => $moveQty,
                ]);
                $pdo->commit();
                $flashType = 'success';
                $flashText = 'Đã sắp xếp/chuyển ' . $moveQty . ' đơn vị sang vị trí ' . $toLoc['location_code'] . '.';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashType = 'danger';
            $flashText = $e->getCode() === '23000' ? 'Mã vị trí đã tồn tại.' : 'Lỗi cơ sở dữ liệu.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashText = $e->getMessage();
        }
    }

    setFlashMessage($flashType, $flashText);
    header('Location: ' . BASE_URL . '/pages/locations/' . ($selectedWhCode !== '' ? '?warehouse=' . urlencode($selectedWhCode) : ''));
    exit;
}

$flashMessage = consumeFlashMessage();
$warehouses = [];
$zones = [];
$locations = [];
$stockItems = [];

if ($pdo !== null) {
        if ($staffWarehouse !== null) {

        $warehouseQuery = $pdo->prepare(
            'SELECT id, code, name, type
             FROM warehouses
             WHERE id = ?'
        );

        $warehouseQuery->execute([$staffWarehouse]);
        $warehouses = $warehouseQuery->fetchAll();

        $zoneQuery = $pdo->prepare(
            'SELECT id, warehouse_id, zone_code, zone_name
             FROM warehouse_zones
             WHERE warehouse_id = ?
             ORDER BY zone_code'
        );

        $zoneQuery->execute([$staffWarehouse]);
        $zones = $zoneQuery->fetchAll();

    } else {

        $warehouses = $pdo->query(
            'SELECT id, code, name, type
             FROM warehouses
             ORDER BY code'
        )->fetchAll();

        $zones = $pdo->query(
            'SELECT id, warehouse_id, zone_code, zone_name
             FROM warehouse_zones
             ORDER BY zone_code'
        )->fetchAll();
    }
    $sql = 'SELECT wl.*, w.code AS warehouse_code, w.name AS warehouse_name, z.zone_name,
                   COALESCE(SUM(i.quantity), 0) AS total_qty,
                   COUNT(DISTINCT CASE WHEN i.quantity > 0 THEN i.lot_id END) AS lot_count
            FROM warehouse_locations wl
            INNER JOIN warehouses w ON w.id = wl.warehouse_id
            LEFT JOIN warehouse_zones z ON z.id = wl.zone_id
            LEFT JOIN inventory i ON i.location_id = wl.id';
    $params = [];
    if ($selectedWhCode !== '') {
        $sql .= ' WHERE w.code = ?';
        $params[] = $selectedWhCode;
    }
    $sql .= ' GROUP BY wl.id ORDER BY w.code, wl.location_code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $locations = $stmt->fetchAll();

    $stockSql = 'SELECT i.id AS inventory_id, i.warehouse_id, i.location_id, i.quantity AS stock_quantity, (i.quantity - i.reserved_quantity) AS available_qty,
                        w.code AS warehouse_code, wl.location_code, p.sku, p.name AS product_name, p.unit, l.lot_number
                 FROM inventory i
                 INNER JOIN warehouses w ON w.id = i.warehouse_id
                 INNER JOIN warehouse_locations wl ON wl.id = i.location_id
                 INNER JOIN products p ON p.id = i.product_id
                 INNER JOIN product_lots l ON l.id = i.lot_id
                 WHERE i.quantity > 0' . ($selectedWhCode !== '' ? ' AND w.code = ?' : '') . '
                 ORDER BY w.code, wl.location_code';
    $stStmt = $pdo->prepare($stockSql);
    $stStmt->execute($params);
    $stockItems = $stStmt->fetchAll();
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-3 border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-layer-group text-primary me-2"></i>Quản Lý Vị Trí Lưu Trữ (FR-04)</h4>
            <div class="text-muted small">Phân cấp Kho &rarr; Khu vực &rarr; Dãy &rarr; Kệ &rarr; Tầng/Ô chứa &bull; Sắp xếp hàng hóa trong kho.</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#moveBinModal">
                <i class="fa-solid fa-dolly me-1"></i> Sắp xếp / Đổi vị trí
            </button>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLocationModal">
                <i class="fa-solid fa-plus me-1"></i> Thêm Ô/Kệ Mới
            </button>
        </div>
    </div>

    <?php if ($flashMessage !== null): ?>
        <div class="alert alert-<?= wmsEsc($flashMessage['type']) ?> alert-dismissible fade show">
            <?= wmsEsc($flashMessage['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="get" class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex flex-wrap align-items-end gap-3">
            <div style="min-width: 280px;">
                <label class="form-label small fw-bold">Lọc theo Kho</label>
                <select name="warehouse" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php if (!hasRole(ROLE_STAFF)): ?>
                        <option value="">-- Tất cả 11 Kho --</option>
                    <?php endif; ?>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= wmsEsc($w['code']) ?>" <?= $selectedWhCode === $w['code'] ? 'selected' : '' ?>>
                            <?= wmsEsc($w['code'] . ' - ' . $w['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!hasRole(ROLE_STAFF) && $selectedWhCode !== ''): ?>
                <a href="<?= BASE_URL ?>/pages/locations/" class="btn btn-sm btn-outline-secondary">Xem tất cả kho</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="custom-table shadow-sm">
                <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Danh sách Ô/Kệ lưu trữ (<?= count($locations) ?>)</h6>
                </div>
                <div class="table-responsive" style="max-height: 540px;">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Mã Vị Trí</th>
                                <th>Kho / Khu vực</th>
                                <th>Dãy - Kệ - Tầng - Ô</th>
                                <th class="text-center">Chứa hàng</th>
                                <th>Trạng thái</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($locations as $loc): ?>
                                <tr>
                                    <td><code><?= wmsEsc($loc['location_code']) ?></code></td>
                                    <td>
                                        <span class="fw-semibold small"><?= wmsEsc($loc['warehouse_code']) ?></span>
                                        <div class="small text-muted"><?= wmsEsc($loc['zone_name'] ?? 'Khu chung') ?></div>
                                    </td>
                                    <td class="small"><?= wmsEsc($loc['aisle'] . ' · ' . $loc['rack'] . ' · ' . $loc['shelf'] . ' · ' . $loc['bin']) ?></td>
                                    <td class="text-center">
                                        <?php if ((int) $loc['total_qty'] > 0): ?>
                                            <span class="badge bg-primary"><?= number_format((int) $loc['total_qty'], 0, '.', '') ?> đv (<?= (int) $loc['lot_count'] ?> lô)</span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border">Trống</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= (int) $loc['status'] === 1 ? 'bg-success-subtle text-success' : 'bg-warning text-dark' ?>">
                                            <?= (int) $loc['status'] === 1 ? 'Sẵn sàng' : 'Bảo trì' ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <form method="post" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="location_id" value="<?= (int) $loc['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-light border" title="Đổi trạng thái">
                                                <i class="fa-solid fa-power-off"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="custom-table shadow-sm">
                <div class="p-3 border-bottom bg-white">
                    <h6 class="fw-bold mb-0">Hàng hóa đang đặt tại các Ô/Kệ</h6>
                </div>
                <div class="table-responsive" style="max-height: 540px;">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Vị trí</th>
                                <th>SKU &amp; Lô</th>
                                <th class="text-end">Tồn tại vị trí</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stockItems as $item): ?>
                                <tr>
                                    <td>
                                        <code><?= wmsEsc($item['location_code']) ?></code>
                                        <div class="small text-muted"><?= wmsEsc($item['warehouse_code']) ?></div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold"><?= wmsEsc($item['product_name']) ?></div>
                                        <span class="badge bg-secondary"><?= wmsEsc($item['lot_number']) ?></span>
                                    </td>
                                    <td class="text-end fw-bold"><?= number_format((int) $item['stock_quantity'], 0, '.', '') ?> <?= wmsEsc($item['unit']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($stockItems === []): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">Chưa có hàng hóa tại các vị trí đang lọc.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Thêm Vị Trí -->
<div class="modal fade" id="addLocationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create_location">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Thêm Ô/Kệ Lưu Trữ Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold">Kho lưu trữ *</label>
                            <select name="warehouse_id" class="form-select form-select-sm" required>
                                <?php foreach ($warehouses as $w): ?>
                                    <option value="<?= (int) $w['id'] ?>" <?= $selectedWhCode === $w['code'] ? 'selected' : '' ?>>
                                        <?= wmsEsc($w['code'] . ' - ' . $w['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Khu vực (Zone)</label>
                            <select name="zone_id" class="form-select form-select-sm">
                                <option value="">-- Khu chung --</option>
                                <?php foreach ($zones as $z): ?>
                                    <option value="<?= (int) $z['id'] ?>"><?= wmsEsc($z['zone_code'] . ' - ' . $z['zone_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-3"><label class="form-label small fw-bold">Dãy *</label><input type="text" name="aisle" class="form-control form-control-sm" value="A" required></div>
                        <div class="col-3"><label class="form-label small fw-bold">Kệ *</label><input type="text" name="rack" class="form-control form-control-sm" value="R02" required></div>
                        <div class="col-3"><label class="form-label small fw-bold">Tầng *</label><input type="text" name="shelf" class="form-control form-control-sm" value="S01" required></div>
                        <div class="col-3"><label class="form-label small fw-bold">Ô *</label><input type="text" name="bin" class="form-control form-control-sm" value="B01" required></div>
                        <div class="col-6"><label class="form-label small fw-bold">Mã vị trí (tự sinh nếu trống)</label><input type="text" name="location_code" class="form-control form-control-sm" placeholder="VD: KNL01-A-R02-S01-B01"></div>
                        <div class="col-6"><label class="form-label small fw-bold">Tải trọng tối đa (Kg)</label><input type="number" name="max_weight_kg" class="form-control form-control-sm" value="1500" min="1" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary btn-sm">Lưu vị trí</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Đổi Vị Trí Trong Kho -->
<div class="modal fade" id="moveBinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="move_bin">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Sắp Xếp / Chuyển Vị Trí Hàng Trong Cùng Kho</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold">Chọn lô hàng tại vị trí nguồn *</label>
                            <select name="inventory_id" class="form-select form-select-sm" required>
                                <option value="">-- Chọn hàng &amp; vị trí hiện tại --</option>
                                <?php foreach ($stockItems as $st): ?>
                                    <option value="<?= (int) $st['inventory_id'] ?>">
                                        <?= wmsEsc($st['warehouse_code'] . ' | ' . $st['location_code'] . ' | ' . $st['sku'] . ' (' . $st['lot_number'] . ') - Khả dụng: ' . $st['available_qty'] . ' ' . $st['unit']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Vị trí đích (cùng kho) *</label>
                            <select name="to_location_id" class="form-select form-select-sm" required>
                                <option value="">-- Chọn ô/kệ đích --</option>
                                <?php foreach ($locations as $loc): if ((int) $loc['status'] === 1): ?>
                                    <option value="<?= (int) $loc['id'] ?>">
                                        <?= wmsEsc($loc['warehouse_code'] . ' - ' . $loc['location_code']) ?>
                                    </option>
                                <?php endif; endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Số lượng di chuyển *</label>
                            <input type="number" name="move_qty" class="form-control form-control-sm" min="1" step="1" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary btn-sm">Xác nhận chuyển kệ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
