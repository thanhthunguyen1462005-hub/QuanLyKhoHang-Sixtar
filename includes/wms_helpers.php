<?php
/**
 * Shared WMS Helper Functions
 * Centralizes escaping, Audit Logging (FR-18), Status History (FR-19),
 * Atomic Inventory Updates (FR-12, NFR-04, NFR-05), and Alert Queries (FR-13).
 */

/**
 * Estimate the oldest remaining stock arrival using
 * positive movements and current physical quantity.
 *
 * Negative movements are assumed to consume FIFO stock.
 * Unknown history is returned as NULL.
 */
function wmsFifoDateSql(string $alias = 'i'): string
{
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $alias)) {
        throw new InvalidArgumentException('Invalid inventory alias.');
    }

    return "
        CASE
            WHEN {$alias}.quantity <= 0 THEN NULL

            WHEN (
                SELECT COALESCE(SUM(all_in.quantity_delta), 0)
                FROM stock_movements all_in
                WHERE all_in.warehouse_id = {$alias}.warehouse_id
                  AND all_in.location_id = {$alias}.location_id
                  AND all_in.product_id = {$alias}.product_id
                  AND all_in.lot_id = {$alias}.lot_id
                  AND all_in.quantity_delta > 0
            ) < {$alias}.quantity THEN NULL

            ELSE (
                SELECT MIN(sm.created_at)
                FROM stock_movements sm
                WHERE sm.warehouse_id = {$alias}.warehouse_id
                  AND sm.location_id = {$alias}.location_id
                  AND sm.product_id = {$alias}.product_id
                  AND sm.lot_id = {$alias}.lot_id
                  AND sm.quantity_delta > 0
                  AND (
                      SELECT COALESCE(SUM(newer.quantity_delta), 0)
                      FROM stock_movements newer
                      WHERE newer.warehouse_id = sm.warehouse_id
                        AND newer.location_id = sm.location_id
                        AND newer.product_id = sm.product_id
                        AND newer.lot_id = sm.lot_id
                        AND newer.quantity_delta > 0
                        AND (
                            newer.created_at > sm.created_at
                            OR (
                                newer.created_at = sm.created_at
                                AND newer.id > sm.id
                            )
                        )
                  ) < {$alias}.quantity
            )
        END
    ";
}

function wmsEsc($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function generateDocCode(string $prefix): string
{
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function wmsParseQuantity($value): ?float
{
    if (
        (!is_string($value) && !is_int($value) && !is_float($value))
        || !preg_match('/^\d+$/D', (string) $value)
    ) {
        return null;
    }

    $quantity = round((float) $value, 3);
    return is_finite($quantity) && $quantity > 0 && $quantity <= 1000000000
        ? $quantity
        : null;
}

function logAudit(PDO $pdo, string $action, string $module, ?string $recordId = null, $details = null): void
{
    $user = currentUser();
    $userId = $user !== null ? (int) $user['id'] : null;
    $detailsText = is_string($details)
        ? $details
        : ($details === null ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, module, record_id, ip_address, user_agent, details)
         VALUES (:user_id, :action, :module, :record_id, :ip_address, :user_agent, :details)'
    );
    $stmt->execute([
        'user_id' => $userId,
        'action' => $action,
        'module' => $module,
        'record_id' => $recordId,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'details' => $detailsText,
    ]);
}

function logStatusHistory(
    PDO $pdo,
    string $docType,
    string $docCode,
    ?string $oldStatus,
    string $newStatus,
    string $department,
    ?string $reason = null
): void {
    $user = currentUser();
    $userId = $user !== null ? (int) $user['id'] : null;

    $stmt = $pdo->prepare(
        'INSERT INTO request_status_history (doc_type, doc_code, old_status, new_status, department, changed_by, reason)
         VALUES (:doc_type, :doc_code, :old_status, :new_status, :department, :changed_by, :reason)'
    );
    $stmt->execute([
        'doc_type' => $docType,
        'doc_code' => $docCode,
        'old_status' => $oldStatus,
        'new_status' => $newStatus,
        'department' => $department,
        'changed_by' => $userId,
        'reason' => $reason,
    ]);
}

function sumPendingDefectiveDispositionQuantity(PDO $pdo, int $defectiveReturnId): float
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(open_quantity), 0)
         FROM (
             SELECT COALESCE(SUM(ri.quantity), 0) AS open_quantity
             FROM stock_receipts r
             JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
             WHERE r.reference_doc = (
                 SELECT record_code FROM defective_returns WHERE id = :receipt_return_id
             ) AND r.status = 'PENDING'
             UNION ALL
             SELECT COALESCE(SUM(ii.requested_quantity), 0)
             FROM stock_issues i
             JOIN stock_issue_items ii ON ii.stock_issue_id = i.id
             WHERE i.defective_return_id = :issue_return_id
               AND i.status IN ('WAITING_APPROVAL', 'APPROVED')
             UNION ALL
             SELECT COALESCE(SUM(
                 CASE
                     WHEN t.status = 'PENDING'
                      AND t.requested_quantity IS NOT NULL
                     THEN t.requested_quantity

                     ELSE (
                         SELECT COALESCE(SUM(ti.quantity), 0)
                         FROM stock_transfer_items ti
                         WHERE ti.transfer_id = t.id
                     )
                 END
             ), 0)
             FROM stock_transfers t
             WHERE t.defective_return_id = :transfer_return_id
               AND t.status IN ('PENDING', 'IN_TRANSIT')
         ) pending_documents"
    );
    $stmt->execute([
        'receipt_return_id' => $defectiveReturnId,
        'issue_return_id' => $defectiveReturnId,
        'transfer_return_id' => $defectiveReturnId,
    ]);
    return (float) $stmt->fetchColumn();
}

