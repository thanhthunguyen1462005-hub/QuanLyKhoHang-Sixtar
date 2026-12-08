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
                ['approve_po', 'start_qc', 'approve', 'reject'],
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

            /* WMS_PO_APPROVAL_V1 */
            if ($action === 'approve_po') {

                if (!$canManage || $po['status'] !== 'PENDING') {
                    throw new DomainException(
                        'Chỉ Quản lý kho được duyệt PO đang chờ phê duyệt.'
                    );
                }

                $pdo->prepare(
                    "UPDATE purchase_orders
                     SET status = 'APPROVED'
                     WHERE id = :id
                       AND status = 'PENDING'"
                )->execute(['id' => $poId]);

                logStatusHistory(
                    $pdo,
                    'PURCHASE_ORDER',
                    $po['po_code'],
                    'PENDING',
                    'APPROVED',
                    'Kho'
                );

                logAudit(
                    $pdo,
                    'APPROVE_PO',
                    'PURCHASE_ORDER',
                    (string) $poId,
                    ['code' => $po['po_code']]
                );

                $flashText =
                    'Đã duyệt PO. Chờ nhà cung cấp giao hàng.';

            } elseif ($action === 'start_qc') {

                if (
                    !$canManage
                    || $po['status'] !== 'APPROVED'
                ) {
                    throw new DomainException(
                        'PO phải được phê duyệt trước khi gửi yêu cầu kiểm định.'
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

                    /* WMS_ACTUAL_DELIVERY_V1 */
                    $deliveryInput = trim(
                        (string) ($lotInput['delivered_qty'] ?? '')
                    );

                    $deliveredQuantity =
                        preg_match('/^\d+(?:\.\d{1,3})?$/D', $deliveryInput)
                        && (float) $deliveryInput > 0
                        && (float) $deliveryInput <= 1000000000
                        ? (float) $deliveryInput
                        : null;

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
                    ) {
                        throw new DomainException(
                            'Kiểm tra mã lô, ngày sản xuất, hạn sử dụng và số lượng giao của '
                            . $item['sku']
                            . '. Số lượng giao phải lớn hơn 0.'
                        );
                    }

                    if ($deliveredQuantity > $remainingQuantity + 0.0005) {
                        throw new DomainException(
                            'Số lượng giao của ' . $item['sku']
                            . ' vượt quá số lượng đặt mua còn lại ('
                            . number_format($remainingQuantity, 0, '.', '') . ').'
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
                       AND status = 'APPROVED'"
                )->execute([
                            'id' => $poId
                        ]);

                logStatusHistory(
                    $pdo,
                    'PURCHASE_ORDER',
                    $po['po_code'],
                    'APPROVED',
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
                        ['PENDING', 'APPROVED', 'QC_INSPECTING'],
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

                $autoQc = $pdo->prepare(
                    "SELECT DISTINCT q.id
                     FROM qc_inspections q
                     JOIN raw_material_qc_lot_details d
                       ON d.qc_inspection_id = q.id
                     JOIN product_lots l ON l.id = d.lot_id
                     JOIN po_items pi
                       ON pi.product_id = l.product_id
                     WHERE pi.po_id = ?
                       AND q.reference_code = ?
                       AND q.inspection_type = 'INCOMING_MATERIAL'
                       AND q.approval_status = 'APPROVED'
                       AND q.result IN ('PASSED', 'PARTIAL')
                       AND d.qc_result IN ('PASSED', 'PARTIAL')
                       AND d.passed_qty > 0
                       AND l.qc_status = 'PASSED'
                       AND NOT EXISTS (
                           SELECT 1
                           FROM raw_material_inbound_requests r
                           WHERE r.qc_inspection_id = q.id
                       )"
                );

                $autoQc->execute([$poId, $po['po_code']]);

                $submittedInspectionIds =
                    $autoQc->fetchAll(PDO::FETCH_COLUMN);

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
                        'Cần có biên bản QC đạt chưa nhập và chọn kho nguyên liệu.'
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

                    /* WMS_QC_PARTIAL_APPROVAL */
                    if ($passedQty < 0 || $rejectedQty < 0) {
                        throw new DomainException(
                            'Số lượng kiểm định không hợp lệ.'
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
                    . '. Tồn kho tăng ngay khi nhân viên lập phiếu nhập thành công.';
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
                COALESCE(SUM(pi.received_qty), 0) AS received_qty,
                (
                    SELECT COUNT(*)
                    FROM qc_requests qr
                    WHERE qr.request_type = \'INCOMING_MATERIAL\'
                      AND qr.reference_code = po.po_code
                      AND qr.status = \'PENDING\'
                ) AS pending_qc_count,
                (
                    SELECT COUNT(*)
                    FROM qc_inspections qi
                    WHERE qi.inspection_type = \'INCOMING_MATERIAL\'
                      AND qi.reference_code = po.po_code
                      AND qi.approval_status = \'APPROVED\'
                      AND qi.result = \'REJECTED\'
                ) AS rejected_qc_count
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
                q.result,
                (
                    SELECT COALESCE(SUM(d.passed_qty), 0)
                    FROM raw_material_qc_lot_details d
                    JOIN product_lots l ON l.id = d.lot_id
                    WHERE d.qc_inspection_id = q.id
                      AND d.qc_result IN ('PASSED', 'PARTIAL')
                      AND l.qc_status = 'PASSED'
                ) AS passed_qty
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

<?php
$buyNeeds = [];
$allocationAlerts = [];
$buyError = false;

$fmtNeed = static function ($n) {
    return number_format((float)$n, 0, '.', '');
};

try {
    $pdo->beginTransaction();

    $materials = $pdo->query("
        SELECT id, sku, name, unit, min_stock
        FROM products
        WHERE type = 'RAW_MATERIAL'
          AND status = 'ACTIVE'
        ORDER BY sku
    ")->fetchAll(PDO::FETCH_ASSOC);

    $stock = [];
    $stockByWarehouse = [];

    $rows = $pdo->query("
        SELECT i.product_id, i.warehouse_id,
               SUM(GREATEST(0,
                   i.quantity - i.reserved_quantity
               )) AS qty
        FROM inventory i
        JOIN warehouses w ON w.id = i.warehouse_id
        JOIN warehouse_locations wl
          ON wl.id = i.location_id
         AND wl.warehouse_id = i.warehouse_id
        JOIN product_lots l
          ON l.id = i.lot_id
         AND l.product_id = i.product_id
        WHERE w.type = 'RAW_MATERIAL'
          AND w.status = 'ACTIVE'
          AND w.is_audit_locked = 0
          AND wl.status = 1
          AND l.qc_status = 'PASSED'
          AND l.expiry_date >= CURDATE()
        GROUP BY i.product_id, i.warehouse_id
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $pid = (int)$r['product_id'];
        $wid = (int)$r['warehouse_id'];
        $qty = (float)$r['qty'];

        $stock[$pid] = ($stock[$pid] ?? 0) + $qty;
        $stockByWarehouse[$wid][$pid] = $qty;
    }

    // Nhu cau san xuat theo BOM.
    $planDemand = [];
    $planDates = [];

    $rows = $pdo->query("
        SELECT pp.id AS plan_id,
               pp.start_date,
               b.material_id,
               pp.planned_quantity *
               b.quantity_per_unit AS qty
        FROM production_plans pp
        JOIN production_bom b
          ON b.product_id = pp.product_id
        WHERE pp.status IN ('PLANNED','IN_PROGRESS')
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $plan = (int)$r['plan_id'];
        $pid = (int)$r['material_id'];

        $planDemand[$plan][$pid] = (float)$r['qty'];
        $planDates[$plan] = $r['start_date'];
    }

    // Tru nguyen lieu da xuat thuc te.
    $issued = [];

    $rows = $pdo->query("
        SELECT mr.production_plan_id,
               mr.id AS request_id,
               sii.product_id,
               SUM(sii.actual_quantity) AS qty
        FROM stock_issues si
        JOIN stock_issue_items sii
          ON sii.stock_issue_id = si.id
        JOIN material_requests mr
          ON mr.request_code = si.reference_doc
        WHERE si.status = 'ISSUED'
          AND si.issue_type = 'TO_WORKSHOP'
          AND si.defective_return_id IS NULL
        GROUP BY mr.production_plan_id,
                 mr.id, sii.product_id
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $plan = (int)$r['production_plan_id'];
        $pid = (int)$r['product_id'];
        $rid = (int)$r['request_id'];
        $qty = (float)$r['qty'];

        $issued[$rid][$pid] = $qty;

        if (isset($planDemand[$plan][$pid])) {
            $planDemand[$plan][$pid] = max(
                0,
                $planDemand[$plan][$pid] - $qty
            );
        }
    }

    // Yeu cau xuat chua hoan thanh.
    $requestDemand = [];
    $requestDates = [];
    $requests = [];

    $rows = $pdo->query("
        SELECT mr.id, mr.request_code,
               mr.production_plan_id,
               mr.approved_warehouse_id,
               mr.needed_date, mr.status,
               mri.material_id,
               mri.requested_quantity,
               w.code AS warehouse_code,
               p.sku, p.name, p.unit
        FROM material_requests mr
        JOIN material_request_items mri
          ON mri.request_id = mr.id
        JOIN products p
          ON p.id = mri.material_id
        LEFT JOIN warehouses w
          ON w.id = mr.approved_warehouse_id
        WHERE mr.status IN ('PENDING','APPROVED')
        ORDER BY COALESCE(mr.needed_date,'9999-12-31'),
                 mr.approved_at, mr.id
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $rid = (int)$r['id'];
        $pid = (int)$r['material_id'];
        $plan = (int)$r['production_plan_id'];

        $remaining = max(
            0,
            (float)$r['requested_quantity']
            - ($issued[$rid][$pid] ?? 0)
        );

        if ($remaining <= 0.0005) {
            continue;
        }

        $requestDemand[$plan][$pid] =
            ($requestDemand[$plan][$pid] ?? 0)
            + $remaining;

        if (!empty($r['needed_date'])) {
            $requestDates[$pid][] = $r['needed_date'];
        }

        $r['remaining'] = $remaining;
        $requests[] = $r;
    }

    // Gop theo ke hoach de tranh tinh trung BOM
    // va yeu cau xuat cua cung ke hoach.
    $demand = [];
    $planTotals = [];
    $requestTotals = [];
    $dates = $requestDates;

    $planIds = array_unique(array_merge(
        array_keys($planDemand),
        array_keys($requestDemand)
    ));

    foreach ($planIds as $plan) {
        $pids = array_unique(array_merge(
            array_keys($planDemand[$plan] ?? []),
            array_keys($requestDemand[$plan] ?? [])
        ));

        foreach ($pids as $pid) {
            $pq = $planDemand[$plan][$pid] ?? 0;
            $rq = $requestDemand[$plan][$pid] ?? 0;

            $demand[$pid] =
                ($demand[$pid] ?? 0) + max($pq, $rq);

            $planTotals[$pid] =
                ($planTotals[$pid] ?? 0) + $pq;

            $requestTotals[$pid] =
                ($requestTotals[$pid] ?? 0) + $rq;

            if ($pq > 0 && isset($planDates[$plan])) {
                $dates[$pid][] = $planDates[$plan];
            }
        }
    }

    // PO dang cho giao hoac dang xu ly nhap.
    // Tru luong da nhap va luong QC khong dat.
    $incoming = [];
    $lateIncoming = [];

    $rows = $pdo->query("
        SELECT po.id, po.po_code,
               po.expected_delivery,
               pi.product_id,
               SUM(pi.ordered_qty - pi.received_qty)
               AS remaining
        FROM purchase_orders po
        JOIN po_items pi ON pi.po_id = po.id
        WHERE po.status IN (
            'PENDING', 'APPROVED',
            'QC_INSPECTING',
            'APPROVED_FOR_RECEIPT'
        )
        GROUP BY po.id, po.po_code,
                 po.expected_delivery, pi.product_id
    ")->fetchAll(PDO::FETCH_ASSOC);

    $rejected = [];

    $qcRows = $pdo->query("
        SELECT q.reference_code, l.product_id,
               SUM(qd.rejected_qty) AS qty
        FROM qc_inspections q
        JOIN raw_material_qc_lot_details qd
          ON qd.qc_inspection_id = q.id
        JOIN product_lots l ON l.id = qd.lot_id
        WHERE q.inspection_type = 'INCOMING_MATERIAL'
          AND q.approval_status = 'APPROVED'
          AND q.result IN ('PARTIAL','REJECTED')
        GROUP BY q.reference_code, l.product_id
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($qcRows as $r) {
        $rejected[$r['reference_code']]
                 [(int)$r['product_id']] = (float)$r['qty'];
    }

    foreach ($rows as $r) {
        $pid = (int)$r['product_id'];

        $qty = max(
            0,
            (float)$r['remaining']
            - ($rejected[$r['po_code']][$pid] ?? 0)
        );

        $incoming[$pid] =
            ($incoming[$pid] ?? 0) + $qty;

        $deadline = !empty($dates[$pid])
            ? min($dates[$pid])
            : null;

        if ($deadline !== null &&
            (
                empty($r['expected_delivery'])
                || $r['expected_delivery'] >= $deadline
                || $r['expected_delivery'] < date('Y-m-d')
            )
        ) {
            $lateIncoming[$pid] =
                ($lateIncoming[$pid] ?? 0) + $qty;
        }
    }

    // Canh bao dieu phoi theo ngay can nguyen lieu.
    $freeStock = $stockByWarehouse;

    foreach ($requests as $r) {
        $pid = (int)$r['material_id'];
        $wid = (int)$r['approved_warehouse_id'];
        $need = $r['remaining'];

        $local = $freeStock[$wid][$pid] ?? 0;
        $total = 0;

        foreach ($freeStock as $warehouseStock) {
            $total += $warehouseStock[$pid] ?? 0;
        }

        if ($r['status'] === 'APPROVED'
            && $wid > 0
            && $local + 0.0005 < $need
        ) {
            $r['local_available'] = $local;
            $r['total_available'] = $total;
            $r['can_reallocate'] =
                $total + 0.0005 >= $need;

            $allocationAlerts[] = $r;
        }

        $left = $need;

        if ($wid > 0) {
            $take = min($left, $local);
            $freeStock[$wid][$pid] = $local - $take;
            $left -= $take;
        }

        foreach ($freeStock as $otherWid => &$ws) {
            if ($left <= 0.0005) {
                break;
            }

            if ($otherWid === $wid) {
                continue;
            }

            $take = min($left, $ws[$pid] ?? 0);
            $ws[$pid] = ($ws[$pid] ?? 0) - $take;
            $left -= $take;
        }

        unset($ws);
    }

    // Tinh nhu cau mua, duy tri muc Min sau cap phat.
    foreach ($materials as $m) {
        $pid = (int)$m['id'];
        $available = $stock[$pid] ?? 0;
        $required = $demand[$pid] ?? 0;
        $minimum = (float)$m['min_stock'];
        $ordered = $incoming[$pid] ?? 0;

        $gross = max(
            0,
            $required + $minimum - $available
        );

        $buy = ceil(
            max(0, $gross - $ordered) * 1000
        ) / 1000;

        $late = $lateIncoming[$pid] ?? 0;

        if ($gross <= 0.0005) {
            continue;
        }

        $sources = [];

        if (($planTotals[$pid] ?? 0) > 0
            && $required > $available
        ) {
            $sources[] = 'Kế hoạch sản xuất';
        }

        if ($available - $required < $minimum) {
            $sources[] = 'Bổ sung mức Min';
        }

        if (($requestTotals[$pid] ?? 0) > 0
            && $required > $available
        ) {
            $sources[] = 'Yêu cầu xuất nguyên liệu';
        }

        $m['available'] = $available;
        $m['required'] = $required;
        $m['incoming'] = $ordered;
        $m['buy'] = $buy;
        $m['late'] = $late;
        $m['sources'] = implode(' / ', $sources);
        $m['needed_date'] = !empty($dates[$pid])
            ? min($dates[$pid])
            : '';

        $buyNeeds[] = $m;
    }

    usort($buyNeeds, static function ($a, $b) {
        return strcmp(
            $a['needed_date'] ?: '9999-12-31',
            $b['needed_date'] ?: '9999-12-31'
        );
    });

    $pdo->commit();

} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('WMS procurement: ' . $e->getMessage());
    $buyError = true;
    $buyNeeds = [];
    $allocationAlerts = [];
}
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">
        Nhu cầu mua nguyên liệu
    </div>

    <div class="card-body">
        <p class="small text-muted">
            Tổng hợp nhu cầu sản xuất, yêu cầu xuất và
            mức tồn tối thiểu. Đã đối chiếu PO chưa nhập.
        </p>

        <?php if ($buyError): ?>
            <div class="alert alert-danger">
                Không tính được nhu cầu mua hàng.
                Vui lòng kiểm tra nhật ký hệ thống.
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nguyên liệu</th>
                        <th>Nguồn nhu cầu</th>
                        <th>Tồn khả dụng</th>
                        <th>Cần dùng</th>
                        <th>Min</th>
                        <th>Đang mua</th>
                        <th>Đề xuất mua</th>
                        <th>Ngày cần</th>
                        <th>Cảnh báo</th>
                        <?php if ($canCreate): ?>
                            <th>Thao tác</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($buyNeeds as $m): ?>
                    <tr>
                        <td>
                            <strong><?= wmsEsc($m['sku']) ?></strong>
                            <div><?= wmsEsc($m['name']) ?></div>
                            <small><?= wmsEsc($m['unit']) ?></small>
                        </td>
                        <td><?= wmsEsc($m['sources']) ?></td>
                        <td><?= $fmtNeed($m['available']) ?></td>
                        <td><?= $fmtNeed($m['required']) ?></td>
                        <td><?= $fmtNeed($m['min_stock']) ?></td>
                        <td><?= $fmtNeed($m['incoming']) ?></td>
                        <td class="text-danger fw-bold">
                            <?= $fmtNeed($m['buy']) ?>
                        </td>
                        <td><?= wmsEsc($m['needed_date'] ?: '-') ?></td>
                        <td>
                            <?php if ($m['late'] > 0.0005): ?>
                                <span class="text-danger">
                                    PO có nguy cơ không kịp ngày cần
                                </span>
                            <?php elseif ($m['buy'] > 0.0005): ?>
                                <span class="text-warning">
                                    Cần mua bổ sung
                                </span>
                            <?php else: ?>
                                <span class="text-success">
                                    Đã có PO đáp ứng số lượng
                                </span>
                            <?php endif; ?>
                        </td>
                        <?php if ($canCreate): ?>
                            <td>
                                <?php if ($m['buy'] > 0.0005): ?>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-buy-product="<?= (int)$m['id'] ?>"
                                        data-buy-qty="<?= number_format($m['buy'],3,'.','') ?>">
                                        Lập PO
                                    </button>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$buyNeeds && !$buyError): ?>
                    <tr>
                        <td colspan="10" class="text-center text-muted">
                            Không có nhu cầu mua bổ sung.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canManage && $allocationAlerts): ?>
<div class="card border-warning mb-4">
    <div class="card-header fw-bold">
        Cảnh báo thiếu nguyên liệu cần điều phối
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead>
                <tr>
                    <th>Yêu cầu</th>
                    <th>Nguyên liệu</th>
                    <th>Kho chỉ định</th>
                    <th>Cần lấy</th>
                    <th>Khả dụng tại kho</th>
                    <th>Khả dụng các kho</th>
                    <th>Ngày cần</th>
                    <th>Hướng xử lý</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allocationAlerts as $r): ?>
                <tr>
                    <td><?= wmsEsc($r['request_code']) ?></td>
                    <td><?= wmsEsc($r['sku']) ?></td>
                    <td><?= wmsEsc($r['warehouse_code'] ?? '') ?></td>
                    <td><?= $fmtNeed($r['remaining']) ?></td>
                    <td><?= $fmtNeed($r['local_available']) ?></td>
                    <td><?= $fmtNeed($r['total_available']) ?></td>
                    <td><?= wmsEsc($r['needed_date'] ?? '') ?></td>
                    <td>
                        <?php if ($r['can_reallocate']): ?>
                            <a class="btn btn-sm btn-outline-primary"
                               href="<?= BASE_URL ?>/pages/material_requests/">
                                Điều phối lại
                            </a>
                        <?php else: ?>
                            <span class="text-danger">
                                Thiếu toàn hệ thống - cần mua
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('click', function(e) {
    const button = e.target.closest('[data-buy-product]');
    if (!button) return;

    const form = document.querySelector('#create-po form');
    if (!form) return;

    const products = form.querySelectorAll('[name="product_id[]"]');
    const quantities = form.querySelectorAll('[name="quantity[]"]');

    let index = Array.from(products).findIndex(
        x => x.value === button.dataset.buyProduct
    );

    if (index < 0) {
        index = Array.from(products).findIndex(x => !x.value);
    }

    if (index < 0) {
        alert('Đơn mua đã hết dòng trống.');
        return;
    }

    products[index].value = button.dataset.buyProduct;
    quantities[index].value = button.dataset.buyQty;

    form.scrollIntoView({behavior: 'smooth'});
});
</script>

<?php endif; ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">

                <i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i>

                Đơn mua hàng (PO)

            </h4>

            <p class="text-muted mb-0">

                Theo dõi đơn nguyên liệu và số lượng thực nhập.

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
            kho chỉ định kho nhận; Nhân viên kho lập phiếu nhập thành công, hệ thống cập nhật tồn kho ngay.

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
                                            'PENDING', 'APPROVED',
                                            'QC_INSPECTING',
                                            'APPROVED_FOR_RECEIPT'
                                        ],
                                        true
                                    )
                                    ? 'warning'
                                    : 'secondary'
                                ) ?>">

                                <?= wmsEsc([
    'PENDING' => 'Chờ phê duyệt',
    'APPROVED' => 'Đã duyệt',
    'QC_INSPECTING' => 'Đang kiểm định',
    'APPROVED_FOR_RECEIPT' => 'Chờ nhập kho',
    'COMPLETED' => 'Hoàn thành',
    'CANCELLED' => 'Đã hủy'
][$order['status']] ?? $order['status']) ?>

                            </span>

                        </td>

                        <td class="text-nowrap">

                            <?php if (
    $canManage && $order['status'] === 'PENDING'
): ?>

    <form method="post" class="d-inline"
          onsubmit="return confirm('Phê duyệt đơn mua hàng này?');">

        <?= csrfField() ?>

        <input type="hidden" name="po_id"
               value="<?= (int) $order['id'] ?>">

        <button type="submit"
                class="btn btn-sm btn-success"
                name="action" value="approve_po">
            Duyệt PO
        </button>

    </form>

<?php elseif (
    $canManage && $order['status'] === 'APPROVED'
): ?>

    <details>

                                    <summary class="btn btn-sm btn-outline-primary">

                                        Ghi nhận hàng đến / gửi QC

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

                                                            Số lượng thực tế giao

                                                            (<?= wmsEsc($poItem['unit']) ?>)

                                                        </label>

                                                        <input class="form-control form-control-sm" type="number"
                                                            name="shipment_lots[<?= (int) $poItem['id'] ?>][delivered_qty]"
                                                            min="0.001" max="1000000000" step="0.001" placeholder="Nhập số lượng thực tế giao" required>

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

                                        <!-- WMS_QC_AUTO_LIST_V1 -->
<div class="border rounded bg-light p-2">
    <?php foreach ($poInspections as $inspection): ?>

        <div class="small text-success mb-1">
            <?= wmsEsc($inspection['qc_code']) ?>
            -
            <?= wmsEsc(number_format((float) $inspection['passed_qty'], 0, '.', '')) ?>
            (Đạt)
        </div>

    <?php endforeach; ?>
</div>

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

                                    

                                <?php elseif ((int) ($order['pending_qc_count'] ?? 0) === 0 && (int) ($order['rejected_qc_count'] ?? 0) > 0): ?>

                                    <div class="small text-danger mb-1">

                                        Tất cả lô đã được QA/QC đánh giá KHÔNG ĐẠT — bấm Từ chối để hủy PO.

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
                                    ['PENDING', 'APPROVED', 'QC_INSPECTING'],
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

                                <?php if (canAccessPage('receipts_raw')): ?>

                                    <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/pages/receipts/?type=raw">

                                        Phiếu nhập

                                    </a>

                                <?php else: ?>

                                    <span class="text-muted small">Đã chỉ định kho</span>

                                <?php endif; ?>

                            <?php elseif (
                                $order['status'] === 'COMPLETED'
                            ): ?>

                                <span class="text-muted small">

                                    Hoàn thành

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

                        <?php for ($i = 0; $i < 10; $i++): ?>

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

                                <input class="form-control" type="number" min="1" step="1" name="quantity[]">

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

<!-- WMS_PO_SYNC_V2 -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const create = document.getElementById('create-po');
    if (!create) return;

    const form = create.querySelector('form');
    if (!form) return;

    const demand = Array.from(
        document.querySelectorAll('.card')
    ).find(c => {
        const h = c.querySelector('.card-header');
        return h && h.textContent.includes(
            'Nhu cầu mua nguyên liệu'
        );
    });

    if (!demand) return;

    demand.after(create);

    const table = demand.querySelector('table');
    if (!table) return;

    const products = Array.from(
        form.querySelectorAll('[name="product_id[]"]')
    );

    const quantities = Array.from(
        form.querySelectorAll('[name="quantity[]"]')
    );

    const prices = Array.from(
        form.querySelectorAll('[name="unit_price[]"]')
    );

    const entries = [];
    const rows = [];

    function format(n) {
        return String(Math.ceil(n));
    }

    function parseNumber(value) {
        return Number(
            value.trim()
                .replace(/\./g, '')
                .replace(',', '.')
                .replace(/\s/g, '')
        );
    }

    const headers = Array.from(
        table.querySelectorAll('thead th')
    );

    const buyIndex = headers.findIndex(
        h => h.textContent.trim() === 'Đề xuất mua'
    );

    if (buyIndex < 0) return;

    table.querySelectorAll('tbody tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');
        if (cells.length <= buyIndex) return;

        const text = cells[0].textContent.trim();

        const option = Array.from(products[0].options)
            .find(o => {
                if (!o.value) return false;
                const sku = o.textContent.split('·')[0].trim();
                return sku && text.startsWith(sku);
            });

        const qty = Math.ceil(
            parseNumber(cells[buyIndex].textContent)
        );

        if (!option || !Number.isFinite(qty) || qty <= 0) {
            return;
        }

        const check = document.createElement('input');
        check.type = 'checkbox';
        check.className = 'form-check-input me-2';
        check.setAttribute('aria-label', 'Chọn nguyên liệu');

        cells[0].prepend(check);

        entries.push({
            id: option.value,
            qty: qty,
            check: check,
            tr: tr
        });
    });

    const toolbar = document.createElement('div');
    toolbar.className = 'd-flex gap-2 flex-wrap mb-3';

    toolbar.innerHTML = `
        <button type="button"
            class="btn btn-outline-secondary btn-sm"
            data-select-all>Chọn tất cả</button>
        <button type="button"
            class="btn btn-primary btn-sm"
            data-create-selected>Lập PO đã chọn</button>
        <button type="button"
            class="btn btn-outline-secondary btn-sm"
            data-clear-selected>Bỏ chọn</button>
    `;

    table.parentNode.insertBefore(toolbar, table);

    const advice = document.createElement('div');
    advice.className = 'alert alert-info mb-3';
    advice.textContent =
        'Chọn nguyên liệu cần mua ở bảng trên. ' +
        'Chỉ gom nguyên liệu cùng nhà cung cấp vào một PO.';

    form.prepend(advice);

    products.forEach((select, i) => {
        const productCol = select.closest('.col-lg-5');
        const quantityCol = quantities[i].closest('.col-lg-3');
        const priceCol = prices[i].closest('.col-lg-4');

        if (!productCol || !quantityCol || !priceCol) return;

        const row = document.createElement('div');
        row.className = 'col-12';

        const inner = document.createElement('div');
        inner.className = 'row g-3 align-items-end';

        productCol.before(row);
        row.appendChild(inner);

        productCol.className = 'col-lg-4';
        quantityCol.className = 'col-lg-2';
        priceCol.className = 'col-lg-2';

        const suggestion = document.createElement('div');
        suggestion.className = 'col-lg-3';
        suggestion.innerHTML = `
            <label class="form-label">Đề xuất mua</label>
            <input class="form-control"
                type="text" readonly value="—">
        `;

        const removeCol = document.createElement('div');
        removeCol.className = 'col-lg-1';

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-outline-danger w-100';
        remove.textContent = 'Xóa';

        removeCol.appendChild(remove);

        inner.append(
            productCol,
            suggestion,
            quantityCol,
            priceCol,
            removeCol
        );

        select.required = false;

        function refresh() {
            const entry = entries.find(
                e => e.id === select.value
            );

            suggestion.querySelector('input').value =
                entry ? format(entry.qty) : '—';
        }

        function show(visible) {
            row.hidden = !visible;
            row.style.display = visible ? '' : 'none';
            select.disabled = !visible;
            quantities[i].disabled = !visible;
            prices[i].disabled = !visible;
        }

        function clear() {
            select.value = '';
            quantities[i].value = '';
            prices[i].value = '';
            refresh();
        }

        select.addEventListener('change', refresh);

        remove.addEventListener('click', () => {
            clear();
            show(false);

            if (!rows.some(r => !r.row.hidden)) {
                rows[0].show(true);
            }
        });

        rows.push({
            row, select,
            qty: quantities[i],
            price: prices[i],
            show, clear, refresh
        });

        show(i === 0 || !!select.value);
        refresh();
    });

    const add = document.createElement('button');
    add.type = 'button';
    add.className = 'btn btn-outline-primary mb-3 me-2';
    add.textContent = '+ Thêm nguyên liệu';

    const save = form.querySelector('button:not([type])');
    if (save) save.before(add);
    else form.appendChild(add);

    add.addEventListener('click', () => {
        const free = rows.find(r => r.row.hidden);

        if (!free) {
            alert('Một PO tối đa 10 dòng nguyên liệu.');
            return;
        }

        free.show(true);
        free.select.focus();
    });

    function fill(selected) {
        if (!selected.length) {
            alert('Chưa chọn nguyên liệu.');
            return;
        }

        const missing = selected.filter(e =>
            !rows.some(r => r.select.value === e.id)
        );

        const freeCount = rows.filter(
            r => !r.select.value
        ).length;

        if (missing.length > freeCount) {
            alert('Một PO tối đa 10 dòng nguyên liệu.');
            return;
        }

        selected.forEach(entry => {
            const r = rows.find(
                x => x.select.value === entry.id
            ) || rows.find(x => !x.select.value);

            if (!r) return;

            r.show(true);

            if (!r.select.value) {
                r.select.value = entry.id;
                r.qty.value = String(entry.qty);
            }

            r.refresh();
        });

        create.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    toolbar.querySelector('[data-select-all]')
        .addEventListener('click', () => {
            entries.forEach(e => e.check.checked = true);
        });

    toolbar.querySelector('[data-clear-selected]')
        .addEventListener('click', () => {
            entries.forEach(e => e.check.checked = false);
        });

    toolbar.querySelector('[data-create-selected]')
        .addEventListener('click', () => {
            fill(entries.filter(e => e.check.checked));
        });

    entries.forEach(entry => {
        entry.tr.addEventListener('click', event => {
            const button = event.target.closest('button, a');

            if (!button ||
                !button.textContent.includes('Lập PO')) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            entry.check.checked = true;
            fill([entry]);
        }, true);
    });

    form.addEventListener('submit', event => {
        const selected = rows.filter(
            r => !r.row.hidden && r.select.value
        );

        if (!selected.length) {
            event.preventDefault();
            alert('Chọn ít nhất một nguyên liệu.');
            return;
        }

        const ids = selected.map(r => r.select.value);

        if (new Set(ids).size !== ids.length) {
            event.preventDefault();
            alert('Nguyên liệu bị trùng trong PO.');
        }
    });
});
</script>

