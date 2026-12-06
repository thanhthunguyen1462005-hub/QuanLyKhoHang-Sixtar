<?php
$pageTitle = 'Đơn mua hàng (PO)';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('po');

$pdo = Database::getConnection();
$flashType = null;
$flashText = null;
$canManage = hasRole(ROLE_MANAGER);
$canCreate = hasRole(ROLE_PROCUREMENT);

$isValidDate = static function (string $date): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();

    return $parsed !== false
        && $parsed->format('Y-m-d') === $date
        && (
            $errors === false
            || (
                $errors['warning_count'] === 0
                && $errors['error_count'] === 0
            )
        );
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$pdo instanceof PDO) {
            throw new RuntimeException(
                'Không kết nối được cơ sở dữ liệu.'
            );
        }

        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException(
                'Phiên làm việc không hợp lệ. Hãy tải lại trang.'
            );
        }

        $action = is_string($_POST['action'] ?? null)
            ? $_POST['action']
            : '';

        $userId = (int) currentUser()['id'];

        $pdo->beginTransaction();

        // ==================================================
        // 1. TẠO ĐƠN MUA HÀNG
        // ==================================================

        if ($action === 'create') {

            if (!$canCreate) {
                throw new DomainException(
                    'Bạn không có quyền lập đơn mua hàng.'
                );
            }

            $supplierId = filter_var(
                $_POST['supplier_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $orderDate = is_string($_POST['order_date'] ?? null)
                ? $_POST['order_date']
                : '';

            $deliveryDate = is_string($_POST['expected_delivery'] ?? null)
                ? $_POST['expected_delivery']
                : '';

            $notes = trim(
                is_string($_POST['notes'] ?? null)
                ? $_POST['notes']
                : ''
            );

            $productIds = is_array($_POST['product_id'] ?? null)
                ? $_POST['product_id']
                : [];

            $quantities = is_array($_POST['quantity'] ?? null)
                ? $_POST['quantity']
                : [];

            $prices = is_array($_POST['unit_price'] ?? null)
                ? $_POST['unit_price']
                : [];

            if (
                $supplierId === false
                || !$isValidDate($orderDate)
                || (
                    $deliveryDate !== ''
                    && !$isValidDate($deliveryDate)
                )
                || mb_strlen($notes, 'UTF-8') > 2000
            ) {
                throw new DomainException(
                    'Thông tin chung của PO không hợp lệ.'
                );
            }

            $supplierQuery = $pdo->prepare(
                'SELECT id FROM suppliers WHERE id = :id'
            );

            $supplierQuery->execute([
                'id' => $supplierId
            ]);

            if (!$supplierQuery->fetchColumn()) {
                throw new DomainException(
                    'Nhà cung cấp không tồn tại.'
                );
            }

            $lines = [];

            foreach ($productIds as $index => $productValue) {

                if (
                    !is_string($productValue)
                    && !is_int($productValue)
                ) {
                    throw new DomainException(
                        'Dữ liệu dòng PO không hợp lệ.'
                    );
                }

                if (
                    !is_scalar($quantities[$index] ?? null)
                    || !is_scalar($prices[$index] ?? null)
                ) {
                    throw new DomainException(
                        'Dữ liệu dòng PO không hợp lệ.'
                    );
                }

                $productValue = trim((string) $productValue);

                $quantityValue = trim(
                    (string) ($quantities[$index] ?? '')
                );

                $priceValue = trim(
                    (string) ($prices[$index] ?? '')
                );

                if (
                    $productValue === ''
                    && $quantityValue === ''
                    && $priceValue === ''
                ) {
                    continue;
                }

                $productId = filter_var(
                    $productValue,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                $quantity = wmsParseQuantity($quantityValue);

                if (
                    $productId === false
                    || $quantity === null
                    || !preg_match(
                        '/^\d+(?:\.\d{1,2})?$/D',
                        $priceValue
                    )
                    || (float) $priceValue > 1000000000
                ) {
                    throw new DomainException(
                        'Mỗi dòng PO phải có nguyên liệu, số lượng và đơn giá hợp lệ.'
                    );
                }

                $lines[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => (float) $priceValue
                ];
            }

            if ($lines === [] || count($lines) > 10) {
                throw new DomainException(
                    'PO cần từ 1 đến 10 dòng hàng.'
                );
            }

            $productQuery = $pdo->prepare(
                "SELECT id
                 FROM products
                 WHERE id = :id
                   AND type = 'RAW_MATERIAL'
                   AND status = 'ACTIVE'"
            );

            $total = 0.0;

            foreach ($lines as $line) {

                $productQuery->execute([
                    'id' => $line['product_id']
                ]);

                if (!$productQuery->fetchColumn()) {
                    throw new DomainException(
                        'PO chỉ được lập cho nguyên liệu đang hoạt động.'
                    );
                }

                $total += $line['quantity'] * $line['unit_price'];
            }

            if ($total > 9999999999999.99) {
                throw new DomainException(
                    'Tổng giá trị PO vượt giới hạn lưu trữ.'
                );
            }

            $code = generateDocCode('PO');

            $insert = $pdo->prepare(
                "INSERT INTO purchase_orders
                    (
                        po_code,
                        supplier_id,
                        created_by,
                        order_date,
                        expected_delivery,
                        status,
                        total_amount,
                        notes
                    )
                 VALUES
                    (
                        :code,
                        :supplier_id,
                        :created_by,
                        :order_date,
                        :expected_delivery,
                        'PENDING',
                        :total_amount,
                        :notes
                    )"
            );

            $insert->execute([
                'code' => $code,
                'supplier_id' => $supplierId,
                'created_by' => $userId,
                'order_date' => $orderDate,
                'expected_delivery' => $deliveryDate !== ''
                    ? $deliveryDate
                    : null,
                'total_amount' => round($total, 2),
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $poId = (int) $pdo->lastInsertId();

            $itemInsert = $pdo->prepare(
                'INSERT INTO po_items
                    (
                        po_id,
                        product_id,
                        ordered_qty,
                        received_qty,
                        unit_price
                    )
                 VALUES
                    (
                        :po_id,
                        :product_id,
                        :quantity,
                        0,
                        :unit_price
                    )'
            );

            foreach ($lines as $line) {

                $itemInsert->execute([
                    'po_id' => $poId,
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                ]);
            }

            logStatusHistory(
                $pdo,
                'PURCHASE_ORDER',
                $code,
                null,
                'PENDING',
                'Mua hàng'
            );

            logAudit(
                $pdo,
                'CREATE',
                'PURCHASE_ORDER',
                (string) $poId,
                [
                    'code' => $code,
                    'lines' => count($lines)
                ]
            );

            $pdo->commit();

            $flashType = 'success';

            $flashText =
                'Đã tạo PO ' . $code
                . ' ở trạng thái chờ xử lý. Không có tồn kho nào thay đổi.';

        } elseif (
            in_array(
                $action,
                ['start_qc', 'approve', 'reject'],
                true
            )
        ) {

            $poId = filter_var(
                $_POST['po_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($poId === false) {
                throw new DomainException(
                    'Mã PO không hợp lệ.'
                );
            }

            $poQuery = $pdo->prepare(
                'SELECT *
                 FROM purchase_orders
                 WHERE id = :id
                 FOR UPDATE'
            );

            $poQuery->execute([
                'id' => $poId
            ]);

            $po = $poQuery->fetch();

            if ($po === false) {
                throw new DomainException(
                    'Không tìm thấy PO.'
                );
            }

            // ==================================================
            // 2. GHI NHẬN LÔ VÀ GỬI YÊU CẦU QC
            // ==================================================

            if ($action === 'start_qc') {

                if (
                    !$canManage
                    || $po['status'] !== 'PENDING'
                ) {
                    throw new DomainException(
                        'Chỉ Quản lý kho/Ban Giám đốc được chuyển PO đang chờ sang bước kiểm định.'
                    );
                }

                $poItemsQuery = $pdo->prepare(
                    'SELECT
                        pi.id,
                        pi.product_id,
                        pi.ordered_qty,
                        pi.received_qty,
                        pi.unit_price,
                        p.sku,
                        p.name AS product_name
                     FROM po_items pi
                     JOIN products p
                        ON p.id = pi.product_id
                     WHERE pi.po_id = :po_id
                     ORDER BY pi.id
                     FOR UPDATE'
                );

                $poItemsQuery->execute([
                    'po_id' => $poId
                ]);

                $poItems = $poItemsQuery->fetchAll();

                $submittedLots = $_POST['shipment_lots'] ?? null;

                if (
                    $poItems === []
                    || !is_array($submittedLots)
                ) {
                    throw new DomainException(
                        'Cần ghi nhận thông tin lô giao cho từng dòng PO trước khi gửi QA/QC.'
                    );
                }

                $insertLot = $pdo->prepare(
                    "INSERT INTO product_lots
                        (
                            product_id,
                            lot_number,
                            supplier_id,
                            mfg_date,
                            expiry_date,
                            unit_cost,
                            qc_status,
                            notes
                        )
                     VALUES
                        (
                            :product_id,
                            :lot_number,
                            :supplier_id,
                            :mfg_date,
                            :expiry_date,
                            :unit_cost,
                            'PENDING',
                            :notes
                        )"
                );

                $duplicateLot = $pdo->prepare(
                    'SELECT id
                     FROM product_lots
                     WHERE product_id = :product_id
                       AND lot_number = :lot_number
                     LIMIT 1
                     FOR UPDATE'
                );

                $insertQcRequest = $pdo->prepare(
                    "INSERT INTO qc_requests
                        (
                            request_code,
                            request_type,
                            reference_code,
                            lot_id,
                            expected_quantity,
                            status,
                            requested_by
                        )
                     VALUES
                        (
                            :request_code,
                            'INCOMING_MATERIAL',
                            :reference_code,
                            :lot_id,
                            :expected_quantity,
                            'PENDING',
                            :requested_by
                        )"
                );

                $createdRequests = [];

                foreach ($poItems as $item) {

                    $itemId = (int) $item['id'];

                    $lotInput = $submittedLots[$itemId] ?? null;

                    if (!is_array($lotInput)) {
                        throw new DomainException(
                            'Thiếu thông tin lô giao cho '
                            . $item['sku'] . '.'
                        );
                    }

                    $lotNumber = trim(
                        is_string($lotInput['lot_number'] ?? null)
                        ? $lotInput['lot_number']
                        : ''
                    );

                    $manufactured =
                        is_string($lotInput['mfg_date'] ?? null)
                        ? $lotInput['mfg_date']
                        : '';

                    $expires =
                        is_string($lotInput['expiry_date'] ?? null)
                        ? $lotInput['expiry_date']
                        : '';

                    $deliveredQuantity = wmsParseQuantity(
                        $lotInput['delivered_qty'] ?? null
                    );

                    $remainingQuantity =
                        (float) $item['ordered_qty']
                        - (float) $item['received_qty'];

                    if (
                        $lotNumber === ''
                        || mb_strlen($lotNumber, 'UTF-8') > 100
                        || !$isValidDate($manufactured)
                        || !$isValidDate($expires)
                        || $manufactured > date('Y-m-d')
                        || $expires <= $manufactured
                        || $deliveredQuantity === null
                        || abs(
                            $deliveredQuantity - $remainingQuantity
                        ) > 0.0005
                    ) {
                        throw new DomainException(
                            'Thông tin lô không hợp lệ; lượng giao của '
                            . $item['sku']
                            . ' phải bằng số lượng PO còn lại.'
                        );
                    }

                    $duplicateLot->execute([
                        'product_id' => (int) $item['product_id'],
                        'lot_number' => $lotNumber
                    ]);

                    if ($duplicateLot->fetchColumn()) {
                        throw new DomainException(
                            'Mã lô ' . $lotNumber
                            . ' đã tồn tại cho '
                            . $item['sku'] . '.'
                        );
                    }

                    $insertLot->execute([
                        'product_id' => (int) $item['product_id'],
                        'lot_number' => $lotNumber,
                        'supplier_id' => (int) $po['supplier_id'],
                        'mfg_date' => $manufactured,
                        'expiry_date' => $expires,
                        'unit_cost' => (float) $item['unit_price'],
                        'notes' => 'Lô giao theo PO ' . $po['po_code'],
                    ]);

                    $lotId = (int) $pdo->lastInsertId();

                    $requestCode = generateDocCode('YCK-NL');

                    $insertQcRequest->execute([
                        'request_code' => $requestCode,
                        'reference_code' => $po['po_code'],
                        'lot_id' => $lotId,
                        'expected_quantity' => $deliveredQuantity,
                        'requested_by' => $userId,
                    ]);

                    $createdRequests[] = $requestCode;
                }

                $pdo->prepare(
                    "UPDATE purchase_orders
                     SET status = 'QC_INSPECTING'
                     WHERE id = :id
                       AND status = 'PENDING'"
                )->execute([
                            'id' => $poId
                        ]);

                logStatusHistory(
                    $pdo,
                    'PURCHASE_ORDER',
                    $po['po_code'],
                    'PENDING',
                    'QC_INSPECTING',
                    'Kho'
                );

                logAudit(
                    $pdo,
                    'START_QC',
                    'PURCHASE_ORDER',
                    (string) $poId,
                    [
                        'code' => $po['po_code'],
                        'qc_requests' => $createdRequests,
                    ]
                );

                $flashText =
                    'Đã gửi ' . count($createdRequests)
                    . ' lô thuộc PO sang QA/QC. Sau khi kiểm định đạt, Quản lý kho mới có thể chỉ định kho nhận.';

                // ==================================================
                // 3. TỪ CHỐI ĐƠN MUA HÀNG
                // ==================================================

            } elseif ($action === 'reject') {

                if (
                    !$canManage
                    || !in_array(
                        $po['status'],
                        ['PENDING', 'QC_INSPECTING'],
                        true
                    )
                ) {
                    throw new DomainException(
                        'Chỉ Quản lý kho/Ban Giám đốc được hủy PO chưa được duyệt nhận hàng.'
                    );
                }

                $reason = trim(
                    is_string($_POST['reason'] ?? null)
                    ? $_POST['reason']
                    : ''
                );

                if (
                    $reason === ''
                    || mb_strlen($reason, 'UTF-8') > 500
                ) {
                    throw new DomainException(
                        'Vui lòng nhập lý do từ chối (tối đa 500 ký tự).'
                    );
                }

                $pdo->prepare(
                    "UPDATE purchase_orders
                     SET status = 'CANCELLED',
                         notes = CONCAT(
                            COALESCE(notes, ''),
                            '\nTừ chối: ',
                            :reason
                         )
                     WHERE id = :id"
                )->execute([
                            'reason' => $reason,
                            'id' => $poId
                        ]);

                $pdo->prepare(
                    "UPDATE qc_requests
                     SET status = 'CANCELLED'
                     WHERE reference_code = :po_code
                       AND request_type = 'INCOMING_MATERIAL'
                       AND status = 'PENDING'"
                )->execute([
                            'po_code' => $po['po_code']
                        ]);

                logStatusHistory(
                    $pdo,
                    'PURCHASE_ORDER',
                    $po['po_code'],
                    $po['status'],
                    'CANCELLED',
                    'Kho',
                    $reason
                );

                logAudit(
                    $pdo,
                    'REJECT',
                    'PURCHASE_ORDER',
                    (string) $poId,
                    ['reason' => $reason]
                );

                $flashText =
                    'Đã hủy PO; không có giao dịch tồn kho nào được thực hiện.';

                // ==================================================
                // 4. DUYỆT VÀ CHỈ ĐỊNH KHO NGUYÊN LIỆU
                // ==================================================

            } else {

                if (
                    !$canManage
                    || $po['status'] !== 'QC_INSPECTING'
                ) {
                    throw new DomainException(
                        'Chỉ Quản lý kho/Ban Giám đốc được duyệt PO đang chờ kiểm định.'
                    );
                }

                $submittedInspectionIds =
                    $_POST['inspection_ids'] ?? null;

                $warehouseId = filter_var(
                    $_POST['warehouse_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if (
                    !is_array($submittedInspectionIds)
                    || $submittedInspectionIds === []
                    || $warehouseId === false
                ) {
                    throw new DomainException(
                        'Cần chọn đầy đủ biên bản QA/QC và kho nguyên liệu.'
                    );
                }

                $inspectionIds = [];

                foreach ($submittedInspectionIds as $value) {

                    $inspectionId = filter_var(
                        $value,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if ($inspectionId === false) {
                        throw new DomainException(
                            'Danh sách biên bản QA/QC không hợp lệ.'
                        );
                    }

                    $inspectionIds[] = (int) $inspectionId;
                }

                if (
                    count($inspectionIds)
                    !== count(array_unique($inspectionIds))
                ) {
                    throw new DomainException(
                        'Không được chọn trùng biên bản QA/QC.'
                    );
                }

                $placeholders = implode(
                    ',',
                    array_fill(0, count($inspectionIds), '?')
                );

                $qcQuery = $pdo->prepare(
                    "SELECT
                        q.id,
                        q.qc_code,
                        q.result,
                        q.approval_status,
                        qd.lot_id,
                        qd.passed_qty,
                        l.product_id
                     FROM qc_inspections q
                     JOIN raw_material_qc_lot_details qd
                        ON qd.qc_inspection_id = q.id
                     JOIN product_lots l
                        ON l.id = qd.lot_id
                     WHERE q.id IN ($placeholders)
                       AND EXISTS (
                           SELECT 1
                           FROM po_items pi
                           WHERE pi.po_id = ?
                             AND pi.product_id = l.product_id
                       )
                       AND q.inspection_type = 'INCOMING_MATERIAL'
                       AND q.reference_code = ?
                       AND q.approval_status = 'APPROVED'
                       AND q.result IN ('PASSED', 'PARTIAL')
                       AND qd.qc_result IN ('PASSED', 'PARTIAL')
                       AND qd.passed_qty > 0
                       AND l.qc_status = 'PASSED'
                     ORDER BY q.id, qd.lot_id
                     FOR UPDATE"
                );

                $qcQuery->execute(
                    array_merge(
                        $inspectionIds,
                        [$poId, $po['po_code']]
                    )
                );

                $qcRows = $qcQuery->fetchAll();

                $matchedInspectionIds = [];
                $coveredQuantities = [];
                $qcById = [];

                foreach ($qcRows as $qcRow) {

                    $matchedInspectionIds[(int) $qcRow['id']] = true;

                    $productId = (int) $qcRow['product_id'];

                    $coveredQuantities[$productId] =
                        ($coveredQuantities[$productId] ?? 0)
                        + (float) $qcRow['passed_qty'];

                    $qcById[(int) $qcRow['id']] = $qcRow;
                }

                if (
                    count($matchedInspectionIds)
                    !== count($inspectionIds)
                ) {
                    throw new DomainException(
                        'Mỗi biên bản phải là incoming QC đã duyệt, đạt và gắn đúng PO/lô hàng.'
                    );
                }

                // Kiểm tra tất cả yêu cầu QC đã hoàn thành

                $pendingQc = $pdo->prepare(
                    "SELECT COUNT(*)
                     FROM qc_requests
                     WHERE reference_code = ?
                       AND request_type = 'INCOMING_MATERIAL'
                       AND status = 'PENDING'"
                );

                $pendingQc->execute([
                    $po['po_code']
                ]);

                if ((int) $pendingQc->fetchColumn() > 0) {
                    throw new DomainException(
                        'Đơn mua hàng vẫn còn nguyên liệu chưa kiểm định.'
                    );
                }

                // Tổng hợp số lượng nguyên liệu không đạt

                $rejectedQuery = $pdo->prepare(
                    "SELECT
                        l.product_id,
                        SUM(qd.rejected_qty) AS rejected_qty
                     FROM qc_requests qr
                     JOIN qc_request_inspections qi
                        ON qi.request_id = qr.id
                     JOIN qc_inspections q
                        ON q.id = qi.inspection_id
                     JOIN raw_material_qc_lot_details qd
                        ON qd.qc_inspection_id = q.id
                        AND qd.lot_id = qr.lot_id
                     JOIN product_lots l
                        ON l.id = qd.lot_id
                     WHERE qr.reference_code = ?
                       AND qr.request_type = 'INCOMING_MATERIAL'
                       AND qr.status = 'COMPLETED'
                       AND q.reference_code = qr.reference_code
                       AND q.inspection_type = 'INCOMING_MATERIAL'
                       AND q.approval_status = 'APPROVED'
                       AND q.result IN ('REJECTED', 'PARTIAL')
                       AND qd.qc_result IN ('REJECTED', 'PARTIAL')
                     GROUP BY l.product_id"
                );

                $rejectedQuery->execute([
                    $po['po_code']
                ]);

                $rejectedQuantities = [];

                foreach ($rejectedQuery->fetchAll() as $row) {

                    $rejectedQuantities[(int) $row['product_id']] =
                        (float) $row['rejected_qty'];
                }

                // Đối chiếu số lượng đặt mua với kết quả QC.
                // Không bắt buộc tất cả nguyên liệu phải đạt.
                // Tổng kiểm định = số lượng đạt + số lượng không đạt.

                $poProducts = $pdo->prepare(
                    'SELECT
                        pi.product_id,
                        p.sku,
                        SUM(
                            pi.ordered_qty - pi.received_qty
                        ) AS remaining_qty
                     FROM po_items pi
                     JOIN products p
                        ON p.id = pi.product_id
                     WHERE pi.po_id = :po_id
                     GROUP BY pi.product_id, p.sku'
                );

                $poProducts->execute([
                    'po_id' => $poId
                ]);

                foreach ($poProducts->fetchAll() as $poProduct) {

                    $productId = (int) $poProduct['product_id'];

                    $remainingQty =
                        (float) $poProduct['remaining_qty'];

                    $passedQty = (float) (
                        $coveredQuantities[$productId] ?? 0
                    );

                    $rejectedQty = (float) (
                        $rejectedQuantities[$productId] ?? 0
                    );

                    $inspectedQty = $passedQty + $rejectedQty;

                    if (
                        abs(
                            $inspectedQty - $remainingQty
                        ) > 0.0005
                    ) {
                        throw new DomainException(
                            'Kết quả kiểm định chưa bao phủ đầy đủ số lượng của '
                            . $poProduct['sku']
                            . ' hoặc chưa chọn đủ biên bản QC đạt.'
                        );
                    }
                }

                // Kiểm tra kho nguyên liệu được chỉ định

                $warehouseQuery = $pdo->prepare(
                    "SELECT id, code
                     FROM warehouses
                     WHERE id = :id
                       AND type = 'RAW_MATERIAL'
                       AND status = 'ACTIVE'
                       AND is_audit_locked = 0
                     FOR UPDATE"
                );

                $warehouseQuery->execute([
                    'id' => $warehouseId
                ]);

                $warehouse = $warehouseQuery->fetch();

                if ($warehouse === false) {
                    throw new DomainException(
                        'Kho nguyên liệu không hoạt động hoặc đang khóa kiểm kê.'
                    );
                }

                $existingRequest = $pdo->prepare(
                    'SELECT id, status, warehouse_id
                     FROM raw_material_inbound_requests
                     WHERE qc_inspection_id = :qc_id
                     FOR UPDATE'
                );

                // Chỉ tạo yêu cầu nhập kho cho biên bản QC đạt.
                // Không tạo yêu cầu nhập cho nguyên liệu không đạt.

                foreach (array_keys($qcById) as $inspectionId) {

                    $existingRequest->execute([
                        'qc_id' => $inspectionId
                    ]);

                    $inbound = $existingRequest->fetch();

                    if ($inbound !== false) {

                        if ($inbound['status'] === 'PENDING_APPROVAL') {

                            $pdo->prepare(
                                "UPDATE raw_material_inbound_requests
                                 SET warehouse_id = :warehouse_id,
                                     assigned_by = :assigned_by,
                                     status = 'WAITING_RECEIPT'
                                 WHERE id = :id"
                            )->execute([
                                        'warehouse_id' => $warehouseId,
                                        'assigned_by' => $userId,
                                        'id' => $inbound['id']
                                    ]);

                        } elseif (
                            $inbound['status'] !== 'WAITING_RECEIPT'
                            || (int) ($inbound['warehouse_id'] ?? 0)
                            !== $warehouseId
                        ) {
                            throw new DomainException(
                                'Yêu cầu nhập gắn với biên bản QC đã được xử lý hoặc đang chỉ định kho khác.'
                            );
                        }

                    } else {

                        $requestCode = generateDocCode('YCN-NL');

                        $pdo->prepare(
                            "INSERT INTO raw_material_inbound_requests
                                (
                                    request_code,
                                    po_id,
                                    qc_inspection_id,
                                    warehouse_id,
                                    assigned_by,
                                    status,
                                    notes
                                )
                             VALUES
                                (
                                    :code,
                                    :po_id,
                                    :qc_id,
                                    :warehouse_id,
                                    :assigned_by,
                                    'WAITING_RECEIPT',
                                    :notes
                                )"
                        )->execute([
                                    'code' => $requestCode,
                                    'po_id' => $poId,
                                    'qc_id' => $inspectionId,
                                    'warehouse_id' => $warehouseId,
                                    'assigned_by' => $userId,
                                    'notes' =>
                                        'Tạo từ PO '
                                        . $po['po_code']
                                        . ' sau khi xác minh biên bản QC.',
                                ]);
                    }
                }

                $pdo->prepare(
                    "UPDATE purchase_orders
                     SET status = 'APPROVED_FOR_RECEIPT'
                     WHERE id = :id
                       AND status = 'QC_INSPECTING'"
                )->execute([
                            'id' => $poId
                        ]);

                logStatusHistory(
                    $pdo,
                    'PURCHASE_ORDER',
                    $po['po_code'],
                    'QC_INSPECTING',
                    'APPROVED_FOR_RECEIPT',
                    'Kho'
                );

                logAudit(
                    $pdo,
                    'APPROVE_FOR_RECEIPT',
                    'PURCHASE_ORDER',
                    (string) $poId,
                    [
                        'qc_codes' => array_values(
                            array_unique(
                                array_column($qcRows, 'qc_code')
                            )
                        ),
                        'warehouse' => $warehouse['code'],
                    ]
                );

                $flashText =
                    'Đã duyệt yêu cầu nhận hàng theo QC và chỉ định kho '
                    . $warehouse['code']
                    . '. Tồn kho chỉ tăng khi phiếu nhập được duyệt.';
            }

            $pdo->commit();

            $flashType = 'success';

        } else {

            throw new DomainException(
                'Thao tác không được hỗ trợ.'
            );
        }

    } catch (DomainException $e) {

        if (
            $pdo instanceof PDO
            && $pdo->inTransaction()
        ) {
            $pdo->rollBack();
        }

        $flashType = 'warning';
        $flashText = $e->getMessage();

    } catch (Throwable $e) {

        if (
            $pdo instanceof PDO
            && $pdo->inTransaction()
        ) {
            $pdo->rollBack();
        }

        error_log(
            'Purchase order workflow failed: '
            . $e->getMessage()
        );

        $flashType = 'danger';

        $flashText =
            'Không thể cập nhật PO do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {

        setFlashMessage(
            $flashType,
            $flashText
        );

        header(
            'Location: '
            . BASE_URL
            . '/pages/po/'
        );

        exit;
    }
}

// ==================================================
// 5. LẤY DỮ LIỆU HIỂN THỊ
// ==================================================

$orders = [];
$poItemsByOrder = [];
$suppliers = [];
$products = [];
$warehouses = [];
$inspections = [];
$loadError = null;

if ($pdo instanceof PDO) {

    try {

        $orders = $pdo->query(
            'SELECT
                po.id,
                po.po_code,
                po.order_date,
                po.expected_delivery,
                po.status,
                po.total_amount,
                po.notes,
                s.name AS supplier_name,
                u.fullname AS creator,
                COUNT(DISTINCT pi.id) AS line_count,
                COALESCE(SUM(pi.ordered_qty), 0) AS ordered_qty,
                COALESCE(SUM(pi.received_qty), 0) AS received_qty
             FROM purchase_orders po
             JOIN suppliers s
                ON s.id = po.supplier_id
             JOIN users u
                ON u.id = po.created_by
             LEFT JOIN po_items pi
                ON pi.po_id = po.id
             GROUP BY po.id
             ORDER BY po.id DESC
             LIMIT 100'
        )->fetchAll();

        $poItemsQuery = $pdo->query(
            'SELECT
                pi.id,
                pi.po_id,
                pi.product_id,
                pi.ordered_qty,
                pi.received_qty,
                p.sku,
                p.name AS product_name,
                p.unit
             FROM po_items pi
             JOIN products p
                ON p.id = pi.product_id
             ORDER BY pi.id'
        );

        foreach ($poItemsQuery->fetchAll() as $poItem) {

            $poItemsByOrder[(int) $poItem['po_id']][] =
                $poItem;
        }

        $suppliers = $pdo->query(
            'SELECT id, code, name
             FROM suppliers
             ORDER BY name'
        )->fetchAll();

        $products = $pdo->query(
            "SELECT id, sku, name, unit, cost_price
             FROM products
             WHERE type = 'RAW_MATERIAL'
               AND status = 'ACTIVE'
             ORDER BY sku"
        )->fetchAll();

        $warehouses = $pdo->query(
            "SELECT id, code, name
             FROM warehouses
             WHERE type = 'RAW_MATERIAL'
               AND status = 'ACTIVE'
               AND is_audit_locked = 0
             ORDER BY code"
        )->fetchAll();

        // ==================================================
        // SỬA TRUY VẤN LẤY BIÊN BẢN QC ĐẠT
        // Không dùng DISTINCT kết hợp ORDER BY gây lỗi.
        // Không giới hạn 100 biên bản QC toàn hệ thống.
        // Chỉ lấy QC đạt thuộc PO đang kiểm định.
        // ==================================================

        $inspections = $pdo->query(
            "SELECT
                q.id,
                q.qc_code,
                q.reference_code,
                q.result
             FROM qc_inspections q
             JOIN purchase_orders po
                ON po.po_code = q.reference_code
             WHERE po.status = 'QC_INSPECTING'
               AND q.inspection_type = 'INCOMING_MATERIAL'
               AND q.approval_status = 'APPROVED'
               AND q.result IN ('PASSED', 'PARTIAL')
               AND EXISTS (
                   SELECT 1
                   FROM raw_material_qc_lot_details qd
                   JOIN product_lots l
                      ON l.id = qd.lot_id
                   JOIN po_items pi
                      ON pi.product_id = l.product_id
                      AND pi.po_id = po.id
                   WHERE qd.qc_inspection_id = q.id
                     AND qd.qc_result IN ('PASSED', 'PARTIAL')
                     AND qd.passed_qty > 0
                     AND l.qc_status = 'PASSED'
               )
             ORDER BY q.inspection_date DESC, q.id DESC"
        )->fetchAll();

    } catch (Throwable $e) {

        error_log(
            'Purchase order list failed: '
            . $e->getMessage()
        );

        $loadError =
            'Không tải được dữ liệu PO. Hãy kiểm tra schema.sql và migration WMS đã được áp dụng.';
    }
}

$flash = consumeFlashMessage();

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">

<?php if (hasRole(ROLE_PROCUREMENT, ROLE_MANAGER)): ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            <i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>
            Nhu cầu bổ sung nguyên liệu từ kế hoạch sản xuất
        </div>

        <div class="card-body">

            <p class="text-muted small">
                Số lượng thiếu được ghi nhận tại thời điểm lập kế hoạch.
                Cần kiểm tra lại tồn kho trước khi lập đơn mua.
            </p>

            <?php
            $planShortages = [];
            $shortageError = false;

            try {
                if (!$pdo instanceof PDO) {
                    throw new RuntimeException('Không kết nối CSDL.');
                }

                $planShortages = $pdo->query(
                    "SELECT pp.plan_code, pp.status,
                            p.sku, p.name, p.unit,
                            s.required_quantity,
                            s.available_quantity,
                            s.shortage_quantity,
                            pp.start_date
                     FROM production_plan_shortages s
                     JOIN production_plans pp
                        ON pp.id = s.production_plan_id
                     JOIN products p ON p.id = s.material_id
                     WHERE pp.status IN (
                        'PENDING_APPROVAL',
                        'PLANNED',
                        'IN_PROGRESS'
                     )
                     ORDER BY pp.start_date, pp.id, p.sku"
                )->fetchAll(PDO::FETCH_ASSOC);

            } catch (Throwable $e) {
                error_log($e->getMessage());
                $shortageError = true;
            }
            ?>

            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Kế hoạch</th>
                            <th>Nguyên liệu</th>
                            <th>Cần dùng</th>
                            <th>Khả dụng khi lập</th>
                            <th>Cần bổ sung</th>
                            <th>Ngày bắt đầu</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php foreach ($planShortages as $row): ?>
                        <tr>
                            <td><?= wmsEsc($row['plan_code']) ?></td>
                            <td>
                                <strong><?= wmsEsc($row['sku']) ?></strong>
                                <div><?= wmsEsc($row['name']) ?></div>
                            </td>
                            <td>
                                <?= number_format((float) $row['required_quantity'], 3, ',', '.') ?>
                                <?= wmsEsc($row['unit']) ?>
                            </td>
                            <td>
                                <?= number_format((float) $row['available_quantity'], 3, ',', '.') ?>
                            </td>
                            <td class="text-danger fw-bold">
                                <?= number_format((float) $row['shortage_quantity'], 3, ',', '.') ?>
                                <?= wmsEsc($row['unit']) ?>
                            </td>
                            <td><?= wmsEsc($row['start_date']) ?></td>
                            <td>
                                <?php if ($row['status'] === 'PENDING_APPROVAL'): ?>
                                    <span class="badge bg-warning text-dark">
                                        Chờ phê duyệt
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        Đã phê duyệt
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$planShortages): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                <?= $shortageError
                                    ? 'Không tải được nhu cầu bổ sung.'
                                    : 'Chưa có nhu cầu bổ sung nguyên liệu.' ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>
    </div>

<?php endif; ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">

                <i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i>

                Đơn mua hàng (PO)

            </h4>

            <p class="text-muted mb-0">

                Theo dõi đơn nguyên liệu; chỉ phiếu nhập được duyệt mới cập nhật tồn kho.

            </p>

        </div>

        <?php if ($canCreate): ?>

            <a href="#create-po" class="btn btn-primary">

                <i class="fa-solid fa-plus me-1"></i>

                Tạo PO

            </a>

        <?php endif; ?>

    </div>

    <?php if ($flash): ?>

        <div class="alert alert-<?= wmsEsc($flash['type']) ?>">

            <?= wmsEsc($flash['message']) ?>

        </div>

    <?php endif; ?>

    <?php if ($loadError): ?>

        <div class="alert alert-danger">

            <?= wmsEsc($loadError) ?>

        </div>

    <?php endif; ?>

    <?php if ($canManage): ?>

        <div class="alert alert-info">

            Khi hàng đến, Quản lý kho ghi nhận lô theo chứng từ giao hàng và gửi QA/QC kiểm định. Sau khi QC đạt, Quản lý
            kho chỉ định kho nhận; Thủ kho lập phiếu và Quản lý kho duyệt để cập nhật tồn.

        </div>

    <?php endif; ?>

    <div class="table-responsive bg-white border rounded shadow-sm mb-4">

        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">

                <tr>

                    <th>Mã PO</th>
                    <th>Nhà cung cấp</th>
                    <th>Ngày đặt</th>
                    <th>Hàng nhận / đặt</th>
                    <th>Tổng tiền</th>
                    <th>Người lập</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($orders as $order): ?>

                    <tr>

                        <td class="fw-semibold">

                            <?= wmsEsc($order['po_code']) ?>

                            <div class="small text-muted">

                                <?= (int) $order['line_count'] ?> dòng

                            </div>

                        </td>

                        <td>

                            <?= wmsEsc($order['supplier_name']) ?>

                        </td>

                        <td>

                            <?= wmsEsc(formatDate($order['order_date'])) ?>

                            <div class="small text-muted">

                                Dự kiến:

                                <?= wmsEsc(formatDate($order['expected_delivery'])) ?>

                            </div>

                        </td>

                        <td>

                            <?= wmsEsc($order['received_qty']) ?>

                            /

                            <?= wmsEsc($order['ordered_qty']) ?>

                        </td>

                        <td>

                            <?= wmsEsc(formatCurrency($order['total_amount'])) ?>

                        </td>

                        <td>

                            <?= wmsEsc($order['creator']) ?>

                        </td>

                        <td>

                            <span class="badge text-bg-<?= $order['status'] === 'COMPLETED'
                                ? 'success'
                                : (
                                    in_array(
                                        $order['status'],
                                        [
                                            'PENDING',
                                            'QC_INSPECTING',
                                            'APPROVED_FOR_RECEIPT'
                                        ],
                                        true
                                    )
                                    ? 'warning'
                                    : 'secondary'
                                ) ?>">

                                <?= wmsEsc($order['status']) ?>

                            </span>

                        </td>

                        <td class="text-nowrap">

                            <?php if (
                                $canManage
                                && $order['status'] === 'PENDING'
                            ): ?>

                                <details>

                                    <summary class="btn btn-sm btn-outline-primary">

                                        Ghi nhận lô / gửi QC

                                    </summary>

                                    <form method="post" class="border rounded p-2 mt-2 bg-light" style="min-width: 430px;">

                                        <?= csrfField() ?>

                                        <input type="hidden" name="po_id" value="<?= (int) $order['id'] ?>">

                                        <div class="small text-muted mb-2">

                                            Nhập thông tin lô và lượng giao theo chứng từ nhà cung cấp. Mỗi dòng PO tạo một yêu
                                            cầu QC.

                                        </div>

                                        <?php foreach (
                                            $poItemsByOrder[(int) $order['id']] ?? []
                                            as $poItem
                                        ): ?>

                                            <fieldset class="border rounded p-2 mb-2">

                                                <legend class="float-none w-auto px-1 fs-6 mb-1">

                                                    <?= wmsEsc(
                                                        $poItem['sku']
                                                        . ' · '
                                                        . $poItem['product_name']
                                                    ) ?>

                                                </legend>

                                                <div class="row g-2">

                                                    <div class="col-12">

                                                        <label class="form-label small mb-1">

                                                            Mã lô nhà cung cấp

                                                        </label>

                                                        <input class="form-control form-control-sm"
                                                            name="shipment_lots[<?= (int) $poItem['id'] ?>][lot_number]"
                                                            maxlength="100" required>

                                                    </div>

                                                    <div class="col-6">

                                                        <label class="form-label small mb-1">

                                                            Số lượng giao / còn phải nhận

                                                            (<?= wmsEsc($poItem['unit']) ?>)

                                                        </label>

                                                        <input class="form-control form-control-sm" type="number"
                                                            name="shipment_lots[<?= (int) $poItem['id'] ?>][delivered_qty]"
                                                            min="0.001" max="1000000000" step="0.001" value="<?= wmsEsc(
                                                                number_format(
                                                                    (float) $poItem['ordered_qty']
                                                                    - (float) $poItem['received_qty'],
                                                                    3,
                                                                    '.',
                                                                    ''
                                                                )
                                                            ) ?>" required>

                                                    </div>

                                                    <div class="col-3">

                                                        <label class="form-label small mb-1">

                                                            Ngày SX

                                                        </label>

                                                        <input class="form-control form-control-sm" type="date"
                                                            name="shipment_lots[<?= (int) $poItem['id'] ?>][mfg_date]"
                                                            max="<?= wmsEsc(date('Y-m-d')) ?>" required>

                                                    </div>

                                                    <div class="col-3">

                                                        <label class="form-label small mb-1">

                                                            Hạn dùng

                                                        </label>

                                                        <input class="form-control form-control-sm" type="date"
                                                            name="shipment_lots[<?= (int) $poItem['id'] ?>][expiry_date]" required>

                                                    </div>

                                                </div>

                                            </fieldset>

                                        <?php endforeach; ?>

                                        <button class="btn btn-sm btn-primary" name="action" value="start_qc">

                                            Tạo yêu cầu QC

                                        </button>

                                    </form>

                                </details>

                            <?php endif; ?>

                            <?php if (
                                $canManage
                                && $order['status'] === 'QC_INSPECTING'
                            ): ?>

                                <?php

                                $poInspections = array_values(
                                    array_filter(
                                        $inspections,
                                        static function ($inspection) use ($order) {

                                            return $inspection['reference_code']
                                                === $order['po_code'];
                                        }
                                    )
                                );

                                ?>

                                <?php if ($poInspections !== []): ?>

                                    <form method="post" class="d-flex gap-1 align-items-center mb-1">

                                        <?= csrfField() ?>

                                        <input type="hidden" name="po_id" value="<?= (int) $order['id'] ?>">

                                        <select class="form-select form-select-sm" name="inspection_ids[]" multiple size="2"
                                            required aria-label="Biên bản QC đạt của PO">

                                            <?php foreach (
                                                $poInspections as $inspection
                                            ): ?>

                                                <option value="<?= (int) $inspection['id'] ?>">

                                                    <?= wmsEsc($inspection['qc_code']) ?>

                                                    ·

                                                    <?= wmsEsc($inspection['result']) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <select class="form-select form-select-sm" name="warehouse_id" required>

                                            <option value="">

                                                Kho nguyên liệu

                                            </option>

                                            <?php foreach (
                                                $warehouses as $warehouse
                                            ): ?>

                                                <option value="<?= (int) $warehouse['id'] ?>">

                                                    <?= wmsEsc($warehouse['code']) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <button class="btn btn-sm btn-success text-nowrap" name="action" value="approve"
                                            onclick="return confirm('Chỉ định kho và tạo yêu cầu để Thủ kho lập phiếu nhập?')">

                                            Duyệt &amp; tạo yêu cầu nhập

                                        </button>

                                    </form>

                                    <div class="small text-muted">

                                        Giữ Ctrl để chọn tất cả biên bản QC đạt thuộc PO này.

                                    </div>

                                <?php else: ?>

                                    <div class="small text-muted">

                                        Chưa có biên bản QC đạt để chỉ định kho.

                                    </div>

                                <?php endif; ?>

                            <?php endif; ?>

                            <?php if (
                                $canManage
                                && in_array(
                                    $order['status'],
                                    ['PENDING', 'QC_INSPECTING'],
                                    true
                                )
                            ): ?>

                                <form method="post" class="d-inline"
                                    onsubmit="const r=prompt('Lý do từ chối PO:'); if(!r)return false; this.reason.value=r; return true;">

                                    <?= csrfField() ?>

                                    <input type="hidden" name="po_id" value="<?= (int) $order['id'] ?>">

                                    <input type="hidden" name="reason">

                                    <button class="btn btn-sm btn-outline-danger" name="action" value="reject">

                                        Từ chối

                                    </button>

                                </form>

                            <?php elseif (
                                $order['status'] === 'APPROVED_FOR_RECEIPT'
                            ): ?>

                                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/pages/receipts/?type=raw">

                                    Phiếu nhập

                                </a>

                            <?php elseif (
                                $order['status'] === 'COMPLETED'
                            ): ?>

                                <span class="text-muted small">

                                    Nhận đủ hàng

                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if ($orders === []): ?>

                    <tr>

                        <td colspan="8" class="text-center text-muted py-4">

                            Chưa có đơn mua hàng.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <?php if ($canCreate): ?>

        <div class="card border-0 shadow-sm mb-4" id="create-po">

            <div class="card-header bg-white fw-bold">

                Tạo đơn mua hàng

            </div>

            <div class="card-body">

                <form method="post">

                    <?= csrfField() ?>

                    <input type="hidden" name="action" value="create">

                    <div class="row g-3 mb-3">

                        <div class="col-md-4">

                            <label class="form-label">

                                Nhà cung cấp

                            </label>

                            <select class="form-select" name="supplier_id" required>

                                <option value="">

                                    Chọn nhà cung cấp

                                </option>

                                <?php foreach (
                                    $suppliers as $supplier
                                ): ?>

                                    <option value="<?= (int) $supplier['id'] ?>">

                                        <?= wmsEsc(
                                            $supplier['code']
                                            . ' · '
                                            . $supplier['name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-4">

                            <label class="form-label">

                                Ngày đặt

                            </label>

                            <input class="form-control" type="date" name="order_date" value="<?= wmsEsc(date('Y-m-d')) ?>"
                                required>

                        </div>

                        <div class="col-md-4">

                            <label class="form-label">

                                Ngày giao dự kiến

                            </label>

                            <input class="form-control" type="date" name="expected_delivery">

                        </div>

                        <?php for ($i = 0; $i < 5; $i++): ?>

                            <div class="col-lg-5">

                                <label class="form-label">

                                    Nguyên liệu <?= $i + 1 ?>

                                    <?= $i === 0 ? ' *' : '' ?>

                                </label>

                                <select class="form-select" name="product_id[]" <?= $i === 0 ? 'required' : '' ?>>

                                    <option value="">

                                        —

                                    </option>

                                    <?php foreach (
                                        $products as $product
                                    ): ?>

                                        <option value="<?= (int) $product['id'] ?>">

                                            <?= wmsEsc(
                                                $product['sku']
                                                . ' · '
                                                . $product['name']
                                            ) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-lg-3">

                                <label class="form-label">

                                    Số lượng

                                </label>

                                <input class="form-control" type="number" min="0.001" step="0.001" name="quantity[]">

                            </div>

                            <div class="col-lg-4">

                                <label class="form-label">

                                    Đơn giá

                                </label>

                                <input class="form-control" type="number" min="0" step="0.01" name="unit_price[]">

                            </div>

                        <?php endfor; ?>

                        <div class="col-12">

                            <label class="form-label">

                                Ghi chú

                            </label>

                            <textarea class="form-control" name="notes" rows="2" maxlength="2000"></textarea>

                        </div>

                    </div>

                    <button class="btn btn-primary">

                        Lưu PO

                    </button>

                </form>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>