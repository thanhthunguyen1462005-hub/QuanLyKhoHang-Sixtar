<?php
$pageTitle = 'Báo cáo thành phẩm sản xuất';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('production_output');

$pdo = Database::getConnection();
$workshopId = (int) (currentUser()['workshop_id'] ?? 0);
$canReport = hasRole(ROLE_WORKSHOP) && $workshopId > 0;
$flash = null;
$flashType = null;

$isValidDate = static function (string $date): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();
    return $parsed !== false && $parsed->format('Y-m-d') === $date
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
        }
        if (!$canReport) {
            throw new DomainException('Chỉ tài khoản Xưởng sản xuất đã được chỉ định phân xưởng mới được báo cáo thành phẩm.');
        }
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        }

        $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        $lotNumber = trim(is_string($_POST['lot_number'] ?? null) ? $_POST['lot_number'] : '');
        $manufactured = is_string($_POST['mfg_date'] ?? null) ? $_POST['mfg_date'] : '';
        $expires = is_string($_POST['expiry_date'] ?? null) ? $_POST['expiry_date'] : '';
        $notes = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');
        if ($planId === false || $quantity === false || $lotNumber === '' || mb_strlen($lotNumber, 'UTF-8') > 100
            || !$isValidDate($manufactured) || !$isValidDate($expires) || $manufactured > date('Y-m-d')
            || $expires <= $manufactured || mb_strlen($notes, 'UTF-8') > 1000) {
            throw new DomainException('Thông tin lô thành phẩm không hợp lệ.');
        }

        $pdo->beginTransaction();
        $planQuery = $pdo->prepare(
            "SELECT id, plan_code, product_id, planned_quantity, completed_quantity, status, order_code, workshop_id
             FROM production_plans WHERE id = :id FOR UPDATE"
        );
        $planQuery->execute(['id' => $planId]);
        $plan = $planQuery->fetch();
        if ($plan === false || !in_array($plan['status'], ['PLANNED', 'IN_PROGRESS'], true)) {
            throw new DomainException('Kế hoạch không tồn tại hoặc không còn nhận báo cáo thành phẩm.');
        }

        if ((int) $plan['workshop_id'] !== $workshopId) {
            throw new DomainException('Kế hoạch không thuộc phân xưởng của bạn.');
        }

        $productQuery = $pdo->prepare(
            "SELECT id, sku, name, cost_price FROM products
             WHERE id = :id AND type = 'FINISHED_GOODS' AND status = 'ACTIVE'"
        );
        $productQuery->execute(['id' => $plan['product_id']]);
        $product = $productQuery->fetch();
        if ($product === false) {
            throw new DomainException('Kế hoạch không gắn với thành phẩm đang hoạt động.');
        }

        $materialRequestQuery = $pdo->prepare(
            "SELECT id FROM material_requests
             WHERE production_plan_id = :plan_id AND status = 'FULFILLED'
             LIMIT 1"
        );
        $materialRequestQuery->execute(['plan_id' => $planId]);
        if (!$materialRequestQuery->fetchColumn()) {
            throw new DomainException('Cần hoàn tất cấp phát nguyên liệu cho kế hoạch trước khi báo cáo thành phẩm.');
        }

        if ($plan['order_code'] !== null && $plan['order_code'] !== '') {
            $orderQuery = $pdo->prepare(
                "SELECT so.status, soi.product_id
                 FROM sales_orders so
                 JOIN sales_order_items soi ON soi.sales_order_id = so.id
                 WHERE so.order_code = :order_code AND soi.product_id = :product_id
                 FOR UPDATE"
            );
            $orderQuery->execute(['order_code' => $plan['order_code'], 'product_id' => $plan['product_id']]);
            $order = $orderQuery->fetch();
            if ($order === false || $order['status'] !== 'APPROVED') {
                throw new DomainException('SO liên kết không còn được duyệt hoặc không có thành phẩm này.');
            }
        }

        $openQuantityQuery = $pdo->prepare(
            "SELECT requested_quantity FROM finished_goods_inbound_requests
             WHERE production_plan_id = :plan_id
               AND status IN ('WAITING_QC', 'PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED')
             FOR UPDATE"
        );
        $openQuantityQuery->execute(['plan_id' => $planId]);
        $openQuantity = array_sum(array_map('floatval', $openQuantityQuery->fetchAll(PDO::FETCH_COLUMN)));
        $remainingQuantity = (float) $plan['planned_quantity'] - (float) $plan['completed_quantity'] - $openQuantity;
        if ($quantity > $remainingQuantity + 0.0005) {
            throw new DomainException(
                'Số lượng báo cáo vượt kế hoạch còn lại: ' . number_format(max(0, $remainingQuantity), 0, ',', '.') . '.'
            );
        }

        $duplicateLotQuery = $pdo->prepare(
            'SELECT id FROM product_lots WHERE product_id = :product_id AND lot_number = :lot_number FOR UPDATE'
        );
        $duplicateLotQuery->execute(['product_id' => $plan['product_id'], 'lot_number' => $lotNumber]);
        if ($duplicateLotQuery->fetchColumn()) {
            throw new DomainException('Mã lô đã tồn tại cho thành phẩm này.');
        }

        $pdo->prepare(
            "INSERT INTO product_lots
                (product_id, lot_number, mfg_date, expiry_date, unit_cost, qc_status, notes)
             VALUES (:product_id, :lot_number, :mfg_date, :expiry_date, :unit_cost, 'PENDING', :notes)"
        )->execute([
            'product_id' => $plan['product_id'],
            'lot_number' => $lotNumber,
            'mfg_date' => $manufactured,
            'expiry_date' => $expires,
            'unit_cost' => $product['cost_price'],
            'notes' => 'Thành phẩm theo kế hoạch ' . $plan['plan_code'],
        ]);
        $lotId = (int) $pdo->lastInsertId();

        $requestCode = generateDocCode('YCN-TP');
        $pdo->prepare(
            "INSERT INTO finished_goods_inbound_requests
                (request_code, production_plan_id, product_id, lot_id, requested_quantity, status, created_by, notes)
             VALUES (:request_code, :plan_id, :product_id, :lot_id, :quantity, 'WAITING_QC', :created_by, :notes)"
        )->execute([
            'request_code' => $requestCode,
            'plan_id' => $planId,
            'product_id' => $plan['product_id'],
            'lot_id' => $lotId,
            'quantity' => $quantity,
            'created_by' => (int) currentUser()['id'],
            'notes' => $notes !== '' ? $notes : null,
        ]);

        $pdo->prepare(
            "INSERT INTO qc_requests
                (request_code, request_type, reference_code, lot_id, expected_quantity, status, requested_by)
             VALUES (:request_code, 'PRODUCTION_OUTPUT', :reference_code, :lot_id, :quantity, 'PENDING', :requested_by)"
        )->execute([
            'request_code' => generateDocCode('YCK-QC-TP'),
            'reference_code' => $requestCode,
            'lot_id' => $lotId,
            'quantity' => $quantity,
            'requested_by' => (int) currentUser()['id'],
        ]);

        logStatusHistory($pdo, 'FINISHED_GOODS_INBOUND', $requestCode, null, 'WAITING_QC', 'Xưởng');
        logAudit($pdo, 'CREATE', 'FINISHED_GOODS_INBOUND', (string) $lotId, [
            'request_code' => $requestCode,
            'plan_code' => $plan['plan_code'],
            'lot_number' => $lotNumber,
            'quantity' => $quantity,
        ]);
        $pdo->commit();
        setFlashMessage('success', 'Đã ghi nhận lô ' . $lotNumber . ' và gửi QA/QC theo yêu cầu ' . $requestCode . '.');
        header('Location: ' . BASE_URL . '/pages/production_output/');
        exit;
    } catch (DomainException $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $flashType = 'warning';
        $flash = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[PRODUCTION_OUTPUT_CREATE] ' . $e->getMessage());
        $flashType = 'danger';
        $flash = 'Không thể ghi nhận thành phẩm do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }
}

