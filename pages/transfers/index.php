<?php

$pageTitle = 'Điều chuyển kho';

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';

requirePageAccess('transfers');

$pdo = Database::getConnection();

if (!$pdo instanceof PDO) {
    exit('Không kết nối được cơ sở dữ liệu.');
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$manager = hasRole(ROLE_MANAGER);
$staff = hasRole(ROLE_STAFF);
$staffWarehouse = staffWarehouseId();
$userId = (int)currentUser()['id'];

function transferRows(
    PDO $pdo,
    string $sql,
    array $params = []
): array {

    $q = $pdo->prepare($sql);
    $q->execute($params);

    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function transferRow(
    PDO $pdo,
    string $sql,
    array $params
): ?array {

    $rows = transferRows($pdo, $sql, $params);

    return $rows[0] ?? null;
}

function transferExec(
    PDO $pdo,
    string $sql,
    array $params = []
): void {

    $q = $pdo->prepare($sql);
    $q->execute($params);
}

function transferAssert($condition, string $message): void {

    if (!$condition) {
        throw new DomainException($message);
    }
}

function transferInteger($value, bool $allowZero = false): int {

    transferAssert(
        is_string($value) || is_int($value),
        'Số lượng không hợp lệ.'
    );

    $value = (string)$value;

    transferAssert(
        preg_match('/^\d+$/D', $value) === 1,
        'Số lượng phải là số nguyên.'
    );

    $number = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => $allowZero ? 0 : 1,
                'max_range' => 1000000000
            ]
        ]
    );

    transferAssert(
        $number !== false,
        'Số lượng nằm ngoài phạm vi cho phép.'
    );

    return $number;
}

function transferWarehouse(PDO $pdo, int $id): array {

    $warehouse = transferRow(
        $pdo,
        "SELECT w.*,
            EXISTS (
                SELECT 1
                FROM inventory_audits a
                WHERE a.warehouse_id = w.id
                  AND a.status IN (
                    'IN_PROGRESS',
                    'WAITING_MANAGER',
                    'WAITING_DIRECTOR'
                  )
            ) AS active_audit
         FROM warehouses w
         WHERE w.id = ?
         FOR UPDATE",
        [$id]
    );

    transferAssert(
        $warehouse
        && $warehouse['status'] === 'ACTIVE'
        && (int)$warehouse['is_audit_locked'] === 0
        && (int)$warehouse['active_audit'] === 0,
        'Kho đang kiểm kê hoặc không hoạt động.'
    );

    return $warehouse;
}

function transferLockPair(
    PDO $pdo,
    int $source,
    int $destination
): array {

    transferAssert(
        $source !== $destination,
        'Kho nguồn và kho đích phải khác nhau.'
    );

    $ids = [$source, $destination];

    sort($ids);

    $rows = [];

    foreach ($ids as $id) {
        $rows[$id] = transferWarehouse($pdo, $id);
    }

    return [
        $rows[$source],
        $rows[$destination]
    ];
}

function transferProduct(PDO $pdo, int $id): array {

    $product = transferRow(
        $pdo,
        "SELECT *
         FROM products
         WHERE id = ?
           AND status = 'ACTIVE'",
        [$id]
    );

    transferAssert(
        $product,
        'Mặt hàng không hợp lệ hoặc đã ngừng sử dụng.'
    );

    return $product;
}

function transferDefective(
    PDO $pdo,
    ?int $recordId,
    int $productId,
    int $sourceId
): ?array {

    if (!$recordId) {
        return null;
    }

    $record = transferRow(
        $pdo,
        "SELECT *
         FROM defective_returns
         WHERE id = ?
         FOR UPDATE",
        [$recordId]
    );

    transferAssert(
        $record
        && $record['status'] === 'QC_DONE'
        && (int)$record['product_id'] === $productId
        && (int)$record['lot_id'] > 0
        && (
            $record['source_warehouse_id'] === null
            || (int)$record['source_warehouse_id'] === $sourceId
        ),
        'Hồ sơ hàng lỗi chưa đạt điều kiện điều chuyển.'
    );

    return $record;
}

function transferCheckDefectiveLimit(
    PDO $pdo,
    array $record,
    int $additional = 0
): void {

    $row = transferRow(
        $pdo,
        "SELECT COALESCE(SUM(quantity), 0) AS used
         FROM defective_return_dispositions
         WHERE defective_return_id = ?",
        [(int)$record['id']]
    );

    $used = (float)$row['used'];

    $pending = sumPendingDefectiveDispositionQuantity(
        $pdo,
        (int)$record['id']
    );

    transferAssert(
        $used + $pending + $additional
            <= (float)$record['quantity'] + 0.0005,
        'Tổng điều chuyển vượt số lượng hồ sơ hàng lỗi.'
    );
}

function transferValidateRoute(
    array $source,
    array $destination,
    array $product,
    ?array $defective
): void {

    if ($defective !== null) {

        transferAssert(
            $destination['type'] === 'DEFECTIVE_RETURN'
            && $source['type'] !== 'DEFECTIVE_RETURN',
            'Hàng lỗi phải chuyển vào kho cách ly.'
        );

        return;
    }

    transferAssert(
        $source['type'] === $product['type']
        && $destination['type'] === $product['type']
        && $source['type'] !== 'DEFECTIVE_RETURN',
        'Điều chuyển thường chỉ được thực hiện giữa các kho cùng loại hàng.'
    );
}

function transferPositions(
    PDO $pdo,
    int $warehouse,
    int $product,
    ?array $defective = null,
    bool $lock = false
): array {

    $sql = "
        SELECT i.id,
               i.warehouse_id,
               i.location_id,
               i.product_id,
               i.lot_id,
               FLOOR(GREATEST(
                   i.quantity - i.reserved_quantity,
                   0
               )) AS available,
               wl.location_code,
               l.lot_number,
               l.expiry_date,
               l.qc_status,
               p.unit,
               p.type,
               COALESCE(
                   (
                       SELECT MIN(sm.created_at)
                       FROM stock_movements sm
                       WHERE sm.warehouse_id = i.warehouse_id
                         AND sm.location_id = i.location_id
                         AND sm.product_id = i.product_id
                         AND sm.lot_id = i.lot_id
                         AND sm.quantity_delta > 0
                   ),
                   l.created_at
               ) AS first_in

        FROM inventory i

        JOIN product_lots l
            ON l.id = i.lot_id
           AND l.product_id = i.product_id

        JOIN products p
            ON p.id = i.product_id

        JOIN warehouse_locations wl
            ON wl.id = i.location_id
           AND wl.warehouse_id = i.warehouse_id
           AND wl.status = 1

        WHERE i.warehouse_id = ?
          AND i.product_id = ?
          AND i.quantity - i.reserved_quantity >= 1
    ";

    $params = [$warehouse, $product];

    if ($defective !== null) {

        $sql .= " AND i.lot_id = ?";
        $params[] = (int)$defective['lot_id'];

        if ($defective['source_location_id'] !== null) {

            $sql .= " AND i.location_id = ?";
            $params[] =
                (int)$defective['source_location_id'];
        }

    } else {

        $sql .= "
            AND l.qc_status = 'PASSED'
            AND l.expiry_date >= CURDATE()
        ";
    }

    $sql .= "
        ORDER BY
            CASE
                WHEN p.type = 'RAW_MATERIAL'
                THEN l.expiry_date
                ELSE NULL
            END,
            first_in,
            l.id,
            i.id
    ";

    if ($lock) {
        $sql .= " FOR UPDATE";
    }

    return transferRows($pdo, $sql, $params);
}

