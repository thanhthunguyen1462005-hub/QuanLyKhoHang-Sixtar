<?php
$pageTitle = 'Lập phiếu nhập thành phẩm';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('receipts_finished');

if (!hasRole(ROLE_STAFF)) {
    setFlashMessage('warning', 'Chỉ Nhân viên kho/Thủ kho được lập phiếu nhập thành phẩm.');
    header('Location: ' . BASE_URL . '/pages/receipts/?type=finished');
    exit;
}

$pdo = Database::getConnection();
if (!$pdo instanceof PDO) {
    http_response_code(503);
    exit('Không kết nối được cơ sở dữ liệu.');
}
$requestId = filter_var($_GET['request_id'] ?? $_POST['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($requestId === false) {
    header('Location: ' . BASE_URL . '/pages/receipts/?type=finished');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException('Phiên bảo mật không hợp lệ. Hãy tải lại trang.');
        }
        $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $notes = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');
        if ($locationId === false || mb_strlen($notes, 'UTF-8') > 1000) {
            throw new DomainException('Vui lòng chọn vị trí nhập và kiểm tra ghi chú.');
        }

        $pdo->beginTransaction();
        $requestQuery = $pdo->prepare(
            "SELECT r.id, r.request_code, r.production_plan_id, r.product_id, r.lot_id,
                    r.requested_quantity, r.qc_inspection_id, r.warehouse_id, r.status,
                    q.result, q.approval_status, q.passed_quantity,
                    pp.order_code, p.type AS product_type, p.cost_price,
                    l.qc_status
             FROM finished_goods_inbound_requests r
             JOIN production_plans pp ON pp.id = r.production_plan_id
             JOIN products p ON p.id = r.product_id
             JOIN product_lots l ON l.id = r.lot_id
             LEFT JOIN qc_inspections q ON q.id = r.qc_inspection_id
                         WHERE r.id = :id
               AND r.warehouse_id = :staff_warehouse_id
             FOR UPDATE"
        );

        $requestQuery->execute([
            'id' => $requestId,
            'staff_warehouse_id' => staffWarehouseId(),
        ]);
        $request = $requestQuery->fetch();
        if (
            $request === false || $request['status'] !== 'WAITING_RECEIPT'
            || $request['warehouse_id'] === null || $request['product_type'] !== 'FINISHED_GOODS'
            || $request['qc_status'] !== 'PASSED'
            || !in_array($request['result'], ['PASSED', 'PARTIAL'], true)
            || $request['approval_status'] !== 'APPROVED'
            || (float) $request['passed_quantity'] <= 0
        ) {
            throw new DomainException('Yêu cầu không còn chờ nhập hoặc lô chưa đủ điều kiện QC.');
        }

        $warehouseQuery = $pdo->prepare(
            "SELECT id, code FROM warehouses
             WHERE id = :id AND type = 'FINISHED_GOODS' AND status = 'ACTIVE'
               AND is_audit_locked = 0 FOR UPDATE"
        );
        $warehouseQuery->execute(['id' => $request['warehouse_id']]);
        $warehouse = $warehouseQuery->fetch();
        if ($warehouse === false) {
            throw new DomainException('Kho thành phẩm không hoạt động hoặc đang khóa kiểm kê.');
        }

        $locationQuery = $pdo->prepare(
            'SELECT id, location_code FROM warehouse_locations
             WHERE id = :id AND warehouse_id = :warehouse_id AND status = 1 FOR UPDATE'
        );
        $locationQuery->execute(['id' => $locationId, 'warehouse_id' => $request['warehouse_id']]);
        $location = $locationQuery->fetch();
        if ($location === false) {
            throw new DomainException('Vị trí không thuộc kho thành phẩm đã được chỉ định.');
        }

        $existingReceipt = $pdo->prepare(
            "SELECT id FROM stock_receipts
             WHERE qc_inspection_id = :qc_id AND status <> 'REJECTED'
             LIMIT 1"
        );
        $existingReceipt->execute(['qc_id' => $request['qc_inspection_id']]);
        if ($existingReceipt->fetchColumn()) {
            throw new DomainException('Lô thành phẩm này đã có phiếu nhập kho.');
        }

        $passedQuantity = min(
            (float) $request['passed_quantity'],
            (float) $request['requested_quantity']
        );
        if ($passedQuantity <= 0) {
            throw new DomainException('Số lượng QC đạt không hợp lệ.');
        }

        $receiptCode = generateDocCode('PN-TP');
        $receiptInsert = $pdo->prepare(
            "INSERT INTO stock_receipts
                (receipt_code, receipt_type, reference_doc, qc_inspection_id, warehouse_id,
                 created_by, status, notes)
             VALUES (:receipt_code, 'FINISHED_GOODS', :reference_doc, :qc_id, :warehouse_id,
                     :created_by, 'PENDING', :notes)"
        );
        $receiptInsert->execute([
            'receipt_code' => $receiptCode,
            'reference_doc' => $request['request_code'],
            'qc_id' => $request['qc_inspection_id'],
            'warehouse_id' => $request['warehouse_id'],
            'created_by' => (int) currentUser()['id'],
            'notes' => $notes !== '' ? $notes : null,
        ]);
        $receiptId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            "INSERT INTO stock_receipt_items
                (stock_receipt_id, product_id, lot_id, location_id, quantity, unit_price)
             VALUES (:receipt_id, :product_id, :lot_id, :location_id, :quantity, :unit_price)"
        )->execute([
                    'receipt_id' => $receiptId,
                    'product_id' => $request['product_id'],
                    'lot_id' => $request['lot_id'],
                    'location_id' => $locationId,
                    'quantity' => $passedQuantity,
                    'unit_price' => $request['cost_price'],
                ]);
        $pdo->prepare(
            "UPDATE finished_goods_inbound_requests
             SET status = 'RECEIPT_CREATED'
             WHERE id = :id AND status = 'WAITING_RECEIPT'"
        )->execute(['id' => $requestId]);
        logStatusHistory($pdo, 'FINISHED_GOODS_INBOUND', $request['request_code'], 'WAITING_RECEIPT', 'RECEIPT_CREATED', 'Kho');
        logAudit($pdo, 'CREATE', 'STOCK_RECEIPT', (string) $receiptId, [
            'type' => 'FINISHED_GOODS',
            'reference' => $request['request_code'],
            'lot_id' => $request['lot_id'],
            'quantity' => $passedQuantity,
            'warehouse' => $warehouse['code'],
        ]);
        $pdo->commit();
        setFlashMessage('success', 'Đã lập phiếu ' . $receiptCode . ' chờ Quản lý kho duyệt; tồn kho chưa thay đổi.');
        header('Location: ' . BASE_URL . '/pages/receipts/?type=finished');
        exit;
    } catch (DomainException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[FINISHED_RECEIPT_CREATE] ' . $e->getMessage());
        $error = 'Không thể lập phiếu nhập thành phẩm do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }
}

