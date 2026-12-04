<?php
/**
 * FR-07/09: FEFO allocation, issue approval and atomic stock posting.
 */
$type = ($_GET['type'] ?? 'finished') === 'raw' ? 'raw' : 'finished';
$isRaw = $type === 'raw';
$pageTitle = $isRaw ? 'Xuất nguyên liệu cho sản xuất' : 'Xuất thành phẩm cho khách hàng';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess($isRaw ? 'issues_raw' : 'issues_finished');

$pdo = Database::getConnection();
$canApprove = hasRole(ROLE_MANAGER);
$flashType = null;
$flashText = null;
$salesOrderCompleted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($pdo === null) {
            throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
        }
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $userId = (int) currentUser()['id'];
        $pdo->beginTransaction();

        if ($action === 'create') {
            if (!$isRaw && !hasRole(ROLE_STAFF, ROLE_MANAGER, ROLE_SALES)) {
                throw new DomainException('Chỉ Nhân viên kho, Quản lý kho hoặc Bán hàng mới được lập phiếu xuất thành phẩm.');
            }
            if ($isRaw && !hasRole(ROLE_STAFF, ROLE_MANAGER)) {
                throw new DomainException('Chỉ Nhân viên kho hoặc Quản lý kho mới được lập phiếu xuất nguyên liệu.');
            }
            $referenceCode = trim(is_string($_POST['reference_code'] ?? null) ? $_POST['reference_code'] : '');
            if ($referenceCode === '' || mb_strlen($referenceCode, 'UTF-8') > 50) {
                throw new DomainException('Chứng từ căn cứ không hợp lệ.');
            }

            if ($isRaw) {
                $parentQuery = $pdo->prepare(
                    "SELECT id, request_code, approved_warehouse_id AS preferred_warehouse_id, status
                     FROM material_requests WHERE request_code = :code FOR UPDATE"
                );
                $parentQuery->execute(['code' => $referenceCode]);
                $parent = $parentQuery->fetch();
                if ($parent === false || $parent['status'] !== 'APPROVED') {
                    throw new DomainException('Yêu cầu nguyên liệu chưa được Quản lý kho duyệt hoặc đã hoàn tất.');
                }
                $requirementQuery = $pdo->prepare(
                    'SELECT material_id AS product_id, requested_quantity AS quantity
                     FROM material_request_items WHERE request_id = :id ORDER BY material_id'
                );
                $warehouseId = filter_var(
                    $_POST['warehouse_id'] ?? $parent['preferred_warehouse_id'],
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );
                if ($warehouseId === false) {
                    throw new DomainException('Vui lòng chọn kho nguyên liệu để lập phiếu xuất.');
                }
            } else {
                $parentQuery = $pdo->prepare(
                    "SELECT id, order_code AS request_code, approved_warehouse_id AS warehouse_id, status
                     FROM sales_orders WHERE order_code = :code FOR UPDATE"
                );
                $parentQuery->execute(['code' => $referenceCode]);
                $parent = $parentQuery->fetch();
                if ($parent === false || $parent['status'] !== 'APPROVED' || $parent['warehouse_id'] === null) {
                    throw new DomainException('Đơn hàng chưa được Quản lý kho duyệt và chỉ định kho.');
                }
                $warehouseId = (int) $parent['warehouse_id'];
            }
            if ($parent === false) {
                throw new DomainException($isRaw ? 'Không tìm thấy yêu cầu nguyên liệu.' : 'Không tìm thấy đơn hàng.');
            }
            $warehouseQuery = $pdo->prepare('SELECT code, type, status, is_audit_locked FROM warehouses WHERE id = :id FOR UPDATE');
            $warehouseQuery->execute(['id' => $warehouseId]);
            $warehouse = $warehouseQuery->fetch();
            $requiredType = $isRaw ? 'RAW_MATERIAL' : 'FINISHED_GOODS';
            if ($warehouse === false || $warehouse['type'] !== $requiredType
                || $warehouse['status'] !== 'ACTIVE' || (int) $warehouse['is_audit_locked'] === 1) {
                throw new DomainException('Kho xuất không phù hợp với loại hàng, không hoạt động hoặc đang khóa kiểm kê.');
            }

            $requirements = [];
            $salesReservationsByProduct = [];
            if ($isRaw) {
                $requirementQuery->execute(['id' => $parent['id']]);
                foreach ($requirementQuery->fetchAll() as $row) {
                    $productId = (int) $row['product_id'];
                    $quantity = round((float) $row['quantity'], 3);
                    if ($quantity > 0) {
                        $requirements[$productId] = round(($requirements[$productId] ?? 0) + $quantity, 3);
                    }
                }
                if ($requirements !== []) {
                    $allocatedQuery = $pdo->prepare(
                        "SELECT sii.product_id, SUM(sii.requested_quantity) AS allocated_quantity
                         FROM stock_issues si
                         JOIN stock_issue_items sii ON sii.stock_issue_id = si.id
                         WHERE si.reference_doc = :reference_doc
                           AND si.issue_type = 'TO_WORKSHOP'
                           AND si.status IN ('WAITING_APPROVAL', 'APPROVED', 'ISSUED')
                         GROUP BY sii.product_id"
                    );
                    $allocatedQuery->execute(['reference_doc' => $parent['request_code']]);
                    foreach ($allocatedQuery->fetchAll() as $allocated) {
                        $productId = (int) $allocated['product_id'];
                        if (isset($requirements[$productId])) {
                            $requirements[$productId] = round(
                                max(0, $requirements[$productId] - (float) $allocated['allocated_quantity']),
                                3
                            );
                        }
                    }
                    $requirements = array_filter(
                        $requirements,
                        static fn (float $quantity): bool => $quantity > 0.0005
                    );
                }
            } else {
                $salesItemLockQuery = $pdo->prepare(
                    'SELECT id FROM sales_order_items
                     WHERE sales_order_id = :order_id ORDER BY id FOR UPDATE'
                );
                $salesItemLockQuery->execute(['order_id' => $parent['id']]);
                $salesItemIds = $salesItemLockQuery->fetchAll(PDO::FETCH_COLUMN);
                foreach ($salesItemIds as $salesItemId) {
                    reserveAvailableForSalesOrderItem(
                        $pdo,
                        (int) $salesItemId,
                        $warehouseId
                    );
                }
                $reservationQuery = $pdo->prepare(
                    "SELECT r.id AS reservation_id, r.sales_order_item_id, r.inventory_id,
                            soi.product_id, i.lot_id, i.location_id,
                            r.reserved_quantity - r.issued_quantity
                                - COALESCE(pending.quantity, 0) AS quantity
                     FROM sales_order_inventory_reservations r
                     JOIN sales_order_items soi ON soi.id = r.sales_order_item_id
                     JOIN inventory i ON i.id = r.inventory_id
                     LEFT JOIN (
                         SELECT sii.sales_order_reservation_id, SUM(sii.requested_quantity) AS quantity
                         FROM stock_issues si
                         JOIN stock_issue_items sii ON sii.stock_issue_id = si.id
                         WHERE si.issue_type = 'TO_CUSTOMER'
                           AND si.status IN ('WAITING_APPROVAL', 'APPROVED')
                         GROUP BY sii.sales_order_reservation_id
                     ) pending ON pending.sales_order_reservation_id = r.id
                     WHERE soi.sales_order_id = :order_id
                       AND r.reserved_quantity - r.issued_quantity
                           - COALESCE(pending.quantity, 0) > 0.0005
                     ORDER BY soi.product_id, i.id
                     FOR UPDATE"
                );
                $reservationQuery->execute(['order_id' => $parent['id']]);
                foreach ($reservationQuery->fetchAll() as $reservation) {
                    $productId = (int) $reservation['product_id'];
                    $quantity = round((float) $reservation['quantity'], 3);
                    if ($quantity <= 0) {
                        continue;
                    }
                    $salesReservationsByProduct[$productId][] = $reservation;
                    $requirements[$productId] = round(($requirements[$productId] ?? 0) + $quantity, 3);
                }
            }
            if ($requirements === []) {
                throw new DomainException($isRaw
                    ? 'Yêu cầu đã được phân bổ đầy đủ vào các phiếu đang chờ hoặc đã xuất.'
                    : 'Đơn hàng chưa có hàng được giữ chỗ để xuất, hoặc toàn bộ hàng giữ chỗ đã được phân bổ vào phiếu khác.');
            }

            $issueCode = generateDocCode('PX');
            $issueInsert = $pdo->prepare(
                "INSERT INTO stock_issues
                    (issue_code, issue_type, reference_doc, warehouse_id, created_by, status, notes)
                 VALUES (:code, :type, :reference_doc, :warehouse_id, :created_by, 'WAITING_APPROVAL', :notes)"
            );
            $issueInsert->execute([
                'code' => $issueCode,
                'type' => $isRaw ? 'TO_WORKSHOP' : 'TO_CUSTOMER',
                'reference_doc' => $parent['request_code'],
                'warehouse_id' => $warehouseId,
                'created_by' => $userId,
                'notes' => $isRaw
                    ? 'Phân bổ FEFO tại ' . $warehouse['code'] . '; có thể lập phiếu tiếp theo từ kho khác để đáp ứng phần còn lại.'
                    : 'Tự phân bổ FEFO; chờ Quản lý kho duyệt và ghi sổ.',
            ]);
            $issueId = (int) $pdo->lastInsertId();
            $stockQuery = $pdo->prepare(
                "SELECT i.id, i.location_id, i.lot_id, i.quantity - i.reserved_quantity AS available,
                        l.qc_status, l.expiry_date
                 FROM inventory i
                 JOIN product_lots l ON l.id = i.lot_id
                 JOIN products p ON p.id = i.product_id
                 JOIN warehouse_locations wl ON wl.id = i.location_id AND wl.status = 1
                 WHERE i.warehouse_id = :warehouse_id AND i.product_id = :product_id
                   AND i.quantity > i.reserved_quantity AND l.qc_status = 'PASSED'
                   AND p.status = 'ACTIVE' AND p.type = :product_type
                   AND l.expiry_date >= CURDATE()
                 ORDER BY l.expiry_date, l.mfg_date, i.last_updated, i.id
                 FOR UPDATE"
            );
            $itemInsert = $pdo->prepare(
                'INSERT INTO stock_issue_items
                    (stock_issue_id, sales_order_reservation_id, product_id, lot_id,
                     location_id, requested_quantity, actual_quantity)
                 VALUES (:issue_id, :reservation_id, :product_id, :lot_id, :location_id, :quantity, 0)'
            );
            $createdLineCount = 0;
            foreach ($requirements as $productId => $requiredQuantity) {
                if (!$isRaw) {
                    $remaining = $requiredQuantity;
                    foreach ($salesReservationsByProduct[$productId] ?? [] as $reservation) {
                        if ($remaining <= 0.0005) {
                            break;
                        }
                        $allocated = round(min($remaining, (float) $reservation['quantity']), 3);
                        if ($allocated <= 0) {
                            continue;
                        }
                        $itemInsert->execute([
                            'issue_id' => $issueId,
                            'reservation_id' => (int) $reservation['reservation_id'],
                            'product_id' => $productId,
                            'lot_id' => (int) $reservation['lot_id'],
                            'location_id' => (int) $reservation['location_id'],
                            'quantity' => $allocated,
                        ]);
                        $createdLineCount++;
                        $remaining = round($remaining - $allocated, 3);
                    }
                    continue;
                }
                $stockQuery->execute([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $productId,
                    'product_type' => $requiredType,
                ]);
                $positions = $stockQuery->fetchAll();
                $remaining = $requiredQuantity;
                foreach ($positions as $position) {
                    if ($remaining <= 0.0005) {
                        break;
                    }
                    $allocated = min($remaining, (float) $position['available']);
                    $allocated = round($allocated, 3);
                    if ($allocated <= 0) {
                        continue;
                    }
                    $itemInsert->execute([
                        'issue_id' => $issueId,
                        'reservation_id' => null,
                        'product_id' => $productId,
                        'lot_id' => $position['lot_id'],
                        'location_id' => $position['location_id'],
                        'quantity' => $allocated,
                    ]);
                    $createdLineCount++;
                    $remaining = round($remaining - $allocated, 3);
                }
            }
            if ($createdLineCount === 0) {
                throw new DomainException('Kho ' . $warehouse['code'] . ' không có tồn khả dụng đạt QC cho phần yêu cầu còn lại.');
            }
            logStatusHistory($pdo, 'STOCK_ISSUE', $issueCode, null, 'WAITING_APPROVAL', 'Kho');
            logAudit($pdo, 'CREATE', 'STOCK_ISSUE', (string) $issueId, ['reference' => $parent['request_code'], 'warehouse' => $warehouse['code']]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã lập phiếu ' . $issueCode . ' tại kho ' . $warehouse['code']
                . ' với phân bổ FEFO. Tồn kho chưa thay đổi cho đến khi Quản lý kho duyệt; phần còn lại có thể xuất từ kho khác.';
        } elseif (in_array($action, ['approve', 'reject'], true)) {
            if (!$canApprove) {
                throw new DomainException('Chỉ Quản lý kho mới được duyệt hoặc từ chối phiếu xuất.');
            }
            $issueId = filter_var($_POST['issue_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($issueId === false) {
                throw new DomainException('Mã phiếu xuất không hợp lệ.');
            }
            $issueQuery = $pdo->prepare('SELECT * FROM stock_issues WHERE id = :id FOR UPDATE');
            $issueQuery->execute(['id' => $issueId]);
            $issue = $issueQuery->fetch();
            if ($issue === false || $issue['status'] !== 'WAITING_APPROVAL') {
                throw new DomainException('Phiếu xuất không còn ở trạng thái chờ duyệt.');
            }
            $materialRequest = null;
            $salesOrder = null;
            $salesOrderItems = [];
            $salesIssueQuantities = [];
            if ($action === 'approve' && $issue['defective_return_id'] === null
                && $issue['issue_type'] === 'TO_WORKSHOP') {
                $materialRequestQuery = $pdo->prepare(
                    "SELECT id, request_code, status
                     FROM material_requests WHERE request_code = :code FOR UPDATE"
                );
                $materialRequestQuery->execute(['code' => $issue['reference_doc']]);
                $materialRequest = $materialRequestQuery->fetch();
                if ($materialRequest === false || $materialRequest['status'] !== 'APPROVED') {
                    throw new DomainException('Yêu cầu nguyên liệu không còn ở trạng thái đã duyệt.');
                }
            }
            if ($action === 'reject') {
                $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
                if ($reason === '' || mb_strlen($reason, 'UTF-8') > 500) {
                    throw new DomainException('Vui lòng nhập lý do từ chối (tối đa 500 ký tự).');
                }
                $pdo->prepare("UPDATE stock_issues SET status = 'CANCELLED', notes = CONCAT(COALESCE(notes, ''), '\nTừ chối: ', ?) WHERE id = ?")
                    ->execute([$reason, $issueId]);
                logStatusHistory($pdo, 'STOCK_ISSUE', $issue['issue_code'], 'WAITING_APPROVAL', 'CANCELLED', 'Kho', $reason);
                logAudit($pdo, 'REJECT', 'STOCK_ISSUE', (string) $issueId, ['reason' => $reason]);
            } else {
                $itemsQuery = $pdo->prepare(
                    'SELECT id, sales_order_reservation_id, product_id, lot_id, location_id, requested_quantity
                     FROM stock_issue_items WHERE stock_issue_id = :id ORDER BY id FOR UPDATE'
                );
                $itemsQuery->execute(['id' => $issueId]);
                $items = $itemsQuery->fetchAll();
                if ($items === []) {
                    throw new DomainException('Phiếu xuất không có dòng hàng.');
                }
                $warehouseQuery = $pdo->prepare('SELECT status, is_audit_locked FROM warehouses WHERE id = :id FOR UPDATE');
                $warehouseQuery->execute(['id' => $issue['warehouse_id']]);
                $warehouse = $warehouseQuery->fetch();
                if ($warehouse === false || $warehouse['status'] !== 'ACTIVE' || (int) $warehouse['is_audit_locked'] === 1) {
                    throw new DomainException('Kho đang ngừng hoạt động hoặc khóa kiểm kê.');
                }
                $defectiveRecord = null;
                if ($issue['defective_return_id'] !== null) {
                    $defectiveQuery = $pdo->prepare(
                        'SELECT id, record_code, product_id, lot_id, quantity, status, source_type
                         FROM defective_returns WHERE id = :id FOR UPDATE'
                    );
                    $defectiveQuery->execute(['id' => $issue['defective_return_id']]);
                    $defectiveRecord = $defectiveQuery->fetch();
                    $expectedIssueType = $issue['defective_disposition'] === 'REWORK_WORKSHOP' ? 'TO_WORKSHOP' : 'DISPOSAL';
                    if ($defectiveRecord === false || $defectiveRecord['status'] !== 'QC_DONE'
                        || $defectiveRecord['record_code'] !== $issue['reference_doc']
                        || $issue['issue_type'] !== $expectedIssueType
                        || ($issue['defective_disposition'] === 'RETURN_TO_SUPPLIER'
                            && $defectiveRecord['source_type'] !== 'SUPPLIER_RETURN')) {
                        throw new DomainException('Phiếu xuất không còn khớp hồ sơ hàng lỗi đã QC hoặc phương án xử lý.');
                    }
                    foreach ($items as $item) {
                        if ((int) $item['product_id'] !== (int) $defectiveRecord['product_id']
                            || (int) $item['lot_id'] !== (int) $defectiveRecord['lot_id']) {
                            throw new DomainException('Dòng xuất không khớp sản phẩm/lô của hồ sơ hàng lỗi.');
                        }
                    }
                }
                if ($issue['defective_return_id'] === null && $issue['issue_type'] === 'TO_CUSTOMER') {
                    $salesOrderQuery = $pdo->prepare(
                        "SELECT id, order_code, status
                         FROM sales_orders WHERE order_code = :code FOR UPDATE"
                    );
                    $salesOrderQuery->execute(['code' => $issue['reference_doc']]);
                    $salesOrder = $salesOrderQuery->fetch();
                    if ($salesOrder === false || $salesOrder['status'] !== 'APPROVED') {
                        throw new DomainException('Đơn hàng bán không còn ở trạng thái đã duyệt.');
                    }
                    $salesItemsQuery = $pdo->prepare(
                        'SELECT id, product_id, ordered_qty, shipped_qty
                         FROM sales_order_items
                         WHERE sales_order_id = :order_id
                         ORDER BY product_id FOR UPDATE'
                    );
                    $salesItemsQuery->execute(['order_id' => $salesOrder['id']]);
                    foreach ($salesItemsQuery->fetchAll() as $salesItem) {
                        $salesOrderItems[(int) $salesItem['product_id']] = $salesItem;
                    }
                    if ($salesOrderItems === []) {
                        throw new DomainException('Đơn hàng bán không có dòng hàng để đối chiếu.');
                    }
                    $reservationQuery = $pdo->prepare(
                        'SELECT r.id, r.inventory_id, r.sales_order_item_id,
                                r.reserved_quantity, r.issued_quantity,
                                i.quantity, i.reserved_quantity AS inventory_reserved,
                                i.warehouse_id, i.lot_id, i.location_id,
                                soi.product_id
                         FROM sales_order_inventory_reservations r
                         JOIN sales_order_items soi ON soi.id = r.sales_order_item_id
                         JOIN inventory i ON i.id = r.inventory_id
                         WHERE r.id = :id AND soi.sales_order_id = :order_id
                         FOR UPDATE'
                    );
                    $pendingReservationQuery = $pdo->prepare(
                        "SELECT COALESCE(SUM(sii.requested_quantity), 0)
                         FROM stock_issues si
                         JOIN stock_issue_items sii ON sii.stock_issue_id = si.id
                         WHERE sii.sales_order_reservation_id = :reservation_id
                           AND si.status IN ('WAITING_APPROVAL', 'APPROVED')
                           AND si.id <> :issue_id"
                    );
                    foreach ($items as $itemIndex => $item) {
                        if ($item['sales_order_reservation_id'] === null) {
                            $salesItem = $salesOrderItems[(int) $item['product_id']] ?? null;
                            if ($salesItem === null) {
                                throw new DomainException('Không tìm thấy dòng SO cho phiếu xuất cũ.');
                            }
                            $inventoryQuery = $pdo->prepare(
                                'SELECT id FROM inventory
                                 WHERE warehouse_id = :warehouse_id AND location_id = :location_id
                                   AND product_id = :product_id AND lot_id = :lot_id
                                 FOR UPDATE'
                            );
                            $inventoryQuery->execute([
                                'warehouse_id' => (int) $issue['warehouse_id'],
                                'location_id' => (int) $item['location_id'],
                                'product_id' => (int) $item['product_id'],
                                'lot_id' => (int) $item['lot_id'],
                            ]);
                            $inventoryId = $inventoryQuery->fetchColumn();
                            if ($inventoryId === false) {
                                throw new DomainException('Không tìm thấy tồn kho cho phiếu xuất cũ.');
                            }
                            reserveAvailableForSalesOrderItem(
                                $pdo,
                                (int) $salesItem['id'],
                                (int) $issue['warehouse_id'],
                                (int) $inventoryId,
                                (float) $item['requested_quantity']
                            );
                            $legacyReservationQuery = $pdo->prepare(
                                'SELECT id FROM sales_order_inventory_reservations
                                 WHERE sales_order_item_id = :item_id AND inventory_id = :inventory_id
                                 FOR UPDATE'
                            );
                            $legacyReservationQuery->execute([
                                'item_id' => (int) $salesItem['id'],
                                'inventory_id' => (int) $inventoryId,
                            ]);
                            $legacyReservationId = $legacyReservationQuery->fetchColumn();
                            if ($legacyReservationId === false) {
                                throw new DomainException('Không thể giữ tồn kho của phiếu xuất cũ cho SO.');
                            }
                            $pdo->prepare(
                                'UPDATE stock_issue_items
                                 SET sales_order_reservation_id = :reservation_id WHERE id = :id'
                            )->execute([
                                'reservation_id' => (int) $legacyReservationId,
                                'id' => (int) $item['id'],
                            ]);
                            $items[$itemIndex]['sales_order_reservation_id'] = (int) $legacyReservationId;
                            $item['sales_order_reservation_id'] = (int) $legacyReservationId;
                        }
                        $reservationQuery->execute([
                            'id' => $item['sales_order_reservation_id'],
                            'order_id' => $salesOrder['id'],
                        ]);
                        $reservation = $reservationQuery->fetch();
                        if ($reservation === false
                            || (int) $reservation['product_id'] !== (int) $item['product_id']
                            || (int) $reservation['warehouse_id'] !== (int) $issue['warehouse_id']
                            || (int) $reservation['lot_id'] !== (int) $item['lot_id']
                            || (int) $reservation['location_id'] !== (int) $item['location_id']) {
                            throw new DomainException('Dòng xuất không khớp lượng giữ chỗ, đơn hàng, kho hoặc vị trí tồn.');
                        }
                        $pendingReservationQuery->execute([
                            'reservation_id' => $item['sales_order_reservation_id'],
                            'issue_id' => $issueId,
                        ]);
                        $availableReservation = (float) $reservation['reserved_quantity']
                            - (float) $reservation['issued_quantity']
                            - (float) $pendingReservationQuery->fetchColumn();
                        if ((float) $item['requested_quantity'] > $availableReservation + 0.0005
                            || (float) $item['requested_quantity'] > (float) $reservation['inventory_reserved'] + 0.0005
                            || (float) $item['requested_quantity'] > (float) $reservation['quantity'] + 0.0005) {
                            throw new DomainException('Lượng xuất vượt số hàng còn giữ cho đơn hàng.');
                        }
                    }
                    foreach ($items as $item) {
                        $productId = (int) $item['product_id'];
                        $salesIssueQuantities[$productId] = round(
                            ($salesIssueQuantities[$productId] ?? 0) + (float) $item['requested_quantity'],
                            3
                        );
                    }
                    $pendingSalesQuery = $pdo->prepare(
                        "SELECT sii.product_id, SUM(sii.requested_quantity) AS allocated_quantity
                         FROM stock_issues si
                         JOIN stock_issue_items sii ON sii.stock_issue_id = si.id
                         WHERE si.reference_doc COLLATE utf8mb4_general_ci = :reference_doc
                           AND si.issue_type = 'TO_CUSTOMER'
                           AND si.status IN ('WAITING_APPROVAL', 'APPROVED')
                           AND si.id <> :issue_id
                         GROUP BY sii.product_id"
                    );
                    $pendingSalesQuery->execute([
                        'reference_doc' => $salesOrder['order_code'],
                        'issue_id' => $issueId,
                    ]);
                    $otherAllocations = [];
                    foreach ($pendingSalesQuery->fetchAll() as $allocation) {
                        $otherAllocations[(int) $allocation['product_id']] = (float) $allocation['allocated_quantity'];
                    }
                    foreach ($salesIssueQuantities as $productId => $quantity) {
                        $salesItem = $salesOrderItems[$productId] ?? null;
                        if ($salesItem === null
                            || (float) $salesItem['shipped_qty'] + ($otherAllocations[$productId] ?? 0) + $quantity
                                > (float) ($salesItem['ordered_qty'] ?? 0) + 0.0005) {
                            throw new DomainException('Lượng xuất của phiếu vượt số lượng còn lại trên đơn hàng.');
                        }
                    }
                }
                $updateItem = $pdo->prepare('UPDATE stock_issue_items SET actual_quantity = :quantity WHERE id = :id');
                foreach ($items as $item) {
                    $quantity = (float) $item['requested_quantity'];
                    if ($salesOrder !== null) {
                        $releaseReservedStock = $pdo->prepare(
                            'UPDATE inventory
                             SET reserved_quantity = reserved_quantity - :quantity
                             WHERE id = (
                                 SELECT inventory_id FROM sales_order_inventory_reservations WHERE id = :reservation_id
                             )
                               AND reserved_quantity + 0.0005 >= :guard_quantity'
                        );
                        $releaseReservedStock->execute([
                            'quantity' => $quantity,
                            'reservation_id' => $item['sales_order_reservation_id'],
                            'guard_quantity' => $quantity,
                        ]);
                        if ($releaseReservedStock->rowCount() !== 1) {
                            throw new DomainException('Không thể giải phóng lượng giữ chỗ; giao dịch xuất đã bị hủy.');
                        }
                        $updateReservation = $pdo->prepare(
                            'UPDATE sales_order_inventory_reservations
                             SET issued_quantity = issued_quantity + :quantity
                             WHERE id = :id
                               AND reserved_quantity - issued_quantity + 0.0005 >= :guard_quantity'
                        );
                        $updateReservation->execute([
                            'quantity' => $quantity,
                            'id' => $item['sales_order_reservation_id'],
                            'guard_quantity' => $quantity,
                        ]);
                        if ($updateReservation->rowCount() !== 1) {
                            throw new DomainException('Không thể cập nhật lượng đã xuất từ giữ chỗ; giao dịch đã bị hủy.');
                        }
                    }
                    $change = adjustInventoryStock(
                        $pdo, (int) $issue['warehouse_id'], (int) $item['location_id'],
                        (int) $item['product_id'], (int) $item['lot_id'], -$quantity
                    );
                    recordStockMovement(
                        $pdo, 'ISSUE', (int) $issue['warehouse_id'], (int) $item['location_id'],
                        (int) $item['product_id'], (int) $item['lot_id'], $change['before'],
                        $change['after'], 'STOCK_ISSUE', (int) $issueId, $issue['issue_code'], $issue['notes']
                    );
                    $updateItem->execute(['quantity' => $quantity, 'id' => $item['id']]);
                }

                $pdo->prepare("UPDATE stock_issues SET status = 'ISSUED', approved_by = :user_id, issue_date = NOW() WHERE id = :id")
                    ->execute(['user_id' => $userId, 'id' => $issueId]);
                if ($salesOrder !== null) {
                    $updateShippedQuantity = $pdo->prepare(
                        'UPDATE sales_order_items
                         SET shipped_qty = shipped_qty + :quantity
                         WHERE id = :id AND shipped_qty + :guard_quantity <= ordered_qty'
                    );
                    $salesOrderCompleted = true;
                    foreach ($salesIssueQuantities as $productId => $quantity) {
                        $salesItem = $salesOrderItems[$productId];
                        $updateShippedQuantity->execute([
                            'quantity' => $quantity,
                            'id' => $salesItem['id'],
                            'guard_quantity' => $quantity,
                        ]);
                        if ($updateShippedQuantity->rowCount() !== 1) {
                            throw new DomainException('Không thể cập nhật lượng đã giao trong đơn hàng; phiếu xuất đã được hủy giao dịch.');
                        }
                        $salesOrderItems[$productId]['shipped_qty'] = (float) $salesItem['shipped_qty'] + $quantity;
                    }
                    foreach ($salesOrderItems as $salesItem) {
                        if ((float) $salesItem['shipped_qty'] + 0.0005 < (float) $salesItem['ordered_qty']) {
                            $salesOrderCompleted = false;
                            break;
                        }
                    }
                    if ($salesOrderCompleted) {
                        $completeSalesOrder = $pdo->prepare(
                            "UPDATE sales_orders SET status = 'SHIPPED'
                             WHERE id = :id AND status = 'APPROVED'"
                        );
                        $completeSalesOrder->execute(['id' => $salesOrder['id']]);
                        if ($completeSalesOrder->rowCount() !== 1) {
                            throw new DomainException('Đơn hàng đã thay đổi trạng thái; không thể hoàn tất xuất kho.');
                        }
                        logStatusHistory(
                            $pdo,
                            'SALES_ORDER',
                            $salesOrder['order_code'],
                            'APPROVED',
                            'SHIPPED',
                            'Kho'
                        );
                        logAudit($pdo, 'SHIP', 'SALES_ORDER', (string) $salesOrder['id'], [
                            'code' => $salesOrder['order_code'],
                        ]);
                    }
                }
                if ($materialRequest !== null) {
                    $fulfillRequest = $pdo->prepare(
                        "UPDATE material_requests mr
                         SET mr.status = 'FULFILLED'
                         WHERE mr.id = :request_id AND mr.status = 'APPROVED'
                           AND NOT EXISTS (
                               SELECT 1
                               FROM material_request_items mri
                               WHERE mri.request_id = mr.id
                                 AND mri.requested_quantity > COALESCE((
                                     SELECT SUM(sii.requested_quantity)
                                     FROM stock_issues si
                                     JOIN stock_issue_items sii ON sii.stock_issue_id = si.id
                                     WHERE si.reference_doc = mr.request_code COLLATE utf8mb4_unicode_ci
                                       AND si.issue_type = 'TO_WORKSHOP'
                                       AND si.status = 'ISSUED'
                                       AND sii.product_id = mri.material_id
                                 ), 0) + 0.0005
                           )"
                    );
                    $fulfillRequest->execute(['request_id' => $materialRequest['id']]);
                    if ($fulfillRequest->rowCount() === 1) {
                        logStatusHistory(
                            $pdo,
                            'MATERIAL_REQUEST',
                            $materialRequest['request_code'],
                            'APPROVED',
                            'FULFILLED',
                            'Kho'
                        );
                        logAudit($pdo, 'FULFILL', 'MATERIAL_REQUEST', (string) $materialRequest['id'], [
                            'code' => $materialRequest['request_code'],
                        ]);
                    }
                }
                if ($defectiveRecord !== null) {
                    $issuedQuantity = array_sum(array_map(static function (array $item): float {
                        return (float) $item['requested_quantity'];
                    }, $items));
                    $pdo->prepare(
                        'INSERT INTO defective_return_dispositions
                            (defective_return_id, disposition, quantity, document_type, document_code, created_by)
                         VALUES (:return_id, :disposition, :quantity, \'ISSUE\', :document_code, :created_by)'
                    )->execute([
                        'return_id' => $defectiveRecord['id'],
                        'disposition' => $issue['defective_disposition'],
                        'quantity' => $issuedQuantity,
                        'document_code' => $issue['issue_code'],
                        'created_by' => $userId,
                    ]);
                    $summaryQuery = $pdo->prepare(
                        'SELECT COUNT(DISTINCT disposition), MIN(disposition)
                         FROM defective_return_dispositions WHERE defective_return_id = :id'
                    );
                    $summaryQuery->execute(['id' => $defectiveRecord['id']]);
                    [$dispositionCount, $singleDisposition] = $summaryQuery->fetch(PDO::FETCH_NUM);
                    $dispositionSummary = (int) $dispositionCount > 1 ? 'MULTIPLE' : $singleDisposition;
                    $pdo->prepare("UPDATE defective_returns SET disposition = :disposition WHERE id = :id AND status = 'QC_DONE'")
                        ->execute(['disposition' => $dispositionSummary, 'id' => $defectiveRecord['id']]);
                }
                logStatusHistory($pdo, 'STOCK_ISSUE', $issue['issue_code'], 'WAITING_APPROVAL', 'ISSUED', 'Kho');
                logAudit($pdo, 'APPROVE_AND_ISSUE', 'STOCK_ISSUE', (string) $issueId, ['reference' => $issue['reference_doc']]);
            }
            $pdo->commit();
            $flashType = 'success';
            $flashText = $action === 'approve'
                ? ($salesOrder !== null
                    ? ($salesOrderCompleted
                        ? 'Đã duyệt phiếu, trừ tồn kho và cập nhật lượng đã giao; đơn hàng đã hoàn tất.'
                        : 'Đã duyệt phiếu, trừ tồn kho và cập nhật lượng đã giao; đơn hàng còn số lượng chưa xuất.')
                    : 'Đã duyệt phiếu, trừ tồn kho theo FEFO và ghi sổ biến động.')
                : 'Đã từ chối phiếu xuất.';
        } else {
            throw new DomainException('Thao tác không được hỗ trợ.');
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
        error_log('Stock issue workflow failed: ' . $e->getMessage());
        $flashType = 'danger';
        $flashText = 'Không thể cập nhật phiếu xuất do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {
        setFlashMessage($flashType, $flashText);
        header('Location: ' . BASE_URL . '/pages/issues/?type=' . ($isRaw ? 'raw' : 'finished'));
        exit;
    }
}

$eligibleDocuments = [];
$issueWarehouses = [];
$issues = [];
$loadError = null;
if ($pdo !== null) {
    try {
        if ($isRaw) {
            $eligibleDocuments = $pdo->query(
                "SELECT mr.request_code AS code, mr.approved_warehouse_id AS warehouse_id,
                        w.code AS warehouse_code, mr.created_at,
                        (SELECT COUNT(*) FROM material_request_items i
                         WHERE i.request_id = mr.id
                           AND i.requested_quantity > COALESCE((
                               SELECT SUM(sii.requested_quantity)
                               FROM stock_issues si
                               JOIN stock_issue_items sii ON sii.stock_issue_id = si.id
                               WHERE si.reference_doc = mr.request_code COLLATE utf8mb4_unicode_ci
                                 AND si.issue_type = 'TO_WORKSHOP'
                                 AND si.status IN ('WAITING_APPROVAL', 'APPROVED', 'ISSUED')
                                 AND sii.product_id = i.material_id
                           ), 0) + 0.0005) AS line_count
                 FROM material_requests mr
                 LEFT JOIN warehouses w ON w.id = mr.approved_warehouse_id
                 WHERE mr.status = 'APPROVED'
                 ORDER BY mr.created_at, mr.id"
            )->fetchAll();
            $eligibleDocuments = array_values(array_filter(
                $eligibleDocuments,
                static fn (array $document): bool => (int) $document['line_count'] > 0
            ));
            $issueWarehouses = $pdo->query(
                "SELECT id, code, name FROM warehouses
                 WHERE type = 'RAW_MATERIAL' AND status = 'ACTIVE' AND is_audit_locked = 0
                 ORDER BY code"
            )->fetchAll();
        } else {
            $eligibleDocuments = $pdo->query(
                "SELECT so.order_code AS code, so.approved_warehouse_id AS warehouse_id,
                        w.code AS warehouse_code, so.created_at,
                        (SELECT COUNT(*) FROM sales_order_items i WHERE i.sales_order_id = so.id AND i.ordered_qty > i.shipped_qty) AS line_count
                 FROM sales_orders so
                 JOIN warehouses w ON w.id = so.approved_warehouse_id
                 WHERE so.status = 'APPROVED' AND w.type = 'FINISHED_GOODS'
                 ORDER BY so.created_at, so.id"
            )->fetchAll();
        }
        $issueQuery = $pdo->prepare(
            'SELECT si.id, si.issue_code, si.reference_doc, si.status, si.created_at, w.code AS warehouse_code,
                    u.fullname AS creator,
                    SUM(ii.requested_quantity) AS total_quantity,
                    COUNT(ii.id) AS line_count
             FROM stock_issues si
             JOIN warehouses w ON w.id = si.warehouse_id
             JOIN users u ON u.id = si.created_by
             LEFT JOIN stock_issue_items ii ON ii.stock_issue_id = si.id
             WHERE (w.type = :warehouse_type OR si.defective_return_id IS NOT NULL)
               AND (si.issue_type = :type OR si.defective_return_id IS NOT NULL)
             GROUP BY si.id ORDER BY si.id DESC LIMIT 100'
        );
        $issueQuery->execute([
            'type' => $isRaw ? 'TO_WORKSHOP' : 'TO_CUSTOMER',
            'warehouse_type' => $isRaw ? 'RAW_MATERIAL' : 'FINISHED_GOODS',
        ]);
        $issues = $issueQuery->fetchAll();
    } catch (Throwable $e) {
        error_log('Stock issue list failed: ' . $e->getMessage());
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
        <div><h4 class="fw-bold mb-1"><i class="fa-solid fa-share-from-square text-warning me-2"></i><?= wmsEsc($pageTitle) ?></h4>
            <p class="text-muted mb-0"><?= $isRaw ? 'Yêu cầu nguyên liệu có thể được xuất một phần từ nhiều kho. Mỗi phiếu lấy hàng tại một kho.' : 'Chỉ dùng đơn hàng đã được duyệt và chỉ định kho.' ?> Phân bổ tự động FEFO; duyệt phiếu sẽ ghi giảm tồn có kiểm tra giao dịch.</p></div>
        <?php if ($isRaw ? hasRole(ROLE_STAFF, ROLE_MANAGER) : hasRole(ROLE_STAFF, ROLE_MANAGER, ROLE_SALES)): ?><button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#issueModal"><i class="fa-solid fa-plus me-1"></i>Lập phiếu xuất</button><?php endif; ?>
    </div>
    <?php if ($flash): ?><div class="alert alert-<?= wmsEsc($flash['type']) ?>"><?= wmsEsc($flash['message']) ?></div><?php endif; ?>
    <?php if ($loadError): ?><div class="alert alert-danger"><?= wmsEsc($loadError) ?></div><?php endif; ?>
    <div class="alert alert-info"><strong>Quy trình:</strong> chứng từ được duyệt → lập phiếu xuất chờ duyệt → Quản lý kho duyệt → tồn giảm và sổ biến động được ghi trong cùng một transaction.</div>
    <?php if (!$isRaw): ?>
        <?php if ($eligibleDocuments === []): ?>
            <div class="alert alert-warning">Chưa có SO đã duyệt còn số lượng chưa giao. Hãy tạo SO mới và Quản lý kho duyệt, hoặc hoàn tất SO đang chờ.</div>
        <?php else: ?>
            <div class="alert alert-success">Có <?= count($eligibleDocuments) ?> SO đã duyệt còn chờ xuất. Hãy dùng nút <strong>Lập phiếu xuất</strong> ở góc trên trang.</div>
        <?php endif; ?>
    <?php endif; ?>
    <div class="table-responsive bg-white border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Mã phiếu</th><th>Chứng từ</th><th>Kho</th><th>Dòng hàng</th><th>Tổng lượng</th><th>Người lập</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
        <?php foreach ($issues as $issue): ?><tr>
            <td class="fw-semibold"><?= wmsEsc($issue['issue_code']) ?></td><td><?= wmsEsc($issue['reference_doc']) ?></td>
            <td><?= wmsEsc($issue['warehouse_code']) ?></td><td><?= (int) $issue['line_count'] ?></td>
            <td><?= number_format((float) $issue['total_quantity'], 3, ',', '.') ?></td><td><?= wmsEsc($issue['creator']) ?></td>
            <td><span class="badge text-bg-<?= $issue['status'] === 'ISSUED' ? 'success' : ($issue['status'] === 'WAITING_APPROVAL' ? 'warning' : 'secondary') ?>"><?= wmsEsc($issue['status']) ?></span></td>
            <td><?php if ($canApprove && $issue['status'] === 'WAITING_APPROVAL'): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Duyệt phiếu và trừ tồn kho theo FEFO?')"><?= csrfField() ?><input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>"><button class="btn btn-sm btn-success" name="action" value="approve">Duyệt & xuất</button></form>
                <form method="post" class="d-inline" onsubmit="const r=prompt('Lý do từ chối:'); if(!r)return false; this.reason.value=r; return true;"><?= csrfField() ?><input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>"><input type="hidden" name="reason"><button class="btn btn-sm btn-outline-danger" name="action" value="reject">Từ chối</button></form>
            <?php else: ?>—<?php endif; ?></td>
        </tr><?php endforeach; ?>
        <?php if ($issues === []): ?><tr><td colspan="8" class="text-center text-muted py-4">Chưa có phiếu xuất.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
</div>
<div class="modal fade" id="issueModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form method="post"><div class="modal-header"><h5 class="modal-title fw-bold">Tạo phiếu xuất theo chứng từ đã duyệt</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><?= csrfField() ?><input type="hidden" name="action" value="create">
        <label class="form-label">Chứng từ căn cứ</label><select class="form-select" name="reference_code" required><option value="">-- Chọn chứng từ đã được duyệt --</option>
        <?php foreach ($eligibleDocuments as $document): ?><option value="<?= wmsEsc($document['code']) ?>"><?= wmsEsc($document['code'] . ($isRaw ? ' · kho ưu tiên: ' . ($document['warehouse_code'] ?? 'chưa chọn') : ' · ' . $document['warehouse_code']) . ' · ' . $document['line_count'] . ' dòng còn cần') ?></option><?php endforeach; ?></select>
        <?php if ($isRaw): ?>
            <label class="form-label mt-3">Kho xuất nguyên liệu</label>
            <select class="form-select" name="warehouse_id" required>
                <option value="">-- Chọn kho nguồn --</option>
                <?php foreach ($issueWarehouses as $warehouse): ?><option value="<?= (int) $warehouse['id'] ?>"><?= wmsEsc($warehouse['code'] . ' · ' . $warehouse['name']) ?></option><?php endforeach; ?>
            </select>
            <div class="form-text">Mỗi phiếu chỉ xuất từ một kho. Nếu kho này không đủ toàn bộ vật tư, hệ thống lập phiếu một phần; phần còn lại tiếp tục từ kho khác.</div>
        <?php endif; ?>
        <?php if ($eligibleDocuments === []): ?><div class="form-text text-warning mt-2">Chưa có chứng từ đã duyệt còn số lượng cần xuất.</div><?php endif; ?>
        <?php if ($isRaw && $issueWarehouses === []): ?><div class="form-text text-danger mt-2">Không có kho nguyên liệu đang hoạt động để xuất.</div><?php endif; ?>
    </div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button><button class="btn btn-warning" <?= $eligibleDocuments === [] || ($isRaw && $issueWarehouses === []) ? 'disabled' : '' ?>>Lập phiếu chờ duyệt</button></div></form>
</div></div></div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