/**
 * Persist an immutable inventory-ledger row. Call from the same transaction
 * as the corresponding inventory update so the ledger cannot drift from stock.
 */
function recordStockMovement(
    PDO $pdo,
    string $movementType,
    int $warehouseId,
    int $locationId,
    int $productId,
    int $lotId,
    float $quantityBefore,
    float $quantityAfter,
    string $referenceType,
    int $referenceId,
    string $referenceCode,
    ?string $notes = null
): void {
    $allowedTypes = ['RECEIPT', 'ISSUE', 'TRANSFER_IN', 'TRANSFER_OUT', 'ADJUSTMENT', 'RETURN_IN', 'DISPOSAL'];
    if (!in_array($movementType, $allowedTypes, true) || $quantityBefore < 0 || $quantityAfter < 0) {
        throw new InvalidArgumentException('Dữ liệu biến động tồn kho không hợp lệ.');
    }

    $user = currentUser();
    $stmt = $pdo->prepare(
        'INSERT INTO stock_movements
            (movement_type, warehouse_id, location_id, product_id, lot_id,
             quantity_delta, quantity_before, quantity_after, reference_type,
             reference_id, reference_code, created_by, notes)
         VALUES
            (:movement_type, :warehouse_id, :location_id, :product_id, :lot_id,
             :quantity_delta, :quantity_before, :quantity_after, :reference_type,
             :reference_id, :reference_code, :created_by, :notes)'
    );
    $stmt->execute([
        'movement_type' => $movementType,
        'warehouse_id' => $warehouseId,
        'location_id' => $locationId,
        'product_id' => $productId,
        'lot_id' => $lotId,
        'quantity_delta' => $quantityAfter - $quantityBefore,
        'quantity_before' => $quantityBefore,
        'quantity_after' => $quantityAfter,
        'reference_type' => $referenceType,
        'reference_id' => $referenceId,
        'reference_code' => $referenceCode,
        'created_by' => $user === null ? null : (int) $user['id'],
        'notes' => $notes,
    ]);
}

/**
 * Atomically adjusts inventory quantity inside an active PDO transaction.
 * Enforces NFR-04 (accuracy), NFR-05 (no negative/over-available issue),
 * and FR-15 (blocks normal movements while warehouse is locked for audit).
 *
 * @return array{before: float, after: float}
 */
