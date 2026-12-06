<?php
/**
 * FR-06/08: Receipts are posted to inventory only after warehouse approval.
 */
$type = ($_GET['type'] ?? 'raw') === 'finished' ? 'finished' : 'raw';
$isRaw = $type === 'raw';
$pageTitle = $isRaw ? 'Nhập nguyên liệu' : 'Nhập thành phẩm';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess($isRaw ? 'receipts_raw' : 'receipts_finished');

$pdo = Database::getConnection();
$canApprove = hasRole(ROLE_MANAGER);
$canCreate = hasRole(ROLE_STAFF);
$flashType = null;
$flashText = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($pdo === null) {
            throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
        }
        if (!$canApprove) {
            throw new DomainException('Chỉ Quản lý kho mới được duyệt phiếu nhập.');
        }
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException('Phiên bảo mật không hợp lệ. Hãy tải lại trang.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action === 'assign_finished') {
            if (!$canApprove) {
                throw new DomainException('Chỉ Quản lý kho được chỉ định kho nhập thành phẩm.');
            }
            $requestId = filter_var($_POST['inbound_request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $warehouseId = filter_var($_POST['warehouse_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($requestId === false || $warehouseId === false) {
                throw new DomainException('Thiếu yêu cầu hoặc kho nhập thành phẩm.');
            }
            $pdo->beginTransaction();
            $warehouseQuery = $pdo->prepare(
                "SELECT id, code FROM warehouses
                 WHERE id = :id AND type = 'FINISHED_GOODS' AND status = 'ACTIVE'
                   AND is_audit_locked = 0 FOR UPDATE"
            );
            $warehouseQuery->execute(['id' => $warehouseId]);
            $warehouse = $warehouseQuery->fetch();
            if ($warehouse === false) {
                throw new DomainException('Kho thành phẩm không hoạt động hoặc đang khóa kiểm kê.');
            }
            $requestQuery = $pdo->prepare(
                "SELECT r.id, r.request_code, r.status, r.qc_inspection_id,
                        q.result, q.approval_status, q.passed_quantity
                 FROM finished_goods_inbound_requests r
                 LEFT JOIN qc_inspections q ON q.id = r.qc_inspection_id
                 WHERE r.id = :id FOR UPDATE"
            );
            $requestQuery->execute(['id' => $requestId]);
            $request = $requestQuery->fetch();
            if (
                $request === false || $request['status'] !== 'PENDING_APPROVAL'
                || $request['result'] !== 'PASSED' && $request['result'] !== 'PARTIAL'
                || $request['approval_status'] !== 'APPROVED'
                || (float) $request['passed_quantity'] <= 0
            ) {
                throw new DomainException('Yêu cầu nhập thành phẩm chưa QC đạt hoặc đã được xử lý.');
            }
            $update = $pdo->prepare(
                "UPDATE finished_goods_inbound_requests
                 SET warehouse_id = :warehouse_id, assigned_by = :user_id,
                     status = 'WAITING_RECEIPT'
                 WHERE id = :id AND status = 'PENDING_APPROVAL'"
            );
            $update->execute([
                'warehouse_id' => $warehouseId,
                'user_id' => (int) currentUser()['id'],
                'id' => $requestId,
            ]);
            if ($update->rowCount() !== 1) {
                throw new DomainException('Yêu cầu vừa thay đổi trạng thái. Hãy tải lại trang.');
            }
            logStatusHistory($pdo, 'FINISHED_GOODS_INBOUND', $request['request_code'], 'PENDING_APPROVAL', 'WAITING_RECEIPT', 'Kho');
            logAudit($pdo, 'ASSIGN', 'FINISHED_GOODS_INBOUND', (string) $requestId, ['warehouse' => $warehouse['code']]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã chỉ định kho ' . $warehouse['code'] . ' cho yêu cầu ' . $request['request_code'] . '.';
            setFlashMessage($flashType, $flashText);
            header('Location: ' . BASE_URL . '/pages/receipts/?type=finished');
            exit;
        }
        $receiptId = filter_var($_POST['receipt_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!in_array($action, ['approve', 'reject'], true) || $receiptId === false) {
            throw new DomainException('Thông tin thao tác không hợp lệ.');
        }

        $pdo->beginTransaction();
        $receiptQuery = $pdo->prepare('SELECT * FROM stock_receipts WHERE id = :id FOR UPDATE');
        $receiptQuery->execute(['id' => $receiptId]);
        $receipt = $receiptQuery->fetch();
        $expectedType = $isRaw ? 'RAW_MATERIAL' : 'FINISHED_GOODS';
        $isDefectiveReturn = !$isRaw && $receipt !== false && $receipt['receipt_type'] === 'DEFECTIVE_RETURN';
        if (
            $receipt === false
            || ($receipt['receipt_type'] !== $expectedType && !$isDefectiveReturn)
            || $receipt['status'] !== 'PENDING'
        ) {
            throw new DomainException('Phiếu nhập không còn ở trạng thái chờ duyệt hoặc không thuộc phân hệ này.');
        }

        if ($action === 'reject') {
            $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
            if ($reason === '' || mb_strlen($reason, 'UTF-8') > 500) {
                throw new DomainException('Vui lòng nhập lý do từ chối, tối đa 500 ký tự.');
            }
            $pdo->prepare("UPDATE stock_receipts SET status = 'REJECTED', notes = CONCAT(COALESCE(notes, ''), '\nTừ chối: ', ?) WHERE id = ?")
                ->execute([$reason, $receiptId]);
            if ($isRaw) {
                $requestQuery = $pdo->prepare(
                    "SELECT id, request_code FROM raw_material_inbound_requests
                     WHERE qc_inspection_id = :qc_id AND status = 'RECEIPT_CREATED' FOR UPDATE"
                );
                $requestQuery->execute(['qc_id' => $receipt['qc_inspection_id']]);
                $request = $requestQuery->fetch();
                if ($request) {
                    $pdo->prepare("UPDATE raw_material_inbound_requests SET status = 'WAITING_RECEIPT' WHERE id = ?")
                        ->execute([$request['id']]);
                    logStatusHistory($pdo, 'RAW_MATERIAL_INBOUND', $request['request_code'], 'RECEIPT_CREATED', 'WAITING_RECEIPT', 'Kho', $reason);
                }
            } elseif (!$isDefectiveReturn) {
                $requestQuery = $pdo->prepare(
                    "SELECT id, request_code FROM finished_goods_inbound_requests
                     WHERE qc_inspection_id = :qc_id AND status = 'RECEIPT_CREATED' FOR UPDATE"
                );
                $requestQuery->execute(['qc_id' => $receipt['qc_inspection_id']]);
                $request = $requestQuery->fetch();
                if ($request) {
                    $pdo->prepare(
                        "UPDATE finished_goods_inbound_requests
                         SET status = 'WAITING_RECEIPT'
                         WHERE id = :id AND status = 'RECEIPT_CREATED'"
                    )->execute(['id' => $request['id']]);
                    logStatusHistory(
                        $pdo,
                        'FINISHED_GOODS_INBOUND',
                        $request['request_code'],
                        'RECEIPT_CREATED',
                        'WAITING_RECEIPT',
                        'Kho',
                        $reason
                    );
                }
            }
            logStatusHistory($pdo, 'STOCK_RECEIPT', $receipt['receipt_code'], 'PENDING', 'REJECTED', 'Kho', $reason);
            logAudit($pdo, 'REJECT', 'STOCK_RECEIPT', (string) $receiptId, ['reason' => $reason]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = $isDefectiveReturn
                ? 'Đã từ chối phiếu tái nhập; hồ sơ hàng trả về vẫn mở để xử lý lại.'
                : 'Đã từ chối phiếu nhập; yêu cầu nguyên liệu được mở lại để lập chứng từ mới.';
        } else {
            $warehouseQuery = $pdo->prepare(
                'SELECT id, code, type, status, is_audit_locked FROM warehouses WHERE id = :id FOR UPDATE'
            );
            $warehouseQuery->execute(['id' => $receipt['warehouse_id']]);
            $warehouse = $warehouseQuery->fetch();
            if ($warehouse === false || $warehouse['type'] !== $expectedType || $warehouse['status'] !== 'ACTIVE' || (int) $warehouse['is_audit_locked'] === 1) {
                throw new DomainException('Kho nhập không phù hợp, không hoạt động hoặc đang khóa kiểm kê.');
            }
            $qcQuery = $pdo->prepare(
                'SELECT id, inspection_type, reference_code, result, approval_status, passed_quantity
                 FROM qc_inspections WHERE id = :id FOR UPDATE'
            );
            $qcQuery->execute(['id' => $receipt['qc_inspection_id']]);
            $qc = $qcQuery->fetch();
            $requiredQcType = $isRaw ? 'INCOMING_MATERIAL' : ($isDefectiveReturn ? 'CUSTOMER_RETURN' : 'PRODUCTION_OUTPUT');
            if (
                $qc === false || $qc['inspection_type'] !== $requiredQcType
                || !in_array($qc['result'], ['PASSED', 'PARTIAL'], true)
                || $qc['approval_status'] !== 'APPROVED'
            ) {
                throw new DomainException('Biên bản QA/QC chưa đạt hoặc chưa được phê duyệt.');
            }
            $requestId = null;
            $requestCode = null;
            $poId = null;
            $planId = null;
            $defectiveReturnId = null;
            $productionOrderCode = null;
            $productionOrderId = null;
            if ($isRaw) {
                $requestQuery = $pdo->prepare(
                    "SELECT r.id, r.request_code, r.po_id, r.warehouse_id, r.status, po.po_code
                     FROM raw_material_inbound_requests r
                     JOIN purchase_orders po ON po.id = r.po_id
                     WHERE r.qc_inspection_id = :qc_id FOR UPDATE"
                );
                $requestQuery->execute(['qc_id' => $receipt['qc_inspection_id']]);
                $request = $requestQuery->fetch();
                if (
                    $request === false || $request['status'] !== 'RECEIPT_CREATED'
                    || (int) $request['warehouse_id'] !== (int) $receipt['warehouse_id']
                    || $request['po_code'] !== $receipt['reference_doc']
                    || $qc['reference_code'] !== $request['po_code']
                ) {
                    throw new DomainException('Phiếu không khớp yêu cầu nhập, PO hoặc kho đã được chỉ định.');
                }
                $requestId = (int) $request['id'];
                $requestCode = $request['request_code'];
                $poId = (int) $request['po_id'];
            } elseif ($isDefectiveReturn) {
                $returnQuery = $pdo->prepare(
                    "SELECT id, record_code, qc_inspection_id, status, source_type
                     FROM defective_returns WHERE record_code = :record_code FOR UPDATE"
                );
                $returnQuery->execute(['record_code' => $receipt['reference_doc']]);
                $returnRecord = $returnQuery->fetch();
                if (
                    $returnRecord === false || $returnRecord['status'] !== 'QC_DONE'
                    || $returnRecord['source_type'] !== 'CUSTOMER_RETURN'
                    || (int) $returnRecord['qc_inspection_id'] !== (int) $qc['id']
                ) {
                    throw new DomainException('Phiếu tái nhập không khớp hồ sơ hàng khách trả hoặc biên bản QC.');
                }
                $defectiveReturnId = (int) $returnRecord['id'];
            } else {
                $requestQuery = $pdo->prepare(
                    "SELECT id, request_code, production_plan_id, product_id, lot_id,
                            requested_quantity, warehouse_id, status
                     FROM finished_goods_inbound_requests
                     WHERE qc_inspection_id = :qc_id FOR UPDATE"
                );
                $requestQuery->execute(['qc_id' => $receipt['qc_inspection_id']]);
                $request = $requestQuery->fetch();
                if (
                    $request === false || $request['status'] !== 'RECEIPT_CREATED'
                    || (int) $request['warehouse_id'] !== (int) $receipt['warehouse_id']
                    || !in_array($qc['reference_code'], [$request['request_code']], true)
                ) {
                    throw new DomainException('Phiếu không khớp yêu cầu nhập thành phẩm, QC hoặc kho được chỉ định.');
                }
                $requestId = (int) $request['id'];
                $requestCode = $request['request_code'];
                $planId = (int) $request['production_plan_id'];
                $planQuery = $pdo->prepare(
                    'SELECT id, product_id, order_code
                     FROM production_plans WHERE id = :id FOR UPDATE'
                );
                $planQuery->execute(['id' => $planId]);
                $plan = $planQuery->fetch();
                if ($plan === false || (int) $plan['product_id'] !== (int) $request['product_id']) {
                    throw new DomainException('Kế hoạch sản xuất không khớp yêu cầu nhập thành phẩm.');
                }
                $productionOrderCode = $plan['order_code'];
                if ($productionOrderCode !== null && $productionOrderCode !== '') {
                    $salesOrderQuery = $pdo->prepare(
                        "SELECT id, status, approved_warehouse_id
                         FROM sales_orders WHERE order_code = :order_code FOR UPDATE"
                    );
                    $salesOrderQuery->execute(['order_code' => $productionOrderCode]);
                    $productionOrder = $salesOrderQuery->fetch();
                    if (
                        $productionOrder === false || $productionOrder['status'] !== 'APPROVED'
                        || (int) $productionOrder['approved_warehouse_id'] !== (int) $receipt['warehouse_id']
                    ) {
                        throw new DomainException('Đơn bán của kế hoạch không còn được duyệt hoặc không khớp kho nhập.');
                    }
                    $productionOrderId = (int) $productionOrder['id'];
                }
            }

            $itemsQuery = $pdo->prepare(
                'SELECT ri.id, ri.product_id, ri.lot_id, ri.location_id, ri.quantity,
                        ri.unit_price, p.type AS product_type, l.qc_status,
                        l.product_id AS lot_product_id, l.expiry_date,
                        wl.warehouse_id AS location_warehouse_id, wl.status AS location_status
                 FROM stock_receipt_items ri
                 JOIN products p ON p.id = ri.product_id
                 JOIN product_lots l ON l.id = ri.lot_id
                 JOIN warehouse_locations wl ON wl.id = ri.location_id
                 WHERE ri.stock_receipt_id = :id ORDER BY ri.id FOR UPDATE'
            );
            $itemsQuery->execute(['id' => $receiptId]);
            $items = $itemsQuery->fetchAll();
            if ($items === []) {
                throw new DomainException('Phiếu nhập chưa có dòng hàng.');
            }

            $totalQuantity = 0.0;
            foreach ($items as $item) {
                if (
                    $item['product_type'] !== $expectedType || $item['qc_status'] !== 'PASSED'
                    || (int) $item['lot_product_id'] !== (int) $item['product_id']
                    || $item['expiry_date'] < date('Y-m-d')
                    || (int) $item['location_warehouse_id'] !== (int) $receipt['warehouse_id']
                    || (int) $item['location_status'] !== 1 || (float) $item['quantity'] <= 0
                ) {
                    throw new DomainException('Có dòng hàng sai loại, sai lô, hết hạn, chưa đạt QC hoặc vị trí không thuộc kho nhập.');
                }
                if (
                    !$isRaw && !$isDefectiveReturn && ((int) $item['product_id'] !== (int) $request['product_id']
                        || (int) $item['lot_id'] !== (int) $request['lot_id'])
                ) {
                    throw new DomainException('Dòng hàng không khớp sản phẩm/lô của yêu cầu sản xuất.');
                }
                $totalQuantity += (float) $item['quantity'];
            }
            if ($totalQuantity > (float) $qc['passed_quantity'] + 0.0005) {
                throw new DomainException('Số lượng trên phiếu vượt số lượng QA/QC đạt.');
            }
            if (!$isRaw && !$isDefectiveReturn && $totalQuantity > (float) $request['requested_quantity'] + 0.0005) {
                throw new DomainException('Số lượng nhập vượt yêu cầu thành phẩm.');
            }

            foreach ($items as $item) {
                $change = adjustInventoryStock(
                    $pdo,
                    (int) $receipt['warehouse_id'],
                    (int) $item['location_id'],
                    (int) $item['product_id'],
                    (int) $item['lot_id'],
                    (float) $item['quantity']
                );
                recordStockMovement(
                    $pdo,
                    'RECEIPT',
                    (int) $receipt['warehouse_id'],
                    (int) $item['location_id'],
                    (int) $item['product_id'],
                    (int) $item['lot_id'],
                    $change['before'],
                    $change['after'],
                    'STOCK_RECEIPT',
                    (int) $receiptId,
                    $receipt['receipt_code'],
                    $receipt['notes']
                );
                if ($productionOrderId !== null) {
                    $salesItemQuery = $pdo->prepare(
                        'SELECT id FROM sales_order_items
                         WHERE sales_order_id = :order_id AND product_id = :product_id
                         FOR UPDATE'
                    );
                    $salesItemQuery->execute([
                        'order_id' => $productionOrderId,
                        'product_id' => (int) $item['product_id'],
                    ]);
                    $salesOrderItemId = $salesItemQuery->fetchColumn();
                    if ($salesOrderItemId === false) {
                        throw new DomainException('Không tìm thấy dòng SO tương ứng với thành phẩm đã nhận.');
                    }
                    $inventoryQuery = $pdo->prepare(
                        'SELECT id FROM inventory
                         WHERE warehouse_id = :warehouse_id AND location_id = :location_id
                           AND product_id = :product_id AND lot_id = :lot_id
                         FOR UPDATE'
                    );
                    $inventoryQuery->execute([
                        'warehouse_id' => (int) $receipt['warehouse_id'],
                        'location_id' => (int) $item['location_id'],
                        'product_id' => (int) $item['product_id'],
                        'lot_id' => (int) $item['lot_id'],
                    ]);
                    $inventoryId = $inventoryQuery->fetchColumn();
                    if ($inventoryId === false) {
                        throw new DomainException('Không tìm thấy tồn kho vừa ghi nhận để giữ cho SO.');
                    }
                    $reservedQuantity = reserveAvailableForSalesOrderItem(
                        $pdo,
                        (int) $salesOrderItemId,
                        (int) $receipt['warehouse_id'],
                        (int) $inventoryId,
                        (float) $item['quantity']
                    );
                    if ($reservedQuantity + 0.0005 < (float) $item['quantity']) {
                        throw new DomainException('Không thể giữ toàn bộ thành phẩm vừa nhận cho SO; giao dịch đã bị hủy.');
                    }
                }
            }

            if ($isRaw) {
                $receivedByProduct = [];
                foreach ($items as $item) {
                    $productId = (int) $item['product_id'];
                    $receivedByProduct[$productId] = ($receivedByProduct[$productId] ?? 0)
                        + (float) $item['quantity'];
                }
                $updatePoItem = $pdo->prepare(
                    'UPDATE po_items SET received_qty = received_qty + :quantity
                     WHERE po_id = :po_id
                       AND product_id = :product_id
                       AND received_qty + :quantity_guard <= ordered_qty'
                );
                foreach ($receivedByProduct as $productId => $quantity) {
                    $updatePoItem->execute([
                        'quantity' => $quantity,
                        'quantity_guard' => $quantity,
                        'po_id' => $poId,
                        'product_id' => $productId,
                    ]);
                    if ($updatePoItem->rowCount() !== 1) {
                        throw new DomainException('Không tìm thấy dòng PO hoặc số lượng nhập vượt số lượng đặt mua còn lại.');
                    }
                }
                $pdo->prepare("UPDATE raw_material_inbound_requests SET status = 'RECEIVED' WHERE id = ? AND status = 'RECEIPT_CREATED'")
                    ->execute([$requestId]);
                $pdo->prepare(
                    "UPDATE purchase_orders SET status = 'COMPLETED'
                     WHERE id = :id AND NOT EXISTS (
                         SELECT 1 FROM po_items WHERE po_id = :po_id AND received_qty < ordered_qty
                     )"
                )->execute(['id' => $poId, 'po_id' => $poId]);
            } elseif (!$isDefectiveReturn) {
                $pdo->prepare("UPDATE finished_goods_inbound_requests SET status = 'RECEIVED' WHERE id = ? AND status = 'RECEIPT_CREATED'")
                    ->execute([$requestId]);
                $planUpdate = $pdo->prepare(
                    "UPDATE production_plans
                     SET status = IF(
                            completed_quantity + :quantity_check >= planned_quantity,
                            'COMPLETED',
                            'IN_PROGRESS'
                         ),
                         completed_quantity = completed_quantity + :quantity
                     WHERE id = :id
                       AND status <> 'CANCELLED'
                       AND completed_quantity + :quantity_guard <= planned_quantity"
                );

                $planUpdate->execute([
                    'quantity' => $totalQuantity,
                    'quantity_check' => $totalQuantity,
                    'quantity_guard' => $totalQuantity,
                    'id' => $planId,
                ]);

                if ($planUpdate->rowCount() !== 1) {
                    throw new DomainException(
                        'Kế hoạch đã bị hủy hoặc số lượng thành phẩm nhập vượt kế hoạch sản xuất.'
                    );
                }
            }
            $pdo->prepare("UPDATE stock_receipts SET status = 'RECEIVED', approved_by = :user_id, receipt_date = NOW() WHERE id = :id")
                ->execute(['user_id' => currentUser()['id'], 'id' => $receiptId]);
            if ($isDefectiveReturn) {
                $pdo->prepare(
                    "INSERT INTO defective_return_dispositions
                        (defective_return_id, disposition, quantity, document_type, document_code, created_by)
                     VALUES (:return_id, 'RESTOCK_GOODS', :quantity, 'RECEIPT', :document_code, :created_by)"
                )->execute([
                            'return_id' => $defectiveReturnId,
                            'quantity' => $totalQuantity,
                            'document_code' => $receipt['receipt_code'],
                            'created_by' => currentUser()['id'],
                        ]);
                $summaryQuery = $pdo->prepare(
                    'SELECT COUNT(DISTINCT disposition), MIN(disposition)
                     FROM defective_return_dispositions WHERE defective_return_id = :id'
                );
                $summaryQuery->execute(['id' => $defectiveReturnId]);
                [$dispositionCount, $singleDisposition] = $summaryQuery->fetch(PDO::FETCH_NUM);
                $dispositionSummary = (int) $dispositionCount > 1 ? 'MULTIPLE' : $singleDisposition;
                $pdo->prepare("UPDATE defective_returns SET disposition = :disposition WHERE id = :id AND status = 'QC_DONE'")
                    ->execute(['disposition' => $dispositionSummary, 'id' => $defectiveReturnId]);
            }
            logStatusHistory($pdo, 'STOCK_RECEIPT', $receipt['receipt_code'], 'PENDING', 'RECEIVED', 'Kho');
            logAudit($pdo, 'APPROVE_AND_RECEIVE', 'STOCK_RECEIPT', (string) $receiptId, ['reference' => $receipt['reference_doc'], 'quantity' => $totalQuantity]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã duyệt phiếu nhập, cập nhật tồn kho và ghi sổ biến động trong cùng transaction.';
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
        error_log('Stock receipt workflow failed: ' . $e->getMessage());
        $flashType = 'danger';
        $flashText = 'Không thể cập nhật phiếu nhập do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {
        setFlashMessage($flashType, $flashText);
        header('Location: ' . BASE_URL . '/pages/receipts/?type=' . ($isRaw ? 'raw' : 'finished'));
        exit;
    }
}

$receipts = [];
$pendingRequests = [];
$finishedInboundRequests = [];
$finishedWarehouses = [];
$pageError = null;
if ($pdo !== null) {
    try {
        $staffWarehouse = staffWarehouseId();

        $warehouseScope = $staffWarehouse !== null
            ? ' AND r.warehouse_id = :staff_warehouse_id'
            : '';

        $scopeParams = $staffWarehouse !== null
            ? ['staff_warehouse_id' => $staffWarehouse]
            : [];

        $receiptSql =
            'SELECT r.id, r.receipt_code, r.reference_doc,
                    r.status, r.created_at, r.receipt_type,
                    w.code AS warehouse_code,
                    cu.fullname AS creator,
                    au.fullname AS approver,
                    q.qc_code,
                    GROUP_CONCAT(
                        CONCAT(p.sku, \' / \', l.lot_number, \' × \', ri.quantity)
                        ORDER BY ri.id SEPARATOR \'; \'
                    ) AS item_summary
             FROM stock_receipts r
             JOIN warehouses w ON w.id = r.warehouse_id
             JOIN users cu ON cu.id = r.created_by
             LEFT JOIN users au ON au.id = r.approved_by
             LEFT JOIN qc_inspections q ON q.id = r.qc_inspection_id
             LEFT JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
             LEFT JOIN products p ON p.id = ri.product_id
             LEFT JOIN product_lots l ON l.id = ri.lot_id
             WHERE ' . (
                $isRaw
                ? "r.receipt_type = 'RAW_MATERIAL'"
                : "r.receipt_type IN ('FINISHED_GOODS', 'DEFECTIVE_RETURN')"
            )
            . $warehouseScope .
            ' GROUP BY r.id
               ORDER BY r.id DESC
               LIMIT 100';

        $receiptQuery = $pdo->prepare($receiptSql);
        $receiptQuery->execute($scopeParams);
        $receipts = $receiptQuery->fetchAll();

        if ($isRaw) {
            $pendingQuery = $pdo->prepare(
                "SELECT r.id, r.request_code, po.po_code,
                        q.qc_code, w.code AS warehouse_code,
                        s.name AS supplier_name,
                        r.created_at, r.status
                 FROM raw_material_inbound_requests r
                 JOIN purchase_orders po ON po.id = r.po_id
                 JOIN qc_inspections q ON q.id = r.qc_inspection_id
                 JOIN warehouses w ON w.id = r.warehouse_id
                 LEFT JOIN suppliers s ON s.id = po.supplier_id
                 WHERE r.status = 'WAITING_RECEIPT'
                   AND po.status = 'APPROVED_FOR_RECEIPT'
                   AND r.assigned_by IS NOT NULL
                   AND w.type = 'RAW_MATERIAL'
                   AND w.status = 'ACTIVE'
                   AND w.is_audit_locked = 0
                   AND q.approval_status = 'APPROVED'
                   AND q.result IN ('PASSED', 'PARTIAL')"
                . $warehouseScope .
                " ORDER BY r.created_at, r.id"
            );

            $pendingQuery->execute($scopeParams);
            $pendingRequests = $pendingQuery->fetchAll();
        } else {
            if ($canApprove) {
                $finishedWarehouses = $pdo->query(
                    "SELECT id, code, name FROM warehouses
                     WHERE type = 'FINISHED_GOODS'
                       AND status = 'ACTIVE'
                       AND is_audit_locked = 0
                     ORDER BY code"
                )->fetchAll();
            }

            $finishedQuery = $pdo->prepare(
                "SELECT r.id, r.request_code, r.status,
                        r.requested_quantity,
                        r.assigned_by, r.warehouse_id,
                        r.qc_inspection_id,
                        pp.plan_code, pp.order_code,
                        p.sku, p.name AS product_name,
                        l.lot_number, q.qc_code,
                        q.result AS qc_result,
                        q.passed_quantity, q.rejected_quantity,
                        w.code AS warehouse_code
                 FROM finished_goods_inbound_requests r
                 JOIN production_plans pp
                    ON pp.id = r.production_plan_id
                 JOIN products p
                    ON p.id = r.product_id
                 JOIN product_lots l
                    ON l.id = r.lot_id
                 LEFT JOIN qc_inspections q
                    ON q.id = r.qc_inspection_id
                 LEFT JOIN warehouses w
                    ON w.id = r.warehouse_id
                 WHERE r.status IN (
                    'PENDING_APPROVAL',
                    'WAITING_RECEIPT',
                    'RECEIPT_CREATED'
                 )"
                . $warehouseScope .
                " ORDER BY r.id DESC"
            );

            $finishedQuery->execute($scopeParams);
            $finishedInboundRequests = $finishedQuery->fetchAll();
            $finishedInboundRequests = $pdo->query(
                "SELECT r.id, r.request_code, r.status, r.requested_quantity,
                        r.assigned_by, r.warehouse_id, r.qc_inspection_id,
                        pp.plan_code, pp.order_code, p.sku, p.name AS product_name,
                        l.lot_number, q.qc_code, q.result AS qc_result,
                        q.passed_quantity, q.rejected_quantity,
                        w.code AS warehouse_code
                 FROM finished_goods_inbound_requests r
                 JOIN production_plans pp ON pp.id = r.production_plan_id
                 JOIN products p ON p.id = r.product_id
                 JOIN product_lots l ON l.id = r.lot_id
                 LEFT JOIN qc_inspections q ON q.id = r.qc_inspection_id
                 LEFT JOIN warehouses w ON w.id = r.warehouse_id
                 WHERE r.status IN ('PENDING_APPROVAL', 'WAITING_RECEIPT', 'RECEIPT_CREATED')
                 ORDER BY r.id DESC"
            )->fetchAll();
        }
    } catch (Throwable $e) {
        error_log('Stock receipt list failed: ' . $e->getMessage());
        $pageError = 'Không tải được dữ liệu phiếu nhập. Hãy chạy migrations đã cung cấp.';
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
            <h4 class="fw-bold mb-1"><i
                    class="fa-solid fa-truck-ramp-box text-primary me-2"></i><?= wmsEsc($pageTitle) ?></h4>
            <p class="text-muted mb-0">
                <?= $isRaw ? 'Phiếu nhập nguyên liệu mới cập nhật tồn kho ngay khi Nhân viên kho xác nhận. Phiếu chờ duyệt cũ vẫn xử lý theo quy trình trước đây.' : 'Chỉ lô đạt QA/QC hoặc hàng khách trả được phép tái nhập mới vào tồn kho khi Quản lý kho duyệt.' ?>
            </p>
        </div>
        <?php if ($isRaw && $canCreate): ?><a href="<?= BASE_URL ?>/pages/receipts/?type=raw#pending"
                class="btn btn-primary"><i class="fa-solid fa-file-circle-plus me-1"></i>Chọn yêu cầu
                nhập</a><?php endif; ?>
    </div>
    <?php if ($flash): ?>
        <div class="alert alert-<?= wmsEsc($flash['type']) ?>"><?= wmsEsc($flash['message']) ?></div><?php endif; ?>
    <?php if ($pageError): ?>
        <div class="alert alert-danger"><?= wmsEsc($pageError) ?></div><?php endif; ?>
    <?php if ($isRaw && $canCreate && $pendingRequests !== []): ?>
        <div class="card border-0 shadow-sm mb-4" id="pending">
            <div class="card-header bg-white fw-bold">Yêu cầu nguyên liệu đã được chỉ định kho, chờ lập phiếu</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Mã yêu cầu</th>
                            <th>Mã đơn mua hàng</th>
                            <th>Nhà cung cấp</th>
                            <th>Ngày yêu cầu</th>
                            <th>QC</th>
                            <th>Kho nhập</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingRequests as $request): ?>
                            <tr>
                                <td><?= wmsEsc($request['request_code']) ?></td>
                                <td><?= wmsEsc($request['po_code']) ?></td>
                                <td><?= wmsEsc($request['supplier_name']) ?></td>
                                <td><?= wmsEsc($request['created_at']) ?></td>
                                <td><?= wmsEsc($request['qc_code']) ?></td>
                                <td><?= wmsEsc($request['warehouse_code']) ?></td>
                                <td><span class="badge text-bg-info">Đã duyệt, chờ nhập</span></td>
                                <td><a class="btn btn-sm btn-outline-primary"
                                        href="<?= BASE_URL ?>/pages/receipts/create.php?request_id=<?= (int) $request['id'] ?>">Lập
                                        phiếu</a></td>
                            </tr><?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!$isRaw): ?>
        <div class="alert alert-info">Nhánh thành phẩm: báo cáo lô tại xưởng → QA/QC đầu ra → Quản lý kho chỉ định kho → thủ
            kho lập phiếu nhập → Quản lý kho duyệt ghi tồn. Thành phẩm chỉ được giữ cho SO liên kết sau khi phiếu nhập được
            duyệt.</div>
        <?php if ($finishedInboundRequests !== []): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold">Yêu cầu nhập thành phẩm từ kế hoạch sản xuất</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Yêu cầu</th>
                                <th>Kế hoạch / SO</th>
                                <th>Thành phẩm / lô</th>
                                <th>QC đạt / tổng</th>
                                <th>Kho</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($finishedInboundRequests as $request): ?>
                                <tr>
                                    <td><?= wmsEsc($request['request_code']) ?></td>
                                    <td><?= wmsEsc($request['plan_code']) ?>
                                        <div class="small text-muted"><?= wmsEsc($request['order_code'] ?? 'Kế hoạch thường') ?>
                                        </div>
                                    </td>
                                    <td><?= wmsEsc($request['sku'] . ' · ' . $request['product_name']) ?>
                                        <div class="small text-muted"><?= wmsEsc($request['lot_number']) ?></div>
                                    </td>
                                    <td><?= number_format((float) ($request['passed_quantity'] ?? 0), 3, ',', '.') ?> /
                                        <?= number_format((float) $request['requested_quantity'], 3, ',', '.') ?>
                                    </td>
                                    <td><?= wmsEsc($request['warehouse_code'] ?? 'Chưa chỉ định') ?></td>
                                    <td><?= wmsEsc($request['status']) ?></td>
                                    <td class="text-nowrap">
                                        <?php if ($canApprove && $request['status'] === 'PENDING_APPROVAL'): ?>
                                            <form method="post" class="d-flex gap-1">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="assign_finished">
                                                <input type="hidden" name="inbound_request_id" value="<?= (int) $request['id'] ?>">
                                                <select class="form-select form-select-sm" name="warehouse_id" required>
                                                    <option value="">Kho thành phẩm</option>
                                                    <?php foreach ($finishedWarehouses as $warehouse): ?>
                                                        <option value="<?= (int) $warehouse['id'] ?>">
                                                            <?= wmsEsc($warehouse['code'] . ' · ' . $warehouse['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="btn btn-sm btn-success">Chỉ định kho</button>
                                            </form>
                                        <?php elseif ($canCreate && $request['status'] === 'WAITING_RECEIPT'): ?>
                                            <a class="btn btn-sm btn-outline-primary"
                                                href="<?= BASE_URL ?>/pages/receipts/finished.php?request_id=<?= (int) $request['id'] ?>">Lập
                                                phiếu nhập</a>
                                        <?php elseif ($request['status'] === 'RECEIPT_CREATED'): ?>
                                            <span class="small text-muted">Chờ Quản lý kho duyệt</span>
                                        <?php else: ?>—<?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body text-center text-muted">Chưa có yêu cầu nhập thành phẩm từ sản xuất.</div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <div class="table-responsive bg-white border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã phiếu</th>
                    <th>Chứng từ</th>
                    <th>QC</th>
                    <th>Kho</th>
                    <th>Hàng / lô / lượng</th>
                    <th>Người lập</th>
                    <th>Trạng thái</th>
                    <th>Ngày</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($receipts as $receipt): ?>
                    <tr>
                        <td class="fw-semibold"><?= wmsEsc($receipt['receipt_code']) ?></td>
                        <td><?= wmsEsc($receipt['reference_doc']) ?></td>
                        <td><?= wmsEsc($receipt['qc_code'] ?? '—') ?></td>
                        <td><?= wmsEsc($receipt['warehouse_code']) ?></td>
                        <td><?= wmsEsc($receipt['item_summary'] ?? '—') ?></td>
                        <td><?= wmsEsc($receipt['creator']) ?></td>
                        <td><span
                                class="badge text-bg-<?= $receipt['status'] === 'RECEIVED' ? 'success' : ($receipt['status'] === 'PENDING' ? 'warning' : 'secondary') ?>"><?= wmsEsc($receipt['status']) ?></span>
                        </td>
                        <td><?= wmsEsc($receipt['created_at']) ?></td>
                        <td class="text-nowrap">
                            <?php if ($canApprove && $receipt['status'] === 'PENDING'): ?>
                                <form method="post" class="d-inline"
                                    onsubmit="return confirm('Duyệt phiếu, tăng tồn và ghi sổ?')"><?= csrfField() ?><input
                                        type="hidden" name="receipt_id" value="<?= (int) $receipt['id'] ?>"><button
                                        class="btn btn-sm btn-success" name="action" value="approve">Duyệt & nhập</button>
                                </form>
                                <?php if ($isRaw || $receipt['receipt_type'] === 'DEFECTIVE_RETURN'): ?>
                                    <form method="post" class="d-inline"
                                        onsubmit="const r=prompt('Lý do từ chối:'); if(!r)return false; this.reason.value=r; return true;">
                                        <?= csrfField() ?><input type="hidden" name="receipt_id"
                                            value="<?= (int) $receipt['id'] ?>"><input type="hidden" name="reason"><button
                                            class="btn btn-sm btn-outline-danger" name="action" value="reject">Từ chối</button>
                                    </form><?php endif; ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr><?php endforeach; ?>
                <?php if ($receipts === []): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Chưa có phiếu nhập trong phân hệ này.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>