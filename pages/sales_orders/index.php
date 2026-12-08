<?php
$pageTitle = 'Đơn hàng bán (SO)';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('sales_orders');

$pdo = Database::getConnection();
$canManage = hasRole(ROLE_MANAGER);
$canCreate = hasRole(ROLE_SALES);
$isValidDate = static function (string $date): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();
    return $parsed !== false && $parsed->format('Y-m-d') === $date
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
};
$flashType = null;
$flashText = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
        }
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $userId = (int) currentUser()['id'];
        $pdo->beginTransaction();

        if ($action === 'create') {
            if (!$canCreate) {
                throw new DomainException('Bạn không có quyền lập đơn hàng bán.');
            }
            $customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $orderDate = is_string($_POST['order_date'] ?? null) ? $_POST['order_date'] : '';
            $deliveryDate = is_string($_POST['delivery_date'] ?? null) ? $_POST['delivery_date'] : '';
            $notes = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');
            $productIds = is_array($_POST['product_id'] ?? null) ? $_POST['product_id'] : [];
            $quantities = is_array($_POST['quantity'] ?? null) ? $_POST['quantity'] : [];
            if ($customerId === false || !$isValidDate($orderDate)
                || (!$isValidDate($deliveryDate) || $deliveryDate < $orderDate)
                || mb_strlen($notes, 'UTF-8') > 2000) {
                throw new DomainException('Thông tin chung của SO không hợp lệ.');
            }
            $customerQuery = $pdo->prepare('SELECT id FROM customers WHERE id = :id');
            $customerQuery->execute(['id' => $customerId]);
            if (!$customerQuery->fetchColumn()) {
                throw new DomainException('Khách hàng không tồn tại.');
            }

            $lines = [];
            foreach ($productIds as $index => $productValue) {
                if (!is_string($productValue) && !is_int($productValue)) {
                    throw new DomainException('Dữ liệu dòng SO không hợp lệ.');
                }
                if (!is_scalar($quantities[$index] ?? null)) {
                    throw new DomainException('Dữ liệu dòng SO không hợp lệ.');
                }
                $productValue = trim((string) $productValue);
                $quantityValue = trim((string) ($quantities[$index] ?? ''));
                if ($productValue === '' && $quantityValue === '') {
                    continue;
                }
                $productId = filter_var($productValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000000]]);
                if ($productId === false || $quantity === false) {
                    throw new DomainException('Mỗi dòng SO phải có thành phẩm và số lượng nguyên dương hợp lệ.');
                }
                $lines[$productId] = ($lines[$productId] ?? 0) + $quantity;
                if ($lines[$productId] > 1000000000) {
                    throw new DomainException('Tổng số lượng một mã hàng vượt giới hạn.');
                }
            }
            if ($lines === [] || count($lines) > 10) {
                throw new DomainException('SO cần từ 1 đến 10 mã thành phẩm khác nhau.');
            }
            $productQuery = $pdo->prepare(
                "SELECT id, sale_price FROM products
                 WHERE id = :id AND type = 'FINISHED_GOODS' AND status = 'ACTIVE'"
            );
            $itemRows = [];
            $total = 0.0;
            foreach ($lines as $productId => $quantity) {
                $productQuery->execute(['id' => $productId]);
                $product = $productQuery->fetch();
                if ($product === false) {
                    throw new DomainException('SO chỉ được lập cho thành phẩm đang hoạt động.');
                }
                $price = (float) $product['sale_price'];
                $total += $price * $quantity;
                $itemRows[] = ['product_id' => $productId, 'quantity' => $quantity, 'unit_price' => $price];
            }
            if ($total > 9999999999999.99) {
                throw new DomainException('Tổng giá trị SO vượt giới hạn lưu trữ.');
            }

            $code = generateDocCode('SO');
            $pdo->prepare(
                "INSERT INTO sales_orders
                    (order_code, customer_id, created_by, order_date, delivery_date, status, total_amount, notes)
                 VALUES (:code, :customer_id, :created_by, :order_date, :delivery_date, 'PENDING', :total, :notes)"
            )->execute([
                'code' => $code,
                'customer_id' => $customerId,
                'created_by' => $userId,
                'order_date' => $orderDate,
                'delivery_date' => $deliveryDate,
                'total' => round($total, 2),
                'notes' => $notes !== '' ? $notes : null,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            $itemInsert = $pdo->prepare(
                'INSERT INTO sales_order_items (sales_order_id, product_id, ordered_qty, shipped_qty, unit_price)
                 VALUES (:order_id, :product_id, :quantity, 0, :unit_price)'
            );
            foreach ($itemRows as $line) {
                $itemInsert->execute([
                    'order_id' => $orderId,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                ]);
            }
            logStatusHistory($pdo, 'SALES_ORDER', $code, null, 'PENDING', 'Bán hàng');
            logAudit($pdo, 'CREATE', 'SALES_ORDER', (string) $orderId, ['code' => $code, 'lines' => count($itemRows)]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã tạo SO ' . $code . '. Tồn kho chưa thay đổi.';
        } elseif ($action === 'set_delivery_date') {

            if (!$canManage) {
                throw new DomainException('Bạn không có quyền bổ sung ngày giao.');
            }

            $orderId = filter_var(
                $_POST['order_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $deliveryDate = is_string($_POST['delivery_date'] ?? null)
                ? $_POST['delivery_date']
                : '';

            if ($orderId === false || !$isValidDate($deliveryDate)) {
                throw new DomainException('Ngày giao không hợp lệ.');
            }

            $query = $pdo->prepare("
                SELECT id, order_date, delivery_date, status
                FROM sales_orders
                WHERE id = ?
                FOR UPDATE
            ");

            $query->execute([$orderId]);
            $order = $query->fetch(PDO::FETCH_ASSOC);

            if (
                !$order
                || !in_array($order['status'], ['PENDING', 'APPROVED'], true)
                || !empty($order['delivery_date'])
                || $deliveryDate < $order['order_date']
            ) {
                throw new DomainException('Không thể bổ sung ngày giao cho đơn này.');
            }

            $query = $pdo->prepare("
                UPDATE sales_orders
                SET delivery_date = ?
                WHERE id = ?
                  AND delivery_date IS NULL
            ");

            $query->execute([$deliveryDate, $orderId]);

            logAudit(
                $pdo,
                'UPDATE',
                'SALES_ORDER',
                (string)$orderId,
                ['delivery_date' => $deliveryDate]
            );

            $pdo->commit();

            $flashType = 'success';
            $flashText = 'Đã bổ sung ngày giao hàng.';

        } elseif (in_array($action, ['approve', 'reject'], true)) {
            if (!$canManage) {
                throw new DomainException('Chỉ Quản lý kho hoặc Ban Giám đốc được duyệt/từ chối SO.');
            }
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($orderId === false) {
                throw new DomainException('Mã SO không hợp lệ.');
            }
            $orderQuery = $pdo->prepare('SELECT * FROM sales_orders WHERE id = :id FOR UPDATE');
            $orderQuery->execute(['id' => $orderId]);
            $order = $orderQuery->fetch();
            if ($order === false || $order['status'] !== 'PENDING') {
                throw new DomainException('Chỉ SO đang chờ duyệt mới có thể được xử lý.');
            }
            if ($action === 'reject') {
                $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
                if ($reason === '' || mb_strlen($reason, 'UTF-8') > 500) {
                    throw new DomainException('Vui lòng nhập lý do từ chối (tối đa 500 ký tự).');
                }
                $pdo->prepare("UPDATE sales_orders SET status = 'CANCELLED', notes = CONCAT(COALESCE(notes, ''), '\nTừ chối: ', :reason) WHERE id = :id")
                    ->execute(['reason' => $reason, 'id' => $orderId]);
                logStatusHistory($pdo, 'SALES_ORDER', $order['order_code'], 'PENDING', 'CANCELLED', 'Kho', $reason);
                logAudit($pdo, 'REJECT', 'SALES_ORDER', (string) $orderId, ['reason' => $reason]);
                $flashText = 'Đã hủy SO; không có tồn kho nào thay đổi.';
            } else {
                $warehouseId = filter_var($_POST['warehouse_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($warehouseId === false) {
                    throw new DomainException('Vui lòng chọn kho thành phẩm.');
                }
                $warehouseQuery = $pdo->prepare(
                    "SELECT id, code FROM warehouses
                     WHERE id = :id AND type = 'FINISHED_GOODS' AND status = 'ACTIVE' AND is_audit_locked = 0
                     FOR UPDATE"
                );
                $warehouseQuery->execute(['id' => $warehouseId]);
                $warehouse = $warehouseQuery->fetch();
                if ($warehouse === false) {
                    throw new DomainException('Kho thành phẩm không hoạt động hoặc đang khóa kiểm kê.');
                }
                $itemsQuery = $pdo->prepare(
                    'SELECT soi.id, soi.product_id, soi.ordered_qty, soi.shipped_qty, p.sku
                     FROM sales_order_items soi JOIN products p ON p.id = soi.product_id
                     WHERE soi.sales_order_id = :id ORDER BY soi.product_id FOR UPDATE'
                );
                $itemsQuery->execute(['id' => $orderId]);
                $items = $itemsQuery->fetchAll();
                if ($items === []) {
                    throw new DomainException('SO không có dòng hàng.');
                }
                $reservedTotal = 0.0;
                $shortages = [];

                foreach ($items as $item) {

                    $available = wmsCustomerStockAvailable(
                        $pdo,
                        (int)$item['id'],
                        $warehouseId,
                        (int)$item['product_id']
                    );

                    $shortage = max(
                        0,
                        (float)$item['ordered_qty']
                        - (float)$item['shipped_qty']
                        - $available
                    );

                    if ($shortage > 0.0005) {
                        $shortages[] = $item['sku'] . ': '
                            . number_format($shortage, 0, '.', '');
                    }
                }

                $pdo->prepare(
                    "UPDATE sales_orders
                     SET status = 'APPROVED', approved_warehouse_id = :warehouse_id,
                         approved_by = :approved_by, approved_at = NOW()
                     WHERE id = :id AND status = 'PENDING'"
                )->execute(['warehouse_id' => $warehouseId, 'approved_by' => $userId, 'id' => $orderId]);
                logStatusHistory($pdo, 'SALES_ORDER', $order['order_code'], 'PENDING', 'APPROVED', 'Kho');
                logAudit($pdo, 'APPROVE', 'SALES_ORDER', (string) $orderId, [
                    'warehouse' => $warehouse['code'],
                    'reserved_quantity' => round($reservedTotal, 3),
                    'production_shortages' => $shortages,
                ]);
                $flashText = 'Đã duyệt SO và chỉ định kho '
                    . $warehouse['code'] . '.';
                if ($shortages !== []) {
                    $flashText .= ' Số lượng cần sản xuất: ' . implode('; ', $shortages)
                        . '. Hãy tạo kế hoạch sản xuất liên kết với SO này.';
                }
            }
            $pdo->commit();
            $flashType = 'success';
        } else {
            throw new DomainException('Thao tác không được hỗ trợ.');
        }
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
        error_log('Sales order workflow failed: ' . $e->getMessage());
        $flashType = 'danger';
        $flashText = 'Không thể cập nhật SO do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {
        setFlashMessage($flashType, $flashText);
        header('Location: ' . BASE_URL . '/pages/sales_orders/');
        exit;
    }
}

$orders = [];
$customers = [];
$products = [];
$warehouses = [];
$loadError = null;
if ($pdo instanceof PDO) {
    try {
        $orders = $pdo->query(
            'SELECT so.id, so.order_code, so.order_date, so.delivery_date, so.status, so.total_amount,
                    so.notes, c.name AS customer_name, w.code AS warehouse_code, u.fullname AS creator,
                    COUNT(DISTINCT soi.id) AS line_count, COALESCE(SUM(soi.ordered_qty), 0) AS ordered_qty,
                    (SELECT COALESCE(SUM(r.reserved_quantity - r.issued_quantity), 0)
                     FROM sales_order_items ri
                     JOIN sales_order_inventory_reservations r ON r.sales_order_item_id = ri.id
                     WHERE ri.sales_order_id = so.id) AS reserved_qty,
                    (SELECT COALESCE(SUM(GREATEST(pp.planned_quantity - pp.completed_quantity, 0)), 0)
                     FROM production_plans pp
                     WHERE pp.order_code = so.order_code AND pp.status <> \'CANCELLED\') AS planned_production_qty,
                    (SELECT COALESCE(SUM(sii.actual_quantity), 0)
                     FROM stock_issues si JOIN stock_issue_items sii ON sii.stock_issue_id = si.id
                     WHERE si.reference_doc = so.order_code AND si.issue_type = \'TO_CUSTOMER\' AND si.status = \'ISSUED\') AS shipped_qty
             FROM sales_orders so
             JOIN customers c ON c.id = so.customer_id
             JOIN users u ON u.id = so.created_by
             LEFT JOIN warehouses w ON w.id = so.approved_warehouse_id
             LEFT JOIN sales_order_items soi ON soi.sales_order_id = so.id
             GROUP BY so.id ORDER BY so.id DESC LIMIT 100'
        )->fetchAll();
        $customers = $pdo->query('SELECT id, code, name FROM customers ORDER BY name')->fetchAll();
        $products = $pdo->query("SELECT id, sku, name, unit, sale_price FROM products WHERE type = 'FINISHED_GOODS' AND status = 'ACTIVE' ORDER BY sku")->fetchAll();
        $warehouses = $pdo->query("SELECT id, code, name FROM warehouses WHERE type = 'FINISHED_GOODS' AND status = 'ACTIVE' AND is_audit_locked = 0 ORDER BY code")->fetchAll();
    } catch (Throwable $e) {
        error_log('Sales order list failed: ' . $e->getMessage());
        $loadError = 'Không tải được dữ liệu SO. Hãy kiểm tra schema.sql và migration WMS đã được áp dụng.';
    }
}
$flash = consumeFlashMessage();
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div><h4 class="fw-bold mb-1"><i class="fa-solid fa-cart-shopping text-primary me-2"></i>Đơn hàng bán (SO)</h4>
            <p class="text-muted mb-0">Đơn hàng hoàn tất khi phiếu xuất thành phẩm được duyệt; phê duyệt SO không trừ tồn.</p></div>
        <?php if ($canCreate): ?><a href="#create-so" class="btn btn-primary"><i class="fa-solid fa-plus me-1"></i>Tạo SO</a><?php endif; ?>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= wmsEsc($flash['type']) ?>"><?= wmsEsc($flash['message']) ?></div><?php endif; ?>
    <?php if ($loadError): ?><div class="alert alert-danger"><?= wmsEsc($loadError) ?></div><?php endif; ?>
    <div class="alert alert-info">Khi duyệt SO, hệ thống kiểm tra tồn đạt QC tại kho thành phẩm được chọn và hỗ trợ tạo kế hoạch sản xuất cho phần thiếu. Tồn kho được giữ chỗ khi Nhân viên kho lập phiếu xuất<?php if (canAccessPage('issues_finished')): ?> tại <a href="<?= BASE_URL ?>/pages/issues/?type=finished">Xuất thành phẩm</a><?php else: ?> tại phân hệ Xuất thành phẩm<?php endif; ?> và chỉ trừ tồn khi Quản lý kho duyệt xuất.</div>
    <div class="table-responsive bg-white border rounded shadow-sm mb-4">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Mã SO</th><th>Khách hàng</th><th>Ngày đặt / giao</th><th>Hàng đã xuất / đặt</th><th>Tổng tiền</th><th>Kho</th><th>Người lập</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="fw-semibold"><?= wmsEsc($order['order_code']) ?><div class="small text-muted"><?= (int) $order['line_count'] ?> dòng</div></td>
                    <td><?= wmsEsc($order['customer_name']) ?></td>
                    <td><?= wmsEsc(formatDate($order['order_date'])) ?><div class="small text-muted"><?= wmsEsc(formatDate($order['delivery_date'])) ?></div></td>
                    <td><?= wmsEsc(number_format((float) $order['shipped_qty'], 0, '.', '')) ?> / <?= wmsEsc(number_format((float) $order['ordered_qty'], 0, '.', '')) ?>
                        <?php if ($order['status'] === 'APPROVED' && (float) $order['reserved_qty'] > 0): ?><div class="small text-muted">Đã giữ: <?= wmsEsc(number_format((float) $order['reserved_qty'], 0, '.', '')) ?></div><?php endif; ?>
                        <?php if ($order['status'] === 'APPROVED' && (float) $order['planned_production_qty'] > 0): ?><div class="small text-primary">Đang sản xuất: <?= wmsEsc(number_format((float) $order['planned_production_qty'], 0, '.', '')) ?></div><?php endif; ?>
                    </td>
                    <td><?= wmsEsc(formatCurrency($order['total_amount'])) ?></td><td><?= wmsEsc($order['warehouse_code'] ?? '—') ?></td>
                    <td><?= wmsEsc($order['creator']) ?></td>
                    <td><span class="badge text-bg-<?= $order['status'] === 'SHIPPED' ? 'success' : ($order['status'] === 'PENDING' ? 'warning' : 'secondary') ?>"><?= wmsEsc($order['status']) ?></span></td>
                    <td class="text-nowrap">

                        <?php if (
                            $canManage
                            && empty($order['delivery_date'])
                            && in_array($order['status'], ['PENDING', 'APPROVED'], true)
                        ): ?>

                            <form method="post" class="mb-2">

                                <?= csrfField() ?>

                                <input type="hidden"
                                    name="action"
                                    value="set_delivery_date">

                                <input type="hidden"
                                    name="order_id"
                                    value="<?= (int)$order['id'] ?>">

                                <label class="small text-danger">
                                    Bổ sung ngày giao
                                </label>

                                <div class="input-group input-group-sm">

                                    <input type="date"
                                        class="form-control"
                                        name="delivery_date"
                                        min="<?= wmsEsc($order['order_date']) ?>"
                                        required>

                                    <button class="btn btn-outline-primary">
                                        Lưu
                                    </button>

                                </div>

                            </form>

                        <?php endif; ?>

                        <?php if ($canManage && $order['status'] === 'PENDING'): ?>
                            <form method="post" class="d-flex gap-1 align-items-center mb-1">
                                <?= csrfField() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <select class="form-select form-select-sm" name="warehouse_id" required><option value="">Kho thành phẩm</option><?php foreach ($warehouses as $warehouse): ?><option value="<?= (int) $warehouse['id'] ?>"><?= wmsEsc($warehouse['code'] . ' · ' . $warehouse['name']) ?></option><?php endforeach; ?></select>
                                <button class="btn btn-sm btn-success" name="action" value="approve">Duyệt</button>
                            </form>
                            <form method="post" class="d-inline" onsubmit="const r=prompt('Lý do từ chối:'); if(!r)return false; this.reason.value=r; return true;">
                                <?= csrfField() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><input type="hidden" name="reason">
                                <button class="btn btn-sm btn-outline-danger" name="action" value="reject">Từ chối</button>
                            </form>
                        <?php elseif ($order['status'] === 'APPROVED'): ?>
                            <?php if (canAccessPage('issues_finished')): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/pages/issues/?type=finished"><?= hasRole(ROLE_STAFF) ? 'Tạo phiếu xuất' : 'Xem phiếu xuất' ?></a>
                            <?php else: ?>
                                <span class="small text-muted">Chờ kho xuất hàng</span>
                            <?php endif; ?>
                        <?php elseif ($order['status'] === 'SHIPPED'): ?><span class="small text-success">Đã xuất kho</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($orders === []): ?><tr><td colspan="9" class="text-center text-muted py-4">Chưa có đơn hàng bán.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($canCreate): ?>
        <div class="card border-0 shadow-sm mb-4" id="create-so"><div class="card-header bg-white fw-bold">Tạo đơn hàng bán</div><div class="card-body">
            <form method="post">
                <?= csrfField() ?><input type="hidden" name="action" value="create">
                <div class="row g-3 mb-3">
                    <div class="col-md-4"><label class="form-label">Khách hàng</label><select class="form-select" name="customer_id" required><option value="">Chọn khách hàng</option><?php foreach ($customers as $customer): ?><option value="<?= (int) $customer['id'] ?>"><?= wmsEsc($customer['code'] . ' · ' . $customer['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Ngày đặt</label><input class="form-control" type="date" name="order_date" value="<?= wmsEsc(date('Y-m-d')) ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Ngày giao</label><input class="form-control" type="date" name="delivery_date" required></div>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <div class="col-lg-8"><label class="form-label">Thành phẩm <?= $i + 1 ?><?= $i === 0 ? ' *' : '' ?></label><select class="form-select" name="product_id[]" <?= $i === 0 ? 'required' : '' ?>><option value="">—</option><?php foreach ($products as $product): ?><option value="<?= (int) $product['id'] ?>"><?= wmsEsc($product['sku'] . ' · ' . $product['name'] . ' · ' . formatCurrency($product['sale_price'])) ?></option><?php endforeach; ?></select></div>
                        <div class="col-lg-4"><label class="form-label">Số lượng (đơn vị <?= $i + 1 ?>)</label><input class="form-control" type="number" min="1" step="1" name="quantity[]"></div>
                    <?php endfor; ?>
                    <div class="col-12"><label class="form-label">Ghi chú</label><textarea class="form-control" name="notes" rows="2" maxlength="2000"></textarea></div>
                </div>
                <button class="btn btn-primary">Lưu SO</button>
            </form>
        </div></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