function adjustInventoryStock(
    PDO $pdo,
    int $warehouseId,
    int $locationId,
    int $productId,
    int $lotId,
    float $deltaQty,
    bool $allowAuditBypass = false
): array {
    $deltaQty = round($deltaQty, 3);
    if (abs($deltaQty) < 0.0005) {
        return ['before' => 0, 'after' => 0];
    }

    // Check warehouse exists, is ACTIVE, and is not audit-locked
    $whStmt = $pdo->prepare('SELECT code, status, is_audit_locked FROM warehouses WHERE id = :id FOR UPDATE');
    $whStmt->execute(['id' => $warehouseId]);
    $wh = $whStmt->fetch();
    if ($wh === false) {
        throw new DomainException('Kho được chọn không tồn tại.');
    }
    if ($wh['status'] !== 'ACTIVE') {
        throw new DomainException('Kho ' . $wh['code'] . ' hiện không ở trạng thái hoạt động.');
    }
    if (!$allowAuditBypass && (int) $wh['is_audit_locked'] === 1) {
        throw new DomainException('Kho ' . $wh['code'] . ' đang tạm dừng giao dịch để phục vụ kiểm kê (FR-15).');
    }

    // Verify location belongs to warehouse and is active
    $locStmt = $pdo->prepare('SELECT id, location_code, status FROM warehouse_locations WHERE id = :id AND warehouse_id = :wid FOR UPDATE');
    $locStmt->execute(['id' => $locationId, 'wid' => $warehouseId]);
    $loc = $locStmt->fetch();
    if ($loc === false || (int) $loc['status'] !== 1) {
        throw new DomainException('Vị trí lưu trữ không hợp lệ hoặc không thuộc kho đã chỉ định.');
    }

    // Lock inventory row if it exists
    $invStmt = $pdo->prepare(
        'SELECT id, quantity, reserved_quantity
         FROM inventory
         WHERE warehouse_id = :wid AND location_id = :lid AND product_id = :pid AND lot_id = :lot_id
         FOR UPDATE'
    );
    $invStmt->execute([
        'wid' => $warehouseId,
        'lid' => $locationId,
        'pid' => $productId,
        'lot_id' => $lotId,
    ]);
    $inv = $invStmt->fetch();

    $before = $inv === false ? 0.0 : (float) $inv['quantity'];
    $reserved = $inv === false ? 0.0 : (float) $inv['reserved_quantity'];
    $after = round($before + $deltaQty, 3);

    if ($after < -0.0005) {
        throw new DomainException('Số lượng xuất vượt quá tồn kho thực tế tại vị trí ' . $loc['location_code'] . ' (hiện có ' . $before . ').');
    }
    if ($deltaQty < 0 && $after + 0.0005 < $reserved) {
        throw new DomainException('Số lượng xuất vượt quá tồn kho khả dụng tại vị trí ' . $loc['location_code'] . '.');
    }

    if ($inv === false) {
        $ins = $pdo->prepare(
            'INSERT INTO inventory (warehouse_id, location_id, product_id, lot_id, quantity, reserved_quantity)
             VALUES (:wid, :lid, :pid, :lot_id, :qty, 0)'
        );
        $ins->execute([
            'wid' => $warehouseId,
            'lid' => $locationId,
            'pid' => $productId,
            'lot_id' => $lotId,
            'qty' => $after,
        ]);
    } else {
        $upd = $pdo->prepare('UPDATE inventory SET quantity = :qty WHERE id = :id');
        $upd->execute(['qty' => $after, 'id' => $inv['id']]);
    }

    // Update occupancy flag on warehouse_locations
    $occStmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM inventory WHERE location_id = :lid');
    $occStmt->execute(['lid' => $locationId]);
    $totalAtLoc = (float) $occStmt->fetchColumn();
    $pdo->prepare('UPDATE warehouse_locations SET is_occupied = :occ WHERE id = :lid')
        ->execute(['occ' => $totalAtLoc > 0 ? 1 : 0, 'lid' => $locationId]);

    return ['before' => $before, 'after' => $after];
}

// WMS_NO_ORDER_PRE_RESERVATION