<!-- WMS_PO_SYNC_V3 -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const create = document.getElementById('create-po');
    if (!create) return;

    const form = create.querySelector('form');
    if (!form) return;

    // Sua nut Tao PO.
    document.querySelectorAll('a[href="#create-po"]')
        .forEach(button => {
            button.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopImmediatePropagation();

                create.hidden = false;
                create.style.display = '';

                create.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });

                const supplier = form.querySelector(
                    '[name="supplier_id"]'
                );

                if (supplier) {
                    supplier.focus({preventScroll: true});
                }
            }, true);
        });

    const demand = Array.from(
        document.querySelectorAll('.card')
    ).find(card => {
        const header = card.querySelector('.card-header');
        return header && header.textContent.includes(
            'Nhu cầu mua nguyên liệu'
        );
    });

    if (!demand) return;

    const table = demand.querySelector('table');
    if (!table) return;

    const headers = Array.from(
        table.querySelectorAll('thead th')
    );

    const buyIndex = headers.findIndex(
        h => h.textContent.trim() === 'Đề xuất mua'
    );

    const warningIndex = headers.findIndex(
        h => h.textContent.trim() === 'Cảnh báo'
    );

    if (buyIndex < 0) return;

    const lateRows = [];
    let remaining = 0;

    function parseQty(value) {
        return Number(
            value.trim()
                .replace(/\./g, '')
                .replace(',', '.')
                .replace(/\s/g, '')
        );
    }

    table.querySelectorAll('tbody tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');

        if (cells.length <= buyIndex) return;

        const buy = parseQty(
            cells[buyIndex].textContent
        );

        if (!Number.isFinite(buy)) return;

        if (buy <= 0) {
            const warning = warningIndex >= 0
                ? cells[warningIndex].textContent.trim()
                : '';

            if (warning.includes('không kịp')) {
                lateRows.push({
                    material: cells[0].textContent.trim(),
                    warning: warning
                });
            }

            tr.remove();
        } else {
            remaining++;
        }
    });

    if (remaining === 0) {
        const body = table.querySelector('tbody');
        body.replaceChildren();

        const tr = document.createElement('tr');
        const td = document.createElement('td');

        td.colSpan = headers.length;
        td.className = 'text-center text-success py-3';
        td.textContent = 'Không có nhu cầu mua bổ sung.';

        tr.appendChild(td);
        body.appendChild(tr);

        demand.querySelectorAll(
            '[data-select-all], ' +
            '[data-create-selected], ' +
            '[data-clear-selected]'
        ).forEach(button => button.disabled = true);
    }

    // Tach canh bao PO giao tre khoi bang nhu cau mua.
    if (lateRows.length) {
        const card = document.createElement('div');
        card.className = 'card border-0 shadow-sm mb-4';

        const header = document.createElement('div');
        header.className = 'card-header fw-bold';
        header.textContent = 'Cảnh báo tiến độ mua hàng';

        const body = document.createElement('div');
        body.className = 'card-body';

        lateRows.forEach(item => {
            const line = document.createElement('div');
            line.className = 'text-danger mb-2';

            line.textContent =
                item.material + ' — ' + item.warning;

            body.appendChild(line);
        });

        card.append(header, body);
        demand.after(card);
    }
});
</script>

