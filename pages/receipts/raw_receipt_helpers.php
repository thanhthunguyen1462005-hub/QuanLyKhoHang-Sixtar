<?php

// 1. Kiểm tra yêu cầu nhập kho hợp lệ

function rawReceiptRequest(PDO $pdo, int $id, bool $lock = false): array
{
    $q = $pdo->prepare("
        SELECT r.*,
            po.po_code,
            po.status AS po_status,
            po.supplier_id,
            s.name AS supplier_name,
            q.qc_code,
            q.result AS qc_result,
            q.inspection_type,
            q.reference_code,
            q.approval_status,
            q.passed_quantity,
            q.inspection_date,
            u.fullname AS inspector_name,
            w.code AS warehouse_code,
            w.name AS warehouse_name,
            w.type AS warehouse_type,
            w.status AS warehouse_status,
            w.is_audit_locked

        FROM raw_material_inbound_requests r

        JOIN purchase_orders po
            ON po.id = r.po_id

        JOIN qc_inspections q
            ON q.id = r.qc_inspection_id

        JOIN users u
            ON u.id = q.inspector_id

        JOIN warehouses w
            ON w.id = r.warehouse_id

        LEFT JOIN suppliers s
            ON s.id = po.supplier_id

        WHERE r.id = ?
    " . ($lock ? ' FOR UPDATE' : ''));

    $q->execute([$id]);

    $r = $q->fetch();

    if (
        !$r
        || $r['status'] !== 'WAITING_RECEIPT'
        || !$r['assigned_by']
        || $r['po_status'] !== 'APPROVED_FOR_RECEIPT'
        || $r['approval_status'] !== 'APPROVED'
        || $r['inspection_type'] !== 'INCOMING_MATERIAL'
        || $r['reference_code'] !== $r['po_code']
        || !in_array($r['qc_result'], ['PASSED', 'PARTIAL'], true)
        || $r['warehouse_type'] !== 'RAW_MATERIAL'
        || $r['warehouse_status'] !== 'ACTIVE'
        || (int) $r['is_audit_locked'] !== 0
    ) {
        throw new DomainException(
            'Yêu cầu nhập kho không hợp lệ, đã hoàn tất hoặc kho đang tạm dừng.'
        );
    }

    assertWarehouseAccess((int) $r['warehouse_id']);

    return $r;
}


// 2. Lấy danh sách nguyên liệu và các lô hàng

function rawReceiptLots(PDO $pdo, array $r, bool $lock = false): array
{
    $q = $pdo->prepare("
        SELECT
            d.lot_id,
            d.delivered_qty,
            d.passed_qty,
            d.rejected_qty,
            d.qc_result,
            l.lot_number,
            l.qc_status AS lot_qc_status,
            l.mfg_date,
            l.expiry_date,
            l.supplier_id,
            p.id AS product_id,
            p.sku,
            p.name AS product_name,
            p.unit

        FROM raw_material_qc_lot_details d

        JOIN product_lots l
            ON l.id = d.lot_id

        JOIN products p
            ON p.id = l.product_id

        WHERE d.qc_inspection_id = ?
            AND p.type = 'RAW_MATERIAL'

        ORDER BY p.name, l.lot_number
    " . ($lock ? ' FOR UPDATE' : ''));

    $q->execute([$r['qc_inspection_id']]);

    $lots = $q->fetchAll();

    // Kiểm tra phiếu nhập cũ chưa hoàn tất

    $q = $pdo->prepare("
        SELECT COUNT(*)

        FROM stock_receipts

        WHERE qc_inspection_id = ?
            AND receipt_type = 'RAW_MATERIAL'
            AND status IN ('PENDING', 'APPROVED')
    ");

    $q->execute([$r['qc_inspection_id']]);

    if ((int) $q->fetchColumn() > 0) {
        throw new DomainException(
            'Biên bản còn phiếu nhập cũ chưa hoàn tất.'
        );
    }

    // Tính số lượng từng lô đã nhập kho

    $q = $pdo->prepare("
        SELECT
            i.lot_id,
            SUM(i.quantity) AS received

        FROM stock_receipts s

        JOIN stock_receipt_items i
            ON i.stock_receipt_id = s.id

        WHERE s.qc_inspection_id = ?
            AND s.receipt_type = 'RAW_MATERIAL'
            AND s.status = 'RECEIVED'

        GROUP BY i.lot_id
    ");

    $q->execute([$r['qc_inspection_id']]);

    $received = array_column(
        $q->fetchAll(),
        'received',
        'lot_id'
    );

    $passedTotal = 0;

    foreach ($lots as &$lot) {

        $passedTotal += (float) $lot['passed_qty'];

        // Kiểm tra nhà cung cấp

        if (
            $lot['supplier_id'] !== null
            && (int) $lot['supplier_id'] !== (int) $r['supplier_id']
        ) {
            throw new DomainException(
                'Nhà cung cấp của lô không khớp đơn mua.'
            );
        }

        // Chỉ cho phép nhập số lượng đạt QC

        $eligible =
            in_array(
                $lot['qc_result'],
                ['PASSED', 'PARTIAL'],
                true
            )
            && $lot['lot_qc_status'] === 'PASSED';

        $lot['received'] = round(
            (float) ($received[$lot['lot_id']] ?? 0),
            3
        );

        // Số lượng còn được phép nhập

        $lot['remaining'] = $eligible
            ? round(
                max(
                    0,
                    (float) $lot['passed_qty'] - $lot['received']
                ),
                3
            )
            : 0;
    }

    unset($lot);

    if (
        !$lots
        || $passedTotal > (float) $r['passed_quantity'] + 0.0005
    ) {
        throw new DomainException(
            'Chi tiết lô không khớp kết quả kiểm định.'
        );
    }

    return $lots;
}


// 3. Lấy vị trí lưu trữ thuộc kho được chỉ định

function rawReceiptLocations(PDO $pdo, int $warehouseId): array
{
    $q = $pdo->prepare("
        SELECT
            id,
            location_code,
            max_weight_kg

        FROM warehouse_locations

        WHERE warehouse_id = ?
            AND status = 1

        ORDER BY location_code
    ");

    $q->execute([$warehouseId]);

    return $q->fetchAll();
}


// 4. Kiểm tra số lượng thực nhập

function rawReceiptQty($value): ?float
{
    if (
        !is_scalar($value)
        || !preg_match('/^\d+(?:\.\d{1,3})?$/D', (string) $value)
    ) {
        return null;
    }

    $qty = (float) $value;

    return is_finite($qty) && $qty <= 1000000000
        ? round($qty, 3)
        : null;
}


// 5. Kiểm tra đơn vị tính kg

function rawReceiptIsKg(string $unit): bool
{
    return strtolower(trim($unit)) === 'kg';
}


// 6. Kiểm tra vị trí lưu trữ và sức chứa

function rawReceiptCheckLocations(
    PDO $pdo,
    int $warehouseId,
    array $items
): void {

    $location = $pdo->prepare("
        SELECT
            id,
            location_code,
            max_weight_kg

        FROM warehouse_locations

        WHERE id = ?
            AND warehouse_id = ?
            AND status = 1

        FOR UPDATE
    ");

    $stock = $pdo->prepare("
        SELECT
            i.quantity,
            p.unit

        FROM inventory i

        JOIN products p
            ON p.id = i.product_id

        WHERE i.location_id = ?
            AND i.quantity > 0

        FOR UPDATE
    ");

    $byLocation = [];

    foreach ($items as $item) {
        $byLocation[$item['location_id']][] = $item;
    }

    ksort($byLocation);

    foreach ($byLocation as $id => $lines) {

        $location->execute([$id, $warehouseId]);

        $loc = $location->fetch();

        if (!$loc) {
            throw new DomainException(
                'Vị trí lưu trữ không phù hợp hoặc không thuộc kho được chỉ định.'
            );
        }

        $stock->execute([$id]);

        $kg = 0.0;

        // Tính tải trọng hàng hiện có

        foreach ($stock->fetchAll() as $line) {

            if (rawReceiptIsKg($line['unit'])) {
                $kg += (float) $line['quantity'];
            }

        }

        // Cộng tải trọng nguyên liệu chuẩn bị nhập

        foreach ($lines as $line) {

            if (rawReceiptIsKg($line['unit'])) {
                $kg += $line['quantity'];
            }

        }

        // Kiểm tra vượt sức chứa

        if (
            $loc['max_weight_kg'] !== null
            && $kg > (float) $loc['max_weight_kg'] + 0.0005
        ) {
            throw new DomainException(
                'Vị trí ' . $loc['location_code'] .
                ' không đủ sức chứa theo tải trọng (kg). Vui lòng chọn vị trí khác.'
            );
        }
    }
}
