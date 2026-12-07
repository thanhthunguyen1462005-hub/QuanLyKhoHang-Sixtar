<?php
/**
 * FR-03: QUẢN LÝ HÀNG HÓA (SKU / BARCODE) & LÔ SẢN XUẤT (LOT / EXPIRY)
 */
$pageTitle = 'Quản Lý Hàng Hóa & Số Lô (FR-03)';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
requirePageAccess('products');

$pdo = Database::getConnection();
$canManage = hasRole(ROLE_MANAGER);
$staffWarehouse = staffWarehouseId();
$activeAuditAssignments = getActiveAuditCountingAssignments(
    $pdo,
    (int) (currentUser()['id'] ?? 0)
);
$hideStockForAudit = $activeAuditAssignments !== [] || staffAuditRestricted();

$showStock = hasRole(
    ROLE_DIRECTOR,
    ROLE_MANAGER,
    ROLE_STAFF,
    ROLE_PLANNING
);
$tab = ($_GET['tab'] ?? 'products') === 'lots' ? 'lots' : 'products';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flashType = 'warning';
    $flashText = 'Yêu cầu không hợp lệ.';
    $redirectTab = $_POST['redirect_tab'] ?? 'products';

    if (!$canManage) {
        $flashText = 'Chỉ Quản lý kho mới có quyền thêm hoặc cập nhật hàng hóa và lô hàng.';
    } elseif (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        $flashText = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } elseif ($pdo === null) {
        $flashType = 'danger';
        $flashText = 'Không thể kết nối cơ sở dữ liệu.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'create_product' || $action === 'update_product') {
                $pid = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
                $sku = strtoupper(trim((string) ($_POST['sku'] ?? '')));
                $barcode = trim((string) ($_POST['barcode'] ?? ''));
                $name = trim((string) ($_POST['name'] ?? ''));
                $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
                $unit = trim((string) ($_POST['unit'] ?? ''));
                $type = $_POST['type'] ?? '';
                $minStock = filter_var($_POST['min_stock'] ?? 0, FILTER_VALIDATE_INT);
                $maxStock = filter_var($_POST['max_stock'] ?? 1000, FILTER_VALIDATE_INT);
                $costPrice = (float) ($_POST['cost_price'] ?? 0);
                $salePrice = (float) ($_POST['sale_price'] ?? 0);
                $status = $_POST['status'] ?? 'ACTIVE';

                if (
                    $sku === '' || $barcode === '' || $name === '' || !$categoryId || $unit === ''
                    || !in_array($type, ['RAW_MATERIAL', 'FINISHED_GOODS'], true)
                    || $minStock === false || $minStock < 0 || $maxStock === false || $maxStock < $minStock
                    || $costPrice < 0 || $salePrice < 0
                    || !in_array($status, ['ACTIVE', 'DISCONTINUED'], true)
                ) {
                    throw new DomainException('Thông tin hàng hóa không hợp lệ (kiểm tra SKU, Barcode, định mức Min ≤ Max, đơn giá ≥ 0).');
                }

                $pdo->beginTransaction();
                if ($action === 'create_product') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO products (sku, barcode, name, category_id, unit, type, min_stock, max_stock, cost_price, sale_price, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$sku, $barcode, $name, $categoryId, $unit, $type, $minStock, $maxStock, $costPrice, $salePrice, $status]);
                    $newId = (int) $pdo->lastInsertId();

                    // Tạo tiêu chí kiểm định QC mặc định cho SKU mới
                    $qcStmt = $pdo->prepare('INSERT IGNORE INTO qc_criteria (product_id, criterion_name) VALUES (?, ?)');
                    foreach (['Ngoại quan', 'Chất lượng theo quy cách', 'Bao bì / tình trạng bảo quản'] as $crit) {
                        $qcStmt->execute([$newId, $crit]);
                    }
                    logAudit($pdo, 'INSERT', 'PRODUCT', (string) $newId, ['sku' => $sku, 'name' => $name]);
                    $flashText = 'Đã thêm hàng hóa ' . $sku . ' thành công.';
                } else {
                    if (!$pid) {
                        throw new DomainException('Không xác định được mặt hàng cần cập nhật.');
                    }
                    $stmt = $pdo->prepare(
                        'UPDATE products SET sku = ?, barcode = ?, name = ?, category_id = ?, unit = ?, type = ?, min_stock = ?, max_stock = ?, cost_price = ?, sale_price = ?, status = ? WHERE id = ?'
                    );
                    $stmt->execute([$sku, $barcode, $name, $categoryId, $unit, $type, $minStock, $maxStock, $costPrice, $salePrice, $status, $pid]);
                    logAudit($pdo, 'UPDATE', 'PRODUCT', (string) $pid, ['sku' => $sku, 'name' => $name, 'status' => $status]);
                    $flashText = 'Đã cập nhật hàng hóa ' . $sku . '.';
                }
                $pdo->commit();
                $flashType = 'success';
            } elseif ($action === 'create_lot') {
                $redirectTab = 'lots';
                $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
                $lotNumber = strtoupper(trim((string) ($_POST['lot_number'] ?? '')));
                $supplierId = $_POST['supplier_id'] !== '' ? filter_var($_POST['supplier_id'], FILTER_VALIDATE_INT) : null;
                $mfgDate = $_POST['mfg_date'] ?? '';
                $expiryDate = $_POST['expiry_date'] ?? '';
                $unitCost = (float) ($_POST['unit_cost'] ?? 0);
                $notes = trim((string) ($_POST['notes'] ?? ''));

                if (!$productId || $lotNumber === '' || $mfgDate === '' || $expiryDate === '' || $expiryDate < $mfgDate || $unitCost < 0) {
                    throw new DomainException('Thông tin lô hàng không hợp lệ (Hạn sử dụng phải >= Ngày sản xuất).');
                }

                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    "INSERT INTO product_lots (product_id, lot_number, supplier_id, mfg_date, expiry_date, unit_cost, qc_status, notes)
                     VALUES (?, ?, ?, ?, ?, ?, 'PENDING', ?)"
                );
                $stmt->execute([$productId, $lotNumber, $supplierId ?: null, $mfgDate, $expiryDate, $unitCost, $notes !== '' ? $notes : null]);
                $lotId = (int) $pdo->lastInsertId();
                logAudit($pdo, 'INSERT', 'PRODUCT_LOT', (string) $lotId, ['lot_number' => $lotNumber, 'product_id' => $productId, 'qc_status' => 'PENDING']);
                $pdo->commit();
                $flashType = 'success';
                $flashText = 'Đã tạo lô hàng ' . $lotNumber . '. Lô đang chờ QA/QC và chưa thể nhập/xuất.';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashText = $e->getCode() === '23000'
                ? 'Mã SKU, Barcode hoặc Số lô đã tồn tại trong hệ thống.'
                : 'Lỗi cơ sở dữ liệu khi lưu thông tin.';
            $flashType = 'danger';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $flashText = $e->getMessage();
        }
    }

    setFlashMessage($flashType, $flashText);
    header('Location: ' . BASE_URL . '/pages/products/?tab=' . ($redirectTab === 'lots' ? 'lots' : 'products'));
    exit;
}