function wmsCustomerStockSql(
    string $item,
    string $warehouse,
    string $product
): string {
    return "(SELECT COALESCE(
                SUM(FLOOR(GREATEST(0, LEAST(
                    fi.quantity,
                    fi.quantity - fi.reserved_quantity
                    + COALESCE(fr.reserved_quantity - fr.issued_quantity, 0)
                )))), 0)
            FROM inventory fi
            JOIN warehouses fw ON fw.id = fi.warehouse_id
            JOIN products fp ON fp.id = fi.product_id
            JOIN product_lots fl
                ON fl.id = fi.lot_id
                AND fl.product_id = fi.product_id
            JOIN warehouse_locations fwl
                ON fwl.id = fi.location_id
                AND fwl.warehouse_id = fi.warehouse_id
            LEFT JOIN sales_order_inventory_reservations fr
                ON fr.inventory_id = fi.id
                AND fr.sales_order_item_id = {$item}
            WHERE fi.warehouse_id = {$warehouse}
              AND fi.product_id = {$product}
              AND fw.type = 'FINISHED_GOODS'
              AND fw.status = 'ACTIVE'
              AND fw.is_audit_locked = 0
              AND fp.type = 'FINISHED_GOODS'
              AND fp.status = 'ACTIVE'
              AND fl.qc_status = 'PASSED'
              AND fl.expiry_date >= CURDATE()
              AND fwl.status = 1)";
}

function wmsCustomerStockAvailable(
    PDO $pdo,
    int $itemId,
    int $warehouseId,
    int $productId
): float {
    $q = $pdo->prepare(
        'SELECT ' . wmsCustomerStockSql(
            ':item',
            ':warehouse',
            ':product'
        )
    );

    $q->execute([
        'item' => $itemId,
        'warehouse' => $warehouseId,
        'product' => $productId,
    ]);

    return (float)$q->fetchColumn();
}