$plans = [];
$requests = [];
$pageError = null;
try {
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
    }
    $plansQuery = $pdo->prepare(
        "SELECT pp.id, pp.plan_code, pp.order_code, pp.product_id, p.sku, p.name AS product_name, p.unit,
                pp.planned_quantity, pp.completed_quantity,
                COALESCE(open_requests.quantity, 0) AS open_quantity,
                CASE WHEN EXISTS (
                    SELECT 1 FROM material_requests mr
                    WHERE mr.production_plan_id = pp.id AND mr.status = 'FULFILLED'
                ) THEN 1 ELSE 0 END AS materials_issued
         FROM production_plans pp
         JOIN products p ON p.id = pp.product_id
         LEFT JOIN (
             SELECT production_plan_id, SUM(requested_quantity) AS quantity
             FROM finished_goods_inbound_requests
             WHERE status IN ('WAITING_QC', 'PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED')
             GROUP BY production_plan_id
         ) open_requests ON open_requests.production_plan_id = pp.id
         WHERE pp.workshop_id = :workshop_id
           AND pp.status IN ('PLANNED', 'IN_PROGRESS')
           AND pp.planned_quantity - pp.completed_quantity - COALESCE(open_requests.quantity, 0) > 0
         ORDER BY pp.id DESC"
    );
    $plansQuery->execute(['workshop_id' => $workshopId]);
    $plans = $plansQuery->fetchAll();
    $requestsQuery = $pdo->prepare(
        "SELECT r.request_code, r.status, r.requested_quantity, r.created_at,
                pp.plan_code, pp.order_code, p.sku, p.name AS product_name, l.lot_number,
                q.qc_code
         FROM finished_goods_inbound_requests r
         JOIN production_plans pp ON pp.id = r.production_plan_id
         JOIN products p ON p.id = r.product_id
         JOIN product_lots l ON l.id = r.lot_id
         LEFT JOIN qc_inspections q ON q.id = r.qc_inspection_id
         WHERE pp.workshop_id = :workshop_id
         ORDER BY r.id DESC LIMIT 50"
    );
    $requestsQuery->execute(['workshop_id' => $workshopId]);
    $requests = $requestsQuery->fetchAll();
} catch (Throwable $e) {
    error_log('[PRODUCTION_OUTPUT_LIST] ' . $e->getMessage());
    $pageError = 'Không tải được dữ liệu kế hoạch hoặc yêu cầu nhập thành phẩm. Hãy kiểm tra migration WMS.';
}

