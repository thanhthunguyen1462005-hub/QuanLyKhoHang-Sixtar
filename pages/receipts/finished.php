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


function finishedLocationCapacity(
    PDO $pdo,
    int $locationId,
    int $warehouseId,
    int $productId
): array {

    $q = $pdo->prepare("
        SELECT id, max_weight_kg
        FROM warehouse_locations
        WHERE id = ?
          AND warehouse_id = ?
          AND status = 1
    ");

    $q->execute([$locationId, $warehouseId]);
    $location = $q->fetch(PDO::FETCH_ASSOC);

    if (!$location) {
        throw new DomainException('Vị trí lưu trữ không hợp lệ.');
    }

    $q = $pdo->prepare("
        SELECT storage_weight_kg
        FROM products
        WHERE id = ?
    ");

    $q->execute([$productId]);
    $unitWeight = (float)$q->fetchColumn();

    $q = $pdo->prepare("
        SELECT
            COALESCE(
                SUM(i.quantity * p.storage_weight_kg), 0
            ) AS used_kg,
            COALESCE(SUM(
                CASE
                    WHEN p.storage_weight_kg IS NULL
                      OR p.storage_weight_kg <= 0
                    THEN 1 ELSE 0
                END
            ), 0) AS unknown_weight
        FROM inventory i
        JOIN products p ON p.id = i.product_id
        WHERE i.location_id = ?
          AND i.quantity > 0
    ");

    $q->execute([$locationId]);
    $stock = $q->fetch(PDO::FETCH_ASSOC);

    $q = $pdo->prepare("
        SELECT
            COALESCE(
                SUM(ri.quantity * p.storage_weight_kg), 0
            ) AS pending_kg,
            COALESCE(SUM(
                CASE
                    WHEN p.storage_weight_kg IS NULL
                      OR p.storage_weight_kg <= 0
                    THEN 1 ELSE 0
                END
            ), 0) AS unknown_weight
        FROM stock_receipt_items ri
        JOIN stock_receipts r
          ON r.id = ri.stock_receipt_id
        JOIN products p
          ON p.id = ri.product_id
        WHERE ri.location_id = ?
          AND r.status IN ('PENDING', 'APPROVED')
    ");

    $q->execute([$locationId]);
    $pending = $q->fetch(PDO::FETCH_ASSOC);

    $maxWeight = (float)$location['max_weight_kg'];
    $usedWeight = (float)$stock['used_kg'];
    $pendingWeight = (float)$pending['pending_kg'];

    $known = $unitWeight > 0
        && $maxWeight > 0
        && (int)$stock['unknown_weight'] === 0
        && (int)$pending['unknown_weight'] === 0;

    $remaining = max(
        0,
        $maxWeight - $usedWeight - $pendingWeight
    );

    return [
        'known' => $known,
        'max_kg' => $maxWeight,
        'used_kg' => $usedWeight,
        'pending_kg' => $pendingWeight,
        'unit_kg' => $unitWeight,
        'remaining_kg' => $known ? $remaining : null,
        'available_units' => $known
            ? (int)floor($remaining / $unitWeight)
            : 0
    ];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException('Phiên bảo mật không hợp lệ. Hãy tải lại trang.');
        }
        $locationIds = $_POST['location_id'] ?? [];
        $quantities = $_POST['receipt_quantity'] ?? [];

        if (!is_array($locationIds)
            || !is_array($quantities)
            || count($locationIds) !== count($quantities)
            || count($locationIds) < 1
            || count($locationIds) > 200) {
            throw new DomainException('Phân bổ vị trí không hợp lệ.');
        }

        $allocations = [];

        foreach ($locationIds as $key => $rawLocation) {
            $lid = filter_var(
                $rawLocation,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $qty = filter_var(
                $quantities[$key] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($lid === false || $qty === false) {
                throw new DomainException('Vui lòng chọn vị trí và nhập số thùng nguyên dương.');
            }

            if (isset($allocations[$lid])) {
                throw new DomainException('Không được chọn trùng vị trí lưu trữ.');
            }

            $allocations[$lid] = $qty;
        }

        ksort($allocations);
        $notes = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');
        if (mb_strlen($notes, 'UTF-8') > 1000) {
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
        foreach ($allocations as $locationId => $quantity) {
            $locationQuery->execute([
                'id' => $locationId,
                'warehouse_id' => $request['warehouse_id']
            ]);

            if (!$locationQuery->fetch()) {
                throw new DomainException('Có vị trí không thuộc kho được chỉ định hoặc đã ngừng hoạt động.');
            }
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
        
        if (!$pdo->inTransaction()) {
            throw new DomainException(
                'Không thể kiểm tra tải trọng ngoài giao dịch nhập kho.'
            );
        }

        foreach ($allocations as $locationId => $quantity) {

            $capacityLock = $pdo->prepare("
                SELECT id
                FROM warehouse_locations
                WHERE id = ?
                  AND warehouse_id = ?
                  AND status = 1
                FOR UPDATE
            ");

            $capacityLock->execute([
                $locationId,
                $request['warehouse_id']
            ]);

            if (!$capacityLock->fetchColumn()) {
                throw new DomainException(
                    'Vị trí lưu trữ không còn khả dụng.'
                );
            }

            $capacity = finishedLocationCapacity(
                $pdo,
                (int)$locationId,
                (int)$request['warehouse_id'],
                (int)$request['product_id']
            );

            if (!$capacity['known']) {
                throw new DomainException(
                    'Chưa đủ dữ liệu tải trọng vị trí.'
                );
            }

            if ($quantity > $capacity['available_units']) {
                throw new DomainException(
                    'Vị trí chỉ còn chứa thêm được '
                    . $capacity['available_units']
                    . ' thùng.'
                );
            }
        }

        $allowedQuantity = $passedQuantity;
        $receiptQuantity = array_sum($allocations);

        if ($receiptQuantity != $allowedQuantity) {
            throw new DomainException(
                'Tổng số thùng phân bổ phải bằng số lượng được duyệt.'
            );
        }

        $passedQuantity = (float) $receiptQuantity;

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
        $itemInsert = $pdo->prepare(
            "INSERT INTO stock_receipt_items
                (stock_receipt_id, product_id, lot_id,
                 location_id, quantity, unit_price)
             VALUES
                (:receipt_id, :product_id, :lot_id,
                 :location_id, :quantity, :unit_price)"
        );

        foreach ($allocations as $locationId => $quantity) {
            $itemInsert->execute([
                'receipt_id' => $receiptId,
                'product_id' => $request['product_id'],
                'lot_id' => $request['lot_id'],
                'location_id' => $locationId,
                'quantity' => $quantity,
                'unit_price' => $request['cost_price']
            ]);
        }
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
        "SELECT r.id, r.request_code, r.status, r.requested_quantity, r.warehouse_id, r.product_id,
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
                            <?= number_format((float) $request['passed_quantity'], 0, ',', '.') ?>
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
                    <div class="col-12">
    <?php
        $approvedQty = min(
            (float) $request['passed_quantity'],
            (float) $request['requested_quantity']
        );
    ?>

    <h6 class="fw-bold mb-3">
        Phân bổ vị trí lưu trữ
    </h6>

    <div class="alert alert-primary">
        Số lượng được duyệt:
        <strong>
            <?= number_format($approvedQty, 0, ',', '.') ?>
            <?= wmsEsc($request['unit']) ?>
        </strong>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width:55%">Vị trí lưu trữ</th>
                    <th>Số lượng nhập</th>
                    <th style="width:80px">Xóa</th>
                </tr>
            </thead>
            <tbody id="allocationRows"></tbody>
        </table>
    </div>

    <template id="allocationTemplate">
        <tr>
            <td>
                <select class="form-select"
                        name="location_id[]" required>
                    <option value="">
                        -- Chọn vị trí --
                    </option>

                    <?php foreach ($locations as $location): ?>
                        <?php
    $cap = finishedLocationCapacity(
        $pdo,
        (int)$location['id'],
        (int)$request['warehouse_id'],
        (int)$request['product_id']
    );
?>
<option
    value="<?= (int)$location['id'] ?>"
    data-capacity="<?= (int)$cap['available_units'] ?>"
    data-max-kg="<?= wmsEsc($cap['max_kg']) ?>"
    data-used-kg="<?= wmsEsc($cap['used_kg']) ?>"
    data-pending-kg="<?= wmsEsc($cap['pending_kg']) ?>"
    data-unit-kg="<?= wmsEsc($cap['unit_kg']) ?>"
    data-remaining-kg="<?= wmsEsc($cap['remaining_kg'] ?? 0) ?>"
    <?= !$cap['known'] || $cap['available_units'] <= 0 ? 'disabled' : '' ?>>
    <?= wmsEsc($location['location_code']) ?>
    -
    <?php if (!$cap['known']): ?>
        Thiếu dữ liệu tải trọng
    <?php elseif ($cap['available_units'] <= 0): ?>
        Hết tải trọng
    <?php else: ?>
        Còn chứa <?= number_format($cap['available_units'], 0, ',', '.') ?>
        <?= wmsEsc($request['unit']) ?>
    <?php endif; ?>
</option>
                    <?php endforeach; ?>
                </select>
            </td>
            <td>
                <div class="input-group">
                    <input type="number"
                           class="form-control allocation-qty"
                           name="receipt_quantity[]"
                           min="1"
                           max="<?= wmsEsc($approvedQty) ?>"
                           step="1"
                           placeholder="Nhập số lượng"
                           required>
                    <span class="input-group-text">
                        <?= wmsEsc($request['unit']) ?>
                    </span>
                </div>
            </td>
            <td class="text-center">
                <button type="button"
                        class="btn btn-outline-danger btn-sm remove-allocation">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </td>
        </tr>
    </template>

    <button type="button"
            class="btn btn-outline-primary"
            id="addAllocation">
        <i class="fa-solid fa-plus me-1"></i>
        Thêm vị trí lưu trữ
    </button>

    <div class="border rounded p-3 mt-3">
        <div class="d-flex justify-content-between">
            <span>Đã phân bổ</span>
            <strong id="allocatedTotal">0</strong>
        </div>
        <div class="d-flex justify-content-between mt-2">
            <span>Còn lại</span>
            <strong id="allocationRemaining"></strong>
        </div>
        <div id="allocationError"
             class="text-danger small mt-2"></div>
    </div>

    <div class="alert alert-info mt-3 mb-0">
    Số lượng có thể nhập thêm được tính theo tải trọng
    tối đa, hàng đang chứa và các phiếu nhập chưa hoàn tất.
    Vị trí hết tải trọng hoặc thiếu dữ liệu không được chọn.
</div>
</div>

<script>
(function () {
    const rows = document.getElementById('allocationRows');
    const template = document.getElementById('allocationTemplate');
    const add = document.getElementById('addAllocation');
    const form = rows.closest('form');

    const approved = Number(<?= json_encode($approvedQty) ?>);

    const unit = <?= json_encode(
        $request['unit'],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const availableOptions = Array.from(
        template.content.querySelectorAll('option')
    ).filter(option =>
        option.value !== ''
        && Number(option.dataset.capacity || 0) > 0
        && !option.disabled
    );

    const locationCount = availableOptions.length;

    function format(value) {
        return Number(value).toLocaleString('vi-VN') + ' ' + unit;
    }

    function kg(value) {
        return Number(value || 0).toLocaleString('vi-VN') + ' kg';
    }

    function update() {
        let total = 0;
        let valid = true;
        let duplicate = false;
        let exceeded = false;

        const selected = new Set();

        const allRows = Array.from(
            rows.querySelectorAll('tr')
        );

        allRows.forEach(row => {
            const select = row.querySelector('select');
            const input = row.querySelector('input');

            select.disabled = false;

            const option = select.options[select.selectedIndex];
            const qty = Number(input.value);

            const capacity = Number(
                option?.dataset.capacity || 0
            );

            const hasLocation =
                select.value !== ''
                && capacity > 0
                && !option.disabled;

            input.disabled = !hasLocation;
            input.setCustomValidity('');

            input.max = String(
                Math.min(approved, capacity)
            );

            let info = row.querySelector(
                '.location-capacity-info'
            );

            if (!info) {
                info = document.createElement('div');

                info.className =
                    'location-capacity-info small mt-2';

                select.parentElement.appendChild(info);
            }

            info.textContent = '';

            if (!hasLocation) {
                input.value = '';
                valid = false;
                return;
            }

            info.className =
                'location-capacity-info small mt-2 text-success';

            info.textContent =
                'Tải trọng tối đa: ' + kg(option.dataset.maxKg)
                + ' | Đang chứa: ' + kg(option.dataset.usedKg)
                + ' | Chờ nhập: ' + kg(option.dataset.pendingKg)
                + ' | Còn lại: ' + kg(option.dataset.remainingKg)
                + ' | Trọng lượng/thùng: ' + kg(option.dataset.unitKg)
                + ' | Còn chứa thêm: ' + format(capacity);

            if (selected.has(select.value)) {
                duplicate = true;
                valid = false;
                return;
            }

            selected.add(select.value);

            if (!Number.isInteger(qty) || qty <= 0) {
                valid = false;
                return;
            }

            if (qty > capacity) {
                valid = false;
                exceeded = true;

                input.setCustomValidity(
                    'Vượt tải trọng. Tối đa ' + format(capacity)
                );

                info.className =
                    'location-capacity-info small mt-2 text-danger';

                return;
            }

            total += qty;
        });

        allRows.forEach(row => {
            const select = row.querySelector('select');

            Array.from(select.options).forEach(option => {

                if (!option.value) {
                    option.disabled = false;
                    return;
                }

                const capacity = Number(
                    option.dataset.capacity || 0
                );

                option.disabled =
                    capacity <= 0
                    || (
                        selected.has(option.value)
                        && option.value !== select.value
                    );
            });
        });

        const remaining = approved - total;

        document.getElementById(
            'allocatedTotal'
        ).textContent =
            format(total) + ' / ' + format(approved);

        document.getElementById(
            'allocationRemaining'
        ).textContent = format(Math.max(0, remaining));

        let error = '';

        if (locationCount === 0) {
            error = 'Không có vị trí đủ tải trọng.';
        } else if (duplicate) {
            error = 'Không được chọn trùng vị trí.';
        } else if (exceeded) {
            error = 'Số lượng nhập vượt tải trọng vị trí.';
        } else if (remaining < 0) {
            error = 'Đã vượt số lượng được duyệt.';
        } else if (remaining > 0) {
            error = 'Chưa phân bổ đủ số lượng.';
        } else if (!valid) {
            error = 'Vui lòng kiểm tra các dòng phân bổ.';
        }

        document.getElementById(
            'allocationError'
        ).textContent = error;

        add.disabled =
            allRows.length >= locationCount
            || remaining <= 0;

        rows.querySelectorAll(
            '.remove-allocation'
        ).forEach(btn => {
            btn.disabled = allRows.length <= 1;
        });

        const canSubmit =
            valid
            && !duplicate
            && !exceeded
            && remaining === 0
            && allRows.length > 0;

        const submit = form.querySelector(
            '.card-footer button.btn-primary'
        );

        if (submit) {
            submit.disabled = !canSubmit;
        }

        return canSubmit;
    }

    function addRow() {

        if (rows.children.length >= Math.max(1, locationCount)) {
            return;
        }

        rows.appendChild(
            template.content.cloneNode(true)
        );

        update();
    }

    add.addEventListener('click', addRow);

    rows.addEventListener('input', update);
    rows.addEventListener('change', update);

    rows.addEventListener('click', event => {
        const btn = event.target.closest('.remove-allocation');

        if (btn && rows.children.length > 1) {
            btn.closest('tr').remove();
            update();
        }
    });

    form.addEventListener('submit', event => {

        if (!update()) {
            event.preventDefault();

            alert(
                'Vui lòng kiểm tra lại phân bổ vị trí.'
            );
        }
    });

    addRow();

    document.addEventListener(
        'DOMContentLoaded',
        update
    );
})();
</script>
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