function transferItems(PDO $pdo, int $id): array {

    return transferRows(
        $pdo,
        "SELECT ti.*,
                p.sku,
                p.name,
                p.unit,
                l.lot_number,
                l.expiry_date,
                fl.location_code AS source_location,
                tl.location_code AS destination_location

         FROM stock_transfer_items ti

         JOIN products p
            ON p.id = ti.product_id

         JOIN product_lots l
            ON l.id = ti.lot_id

         JOIN warehouse_locations fl
            ON fl.id = ti.from_location_id

         LEFT JOIN warehouse_locations tl
            ON tl.id = ti.to_location_id

         WHERE ti.transfer_id = ?
         ORDER BY ti.id",
        [$id]
    );
}

function transferRequested(
    array $transfer,
    array $items
): array {

    if ($transfer['requested_product_id'] !== null) {

        return [
            (int)$transfer['requested_product_id'],
            (int)$transfer['requested_quantity']
        ];
    }

    // Tuong thich phieu cu.
    $products = array_unique(
        array_column($items, 'product_id')
    );

    transferAssert(
        count($products) === 1,
        'Phiếu cũ có nhiều mặt hàng. Không thể duyệt theo luồng mới; hãy từ chối và lập các yêu cầu riêng.'
    );

    return [
        (int)reset($products),
        (int)array_sum(
            array_column($items, 'quantity')
        )
    ];
}

function transferTotals(
    array $transfer,
    array $items
): array {

    $out = 0;
    $in = 0;

    foreach ($items as $item) {

        $out += (int)$item['quantity'];

        $in += (int)(
            $item['received_quantity']
            ?? (
                $transfer['status'] === 'COMPLETED'
                ? $item['quantity']
                : 0
            )
        );
    }

    return [
        (int)($transfer['requested_quantity'] ?? $out),
        $out,
        $in
    ];
}

function transferReceiveLocation(
    PDO $pdo,
    int $warehouseId,
    int $locationId,
    int $productId,
    int $quantity,
    string $warehouseType
): void {

    $location = transferRow(
        $pdo,
        "SELECT *
         FROM warehouse_locations
         WHERE id = ?
           AND warehouse_id = ?
           AND status = 1
         FOR UPDATE",
        [$locationId, $warehouseId]
    );

    transferAssert(
        $location,
        'Vị trí nhập không thuộc kho đích.'
    );

    // Kiem tra tai trong kho thanh pham.
    if (
        $warehouseType !== 'FINISHED_GOODS'
        || $quantity === 0
    ) {
        return;
    }

    $product = transferProduct($pdo, $productId);

    $weight = (float)($product['storage_weight_kg'] ?? 0);

    transferAssert(
        $weight > 0
        && (float)$location['max_weight_kg'] > 0,
        'Chưa thiết lập trọng lượng mỗi thùng hoặc sức chứa vị trí.'
    );

    $stock = transferRow(
        $pdo,
        "SELECT
            COALESCE(SUM(
                i.quantity * p.storage_weight_kg
            ), 0) AS used_kg,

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
           AND i.quantity > 0",
        [$locationId]
    );

    $pending = transferRow(
        $pdo,
        "SELECT
            COALESCE(SUM(
                ri.quantity * p.storage_weight_kg
            ), 0) AS used_kg,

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
           AND r.status IN ('PENDING','APPROVED')",
        [$locationId]
    );

    transferAssert(
        (int)$stock['unknown_weight'] === 0
        && (int)$pending['unknown_weight'] === 0,
        'Vị trí có hàng chưa xác định trọng lượng.'
    );

    $free = max(
        0,
        (float)$location['max_weight_kg']
        - (float)$stock['used_kg']
        - (float)$pending['used_kg']
    );

    $capacity = (int)floor($free / $weight);

    transferAssert(
        $quantity <= $capacity,
        'Vị trí chỉ còn sức chứa '
        . $capacity . ' thùng.'
    );
}

function transferFinishDefective(
    PDO $pdo,
    array $transfer,
    int $received,
    int $userId
): void {

    if (
        !$transfer['defective_return_id']
        || $received <= 0
    ) {
        return;
    }

    $recordId = (int)$transfer['defective_return_id'];

    transferExec(
        $pdo,
        "INSERT INTO defective_return_dispositions
         (
             defective_return_id,
             disposition,
             quantity,
             document_type,
             document_code,
             created_by
         )
         VALUES (
             ?, 'MOVE_TO_DEFECTIVE', ?,
             'TRANSFER', ?, ?
         )",
        [
            $recordId,
            $received,
            $transfer['transfer_code'],
            $userId
        ]
    );

    $summary = transferRow(
        $pdo,
        "SELECT COUNT(DISTINCT disposition) AS types,
                MIN(disposition) AS disposition
         FROM defective_return_dispositions
         WHERE defective_return_id = ?",
        [$recordId]
    );

    transferExec(
        $pdo,
        "UPDATE defective_returns
         SET disposition = ?
         WHERE id = ?
           AND status = 'QC_DONE'",
        [
            (int)$summary['types'] > 1
                ? 'MULTIPLE'
                : $summary['disposition'],
            $recordId
        ]
    );
}

