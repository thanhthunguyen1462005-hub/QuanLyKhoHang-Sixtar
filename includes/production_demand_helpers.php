<?php

function productionDemandSnapshot(PDO $pdo): array
{
    // Tồn thành phẩm chưa giữ, đủ điều kiện xuất.

    $freeRows = $pdo->query("
        SELECT i.warehouse_id, i.product_id,
               SUM(GREATEST(
                   i.quantity - i.reserved_quantity, 0
               )) AS quantity
        FROM inventory i
        JOIN warehouses w ON w.id = i.warehouse_id
        JOIN warehouse_locations wl
            ON wl.id = i.location_id
           AND wl.warehouse_id = i.warehouse_id
        JOIN product_lots l
            ON l.id = i.lot_id
           AND l.product_id = i.product_id
        JOIN products p ON p.id = i.product_id
        WHERE w.type = 'FINISHED_GOODS'
          AND w.status = 'ACTIVE'
          AND w.is_audit_locked = 0
          AND wl.status = 1
          AND p.status = 'ACTIVE'
          AND p.type = 'FINISHED_GOODS'
          AND l.qc_status = 'PASSED'
          AND l.expiry_date >= CURDATE()
        GROUP BY i.warehouse_id, i.product_id
    ")->fetchAll(PDO::FETCH_ASSOC);

    $free = [];

    foreach ($freeRows as $row) {
        $key = $row['warehouse_id'] . ':' . $row['product_id'];
        $free[$key] = (float)$row['quantity'];
    }

    // Đơn hàng đã duyệt và số lượng đã có kế hoạch.

    $rows = $pdo->query("
        SELECT so.id AS order_id,
               so.order_code,
               so.delivery_date,
               so.approved_warehouse_id AS warehouse_id,
               w.code AS warehouse_code,
               soi.product_id,
               p.sku,
               p.name AS product_name,
               soi.ordered_qty,
               soi.shipped_qty,
               COALESCE(reserved.quantity, 0) AS reserved_qty,
               COALESCE(planned.quantity, 0) AS planned_qty
        FROM sales_orders so
        JOIN sales_order_items soi
            ON soi.sales_order_id = so.id
        JOIN products p ON p.id = soi.product_id
        JOIN warehouses w
            ON w.id = so.approved_warehouse_id
        LEFT JOIN (
            SELECT sales_order_item_id,
                   SUM(GREATEST(
                       reserved_quantity - issued_quantity, 0
                   )) AS quantity
            FROM sales_order_inventory_reservations
            GROUP BY sales_order_item_id
        ) reserved ON reserved.sales_order_item_id = soi.id
        LEFT JOIN (
            SELECT order_code, product_id,
                   SUM(GREATEST(
                       planned_quantity - completed_quantity, 0
                   )) AS quantity
            FROM production_plans
            WHERE status IN (
                'PENDING_APPROVAL',
                'PLANNED',
                'IN_PROGRESS'
            )
            GROUP BY order_code, product_id
        ) planned
            ON planned.order_code = so.order_code
           AND planned.product_id = soi.product_id
        WHERE so.status = 'APPROVED'
          AND soi.ordered_qty > soi.shipped_qty
          AND p.type = 'FINISHED_GOODS'
          AND p.status = 'ACTIVE'
          AND w.type = 'FINISHED_GOODS'
          AND w.status = 'ACTIVE'
          AND w.is_audit_locked = 0
        ORDER BY COALESCE(so.approved_at, so.created_at),
                 so.id, soi.id
    ")->fetchAll(PDO::FETCH_ASSOC);

    $orders = [];

    foreach ($rows as $row) {

        $remaining = max(
            0,
            (float)$row['ordered_qty']
            - (float)$row['shipped_qty']
        );

        $reserved = min(
            $remaining,
            max(0, (float)$row['reserved_qty'])
        );

        $planned = min(
            max(0, $remaining - $reserved),
            max(0, (float)$row['planned_qty'])
        );

        $uncovered = max(
            0,
            $remaining - $reserved - $planned
        );

        $key = $row['warehouse_id']
            . ':' . $row['product_id'];

        // Phân bổ dự kiến tồn chưa giữ, không tính trùng
        // cùng một lượng tồn cho nhiều đơn hàng.

        $extra = min(
            $uncovered,
            max(0, $free[$key] ?? 0)
        );

        $free[$key] = max(
            0,
            ($free[$key] ?? 0) - $extra
        );

        $needed = max(
            0,
            floor($uncovered - $extra + 0.000001)
        );

        if ($needed <= 0) {
            continue;
        }

        $row['stock_covered'] = $reserved + $extra;
        $row['production_quantity'] = $needed;

        $orders[] = $row;
    }

    // Min/Max là định mức theo SKU toàn hệ thống.
    // Không trừ lượng giữ chỗ khỏi tồn dùng để theo dõi Min.

    $lowStock = $pdo->query("
        SELECT p.id AS product_id,
               p.sku,
               p.name AS product_name,
               p.unit,
               p.min_stock,
               p.max_stock,
               COALESCE(stock.quantity, 0) AS stock_quantity,
               COALESCE(planned.quantity, 0) AS planned_quantity,
               GREATEST(
                   p.min_stock
                   - COALESCE(stock.quantity, 0)
                   - COALESCE(planned.quantity, 0),
                   0
               ) AS replenish_quantity
        FROM products p
        LEFT JOIN (
            SELECT i.product_id, SUM(i.quantity) AS quantity
            FROM inventory i
            JOIN warehouses w ON w.id = i.warehouse_id
            JOIN product_lots l
                ON l.id = i.lot_id
               AND l.product_id = i.product_id
            WHERE w.type = 'FINISHED_GOODS'
              AND w.status = 'ACTIVE'
              AND l.qc_status = 'PASSED'
              AND l.expiry_date >= CURDATE()
            GROUP BY i.product_id
        ) stock ON stock.product_id = p.id
        LEFT JOIN (
            SELECT product_id,
                   SUM(GREATEST(
                       planned_quantity - completed_quantity, 0
                   )) AS quantity
            FROM production_plans
            WHERE (order_code IS NULL OR order_code = '')
              AND status IN (
                  'PENDING_APPROVAL',
                  'PLANNED',
                  'IN_PROGRESS'
              )
            GROUP BY product_id
        ) planned ON planned.product_id = p.id
        WHERE p.type = 'FINISHED_GOODS'
          AND p.status = 'ACTIVE'
          AND COALESCE(stock.quantity, 0) < p.min_stock
        ORDER BY p.sku
    ")->fetchAll(PDO::FETCH_ASSOC);

    return [
        'orders' => $orders,
        'low_stock' => $lowStock
    ];
}