<!-- WMS_PO_SYNC_V4 -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const create = document.getElementById('create-po');
    if (!create) return;

    const form = create.querySelector('form');
    if (!form) return;

    const demand = Array.from(
        document.querySelectorAll('.card')
    ).find(card => {
        const header = card.querySelector('.card-header');
        return header && header.textContent.includes(
            'Nhu cầu mua nguyên liệu'
        );
    });

    if (!demand) return;

    // Xoa cac nut chon hang loat.
    demand.querySelectorAll(
        '[data-select-all], ' +
        '[data-create-selected], ' +
        '[data-clear-selected]'
    ).forEach(button => button.remove());

    demand.querySelectorAll(
        'input[type="checkbox"]'
    ).forEach(check => check.remove());

    // Dua nut Tao PO len dau trang.
    const oldButton = document.querySelector(
        'a[href="#create-po"]'
    );

    const heading = document.createElement('div');
    heading.className =
        'd-flex justify-content-between ' +
        'align-items-center mb-4';

    const title = document.createElement('h4');
    title.className = 'fw-bold mb-0';
    title.textContent = 'Quản lý mua hàng';

    const newButton = document.createElement('button');
    newButton.type = 'button';
    newButton.className = 'btn btn-primary';
    newButton.textContent = '+ Tạo PO';

    heading.append(title, newButton);
    demand.before(heading);

    if (oldButton) oldButton.remove();

    // An form khi chua tao PO.
    create.hidden = true;
    create.style.display = 'none';

    // Dua form ve ngay duoi tieu de dau trang.
    heading.after(create);

    const header = create.querySelector('.card-header');

    if (header) {
        header.classList.add(
            'd-flex',
            'justify-content-between',
            'align-items-center'
        );

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close';
        close.setAttribute('aria-label', 'Đóng');

        close.addEventListener('click', function () {
            create.hidden = true;
            create.style.display = 'none';
        });

        header.appendChild(close);
    }

    // Xoa dong huong dan cu.
    form.querySelectorAll('.alert-info').forEach(el => {
        if (el.textContent.includes(
            'Chọn nguyên liệu cần mua ở bảng trên'
        )) {
            el.remove();
        }
    });

    function resetForm() {
        form.reset();

        const selects = Array.from(
            form.querySelectorAll('[name="product_id[]"]')
        );

        const quantities = Array.from(
            form.querySelectorAll('[name="quantity[]"]')
        );

        const prices = Array.from(
            form.querySelectorAll('[name="unit_price[]"]')
        );

        selects.forEach((select, i) => {
            select.value = '';

            if (quantities[i]) quantities[i].value = '';
            if (prices[i]) prices[i].value = '';

            select.dispatchEvent(
                new Event('change', {bubbles: true})
            );

            const inner = select.closest(
                '.row.align-items-end'
            );

            const wrapper = inner
                ? inner.parentElement
                : null;

            if (wrapper) {
                wrapper.hidden = i !== 0;
                wrapper.style.display = i === 0
                    ? ''
                    : 'none';
            }

            select.disabled = i !== 0;

            if (quantities[i]) {
                quantities[i].disabled = i !== 0;
            }

            if (prices[i]) {
                prices[i].disabled = i !== 0;
            }
        });

        const supplier = form.querySelector(
            '[name="supplier_id"]'
        );

        if (supplier) supplier.value = '';
    }

    function openForm() {
        create.hidden = false;
        create.style.display = '';

        create.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    // Tao PO thu cong.
    newButton.addEventListener('click', function () {
        resetForm();
        openForm();
    });

    const table = demand.querySelector('table');

    if (!table) return;

    const headers = Array.from(
        table.querySelectorAll('thead th')
    );

    const buyIndex = headers.findIndex(
        h => h.textContent.trim() === 'Đề xuất mua'
    );

    if (buyIndex < 0) return;

    // Doi nut Lap PO thanh Tao PO.
    table.querySelectorAll('tbody tr').forEach(tr => {
        const cells = tr.querySelectorAll('td');

        if (cells.length <= buyIndex) return;

        const old = Array.from(
            tr.querySelectorAll('button, a')
        ).find(button =>
            button.textContent.includes('Lập PO')
        );

        if (!old) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = old.className;
        button.textContent = 'Tạo PO';

        old.replaceWith(button);

        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            const select = form.querySelector(
                '[name="product_id[]"]'
            );

            const quantity = form.querySelector(
                '[name="quantity[]"]'
            );

            if (!select || !quantity) return;

            const material = cells[0].textContent.trim();

            const option = Array.from(select.options)
                .find(o => {
                    if (!o.value) return false;

                    const sku = o.textContent
                        .split('·')[0].trim();

                    return sku && material.startsWith(sku);
                });

            const qty = Math.ceil(Number(
                cells[buyIndex].textContent.trim()
                    .replace(/\./g, '')
                    .replace(',', '.')
                    .replace(/\s/g, '')
            ));

            if (!option ||
                !Number.isFinite(qty) ||
                qty <= 0) {
                alert('Không xác định được nhu cầu mua.');
                return;
            }

            resetForm();

            select.value = option.value;
            quantity.value = String(qty);

            select.dispatchEvent(
                new Event('change', {bubbles: true})
            );

            openForm();
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>