function transferStage(array $transfer): string {

    if ($transfer['status'] === 'PENDING') {

        return $transfer['approved_by'] === null
            ? 'PENDING'
            : 'READY';
    }

    if (
        $transfer['status'] === 'IN_TRANSIT'
        && $transfer['received_at'] !== null
    ) {
        return 'DISCREPANCY';
    }

    return $transfer['status'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        transferAssert(
            isValidCsrfToken(
                $_POST['csrf_token'] ?? null
            ),
            'Phiên làm việc không hợp lệ.'
        );

        $action = $_POST['action'] ?? '';
        $pdo->beginTransaction();

        // =====================================
        // BUOC 1: DE XUAT DIEU CHUYEN
        // =====================================

                // TRANSFER_ROLE_SEPARATION_V2

        if ($action === 'direct_assign') {

            if (!$manager) {
                throw new DomainException(
                    'Chỉ quản lý kho được chỉ định điều chuyển.'
                );
            }

            $directSourceId = filter_var(
                $_POST['source_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $directDestinationId = filter_var(
                $_POST['destination_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $directProductId = filter_var(
                $_POST['product_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $directQuantity = filter_var(
                $_POST['quantity'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => [
                    'min_range' => 1,
                    'max_range' => 2147483647
                ]]
            );

            $directNotes = is_string($_POST['notes'] ?? null)
                ? trim($_POST['notes'])
                : '';

            if (
                $directSourceId === false
                || $directDestinationId === false
                || $directProductId === false
                || $directQuantity === false
                || $directSourceId === $directDestinationId
                || $directNotes === ''
                || mb_strlen($directNotes, 'UTF-8') > 500
            ) {
                throw new DomainException(
                    'Thông tin chỉ định điều chuyển không hợp lệ.'
                );
            }

            $directProduct = transferRow(
                $pdo,
                "SELECT id, type, status
                 FROM products
                 WHERE id = ?",
                [$directProductId]
            );

            if (
                !$directProduct
                || $directProduct['status'] !== 'ACTIVE'
            ) {
                throw new DomainException(
                    'Mặt hàng không hợp lệ.'
                );
            }

            $directWarehouses = $pdo->prepare(
                "SELECT id, type, status, is_audit_locked
                 FROM warehouses
                 WHERE id IN (?, ?)
                 ORDER BY id
                 FOR UPDATE"
            );

            $directWarehouses->execute([
                $directSourceId,
                $directDestinationId
            ]);

            $directRows = $directWarehouses->fetchAll(
                PDO::FETCH_ASSOC
            );

            if (count($directRows) !== 2) {
                throw new DomainException(
                    'Không tìm thấy đầy đủ kho nguồn và kho đích.'
                );
            }

            foreach ($directRows as $directWarehouse) {

                if (
                    $directWarehouse['status'] !== 'ACTIVE'
                    || (int)$directWarehouse['is_audit_locked'] === 1
                ) {
                    throw new DomainException(
                        'Kho đang ngừng hoạt động hoặc đang kiểm kê.'
                    );
                }

                if (
                    $directWarehouse['type'] !==
                    $directProduct['type']
                ) {
                    throw new DomainException(
                        'Loại kho không phù hợp với mặt hàng. Hàng lỗi phải xử lý theo hồ sơ hàng lỗi đã QC.'
                    );
                }
            }

            $directCode = generateDocCode('DC');
            $directUserId = (int)currentUser()['id'];

            $directInsert = $pdo->prepare(
                "INSERT INTO stock_transfers (
                    transfer_code,
                    from_warehouse_id,
                    to_warehouse_id,
                    requested_product_id,
                    requested_quantity,
                    created_by,
                    status,
                    notes
                )
                VALUES (?, ?, NULL, ?, ?, ?, 'PENDING', ?)"
            );

            $directInsert->execute([
                $directCode,
                $directSourceId,
                $directProductId,
                $directQuantity,
                $directUserId,
                $directNotes
            ]);

            $directTransferId = (int)$pdo->lastInsertId();

            logStatusHistory(
                $pdo,
                'STOCK_TRANSFER',
                $directCode,
                null,
                'PENDING',
                'Kho',
                'Quản lý kho chủ động chỉ định điều chuyển'
            );

            // Dung lai nghiep vu duyet hien co.
            // Khong tu tru ton kho tai day.

            $_POST['transfer_id'] = $directTransferId;
            $_POST['source_id'] = $directSourceId;
            $_POST['destination_id'] = $directDestinationId;

            $action = 'approve';
        }

        if ($action === 'propose') {

            if (!$staff || $manager || (int)$staffWarehouse <= 0) {
                throw new DomainException(
                    'Chỉ nhân viên kho được gửi đề xuất điều chuyển.'
                );
            }

            // Kho de xuat lay tu tai khoan dang nhap.
            // Khong tin tuong kho do trinh duyet gui len.

            $_POST['source_id'] = (int)$staffWarehouse;

            unset(
                $_POST['destination_id'],
                $_POST['from_warehouse_id'],
                $_POST['to_warehouse_id'],
                $_POST['approved_by']
            );


            transferAssert(
                $manager || $staff,
                'Không có quyền đề xuất.'
            );

            $sourceId = $staff
                ? (int)$staffWarehouse
                : transferInteger(
                    $_POST['source_id'] ?? ''
                );

            $source = transferWarehouse(
                $pdo,
                $sourceId
            );

            $productId = transferInteger(
                $_POST['product_id'] ?? ''
            );

            $product = transferProduct(
                $pdo,
                $productId
            );

            $quantity = transferInteger(
                $_POST['quantity'] ?? ''
            );

            $reason = trim(
                (string)($_POST['notes'] ?? '')
            );

            transferAssert(
                $reason !== ''
                && mb_strlen($reason) <= 500,
                'Cần nhập lý do điều chuyển.'
            );

            $defectiveId = null;

            $defectiveCode = trim(
                (string)(
                    $_POST['defective_code'] ?? ''
                )
            );

            if ($defectiveCode !== '') {

                $record = transferRow(
                    $pdo,
                    "SELECT id
                     FROM defective_returns
                     WHERE record_code = ?",
                    [$defectiveCode]
                );

                transferAssert(
                    $record,
                    'Không tìm thấy hồ sơ hàng lỗi.'
                );

                $defectiveId = (int)$record['id'];

                $record = transferDefective(
                    $pdo,
                    $defectiveId,
                    $productId,
                    $sourceId
                );

                transferCheckDefectiveLimit(
                    $pdo,
                    $record,
                    $quantity
                );

            } else {

                transferAssert(
                    $source['type'] === $product['type'],
                    'Mặt hàng không phù hợp loại kho.'
                );
            }

            $code = generateDocCode('DC');

            transferExec(
                $pdo,
                "INSERT INTO stock_transfers
                 (
                     transfer_code,
                     from_warehouse_id,
                     to_warehouse_id,
                     requested_product_id,
                     requested_quantity,
                     defective_return_id,
                     created_by,
                     status,
                     notes
                 )
                 VALUES (
                     ?, ?, NULL, ?, ?, ?, ?,
                     'PENDING', ?
                 )",
                [
                    $code,
                    $sourceId,
                    $productId,
                    $quantity,
                    $defectiveId,
                    $userId,
                    $reason
                ]
            );

            $id = (int)$pdo->lastInsertId();

            logStatusHistory(
                $pdo,
                'STOCK_TRANSFER',
                $code,
                null,
                'PENDING',
                'Kho',
                $reason
            );

            logAudit(
                $pdo,
                'CREATE',
                'STOCK_TRANSFER',
                (string)$id
            );

        } else {

            $id = transferInteger(
                $_POST['transfer_id'] ?? ''
            );

            $transfer = transferRow(
                $pdo,
                "SELECT *
                 FROM stock_transfers
                 WHERE id = ?
                 FOR UPDATE",
                [$id]
            );

            transferAssert(
                $transfer,
                'Không tìm thấy phiếu điều chuyển.'
            );

            $stage = transferStage($transfer);
            $next = $stage;

            $items = transferItems($pdo, $id);

            // =================================
            // BUOC 2 - 3: QUAN LY CHI DINH VA DUYET
            // =================================

            if ($action === 'approve') {

                transferAssert(
                    $manager && $stage === 'PENDING',
                    'Chỉ quản lý được duyệt phiếu đang chờ.'
                );

                [$productId, $quantity] =
                    transferRequested($transfer, $items);

                $sourceId = transferInteger(
                    $_POST['source_id'] ?? ''
                );

                $destinationId = transferInteger(
                    $_POST['destination_id'] ?? ''
                );

                [$source, $destination] =
                    transferLockPair(
                        $pdo,
                        $sourceId,
                        $destinationId
                    );

                $product = transferProduct(
                    $pdo,
                    $productId
                );

                $record = transferDefective(
                    $pdo,
                    $transfer['defective_return_id'] !== null
                        ? (int)$transfer['defective_return_id']
                        : null,
                    $productId,
                    $sourceId
                );

                transferValidateRoute(
                    $source,
                    $destination,
                    $product,
                    $record
                );

                if ($record) {
                    transferCheckDefectiveLimit(
                        $pdo,
                        $record
                    );
                }

                $positions = transferPositions(
                    $pdo,
                    $sourceId,
                    $productId,
                    $record,
                    true
                );

                $available = array_sum(
                    array_column($positions, 'available')
                );

                transferAssert(
                    $available >= $quantity,
                    'Kho nguồn không đủ hàng khả dụng. Hiện có: '
                    . $available
                );

                transferExec(
                    $pdo,
                    "UPDATE stock_transfers
                     SET from_warehouse_id = ?,
                         to_warehouse_id = ?,
                         requested_product_id = ?,
                         requested_quantity = ?,
                         approved_by = ?
                     WHERE id = ?",
                    [
                        $sourceId,
                        $destinationId,
                        $productId,
                        $quantity,
                        $userId,
                        $id
                    ]
                );

                // Khong thay doi inventory.
                $next = 'READY';

            } elseif ($action === 'reject') {

                transferAssert(
                    $manager
                    && in_array(
                        $stage,
                        ['PENDING','READY'],
                        true
                    ),
                    'Không thể từ chối phiếu này.'
                );

                $reason = trim(
                    (string)($_POST['reason'] ?? '')
                );

                transferAssert(
                    $reason !== ''
                    && mb_strlen($reason) <= 500,
                    'Phải nhập lý do từ chối.'
                );

                transferExec(
                    $pdo,
                    "UPDATE stock_transfers
                     SET status = 'REJECTED',
                         resolution_note = ?
                     WHERE id = ?",
                    [$reason, $id]
                );

                $next = 'REJECTED';

            // =================================
            // BUOC 4 - 6: NHAN VIEN KHO NGUON
            // =================================

            } elseif ($action === 'dispatch') {

                transferAssert(
                    $staff
                    && $stage === 'READY'
                    && (int)$staffWarehouse
                        === (int)$transfer['from_warehouse_id'],
                    'Chỉ nhân viên kho nguồn được thực xuất.'
                );

                $sourceId =
                    (int)$transfer['from_warehouse_id'];

                $destinationId =
                    (int)$transfer['to_warehouse_id'];

                [$source, $destination] =
                    transferLockPair(
                        $pdo,
                        $sourceId,
                        $destinationId
                    );

                [$productId, $requested] =
                    transferRequested($transfer, $items);

                $product = transferProduct(
                    $pdo,
                    $productId
                );

                $record = transferDefective(
                    $pdo,
                    $transfer['defective_return_id'] !== null
                        ? (int)$transfer['defective_return_id']
                        : null,
                    $productId,
                    $sourceId
                );

                transferValidateRoute(
                    $source,
                    $destination,
                    $product,
                    $record
                );

                if ($record) {
                    transferCheckDefectiveLimit(
                        $pdo,
                        $record
                    );
                }

                $positions = transferPositions(
                    $pdo,
                    $sourceId,
                    $productId,
                    $record,
                    true
                );

                $submitted = $_POST['out_qty'] ?? [];

                transferAssert(
                    is_array($submitted),
                    'Chi tiết thực xuất không hợp lệ.'
                );

                $selected = [];
                $total = 0;
                $earlierRemaining = false;

                foreach ($positions as $position) {

                    $positionId = (int)$position['id'];

                    $raw = $submitted[$positionId] ?? '';

                    unset($submitted[$positionId]);

                    $quantity = $raw === ''
                        ? 0
                        : transferInteger($raw, true);

                    $available =
                        (int)$position['available'];

                    transferAssert(
                        $quantity <= $available,
                        'Thực xuất vượt tồn khả dụng.'
                    );

                    if ($quantity > 0) {

                        transferAssert(
                            !$earlierRemaining,
                            'Phải ưu tiên lô/vị trí đứng trước theo FEFO hoặc FIFO.'
                        );

                        $selected[] = [
                            'position' => $position,
                            'quantity' => $quantity
                        ];

                        $total += $quantity;
                    }

                    if ($quantity < $available) {
                        $earlierRemaining = true;
                    }
                }

                foreach ($submitted as $raw) {

                    transferAssert(
                        $raw === '' || $raw === '0',
                        'Lô hoặc vị trí đã thay đổi, hãy tải lại trang.'
                    );
                }

                transferAssert(
                    $total > 0 && $total <= $requested,
                    'Tổng thực xuất phải từ 1 đến số lượng được duyệt.'
                );

                // Phieu cu PENDING chi chua dong hang du kien.
                // Khong sua phieu da xuat hoac da hoan thanh.
                transferExec(
                    $pdo,
                    "DELETE FROM stock_transfer_items
                     WHERE transfer_id = ?",
                    [$id]
                );

                foreach ($selected as $entry) {

                    $position = $entry['position'];
                    $quantity = $entry['quantity'];

                    transferExec(
                        $pdo,
                        "INSERT INTO stock_transfer_items
                         (
                             transfer_id,
                             product_id,
                             lot_id,
                             from_location_id,
                             to_location_id,
                             quantity
                         )
                         VALUES (?, ?, ?, ?, NULL, ?)",
                        [
                            $id,
                            $productId,
                            (int)$position['lot_id'],
                            (int)$position['location_id'],
                            $quantity
                        ]
                    );

                    $change = adjustInventoryStock(
                        $pdo,
                        $sourceId,
                        (int)$position['location_id'],
                        $productId,
                        (int)$position['lot_id'],
                        -(float)$quantity
                    );

                    recordStockMovement(
                        $pdo,
                        'TRANSFER_OUT',
                        $sourceId,
                        (int)$position['location_id'],
                        $productId,
                        (int)$position['lot_id'],
                        $change['before'],
                        $change['after'],
                        'STOCK_TRANSFER',
                        $id,
                        $transfer['transfer_code'],
                        'Nhân viên xác nhận thực xuất'
                    );
                }

                transferExec(
                    $pdo,
                    "UPDATE stock_transfers
                     SET status = 'IN_TRANSIT',
                         dispatched_by = ?,
                         transfer_date = NOW()
                     WHERE id = ?",
                    [$userId, $id]
                );

                $next = 'IN_TRANSIT';

            // =================================
            // BUOC 7 - 8: NHAN VIEN KHO DICH
            // =================================

            } elseif ($action === 'receive') {

                transferAssert(
                    $staff
                    && $stage === 'IN_TRANSIT'
                    && (int)$staffWarehouse
                        === (int)$transfer['to_warehouse_id'],
                    'Chỉ nhân viên kho đích được xác nhận thực nhận.'
                );

                $destinationId =
                    (int)$transfer['to_warehouse_id'];

                $destination = transferWarehouse(
                    $pdo,
                    $destinationId
                );

                transferAssert(
                    count($items) > 0,
                    'Phiếu không có hàng đã xuất.'
                );

                $totalReceived = 0;
                $totalOut = 0;

                foreach ($items as $item) {

                    $itemId = (int)$item['id'];

                    $quantity = transferInteger(
                        $_POST['in_qty'][$itemId] ?? '',
                        true
                    );

                    $out = (int)$item['quantity'];

                    transferAssert(
                        $quantity <= $out,
                        'Thực nhận vượt thực xuất. Báo quản lý kiểm tra riêng hàng thừa trước khi nhập.'
                    );

                    $locationId = null;

                    if ($quantity > 0) {

                        $locationId = transferInteger(
                            $_POST['location_id'][$itemId] ?? ''
                        );

                        if ($destination['type'] !== 'DEFECTIVE_RETURN') {

                            $lot = transferRow(
                                $pdo,
                                "SELECT qc_status, expiry_date
                                 FROM product_lots
                                 WHERE id = ?
                                 FOR UPDATE",
                                [(int)$item['lot_id']]
                            );

                            transferAssert(
                                $lot
                                && $lot['qc_status'] === 'PASSED'
                                && $lot['expiry_date'] >= date('Y-m-d'),
                                'Lô không còn đạt điều kiện nhập kho thường. Báo quản lý và QC xử lý.'
                            );
                        }

                        transferReceiveLocation(
                            $pdo,
                            $destinationId,
                            $locationId,
                            (int)$item['product_id'],
                            $quantity,
                            $destination['type']
                        );

                        $change = adjustInventoryStock(
                            $pdo,
                            $destinationId,
                            $locationId,
                            (int)$item['product_id'],
                            (int)$item['lot_id'],
                            (float)$quantity
                        );

                        recordStockMovement(
                            $pdo,
                            'TRANSFER_IN',
                            $destinationId,
                            $locationId,
                            (int)$item['product_id'],
                            (int)$item['lot_id'],
                            $change['before'],
                            $change['after'],
                            'STOCK_TRANSFER',
                            $id,
                            $transfer['transfer_code'],
                            'Nhân viên xác nhận thực nhận'
                        );
                    }

                    transferExec(
                        $pdo,
                        "UPDATE stock_transfer_items
                         SET received_quantity = ?,
                             to_location_id = ?
                         WHERE id = ?
                           AND transfer_id = ?",
                        [
                            $quantity,
                            $locationId,
                            $itemId,
                            $id
                        ]
                    );

                    $totalOut += $out;
                    $totalReceived += $quantity;
                }

                $requested = (int)(
                    $transfer['requested_quantity']
                    ?? $totalOut
                );

                $discrepancy =
                    $totalReceived !== $totalOut
                    || $totalOut !== $requested;

                $note = trim(
                    (string)($_POST['receive_note'] ?? '')
                );

                transferAssert(
                    !$discrepancy || $note !== '',
                    'Có chênh lệch. Phải ghi nhận lý do.'
                );

                transferAssert(
                    mb_strlen($note) <= 500,
                    'Ghi chú quá dài.'
                );

                transferExec(
                    $pdo,
                    "UPDATE stock_transfers
                     SET status = ?,
                         received_by = ?,
                         received_at = NOW(),
                         resolution_note = ?
                     WHERE id = ?",
                    [
                        $discrepancy
                            ? 'IN_TRANSIT'
                            : 'COMPLETED',
                        $userId,
                        $note,
                        $id
                    ]
                );

                if (!$discrepancy) {

                    transferFinishDefective(
                        $pdo,
                        $transfer,
                        $totalReceived,
                        $userId
                    );
                }

                $next = $discrepancy
                    ? 'DISCREPANCY'
                    : 'COMPLETED';

            // =================================
            // BUOC 9: QUAN LY XU LY CHENH LECH
            // =================================

            } elseif ($action === 'resolve') {

                transferAssert(
                    $manager
                    && $stage === 'DISCREPANCY',
                    'Không có quyền xử lý chênh lệch.'
                );

                $reason = trim(
                    (string)($_POST['reason'] ?? '')
                );

                transferAssert(
                    $reason !== ''
                    && mb_strlen($reason) <= 500,
                    'Phải ghi rõ kết quả xác minh chênh lệch.'
                );

                [$requested, $out, $received] =
                    transferTotals($transfer, $items);

                transferExec(
                    $pdo,
                    "UPDATE stock_transfers
                     SET status = 'COMPLETED',
                         resolution_note = CONCAT(
                             COALESCE(resolution_note, ''),
                             '\nQuản lý xác minh: ',
                             ?
                         )
                     WHERE id = ?",
                    [$reason, $id]
                );

                transferFinishDefective(
                    $pdo,
                    $transfer,
                    $received,
                    $userId
                );

                // Khong tu dong tang hoac giam ton.
                // Neu tim thay hang sau do, phai lap
                // chung tu nghiep vu rieng.

                $next = 'COMPLETED';

            } else {

                throw new DomainException(
                    'Thao tác không hợp lệ.'
                );
            }

            logStatusHistory(
                $pdo,
                'STOCK_TRANSFER',
                $transfer['transfer_code'],
                $stage,
                $next,
                'Kho'
            );

            logAudit(
                $pdo,
                strtoupper($action),
                'STOCK_TRANSFER',
                (string)$id,
                [
                    'from' => $stage,
                    'to' => $next
                ]
            );
        }

        $pdo->commit();

        setFlashMessage(
            'success',
            'Đã cập nhật nghiệp vụ điều chuyển.'
        );

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        setFlashMessage(
            'warning',
            $e instanceof DomainException
                ? $e->getMessage()
                : 'Không thể thực hiện điều chuyển. Kiểm tra nhật ký hệ thống.'
        );
    }

    header(
        'Location: ' . BASE_URL . '/pages/transfers/'
    );

    exit;
}

// =============================================
// GIAO DIEN
// =============================================

$warehouses = transferRows(
    $pdo,
    "SELECT id, code, name, type
     FROM warehouses
     WHERE status = 'ACTIVE'
       AND is_audit_locked = 0
     ORDER BY code"
);

$products = transferRows(
    $pdo,
    "SELECT id, sku, name, unit, type
     FROM products
     WHERE status = 'ACTIVE'
     ORDER BY sku"
);

$sql = "
    SELECT t.*,
           fw.code AS source_code,
           tw.code AS destination_code,
           u.fullname AS creator,
           p.sku,
           p.name AS product_name,
           dr.record_code AS defective_code

    FROM stock_transfers t

    JOIN warehouses fw
        ON fw.id = t.from_warehouse_id

    LEFT JOIN warehouses tw
        ON tw.id = t.to_warehouse_id

    JOIN users u
        ON u.id = t.created_by

    LEFT JOIN products p
        ON p.id = t.requested_product_id

    LEFT JOIN defective_returns dr
        ON dr.id = t.defective_return_id
";

$params = [];

if ($staff) {

    $sql .= "
        WHERE (
            t.from_warehouse_id = ?
            OR t.to_warehouse_id = ?
        )
    ";

    $params = [
        $staffWarehouse,
        $staffWarehouse
    ];
}

$sql .= "
    ORDER BY
        CASE
            WHEN t.status IN ('PENDING','IN_TRANSIT')
            THEN 0 ELSE 1
        END,
        t.id DESC
    LIMIT 100
";

$transfers = transferRows($pdo, $sql, $params);

$locations = [];

if ($staff) {

    $locations = transferRows(
        $pdo,
        "SELECT id, location_code, max_weight_kg
         FROM warehouse_locations
         WHERE warehouse_id = ?
           AND status = 1
         ORDER BY location_code",
        [$staffWarehouse]
    );
}

$labels = [
    'PENDING' => 'Chờ phê duyệt',
    'READY' => 'Đã duyệt - Chờ xuất',
    'IN_TRANSIT' => 'Đang vận chuyển',
    'DISCREPANCY' => 'Chờ xử lý chênh lệch',
    'COMPLETED' => 'Hoàn thành',
    'REJECTED' => 'Đã từ chối'
];

$colors = [
    'PENDING' => 'warning',
    'READY' => 'primary',
    'IN_TRANSIT' => 'info',
    'DISCREPANCY' => 'danger',
    'COMPLETED' => 'success',
    'REJECTED' => 'secondary'
];

$flash = consumeFlashMessage();

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';

?>

<div class="page-container">

    <h4 class="fw-bold">
        <i class="fa-solid fa-arrow-right-arrow-left me-2"></i>
        Điều chuyển nội bộ 11 kho
    </h4>

    <p class="text-muted">
        Đề xuất → Điều phối và duyệt → Thực xuất
        → Thực nhận → Xử lý chênh lệch.
    </p>

    <?php if ($flash): ?>
        <div class="alert alert-<?= wmsEsc($flash['type']) ?>">
            <?= wmsEsc($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <h5 class="fw-bold mb-3">
                <?php if ($manager): ?>
                    Chỉ định điều chuyển nội bộ
                <?php else: ?>
                    Đề xuất nhu cầu điều chuyển
                <?php endif; ?>
            </h5>

            <?php if ($manager): ?>
                <div class="alert alert-info">
                    Quản lý kho chủ động chỉ định kho nguồn,
                    kho đích và số lượng điều chuyển.
                    Tồn kho chỉ thay đổi khi nhân viên
                    xác nhận thực xuất và thực nhận.
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    Nhân viên chỉ đề xuất nhu cầu tại kho
                    được phân công. Quản lý kho sẽ quyết định
                    kho nguồn và kho đích.
                </div>
            <?php endif; ?>

            <form method="post" class="row g-3">

                <?= csrfField() ?>

                <input type="hidden"
                       name="action"
                       value="<?= $manager ? 'direct_assign' : 'propose' ?>">

                <?php if ($manager): ?>

                    <div class="col-md-6">

                        <label class="form-label">
                            Kho nguồn điều chuyển *
                        </label>

                        <select name="source_id"
                                class="form-select"
                                required>

                            <option value="">-- Chọn kho xuất --</option>

                            <?php foreach ($warehouses as $w): ?>

                                <option value="<?= (int)$w['id'] ?>">
                                    <?= wmsEsc($w['code'] . ' - ' . $w['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Kho đích điều chuyển *
                        </label>

                        <select name="destination_id"
                                class="form-select"
                                required>

                            <option value="">-- Chọn kho nhận --</option>

                            <?php foreach ($warehouses as $w): ?>

                                <option value="<?= (int)$w['id'] ?>">
                                    <?= wmsEsc($w['code'] . ' - ' . $w['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                <?php else: ?>

                    <div class="col-md-12">

                        <label class="form-label">
                            Kho lập đề xuất
                        </label>

                        <?php foreach ($warehouses as $w): ?>

                            <?php if ((int)$w['id'] === (int)$staffWarehouse): ?>

                                <div class="form-control bg-light">
                                    <?= wmsEsc($w['code'] . ' - ' . $w['name']) ?>
                                </div>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <div class="col-md-5">

                    <label class="form-label">Mặt hàng</label>

                    <select class="form-select"
                            name="product_id"
                            required>

                        <option value="">-- Chọn mặt hàng --</option>

                        <?php foreach ($products as $p): ?>

                            <option value="<?= (int)$p['id'] ?>">
                                <?= wmsEsc(
                                    $p['sku'] . ' - '
                                    . $p['name'] . ' (' . $p['unit'] . ')'
                                ) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-3">

                    <label class="form-label">
                        <?= $manager
                            ? 'Số lượng chỉ định điều chuyển'
                            : 'Số lượng đề xuất' ?>
                    </label>

                    <input type="number"
                           min="1"
                           step="1"
                           name="quantity"
                           class="form-control"
                           required>

                </div>

                <?php if (!$manager): ?>
<div class="col-md-4">

                    <label class="form-label">
                        Mã hồ sơ hàng lỗi (nếu có)
                    </label>

                    <input class="form-control"
                           name="defective_code"
                           maxlength="50">

                </div>
<?php endif; ?>

                <div class="col-md-8">

                    <label class="form-label">
                        Lý do điều chuyển
                    </label>

                    <input class="form-control"
                           name="notes"
                           maxlength="500"
                           required>

                </div>

                <div class="col-12">

                    <button class="btn btn-primary">

                        <i class="fa-solid fa-plus me-1"></i>
                        <?= $manager
                            ? 'Chỉ định và phê duyệt điều chuyển'
                            : 'Gửi đề xuất' ?>

                    </button>

                </div>

            </form>

        </div>

    </div>

    <h5 class="fw-bold mb-3">Danh sách điều chuyển</h5>

    <?php foreach ($transfers as $t): ?>

        <?php

        $id = (int)$t['id'];

        $stage = transferStage($t);

        $items = transferItems($pdo, $id);

        [$requested, $out, $received] =
            transferTotals($t, $items);

        ?>

        <div class="card border shadow-sm mb-3">

            <div class="card-body">

                <div class="d-flex flex-wrap
                            justify-content-between gap-2 mb-3">

                    <div>

                        <h6 class="fw-bold">
                            <?= wmsEsc($t['transfer_code']) ?>
                        </h6>

                        <div class="text-muted small">

                            <?php if ($stage === 'PENDING'): ?>
                                Kho đề xuất:
                                <?= wmsEsc($t['source_code']) ?>
                            <?php else: ?>
                                Kho nguồn:
                                <?= wmsEsc($t['source_code']) ?>
                            <?php endif; ?>
                            →
                            <?= wmsEsc(
                                $t['destination_code']
                                    ?? 'Chưa chỉ định'
                            ) ?>

                        </div>

                        <div class="small">
                            Người đề xuất:
                            <?= wmsEsc($t['creator']) ?>
                        </div>

                    </div>

                    <div>

                        <span class="badge text-bg-<?= $colors[$stage] ?? 'secondary' ?>">

                            <?= wmsEsc($labels[$stage] ?? $stage) ?>

                        </span>

                    </div>

                </div>

                <div class="fw-semibold mb-2">

                    <?= wmsEsc(
                        $t['product_name']
                        ?? ($items[0]['name'] ?? '')
                    ) ?>

                </div>

                <?php if ($t['defective_code']): ?>

                    <div class="small text-danger">
                        Hồ sơ hàng lỗi:
                        <?= wmsEsc($t['defective_code']) ?>
                    </div>

                <?php endif; ?>

                <div class="row g-2 mb-3">

                    <div class="col-md-4">

                        <div class="border rounded p-2">
                            Số lượng đề xuất
                            <div class="fw-bold">
                                <?= number_format($requested, 0, ',', '.') ?>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-4">

                        <div class="border rounded p-2">
                            Đã thực xuất
                            <div class="fw-bold">
                                <?= in_array($stage, ['PENDING','READY','REJECTED'], true)
                                    ? 0
                                    : number_format($out, 0, ',', '.') ?>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-4">

                        <div class="border rounded p-2">
                            Đã thực nhận
                            <div class="fw-bold">
                                <?= number_format($received, 0, ',', '.') ?>
                            </div>
                        </div>

                    </div>

                </div>

                <p class="small text-muted">
                    Lý do:
                    <?= wmsEsc($t['notes']) ?>
                </p>

                <?php if ($manager && $stage === 'PENDING'): ?>

                    <?php

                    try {

                        [$pid, $need] =
                            transferRequested($t, $items);

                        $defective = null;

                        if ($t['defective_return_id']) {

                            $defective = transferRow(
                                $pdo,
                                "SELECT *
                                 FROM defective_returns
                                 WHERE id = ?",
                                [(int)$t['defective_return_id']]
                            );
                        }

                    ?>

                    <form method="post" class="row g-2">

                        <?= csrfField() ?>

                        <input type="hidden"
                               name="transfer_id"
                               value="<?= $id ?>">

                        <div class="col-md-5">

                            <label class="form-label">
                                Chỉ định kho nguồn
                            </label>

                            <select name="source_id"
                                    class="form-select"
                                    required>

                                <option value="">-- Chọn kho --</option>

                                <?php foreach ($warehouses as $w): ?>

                                    <?php

                                    $stock = transferPositions(
                                        $pdo,
                                        (int)$w['id'],
                                        $pid,
                                        $defective
                                    );

                                    $available = array_sum(
                                        array_column($stock, 'available')
                                    );

                                    ?>

                                    <option value="<?= (int)$w['id'] ?>"
                                        
                                        <?= $available < $need
                                            ? 'disabled'
                                            : '' ?>>

                                        <?= wmsEsc(
                                            $w['code']
                                            . ' | Khả dụng: '
                                            . number_format($available, 0, ',', '.')
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-5">

                            <label class="form-label">
                                Chỉ định kho đích
                            </label>

                            <select name="destination_id"
                                    class="form-select"
                                    required>

                                <option value="">-- Chọn kho --</option>

                                <?php foreach ($warehouses as $w): ?>

                                    <option value="<?= (int)$w['id'] ?>">
                                        <?= wmsEsc($w['code'] . ' - ' . $w['name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-2 align-self-end">

                            <button name="action"
                                    value="approve"
                                    class="btn btn-success w-100">
                                Duyệt
                            </button>

                        </div>

                    </form>

                    <?php } catch (DomainException $e) { ?>

                        <div class="alert alert-warning">
                            <?= wmsEsc($e->getMessage()) ?>
                        </div>

                    <?php } ?>

                <?php endif; ?>

                <?php if (
                    $manager
                    && in_array($stage, ['PENDING','READY'], true)
                ): ?>

                    <form method="post" class="d-flex gap-2 mt-2">

                        <?= csrfField() ?>

                        <input type="hidden"
                               name="transfer_id"
                               value="<?= $id ?>">

                        <input class="form-control"
                               name="reason"
                               placeholder="Lý do từ chối / hủy điều phối"
                               maxlength="500"
                               required>

                        <button name="action"
                                value="reject"
                                class="btn btn-outline-danger">
                            Từ chối
                        </button>

                    </form>

                <?php endif; ?>

                <?php if (
                    $staff
                    && $stage === 'READY'
                    && (int)$staffWarehouse === (int)$t['from_warehouse_id']
                ): ?>

                    <?php

                    [$pid, $need] =
                        transferRequested($t, $items);

                    $defective = $t['defective_return_id']
                        ? transferRow(
                            $pdo,
                            "SELECT *
                             FROM defective_returns
                             WHERE id = ?",
                            [(int)$t['defective_return_id']]
                        )
                        : null;

                    $positions = transferPositions(
                        $pdo,
                        $staffWarehouse,
                        $pid,
                        $defective
                    );

                    ?>

                    <form method="post">

                        <?= csrfField() ?>

                        <input type="hidden"
                               name="transfer_id"
                               value="<?= $id ?>">

                        <h6 class="fw-bold mt-3">
                            Kiểm đếm và lập phiếu thực xuất
                        </h6>

                        <small class="text-muted">
                            Ưu tiên lần lượt theo FEFO đối với nguyên liệu,
                            FIFO theo thời điểm nhập được ghi nhận
                            đối với thành phẩm.
                        </small>

                        <div class="table-responsive mt-2">

                            <table class="table table-bordered align-middle">

                                <thead class="table-light">

                                    <tr>
                                        <th>Ưu tiên</th>
                                        <th>Lô</th>
                                        <th>Vị trí</th>
                                        <th>HSD</th>
                                        <th>Tồn khả dụng</th>
                                        <th>Thực xuất</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($positions as $n => $pos): ?>

                                        <tr>

                                            <td><?= $n + 1 ?></td>

                                            <td><?= wmsEsc($pos['lot_number']) ?></td>

                                            <td><?= wmsEsc($pos['location_code']) ?></td>

                                            <td><?= wmsEsc($pos['expiry_date']) ?></td>

                                            <td>
                                                <?= number_format((int)$pos['available'], 0, ',', '.') ?>
                                                <?= wmsEsc($pos['unit']) ?>
                                            </td>

                                            <td>

                                                <input class="form-control"
                                                       type="number"
                                                       name="out_qty[<?= (int)$pos['id'] ?>]"
                                                       min="0"
                                                       max="<?= min(
                                                           $need,
                                                           (int)$pos['available']
                                                       ) ?>"
                                                       step="1"
                                                       placeholder="Nhập thực xuất">

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                        <button class="btn btn-primary"
                                name="action"
                                value="dispatch"
                                onclick="return confirm('Đã kiểm đếm và bàn giao hàng thực tế?')">

                            Xác nhận bàn giao và trừ tồn nguồn

                        </button>

                    </form>

                <?php endif; ?>

                <?php if (
                    $staff
                    && $stage === 'IN_TRANSIT'
                    && (int)$staffWarehouse === (int)$t['to_warehouse_id']
                ): ?>

                    <form method="post">

                        <?= csrfField() ?>

                        <input type="hidden"
                               name="transfer_id"
                               value="<?= $id ?>">

                        <h6 class="fw-bold mt-3">
                            Kiểm đếm thực nhận
                        </h6>

                        <div class="table-responsive">

                            <table class="table table-bordered align-middle">

                                <thead class="table-light">

                                    <tr>

                                        <th>Hàng hóa</th>
                                        <th>Lô</th>
                                        <th>Thực xuất</th>
                                        <th>Vị trí nhập</th>
                                        <th>Thực nhận</th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($items as $item): ?>

                                        <tr>

                                            <td><?= wmsEsc($item['name']) ?></td>

                                            <td><?= wmsEsc($item['lot_number']) ?></td>

                                            <td>
                                                <?= number_format((int)$item['quantity'], 0, ',', '.') ?>
                                                <?= wmsEsc($item['unit']) ?>
                                            </td>

                                            <td>

                                                <select class="form-select"
                                                        name="location_id[<?= (int)$item['id'] ?>]">

                                                    <option value="">-- Chọn vị trí --</option>

                                                    <?php foreach ($locations as $l): ?>

                                                        <option value="<?= (int)$l['id'] ?>">

                                                            <?= wmsEsc($l['location_code']) ?>

                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                            </td>

                                            <td>

                                                <input class="form-control"
                                                       type="number"
                                                       name="in_qty[<?= (int)$item['id'] ?>]"
                                                       min="0"
                                                       max="<?= (int)$item['quantity'] ?>"
                                                       step="1"
                                                       placeholder="Nhập số đếm"
                                                       required>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                        <textarea class="form-control mb-2"
                                  name="receive_note"
                                  maxlength="500"
                                  placeholder="Ghi rõ lý do nếu thực nhận bị thiếu hoặc có chênh lệch"></textarea>

                        <button name="action"
                                value="receive"
                                class="btn btn-success"
                                onclick="return confirm('Xác nhận số lượng thực nhận?')">

                            Xác nhận nhập kho đích

                        </button>

                    </form>

                <?php endif; ?>

                <?php if ($stage === 'DISCREPANCY'): ?>

                    <div class="alert alert-danger mt-3">

                        <strong>Phát hiện chênh lệch</strong>

                        <div>
                            Thiếu so với yêu cầu:
                            <?= number_format($requested - $out, 0, ',', '.') ?>
                        </div>

                        <div>
                            Thiếu trong quá trình vận chuyển:
                            <?= number_format($out - $received, 0, ',', '.') ?>
                        </div>

                        <div>
                            <?= wmsEsc($t['resolution_note']) ?>
                        </div>

                    </div>

                    <?php if ($manager): ?>

                        <form method="post">

                            <?= csrfField() ?>

                            <input type="hidden"
                                   name="transfer_id"
                                   value="<?= $id ?>">

                            <textarea class="form-control mb-2"
                                      name="reason"
                                      maxlength="500"
                                      placeholder="Kết quả xác minh và phương án xử lý số lượng thiếu"
                                      required></textarea>

                            <button class="btn btn-warning"
                                    name="action"
                                    value="resolve"
                                    onclick="return confirm('Xác nhận kết quả chênh lệch và kết thúc phiếu?')">

                                Xác nhận xử lý chênh lệch

                            </button>

                        </form>

                    <?php endif; ?>

                <?php endif; ?>

                <?php if (
                    $items
                    && in_array(
                        $stage,
                        ['IN_TRANSIT','DISCREPANCY','COMPLETED'],
                        true
                    )
                ): ?>

                    <details class="mt-3">

                        <summary class="fw-semibold">
                            Chi tiết lô và vị trí điều chuyển
                        </summary>

                        <div class="table-responsive mt-2">

                            <table class="table table-sm table-bordered">

                                <thead>

                                    <tr>
                                        <th>Lô</th>
                                        <th>Vị trí xuất</th>
                                        <th>Thực xuất</th>
                                        <th>Vị trí nhập</th>
                                        <th>Thực nhận</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($items as $item): ?>

                                        <tr>

                                            <td><?= wmsEsc($item['lot_number']) ?></td>

                                            <td><?= wmsEsc($item['source_location']) ?></td>

                                            <td><?= number_format((int)$item['quantity'], 0, ',', '.') ?></td>

                                            <td><?= wmsEsc($item['destination_location'] ?? 'Chưa nhập') ?></td>

                                            <td><?= number_format(
                                                (int)(
                                                    $item['received_quantity']
                                                    ?? (
                                                        $stage === 'COMPLETED'
                                                        ? $item['quantity']
                                                        : 0
                                                    )
                                                ),
                                                0,
                                                ',',
                                                '.'
                                            ) ?></td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </details>

                <?php endif; ?>

                <?php if (
                    $stage === 'COMPLETED'
                    && $t['resolution_note']
                ): ?>

                    <div class="alert alert-light border mt-3">

                        <?= nl2br(wmsEsc($t['resolution_note'])) ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endforeach; ?>

    <?php if (!$transfers): ?>

        <div class="alert alert-info">
            Chưa có yêu cầu điều chuyển.
        </div>

    <?php endif; ?>

</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>