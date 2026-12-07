<?php

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/raw_receipt_helpers.php';

header('Content-Type: application/json; charset=utf-8');

function reply($code, $success, $message, $receiptCode = null)
{
    http_response_code($code);

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'receipt_code' => $receiptCode
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


// 1. Kiểm tra quyền truy cập

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(405, false, 'Chỉ chấp nhận POST.');
}

if (!hasRole(ROLE_STAFF) || !canAccessPage('receipts_raw')) {
    reply(
        403,
        false,
        'Chỉ Nhân viên kho được lập phiếu nhập nguyên liệu.'
    );
}

if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    reply(
        403,
        false,
        'Phiên bảo mật không hợp lệ. Hãy tải lại trang.'
    );
}


// 2. Tiếp nhận dữ liệu từ giao diện

$requestId = filter_var(
    $_POST['request_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$quantities = $_POST['quantities'] ?? null;
$locations = $_POST['locations'] ?? null;
$remainingAtOpen = $_POST['remaining_at_open'] ?? null;

$notes = is_string($_POST['notes'] ?? null)
    ? trim($_POST['notes'])
    : '';

if (
    !$requestId
    || !is_array($quantities)
    || !is_array($locations)
    || !is_array($remainingAtOpen)
    || mb_strlen($notes, 'UTF-8') > 1000
) {
    reply(
        422,
        false,
        'Dữ liệu nhập kho không hợp lệ hoặc ghi chú quá dài.'
    );
}


// 3. Kết nối cơ sở dữ liệu

$pdo = Database::getConnection();

if (!$pdo) {
    reply(
        503,
        false,
        'Không thể kết nối cơ sở dữ liệu. Vui lòng thử lại.'
    );
}

try {

    $pdo->beginTransaction();


    // 4. Kiểm tra yêu cầu nhập kho và kết quả QC

    $r = rawReceiptRequest($pdo, $requestId, true);

    $lots = rawReceiptLots($pdo, $r, true);

    $items = [];
    $differences = [];
    $allowed = [];
    $hasDifference = false;


    // Không cho lập tiếp phiếu cho yêu cầu đã nhập trước đó

    foreach ($lots as $lot) {

        if ((float) $lot['received'] > 0) {
            throw new DomainException(
                'Yêu cầu này đã được lập phiếu nhập kho.'
            );
        }

        if ($lot['remaining'] > 0) {
            $allowed[(int) $lot['lot_id']] = $lot;
        }

    }

    if (!$allowed) {
        throw new DomainException(
            'Không còn lô nguyên liệu được phép nhập.'
        );
    }

    foreach ($quantities as $id => $value) {

        if (!isset($allowed[$id])) {
            throw new DomainException(
                'Lô nhập không thuộc phạm vi yêu cầu.'
            );
        }

    }


    // 5. Kiểm tra số lượng thực nhập theo từng lô

    foreach ($allowed as $id => $lot) {

        $snapshot = rawReceiptQty(
            $remainingAtOpen[$id] ?? null
        );

        if (
            $snapshot === null
            || abs($snapshot - $lot['remaining']) > 0.0005
        ) {
            throw new DomainException(
                'Số lượng được phép nhập đã thay đổi. Vui lòng tải lại trang.'
            );
        }

        $qty = rawReceiptQty(
            $quantities[$id] ?? null
        );

        if (
            $qty === null
            || $qty > $lot['remaining'] + 0.0005
        ) {
            throw new DomainException(
                'Số lượng thực nhập không hợp lệ tại lô '
                . $lot['lot_number'] . '.'
            );
        }


        // Tính và ghi nhận chênh lệch

        $difference = round(
            $qty - $lot['remaining'],
            3
        );

        if ($difference < 0) {
            $hasDifference = true;
        }

        $differences[] = [
            'lot' => $lot['lot_number'],
            'allowed' => $lot['remaining'],
            'actual' => $qty,
            'difference' => $difference,
            'unit' => $lot['unit']
        ];


        // Không cộng tồn kho đối với lô thực nhập bằng 0

        if ($qty === 0.0) {
            continue;
        }

        $loc = filter_var(
            $locations[$id] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$loc) {
            throw new DomainException(
                'Vui lòng lựa chọn vị trí lưu trữ cho lô '
                . $lot['lot_number'] . '.'
            );
        }

        $items[] = [
            'product_id' => (int) $lot['product_id'],
            'lot_id' => $id,
            'location_id' => $loc,
            'quantity' => $qty,
            'unit' => $lot['unit']
        ];

    }

    if (!$items) {
        throw new DomainException(
            'Số lượng thực nhập không hợp lệ: tổng thực nhập phải lớn hơn 0.'
        );
    }


    // 6. Kiểm tra vị trí lưu trữ và sức chứa

    rawReceiptCheckLocations(
        $pdo,
        (int) $r['warehouse_id'],
        $items
    );


    // 7. Kiểm tra số lượng của đơn mua hàng

    $po = $pdo->prepare("
        SELECT
            id,
            product_id,
            ordered_qty,
            received_qty,
            unit_price

        FROM po_items

        WHERE po_id = ?

        ORDER BY id

        FOR UPDATE
    ");

    $po->execute([$r['po_id']]);

    $poLines = [];

    foreach ($po->fetchAll() as $line) {

        $pid = (int) $line['product_id'];

        if (isset($poLines[$pid])) {
            throw new DomainException(
                'PO có dòng nguyên liệu trùng, cần kiểm tra lại.'
            );
        }

        $poLines[$pid] = $line;

    }

    $byProduct = [];

    foreach ($items as $item) {

        $byProduct[$item['product_id']] =
            ($byProduct[$item['product_id']] ?? 0)
            + $item['quantity'];

    }

    foreach ($byProduct as $pid => $qty) {

        if (
            !isset($poLines[$pid])
            || $qty >
            (float) $poLines[$pid]['ordered_qty']
            - (float) $poLines[$pid]['received_qty']
            + 0.0005
        ) {
            throw new DomainException(
                'Số lượng nhập vượt phần còn lại của đơn mua hàng.'
            );
        }

    }


    // 8. Tạo phiếu nhập kho nguyên liệu

    $receiptCode = generateDocCode('PN-NVL');

    $insert = $pdo->prepare("
        INSERT INTO stock_receipts (
            receipt_code,
            receipt_type,
            reference_doc,
            qc_inspection_id,
            warehouse_id,
            created_by,
            status,
            receipt_date,
            notes
        )

        VALUES (
            ?,
            'RAW_MATERIAL',
            ?,
            ?,
            ?,
            ?,
            'RECEIVED',
            NOW(),
            ?
        )
    ");

    $insert->execute([
        $receiptCode,
        $r['po_code'],
        $r['qc_inspection_id'],
        $r['warehouse_id'],
        currentUser()['id'],
        $notes
    ]);

    $receiptId = (int) $pdo->lastInsertId();


    // 9. Lưu chi tiết phiếu nhập kho

    $insertItem = $pdo->prepare("
        INSERT INTO stock_receipt_items (
            stock_receipt_id,
            product_id,
            lot_id,
            location_id,
            quantity,
            unit_price
        )

        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($items as $item) {

        $insertItem->execute([
            $receiptId,
            $item['product_id'],
            $item['lot_id'],
            $item['location_id'],
            $item['quantity'],
            $poLines[$item['product_id']]['unit_price']
        ]);


        // 10. Chỉ cập nhật tồn kho theo số lượng thực nhập

        $change = adjustInventoryStock(
            $pdo,
            (int) $r['warehouse_id'],
            $item['location_id'],
            $item['product_id'],
            $item['lot_id'],
            $item['quantity']
        );


        // 11. Ghi nhận lịch sử biến động tồn kho

        recordStockMovement(
            $pdo,
            'RECEIPT',
            (int) $r['warehouse_id'],
            $item['location_id'],
            $item['product_id'],
            $item['lot_id'],
            $change['before'],
            $change['after'],
            'STOCK_RECEIPT',
            $receiptId,
            $receiptCode,
            $notes
        );

    }


    // 12. Cập nhật số lượng thực nhận của đơn mua hàng

    $update = $pdo->prepare("
        UPDATE po_items

        SET received_qty = received_qty + ?

        WHERE id = ?
            AND received_qty + ? <= ordered_qty
    ");

    foreach ($byProduct as $pid => $qty) {

        $qty = round($qty, 3);

        $update->execute([
            $qty,
            $poLines[$pid]['id'],
            $qty
        ]);

        if ($update->rowCount() !== 1) {
            throw new DomainException(
                'Số lượng đã nhận của PO thay đổi. Vui lòng thử lại.'
            );
        }

    }


    // 13. Hoàn thành yêu cầu nhập kho
    // Dù nhập đủ hay thiếu đều kết thúc yêu cầu này.
    // Không tạo thêm yêu cầu cho phần chênh lệch.

    $update = $pdo->prepare("
        UPDATE raw_material_inbound_requests

        SET status = 'RECEIVED'

        WHERE id = ?
            AND status = 'WAITING_RECEIPT'
    ");

    $update->execute([$requestId]);

    if ($update->rowCount() !== 1) {
        throw new DomainException(
            'Yêu cầu vừa thay đổi trạng thái.'
        );
    }


    // 14. Cập nhật trạng thái đơn mua hàng
    /* WMS_RAW_RECEIVE_COMPLETE_V2 */

    $pending = $pdo->prepare("
        SELECT COUNT(*)
        FROM raw_material_inbound_requests
        WHERE po_id = ?
          AND status IN (
              'WAITING_RECEIPT',
              'RECEIPT_CREATED'
          )
    ");

    $pending->execute([$r['po_id']]);

    if ((int)$pending->fetchColumn() === 0) {

        $update = $pdo->prepare("
            UPDATE purchase_orders
            SET status = 'COMPLETED'
            WHERE id = ?
              AND status = 'APPROVED_FOR_RECEIPT'
        ");

        $update->execute([$r['po_id']]);

        if ($update->rowCount() === 1) {

            logStatusHistory(
                $pdo,
                'PURCHASE_ORDER',
                $r['po_code'],
                'APPROVED_FOR_RECEIPT',
                'COMPLETED',
                'Kho'
            );

        }
    }


// 15. Ghi nhận lịch sử và chênh lệch nhập kho

    logStatusHistory(
        $pdo,
        'STOCK_RECEIPT',
        $receiptCode,
        null,
        'RECEIVED',
        'Kho'
    );

    logStatusHistory(
        $pdo,
        'RAW_MATERIAL_INBOUND',
        $r['request_code'],
        'WAITING_RECEIPT',
        'RECEIVED',
        'Kho',
        $hasDifference
        ? 'Hoàn thành nhập kho, có ghi nhận chênh lệch thiếu.'
        : 'Hoàn thành nhập kho, không có chênh lệch.'
    );

    logAudit(
        $pdo,
        'CREATE_AND_RECEIVE',
        'STOCK_RECEIPT',
        (string) $receiptId,
        [
            'reference' => $r['po_code'],
            'request' => $r['request_code'],
            'differences' => $differences
        ]
    );


    // 16. Hoàn tất giao dịch

    $pdo->commit();

    reply(
        201,
        true,
        'Lập phiếu nhập kho thành công: '
        . $receiptCode
        . '. Tồn kho đã được cập nhật.',
        $receiptCode
    );

} catch (DomainException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    reply(422, false, $e->getMessage());

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Raw receipt failed: ' . $e->getMessage());

    reply(
        500,
        false,
        'Không thể lập phiếu nhập kho do lỗi hệ thống. Vui lòng thử lại.'
    );

}