function wmsReleaseUnusedSalesReservations(
    PDO $pdo,
    ?string $reference = null
): float {

    if (!$pdo->inTransaction()) {
        throw new RuntimeException('Transaction required.');
    }

    $sql = "
        SELECT r.id, r.inventory_id,
               r.reserved_quantity - r.issued_quantity AS held
        FROM sales_order_inventory_reservations r
        JOIN sales_order_items soi
            ON soi.id = r.sales_order_item_id
        JOIN sales_orders so
            ON so.id = soi.sales_order_id
        WHERE r.reserved_quantity > r.issued_quantity

          AND NOT EXISTS (
              SELECT 1
              FROM stock_issues si
              WHERE BINARY si.reference_doc = BINARY so.order_code
                AND si.issue_type = 'TO_CUSTOMER'
                AND si.defective_return_id IS NULL
                AND si.status IN (
                    'DRAFT',
                    'WAITING_APPROVAL',
                    'APPROVED'
                )
          )
    ";

    $params = [];

    if ($reference !== null) {
        $sql .= " AND so.order_code = ?";
        $params[] = $reference;
    }

    $sql .= " ORDER BY r.inventory_id, r.id FOR UPDATE";

    $q = $pdo->prepare($sql);
    $q->execute($params);

    $releaseInventory = $pdo->prepare("
        UPDATE inventory
        SET reserved_quantity = reserved_quantity - ?
        WHERE id = ?
          AND reserved_quantity >= ?
    ");

    $releaseReservation = $pdo->prepare("
        UPDATE sales_order_inventory_reservations
        SET reserved_quantity = issued_quantity
        WHERE id = ?
    ");

    $released = 0.0;

    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {

        $held = (float)$row['held'];

        $releaseInventory->execute([
            $held,
            $row['inventory_id'],
            $held
        ]);

        if ($releaseInventory->rowCount() !== 1) {
            throw new RuntimeException(
                'Reservation mismatch: ' . $row['id']
            );
        }

        $releaseReservation->execute([$row['id']]);

        if ($releaseReservation->rowCount() !== 1) {
            throw new RuntimeException(
                'Cannot release reservation: ' . $row['id']
            );
        }

        $released += $held;
    }

    return $released;
}

function reserveAvailableForSalesOrderItem(
    PDO $pdo,
    int $salesOrderItemId,
    int $warehouseId,
    ?int $inventoryId = null,
    ?float $quantityLimit = null
): float {
    $warehouseQuery = $pdo->prepare(
        "SELECT id FROM warehouses
         WHERE id = :id AND type = 'FINISHED_GOODS'
           AND status = 'ACTIVE' AND is_audit_locked = 0
         FOR UPDATE"
    );
    $warehouseQuery->execute(['id' => $warehouseId]);
    if (!$warehouseQuery->fetchColumn()) {
        throw new DomainException('Kho thành phẩm không hoạt động hoặc đang khóa kiểm kê.');
    }

    $itemQuery = $pdo->prepare(
        "SELECT soi.product_id, soi.ordered_qty, soi.shipped_qty, so.status
         FROM sales_order_items soi
         JOIN sales_orders so ON so.id = soi.sales_order_id
         WHERE soi.id = :id
         FOR UPDATE"
    );
    $itemQuery->execute(['id' => $salesOrderItemId]);
    $item = $itemQuery->fetch();
    if ($item === false || !in_array($item['status'], ['PENDING', 'APPROVED'], true)) {
        throw new DomainException('Không tìm thấy dòng đơn bán đang được phép giữ hàng.');
    }

    $reservedQuery = $pdo->prepare(
        'SELECT COALESCE(SUM(reserved_quantity - issued_quantity), 0)
         FROM sales_order_inventory_reservations
         WHERE sales_order_item_id = :id'
    );
    $reservedQuery->execute(['id' => $salesOrderItemId]);
    $remaining = round(
        (float) $item['ordered_qty'] - (float) $item['shipped_qty'] - (float) $reservedQuery->fetchColumn(),
        3
    );
    if ($quantityLimit !== null) {
        $remaining = min($remaining, max(0, round($quantityLimit, 3)));
    }
    if ($remaining <= 0.0005) {
        return 0.0;
    }

    $stockSql =
        "SELECT i.id, i.quantity, i.reserved_quantity,
            " . wmsFifoDateSql() . " AS fifo_date
         FROM inventory i
         JOIN product_lots l ON l.id = i.lot_id AND l.qc_status = 'PASSED'
         JOIN products p ON p.id = i.product_id
             AND p.type = 'FINISHED_GOODS' AND p.status = 'ACTIVE'
         JOIN warehouse_locations wl ON wl.id = i.location_id
             AND wl.warehouse_id = i.warehouse_id AND wl.status = 1
         WHERE i.warehouse_id = :warehouse_id AND i.product_id = :product_id
           AND i.quantity > i.reserved_quantity AND l.expiry_date >= CURDATE()";
    $stockParameters = [
        'warehouse_id' => $warehouseId,
        'product_id' => (int) $item['product_id'],
    ];
    if ($inventoryId !== null) {
        $stockSql .= ' AND i.id = :inventory_id';
        $stockParameters['inventory_id'] = $inventoryId;
    }
    $stockSql .= ' ORDER BY l.expiry_date, (fifo_date IS NULL), fifo_date, i.id FOR UPDATE';
    $stockQuery = $pdo->prepare($stockSql);
    $stockQuery->execute($stockParameters);

    $reserveQuery = $pdo->prepare(
        'UPDATE inventory
         SET reserved_quantity = reserved_quantity + :quantity
         WHERE id = :id AND quantity - reserved_quantity + 0.0005 >= :guard_quantity'
    );
    $insertReservation = $pdo->prepare(
        'INSERT INTO sales_order_inventory_reservations
            (sales_order_item_id, inventory_id, reserved_quantity, issued_quantity)
         VALUES (:item_id, :inventory_id, :quantity, 0)
         ON DUPLICATE KEY UPDATE reserved_quantity = reserved_quantity + VALUES(reserved_quantity)'
    );

    $reservedTotal = 0.0;
    foreach ($stockQuery->fetchAll() as $stock) {
        if ($remaining <= 0.0005) {
            break;
        }
        $available = floor(max(0, (float) $stock['quantity'] - (float) $stock['reserved_quantity']));
        $quantity = round(min($remaining, $available), 3);
        if ($quantity <= 0) {
            continue;
        }
        $reserveQuery->execute([
            'quantity' => $quantity,
            'id' => (int) $stock['id'],
            'guard_quantity' => $quantity,
        ]);
        if ($reserveQuery->rowCount() !== 1) {
            throw new DomainException('Tồn khả dụng đã thay đổi; hãy tải lại và thử lại.');
        }
        $insertReservation->execute([
            'item_id' => $salesOrderItemId,
            'inventory_id' => (int) $stock['id'],
            'quantity' => $quantity,
        ]);
        $reservedTotal = round($reservedTotal + $quantity, 3);
        $remaining = round($remaining - $quantity, 3);
    }

    return $reservedTotal;
}

/**
 * Computes real-time system alerts for Navbar & Dashboard (FR-13).
 */
function getAlertSummary(?PDO $pdo): array
{
    $empty = [
        'total' => 0,
        'low_stock' => 0,
        'expiring' => 0,
        'expired' => 0,
        'pending_audits' => 0,
    ];
    if (
        $pdo === null
        || !canAccessPage('inventory')
    ) {
        return $empty;
    }

    try {

        $stockType = stockLookupWarehouseType();

        if ($stockType !== null) {

            $stmt = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM (
                     SELECT p.id
                     FROM inventory i
                     JOIN products p
                         ON p.id = i.product_id
                     JOIN warehouses w
                         ON w.id = i.warehouse_id
                     JOIN product_lots l
                         ON l.id = i.lot_id
                     WHERE w.type = ?
                       AND p.type = ?
                       AND p.status = 'ACTIVE'
                     GROUP BY p.id, p.min_stock
                     HAVING SUM(
                         CASE
                             WHEN l.qc_status = 'PASSED'
                              AND l.expiry_date >= CURDATE()
                              AND w.status = 'ACTIVE'
                              AND w.is_audit_locked = 0
                             THEN GREATEST(
                                 i.quantity - i.reserved_quantity,
                                 0
                             )
                             ELSE 0
                         END
                     ) < p.min_stock
                 ) AS low_skus"
            );

            $stmt->execute([
                $stockType,
                $stockType
            ]);

            $low = (int) $stmt->fetchColumn();

            $stmt = $pdo->prepare(
                "SELECT
                     COUNT(DISTINCT CASE
                         WHEN l.expiry_date BETWEEN CURDATE()
                         AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                         THEN l.id
                     END) AS expiring,

                     COUNT(DISTINCT CASE
                         WHEN l.expiry_date < CURDATE()
                         THEN l.id
                     END) AS expired

                 FROM inventory i

                 JOIN products p
                     ON p.id = i.product_id

                 JOIN warehouses w
                     ON w.id = i.warehouse_id

                 JOIN product_lots l
                     ON l.id = i.lot_id

                 WHERE w.type = ?
                   AND p.type = ?
                   AND i.quantity > 0"
            );

            $stmt->execute([
                $stockType,
                $stockType
            ]);

            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            $expiring = (int) ($row['expiring'] ?? 0);
            $expired = (int) ($row['expired'] ?? 0);

            return [
                'total' => $low + $expiring + $expired,
                'low_stock' => $low,
                'expiring' => $expiring,
                'expired' => $expired,
                'pending_audits' => 0
            ];
        }

        if (hasRole(ROLE_STAFF)) {
            $warehouseId = staffWarehouseId();

            $stmt = $pdo->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM (
                        SELECT p.id
                        FROM inventory i
                        INNER JOIN products p ON p.id = i.product_id
                        INNER JOIN product_lots l ON l.id = i.lot_id
                        INNER JOIN warehouses w ON w.id = i.warehouse_id
                        WHERE i.warehouse_id = :warehouse_low AND w.type <> 'DEFECTIVE_RETURN'
                        GROUP BY p.id, p.min_stock
                        HAVING SUM(
                            CASE
                                WHEN l.expiry_date >= CURDATE()
                                 AND l.qc_status = 'PASSED'
                                 AND w.is_audit_locked = 0
                                THEN GREATEST(
                                    i.quantity - i.reserved_quantity, 0
                                )
                                ELSE 0
                            END
                        ) < p.min_stock
                    ) low_skus) AS low_stock,

                    (SELECT COUNT(DISTINCT l.id)
                     FROM product_lots l
                     INNER JOIN inventory i ON i.lot_id = l.id
                     WHERE i.warehouse_id = :warehouse_expiring
                       AND i.quantity > 0
                       AND l.expiry_date BETWEEN CURDATE()
                           AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                    ) AS expiring,

                    (SELECT COUNT(DISTINCT l.id)
                     FROM product_lots l
                     INNER JOIN inventory i ON i.lot_id = l.id
                     WHERE i.warehouse_id = :warehouse_expired
                       AND i.quantity > 0
                       AND l.expiry_date < CURDATE()
                    ) AS expired"
            );

            $stmt->execute([
                'warehouse_low' => $warehouseId,
                'warehouse_expiring' => $warehouseId,
                'warehouse_expired' => $warehouseId,
            ]);

            $result = $stmt->fetch();

            $low = (int) $result['low_stock'];
            $expiring = (int) $result['expiring'];
            $expired = (int) $result['expired'];

            return [
                'total' => $low + $expiring + $expired,
                'low_stock' => $low,
                'expiring' => $expiring,
                'expired' => $expired,
                'pending_audits' => 0,
            ];
        }

        $row = $pdo->query(
            "SELECT
                (SELECT COUNT(*) FROM (
                    SELECT p.id
                    FROM products p
                    LEFT JOIN inventory i ON i.product_id = p.id AND i.warehouse_id IN (SELECT id FROM warehouses WHERE type <> 'DEFECTIVE_RETURN' AND status = 'ACTIVE' AND is_audit_locked = 0) AND i.lot_id IN (SELECT id FROM product_lots WHERE qc_status = 'PASSED' AND expiry_date >= CURDATE())
                    WHERE p.status = 'ACTIVE'
                    GROUP BY p.id, p.min_stock
                    HAVING COALESCE(SUM(i.quantity - i.reserved_quantity), 0) < p.min_stock
                ) low_skus) AS low_stock,
                (SELECT COUNT(DISTINCT l.id)
                 FROM product_lots l
                 INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0
                 WHERE l.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)) AS expiring,
                (SELECT COUNT(DISTINCT l.id)
                 FROM product_lots l
                 INNER JOIN inventory i ON i.lot_id = l.id AND i.quantity > 0
                 WHERE l.expiry_date < CURDATE()) AS expired,
                (SELECT COUNT(*) FROM inventory_audits WHERE status = 'WAITING_DIRECTOR') AS pending_audits"
        )->fetch();

        if (!$row) {
            return $empty;
        }
        $low = (int) $row['low_stock'];
        $expiring = (int) $row['expiring'];
        $expired = (int) $row['expired'];
        $audits = (int) $row['pending_audits'];

        return [
            'total' => $low + $expiring + $expired,
            'low_stock' => $low,
            'expiring' => $expiring,
            'expired' => $expired,
            'pending_audits' => $audits,
        ];
    } catch (Throwable $e) {
        error_log('Alert summary failed: ' . $e->getMessage());
        return $empty;
    }
}

/**
 * Trả về danh sách biên bản đang kiểm đếm (IN_PROGRESS) mà người dùng hiện tại được phân công đếm chéo.
 * Dùng để khóa tra cứu tồn kho nhằm giữ nguyên tắc kiểm đếm mù, chống gian lận.
 */
function getActiveAuditCountingAssignments(?PDO $pdo, int $userId): array
{
    if (!$pdo instanceof PDO || $userId <= 0) {
        return [];
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT a.id, a.audit_code, a.warehouse_id, w.code AS warehouse_code, w.name AS warehouse_name
             FROM inventory_audits a
             INNER JOIN warehouses w ON w.id = a.warehouse_id
             WHERE a.counter_user_id = :user_id
               AND a.status = 'IN_PROGRESS'
             ORDER BY a.id ASC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Active audit assignment check failed: ' . $e->getMessage());
        return [];
    }
}