$request = null;
$locations = [];
$error = $error ?? null;
try {
    $query = $pdo->prepare(
        "SELECT r.id, r.request_code, r.status, r.requested_quantity, r.warehouse_id,
                q.passed_quantity, q.result, q.approval_status,
                pp.plan_code, pp.order_code, p.sku, p.name AS product_name, p.unit,
                l.lot_number, w.code AS warehouse_code
         FROM finished_goods_inbound_requests r
         JOIN production_plans pp ON pp.id = r.production_plan_id
         JOIN products p ON p.id = r.product_id
         JOIN product_lots l ON l.id = r.lot_id
         JOIN qc_inspections q ON q.id = r.qc_inspection_id
         JOIN warehouses w ON w.id = r.warehouse_id
                 WHERE r.id = :id
           AND r.status = 'WAITING_RECEIPT'
           AND r.warehouse_id = :staff_warehouse_id"
    );

    $query->execute([
        'id' => $requestId,
        'staff_warehouse_id' => staffWarehouseId(),
    ]);
    $request = $query->fetch();
    if ($request !== false) {
        $locationQuery = $pdo->prepare(
            'SELECT id, location_code FROM warehouse_locations
             WHERE warehouse_id = :warehouse_id AND status = 1
             ORDER BY location_code'
        );
        $locationQuery->execute(['warehouse_id' => $request['warehouse_id']]);
        $locations = $locationQuery->fetchAll();
    }
} catch (Throwable $e) {
    error_log('[FINISHED_RECEIPT_LOAD] ' . $e->getMessage());
    $error = 'Không tải được yêu cầu nhập thành phẩm.';
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><i class="fa-solid fa-box-open text-primary me-2"></i>Lập phiếu nhập thành phẩm</h4>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/pages/receipts/?type=finished">Quay lại</a>
    </div>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= wmsEsc($error) ?></div><?php endif; ?>
    <?php if ($request === false || $request === null): ?>
        <div class="alert alert-warning">Yêu cầu không tồn tại hoặc không còn ở trạng thái chờ thủ kho lập phiếu.</div>
    <?php else: ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Thông tin yêu cầu đã QC đạt</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3"><small class="text-muted">Yêu cầu</small>
                        <div class="fw-semibold"><?= wmsEsc($request['request_code']) ?></div>
                    </div>
                    <div class="col-md-3"><small class="text-muted">Kế hoạch / SO</small>
                        <div class="fw-semibold"><?= wmsEsc($request['plan_code']) ?> /
                            <?= wmsEsc($request['order_code'] ?? '—') ?>
                        </div>
                    </div>
                    <div class="col-md-3"><small class="text-muted">Thành phẩm / lô</small>
                        <div class="fw-semibold"><?= wmsEsc($request['sku'] . ' · ' . $request['lot_number']) ?></div>
                    </div>
                    <div class="col-md-3"><small class="text-muted">Kho / số lượng đạt</small>
                        <div class="fw-semibold"><?= wmsEsc($request['warehouse_code']) ?> /
                            <?= number_format((float) $request['passed_quantity'], 3, ',', '.') ?>
                            <?= wmsEsc($request['unit']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <form method="post" class="card border-0 shadow-sm">
            <?= csrfField() ?>
            <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="locationId">Vị trí nhập kho</label>
                        <select class="form-select" id="locationId" name="location_id" required>
                            <option value="">-- Chọn vị trí --</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?= (int) $location['id'] ?>"><?= wmsEsc($location['location_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Số lượng nhập</label>
                        <input class="form-control"
                            value="<?= wmsEsc(number_format((float) $request['passed_quantity'], 3, ',', '.') . ' ' . $request['unit']) ?>"
                            readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="notes">Ghi chú</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="1000"></textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/receipts/?type=finished">Hủy</a>
                <button class="btn btn-primary" <?= $locations === [] ? 'disabled' : '' ?>>Lưu phiếu chờ duyệt</button>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>