$flashMessage = consumeFlashMessage();
$search = trim((string) ($_GET['q'] ?? ''));
$categories = [];
$suppliers = [];
$products = [];
$lots = [];

if ($pdo !== null) {
    $categories = $pdo->query('SELECT id, name, type FROM categories ORDER BY name')->fetchAll();
    $suppliers = $pdo->query('SELECT id, code, name FROM suppliers ORDER BY name')->fetchAll();

    // Danh sách hàng hóa theo phạm vi kho.
    $pSql = '
    SELECT p.*,
           c.name AS category_name,
           COALESCE(SUM(i.quantity), 0) AS total_stock
    FROM products p
    INNER JOIN categories c ON c.id = p.category_id
';

    $pParams = [];

    if ($staffWarehouse !== null) {
        $pSql .= '
        INNER JOIN inventory i
            ON i.product_id = p.id
           AND i.warehouse_id = ?
    ';

        $pParams[] = $staffWarehouse;
    } else {
        $pSql .= '
        LEFT JOIN inventory i ON i.product_id = p.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
    ';
    }

    if ($search !== '') {
        $pSql .= '
        WHERE (
            p.sku LIKE ?
            OR p.barcode LIKE ?
            OR p.name LIKE ?
        )
    ';

        $like = '%' . $search . '%';

        $pParams[] = $like;
        $pParams[] = $like;
        $pParams[] = $like;
    }

    $pSql .= ' GROUP BY p.id ORDER BY p.type, p.sku';

    if (!$showStock) {

        $pSql = str_replace(
            [
                'COALESCE(SUM(i.quantity), 0) AS total_stock',
                'LEFT JOIN inventory i ON i.product_id = p.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))'
            ],
            [
                'NULL AS total_stock',
                ''
            ],
            $pSql
        );
    }

    $pStmt = $pdo->prepare($pSql);
    $pStmt->execute($pParams);
    $products = $pStmt->fetchAll();


    // Danh sách số lô theo phạm vi kho.
    $lSql = '
    SELECT l.*,
           p.sku,
           p.name AS product_name,
           p.unit,
           s.name AS supplier_name,
           COALESCE(SUM(i.quantity), 0) AS lot_stock
    FROM product_lots l
    INNER JOIN products p ON p.id = l.product_id
    LEFT JOIN suppliers s ON s.id = l.supplier_id
';

    $lParams = [];

    if ($staffWarehouse !== null) {
        $lSql .= '
        INNER JOIN inventory i
            ON i.lot_id = l.id
           AND i.warehouse_id = ?
    ';

        $lParams[] = $staffWarehouse;
    } else {
        $lSql .= '
        LEFT JOIN inventory i ON i.lot_id = l.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))
    ';
    }

    if ($search !== '') {
        $lSql .= '
        WHERE (
            l.lot_number LIKE ?
            OR p.sku LIKE ?
            OR p.name LIKE ?
        )
    ';

        $like = '%' . $search . '%';

        $lParams[] = $like;
        $lParams[] = $like;
        $lParams[] = $like;
    }

    $lSql .= ' GROUP BY l.id ORDER BY l.expiry_date ASC, l.id DESC';

    if (!$showStock) {

        $lSql = str_replace(
            [
                'COALESCE(SUM(i.quantity), 0) AS lot_stock',
                'LEFT JOIN inventory i ON i.lot_id = l.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> CHAR(68,69,70,69,67,84,73,86,69,95,82,69,84,85,82,78))'
            ],
            [
                'NULL AS lot_stock',
                ''
            ],
            $lSql
        );
    }

    $lStmt = $pdo->prepare($lSql);
    $lStmt->execute($lParams);
    $lots = $lStmt->fetchAll();
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-3 border">
        <div>
            <h4 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-barcode text-primary me-2"></i>Quản Lý Hàng Hóa &
                Số Lô (FR-03)</h4>
            <div class="text-muted small">Quản lý SKU, Barcode/QR, đơn vị tính, định mức Min/Max, đơn giá và thông tin
                Lô sản xuất / Hạn sử dụng (FEFO).</div>
        </div>
        <?php if ($canManage): ?>
            <div class="d-flex gap-2">
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#productModal"
                    onclick="openCreateProduct()">
                    <i class="fa-solid fa-plus me-1"></i> Thêm Hàng Hóa
                </button>
                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#lotModal">
                    <i class="fa-solid fa-tag me-1"></i> Tạo Số Lô Mới
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($flashMessage !== null): ?>
        <div class="alert alert-<?= wmsEsc($flashMessage['type']) ?> alert-dismissible fade show">
            <?= wmsEsc($flashMessage['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($hideStockForAudit): ?>
        <div class="alert alert-warning" role="alert">
            <i class="fa-solid fa-eye-slash me-2"></i>
            Bạn đang thực hiện kiểm kê mù nên số liệu tồn kho tạm thời được ẩn để đảm bảo tính khách quan.
        </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <ul class="nav nav-pills">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'products' ? 'active' : '' ?>"
                    href="?tab=products<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>">
                    Danh mục Hàng hóa (<?= count($products) ?>)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'lots' ? 'active' : '' ?>"
                    href="?tab=lots<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>">
                    Quản lý Số Lô &amp; HSD (<?= count($lots) ?>)
                </a>
            </li>
        </ul>
        <form method="get" class="d-flex gap-2">
            <input type="hidden" name="tab" value="<?= wmsEsc($tab) ?>">
            <input type="search" name="q" class="form-control form-control-sm" value="<?= wmsEsc($search) ?>"
                placeholder="Tìm SKU, Barcode, Số lô...">
            <button class="btn btn-sm btn-outline-secondary" type="submit">Tìm</button>
        </form>
    </div>

    <?php if ($tab === 'products'): ?>
        <div class="custom-table shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>SKU / Barcode</th>
                            <th>Tên hàng hóa</th>
                            <th>Phân loại</th>
                            <th>ĐVT</th>
                            <?php if ($showStock): ?>
<th class="text-center">
                                <?= $staffWarehouse !== null
                                    ? 'Tồn tại kho / Định mức'
                                    : 'Tồn tổng / Định mức' ?>
                            </th>
<?php endif; ?>
                            <th class="text-end">Giá vốn</th>
                            <th>Trạng thái</th>
                            <?php if ($canManage): ?>
                                <th class="text-end">Thao tác</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <strong class="text-dark"><?= wmsEsc($p['sku']) ?></strong>
                                    <div class="small text-muted"><code><?= wmsEsc($p['barcode']) ?></code></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= wmsEsc($p['name']) ?></div>
                                    <small class="text-muted"><?= wmsEsc($p['category_name']) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= $p['type'] === 'RAW_MATERIAL' ? 'bg-primary' : 'bg-success' ?>">
                                        <?= $p['type'] === 'RAW_MATERIAL' ? 'Nguyên liệu' : 'Thành phẩm' ?>
                                    </span>
                                </td>
                                <td><?= wmsEsc($p['unit']) ?></td>
                                <?php if ($showStock): ?>
                                <td class="text-center">
                                    <?php if ($hideStockForAudit): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Đang ẩn khi kiểm kê</span>
                                    <?php else: ?>
                                        <span
                                            class="fw-bold <?= (int) $p['total_stock'] < (int) $p['min_stock'] ? 'text-danger' : 'text-primary' ?>">
                                            <?= number_format((int) $p['total_stock'], 0, '.', '') ?>
                                        </span>
                                    <?php endif; ?>
                                    <div class="small text-muted">Min: <?= number_format((int) $p['min_stock'], 0, '.', '') ?> / Max:
                                        <?= number_format((int) $p['max_stock'], 0, '.', '') ?>
                                    </div>
                                </td>
<?php endif; ?>
                                <td class="text-end"><?= formatCurrency((float) $p['cost_price']) ?></td>
                                <td>
                                    <span
                                        class="badge <?= $p['status'] === 'ACTIVE' ? 'bg-success-subtle text-success' : 'bg-secondary' ?>">
                                        <?= $p['status'] === 'ACTIVE' ? 'Đang dùng' : 'Ngưng dùng' ?>
                                    </span>
                                </td>
                                <?php if ($canManage): ?>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-light border"
                                            onclick='openEditProduct(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'>
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($products === []): ?>
                            <tr>
                                <td colspan="<?= 6 + ($showStock ? 1 : 0) + ($canManage ? 1 : 0) ?>" class="text-center text-muted py-4">Không tìm thấy hàng hóa phù hợp.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="custom-table shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Số Lô (Lot)</th>
                            <th>Hàng hóa</th>
                            <th>Nhà cung cấp</th>
                            <th>NSX</th>
                            <th>Hạn sử dụng (FEFO)</th>
                            <th class="text-end">Đơn giá gốc</th>
                            <th>Trạng thái QC</th>
                            <?php if ($showStock): ?>
<th class="text-end">
                                <?= $staffWarehouse !== null
                                    ? 'Tồn tại kho'
                                    : 'Tồn hiện tại' ?>
                            </th>
<?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lots as $lot):
                            $daysLeft = (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($lot['expiry_date']))->format('%r%a');
                            ?>
                            <tr>
                                <td><code class="fw-bold"><?= wmsEsc($lot['lot_number']) ?></code></td>
                                <td>
                                    <div class="fw-semibold"><?= wmsEsc($lot['product_name']) ?></div>
                                    <small class="text-muted"><?= wmsEsc($lot['sku']) ?></small>
                                </td>
                                <td class="small"><?= wmsEsc($lot['supplier_name'] ?? 'Sản xuất nội bộ') ?></td>
                                <td class="small"><?= formatDate($lot['mfg_date']) ?></td>
                                <td>
                                    <strong
                                        class="<?= $daysLeft < 0 ? 'text-danger' : ($daysLeft <= 60 ? 'text-warning' : 'text-dark') ?>">
                                        <?= formatDate($lot['expiry_date']) ?>
                                    </strong>
                                    <div class="small text-muted">
                                        <?= $daysLeft < 0 ? 'Quá hạn ' . abs($daysLeft) . ' ngày' : 'Còn ' . $daysLeft . ' ngày' ?>
                                    </div>
                                </td>
                                <td class="text-end"><?= formatCurrency((float) $lot['unit_cost']) ?></td>
                                <td>
                                    <?php
                                    $qcBadge = $lot['qc_status'] === 'PASSED' ? 'bg-success' : ($lot['qc_status'] === 'REJECTED' ? 'bg-danger' : 'bg-warning text-dark');
                                    $qcText = $lot['qc_status'] === 'PASSED' ? 'Đạt QC' : ($lot['qc_status'] === 'REJECTED' ? 'Không đạt' : 'Chờ QC');
                                    ?>
                                    <span class="badge <?= $qcBadge ?>"><?= $qcText ?></span>
                                </td>
                                <?php if ($showStock): ?>
                                <td class="text-end fw-bold">
                                    <?php if ($hideStockForAudit): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Đang ẩn khi kiểm kê</span>
                                    <?php else: ?>
                                        <?= number_format((int) $lot['lot_stock'], 0, '.', '') ?>
                                        <?= wmsEsc($lot['unit']) ?>
                                    <?php endif; ?>
                                </td>
<?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($lots === []): ?>
                            <tr>
                                <td colspan="<?= $showStock ? 8 : 7 ?>" class="text-center text-muted py-4">Chưa có lô hàng nào.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($canManage): ?>
    <!-- Modal Hàng hóa -->
    <div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" id="pAction" value="create_product">
                    <input type="hidden" name="product_id" id="pId" value="">
                    <input type="hidden" name="redirect_tab" value="products">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="productModalTitle">Thêm Hàng Hóa Mới</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label small fw-bold">Mã SKU *</label><input type="text"
                                    name="sku" id="pSku" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Barcode / QR *</label><input
                                    type="text" name="barcode" id="pBarcode" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Đơn vị tính *</label><input
                                    type="text" name="unit" id="pUnit" class="form-control form-control-sm"
                                    placeholder="Kg, Cái, Thùng..." required></div>
                            <div class="col-md-8"><label class="form-label small fw-bold">Tên hàng hóa *</label><input
                                    type="text" name="name" id="pName" class="form-control form-control-sm" required></div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Loại *</label>
                                <select name="type" id="pType" class="form-select form-select-sm" required>
                                    <option value="RAW_MATERIAL">Nguyên vật liệu</option>
                                    <option value="FINISHED_GOODS">Thành phẩm</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Danh mục *</label>
                                <select name="category_id" id="pCategory" class="form-select form-select-sm" required>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>"><?= wmsEsc($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3"><label class="form-label small fw-bold">Tồn tối thiểu (Min)</label><input
                                    type="number" name="min_stock" id="pMin" class="form-control form-control-sm" value="50"
                                    min="0" required></div>
                            <div class="col-md-3"><label class="form-label small fw-bold">Tồn tối đa (Max)</label><input
                                    type="number" name="max_stock" id="pMax" class="form-control form-control-sm"
                                    value="5000" min="1" required></div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Giá vốn (₫)</label><input
                                    type="number" step="0.01" name="cost_price" id="pCost"
                                    class="form-control form-control-sm" value="0" min="0"></div>
                            <div class="col-md-4"><label class="form-label small fw-bold">Giá bán (₫)</label><input
                                    type="number" step="0.01" name="sale_price" id="pSale"
                                    class="form-control form-control-sm" value="0" min="0"></div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Trạng thái</label>
                                <select name="status" id="pStatus" class="form-select form-select-sm">
                                    <option value="ACTIVE">Đang sử dụng</option>
                                    <option value="DISCONTINUED">Ngưng sử dụng</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary btn-sm">Lưu hàng hóa</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Tạo Lô -->
    <div class="modal fade" id="lotModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="create_lot">
                    <input type="hidden" name="redirect_tab" value="lots">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Tạo Số Lô Mới</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold">Mặt hàng *</label>
                                <select name="product_id" class="form-select form-select-sm" required>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>"><?= wmsEsc($p['sku'] . ' - ' . $p['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Mã Số Lô *</label><input
                                    type="text" name="lot_number" class="form-control form-control-sm"
                                    placeholder="VD: LOT-2026-001" required></div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Nhà cung cấp</label>
                                <select name="supplier_id" class="form-select form-select-sm">
                                    <option value="">-- Sản xuất nội bộ --</option>
                                    <?php foreach ($suppliers as $s): ?>
                                        <option value="<?= (int) $s['id'] ?>"><?= wmsEsc($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Ngày sản xuất *</label><input
                                    type="date" name="mfg_date" class="form-control form-control-sm"
                                    value="<?= date('Y-m-d') ?>" required></div>
                            <div class="col-md-6"><label class="form-label small fw-bold">Hạn sử dụng *</label><input
                                    type="date" name="expiry_date" class="form-control form-control-sm"
                                    value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required></div>
                            <div class="col-12"><label class="form-label small fw-bold">Đơn giá nhập gốc (₫)</label><input
                                    type="number" step="0.01" name="unit_cost" class="form-control form-control-sm"
                                    value="0" min="0"></div>
                            <div class="col-12"><label class="form-label small fw-bold">Ghi chú</label><input type="text"
                                    name="notes" class="form-control form-control-sm"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary btn-sm">Lưu lô hàng</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openCreateProduct() {
            document.getElementById('productModalTitle').textContent = 'Thêm Hàng Hóa Mới';
            document.getElementById('pAction').value = 'create_product';
            document.getElementById('pId').value = '';
            document.getElementById('pSku').value = '';
            document.getElementById('pBarcode').value = '';
            document.getElementById('pName').value = '';
            document.getElementById('pUnit').value = '';
        }
        function openEditProduct(p) {
            document.getElementById('productModalTitle').textContent = 'Cập Nhật Hàng Hóa: ' + p.sku;
            document.getElementById('pAction').value = 'update_product';
            document.getElementById('pId').value = p.id;
            document.getElementById('pSku').value = p.sku;
            document.getElementById('pBarcode').value = p.barcode;
            document.getElementById('pName').value = p.name;
            document.getElementById('pCategory').value = p.category_id;
            document.getElementById('pUnit').value = p.unit;
            document.getElementById('pType').value = p.type;
            document.getElementById('pMin').value = p.min_stock;
            document.getElementById('pMax').value = p.max_stock;
            document.getElementById('pCost').value = p.cost_price;
            document.getElementById('pSale').value = p.sale_price;
            document.getElementById('pStatus').value = p.status;
            new bootstrap.Modal(document.getElementById('productModal')).show();
        }
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>