$flashMessage = consumeFlashMessage();
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-industry text-primary me-2"></i>Báo cáo thành phẩm sản xuất</h4>
            <p class="text-muted mb-0">Ghi nhận lô thực tế theo kế hoạch, sau đó gửi QA/QC trước khi nhập kho.</p>
        </div>
    </div>
    <?php if ($flashMessage): ?><div class="alert alert-<?= wmsEsc($flashMessage['type']) ?>"><?= wmsEsc($flashMessage['message']) ?></div><?php endif; ?>
    <?php if ($flash !== null): ?><div class="alert alert-<?= wmsEsc($flashType) ?>"><?= wmsEsc($flash) ?></div><?php endif; ?>
    <?php if ($pageError): ?><div class="alert alert-danger"><?= wmsEsc($pageError) ?></div><?php endif; ?>
    <div class="alert alert-info">Chỉ báo cáo sau khi yêu cầu nguyên liệu của kế hoạch đã được cấp phát đầy đủ. Lượng thành phẩm được giới hạn theo sản lượng kế hoạch còn lại.</div>

    <?php if (!$canReport): ?>
        <div class="alert alert-warning">Tài khoản chưa được chỉ định phân xưởng. Vui lòng liên hệ quản trị viên.</div>
    <?php endif; ?>

    <?php if ($canReport): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Ghi nhận lô thành phẩm</div>
        <div class="card-body">
            <form method="post">
                <?= csrfField() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="planId">Kế hoạch sản xuất</label>
                        <select class="form-select" id="planId" name="plan_id" required>
                            <option value="">-- Chọn kế hoạch --</option>
                            <?php foreach ($plans as $plan): ?>
                                <?php $remaining = (float) $plan['planned_quantity'] - (float) $plan['completed_quantity'] - (float) $plan['open_quantity']; ?>
                                <option value="<?= (int) $plan['id'] ?>" data-remaining="<?= wmsEsc($remaining) ?>">
                                    <?= wmsEsc($plan['plan_code'] . ' · ' . $plan['sku'] . ' · ' . $plan['product_name'] . ' · còn ' . number_format($remaining, 0, ',', '.') . ' ' . $plan['unit'] . ($plan['order_code'] ? ' · ' . $plan['order_code'] : '')) ?>
                                    <?= (int) $plan['materials_issued'] === 1 ? '' : ' · CHƯA CẤP ĐỦ NVL' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="quantity">Sản lượng lô</label>
                        <input class="form-control" id="quantity" name="quantity" type="number" min="1" step="1" required>
                        <div class="form-text" id="remainingHint">Số lượng không vượt quá phần còn lại của kế hoạch.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="lotNumber">Mã lô thành phẩm</label>
                        <input class="form-control" id="lotNumber" name="lot_number" maxlength="100" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="mfgDate">Ngày sản xuất</label>
                        <input class="form-control" id="mfgDate" name="mfg_date" type="date" value="<?= wmsEsc(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="expiryDate">Hạn sử dụng</label>
                        <input class="form-control" id="expiryDate" name="expiry_date" type="date" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="notes">Ghi chú</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="1000"></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" <?= $plans === [] ? 'disabled' : '' ?>>Ghi nhận và gửi QA/QC</button></div>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Lịch sử yêu cầu nhập thành phẩm</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Yêu cầu</th><th>Kế hoạch / SO</th><th>Thành phẩm / lô</th><th>Số lượng</th><th>QC</th><th>Trạng thái</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><?= wmsEsc($request['request_code']) ?></td>
                        <td><?= wmsEsc($request['plan_code']) ?><div class="small text-muted"><?= wmsEsc($request['order_code'] ?? 'Kế hoạch thường') ?></div></td>
                        <td><?= wmsEsc($request['sku'] . ' · ' . $request['product_name']) ?><div class="small text-muted"><?= wmsEsc($request['lot_number']) ?></div></td>
                        <td><?= number_format((float) $request['requested_quantity'], 0, ',', '.') ?></td>
                        <td><?= wmsEsc($request['qc_code'] ?? 'Chờ kiểm định') ?></td>
                        <td><?= wmsEsc($request['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($requests === []): ?><tr><td colspan="6" class="text-center text-muted py-4">Chưa có yêu cầu nhập thành phẩm.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
