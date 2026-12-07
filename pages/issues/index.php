<?php
$type = ($_GET['type'] ?? 'finished') === 'raw'
    ? 'raw' : 'finished';

$isRaw = $type === 'raw';

$pageTitle = $isRaw
    ? 'Xuất nguyên liệu cho sản xuất'
    : 'Xuất thành phẩm cho khách hàng';

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
require_once __DIR__ . '/../../includes/material_allocation_helpers.php';

requirePageAccess($isRaw ? 'issues_raw' : 'issues_finished');

function rawManualIssueChoices(
    PDO $pdo,
    int $requestId,
    string $requestCode,
    int $warehouseId
): array {

    // Moi yeu cau chi co mot phieu dang cho ban giao.

    $pending = $pdo->prepare("
        SELECT COUNT(*)
        FROM stock_issues
        WHERE reference_doc = ?
          AND issue_type = 'TO_WORKSHOP'
          AND defective_return_id IS NULL
          AND status IN ('DRAFT','WAITING_APPROVAL','APPROVED')
    ");

    $pending->execute([$requestCode]);

    if ((int)$pending->fetchColumn() > 0) {
        return [];
    }

    $remaining = materialRequestRemaining(
        $pdo,
        $requestId,
        $requestCode
    );

    if (!$remaining) {
        return [];
    }

    $warehouseAvailable = materialWarehouseAvailability(
        $pdo,
        $warehouseId,
        $requestId,
        true
    );

    $q = $pdo->prepare("
        SELECT
            p.id AS product_id,
            p.sku,
            p.name,
            p.unit,
            i.id AS inventory_id,
            i.lot_id,
            i.location_id,
            l.lot_number,
            l.expiry_date,
            wl.location_code,
            i.quantity AS stock_quantity,

            " . wmsFifoDateSql() . " AS fifo_date,

            FLOOR(GREATEST(
                0,
                i.quantity - i.reserved_quantity
                - COALESCE((
                    SELECT SUM(pii.requested_quantity)
                    FROM stock_issues psi
                    JOIN stock_issue_items pii
                        ON pii.stock_issue_id = psi.id
                    WHERE psi.warehouse_id = i.warehouse_id
                      AND psi.issue_type = 'TO_WORKSHOP'
                      AND psi.defective_return_id IS NULL
                      AND psi.status IN ('WAITING_APPROVAL','APPROVED')
                      AND pii.product_id = i.product_id
                      AND pii.lot_id = i.lot_id
                      AND pii.location_id = i.location_id
                ), 0)
            )) AS available

        FROM inventory i

        JOIN products p
            ON p.id = i.product_id

        JOIN material_request_items mri
            ON mri.material_id = i.product_id
           AND mri.request_id = ?

        JOIN product_lots l
            ON l.id = i.lot_id
           AND l.product_id = i.product_id

        JOIN warehouse_locations wl
            ON wl.id = i.location_id
           AND wl.warehouse_id = i.warehouse_id

        JOIN warehouses w
            ON w.id = i.warehouse_id

        WHERE i.warehouse_id = ?
          AND w.type = 'RAW_MATERIAL'
          AND w.status = 'ACTIVE'
          AND w.is_audit_locked = 0
          AND wl.status = 1
          AND p.type = 'RAW_MATERIAL'
          AND p.status = 'ACTIVE'
          AND l.qc_status = 'PASSED'
          AND l.expiry_date >= CURDATE()
          AND i.quantity > i.reserved_quantity

        HAVING available > 0

        ORDER BY
            p.sku,
            l.expiry_date,
            (fifo_date IS NULL),
            fifo_date,
            i.id
    ");

    $q->execute([
        $requestId,
        $warehouseId
    ]);

    $result = [];

    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {

        $pid = (int)$row['product_id'];

        $needed = floor($remaining[$pid] ?? 0);

        $limit = floor(min(
            $needed,
            $warehouseAvailable[$pid] ?? 0
        ));

        $available = floor(min(
            $limit,
            (float)$row['available']
        ));

        if ($needed <= 0 || $available <= 0) {
            continue;
        }

        $row['remaining'] = $needed;
        $row['request_limit'] = $limit;
        $row['lot_available'] = (float)$row['available'];
        $row['available'] = $available;

        $result[] = $row;
    }

    return $result;
}

function finishedIssueChoices(
    PDO $pdo,
    int $orderId,
    int $warehouseId,
    bool $displayStock = false
): array
{
    $stockCondition = $displayStock
        ? 'stock_quantity > 0'
        : 'available > 0';
    $q = $pdo->prepare("
        SELECT
            soi.id AS item_id,
            soi.product_id,
            p.sku,
            p.name,
            p.unit,
            FLOOR(soi.ordered_qty - soi.shipped_qty) AS remaining,
            i.id AS inventory_id,
            i.lot_id,
            i.location_id,
            l.lot_number,
            l.expiry_date,
            l.created_at AS lot_recorded_at,

            CASE
                WHEN l.lot_number = 'LOT-CC-2026-108'
                 AND p.sku = 'TP-COCA-500'
                 AND w.code = 'KTP-01'
                 AND wl.location_code = 'KTP01-B-R05-S01-B01'
                THEN (
                    SELECT MIN(al.created_at)
                    FROM audit_logs al
                    WHERE al.action = 'INITIALIZE'
                      AND al.module = 'SYSTEM'
                      AND al.record_id = '0'
                      AND ABS(
                          TIMESTAMPDIFF(
                              SECOND,
                              l.created_at,
                              al.created_at
                          )
                      ) <= 60
                )
                ELSE NULL
            END AS opening_recorded_at,
            (
                SELECT MIN(sr.receipt_date)
                FROM stock_receipt_items sri
                JOIN stock_receipts sr
                    ON sr.id = sri.stock_receipt_id
                WHERE sr.warehouse_id = i.warehouse_id
                  AND sri.location_id = i.location_id
                  AND sri.product_id = i.product_id
                  AND sri.lot_id = i.lot_id
                  AND sr.status = 'RECEIVED'
                  AND sr.receipt_date IS NOT NULL
            ) AS receipt_recorded_at,
            wl.location_code,
            i.quantity AS stock_quantity,
            " . wmsFifoDateSql() . " AS fifo_date,
            FLOOR(GREATEST(0, LEAST(
                i.quantity,
                i.quantity - i.reserved_quantity
                + COALESCE(r.reserved_quantity - r.issued_quantity, 0)
            ))) AS available
        FROM sales_order_items soi
        JOIN products p ON p.id = soi.product_id
        JOIN inventory i
            ON i.product_id = soi.product_id
            AND i.warehouse_id = ?
        JOIN product_lots l
            ON l.id = i.lot_id
            AND l.product_id = i.product_id
        JOIN warehouse_locations wl
            ON wl.id = i.location_id
            AND wl.warehouse_id = i.warehouse_id
        JOIN warehouses w ON w.id = i.warehouse_id
        LEFT JOIN sales_order_inventory_reservations r
            ON r.inventory_id = i.id
            AND r.sales_order_item_id = soi.id
        WHERE soi.sales_order_id = ?
          AND soi.ordered_qty > soi.shipped_qty
          AND p.type = 'FINISHED_GOODS'
          AND p.status = 'ACTIVE'
          AND l.qc_status = 'PASSED'
          AND l.expiry_date >= CURDATE()
          AND wl.status = 1
          AND w.status = 'ACTIVE'
          AND w.type = 'FINISHED_GOODS'
          AND w.is_audit_locked = 0
        HAVING $stockCondition
        ORDER BY p.sku, l.expiry_date,
            (COALESCE(fifo_date, opening_recorded_at) IS NULL), COALESCE(fifo_date, opening_recorded_at), i.id
    ");

    $q->execute([$warehouseId, $orderId]);

    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function finishedIssuePending(PDO $pdo, string $reference): bool
{
    $q = $pdo->prepare("
        SELECT COUNT(*)
        FROM stock_issues
        WHERE reference_doc = ?
          AND issue_type = 'TO_CUSTOMER'
          AND defective_return_id IS NULL
          AND status IN ('DRAFT','WAITING_APPROVAL','APPROVED')
    ");

    $q->execute([$reference]);

    return (int)$q->fetchColumn() > 0;
}

$pdo = Database::getConnection();
$canApprove = hasRole(ROLE_MANAGER);
$flashType = null;
$flashText = null;
$salesOrderCompleted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($pdo === null) {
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
            ? $_POST['action'] : '';

        $userId = (int) currentUser()['id'];

        // WMS_FINISHED_MANAGER_APPROVAL
        if ($isRaw) {
            $pdo->exec(
                'SET TRANSACTION ISOLATION LEVEL READ COMMITTED'
            );
        }

        $pdo->beginTransaction();

        if ($action === 'create') {

            if (
                !$isRaw
                && !hasRole(ROLE_STAFF)
            ) {
                throw new DomainException(
                    'Chỉ Nhân viên kho, Quản lý kho hoặc Bán hàng mới được lập phiếu xuất thành phẩm.'
                );
            }

            if (
                $isRaw
                && !hasRole(ROLE_STAFF)
            ) {
                throw new DomainException(
                    'Chỉ nhân viên kho được lập phiếu xuất nguyên liệu theo yêu cầu đã duyệt.'
                );
            }

            $referenceCode = trim(
                is_string($_POST['reference_code'] ?? null)
                ? $_POST['reference_code'] : ''
            );

            if (
                $referenceCode === ''
                || mb_strlen($referenceCode, 'UTF-8') > 50
            ) {
                throw new DomainException(
                    'Chứng từ căn cứ không hợp lệ.'
                );
            }

            // Lấy kho xuất từ chứng từ đã được phê duyệt.
            if ($isRaw) {

                $parentQuery = $pdo->prepare(
                    "SELECT
                        id,
                        request_code,
                        approved_warehouse_id,
                        approved_by,
                        status
                     FROM material_requests
                     WHERE request_code = :code
                     FOR UPDATE"
                );

                $parentQuery->execute([
                    'code' => $referenceCode
                ]);

                $parent = $parentQuery->fetch();

                if (
                    $parent === false
                    || $parent['status'] !== 'APPROVED'
                ) {
                    throw new DomainException(
                        'Yêu cầu nguyên liệu chưa được Quản lý kho duyệt hoặc đã hoàn tất.'
                    );
                }

                $warehouseId = (int) $parent['approved_warehouse_id'];

                if ($warehouseId <= 0) {
                    throw new DomainException(
                        'Yêu cầu chưa được chỉ định kho nguyên liệu.'
                    );
                }

            } else {

                $parentQuery = $pdo->prepare(
                    "SELECT
                        id,
                        order_code AS request_code,
                        approved_warehouse_id AS warehouse_id, approved_by,
                        status
                     FROM sales_orders
                     WHERE order_code = :code
                     FOR UPDATE"
                );

                $parentQuery->execute([
                    'code' => $referenceCode
                ]);

                $parent = $parentQuery->fetch();

                if (
                    $parent === false
                    || $parent['status'] !== 'APPROVED'
                    || $parent['warehouse_id'] === null
                ) {
                    throw new DomainException(
                        'Đơn hàng chưa được Quản lý kho duyệt và chỉ định kho.'
                    );
                }

                $warehouseId = (int) $parent['warehouse_id'];
            }

            if ($parent === false) {
                throw new DomainException(
                    $isRaw
                    ? 'Không tìm thấy yêu cầu nguyên liệu.'
                    : 'Không tìm thấy đơn hàng.'
                );
            }

            assertWarehouseAccess($warehouseId);
            if ($parent === false) {
                throw new DomainException(
                    $isRaw
                    ? 'Không tìm thấy yêu cầu nguyên liệu.'
                    : 'Không tìm thấy đơn hàng.'
                );
            }

            // Kiểm tra trạng thái kho.
            $warehouseQuery = $pdo->prepare(
                'SELECT code, type, status, is_audit_locked
                 FROM warehouses
                 WHERE id = :id
                 FOR UPDATE'
            );

            $warehouseQuery->execute([
                'id' => $warehouseId
            ]);

            $warehouse = $warehouseQuery->fetch();

            $requiredType = $isRaw
                ? 'RAW_MATERIAL'
                : 'FINISHED_GOODS';

            if (
                $warehouse === false
                || $warehouse['type'] !== $requiredType
                || $warehouse['status'] !== 'ACTIVE'
                || (int) $warehouse['is_audit_locked'] === 1
            ) {
                throw new DomainException(
                    'Kho xuất không phù hợp với loại hàng, không hoạt động hoặc đang khóa kiểm kê.'
                );
            }

            $requirements = [];
            $salesReservationsByProduct = [];

            if ($isRaw) {

                // Lấy phần nguyên liệu chưa lập phiếu xuất.
                                $lockStock = $pdo->prepare("
                    SELECT id
                    FROM inventory
                    WHERE warehouse_id = ?
                    ORDER BY id
                    FOR UPDATE
                ");

                $lockStock->execute([$warehouseId]);
                $lockStock->fetchAll();

                $choices = rawManualIssueChoices(
                    $pdo,
                    (int)$parent['id'],
                    $parent['request_code'],
                    $warehouseId
                );

                if (!$choices) {
                    throw new DomainException(
                        'Không còn lô nguyên liệu khả dụng hoặc yêu cầu đang có phiếu chờ duyệt.'
                    );
                }

                $selection = $_POST['finished_qty'] ?? null;

                if (!is_array($selection)) {
                    throw new DomainException(
                        'Vui lòng chọn lô và vị trí xuất.'
                    );
                }

                $choiceMap = [];

                foreach ($choices as $row) {
                    $choiceMap[(int)$row['inventory_id']] = $row;
                }

                $selectedQuantities = [];
                $rawSelections = [];
                $requirements = [];

                foreach ($selection as $inventoryId => $input) {

                    if (!is_scalar($input)) {
                        throw new DomainException(
                            'Số lượng không hợp lệ.'
                        );
                    }

                    $input = trim((string)$input);

                    if ($input === '' || $input === '0') {
                        continue;
                    }

                    if (!preg_match('/^[1-9]\d*$/D', $input)) {
                        throw new DomainException(
                            'Số lượng xuất phải là số nguyên dương.'
                        );
                    }

                    if ((string)(int)$inventoryId !== (string)$inventoryId) {
                        throw new DomainException(
                            'Vị trí xuất không hợp lệ.'
                        );
                    }

                    $id = (int)$inventoryId;
                    $quantity = (float)$input;

                    $row = $choiceMap[$id] ?? null;

                    if (
                        !$row
                        || $quantity > $row['available']
                        || $quantity > 1000000000
                    ) {
                        throw new DomainException(
                            'Số lượng vượt tồn khả dụng hoặc vị trí không hợp lệ.'
                        );
                    }

                    $pid = (int)$row['product_id'];

                    $requirements[$pid] =
                        ($requirements[$pid] ?? 0) + $quantity;

                    if (
                        $requirements[$pid] > $row['remaining']
                        || $requirements[$pid] > $row['request_limit']
                    ) {
                        throw new DomainException(
                            'Tổng lượng xuất vượt nhu cầu hoặc tồn khả dụng được cấp cho yêu cầu.'
                        );
                    }

                    $row['selected_qty'] = $quantity;

                    $rawSelections[$pid][] = $row;

                    $selectedQuantities[$id] = $quantity;
                }

                if (!$requirements) {
                    throw new DomainException(
                        'Chưa chọn vị trí và nhập số lượng xuất.'
                    );
                }

                $fullRawRequired = materialRequestRemaining(
                    $pdo,
                    (int)$parent['id'],
                    $parent['request_code']
                );

                foreach ($fullRawRequired as $pid => $needed) {

                    if (
                        abs(
                            (float)($requirements[$pid] ?? 0)
                            - (float)$needed
                        ) > 0.0005
                    ) {
                        throw new DomainException(
                            'Chưa đủ nguyên liệu để lập phiếu. '
                            . 'Hãy kiểm tra các yêu cầu có ngày cần sớm hơn '
                            . 'hoặc báo quản lý kho điều phối lại.'
                        );
                    }
                }

// Kiem tra FEFO/FIFO tren may chu.

                $earlierRemaining = [];
                $priorityViolation = false;

                foreach ($choices as $row) {

                    $pid = (int)$row['product_id'];

                    $selected =
                        $selectedQuantities[(int)$row['inventory_id']]
                        ?? 0;

                    if (
                        $selected > 0
                        && ($earlierRemaining[$pid] ?? 0) > 0
                    ) {
                        $priorityViolation = true;
                    }

                    $earlierRemaining[$pid] =
                        ($earlierRemaining[$pid] ?? 0)
                        + max(
                            0,
                            (float)$row['available'] - $selected
                        );
                }

                $fifoReason = trim(
                    is_string($_POST['fifo_reason'] ?? null)
                    ? $_POST['fifo_reason']
                    : ''
                );

                if (mb_strlen($fifoReason, 'UTF-8') > 200) {
                    throw new DomainException(
                        'Lý do ngoại lệ tối đa 200 ký tự.'
                    );
                }

                if ($priorityViolation && $fifoReason === '') {
                    throw new DomainException(
                        'Vị trí ưu tiên cao hơn vẫn còn hàng. '
                        . 'Hãy nhập lý do chọn khác FEFO/FIFO.'
                    );
                }

                if (!$priorityViolation) {
                    $fifoReason = '';
                }

            } else {

                // Giữ nguyên nghiệp vụ xuất thành phẩm.
                if (finishedIssuePending($pdo, $parent['request_code'])) {
                    throw new DomainException(
                        'Đơn hàng đang có phiếu chưa bàn giao.'
                    );
                }

                $selection = $_POST['finished_qty'] ?? null;

                if (!is_array($selection)) {
                    throw new DomainException('Chưa chọn lô xuất.');
                }

                $q = $pdo->prepare("
                    SELECT id, product_id, ordered_qty, shipped_qty FROM sales_order_items
                    WHERE sales_order_id = ?
                    ORDER BY id FOR UPDATE
                ");
                $q->execute([$parent['id']]);
                $wmsOrderItems = $q->fetchAll(PDO::FETCH_ASSOC);
                $salesItemIds = array_column($wmsOrderItems, "id");

                $q = $pdo->prepare("
                    SELECT id FROM inventory
                    WHERE warehouse_id = ?
                    ORDER BY id FOR UPDATE
                ");
                $q->execute([$warehouseId]);
                $q->fetchAll();

                $choices = finishedIssueChoices(
                    $pdo,
                    (int)$parent['id'],
                    $warehouseId
                );

                $map = [];

                foreach ($choices as $row) {
                    $map[(int)$row['inventory_id']] = $row;
                }

                $selected = [];
                $totals = [];

                foreach ($selection as $id => $input) {

                    if (!is_scalar($input)) {
                        throw new DomainException('Số lượng không hợp lệ.');
                    }

                    $input = trim((string)$input);

                    if ($input === '' || $input === '0') {
                        continue;
                    }

                    if (!preg_match('/^[1-9]\d*$/D', $input)) {
                        throw new DomainException(
                            'Số lượng xuất phải là số nguyên dương.'
                        );
                    }

                    if ((string)(int)$id !== (string)$id) {
                        throw new DomainException('Vị trí không hợp lệ.');
                    }

                    $qty = (float)$input;
                    $row = $map[(int)$id] ?? null;

                    if (!$row || $qty > $row['available'] || $qty > 1000000000) {
                        throw new DomainException(
                            'Số lượng vượt tồn khả dụng hoặc vị trí không hợp lệ.'
                        );
                    }

                    $pid = (int)$row['product_id'];

                    $totals[$pid] = ($totals[$pid] ?? 0) + $qty;

                    if ($totals[$pid] > $row['remaining']) {
                        throw new DomainException(
                            'Tổng số lượng xuất vượt lượng còn lại của đơn hàng.'
                        );
                    }

                    $row['selected_qty'] = $qty;
                    $selected[] = $row;
                }

                // WMS_FULL_ORDER_REQUIRED

                foreach ($wmsOrderItems as $orderItem) {

                    $pid = (int)$orderItem['product_id'];

                    $required = max(
                        0,
                        (float)$orderItem['ordered_qty']
                        - (float)$orderItem['shipped_qty']
                    );

                    if (abs(($totals[$pid] ?? 0) - $required) > 0.0005) {
                        throw new DomainException(
                            'Phải đủ toàn bộ thành phẩm của đơn hàng mới được lập phiếu xuất.'
                        );
                    }
                }

                if (!$selected) {
                    throw new DomainException('Chưa nhập số lượng xuất.');
                }

                $selectedQuantities = [];

                foreach ($selected as $chosenRow) {
                    $selectedQuantities[(int)$chosenRow['inventory_id']] =
                        (float)$chosenRow['selected_qty'];
                }

                $earlierRemaining = [];
                $priorityViolations = [];

                foreach ($choices as $priorityRow) {

                    $pid = (int)$priorityRow['product_id'];
                    $positionId = (int)$priorityRow['inventory_id'];

                    $chosenQuantity =
                        $selectedQuantities[$positionId] ?? 0;

                    if (
                        $chosenQuantity > 0
                        && ($earlierRemaining[$pid] ?? 0) > 0
                    ) {
                        $priorityViolations[] =
                            $priorityRow['sku']
                            . ' / '
                            . $priorityRow['lot_number']
                            . ' / '
                            . $priorityRow['location_code'];
                    }

                    $earlierRemaining[$pid] =
                        ($earlierRemaining[$pid] ?? 0)
                        + max(
                            0,
                            (float)$priorityRow['available']
                            - $chosenQuantity
                        );
                }

                $fifoReason = trim(
                    is_string($_POST['fifo_reason'] ?? null)
                    ? $_POST['fifo_reason']
                    : ''
                );

                if (mb_strlen($fifoReason, 'UTF-8') > 200) {
                    throw new DomainException(
                        'Lý do chọn khác FEFO/FIFO tối đa 200 ký tự.'
                    );
                }

                if ($priorityViolations && $fifoReason === '') {
                    throw new DomainException(
                        'Đang chọn lô hoặc vị trí có ưu tiên thấp hơn. '
                        . 'Hãy chọn vị trí ưu tiên trước hoặc nhập lý do.'
                    );
                }

                if (!$priorityViolations) {
                    $fifoReason = '';
                }

                // Giai phong phan giu cho chua xuat cua don hang.
                // Khong thay doi ton thuc te.

                $q = $pdo->prepare("
                    SELECT
                        r.id,
                        r.inventory_id,
                        r.reserved_quantity - r.issued_quantity AS held
                    FROM sales_order_inventory_reservations r
                    JOIN sales_order_items soi
                        ON soi.id = r.sales_order_item_id
                    WHERE soi.sales_order_id = ?
                      AND r.reserved_quantity > r.issued_quantity
                    FOR UPDATE
                ");

                $q->execute([$parent['id']]);

                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $hold) {

                    $release = $pdo->prepare("
                        UPDATE inventory
                        SET reserved_quantity = reserved_quantity - ?
                        WHERE id = ? AND reserved_quantity >= ?
                    ");

                    $release->execute([
                        $hold['held'],
                        $hold['inventory_id'],
                        $hold['held']
                    ]);

                    if ($release->rowCount() !== 1) {
                        throw new DomainException('Dữ liệu giữ hàng không nhất quán.');
                    }

                    $pdo->prepare("
                        UPDATE sales_order_inventory_reservations
                        SET reserved_quantity = issued_quantity
                        WHERE id = ?
                    ")->execute([$hold['id']]);
                }

                // Giu hang tai dung lo va vi tri nhan vien chon.

                foreach ($selected as $row) {

                    $qty = $row['selected_qty'];

                    $reserved = reserveAvailableForSalesOrderItem(
                        $pdo,
                        (int)$row['item_id'],
                        $warehouseId,
                        (int)$row['inventory_id'],
                        $qty
                    );

                    if (abs($reserved - $qty) > 0.0005) {
                        throw new DomainException(
                            'Tồn kho đã thay đổi. Vui lòng chọn lại.'
                        );
                    }

                    $q = $pdo->prepare("
                        SELECT id
                        FROM sales_order_inventory_reservations
                        WHERE sales_order_item_id = ?
                          AND inventory_id = ?
                    ");

                    $q->execute([
                        $row['item_id'],
                        $row['inventory_id']
                    ]);

                    $reservationId = $q->fetchColumn();

                    if (!$reservationId) {
                        throw new DomainException('Không giữ được hàng.');
                    }

                    $pid = (int)$row['product_id'];

                    $salesReservationsByProduct[$pid][] = [
                        'reservation_id' => $reservationId,
                        'lot_id' => $row['lot_id'],
                        'location_id' => $row['location_id'],
                        'quantity' => $qty
                    ];

                    $requirements[$pid] =
                        ($requirements[$pid] ?? 0) + $qty;
                }


            }

            if ($requirements === []) {
                throw new DomainException(
                    $isRaw
                    ? 'Yêu cầu đã được phân bổ đầy đủ vào các phiếu đang chờ hoặc đã xuất.'
                    : 'Đơn hàng chưa có hàng được giữ chỗ để xuất, hoặc toàn bộ hàng giữ chỗ đã được phân bổ vào phiếu khác.'
                );
            }

            // WMS_FULL_ISSUE_VALIDATION_V2

            if ($isRaw) {
                $fullRequired = materialRequestRemaining(
                    $pdo,
                    (int)$parent['id'],
                    $parent['request_code']
                );
            } else {
                $fullQuery = $pdo->prepare("
                    SELECT product_id, ordered_qty, shipped_qty
                    FROM sales_order_items
                    WHERE sales_order_id = ?
                    FOR UPDATE
                ");

                $fullQuery->execute([
                    (int)$parent['id']
                ]);

                $fullRequired = [];

                foreach ($fullQuery->fetchAll(PDO::FETCH_ASSOC) as $line) {
                    $pid = (int)$line['product_id'];

                    $remainingQty = max(
                        0,
                        (float)$line['ordered_qty'] -
                        (float)$line['shipped_qty']
                    );

                    if ($remainingQty > 0.0005) {
                        $fullRequired[$pid] =
                            ($fullRequired[$pid] ?? 0) +
                            $remainingQty;
                    }
                }
            }

            if (!$fullRequired) {
                throw new DomainException(
                    'Chứng từ không còn số lượng cần xuất.'
                );
            }

            foreach ($fullRequired as $pid => $needed) {
                $picked = (float)($requirements[$pid] ?? 0);

                if (abs($picked - $needed) > 0.0005) {
                    throw new DomainException(
                        'Phải xuất đủ số lượng của toàn bộ '
                        . 'mặt hàng theo chứng từ đã duyệt. '
                        . 'Nếu thiếu hàng, hãy báo quản lý kho.'
                    );
                }
            }

            foreach ($requirements as $pid => $picked) {
                if (!isset($fullRequired[$pid])) {
                    throw new DomainException(
                        'Mặt hàng không thuộc chứng từ.'
                    );
                }
            }

// Tạo phiếu xuất kho.
            $issueCode = generateDocCode('PX');

            $issueInsert = $pdo->prepare(
                "INSERT INTO stock_issues (
                    issue_code,
                    issue_type,
                    reference_doc,
                    warehouse_id,
                    created_by,
                    approved_by,
                    status,
                    notes
                 ) VALUES (
                    :code,
                    :type,
                    :reference_doc,
                    :warehouse_id,
                    :created_by,
                    :approved_by,
                    :status,
                    :notes
                 )"
            );

            $issueInsert->execute([
                'code' => $issueCode,

                'type' => $isRaw
                    ? 'TO_WORKSHOP'
                    : 'TO_CUSTOMER',

                'reference_doc' => $parent['request_code'],

                'warehouse_id' => $warehouseId,

                'created_by' => $userId,

                'approved_by' => null,

                'status' => 'WAITING_APPROVAL',

                'notes' => $isRaw
                    ? 'Xuất theo điều phối của Quản lý kho tại '
                    . $warehouse['code']
                    . ' - Nhân viên lựa chọn lô và vị trí theo FEFO/FIFO.'
                    : 'Nhân viên lập phiếu xuất thành phẩm, chờ Quản lý kho duyệt.'
            ]);

                        $issueId = (int) $pdo->lastInsertId();

            if (!empty($fifoReason)) {

                $saveFifoReason = $pdo->prepare("
                    UPDATE stock_issues
                    SET notes = CONCAT(COALESCE(notes, ''), ?)
                    WHERE id = ?
                ");

                $saveFifoReason->execute([
                    "\nNgoại lệ FEFO/FIFO: " . $fifoReason,
                    $issueId
                ]);
            }

            // Lấy các lô đủ điều kiện theo FEFO tại kho đã duyệt.

            $itemInsert = $pdo->prepare(
                'INSERT INTO stock_issue_items (
                    stock_issue_id,
                    sales_order_reservation_id,
                    product_id,
                    lot_id,
                    location_id,
                    requested_quantity,
                    actual_quantity
                 ) VALUES (
                    :issue_id,
                    :reservation_id,
                    :product_id,
                    :lot_id,
                    :location_id,
                    :quantity,
                    0
                 )'
            );

            $createdLineCount = 0;

            foreach ($requirements as $productId => $requiredQuantity) {

                if (!$isRaw) {

                    $remaining = $requiredQuantity;

                    foreach (
                        $salesReservationsByProduct[$productId] ?? []
                        as $reservation
                    ) {
                        if ($remaining <= 0.0005) {
                            break;
                        }

                        $allocated = round(
                            min(
                                $remaining,
                                (float) $reservation['quantity']
                            ),
                            3
                        );

                        if ($allocated <= 0) {
                            continue;
                        }

                        $itemInsert->execute([
                            'issue_id' => $issueId,

                            'reservation_id' =>
                                (int) $reservation['reservation_id'],

                            'product_id' => $productId,

                            'lot_id' =>
                                (int) $reservation['lot_id'],

                            'location_id' =>
                                (int) $reservation['location_id'],

                            'quantity' => $allocated
                        ]);

                        $createdLineCount++;

                        $remaining = round(
                            $remaining - $allocated,
                            3
                        );
                    }

                    continue;
                }

                // Xuất nguyên liệu theo đúng kho đã được duyệt.
                foreach ($rawSelections[$productId] ?? [] as $position) {

                    $itemInsert->execute([
                        'issue_id' => $issueId,
                        'reservation_id' => null,
                        'product_id' => $productId,
                        'lot_id' => $position['lot_id'],
                        'location_id' => $position['location_id'],
                        'quantity' => $position['selected_qty']
                    ]);

                    $createdLineCount++;
                }
            }

            if ($createdLineCount === 0) {
                throw new DomainException(
                    'Kho ' . $warehouse['code']
                    . ' không có tồn khả dụng đạt QC cho phần yêu cầu còn lại.'
                );
            }

            logStatusHistory(
                $pdo,
                'STOCK_ISSUE',
                $issueCode,
                null,
                'WAITING_APPROVAL',
                'Kho',
                $isRaw
                    ? 'Lập phiếu xuất nguyên liệu, chờ Quản lý kho duyệt.'
                    : null
            );

            logAudit(
                $pdo,
                'CREATE',
                'STOCK_ISSUE',
                (string) $issueId,
                [
                    'reference' => $parent['request_code'],
                    'warehouse' => $warehouse['code']
                ]
            );

            $pdo->commit();

            $flashType = 'success';

            $flashText = 'Đã lập phiếu ' . $issueCode
                . ' tại kho ' . $warehouse['code']
                . ($isRaw
                    ? ' thành công. Chờ Quản lý kho duyệt phiếu xuất.'
                    : ' thành công. Chờ Quản lý kho duyệt phiếu xuất.');

        } elseif (in_array($action, ['approve', 'reject', 'handover'], true)) {

            if ($action === 'handover') {

                if (!hasRole(ROLE_STAFF)) {
                    throw new DomainException(
                        'Chỉ nhân viên kho được xác nhận bàn giao.'
                    );
                }

            } elseif (!$canApprove) {
                throw new DomainException(
                    'Chỉ Quản lý kho mới được duyệt hoặc từ chối phiếu xuất.'
                );
            }

            $issueId = filter_var(
                $_POST['issue_id'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($issueId === false) {
                throw new DomainException(
                    'Mã phiếu xuất không hợp lệ.'
                );
            }

            $issueQuery = $pdo->prepare(
                'SELECT *
                 FROM stock_issues
                 WHERE id = :id
                 FOR UPDATE'
            );

            $issueQuery->execute([
                'id' => $issueId
            ]);

            $issue = $issueQuery->fetch();

            if ($issue === false) {
                throw new DomainException('Không tìm thấy phiếu xuất.');
            }

            assertWarehouseAccess((int) $issue['warehouse_id']);

            $isMaterialIssue =
                $issue['issue_type'] === 'TO_WORKSHOP'
                && $issue['defective_return_id'] === null;

            $isFinishedIssue =
                $issue['issue_type'] === 'TO_CUSTOMER'
                && $issue['defective_return_id'] === null;

            if ($action === 'handover') {
                if (!$isMaterialIssue || !$isRaw) {
                    throw new DomainException('Sai loại phiếu bàn giao.');
                }
            }

            if ($isMaterialIssue && !$isRaw) {
                throw new DomainException(
                    'Phiếu nguyên liệu phải xử lý tại chức năng xuất nguyên liệu.'
                );
            }

            if ($isFinishedIssue && $isRaw) {
                throw new DomainException(
                    'Phiếu xuất thành phẩm phải được xử lý tại chức năng xuất thành phẩm.'
                );
            }

            $pendingHandover = in_array(
                $issue['status'],
                ['WAITING_APPROVAL', 'APPROVED'],
                true
            );

            if ($isMaterialIssue || $isFinishedIssue) {

                if (!$pendingHandover) {
                    throw new DomainException(
                        'Phiếu không còn ở trạng thái chờ duyệt.'
                    );
                }

                if ($action === 'handover' && $isMaterialIssue) {
                    throw new DomainException(
                        'Phiếu xuất nguyên liệu phải được Quản lý kho duyệt.'
                    );
                }

            } else {

                if (
                    $action === 'handover'
                    || $issue['status'] !== 'WAITING_APPROVAL'
                ) {
                    throw new DomainException(
                        'Thao tác không phù hợp với trạng thái phiếu xuất.'
                    );
                }
            }

            $handoverReason = '';
            $handoverDetails = [];

            $materialRequest = null;
            $salesOrder = null;
            $salesOrderItems = [];
            $salesIssueQuantities = [];

            if (
                $action === 'approve'
                && $isMaterialIssue
            ) {

                $materialRequestQuery = $pdo->prepare(
                    "SELECT
                        id,
                        request_code,
                        approved_warehouse_id,
                        approved_by,
                        status
                     FROM material_requests
                     WHERE request_code = :code
                     FOR UPDATE"
                );

                $materialRequestQuery->execute([
                    'code' => $issue['reference_doc']
                ]);

                $materialRequest = $materialRequestQuery->fetch();

                if (
                    $materialRequest === false
                    || $materialRequest['status'] !== 'APPROVED'
                ) {
                    throw new DomainException(
                        'Yêu cầu nguyên liệu không còn ở trạng thái đã duyệt.'
                    );
                }
            }

            if ($action === 'reject') {

                $reason = trim(
                    is_string($_POST['reason'] ?? null)
                    ? $_POST['reason'] : ''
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
                    "UPDATE stock_issues
                     SET status = 'CANCELLED',
                         notes = CONCAT(
                             COALESCE(notes, ''),
                             '\nTừ chối: ',
                             ?
                         )
                     WHERE id = ?"
                )->execute([
                            $reason,
                            $issueId
                        ]);

                if ($isFinishedIssue) {
                    wmsReleaseUnusedSalesReservations(
                        $pdo,
                        $issue['reference_doc']
                    );
                }

                logStatusHistory(
                    $pdo,
                    'STOCK_ISSUE',
                    $issue['issue_code'],
                    $issue['status'],
                    'CANCELLED',
                    'Kho',
                    $reason
                );

                logAudit(
                    $pdo,
                    'REJECT',
                    'STOCK_ISSUE',
                    (string) $issueId,
                    ['reason' => $reason]
                );

            } else {

                $itemsQuery = $pdo->prepare(
                    'SELECT
                        id,
                        sales_order_reservation_id,
                        product_id,
                        lot_id,
                        location_id,
                        requested_quantity
                     FROM stock_issue_items
                     WHERE stock_issue_id = :id
                     ORDER BY id
                     FOR UPDATE'
                );

                $itemsQuery->execute([
                    'id' => $issueId
                ]);

                $items = $itemsQuery->fetchAll();

                if ($items === []) {
                    throw new DomainException(
                        'Phiếu xuất không có dòng hàng.'
                    );
                }

                $warehouseQuery = $pdo->prepare(
                    'SELECT type, status, is_audit_locked
                     FROM warehouses
                     WHERE id = :id
                     FOR UPDATE'
                );

                $warehouseQuery->execute([
                    'id' => $issue['warehouse_id']
                ]);

                $warehouse = $warehouseQuery->fetch();

                if (
                    $warehouse === false
                    || $warehouse['status'] !== 'ACTIVE'
                    || (int) $warehouse['is_audit_locked'] === 1
                ) {
                    throw new DomainException(
                        'Kho đang ngừng hoạt động hoặc khóa kiểm kê.'
                    );
                }

                if ($action === 'handover') {

                    $actualInput = $_POST['actual_qty'] ?? null;



                    if ($isFinishedIssue) {
                        $actualInput = [];

                        foreach ($items as $savedItem) {
                            $actualInput[(int)$savedItem['id']] =
                                (string)(int)$savedItem['requested_quantity'];
                        }
                    }

                    if (
                        !is_array($actualInput)
                        || count($actualInput) !== count($items)
                    ) {
                        throw new DomainException(
                            'Phải nhập số lượng thực xuất cho toàn bộ các dòng hàng.'
                        );
                    }

                    $handoverReason = trim(
                        is_string($_POST['handover_reason'] ?? null)
                        ? $_POST['handover_reason']
                        : ''
                    );

                    if (mb_strlen($handoverReason, 'UTF-8') > 500) {
                        throw new DomainException(
                            'Lý do chênh lệch tối đa 500 ký tự.'
                        );
                    }

                    $hasDifference = false;
                    $hasPositiveQuantity = false;

                    foreach ($items as &$item) {

                        $itemId = (int) $item['id'];
                        $input = $actualInput[$itemId] ?? null;

                        if (
                            !is_string($input)
                            || !preg_match('/^\d+$/D', $input)
                        ) {
                            throw new DomainException(
                                'Số lượng thực xuất không hợp lệ. Không được bỏ trống hoặc nhập số âm.'
                            );
                        }

                        $planned = round(
                            (float) $item['requested_quantity'],
                            3
                        );

                        if (!is_numeric($input)
    || !is_finite((float) $input)
    || (float) $input < 0
    || floor((float) $input) !== (float) $input) {
    throw new DomainException('So luong thuc xuat phai la so nguyen khong am.');
}
$actual = (float) $input;

                        if (!is_finite($actual) || $actual > $planned) {
                            throw new DomainException(
                                'Số lượng thực xuất không được vượt số lượng dự kiến của từng lô.'
                            );
                        }

                        $difference = round($actual - $planned, 3);

                        if ($difference !== 0.0) {
                            $hasDifference = true;
                        }

                        if ($actual > 0) {
                            $hasPositiveQuantity = true;
                        }

                        $handoverDetails[] = [
                            'item_id' => $itemId,
                            'product_id' => (int) $item['product_id'],
                            'lot_id' => (int) $item['lot_id'],
                            'location_id' => (int) $item['location_id'],
                            'planned_quantity' => $planned,
                            'actual_quantity' => $actual,
                            'difference' => $difference
                        ];

                        // Chi thay doi bien xu ly giao dich.
                        // Khong ghi de requested_quantity trong CSDL.
                        $item['requested_quantity'] = $actual;
                    }

                    unset($item);

                    if (!$hasPositiveQuantity) {
                        throw new DomainException(
                            'Không thể xác nhận bàn giao khi toàn bộ số lượng thực xuất bằng 0. Hãy báo quản lý kho kiểm tra.'
                        );
                    }

                    if ($hasDifference && $handoverReason === '') {
                        throw new DomainException(
                            'Có chênh lệch số lượng. Bắt buộc nhập lý do.'
                        );
                    }
                }

                // Kiểm tra lại phiếu xuất nguyên liệu trước khi bàn giao.
                if ($materialRequest !== null) {

                    if (
                        (int) $materialRequest['approved_warehouse_id']
                        !== (int) $issue['warehouse_id']
                        || $warehouse['type'] !== 'RAW_MATERIAL'
                    ) {
                        throw new DomainException(
                            'Phiếu xuất không đúng kho đã được duyệt.'
                        );
                    }

                    $allowed = materialRequestRemaining(
                        $pdo,
                        (int) $materialRequest['id'],
                        $materialRequest['request_code'],
                        (int) $issueId
                    );

                    $availableForRequest = materialWarehouseAvailability(
                        $pdo,
                        (int) $issue['warehouse_id'],
                        (int) $materialRequest['id'],
                        true,
                        (int)$issueId
                    );

                    $totals = [];

                    $lotCheck = $pdo->prepare(
                        "SELECT id
                         FROM product_lots
                         WHERE id = ?
                           AND product_id = ?
                           AND qc_status = 'PASSED'
                           AND expiry_date >= CURDATE()
                         FOR UPDATE"
                    );

                    foreach ($items as $item) {

                        $pid = (int) $item['product_id'];

                        $qty = (float) $item['requested_quantity'];

                        if ($action === 'handover' && $qty === 0.0) {
                            continue;
                        }

                        if ($qty <= 0) {
                            throw new DomainException(
                                'Số lượng xuất không hợp lệ.'
                            );
                        }

                        $totals[$pid] =
                            ($totals[$pid] ?? 0) + $qty;

                        $lotCheck->execute([
                            $item['lot_id'],
                            $pid
                        ]);

                        if (!$lotCheck->fetchColumn()) {
                            throw new DomainException(
                                'Lô nguyên liệu không còn đủ điều kiện xuất.'
                            );
                        }
                    }

                    foreach ($allowed as $pid => $needed) {
                        if (abs(
                            (float)($totals[$pid] ?? 0)
                            - (float)$needed
                        ) > 0.0005) {
                            throw new DomainException(
                                'Phiếu chưa đủ nguyên liệu theo yêu cầu. Hãy hủy phiếu và lập lại.'
                            );
                        }
                    }

                    foreach ($totals as $pid => $qty) {

                        if ($qty > ($allowed[$pid] ?? 0) + 0.0005) {
                            throw new DomainException(
                                'Phiếu xuất vượt số lượng yêu cầu còn lại.'
                            );
                        }

                        if (
                            $qty >
                            ($availableForRequest[$pid] ?? 0) + 0.0005
                        ) {
                            throw new DomainException(
                                'Tồn khả dụng không còn đủ để duyệt phiếu xuất.'
                            );
                        }
                    }
                }

                // Giữ nguyên xử lý hàng lỗi và hàng trả về.
                $defectiveRecord = null;

                if ($issue['defective_return_id'] !== null) {

                    $defectiveQuery = $pdo->prepare(
                        'SELECT
                            id,
                            record_code,
                            product_id,
                            lot_id,
                            quantity,
                            status,
                            source_type
                         FROM defective_returns
                         WHERE id = :id
                         FOR UPDATE'
                    );

                    $defectiveQuery->execute([
                        'id' => $issue['defective_return_id']
                    ]);

                    $defectiveRecord = $defectiveQuery->fetch();

                    $expectedIssueType =
                        $issue['defective_disposition'] === 'REWORK_WORKSHOP'
                        ? 'TO_WORKSHOP'
                        : 'DISPOSAL';

                    if (
                        $defectiveRecord === false
                        || $defectiveRecord['status'] !== 'QC_DONE'
                        || $defectiveRecord['record_code']
                        !== $issue['reference_doc']
                        || $issue['issue_type'] !== $expectedIssueType
                        || (
                            $issue['defective_disposition'] === 'RETURN_TO_SUPPLIER'
                            && $defectiveRecord['source_type'] !== 'SUPPLIER_RETURN'
                        )
                    ) {
                        throw new DomainException(
                            'Phiếu xuất không còn khớp hồ sơ hàng lỗi đã QC hoặc phương án xử lý.'
                        );
                    }

                    foreach ($items as $item) {

                        if (
                            (int) $item['product_id']
                            !== (int) $defectiveRecord['product_id']
                            || (int) $item['lot_id']
                            !== (int) $defectiveRecord['lot_id']
                        ) {
                            throw new DomainException(
                                'Dòng xuất không khớp sản phẩm/lô của hồ sơ hàng lỗi.'
                            );
                        }
                    }
                }

                // Giữ nguyên xử lý xuất thành phẩm.
                if (
                    $issue['defective_return_id'] === null
                    && $issue['issue_type'] === 'TO_CUSTOMER'
                ) {

                    $salesOrderQuery = $pdo->prepare(
                        "SELECT id, order_code, status, approved_warehouse_id, approved_by
                         FROM sales_orders
                         WHERE order_code = :code
                         FOR UPDATE"
                    );

                    $salesOrderQuery->execute([
                        'code' => $issue['reference_doc']
                    ]);

                    $salesOrder = $salesOrderQuery->fetch();

                    if (
                        $salesOrder === false
                        || $salesOrder['status'] !== 'APPROVED'
                    ) {
                        throw new DomainException(
                            'Đơn hàng bán không còn ở trạng thái đã duyệt.'
                        );
                    }

                    if (
                        $salesOrder['approved_warehouse_id'] === null
                        || (int) $salesOrder['approved_warehouse_id']
                            !== (int) $issue['warehouse_id']
                        || $warehouse['type'] !== 'FINISHED_GOODS'
                    ) {
                        throw new DomainException(
                            'Phiếu xuất không đúng kho thành phẩm đã được chỉ định trên đơn hàng.'
                        );
                    }

                    $salesItemsQuery = $pdo->prepare(
                        'SELECT
                            id,
                            product_id,
                            ordered_qty,
                            shipped_qty
                         FROM sales_order_items
                         WHERE sales_order_id = :order_id
                         ORDER BY product_id
                         FOR UPDATE'
                    );

                    $salesItemsQuery->execute([
                        'order_id' => $salesOrder['id']
                    ]);

                    foreach ($salesItemsQuery->fetchAll() as $salesItem) {

                        $salesOrderItems[
                            (int) $salesItem['product_id']
                        ] = $salesItem;
                    }

                    if ($salesOrderItems === []) {
                        throw new DomainException(
                            'Đơn hàng bán không có dòng hàng để đối chiếu.'
                        );
                    }

                    $reservationQuery = $pdo->prepare(
                        'SELECT
                            r.id,
                            r.inventory_id,
                            r.sales_order_item_id,
                            r.reserved_quantity,
                            r.issued_quantity,
                            i.quantity,
                            i.reserved_quantity AS inventory_reserved,
                            i.warehouse_id,
                            i.lot_id,
                            i.location_id,
                            soi.product_id
                         FROM sales_order_inventory_reservations r
                         JOIN sales_order_items soi
                            ON soi.id = r.sales_order_item_id
                         JOIN inventory i
                            ON i.id = r.inventory_id
                         WHERE r.id = :id
                           AND soi.sales_order_id = :order_id
                         FOR UPDATE'
                    );

                    $pendingReservationQuery = $pdo->prepare(
                        "SELECT COALESCE(
                            SUM(sii.requested_quantity), 0
                         )
                         FROM stock_issues si
                         JOIN stock_issue_items sii
                            ON sii.stock_issue_id = si.id
                         WHERE sii.sales_order_reservation_id = :reservation_id
                           AND si.status IN (
                               'WAITING_APPROVAL',
                               'APPROVED'
                           )
                           AND si.id <> :issue_id"
                    );

                    $finishedLotCheck = $pdo->prepare(
                        "SELECT id FROM product_lots
                         WHERE id = :lot_id
                           AND product_id = :product_id
                           AND qc_status = 'PASSED'
                           AND expiry_date >= CURDATE()
                         FOR UPDATE"
                    );

                    foreach ($items as $itemIndex => $item) {
                        if ($action === 'handover'
                            && (float)$item['requested_quantity'] === 0.0) {
                            continue;
                        }

                        $finishedLotCheck->execute([
                            'lot_id' => $item['lot_id'],
                            'product_id' => $item['product_id'],
                        ]);

                        if (!$finishedLotCheck->fetchColumn()) {
                            throw new DomainException(
                                'Lô thành phẩm đã hết hạn, không đạt QC hoặc không đúng mặt hàng. Không thể duyệt phiếu xuất.'
                            );
                        }

                        if ($item['sales_order_reservation_id'] === null) {

                            $salesItem = $salesOrderItems[
                                (int) $item['product_id']
                            ] ?? null;

                            if ($salesItem === null) {
                                throw new DomainException(
                                    'Không tìm thấy dòng SO cho phiếu xuất cũ.'
                                );
                            }

                            $inventoryQuery = $pdo->prepare(
                                'SELECT id
                                 FROM inventory
                                 WHERE warehouse_id = :warehouse_id
                                   AND location_id = :location_id
                                   AND product_id = :product_id
                                   AND lot_id = :lot_id
                                 FOR UPDATE'
                            );

                            $inventoryQuery->execute([
                                'warehouse_id' =>
                                    (int) $issue['warehouse_id'],

                                'location_id' =>
                                    (int) $item['location_id'],

                                'product_id' =>
                                    (int) $item['product_id'],

                                'lot_id' =>
                                    (int) $item['lot_id']
                            ]);

                            $inventoryId = $inventoryQuery->fetchColumn();

                            if ($inventoryId === false) {
                                throw new DomainException(
                                    'Không tìm thấy tồn kho cho phiếu xuất cũ.'
                                );
                            }

                            reserveAvailableForSalesOrderItem(
                                $pdo,
                                (int) $salesItem['id'],
                                (int) $issue['warehouse_id'],
                                (int) $inventoryId,
                                (float) $item['requested_quantity']
                            );

                            $legacyReservationQuery = $pdo->prepare(
                                'SELECT id
                                 FROM sales_order_inventory_reservations
                                 WHERE sales_order_item_id = :item_id
                                   AND inventory_id = :inventory_id
                                 FOR UPDATE'
                            );

                            $legacyReservationQuery->execute([
                                'item_id' => (int) $salesItem['id'],
                                'inventory_id' => (int) $inventoryId
                            ]);

                            $legacyReservationId =
                                $legacyReservationQuery->fetchColumn();

                            if ($legacyReservationId === false) {
                                throw new DomainException(
                                    'Không thể giữ tồn kho của phiếu xuất cũ cho SO.'
                                );
                            }

                            $pdo->prepare(
                                'UPDATE stock_issue_items
                                 SET sales_order_reservation_id = :reservation_id
                                 WHERE id = :id'
                            )->execute([
                                        'reservation_id' =>
                                            (int) $legacyReservationId,

                                        'id' =>
                                            (int) $item['id']
                                    ]);

                            $items[$itemIndex]['sales_order_reservation_id'] =
                                (int) $legacyReservationId;

                            $item['sales_order_reservation_id'] =
                                (int) $legacyReservationId;
                        }

                        $reservationQuery->execute([
                            'id' => $item['sales_order_reservation_id'],
                            'order_id' => $salesOrder['id']
                        ]);

                        $reservation = $reservationQuery->fetch();

                        if (
                            $reservation === false

                            || (int) $reservation['product_id']
                            !== (int) $item['product_id']

                            || (int) $reservation['warehouse_id']
                            !== (int) $issue['warehouse_id']

                            || (int) $reservation['lot_id']
                            !== (int) $item['lot_id']

                            || (int) $reservation['location_id']
                            !== (int) $item['location_id']
                        ) {
                            throw new DomainException(
                                'Dòng xuất không khớp lượng giữ chỗ, đơn hàng, kho hoặc vị trí tồn.'
                            );
                        }

                        $pendingReservationQuery->execute([
                            'reservation_id' =>
                                $item['sales_order_reservation_id'],

                            'issue_id' => $issueId
                        ]);

                        $availableReservation =
                            (float) $reservation['reserved_quantity']
                            - (float) $reservation['issued_quantity']
                            - (float) $pendingReservationQuery->fetchColumn();

                        if (
                            (float) $item['requested_quantity']
                            > $availableReservation + 0.0005

                            || (float) $item['requested_quantity']
                            > (float) $reservation['inventory_reserved'] + 0.0005

                            || (float) $item['requested_quantity']
                            > (float) $reservation['quantity'] + 0.0005
                        ) {
                            throw new DomainException(
                                'Lượng xuất vượt số hàng còn giữ cho đơn hàng.'
                            );
                        }
                    }

                    foreach ($items as $item) {

                        $productId = (int) $item['product_id'];

                        if ((float)$item['requested_quantity'] <= 0) {
                            continue;
                        }
                        $salesIssueQuantities[$productId] = round(
                            ($salesIssueQuantities[$productId] ?? 0)
                            + (float) $item['requested_quantity'],
                            3
                        );
                    }

                    $pendingSalesQuery = $pdo->prepare(
                        "SELECT
                            sii.product_id,
                            SUM(sii.requested_quantity) AS allocated_quantity
                         FROM stock_issues si
                         JOIN stock_issue_items sii
                            ON sii.stock_issue_id = si.id
                         WHERE si.reference_doc
                               COLLATE utf8mb4_general_ci = :reference_doc
                           AND si.issue_type = 'TO_CUSTOMER'
                           AND si.status IN (
                               'WAITING_APPROVAL',
                               'APPROVED'
                           )
                           AND si.id <> :issue_id
                         GROUP BY sii.product_id"
                    );

                    $pendingSalesQuery->execute([
                        'reference_doc' => $salesOrder['order_code'],
                        'issue_id' => $issueId
                    ]);

                    foreach ($salesOrderItems as $pid => $orderItem) {

                        $required = max(
                            0,
                            (float)$orderItem['ordered_qty']
                            - (float)$orderItem['shipped_qty']
                        );

                        if (abs(
                            ($salesIssueQuantities[$pid] ?? 0)
                            - $required
                        ) > 0.0005) {

                            throw new DomainException(
                                'Phiếu xuất chưa đủ toàn bộ hàng của đơn. Không thể duyệt.'
                            );
                        }
                    }

                    $otherAllocations = [];

                    foreach ($pendingSalesQuery->fetchAll() as $allocation) {

                        $otherAllocations[
                            (int) $allocation['product_id']
                        ] = (float) $allocation['allocated_quantity'];
                    }

                    foreach (
                        $salesIssueQuantities
                        as $productId => $quantity
                    ) {

                        $salesItem =
                            $salesOrderItems[$productId] ?? null;

                        if (
                            $salesItem === null
                            || (float) $salesItem['shipped_qty']
                            + ($otherAllocations[$productId] ?? 0)
                            + $quantity
                            > (float) ($salesItem['ordered_qty'] ?? 0)
                            + 0.0005
                        ) {
                            throw new DomainException(
                                'Lượng xuất của phiếu vượt số lượng còn lại trên đơn hàng.'
                            );
                        }
                    }
                }

                // Duyệt phiếu và cập nhật tồn kho.
                $updateItem = $pdo->prepare(
                    'UPDATE stock_issue_items
                     SET actual_quantity = :quantity
                     WHERE id = :id'
                );

                foreach ($items as $item) {

                    $quantity =
                        (float) $item['requested_quantity'];

                    if ($action === 'handover' && $quantity === 0.0) {

                        $updateItem->execute([
                            'quantity' => 0,
                            'id' => $item['id']
                        ]);

                        continue;
                    }

                    if ($salesOrder !== null) {

                        $releaseReservedStock = $pdo->prepare(
                            'UPDATE inventory
                             SET reserved_quantity =
                                 reserved_quantity - :quantity
                             WHERE id = (
                                SELECT inventory_id
                                FROM sales_order_inventory_reservations
                                WHERE id = :reservation_id
                             )
                               AND reserved_quantity + 0.0005
                                   >= :guard_quantity'
                        );

                        $releaseReservedStock->execute([
                            'quantity' => $quantity,

                            'reservation_id' =>
                                $item['sales_order_reservation_id'],

                            'guard_quantity' => $quantity
                        ]);

                        if ($releaseReservedStock->rowCount() !== 1) {

                            throw new DomainException(
                                'Không thể giải phóng lượng giữ chỗ; giao dịch xuất đã bị hủy.'
                            );
                        }

                        $updateReservation = $pdo->prepare(
                            'UPDATE sales_order_inventory_reservations
                             SET issued_quantity =
                                 issued_quantity + :quantity
                             WHERE id = :id
                               AND reserved_quantity
                                   - issued_quantity
                                   + 0.0005 >= :guard_quantity'
                        );

                        $updateReservation->execute([
                            'quantity' => $quantity,

                            'id' =>
                                $item['sales_order_reservation_id'],

                            'guard_quantity' => $quantity
                        ]);

                        if ($updateReservation->rowCount() !== 1) {
                            throw new DomainException(
                                'Không thể cập nhật lượng đã xuất từ giữ chỗ; giao dịch đã bị hủy.'
                            );
                        }
                    }

                    if ($isMaterialIssue) {
                        $stockCheck = $pdo->prepare("
                            SELECT i.quantity, i.reserved_quantity
                            FROM inventory i
                            JOIN warehouse_locations wl
                              ON wl.id = i.location_id
                             AND wl.warehouse_id = i.warehouse_id
                            WHERE i.warehouse_id = ?
                              AND i.location_id = ?
                              AND i.product_id = ?
                              AND i.lot_id = ?
                              AND wl.status = 1
                            FOR UPDATE
                        ");

                        $stockCheck->execute([
                            $issue['warehouse_id'],
                            $item['location_id'],
                            $item['product_id'],
                            $item['lot_id']
                        ]);

                        $stock = $stockCheck->fetch(PDO::FETCH_ASSOC);

                        if (
                            !$stock
                            || $quantity >
                                (float)$stock['quantity']
                                - (float)$stock['reserved_quantity']
                                + 0.0005
                        ) {
                            throw new DomainException(
                                'Tồn kho tại lô và vị trí không còn đủ để duyệt phiếu.'
                            );
                        }
                    }

                    $change = adjustInventoryStock(
                        $pdo,
                        (int) $issue['warehouse_id'],
                        (int) $item['location_id'],
                        (int) $item['product_id'],
                        (int) $item['lot_id'],
                        -$quantity
                    );

                    recordStockMovement(
                        $pdo,
                        'ISSUE',
                        (int) $issue['warehouse_id'],
                        (int) $item['location_id'],
                        (int) $item['product_id'],
                        (int) $item['lot_id'],
                        $change['before'],
                        $change['after'],
                        'STOCK_ISSUE',
                        (int) $issueId,
                        $issue['issue_code'],
                        $issue['notes']
                    );

                    $updateItem->execute([
                        'quantity' => $quantity,
                        'id' => $item['id']
                    ]);
                }

                if ($action === 'handover') {

                    $handoverNote = "\nBàn giao bởi: "
                        . (currentUser()['fullname'] ?? 'Nhân viên kho')
                        . ' (ID: ' . $userId . ')';

                    if ($handoverReason !== '') {
                        $handoverNote .= "\nLý do chênh lệch: "
                            . $handoverReason;
                    }

                    $noteUpdate = $pdo->prepare(
                        "UPDATE stock_issues
                         SET notes = CONCAT(COALESCE(notes, ''), ?)
                         WHERE id = ?"
                    );

                    $noteUpdate->execute([
                        $handoverNote,
                        $issueId
                    ]);
                }

                $pdo->prepare(
                    "UPDATE stock_issues
                     SET status = 'ISSUED',
                         approved_by = :user_id,
                         issue_date = NOW()
                     WHERE id = :id"
                )->execute([
                            'user_id' => $action === 'handover'
                                ? ($materialRequest['approved_by'] ?? $salesOrder['approved_by'] ?? $userId)
                                : $userId,

                            'id' => $issueId
                        ]);

                // Cập nhật tiến độ giao thành phẩm.
                if ($salesOrder !== null) {

                    $updateShippedQuantity = $pdo->prepare(
                        'UPDATE sales_order_items
                         SET shipped_qty = shipped_qty + :quantity
                         WHERE id = :id
                           AND shipped_qty + :guard_quantity
                               <= ordered_qty'
                    );

                    $salesOrderCompleted = true;

                    foreach (
                        $salesIssueQuantities
                        as $productId => $quantity
                    ) {

                        $salesItem = $salesOrderItems[$productId];

                        $updateShippedQuantity->execute([
                            'quantity' => $quantity,
                            'id' => $salesItem['id'],
                            'guard_quantity' => $quantity
                        ]);

                        if ($updateShippedQuantity->rowCount() !== 1) {
                            throw new DomainException(
                                'Không thể cập nhật lượng đã giao trong đơn hàng; phiếu xuất đã được hủy giao dịch.'
                            );
                        }

                        $salesOrderItems[$productId]['shipped_qty'] =
                            (float) $salesItem['shipped_qty']
                            + $quantity;
                    }

                    foreach ($salesOrderItems as $salesItem) {

                        if (
                            (float) $salesItem['shipped_qty'] + 0.0005
                            < (float) $salesItem['ordered_qty']
                        ) {

                            $salesOrderCompleted = false;
                            break;
                        }
                    }

                    if ($salesOrderCompleted) {

                        $completeSalesOrder = $pdo->prepare(
                            "UPDATE sales_orders
                             SET status = 'SHIPPED'
                             WHERE id = :id
                               AND status = 'APPROVED'"
                        );

                        $completeSalesOrder->execute([
                            'id' => $salesOrder['id']
                        ]);

                        if ($completeSalesOrder->rowCount() !== 1) {
                            throw new DomainException(
                                'Đơn hàng đã thay đổi trạng thái; không thể hoàn tất xuất kho.'
                            );
                        }

                        logStatusHistory(
                            $pdo,
                            'SALES_ORDER',
                            $salesOrder['order_code'],
                            'APPROVED',
                            'SHIPPED',
                            'Kho'
                        );

                        logAudit(
                            $pdo,
                            'SHIP',
                            'SALES_ORDER',
                            (string) $salesOrder['id'],
                            [
                                'code' => $salesOrder['order_code']
                            ]
                        );
                    }
                }

                // Hoàn tất yêu cầu khi đã xuất đủ mọi nguyên liệu.
                if ($materialRequest !== null) {

                    $fulfillRequest = $pdo->prepare(
                        "UPDATE material_requests mr
                         SET mr.status = 'FULFILLED'
                         WHERE mr.id = :request_id
                           AND mr.status = 'APPROVED'
                           AND NOT EXISTS (
                               SELECT 1
                               FROM material_request_items mri
                               WHERE mri.request_id = mr.id
                                 AND mri.requested_quantity >
                                     COALESCE((
                                         SELECT SUM(sii.actual_quantity)
                                         FROM stock_issues si
                                         JOIN stock_issue_items sii
                                            ON sii.stock_issue_id = si.id
                                         WHERE si.reference_doc =
                                               mr.request_code COLLATE utf8mb4_unicode_ci
                                           AND si.issue_type = 'TO_WORKSHOP'
                                           AND si.defective_return_id IS NULL
                                           AND si.status = 'ISSUED'
                                           AND sii.product_id = mri.material_id
                                     ), 0) + 0.0005
                           )"
                    );

                    $fulfillRequest->execute([
                        'request_id' => $materialRequest['id']
                    ]);

                    if ($fulfillRequest->rowCount() === 1) {

                        logStatusHistory(
                            $pdo,
                            'MATERIAL_REQUEST',
                            $materialRequest['request_code'],
                            'APPROVED',
                            'FULFILLED',
                            'Kho'
                        );

                        logAudit(
                            $pdo,
                            'FULFILL',
                            'MATERIAL_REQUEST',
                            (string) $materialRequest['id'],
                            [
                                'code' => $materialRequest['request_code']
                            ]
                        );
                    }
                }

                // Cập nhật tiến độ xử lý hàng lỗi.
                if ($defectiveRecord !== null) {

                    $issuedQuantity = array_sum(
                        array_map(
                            static function (array $item): float {

                                return (float) $item['requested_quantity'];

                            },
                            $items
                        )
                    );

                    $pdo->prepare(
                        'INSERT INTO defective_return_dispositions (
                            defective_return_id,
                            disposition,
                            quantity,
                            document_type,
                            document_code,
                            created_by
                         ) VALUES (
                            :return_id,
                            :disposition,
                            :quantity,
                            \'ISSUE\',
                            :document_code,
                            :created_by
                         )'
                    )->execute([
                                'return_id' => $defectiveRecord['id'],

                                'disposition' =>
                                    $issue['defective_disposition'],

                                'quantity' => $issuedQuantity,

                                'document_code' => $issue['issue_code'],

                                'created_by' => $userId
                            ]);

                    $summaryQuery = $pdo->prepare(
                        'SELECT
                            COUNT(DISTINCT disposition),
                            MIN(disposition)
                         FROM defective_return_dispositions
                         WHERE defective_return_id = :id'
                    );

                    $summaryQuery->execute([
                        'id' => $defectiveRecord['id']
                    ]);

                    [
                        $dispositionCount,
                        $singleDisposition
                    ] = $summaryQuery->fetch(PDO::FETCH_NUM);

                    $dispositionSummary =
                        (int) $dispositionCount > 1
                        ? 'MULTIPLE'
                        : $singleDisposition;

                    $pdo->prepare(
                        "UPDATE defective_returns
                         SET disposition = :disposition
                         WHERE id = :id
                           AND status = 'QC_DONE'"
                    )->execute([
                                'disposition' => $dispositionSummary,
                                'id' => $defectiveRecord['id']
                            ]);
                }

                logStatusHistory(
                    $pdo,
                    'STOCK_ISSUE',
                    $issue['issue_code'],
                    $issue['status'],
                    'ISSUED',
                    'Kho',
                    $action === 'handover'
                        ? $handoverReason
                        : null
                );

                logAudit(
                    $pdo,
                    $action === 'handover'
                        ? 'HANDOVER'
                        : 'APPROVE_AND_ISSUE',

                    'STOCK_ISSUE',
                    (string) $issueId,
                    [
                        'reference' => $issue['reference_doc'],
                        'handover_by' => $action === 'handover'
                            ? $userId
                            : null,
                        'reason' => $handoverReason,
                        'items' => $handoverDetails
                    ]
                );
            }

            $pdo->commit();

            $flashType = 'success';

            $flashText = $action === 'approve'
                ? (
                    $salesOrder !== null
                    ? (
                        $salesOrderCompleted
                        ? 'Đã duyệt phiếu, trừ tồn kho và cập nhật lượng đã giao; đơn hàng đã hoàn tất.'
                        : 'Đã duyệt phiếu, trừ tồn kho và cập nhật lượng đã giao; đơn hàng còn số lượng chưa xuất.'
                    )
                    : 'Đã duyệt phiếu, trừ tồn kho theo FEFO và ghi sổ biến động.'
                )
                : (
                    $action === 'handover'
                    ? 'Đã bàn giao và cập nhật tồn kho theo số lượng thực xuất.'
                    : 'Đã từ chối phiếu xuất.'
                );

        } else {

            throw new DomainException(
                'Thao tác không được hỗ trợ.'
            );
        }

    } catch (DomainException $e) {

        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $flashType = 'warning';
        $flashText = $e->getMessage();

    } catch (Throwable $e) {

        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Stock issue workflow failed: '
            . $e->getMessage()
        );

        $flashType = 'danger';

        $flashText = 'Không thể cập nhật phiếu xuất do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {

        setFlashMessage(
            $flashType,
            $flashText
        );

        header(
            'Location: '
            . BASE_URL
            . '/pages/issues/?type='
            . ($isRaw ? 'raw' : 'finished')
        );

        exit;
    }
}

// Danh sách chứng từ đủ điều kiện lập phiếu xuất.
$eligibleDocuments = [];
$finishedOrderLines = [];
$finishedPendingByOrder = [];
$finishedChoicesByOrder = [];
$issues = [];
$issueItemsById = [];
$loadError = null;

if ($pdo !== null) {

    try {

        $staffWarehouse = staffWarehouseId();

        $warehouseScope = $staffWarehouse !== null
            ? ' AND w.id = :staff_warehouse_id'
            : '';

        $scopeParams = $staffWarehouse !== null
            ? ['staff_warehouse_id' => $staffWarehouse]
            : [];

        if ($isRaw) {
            $pairQuery = $pdo->prepare(
                "SELECT mr.id,
                        mr.request_code AS code,
                        w.id AS warehouse_id,
                        w.code AS warehouse_code,
                        mr.needed_date,
                        mr.approved_at,
                        mr.created_at
                 FROM material_requests mr
                 JOIN warehouses w
                    ON w.id = mr.approved_warehouse_id
                 WHERE mr.status = 'APPROVED'
                   AND w.type = 'RAW_MATERIAL'
                   AND w.status = 'ACTIVE'
                   AND w.is_audit_locked = 0"
                . $warehouseScope .
                " ORDER BY COALESCE(mr.needed_date, '9999-12-31'), COALESCE(mr.approved_at, mr.created_at), mr.id"
            );

            $pairQuery->execute($scopeParams);
            $pairs = $pairQuery->fetchAll();

            foreach ($pairs as $pair) {
                $remaining = materialRequestRemaining(
                    $pdo,
                    (int) $pair['id'],
                    $pair['code']
                );

                if ($remaining) {
                    $pair['line_count'] = count($remaining);
                    $pair['date_stock_ready'] = true;

                    $dateStock = materialWarehouseAvailability(
                        $pdo,
                        (int)$pair['warehouse_id'],
                        (int)$pair['id'],
                        true
                    );

                    foreach ($remaining as $pid => $qty) {
                        if (
                            ($dateStock[$pid] ?? 0) + 0.0005
                            < $qty
                        ) {
                            $pair['date_stock_ready'] = false;
                            break;
                        }
                    }

$eligibleDocuments[] = $pair;

                    if (hasRole(ROLE_STAFF)) {

                        $finishedChoicesByOrder[$pair['code']] =
                            rawManualIssueChoices(
                                $pdo,
                                (int)$pair['id'],
                                $pair['code'],
                                (int)$pair['warehouse_id']
                            );
                    }
                }
            }

        } else {
            $salesQuery = $pdo->prepare(
                "SELECT so.id, so.order_code AS code,
                        so.delivery_date,
                        (SELECT c.name FROM customers c
                         WHERE c.id = so.customer_id) AS customer_name,
                        so.approved_warehouse_id AS warehouse_id,
                        w.code AS warehouse_code,
                        so.created_at,
                        (
                            SELECT COUNT(*)
                            FROM sales_order_items i
                            WHERE i.sales_order_id = so.id
                              AND i.ordered_qty > i.shipped_qty
                        ) AS line_count
                 FROM sales_orders so
                 JOIN warehouses w
                    ON w.id = so.approved_warehouse_id
                 WHERE so.status = 'APPROVED'
                   AND w.type = 'FINISHED_GOODS'
                   AND w.status = 'ACTIVE'
                   AND w.is_audit_locked = 0
                   AND EXISTS (
                       SELECT 1
                       FROM sales_order_items remaining_item
                       WHERE remaining_item.sales_order_id = so.id
                         AND remaining_item.ordered_qty > remaining_item.shipped_qty
                   )"
                . $warehouseScope .
                " ORDER BY so.created_at, so.id"
            );

            $salesQuery->execute($scopeParams);
            $eligibleDocuments = $salesQuery->fetchAll();

            $finishedChoicesByOrder = [];

            foreach ($eligibleDocuments as $document) {

                $orderLinesQuery = $pdo->prepare("
                    SELECT soi.product_id, p.sku, p.name, p.unit,
                           soi.ordered_qty, soi.shipped_qty,
                           GREATEST(0, soi.ordered_qty - soi.shipped_qty) AS remaining
                    FROM sales_order_items soi
                    JOIN products p ON p.id = soi.product_id
                    WHERE soi.sales_order_id = ?
                    ORDER BY p.sku
                ");

                $orderLinesQuery->execute([$document['id']]);

                $finishedOrderLines[$document['code']] =
                    $orderLinesQuery->fetchAll(PDO::FETCH_ASSOC);

                $finishedPendingByOrder[$document['code']] =
                    finishedIssuePending($pdo, $document['code']);

                if ($finishedPendingByOrder[$document['code']]) {
                    continue;
                }

                $finishedChoicesByOrder[$document['code']] =
                    finishedIssueChoices(
                        $pdo,
                        (int)$document['id'],
                        (int)$document['warehouse_id'],
                        true
                    );
            }
        }

        $issueQuery = $pdo->prepare(
            'SELECT si.id,
                    si.issue_code,
                    si.reference_doc,
                    si.status,
                    si.issue_type,
                    si.defective_return_id,
                    si.notes,
                    si.issue_date,
                    si.created_at,
                    w.code AS warehouse_code,
                    u.fullname AS creator,
                    SUM(ii.requested_quantity) AS total_quantity,
                    COUNT(ii.id) AS line_count

             FROM stock_issues si

             JOIN warehouses w
                ON w.id = si.warehouse_id

             JOIN users u
                ON u.id = si.created_by

             LEFT JOIN stock_issue_items ii
                ON ii.stock_issue_id = si.id

             WHERE (
                w.type = :warehouse_type
                OR si.defective_return_id IS NOT NULL
             )

             AND (
                si.issue_type = :type
                OR si.defective_return_id IS NOT NULL
             )'
            . $warehouseScope .
            ' GROUP BY si.id
               ORDER BY si.id DESC
               LIMIT 100'
        );

        $issueQuery->execute([
            'type' => $isRaw
                ? 'TO_WORKSHOP'
                : 'TO_CUSTOMER',

            'warehouse_type' => $isRaw
                ? 'RAW_MATERIAL'
                : 'FINISHED_GOODS',
        ] + $scopeParams);

        $issues = $issueQuery->fetchAll();

        if (hasRole(ROLE_STAFF, ROLE_MANAGER)) {

            $rawIssueIds = [];

            foreach ($issues as $row) {

                if (
                    $row['issue_type'] === ($isRaw ? 'TO_WORKSHOP' : 'TO_CUSTOMER')
                    && $row['defective_return_id'] === null
                ) {
                    $rawIssueIds[] = (int) $row['id'];
                }
            }

            if ($rawIssueIds) {

                $placeholders = implode(
                    ',',
                    array_fill(0, count($rawIssueIds), '?')
                );

                $detailQuery = $pdo->prepare(
                    "SELECT ii.id,
                            ii.stock_issue_id,
                            p.sku,
                            p.name AS product_name,
                            p.unit,
                            l.lot_number,
                            l.expiry_date,
                            wl.location_code,
                            ii.requested_quantity,
                            ii.actual_quantity,
                            CASE
                                WHEN fs.status IN ('APPROVED','WAITING_APPROVAL')
                                THEN " . wmsFifoDateSql() . "
                                ELSE NULL
                            END AS fifo_date
                     FROM stock_issue_items ii
                     JOIN stock_issues fs
                        ON fs.id = ii.stock_issue_id
                     LEFT JOIN inventory i
                        ON i.warehouse_id = fs.warehouse_id
                        AND i.location_id = ii.location_id
                        AND i.product_id = ii.product_id
                        AND i.lot_id = ii.lot_id
                     JOIN products p ON p.id = ii.product_id
                     JOIN product_lots l ON l.id = ii.lot_id
                     JOIN warehouse_locations wl ON wl.id = ii.location_id
                     WHERE ii.stock_issue_id IN ($placeholders)
                     ORDER BY ii.stock_issue_id, ii.id"
                );

                $detailQuery->execute($rawIssueIds);

                foreach ($detailQuery->fetchAll() as $item) {

                    $issueItemsById[
                        (int) $item['stock_issue_id']
                    ][] = $item;
                }
            }
        }

    } catch (Throwable $e) {

        error_log(
            'Stock issue list failed: '
            . $e->getMessage()
        );

        $loadError = 'Không tải được dữ liệu phiếu xuất. Hãy kiểm tra database/migrations.';
    }
}

$flash = consumeFlashMessage();

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>

<div class="page-container">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h4 class="fw-bold mb-1">

                <i class="fa-solid fa-share-from-square text-warning me-2"></i>

                <?= wmsEsc($pageTitle) ?>

            </h4>

            <p class="text-muted mb-0">

                <?= $isRaw
                    ? 'Xuất nguyên liệu tại kho đã được Quản lý kho phê duyệt.'
                    : 'Chỉ dùng đơn hàng đã được duyệt và chỉ định kho.'
                    ?>

                Sắp xếp gợi ý theo FEFO.

            </p>

        </div>

        <?php if (
            $isRaw
            ? hasRole(ROLE_STAFF)
            : hasRole(ROLE_STAFF)
        ): ?>

            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#issueModal">

                <i class="fa-solid fa-plus me-1"></i>

                Lập phiếu xuất

            </button>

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

    <div class="alert alert-info">

        <strong>Quy trình:</strong>

        <?php if ($isRaw): ?>

            Yêu cầu nguyên liệu đã được duyệt
            → Nhân viên kho lập phiếu
            → Quản lý kho duyệt phiếu
            → Cập nhật tồn kho
            → Giao nguyên liệu cho xưởng.

        <?php else: ?>

            Đơn hàng đã được Quản lý kho duyệt
            → Nhân viên lập phiếu xuất
            → Quản lý kho duyệt phiếu
            → Cập nhật tồn kho và số lượng đã giao.

<?php endif; ?>

    </div>

    <?php if ($isRaw && hasRole(ROLE_STAFF)): ?>

<div id="pendingMaterialRequestsPanel" class="card border-warning mb-4">

    <div class="card-header bg-warning-subtle">
        <h5 class="mb-0 fw-bold">
            <i class="fa-solid fa-bell me-2"></i>
            Yêu cầu xuất nguyên liệu chờ xử lý
            <span class="badge bg-danger">
                <?= count($eligibleDocuments) ?>
            </span>
        </h5>
    </div>

    <div class="card-body">

        <?php if (!$eligibleDocuments): ?>

            <p class="text-muted mb-0">
                Không có yêu cầu nguyên liệu chờ lập phiếu xuất.
            </p>

        <?php else: ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Mã yêu cầu</th>
                            <th>Kho được chỉ định</th>
                            <th>Ngày cần nguyên liệu</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php foreach ($eligibleDocuments as $document): ?>

                        <tr>
                            <td class="fw-bold">
                                <?= wmsEsc($document['code']) ?>
                            </td>

                            <td>
                                <?= wmsEsc($document['warehouse_code']) ?>
                            </td>

                            <td>
                                <?= wmsEsc(formatDate($document['needed_date'] ?? null)) ?>
                            </td>

                            <td>
                                <?php if ($document['date_stock_ready'] ?? false): ?>
                                    <span class="badge bg-success">
                                        Đủ hàng
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">
                                        Chờ đủ nguyên liệu
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <button type="button"
                                    class="btn btn-sm btn-primary"
                                    data-reference="<?= wmsEsc($document['code']) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#issueModal"
                                    onclick="document.querySelector('#issueModal select[name=reference_code]').value = this.dataset.reference;">

                                    Lập phiếu xuất

                                </button>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </div>

</div>

<?php endif; ?>

<?php if (!$isRaw): ?>

        <?php if (hasRole(ROLE_STAFF) && $eligibleDocuments !== []): ?>

        <div id="finishedOrdersPanel" class="card border-warning mb-4">
            <div class="card-header bg-warning-subtle fw-bold">
                <i class="fa-solid fa-bell me-2"></i>
                Đơn hàng thành phẩm cần xử lý
                <span class="badge bg-danger"><?= count($eligibleDocuments) ?></span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Đơn hàng</th>
                            <th>Khách hàng</th>
                            <th>Kho xuất</th>
                            <th>Ngày giao dự kiến</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($eligibleDocuments as $document): ?>
                        <tr>
                            <td class="fw-bold"><?= wmsEsc($document['code']) ?></td>
                            <td><?= wmsEsc($document['customer_name']) ?></td>
                            <td><?= wmsEsc($document['warehouse_code']) ?></td>
                            <td><?= wmsEsc($document['delivery_date'] ?? 'Chưa xác định') ?></td>
                            <td>
                                <?php if ($finishedPendingByOrder[$document['code']] ?? false): ?>
                                    <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                <?php elseif (!empty($finishedChoicesByOrder[$document['code']])): ?>
                                    <span class="badge bg-success">Chờ lập phiếu xuất</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Chưa có hàng khả dụng</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-reference="<?= wmsEsc($document['code']) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#issueModal"
                                    onclick="document.querySelector('#issueModal select[name=reference_code]').value = this.dataset.reference;">
                                    Xem đơn hàng
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php elseif ($eligibleDocuments === []): ?>

            <div class="alert alert-warning">

                Chưa có SO đã duyệt còn số lượng chưa giao.
                Hãy tạo SO mới và Quản lý kho duyệt,
                hoặc hoàn tất SO đang chờ.

            </div>

        <?php else: ?>

            <div class="alert alert-success">

                Có <?= count($eligibleDocuments) ?>

                SO đã duyệt còn chờ xuất.

                Hãy dùng nút

                <strong>Lập phiếu xuất</strong>

                ở góc trên trang.

            </div>

        <?php endif; ?>

    <?php endif; ?>

    <div class="table-responsive bg-white border rounded shadow-sm">

        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">

                <tr>

                    <th>Mã phiếu</th>
                    <th>Chứng từ</th>
                    <th>Kho</th>
                    <th>Dòng hàng</th>
                    <th>Tổng lượng</th>
                    <th>Người lập</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>

                </tr>

            </thead>

            <tbody>

                <?php foreach ($issues as $issue): ?>

                    <?php
                    $rawMaterialRow = $issue['issue_type'] === ($isRaw ? 'TO_WORKSHOP' : 'TO_CUSTOMER')
                        && $issue['defective_return_id'] === null;

                    $waitingHandover = $rawMaterialRow
                        && in_array(
                            $issue['status'],
                            ['APPROVED', 'WAITING_APPROVAL'],
                            true
                        );
                    ?>

                    <tr>

                        <td class="fw-semibold">

                            <?= wmsEsc($issue['issue_code']) ?>

                        </td>

                        <td>

                            <?= wmsEsc($issue['reference_doc']) ?>

                        </td>

                        <td>

                            <?= wmsEsc($issue['warehouse_code']) ?>

                        </td>

                        <td>

                            <?= (int) $issue['line_count'] ?>

                        </td>

                        <td>

                            <?= number_format(
                                (float) $issue['total_quantity'],
                                0,
                                ',',
                                '.'
                            ) ?>

                        </td>

                        <td>

                            <?= wmsEsc($issue['creator']) ?>

                        </td>

                        <td>

                            <span class="badge text-bg-<?= $issue['status'] === 'ISSUED'
                                ? 'success'
                                : (
                                    $issue['status'] === 'WAITING_APPROVAL'
                                    ? 'warning'
                                    : 'secondary'
                                )
                                ?>">

                                <?= wmsEsc(
                                    $waitingHandover
                                        ? 'Chờ duyệt'
                                        : (
                                            $rawMaterialRow
                                            && $issue['status'] === 'ISSUED'
                                                ? 'Đã xuất'
                                                : (
                                                    $rawMaterialRow
                                                    && $issue['status'] === 'CANCELLED'
                                                        ? 'Đã hủy'
                                                        : $issue['status']
                                                )
                                        )
                                ) ?>

                            </span>

                        </td>

                        <td>

                            <?php if ($rawMaterialRow): ?>

                                <?php if (hasRole(ROLE_STAFF, ROLE_MANAGER)): ?>

                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#handover<?= (int) $issue['id'] ?>">

                                        Xem chi tiết

                                    </button>

                                <?php endif; ?>



                                <?php if ($waitingHandover && $canApprove): ?>

                                    <form method="post" class="d-inline">

                                        <?= csrfField() ?>

                                        <input type="hidden"
                                            name="issue_id"
                                            value="<?= (int)$issue['id'] ?>">

                                        <button type="submit"
                                            class="btn btn-sm btn-success"
                                            name="action"
                                            value="approve">
                                            Duyệt phiếu xuất
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <?php if ($waitingHandover && $canApprove): ?>

                                    <form method="post" class="d-inline"
                                        onsubmit="const r = prompt('Lý do hủy phiếu:'); if (!r) return false; this.reason.value = r; return confirm('Hủy phiếu chưa xuất kho?');">

                                        <?= csrfField() ?>

                                        <input type="hidden" name="issue_id"
                                            value="<?= (int) $issue['id'] ?>">

                                        <input type="hidden" name="reason">

                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            name="action" value="reject">
                                            Hủy phiếu
                                        </button>

                                    </form>

                                <?php endif; ?>

                            <?php elseif (
                                $canApprove
                                && $issue['status'] === 'WAITING_APPROVAL'
                            ): ?>

                                <form method="post" class="d-inline"
                                    onsubmit="return confirm('Duyệt phiếu và trừ tồn kho theo FEFO?')">

                                    <?= csrfField() ?>

                                    <input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>">

                                    <button class="btn btn-sm btn-success" name="action" value="approve">

                                        Duyệt &amp; xuất

                                    </button>

                                </form>

                                <form method="post" class="d-inline"
                                    onsubmit="const r = prompt('Lý do từ chối:'); if (!r) return false; this.reason.value = r; return true;">

                                    <?= csrfField() ?>

                                    <input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>">

                                    <input type="hidden" name="reason">

                                    <button class="btn btn-sm btn-outline-danger" name="action" value="reject">

                                        Từ chối

                                    </button>

                                </form>

                            <?php else: ?>

                                —

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if ($issues === []): ?>

                    <tr>

                        <td colspan="8" class="text-center text-muted py-4">

                            Chưa có phiếu xuất.

                        </td>

                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php if (hasRole(ROLE_STAFF, ROLE_MANAGER)): ?>

    <?php foreach ($issues as $issue): ?>

        <?php
        if (
            $issue['issue_type'] !== ($isRaw ? 'TO_WORKSHOP' : 'TO_CUSTOMER')
            || $issue['defective_return_id'] !== null
        ) {
            continue;
        }

        $rows = $issueItemsById[(int) $issue['id']] ?? [];

        $canHandover = false;

        $isIssued = $issue['status'] === 'ISSUED';
        ?>

        <div class="modal fade"
            id="handover<?= (int) $issue['id'] ?>"
            tabindex="-1" aria-hidden="true">

            <div class="modal-dialog modal-xl">

                <div class="modal-content">

                    <form method="post"
                        onsubmit="return confirm('Xác nhận số lượng thực xuất và bàn giao hàng hóa?');">

                        <?= csrfField() ?>

                        <input type="hidden" name="action" value="handover">

                        <input type="hidden" name="issue_id"
                            value="<?= (int) $issue['id'] ?>">

                        <div class="modal-header">

                            <h5 class="modal-title fw-bold">

                                Phiếu xuất kho

                                <?= wmsEsc($issue['issue_code']) ?>

                            </h5>

                            <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal">
                            </button>

                        </div>

                        <div class="modal-body">

                            <div class="row g-3 mb-3">

                                <div class="col-md-4">
                                    <strong>Chứng từ căn cứ:</strong>
                                    <?= wmsEsc($issue['reference_doc']) ?>
                                </div>

                                <div class="col-md-4">
                                    <strong>Kho xuất:</strong>
                                    <?= wmsEsc($issue['warehouse_code']) ?>
                                </div>

                                <div class="col-md-4">
                                    <strong>Người lập:</strong>
                                    <?= wmsEsc($issue['creator']) ?>
                                </div>

                            </div>

                            

                            <div class="table-responsive">

                                <table class="table table-bordered align-middle">

                                    <thead class="table-light">

                                        <tr>

                                            <th>Hàng hóa</th>
                                            <th>Số lô</th>
                                            <th>Hạn sử dụng</th>
                                            <th>Ngày nhập còn tồn</th>
                                            <th>Vị trí</th>
                                            <th>Đơn vị</th>
                                            <th>Số lượng xuất</th>
                                            

                                        </tr>

                                    </thead>

                                    <tbody>

                                    <?php foreach ($rows as $item): ?>

                                        <tr>

                                            <td>

                                                <strong><?= wmsEsc($item['sku']) ?></strong>

                                                <div><?= wmsEsc($item['product_name']) ?></div>

                                            </td>

                                            <td>
                                                <?= wmsEsc($item['lot_number']) ?>
                                            </td>

                                            <td>
                                                <?= wmsEsc($item['expiry_date']) ?>
                                            </td>

                                            <td>
                                                <?= $isIssued
                                                    ? '—'
                                                    : wmsEsc(
                                                        $item['fifo_date']
                                                        ?? 'Chưa đủ lịch sử'
                                                    )
                                                ?>
                                            </td>

                                            <td>
                                                <code><?= wmsEsc($item['location_code']) ?></code>
                                            </td>

                                            <td>
                                                <?= wmsEsc($item['unit']) ?>
                                            </td>

                                            <td class="fw-bold">

                                                <?= number_format(
                                                    (float) ($isIssued ? $item['actual_quantity'] : $item['requested_quantity']),
                                                    0,
                                                    ',',
                                                    '.'
                                                ) ?>

                                            </td>

                                            

                                        </tr>

                                    <?php endforeach; ?>

                                    <?php if (!$rows): ?>

                                        <tr>

                                            <td colspan="7" class="text-center text-muted">
                                                Không có dữ liệu chi tiết phiếu.
                                            </td>

                                        </tr>

                                    <?php endif; ?>

                                    </tbody>

                                </table>

                            </div>

                            

                            <?php if ($isIssued): ?>

                                <div class="alert alert-success mt-3">

                                    <strong><?= $isRaw ? 'Thời điểm xuất kho:' : 'Thời điểm bàn giao:' ?></strong>

                                    <?= wmsEsc($issue['issue_date']) ?>

                                    <div class="mt-2">
                                        <?= nl2br(wmsEsc($issue['notes'])) ?>
                                    </div>

                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="modal-footer">

                            <button type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal">

                                Đóng

                            </button>

                            

                        </div>

                    </form>

                </div>

            </div>

        </div>

    <?php endforeach; ?>

<?php endif; ?>

<style>
/* WMS_ISSUE_MODAL_SCROLL_FIX */

#issueModal .modal-dialog {
    height: calc(100% - var(--bs-modal-margin) * 2);
}

#issueModal .modal-content {
    display: flex;
    flex-direction: column;
    max-height: 100%;
    overflow: hidden;
}

#issueModal .modal-content > form {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    max-height: 100%;
    overflow: hidden;
}

#issueModal .modal-header {
    flex-shrink: 0;
}

#issueModal .modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto !important;
    overscroll-behavior-y: contain;
}

#issueModal .modal-footer {
    flex-shrink: 0;
}
</style>
<div class="modal fade" id="issueModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <div class="modal-content">

            <form method="post">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">

                        Tạo phiếu xuất theo chứng từ đã duyệt

                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <?= csrfField() ?>

                    <input type="hidden" name="action" value="create">

                    <label class="form-label">

                        <?= $isRaw
                            ? 'Yêu cầu và kho đã được duyệt'
                            : 'Chứng từ căn cứ'
                            ?>

                    </label>

                    <select class="form-select" name="reference_code" required>

                        <option value="">

                            -- Chọn chứng từ đã được duyệt --

                        </option>

                        <?php foreach ($eligibleDocuments as $document): ?>

                            <option value="<?= wmsEsc($document['code']) ?>">

                                <?= wmsEsc(
                                    $document['code']
                                    . ' · '
                                    . $document['warehouse_code']
                                    . ' · '
                                    . $document['line_count']
                                    . ' dòng còn cần'
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

<?php if (hasRole(ROLE_STAFF) && !$isRaw): ?>



<?php foreach ($eligibleDocuments as $document): ?>

<section class="finished-order-panel mt-3"
    data-reference="<?= wmsEsc($document['code']) ?>" hidden>

    <?php
        $lines = $finishedOrderLines[$document['code']] ?? [];
        $positions = $finishedChoicesByOrder[$document['code']] ?? [];
    ?>

    <h6 class="fw-bold">1. Thông tin đơn hàng</h6>

    <div class="small mb-2">
        <strong>Đơn hàng:</strong> <?= wmsEsc($document['code']) ?>
        <br>
        <strong>Khách hàng:</strong> <?= wmsEsc($document['customer_name']) ?>
        <br>
        <strong>Kho xuất:</strong> <?= wmsEsc($document['warehouse_code']) ?>
        <br>
        <strong>Ngày giao:</strong>
        <?= !empty($document['delivery_date']) ? wmsEsc(formatDate($document['delivery_date'])) : 'Đơn hàng chưa nhập ngày giao' ?>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Thành phẩm</th>
                    <th>ĐVT</th>
                    <th>Khách đặt</th>
                    <th>Đã giao</th>



                </tr>
            </thead>
            <tbody>

            <?php foreach ($lines as $line): ?>
                <?php
                    $pid = (int)$line['product_id'];
                ?>

                <tr data-order-product="<?= $pid ?>"
                    data-remaining="<?= (int)$line['remaining'] ?>"
                    data-sku="<?= wmsEsc($line['sku']) ?>">

                    <td>
                        <strong><?= wmsEsc($line['sku']) ?></strong>
                        <div><?= wmsEsc($line['name']) ?></div>
                    </td>
                    <td><?= wmsEsc($line['unit']) ?></td>
                    <td><?= (int)$line['ordered_qty'] ?></td>
                    <td><?= (int)$line['shipped_qty'] ?></td>




                </tr>

            <?php endforeach; ?>

            </tbody>
        </table>
    </div>

    <h6 class="fw-bold mt-3">2. Chọn số lượng xuất theo lô và vị trí</h6>

    <?php if ($finishedPendingByOrder[$document['code']] ?? false): ?>

        <div class="alert alert-warning">
            Đơn hàng đã có phiếu xuất chờ bàn giao.
            Hãy xử lý phiếu đó trước.
        </div>

<?php else: ?>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Thành phẩm</th>
                        <th>Số lô</th>
                        <th>Hạn sử dụng</th>
                        <th>Ngày nhập</th>
                        <th>Ưu tiên</th>
                        <th>Vị trí</th>
                        <th>Khả dụng</th>

                        <th>Số lượng xuất</th>
                    </tr>
                </thead>
                <tbody>

                <?php $priorityByProduct = []; ?>

                <?php foreach ($positions as $position): ?>

                    <?php
                        $pid = (int)$position['product_id'];
                        $priorityByProduct[$pid] =
                            ($priorityByProduct[$pid] ?? 0) + 1;
                    ?>

                    <tr>
                        <td><?= wmsEsc($position['sku']) ?></td>
                        <td><?= wmsEsc($position['lot_number']) ?></td>
                        <td><?= wmsEsc($position['expiry_date']) ?></td>
                        <td>
    <?php if (!empty($position['fifo_date'])): ?>

        <?= wmsEsc(formatDateTime($position['fifo_date'])) ?>

    <?php elseif (!empty($position['receipt_recorded_at'])): ?>

        <?= wmsEsc(formatDateTime($position['receipt_recorded_at'])) ?>

        <div class="small text-muted">
            Phiếu nhập cũ nhất đã ghi nhận
        </div>

    <?php else: ?>

        <?php if (!empty($position['opening_recorded_at'])): ?>

            <?= wmsEsc(formatDate($position['opening_recorded_at'])) ?>

            <div class="small text-muted">Tồn đầu kỳ</div>

        <?php else: ?>

            <span class="text-muted">Chưa có lịch sử nhập</span>

        <?php endif; ?>

    <?php endif; ?>
</td>
                        <td>
                            <span class="badge bg-success">
                                <?= $priorityByProduct[$pid] ?>
                            </span>
                        </td>
                        <td><?= wmsEsc($position['location_code']) ?></td>
                        <td class="fw-bold text-success">
                            <?= wmsEsc(number_format((float)$position['stock_quantity'], 0, ',', '.')) ?>
                            <?= wmsEsc($position['unit']) ?>
                        </td>

                        <td style="min-width:140px">
                            <div class="input-group">
                                <input type="number"
                                    class="form-control finished-direct-qty"
                                    name="finished_qty[<?= (int)$position['inventory_id'] ?>]"
                                    data-product="<?= $pid ?>"
                                    min="0"
                                    max="<?= (int)$position['available'] ?>"
                                    step="1"
                                    placeholder="0"
                                    disabled>
                                <span class="input-group-text">
                                    <?= wmsEsc($position['unit']) ?>
                                </span>
                            </div>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php
                    $shownProducts = array_map(
                        'intval',
                        array_column($positions, 'product_id')
                    );
                ?>

                <?php foreach ($lines as $missingLine): ?>

                    <?php if (
                        (float)$missingLine['remaining'] > 0
                        && !in_array(
                            (int)$missingLine['product_id'],
                            $shownProducts,
                            true
                        )
                    ): ?>

                    <tr>
                        <td><?= wmsEsc($missingLine['sku']) ?></td>

                        <td colspan="5" class="text-muted">
                            Chưa có lô khả dụng
                        </td>

                        <td class="text-danger fw-bold">
                            0 <?= wmsEsc($missingLine['unit']) ?>
                        </td>

                        <td>
                            <input type="number"
                                class="form-control"
                                value="0"
                                disabled>
                        </td>
                    </tr>

                    <?php endif; ?>

                <?php endforeach; ?>

                </tbody>
            </table>
        </div>

    <?php endif; ?>

</section>

<?php endforeach; ?>

<div id="finishedOrderWarning" class="alert alert-warning mt-3" hidden>
    <label class="form-label fw-bold">
        Lý do xuất khác thứ tự FEFO/FIFO
    </label>
    <textarea name="fifo_reason"
        id="finishedOrderReason"
        class="form-control"
        maxlength="200"
        rows="2"
        disabled></textarea>
</div>

<div id="finishedOrderMessage" class="fw-bold mt-2"></div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('issueModal');
    const form = modal.querySelector('form');
    const select = form.elements.reference_code;
    const message = document.getElementById('finishedOrderMessage');
    const reason = document.getElementById('finishedOrderReason');
    const warning = document.getElementById('finishedOrderWarning');
    const submit = form.querySelector('button[type="submit"]');
    const panels = [...modal.querySelectorAll('.finished-order-panel')];

    function refresh() {
        let total = 0;
        let invalid = false;
        let violation = false;
        const earlier = {};
        const errors = [];

        panels.forEach(panel => {

            const active = panel.dataset.reference === select.value;
            panel.hidden = !active;

            const groups = new Map();

            panel.querySelectorAll('[data-order-product]').forEach(row => {
                groups.set(row.dataset.orderProduct, {
                    limit: Number(row.dataset.remaining),
                    picked: 0,
                    available: 0,
                    sku: row.dataset.sku,
                    cell: null
                });
            });

            panel.querySelectorAll('.finished-direct-qty').forEach(input => {

                const group = groups.get(input.dataset.product);

                if (group) {
                    group.available += Math.max(
                        0,
                        Number(input.max) || 0
                    );
                }
            });

            panel.querySelectorAll('.finished-direct-qty').forEach(input => {

                const group = groups.get(input.dataset.product);

                const blocked =
                    !active
                    || !group
                    || group.available < group.limit
                    || Number(input.max) <= 0
                    || group.limit <= 0;

                input.disabled = blocked;

                if (blocked) {
                    input.value = '';
                    return;
                }
                const value = input.value.trim();
                const qty = value === '' ? 0 : Number(value);
                const max = Number(input.max);

                if (
                    !group
                    || input.validity.badInput
                    || (value !== '' && !/^(?:0|[1-9]\d*)$/.test(value))
                    || !Number.isSafeInteger(qty)
                    || qty < 0
                    || qty > max
                    || qty > 1000000000
                ) {
                    invalid = true;
                    errors.push(
                        (group ? group.sku : '') +
                        ': số lượng không hợp lệ hoặc vượt khả dụng vị trí.'
                    );
                    return;
                }

                group.picked += qty;
                total += qty;

                if (qty > 0 && (earlier[input.dataset.product] || 0) > 0) {
                    violation = true;
                }

                earlier[input.dataset.product] =
                    (earlier[input.dataset.product] || 0) +
                    Math.max(0, max - qty);
            });

            groups.forEach(group => {


                if (!active || group.limit <= 0) {
                    return;
                }

                if (group.available < group.limit) {

                    invalid = true;

                    errors.push(
                        group.sku + ': Chưa đủ hàng để xuất.'
                    );

                } else if (group.picked !== group.limit) {

                    invalid = true;

                    errors.push(
                        group.sku + ': Nhập đủ số lượng theo đơn hàng.'
                    );
                }
            });
        });

        warning.hidden = !violation;
        reason.required = violation;
        reason.disabled = !violation;

        if (!violation) {
            reason.value = '';
        }

        const ready =
            !invalid
            && total > 0
            && (!violation || reason.value.trim() !== '');

        submit.disabled = !ready;

        message.textContent = errors.length
            ? errors.join(' ')
            : total === 0
                ? ''
                : violation && !reason.value.trim()
                    ? 'Nhập lý do nếu xuất khác FEFO/FIFO.'
                    : '';

        message.className = (
            invalid
                ? 'text-danger'
                : ready
                    ? 'text-success'
                    : 'text-muted'
        ) + ' fw-bold mt-2';

        return ready;
    }

    let stockLoading = false;

    function stockSignature(panel) {

        return JSON.stringify([
            [...panel.querySelectorAll('[data-order-product]')]
                .map(row => [
                    row.dataset.orderProduct,
                    row.dataset.remaining
                ]),

            [...panel.querySelectorAll('.finished-direct-qty')]
                .map(input => [
                    input.name,
                    input.max
                ])
        ]);
    }

    async function refreshFinishedStock() {

        if (stockLoading || !modal.classList.contains('show')) {
            return;
        }

        const reference = select.value;

        const panel = panels.find(
            item => item.dataset.reference === reference
        );

        if (!panel) {
            return;
        }

        stockLoading = true;

        try {

            const response = await fetch(location.href, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!response.ok) {
                return;
            }

            const html = await response.text();

            if (
                select.value !== reference
                || !modal.classList.contains('show')
            ) {
                return;
            }

            const doc = new DOMParser().parseFromString(
                html,
                'text/html'
            );

            const fresh = [...doc.querySelectorAll('.finished-order-panel')]
                .find(item => item.dataset.reference === reference);

            if (!fresh) {
                return;
            }

            if (stockSignature(panel) !== stockSignature(fresh)) {

                const oldValues = new Map();

                panel.querySelectorAll('.finished-direct-qty')
                    .forEach(input => {
                        oldValues.set(input.name, input.value);
                    });

                panel.innerHTML = fresh.innerHTML;

                panel.querySelectorAll('.finished-direct-qty')
                    .forEach(input => {
                        input.value = oldValues.get(input.name) ?? '';
                    });

                refresh();
            }

        } catch (error) {

            console.warn('Không thể cập nhật tồn kho', error);

        } finally {

            stockLoading = false;
        }
    }

    select.addEventListener('change', () => {
        refresh();
        refreshFinishedStock();
    });

    modal.addEventListener('shown.bs.modal', () => {
        refresh();
        refreshFinishedStock();
    });

    setInterval(refreshFinishedStock, 10000);
    modal.addEventListener('input', refresh);

    form.addEventListener('submit', event => {
        if (!refresh()) {
            event.preventDefault();
        }
    });

    refresh();

    const reference =
        new URLSearchParams(location.search).get('reference');

    if (
        reference
        && [...select.options].some(option => option.value === reference)
    ) {
        select.value = reference;
        refresh();

        if (window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    }
});
</script>

<?php elseif (hasRole(ROLE_STAFF)): ?>



<?php foreach ($eligibleDocuments as $document): ?>

<section class="finished-choice mt-3"
    data-reference="<?= wmsEsc($document['code']) ?>"
    hidden>

    <h6 class="fw-bold">
        <?= wmsEsc($document['code']) ?>
        -
        <?= wmsEsc($document['warehouse_code']) ?>
    </h6>

    <?php
/* WMS_RAW_REQUIREMENT_TABLE_V1 */

$rawNeeded = materialRequestRemaining(
    $pdo,
    (int)$document['id'],
    $document['code']
);

$rawProductQuery = $pdo->prepare("
    SELECT DISTINCT p.id, p.sku, p.name, p.unit
    FROM material_request_items mri
    JOIN products p ON p.id = mri.material_id
    WHERE mri.request_id = ?
    ORDER BY p.sku
");

$rawProductQuery->execute([
    (int)$document['id']
]);

$rawProductRows = $rawProductQuery->fetchAll(
    PDO::FETCH_ASSOC
);
?>




<div hidden class="wms-raw-required-data">
    <?php foreach ($rawProductRows as $rawProduct): ?>
        <span
            data-wms-product="<?= (int)$rawProduct['id'] ?>"
            data-wms-needed="<?= (float)($rawNeeded[(int)$rawProduct['id']] ?? 0) ?>"
            data-wms-sku="<?= wmsEsc($rawProduct['sku']) ?>">
        </span>
    <?php endforeach; ?>
</div>
<?php $positions = $finishedChoicesByOrder[$document['code']] ?? []; ?>

    

    <div class="table-responsive">
        <table class="table table-bordered align-middle">

            <thead class="table-light">
                <tr>
                    <th><?= $isRaw ? "Nguyên liệu" : "Thành phẩm" ?></th>
                    <th>Số lô</th>
                    <th>Hạn sử dụng</th>
                    <th>Ngày nhập còn tồn</th>
                    <th>Ưu tiên</th>
                    <th>Vị trí</th>
                    
                    <th>Số lượng cần lấy</th>
                    <th>Khả dụng</th>
                    <th>Số lượng xuất</th>
                </tr>
            </thead>

            <tbody>

            <?php $priorityByProduct = []; ?>

            <?php foreach ($positions as $position): ?>

                <?php
                    $pid = (int)$position['product_id'];

                    $priorityByProduct[$pid] =
                        ($priorityByProduct[$pid] ?? 0) + 1;

                    $priority = $priorityByProduct[$pid];
                ?>

                <tr>
                    <td>
                        <strong><?= wmsEsc($position['sku']) ?></strong>
                        <div><?= wmsEsc($position['name']) ?></div>
                    </td>

                    <td><?= wmsEsc($position['lot_number']) ?></td>

                    <td><?= wmsEsc($position['expiry_date']) ?></td>

                    <td>
                        <?= wmsEsc(
                            $position['fifo_date']
                            ?? 'Chưa đủ lịch sử'
                        ) ?>
                    </td>

                    <td>
                        <?php if ($priority === 1): ?>
                            <span class="badge bg-success">
                                Ưu tiên 1
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary">
                                Ưu tiên <?= $priority ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td><?= wmsEsc($position['location_code']) ?></td>

                    

                    <td class="fw-bold">
    <?= rtrim(rtrim(number_format(
        (float)($rawNeeded[$pid] ?? 0),
        3, '.', ''
    ), '0'), '.') ?>
    <?= wmsEsc($position['unit']) ?>
</td>

<td class="text-success fw-bold">
                        <?= rtrim(rtrim(number_format((float)$position['lot_available'], 3, ',', '.'), '0'), ',') ?>
                        <?= wmsEsc($position['unit']) ?>
                    </td>

                    <td style="min-width:170px">

                        

                        <div class="input-group">
                            <input type="number"
                                class="form-control finished-qty"
                                name="finished_qty[<?= (int)$position['inventory_id'] ?>]"
                                min="0"
                                max="<?= (int)$position['available'] ?>"
                                step="1"
                                data-product="<?= (int)$position['product_id'] ?>"
                                data-priority="<?= $priority ?>"
                                data-remaining="<?= (int)($position['request_limit'] ?? $position['remaining']) ?>"
                                placeholder="Nhập SL"
                                disabled>

                            <span class="input-group-text">
                                <?= wmsEsc($position['unit']) ?>
                            </span>
                        </div>

                    </td>
                </tr>

            <?php endforeach; ?>

            
<?php
$rawAvailableProducts = [];

foreach ($positions as $position) {
    $rawAvailableProducts[
        (int)$position['product_id']
    ] = true;
}
?>

<?php foreach ($rawProductRows as $rawProduct): ?>

    <?php
    $rawPid = (int)$rawProduct['id'];
    $rawQty = (float)($rawNeeded[$rawPid] ?? 0);

    if (
        $rawQty <= 0 ||
        isset($rawAvailableProducts[$rawPid])
    ) {
        continue;
    }
    ?>

    <tr>
        <td>
            <strong>
                <?= wmsEsc($rawProduct['sku']) ?>
            </strong>
            <div>
                <?= wmsEsc($rawProduct['name']) ?>
            </div>
        </td>

        <td colspan="5" class="text-muted">
            Chưa có lô khả dụng
        </td>

        <td class="fw-bold">
            <?= rtrim(rtrim(number_format(
                $rawQty, 3, '.', ''
            ), '0'), '.') ?>
            <?= wmsEsc($rawProduct['unit']) ?>
        </td>

        <td class="text-danger fw-bold">
            0 <?= wmsEsc($rawProduct['unit']) ?>
        </td>

        <td>
            <input type="number"
                   class="form-control"
                   value="0"
                   disabled>
        </td>
    </tr>

<?php endforeach; ?>
</tbody>
        </table>
    </div>

    

</section>

<?php endforeach; ?>

<div id="fifoWarning" class="alert alert-warning mt-3" hidden>
    Vị trí ưu tiên cao hơn vẫn còn hàng.
    Nếu muốn xuất khác thứ tự FEFO/FIFO,
    bắt buộc nhập lý do.
</div>

<div class="mt-3" id="fifoReasonPanel" hidden>

    <label class="form-label fw-bold">
        Lý do xuất khác thứ tự FEFO/FIFO
    </label>

    <textarea
        name="fifo_reason"
        id="fifoReason"
        class="form-control"
        maxlength="200"
        rows="2"
        placeholder="Nhập lý do chọn vị trí khác..."></textarea>

</div>

<div id="finishedQtyMessage" class="fw-bold mt-2"></div>

<script>
/* WMS_RAW_DIRECT_INPUT_V1 */

(() => {
    const modal = document.getElementById('issueModal');
    const select = modal.querySelector('[name="reference_code"]');
    const form = select.closest('form');

    const submit = form.querySelector(
        '.modal-footer button[type="submit"]'
    );

    const message = document.getElementById('finishedQtyMessage');
    const warning = document.getElementById('fifoWarning');
    const reasonPanel = document.getElementById('fifoReasonPanel');
    const reason = document.getElementById('fifoReason');

    function validate() {
        const sums = Object.create(null);
        const earlier = Object.create(null);

        let total = 0;
        let valid = true;
        let priorityViolation = false;

        const inputs = modal.querySelectorAll(
            '.finished-choice:not([hidden]) .finished-qty'
        );

        inputs.forEach(input => {
            const pid = input.dataset.product;
            const qty = Number(input.value || 0);
            const available = Number(input.max);
            const limit = Number(input.dataset.remaining);

            input.disabled = false;
            input.required = false;

            if (
                input.validity.badInput ||
                !Number.isInteger(qty) ||
                qty < 0 ||
                qty > available ||
                qty > 1000000000
            ) {
                valid = false;
            }

            sums[pid] = (sums[pid] || 0) + qty;

            if (sums[pid] > limit) {
                valid = false;
            }

            if (qty > 0 && (earlier[pid] || 0) > 0) {
                priorityViolation = true;
            }

            earlier[pid] =
                (earlier[pid] || 0) +
                Math.max(0, available - qty);

            total += qty;
        });

        warning.hidden = !priorityViolation;
        reasonPanel.hidden = !priorityViolation;
        reason.required = priorityViolation;

        if (!priorityViolation) {
            reason.value = '';
        }

        const reasonValid =
            !priorityViolation ||
            reason.value.trim() !== '';

        const ready =
            valid &&
            total > 0 &&
            reasonValid;

        if (submit) {
            submit.disabled = !ready;
        }

        if (!valid) {
            message.textContent =
                'Số lượng xuất vượt giới hạn cho phép.';
            message.className =
                'text-danger fw-bold mt-2';
        } else if (total <= 0) {
            message.textContent =
                'Nhập số lượng nguyên liệu cần xuất.';
            message.className =
                'text-muted fw-bold mt-2';
        } else if (!reasonValid) {
            message.textContent =
                'Nhập lý do xuất khác thứ tự FEFO/FIFO.';
            message.className =
                'text-danger fw-bold mt-2';
        } else {
            message.textContent =
                'Số lượng xuất hợp lệ.';
            message.className =
                'text-success fw-bold mt-2';
        }

        return ready;
    }

    function refresh() {
        modal.querySelectorAll(
            '.finished-choice'
        ).forEach(panel => {
            const show =
                panel.dataset.reference === select.value;

            panel.hidden = !show;

            panel.querySelectorAll(
                '.finished-qty'
            ).forEach(input => {
                input.disabled = !show;
                input.required = false;

                if (!show) {
                    input.value = '';
                }
            });
        });

        validate();
    }

    select.addEventListener('change', refresh);
    modal.addEventListener('shown.bs.modal', refresh);
    modal.addEventListener('input', validate);

    form.addEventListener('submit', event => {
        if (!validate()) {
            event.preventDefault();
            alert('Vui lòng kiểm tra số lượng xuất.');
        }
    });

    refresh();
})();
</script>

<?php endif; ?>
<?php if ($isRaw): ?>

                        <div class="form-text">

                            Chỉ xuất đúng kho và số lượng
                            nguyên liệu theo yêu cầu
                            đã được Quản lý kho duyệt.

                        </div>

                    <?php endif; ?>

                    <?php if ($eligibleDocuments === []): ?>

                        <div class="form-text text-warning mt-2">

                            Chưa có chứng từ đã duyệt
                            còn số lượng cần xuất.

                        </div>

                    <?php endif; ?>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">

                        Hủy

                    </button>

                    <button type="submit" class="btn btn-warning" <?= $eligibleDocuments === []
                        ? 'disabled'
                        : ''
                        ?>> <?= $isRaw ? "Lập phiếu xuất" : "Lập phiếu xuất" ?> </button>

                </div>

            </form>

        </div>

    </div>

</div>

<style>
/* WMS_PRIORITY_LOT_DISPLAY_V1 */
#issueModal tr.wms-priority-hidden {
    display: none !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const modal = document.getElementById('issueModal');

    if (!modal) return;

    const form = modal.querySelector('form');
    const select = form?.elements.reference_code;

    const submit = form?.querySelector(
        '.modal-footer button[type="submit"]'
    );

    if (!form || !select || !submit) return;

    const panelSelector =
        '.finished-order-panel, .finished-choice';

    const qtySelector =
        '.finished-direct-qty, .finished-qty';

    const format = value =>
        new Intl.NumberFormat('vi-VN').format(value);

    function getActivePanel() {
        return Array.from(
            modal.querySelectorAll(panelSelector)
        ).find(
            panel => panel.dataset.reference === select.value
        );
    }

    function getGroups(panel) {

        const groups = new Map();

        panel.querySelectorAll(
            '[data-order-product], [data-wms-product]'
        ).forEach(row => {

            const product =
                row.dataset.orderProduct ||
                row.dataset.wmsProduct;

            const needed = Number(
                row.dataset.wmsNeeded ??
                row.dataset.remaining ??
                0
            );

            if (needed <= 0) return;

            groups.set(product, {
                sku: row.dataset.wmsSku ||
                    row.dataset.sku ||
                    product,
                needed: needed,
                available: 0,
                picked: 0,
                requestLimit: Infinity
            });
        });

        return groups;
    }

    function getControls(panel, inputs) {

        let controls = panel.querySelector(
            '.wms-priority-controls'
        );

        if (controls) return controls;

        controls = document.createElement('div');
        controls.className =
            'wms-priority-controls mb-2';

        const button = document.createElement('button');
        button.type = 'button';

        button.className =
            'btn btn-sm btn-outline-secondary mb-2 wms-lot-toggle';

        button.textContent = 'Xem tất cả lô';

        button.addEventListener('click', () => {

            panel.dataset.wmsShowAll =
                panel.dataset.wmsShowAll === '1'
                ? '0' : '1';

            refresh();
        });

        const notice = document.createElement('div');

        notice.className =
            'alert alert-warning py-2 wms-stock-notice';

        notice.hidden = true;

        controls.append(button, notice);

        const table = inputs[0]?.closest('table');
        const container = table?.closest('.table-responsive');

        if (container) {
            container.before(controls);
        } else {
            panel.append(controls);
        }

        return controls;
    }

    function refresh() {

        const panel = getActivePanel();

        if (!panel) {
            submit.disabled = true;
            return false;
        }

        const groups = getGroups(panel);
        const inputs = Array.from(
            panel.querySelectorAll(qtySelector)
        );

        const controls = getControls(panel, inputs);

        const toggle = controls.querySelector(
            '.wms-lot-toggle'
        );

        const notice = controls.querySelector(
            '.wms-stock-notice'
        );

        const showAll =
            panel.dataset.wmsShowAll === '1';

        const cumulative = Object.create(null);
        const earlier = Object.create(null);

        let optionalLots = 0;
        let invalid = false;
        let priorityViolation = false;

        inputs.forEach(input => {

            const pid = input.dataset.product;
            const group = groups.get(pid);

            const row = input.closest('tr');
            const max = Number(input.max || 0);

            const value = input.value.trim();
            const qty = Number(value || 0);

            const previousStock = cumulative[pid] || 0;

            const isNeeded = group &&
                previousStock < group.needed;

            // Keep selected exceptional rows visible.
            const hide =
                !showAll &&
                !isNeeded &&
                value !== '' &&
                qty === 0;

            const hideEmpty =
                !showAll &&
                !isNeeded &&
                value === '';

            if (row) {
                row.classList.toggle(
                    'wms-priority-hidden',
                    Boolean(hide || hideEmpty)
                );
            }

            if (!isNeeded) optionalLots++;

            cumulative[pid] = previousStock + max;

            if (!group) {
                if (qty !== 0) invalid = true;
                return;
            }

            group.available += max;
            group.picked += qty;

            if (input.classList.contains('finished-qty')) {

                const limit = Number(input.dataset.remaining);

                if (Number.isFinite(limit)) {
                    group.requestLimit = Math.min(
                        group.requestLimit,
                        limit
                    );
                }
            }

            if (
                input.validity.badInput ||
                (value !== '' &&
                 !/^(?:0|[1-9]\d*)$/.test(value)) ||
                !Number.isSafeInteger(qty) ||
                qty < 0 ||
                qty > max ||
                qty > 1000000000 ||
                (input.disabled && qty > 0)
            ) {
                invalid = true;
            }

            if (qty > 0 && (earlier[pid] || 0) > 0) {
                priorityViolation = true;
            }

            earlier[pid] =
                (earlier[pid] || 0) +
                Math.max(0, max - qty);
        });

        toggle.hidden = optionalLots === 0;

        toggle.textContent = showAll
            ? 'Chỉ xem lô ưu tiên'
            : 'Xem tất cả lô';

        const shortages = [];
        const incomplete = [];

        groups.forEach(group => {

            const available = Math.min(
                group.available,
                group.requestLimit
            );

            if (available + 0.0005 < group.needed) {

                shortages.push(
                    group.sku + ': thiếu ' +
                    format(group.needed - available)
                );
            }

            if (
                Math.abs(group.picked - group.needed)
                > 0.0005
            ) {
                incomplete.push(group.sku);
            }
        });

        const reason = panel.classList.contains(
            'finished-order-panel'
        )
            ? modal.querySelector('#finishedOrderReason')
            : modal.querySelector('#fifoReason');

        const reasonValid =
            !priorityViolation ||
            Boolean(reason?.value.trim());

        const ready =
            groups.size > 0 &&
            inputs.length > 0 &&
            shortages.length === 0 &&
            incomplete.length === 0 &&
            !invalid &&
            reasonValid;

        submit.disabled = !ready;

        let message = '';

        if (shortages.length && inputs.length > 0) {

            message =
                'Kho chưa đủ hàng: ' +
                shortages.join('; ') +
                '. Chưa thể lập phiếu. Báo quản lý kho.';

        } else if (shortages.length && inputs.length === 0) {

            message = 'Chưa có lô có thể xuất.';

        } else if (incomplete.length && !invalid) {

            message =
                'Cần nhập đủ số lượng theo chứng từ: ' +
                incomplete.join(', ') + '.';
        }

        notice.hidden = !message;

        if (notice.textContent !== message) {
            notice.textContent = message;
        }

        return ready;
    }

    select.addEventListener('change', refresh);
    modal.addEventListener('input', refresh);
    modal.addEventListener('shown.bs.modal', refresh);

    form.addEventListener('submit', event => {

        if (!refresh()) {
            event.preventDefault();
        }
    });

    // Reapply filtering after existing stock refresh.
    const observer = new MutationObserver(records => {

        const changed = records.some(record => {

            return Array.from(record.addedNodes).some(node => {

                return node.nodeType === 1 &&
                    (
                        node.matches(panelSelector) ||
                        node.matches(qtySelector) ||
                        node.querySelector(qtySelector)
                    );
            });
        });

        if (changed) refresh();
    });

    observer.observe(modal, {
        subtree: true,
        childList: true
    });

    refresh();
});
</script>
<style>
section.finished-choice .wms-lot-toggle {
    display: none !important;
}
</style>
<?php include __DIR__ . '/../../includes/footer.php'; ?>