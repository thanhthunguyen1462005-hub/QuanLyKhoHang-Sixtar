<?php

/**
 * Một yêu cầu nhận nguyên liệu chỉ thuộc một kho đã được duyệt.
 * Sử dụng approved_warehouse_id, không cần bảng phân bổ mới.
 */

function materialRequestRemaining(
    PDO $pdo,
    int $requestId,
    string $requestCode,
    int $excludeIssueId = 0,
    bool $includePending = true
): array {

    $q = $pdo->prepare(
        'SELECT material_id, requested_quantity
         FROM material_request_items
         WHERE request_id = ?'
    );

    $q->execute([$requestId]);

    $remaining = [];

    foreach ($q->fetchAll() as $row) {

        $pid = (int) $row['material_id'];

        $remaining[$pid] = round(
            (float) $row['requested_quantity'],
            3
        );
    }

    $statuses = $includePending
        ? "'WAITING_APPROVAL','APPROVED','ISSUED'"
        : "'ISSUED'";

    $q = $pdo->prepare(
        "SELECT
            sii.product_id,
            SUM(
                CASE
                    WHEN si.status = 'ISSUED'
                    THEN sii.actual_quantity
                    ELSE sii.requested_quantity
                END
            ) AS qty
         FROM stock_issues si
         JOIN stock_issue_items sii
            ON sii.stock_issue_id = si.id
         WHERE si.reference_doc = ?
         AND si.issue_type = 'TO_WORKSHOP'
         AND si.defective_return_id IS NULL
         AND si.status IN ($statuses)
         AND si.id <> ?
         GROUP BY sii.product_id"
    );

    $q->execute([
        $requestCode,
        $excludeIssueId
    ]);

    foreach ($q->fetchAll() as $row) {

        $pid = (int) $row['product_id'];

        if (isset($remaining[$pid])) {

            $remaining[$pid] = round(
                $remaining[$pid] - (float) $row['qty'],
                3
            );
        }
    }

    return array_filter(
        $remaining,
        static fn(float $qty): bool => $qty > 0.0005
    );
}


/**
 * Kiểm tra tồn khả dụng tại kho được chọn.
 */

function materialWarehouseAvailability(
    PDO $pdo,
    int $warehouseId,
    int $excludeRequestId
): array {

    $q = $pdo->prepare(
        "SELECT
            i.product_id,
            SUM(
                i.quantity - i.reserved_quantity
            ) AS qty

         FROM inventory i

         JOIN warehouses w
            ON w.id = i.warehouse_id

         JOIN warehouse_locations wl
            ON wl.id = i.location_id
            AND wl.warehouse_id = i.warehouse_id
            AND wl.status = 1

         JOIN product_lots l
            ON l.id = i.lot_id
            AND l.product_id = i.product_id

         JOIN products p
            ON p.id = i.product_id

         WHERE i.warehouse_id = ?

         AND w.type = 'RAW_MATERIAL'
         AND w.status = 'ACTIVE'
         AND w.is_audit_locked = 0

         AND p.type = 'RAW_MATERIAL'
         AND p.status = 'ACTIVE'

         AND l.qc_status = 'PASSED'
         AND l.expiry_date >= CURDATE()

         AND i.quantity > i.reserved_quantity

         GROUP BY i.product_id"
    );

    $q->execute([$warehouseId]);

    $available = [];

    foreach ($q->fetchAll() as $row) {

        $available[(int) $row['product_id']] =
            (float) $row['qty'];
    }

    /*
     * Trừ số lượng chưa xuất của các yêu cầu khác
     * đã được duyệt tại cùng kho.
     */

    $q = $pdo->prepare(
        "SELECT
            mri.material_id,

            SUM(
                GREATEST(
                    0,
                    mri.requested_quantity -
                    COALESCE(issued.qty, 0)
                )
            ) AS qty

         FROM material_requests mr

         JOIN material_request_items mri
            ON mri.request_id = mr.id

         LEFT JOIN (

            SELECT
                si.reference_doc,
                sii.product_id,
                SUM(sii.actual_quantity) AS qty

            FROM stock_issues si

            JOIN stock_issue_items sii
                ON sii.stock_issue_id = si.id

            WHERE si.issue_type = 'TO_WORKSHOP'
            AND si.defective_return_id IS NULL
            AND si.status = 'ISSUED'

            GROUP BY
                si.reference_doc,
                sii.product_id

         ) issued

            ON issued.reference_doc =
                mr.request_code COLLATE utf8mb4_unicode_ci

            AND issued.product_id = mri.material_id

         WHERE mr.approved_warehouse_id = ?
         AND mr.id <> ?
         AND mr.status = 'APPROVED'

         GROUP BY mri.material_id"
    );

    $q->execute([
        $warehouseId,
        $excludeRequestId
    ]);

    foreach ($q->fetchAll() as $row) {

        $pid = (int) $row['material_id'];

        $available[$pid] = max(
            0,
            round(
                ($available[$pid] ?? 0)
                - (float) $row['qty'],
                3
            )
        );
    }

    return $available;
}


/**
 * Kiểm tra kho có đủ toàn bộ nguyên liệu
 * trước khi phê duyệt hoặc lập phiếu xuất.
 */

function materialAssertWarehouseStock(
    PDO $pdo,
    int $warehouseId,
    int $requestId,
    array $requirements
): void {

    if (!$requirements) {

        throw new DomainException(
            'Yêu cầu không còn nguyên liệu cần xuất.'
        );
    }

    $available = materialWarehouseAvailability(
        $pdo,
        $warehouseId,
        $requestId
    );

    $q = $pdo->prepare(
        'SELECT sku, name, unit
         FROM products
         WHERE id = ?'
    );

    $shortages = [];

    foreach ($requirements as $pid => $needed) {

        $stock = $available[$pid] ?? 0;

        if ($needed > $stock + 0.0005) {

            $q->execute([$pid]);

            $p = $q->fetch();

            $label = $p
                ? $p['sku'] . ' - ' . $p['name']
                : 'Mã hàng ' . $pid;

            $unit = $p ? $p['unit'] : '';

            $shortages[] =
                $label
                . ': cần '
                . $needed
                . ', khả dụng '
                . $stock
                . ' '
                . $unit;
        }
    }

    if ($shortages) {

        throw new DomainException(
            'Kho được chọn không đủ nguyên liệu. '
            . implode('; ', $shortages)
        );
    }
}