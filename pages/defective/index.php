<?php
$pageTitle = 'Hàng lỗi & Trả về';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('defective');

$pdo = Database::getConnection();
$canCreate = hasRole(ROLE_MANAGER, ROLE_STAFF, ROLE_QC, ROLE_PROCUREMENT, ROLE_WORKSHOP, ROLE_SALES);
$canManage = hasRole(ROLE_MANAGER);
$staffWarehouse = staffWarehouseId();

$defectiveScope = '';
$defectiveParams = [];

if ($staffWarehouse !== null) {
    $staffWarehouseType = (string) (currentUser()['warehouse_type'] ?? '');
    $extraCustomerReturnScope = '';
    if ($staffWarehouseType === 'FINISHED_GOODS') {
        $extraCustomerReturnScope = "
            OR (
                d.source_type = 'CUSTOMER_RETURN'
                AND d.status = 'QC_DONE'
                AND EXISTS (
                    SELECT 1 FROM qc_inspections qi_sc
                    WHERE qi_sc.id = d.qc_inspection_id
                      AND qi_sc.passed_quantity > 0
                )
            )
        ";
    } elseif ($staffWarehouseType === 'DEFECTIVE_RETURN') {
        $extraCustomerReturnScope = "
            OR (
                d.source_type = 'CUSTOMER_RETURN'
                AND d.status = 'QC_DONE'
                AND EXISTS (
                    SELECT 1 FROM qc_inspections qi_sc
                    WHERE qi_sc.id = d.qc_inspection_id
                      AND qi_sc.rejected_quantity > 0
                )
            )
        ";
    }

    $defectiveScope = "
        (
            d.source_warehouse_id = :defect_source
            OR EXISTS (
                SELECT 1
                FROM stock_transfers st
                WHERE st.defective_return_id = d.id
                  AND st.to_warehouse_id = :defect_destination
                  AND st.status = 'COMPLETED'
            )
            OR EXISTS (
                SELECT 1
                FROM stock_receipts sr
                WHERE sr.reference_doc = d.record_code
                  AND sr.receipt_type = 'DEFECTIVE_RETURN'
                  AND sr.warehouse_id = :defect_receipt
                  AND sr.status IN ('PENDING', 'RECEIVED')
            )
            {$extraCustomerReturnScope}
        )
    ";

    $defectiveParams = [
        'defect_source' => $staffWarehouse,
        'defect_destination' => $staffWarehouse,
        'defect_receipt' => $staffWarehouse,
    ];
}

$assertDefectiveRecordAccess = static function (PDO $pdo, int $recordId) use ($staffWarehouse, $defectiveScope, $defectiveParams): void {
    if ($staffWarehouse === null) {
        return;
    }

    $query = $pdo->prepare(
        'SELECT d.id
         FROM defective_returns d
         WHERE d.id = :record_id AND ' . $defectiveScope
    );

    $query->execute(
        ['record_id' => $recordId] + $defectiveParams
    );

    if (!$query->fetchColumn()) {
        throw new DomainException(
            'Bạn không có quyền xử lý hồ sơ hàng lỗi của kho này.'
        );
    }
};
$flashType = null;
$flashText = null;
$dispositions = [
    'RETURN_TO_SUPPLIER' => 'Trả nhà cung cấp',
    'REWORK_WORKSHOP' => 'Chuyển xưởng tái chế',
    'RESTOCK_GOODS' => 'Đề xuất nhập lại hàng đạt',
    'MOVE_TO_DEFECTIVE' => 'Chuyển kho cách ly',
    'DISPOSED' => 'Hủy hàng',
    'MULTIPLE' => 'Nhiều phương án',
];
$documentTypes = ['RECEIPT', 'ISSUE', 'TRANSFER'];
$findCompletedDocumentQuantity = static function (PDO $pdo, array $record, string $disposition, string $documentType, string $documentCode): float {
    if ($record['lot_id'] === null) {
        throw new DomainException('Hồ sơ chưa xác định lô không thể liên kết chứng từ tồn kho; cần xác minh và gắn lô trước.');
    }
    $documentTable = ['RECEIPT' => 'stock_receipts', 'ISSUE' => 'stock_issues', 'TRANSFER' => 'stock_transfers'][$documentType] ?? null;
    if ($documentTable === null) {
        throw new DomainException('Loại chứng từ không hợp lệ.');
    }
    $documentLock = $pdo->prepare('SELECT id FROM ' . $documentTable . ' WHERE ' . [
        'RECEIPT' => 'receipt_code',
        'ISSUE' => 'issue_code',
        'TRANSFER' => 'transfer_code',
    ][$documentType] . ' = :document_code FOR UPDATE');
    $documentLock->execute(['document_code' => $documentCode]);
    if (!$documentLock->fetchColumn()) {
        return 0.0;
    }

    if ($documentType === 'RECEIPT' && $disposition === 'RESTOCK_GOODS') {
        $query = $pdo->prepare(
            "SELECT COALESCE(SUM(ri.quantity), 0)
             FROM stock_receipts r
             JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
             JOIN warehouses rw ON rw.id = r.warehouse_id
             WHERE r.receipt_code = :document_code AND r.receipt_type = 'DEFECTIVE_RETURN'
               AND rw.type = 'FINISHED_GOODS'
               AND r.status = 'RECEIVED' AND r.reference_doc = :record_code
               AND r.qc_inspection_id = :qc_id
               AND ri.product_id = :product_id AND ri.lot_id = :lot_id"
        );
    } elseif ($documentType === 'RECEIPT' && $disposition === 'MOVE_TO_DEFECTIVE') {
        $query = $pdo->prepare(
            "SELECT COALESCE(SUM(ri.quantity), 0)
             FROM stock_receipts r
             JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
             JOIN warehouses rw ON rw.id = r.warehouse_id
             WHERE r.receipt_code = :document_code AND r.receipt_type = 'DEFECTIVE_RETURN'
               AND rw.type = 'DEFECTIVE_RETURN'
               AND r.status = 'RECEIVED' AND r.reference_doc = :record_code
               AND r.qc_inspection_id = :qc_id
               AND ri.product_id = :product_id AND ri.lot_id = :lot_id"
        );
    } elseif ($documentType === 'ISSUE' && in_array($disposition, ['RETURN_TO_SUPPLIER', 'REWORK_WORKSHOP', 'DISPOSED'], true)) {
        $issueType = $disposition === 'REWORK_WORKSHOP' ? 'TO_WORKSHOP' : 'DISPOSAL';
        $query = $pdo->prepare(
            "SELECT COALESCE(SUM(ii.actual_quantity), 0)
             FROM stock_issues i
             JOIN stock_issue_items ii ON ii.stock_issue_id = i.id
             WHERE i.issue_code = :document_code AND i.issue_type = :issue_type
               AND i.status = 'ISSUED' AND i.defective_return_id = :defective_return_id
               AND i.defective_disposition = :defective_disposition
               AND ii.product_id = :product_id AND ii.lot_id = :lot_id"
        );
        $query->bindValue(':issue_type', $issueType, PDO::PARAM_STR);
    } elseif ($documentType === 'TRANSFER' && $disposition === 'MOVE_TO_DEFECTIVE') {
        $query = $pdo->prepare(
            "SELECT COALESCE(SUM(COALESCE(ti.received_quantity, ti.quantity)), 0)
             FROM stock_transfers t
             JOIN stock_transfer_items ti ON ti.transfer_id = t.id
             JOIN warehouses destination ON destination.id = t.to_warehouse_id
             WHERE t.transfer_code = :document_code AND t.status = 'COMPLETED'
               AND destination.type = 'DEFECTIVE_RETURN'
               AND t.defective_return_id = :defective_return_id
               AND ti.product_id = :product_id AND ti.lot_id = :lot_id"
        );
    } else {
        throw new DomainException('Loại chứng từ không phù hợp với phương án xử lý đã chọn.');
    }

    $query->bindValue(':document_code', $documentCode, PDO::PARAM_STR);
    if ($documentType === 'RECEIPT') {
        $query->bindValue(':record_code', $record['record_code'], PDO::PARAM_STR);
        $query->bindValue(':qc_id', (int) $record['qc_inspection_id'], PDO::PARAM_INT);
    } elseif ($documentType === 'ISSUE') {
        $query->bindValue(':defective_return_id', (int) $record['id'], PDO::PARAM_INT);
        $query->bindValue(':defective_disposition', $disposition, PDO::PARAM_STR);
    } elseif ($documentType === 'TRANSFER') {
        $query->bindValue(':defective_return_id', (int) $record['id'], PDO::PARAM_INT);
    }
    $query->bindValue(':product_id', (int) $record['product_id'], PDO::PARAM_INT);
    $query->bindValue(':lot_id', (int) $record['lot_id'], PDO::PARAM_INT);
    $query->execute();
    return (float) $query->fetchColumn();
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Không kết nối được cơ sở dữ liệu.');
        }
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new DomainException('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $userId = (int) currentUser()['id'];
        $pdo->beginTransaction();

        if ($action === 'create') {
            if (!$canCreate) {
                throw new DomainException('Bạn không có quyền ghi nhận hàng lỗi/trả về.');
            }
            $sourceType = is_string($_POST['source_type'] ?? null) ? $_POST['source_type'] : '';
            $allowedSources = ['SUPPLIER_RETURN', 'CUSTOMER_RETURN', 'WAREHOUSE_DEFECTIVE'];
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000000]]);
            $lotValue = $_POST['lot_id'] ?? '';
            $lotId = $lotValue === '' ? null : filter_var($lotValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $warehouseValue = $_POST['warehouse_id'] ?? '';
            $warehouseId = $warehouseValue === '' ? null : filter_var($warehouseValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $locationValue = $_POST['location_id'] ?? '';
            $locationId = $locationValue === '' ? null : filter_var($locationValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $reference = trim(is_string($_POST['reference_doc'] ?? null) ? $_POST['reference_doc'] : '');
            $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
            $notes = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');
            if (
                !in_array($sourceType, $allowedSources, true) || $productId === false || $quantity === false
                || $lotId === false || $warehouseId === false || $locationId === false
                || mb_strlen($reference, 'UTF-8') > 50 || $reason === '' || mb_strlen($reason, 'UTF-8') > 2000
                || mb_strlen($notes, 'UTF-8') > 2000
            ) {
                throw new DomainException('Thông tin ghi nhận hàng lỗi/trả về không hợp lệ.');
            }
            if (($warehouseId === null) !== ($locationId === null)) {
                throw new DomainException('Kho và vị trí phải được chọn cùng nhau.');
            }

            if ($staffWarehouse !== null) {
                if ($warehouseId === null) {
                    throw new DomainException('Vui lòng chọn kho và vị trí phụ trách.');
                }

                assertWarehouseAccess((int) $warehouseId);
            }
            if ($sourceType === 'WAREHOUSE_DEFECTIVE' && ($warehouseId === null || $locationId === null)) {
                throw new DomainException('Hàng lỗi tại kho cần ghi rõ kho và vị trí nguồn.');
            }
            $productQuery = $pdo->prepare('SELECT id FROM products WHERE id = :id');
            $productQuery->execute(['id' => $productId]);
            if (!$productQuery->fetchColumn()) {
                throw new DomainException('Mã hàng không tồn tại.');
            }
            if ($lotId !== null) {
                $lotQuery = $pdo->prepare('SELECT id FROM product_lots WHERE id = :lot_id AND product_id = :product_id');
                $lotQuery->execute(['lot_id' => $lotId, 'product_id' => $productId]);
                if (!$lotQuery->fetchColumn()) {
                    throw new DomainException('Lô hàng không khớp với sản phẩm đã chọn.');
                }
            }
            if ($warehouseId !== null) {
                $locationQuery = $pdo->prepare('SELECT id FROM warehouse_locations WHERE id = :location_id AND warehouse_id = :warehouse_id');
                $locationQuery->execute(['location_id' => $locationId, 'warehouse_id' => $warehouseId]);
                if (!$locationQuery->fetchColumn()) {
                    throw new DomainException('Vị trí không thuộc kho đã chọn.');
                }
            }
            $code = generateDocCode('HL');
            $pdo->prepare(
                "INSERT INTO defective_returns
                    (record_code, source_type, reference_doc, product_id, lot_id,
                     source_warehouse_id, source_location_id, quantity, disposition,
                     status, reason, notes, created_by)
                 VALUES (:code, :source_type, :reference_doc, :product_id, :lot_id,
                         :warehouse_id, :location_id, :quantity, 'PENDING_QC',
                         'OPEN', :reason, :notes, :created_by)"
            )->execute([
                        'code' => $code,
                        'source_type' => $sourceType,
                        'reference_doc' => $reference !== '' ? $reference : null,
                        'product_id' => $productId,
                        'lot_id' => $lotId,
                        'warehouse_id' => $warehouseId,
                        'location_id' => $locationId,
                        'quantity' => $quantity,
                        'reason' => $reason,
                        'notes' => $notes !== '' ? $notes : null,
                        'created_by' => $userId,
                    ]);
            $recordId = (int) $pdo->lastInsertId();
            logStatusHistory($pdo, 'DEFECTIVE_RETURN', $code, null, 'OPEN', 'Kho');
            logAudit($pdo, 'CREATE', 'DEFECTIVE_RETURN', (string) $recordId, ['code' => $code, 'quantity' => $quantity]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã ghi nhận ' . $code . ' chờ QA/QC. Đây là bản ghi theo dõi, không làm thay đổi tồn kho.';
        } elseif ($action === 'qc') {
            if (!hasRole(ROLE_QC)) {
                throw new DomainException('Chỉ QA/QC mới được ghi nhận kết quả kiểm định.');
            }
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $passed = filter_var($_POST['passed_quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000000]]);
            $rejected = filter_var($_POST['rejected_quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000000]]);
            $disposition = is_string($_POST['disposition'] ?? null) ? $_POST['disposition'] : '';
            $defectReason = trim(is_string($_POST['defect_reason'] ?? null) ? $_POST['defect_reason'] : '');
            if (
                $recordId === false || $passed === false || $rejected === false
                || !array_key_exists($disposition, $dispositions) || $disposition === 'MULTIPLE'
                || mb_strlen($defectReason, 'UTF-8') > 2000
            ) {
                throw new DomainException('Thông tin kết quả QA/QC không hợp lệ.');
            }
            $recordQuery = $pdo->prepare('SELECT * FROM defective_returns WHERE id = :id FOR UPDATE');
            $recordQuery->execute(['id' => $recordId]);
            $record = $recordQuery->fetch();
            if ($record === false || $record['status'] !== 'OPEN' || $record['disposition'] !== 'PENDING_QC') {
                throw new DomainException('Chỉ bản ghi đang chờ QC mới được kiểm định.');
            }
            if ($passed + $rejected !== (int) $record['quantity'] || ($rejected > 0 && $defectReason === '')) {
                throw new DomainException('Tổng lượng đạt và không đạt phải bằng lượng ghi nhận; cần nêu lý do nếu có hàng không đạt.');
            }
            $result = $rejected === 0 ? 'PASSED' : ($passed === 0 ? 'REJECTED' : 'PARTIAL');
            $qcCode = generateDocCode('QC');
            $pdo->prepare(
                "INSERT INTO qc_inspections
                    (qc_code, inspection_type, reference_code, inspector_id, inspection_date,
                     result, passed_quantity, rejected_quantity, defect_reason, notes, approval_status)
                 VALUES (:qc_code, 'CUSTOMER_RETURN', :reference_code, :inspector_id, NOW(),
                         :result, :passed, :rejected, :defect_reason, :notes, 'APPROVED')"
            )->execute([
                        'qc_code' => $qcCode,
                        'reference_code' => $record['record_code'],
                        'inspector_id' => $userId,
                        'result' => $result,
                        'passed' => $passed,
                        'rejected' => $rejected,
                        'defect_reason' => $defectReason !== '' ? $defectReason : null,
                        'notes' => 'Kiểm định hàng lỗi/trả về ' . $record['record_code'],
                    ]);
            $inspectionId = (int) $pdo->lastInsertId();
            $pdo->prepare(
                "UPDATE defective_returns
                 SET qc_inspection_id = :qc_id, disposition = :disposition, status = 'QC_DONE'
                 WHERE id = :id AND status = 'OPEN'"
            )->execute(['qc_id' => $inspectionId, 'disposition' => $disposition, 'id' => $recordId]);
            logStatusHistory($pdo, 'DEFECTIVE_RETURN', $record['record_code'], 'OPEN', 'QC_DONE', 'QA/QC');
            logAudit($pdo, 'QC_INSPECT', 'DEFECTIVE_RETURN', (string) $recordId, ['qc_code' => $qcCode, 'result' => $result, 'disposition' => $disposition]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã lưu biên bản ' . $qcCode . ' và kết quả phân loại. Không có giao dịch tồn kho nào được thực hiện.';
        } elseif ($action === 'create_return_receipt') {
            if (!$canManage && !hasRole(ROLE_STAFF)) {
                throw new DomainException('Chỉ Nhân viên kho, Quản lý kho hoặc Ban Giám đốc được lập phiếu nhập hàng trả lại.');
            }
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $warehouseId = filter_var($_POST['warehouse_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = wmsParseQuantity($_POST['quantity'] ?? null);
            if ($recordId === false || $warehouseId === false || $locationId === false || $quantity === null) {
                throw new DomainException('Thông tin phiếu nhập hàng trả lại không hợp lệ.');
            }
            $recordQuery = $pdo->prepare(
                "SELECT d.*, q.result AS qc_result, q.approval_status, q.passed_quantity
                 FROM defective_returns d
                 JOIN qc_inspections q ON q.id = d.qc_inspection_id
                 WHERE d.id = :id FOR UPDATE"
            );
            $recordQuery->execute(['id' => $recordId]);
            $record = $recordQuery->fetch();
            if (
                $record === false || $record['status'] !== 'QC_DONE'
                || $record['source_type'] !== 'CUSTOMER_RETURN'
                || !in_array($record['qc_result'], ['PASSED', 'PARTIAL'], true)
                || $record['approval_status'] !== 'APPROVED'
                || $record['lot_id'] === null
                || (float) $record['passed_quantity'] <= 0
            ) {
                throw new DomainException('Chỉ hàng khách trả có lô xác định và kết quả QC đạt mới được lập phiếu tái nhập.');
            }
            $assertDefectiveRecordAccess($pdo, (int) $recordId);
            assertWarehouseAccess((int) $warehouseId);
            $warehouseQuery = $pdo->prepare(
                "SELECT id FROM warehouses
                 WHERE id = :id AND type = 'FINISHED_GOODS' AND status = 'ACTIVE' AND is_audit_locked = 0 FOR UPDATE"
            );
            $warehouseQuery->execute(['id' => $warehouseId]);
            if (!$warehouseQuery->fetchColumn()) {
                throw new DomainException('Kho thành phẩm không hoạt động hoặc đang khóa kiểm kê.');
            }
            $locationQuery = $pdo->prepare(
                'SELECT id FROM warehouse_locations WHERE id = :id AND warehouse_id = :warehouse_id AND status = 1 FOR UPDATE'
            );
            $locationQuery->execute(['id' => $locationId, 'warehouse_id' => $warehouseId]);
            if (!$locationQuery->fetchColumn()) {
                throw new DomainException('Vị trí không thuộc kho thành phẩm đã chọn hoặc đang ngừng sử dụng.');
            }
            $productQuery = $pdo->prepare(
                "SELECT p.id, p.type, l.qc_status, l.unit_cost
                 FROM products p JOIN product_lots l ON l.product_id = p.id
                 WHERE p.id = :product_id AND l.id = :lot_id AND p.type = 'FINISHED_GOODS'
                   AND p.status = 'ACTIVE' AND l.qc_status = 'PASSED' FOR UPDATE"
            );
            $productQuery->execute(['product_id' => $record['product_id'], 'lot_id' => $record['lot_id']]);
            $product = $productQuery->fetch();
            if ($product === false) {
                throw new DomainException('Chỉ được tái nhập thành phẩm có lô gốc đạt QC.');
            }
            $usedQuery = $pdo->prepare(
                "SELECT COALESCE(SUM(ri.quantity), 0)
                 FROM stock_receipts r
                 JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
                 JOIN warehouses rw ON rw.id = r.warehouse_id
                 WHERE r.receipt_type = 'DEFECTIVE_RETURN' AND rw.type = 'FINISHED_GOODS'
                   AND r.reference_doc = :record_code
                   AND r.qc_inspection_id = :qc_id AND r.status IN ('PENDING', 'RECEIVED')"
            );
            $usedQuery->execute(['record_code' => $record['record_code'], 'qc_id' => $record['qc_inspection_id']]);
            if ((float) $usedQuery->fetchColumn() + $quantity > (float) $record['passed_quantity'] + 0.0005) {
                throw new DomainException('Tổng phiếu tái nhập vượt số lượng thành phẩm đã được QC đánh giá đạt.');
            }
            $allocatedQuery = $pdo->prepare(
                'SELECT COALESCE(SUM(quantity), 0)
                 FROM defective_return_dispositions WHERE defective_return_id = :id'
            );
            $allocatedQuery->execute(['id' => $recordId]);
            if (
                (float) $allocatedQuery->fetchColumn()
                + sumPendingDefectiveDispositionQuantity($pdo, (int) $recordId)
                + $quantity > (float) $record['quantity'] + 0.0005
            ) {
                throw new DomainException('Phiếu tái nhập cộng các chứng từ khác đang xử lý vượt tổng lượng hồ sơ.');
            }
            $receiptCode = generateDocCode('PN-TH');
            $pdo->prepare(
                "INSERT INTO stock_receipts
                    (receipt_code, receipt_type, reference_doc, qc_inspection_id, warehouse_id,
                     created_by, status, notes)
                 VALUES (:code, 'DEFECTIVE_RETURN', :reference_doc, :qc_id, :warehouse_id,
                         :created_by, 'PENDING', :notes)"
            )->execute([
                        'code' => $receiptCode,
                        'reference_doc' => $record['record_code'],
                        'qc_id' => $record['qc_inspection_id'],
                        'warehouse_id' => $warehouseId,
                        'created_by' => $userId,
                        'notes' => 'Tái nhập hàng khách trả; giữ nguyên lô gốc ' . $record['lot_id'] . '.',
                    ]);
            $receiptId = (int) $pdo->lastInsertId();
            $pdo->prepare(
                'INSERT INTO stock_receipt_items
                    (stock_receipt_id, product_id, lot_id, location_id, quantity, unit_price)
                 VALUES (:receipt_id, :product_id, :lot_id, :location_id, :quantity, :unit_price)'
            )->execute([
                        'receipt_id' => $receiptId,
                        'product_id' => $record['product_id'],
                        'lot_id' => $record['lot_id'],
                        'location_id' => $locationId,
                        'quantity' => $quantity,
                        'unit_price' => $product['unit_cost'],
                    ]);
            logStatusHistory($pdo, 'STOCK_RECEIPT', $receiptCode, null, 'PENDING', 'Kho');
            logAudit($pdo, 'CREATE_RETURN_RECEIPT', 'DEFECTIVE_RETURN', (string) $recordId, [
                'receipt_code' => $receiptCode,
                'quantity' => $quantity,
            ]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã tạo phiếu nhập ' . $receiptCode . ' chờ Quản lý kho duyệt; tồn chưa thay đổi.';
        } elseif ($action === 'create_quarantine_receipt') {
            if (!$canManage && !hasRole(ROLE_STAFF)) {
                throw new DomainException('Chỉ Nhân viên kho hoặc Quản lý kho được lập phiếu nhập hàng lỗi về kho cách ly.');
            }
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $warehouseId = filter_var($_POST['warehouse_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $locationId = filter_var($_POST['location_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = wmsParseQuantity($_POST['quantity'] ?? null);
            if ($recordId === false || $warehouseId === false || $locationId === false || $quantity === null) {
                throw new DomainException('Thông tin phiếu nhập kho cách ly không hợp lệ.');
            }
            $recordQuery = $pdo->prepare(
                "SELECT d.*, q.result AS qc_result, q.approval_status, q.rejected_quantity
                 FROM defective_returns d
                 JOIN qc_inspections q ON q.id = d.qc_inspection_id
                 WHERE d.id = :id FOR UPDATE"
            );
            $recordQuery->execute(['id' => $recordId]);
            $record = $recordQuery->fetch();
            if (
                $record === false || $record['status'] !== 'QC_DONE'
                || $record['source_type'] !== 'CUSTOMER_RETURN'
                || !in_array($record['qc_result'], ['REJECTED', 'PARTIAL'], true)
                || $record['approval_status'] !== 'APPROVED'
                || $record['lot_id'] === null
                || (float) $record['rejected_quantity'] <= 0
            ) {
                throw new DomainException('Chỉ hàng khách trả có lô xác định và phần QC không đạt mới được nhập kho cách ly.');
            }
            $assertDefectiveRecordAccess($pdo, (int) $recordId);
            assertWarehouseAccess((int) $warehouseId);
            $warehouseQuery = $pdo->prepare(
                "SELECT id FROM warehouses
                 WHERE id = :id AND type = 'DEFECTIVE_RETURN' AND status = 'ACTIVE' AND is_audit_locked = 0 FOR UPDATE"
            );
            $warehouseQuery->execute(['id' => $warehouseId]);
            if (!$warehouseQuery->fetchColumn()) {
                throw new DomainException('Kho cách ly không hoạt động hoặc đang khóa kiểm kê.');
            }
            $locationQuery = $pdo->prepare(
                'SELECT id FROM warehouse_locations WHERE id = :id AND warehouse_id = :warehouse_id AND status = 1 FOR UPDATE'
            );
            $locationQuery->execute(['id' => $locationId, 'warehouse_id' => $warehouseId]);
            if (!$locationQuery->fetchColumn()) {
                throw new DomainException('Vị trí không thuộc kho cách ly hoặc đang ngừng sử dụng.');
            }
            $lotQuery = $pdo->prepare('SELECT unit_cost FROM product_lots WHERE id = :lot_id AND product_id = :product_id FOR UPDATE');
            $lotQuery->execute(['lot_id' => $record['lot_id'], 'product_id' => $record['product_id']]);
            $unitCost = $lotQuery->fetchColumn();
            if ($unitCost === false) {
                throw new DomainException('Không tìm thấy lô hàng khớp với hồ sơ hàng trả về.');
            }
            $usedQuarantineQuery = $pdo->prepare(
                "SELECT COALESCE(SUM(ri.quantity), 0)
                 FROM stock_receipts r
                 JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
                 JOIN warehouses rw ON rw.id = r.warehouse_id
                 WHERE r.receipt_type = 'DEFECTIVE_RETURN' AND rw.type = 'DEFECTIVE_RETURN'
                   AND r.reference_doc = :record_code
                   AND r.qc_inspection_id = :qc_id AND r.status IN ('PENDING', 'RECEIVED')"
            );
            $usedQuarantineQuery->execute(['record_code' => $record['record_code'], 'qc_id' => $record['qc_inspection_id']]);
            if ((float) $usedQuarantineQuery->fetchColumn() + $quantity > (float) $record['rejected_quantity'] + 0.0005) {
                throw new DomainException('Tổng phiếu nhập kho cách ly vượt số lượng QC không đạt.');
            }
            $receiptCode = generateDocCode('PN-CL');
            $pdo->prepare(
                "INSERT INTO stock_receipts
                    (receipt_code, receipt_type, reference_doc, qc_inspection_id, warehouse_id,
                     created_by, status, notes)
                 VALUES (:code, 'DEFECTIVE_RETURN', :reference_doc, :qc_id, :warehouse_id,
                         :created_by, 'PENDING', :notes)"
            )->execute([
                        'code' => $receiptCode,
                        'reference_doc' => $record['record_code'],
                        'qc_id' => $record['qc_inspection_id'],
                        'warehouse_id' => $warehouseId,
                        'created_by' => $userId,
                        'notes' => 'Nhập hàng khách trả không đạt QC vào kho cách ly (lô ' . $record['lot_id'] . ').',
                    ]);
            $receiptId = (int) $pdo->lastInsertId();
            $pdo->prepare(
                'INSERT INTO stock_receipt_items
                    (stock_receipt_id, product_id, lot_id, location_id, quantity, unit_price)
                 VALUES (:receipt_id, :product_id, :lot_id, :location_id, :quantity, :unit_price)'
            )->execute([
                        'receipt_id' => $receiptId,
                        'product_id' => $record['product_id'],
                        'lot_id' => $record['lot_id'],
                        'location_id' => $locationId,
                        'quantity' => $quantity,
                        'unit_price' => $unitCost,
                    ]);
            logStatusHistory($pdo, 'STOCK_RECEIPT', $receiptCode, null, 'PENDING', 'Kho');
            logAudit($pdo, 'CREATE_QUARANTINE_RECEIPT', 'DEFECTIVE_RETURN', (string) $recordId, [
                'receipt_code' => $receiptCode,
                'quantity' => $quantity,
            ]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã tạo phiếu nhập kho cách ly ' . $receiptCode . ' chờ Quản lý kho duyệt tại Nhập thành phẩm.';
        } elseif ($action === 'create_defective_issue') {
            if (!$canManage && !hasRole(ROLE_STAFF)) {
                throw new DomainException('Chỉ Nhân viên kho, Quản lý kho hoặc Ban Giám đốc được lập phiếu xuất xử lý hàng lỗi.');
            }
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $inventoryId = filter_var($_POST['inventory_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $disposition = is_string($_POST['disposition'] ?? null) ? $_POST['disposition'] : '';
            $quantity = wmsParseQuantity($_POST['quantity'] ?? null);
            if (
                $recordId === false || $inventoryId === false || $quantity === null
                || !in_array($disposition, ['RETURN_TO_SUPPLIER', 'REWORK_WORKSHOP', 'DISPOSED'], true)
            ) {
                throw new DomainException('Thông tin phiếu xuất xử lý hàng lỗi không hợp lệ.');
            }
            $recordQuery = $pdo->prepare(
                "SELECT d.*, p.type AS product_type
                 FROM defective_returns d JOIN products p ON p.id = d.product_id
                 WHERE d.id = :id FOR UPDATE"
            );
            $recordQuery->execute(['id' => $recordId]);
            $record = $recordQuery->fetch();
            if ($record === false || $record['status'] !== 'QC_DONE' || $record['lot_id'] === null) {
                throw new DomainException('Chỉ hồ sơ đã qua QC và có lô xác định mới được lập phiếu xuất.');
            }
            $assertDefectiveRecordAccess($pdo, (int) $recordId);
            if (
                $disposition === 'RETURN_TO_SUPPLIER'
                && ($record['source_type'] !== 'SUPPLIER_RETURN' || $record['product_type'] !== 'RAW_MATERIAL')
            ) {
                throw new DomainException('Chỉ nguyên liệu trả nhà cung cấp mới dùng phương án trả NCC.');
            }
            $stockQuery = $pdo->prepare(
                'SELECT i.id, i.warehouse_id, i.location_id, i.product_id, i.lot_id, i.quantity, i.reserved_quantity,
                        w.type AS warehouse_type, w.status AS warehouse_status, w.is_audit_locked,
                        wl.status AS location_status
                 FROM inventory i
                 JOIN warehouses w ON w.id = i.warehouse_id
                 JOIN warehouse_locations wl ON wl.id = i.location_id
                 WHERE i.id = :id FOR UPDATE'
            );
            $stockQuery->execute(['id' => $inventoryId]);
            $stock = $stockQuery->fetch();
            if (
                $stock === false || (int) $stock['product_id'] !== (int) $record['product_id']
                || (int) $stock['lot_id'] !== (int) $record['lot_id']
                || $stock['warehouse_status'] !== 'ACTIVE' || (int) $stock['is_audit_locked'] === 1
                || !in_array($stock['warehouse_type'], [$record['product_type'], 'DEFECTIVE_RETURN'], true)
                || ($record['source_type'] === 'CUSTOMER_RETURN' && $stock['warehouse_type'] !== 'DEFECTIVE_RETURN')
                || (int) $stock['location_status'] !== 1
                || (float) $stock['quantity'] - (float) $stock['reserved_quantity'] + 0.0005 < $quantity
            ) {
                throw new DomainException('Tồn khả dụng không khớp sản phẩm/lô hồ sơ hoặc kho đang khóa kiểm kê.');
            }
            assertWarehouseAccess((int) $stock['warehouse_id']);
            if ($stock['warehouse_type'] === 'DEFECTIVE_RETURN') {
                // Issuing from KHL-01 is the final disposition of goods already moved/received into quarantine;
                // do not count MOVE_TO_DEFECTIVE staging rows against final issue capacity.
                $finalUsedQuery = $pdo->prepare(
                    "SELECT COALESCE(SUM(quantity), 0)
                     FROM defective_return_dispositions
                     WHERE defective_return_id = :id
                       AND disposition <> 'MOVE_TO_DEFECTIVE'"
                );
                $finalUsedQuery->execute(['id' => $recordId]);
                $pendingIssuesQuery = $pdo->prepare(
                    "SELECT COALESCE(SUM(ii.requested_quantity), 0)
                     FROM stock_issues i
                     JOIN stock_issue_items ii ON ii.stock_issue_id = i.id
                     WHERE i.defective_return_id = :id
                       AND i.status IN ('WAITING_APPROVAL', 'APPROVED')"
                );
                $pendingIssuesQuery->execute(['id' => $recordId]);
                $pendingRestockQuery = $pdo->prepare(
                    "SELECT COALESCE(SUM(ri.quantity), 0)
                     FROM stock_receipts r
                     JOIN stock_receipt_items ri ON ri.stock_receipt_id = r.id
                     JOIN warehouses rw ON rw.id = r.warehouse_id
                     WHERE r.receipt_type = 'DEFECTIVE_RETURN'
                       AND rw.type = 'FINISHED_GOODS'
                       AND r.reference_doc = :record_code
                       AND r.status = 'PENDING'"
                );
                $pendingRestockQuery->execute(['record_code' => $record['record_code']]);
                if (
                    (float) $finalUsedQuery->fetchColumn()
                    + (float) $pendingIssuesQuery->fetchColumn()
                    + (float) $pendingRestockQuery->fetchColumn()
                    + $quantity
                    > (float) $record['quantity'] + 0.0005
                ) {
                    throw new DomainException('Tổng phiếu xuất xử lý vượt số lượng hồ sơ.');
                }
            } else {
                $usedQuery = $pdo->prepare(
                    'SELECT COALESCE(SUM(quantity), 0)
                     FROM defective_return_dispositions WHERE defective_return_id = :id'
                );
                $usedQuery->execute(['id' => $recordId]);
                if (
                    (float) $usedQuery->fetchColumn()
                    + sumPendingDefectiveDispositionQuantity($pdo, (int) $recordId)
                    + $quantity
                    > (float) $record['quantity'] + 0.0005
                ) {
                    throw new DomainException('Tổng phiếu xử lý đang chờ hoặc đã hoàn tất vượt số lượng hồ sơ.');
                }
            }

            $issueCode = generateDocCode('PX-HL');
            $issueType = $disposition === 'REWORK_WORKSHOP' ? 'TO_WORKSHOP' : 'DISPOSAL';
            $pdo->prepare(
                "INSERT INTO stock_issues
                    (issue_code, issue_type, reference_doc, warehouse_id, created_by,
                     defective_return_id, defective_disposition, status, notes)
                 VALUES (:code, :type, :reference_doc, :warehouse_id, :created_by,
                         :return_id, :disposition, 'WAITING_APPROVAL', :notes)"
            )->execute([
                        'code' => $issueCode,
                        'type' => $issueType,
                        'reference_doc' => $record['record_code'],
                        'warehouse_id' => $stock['warehouse_id'],
                        'created_by' => $userId,
                        'return_id' => $recordId,
                        'disposition' => $disposition,
                        'notes' => 'Phiếu xử lý hồ sơ ' . $record['record_code'] . '; chờ Quản lý kho duyệt.',
                    ]);
            $issueId = (int) $pdo->lastInsertId();
            $pdo->prepare(
                'INSERT INTO stock_issue_items
                    (stock_issue_id, product_id, lot_id, location_id, requested_quantity, actual_quantity)
                 VALUES (:issue_id, :product_id, :lot_id, :location_id, :quantity, 0)'
            )->execute([
                        'issue_id' => $issueId,
                        'product_id' => $record['product_id'],
                        'lot_id' => $record['lot_id'],
                        'location_id' => $stock['location_id'],
                        'quantity' => $quantity,
                    ]);
            logStatusHistory($pdo, 'STOCK_ISSUE', $issueCode, null, 'WAITING_APPROVAL', 'Kho');
            logAudit($pdo, 'CREATE_DEFECTIVE_ISSUE', 'DEFECTIVE_RETURN', (string) $recordId, [
                'issue_code' => $issueCode,
                'disposition' => $disposition,
                'quantity' => $quantity,
            ]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã lập phiếu xuất ' . $issueCode . ' chờ Quản lý kho duyệt; tồn chưa thay đổi.';
        } elseif ($action === 'allocate') {
            if (!$canManage && !hasRole(ROLE_STAFF)) {
                throw new DomainException('Chỉ Nhân viên kho, Quản lý kho hoặc Ban Giám đốc được liên kết chứng từ xử lý.');
            }
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $disposition = is_string($_POST['disposition'] ?? null) ? $_POST['disposition'] : '';
            $documentType = is_string($_POST['document_type'] ?? null) ? $_POST['document_type'] : '';
            $documentCode = trim(is_string($_POST['document_code'] ?? null) ? $_POST['document_code'] : '');
            $quantity = wmsParseQuantity($_POST['quantity'] ?? null);
            if (
                $recordId === false || !isset($dispositions[$disposition]) || $disposition === 'MULTIPLE'
                || !in_array($documentType, $documentTypes, true) || $documentCode === ''
                || mb_strlen($documentCode, 'UTF-8') > 50 || $quantity === null
            ) {
                throw new DomainException('Thông tin phân bổ hoặc chứng từ xử lý không hợp lệ.');
            }
            $recordQuery = $pdo->prepare('SELECT * FROM defective_returns WHERE id = :id FOR UPDATE');
            $recordQuery->execute(['id' => $recordId]);
            $record = $recordQuery->fetch();
            if ($record === false || $record['status'] !== 'QC_DONE') {
                throw new DomainException('Chỉ hồ sơ đã qua QA/QC mới được phân bổ phương án xử lý.');
            }

            $assertDefectiveRecordAccess($pdo, (int) $recordId);

            if ($staffWarehouse !== null) {
                if ($documentType === 'RECEIPT') {
                    $scopeQuery = $pdo->prepare(
                        'SELECT id FROM stock_receipts
             WHERE receipt_code = ?
               AND warehouse_id = ?'
                    );

                    $scopeQuery->execute([
                        $documentCode,
                        $staffWarehouse
                    ]);

                } elseif ($documentType === 'ISSUE') {
                    $scopeQuery = $pdo->prepare(
                        'SELECT id FROM stock_issues
             WHERE issue_code = ?
               AND warehouse_id = ?'
                    );

                    $scopeQuery->execute([
                        $documentCode,
                        $staffWarehouse
                    ]);

                } else {
                    $scopeQuery = $pdo->prepare(
                        'SELECT id FROM stock_transfers
             WHERE transfer_code = ?
               AND (
                   from_warehouse_id = ?
                   OR to_warehouse_id = ?
               )'
                    );

                    $scopeQuery->execute([
                        $documentCode,
                        $staffWarehouse,
                        $staffWarehouse
                    ]);
                }

                if (!$scopeQuery->fetchColumn()) {
                    throw new DomainException(
                        'Chứng từ không thuộc phạm vi kho phụ trách.'
                    );
                }
            }

            $documentQuantity = $findCompletedDocumentQuantity(
                $pdo,
                $record,
                $disposition,
                $documentType,
                $documentCode
            );
            if ($documentQuantity <= 0) {
                throw new DomainException('Không tìm thấy chứng từ đã hoàn tất khớp mã hồ sơ, mặt hàng, lô và phương án xử lý.');
            }
            $alreadyLinkedQuery = $pdo->prepare(
                'SELECT COALESCE(SUM(quantity), 0)
                 FROM defective_return_dispositions
                 WHERE document_type = :document_type AND document_code = :document_code'
            );
            $alreadyLinkedQuery->execute(['document_type' => $documentType, 'document_code' => $documentCode]);
            if ((float) $alreadyLinkedQuery->fetchColumn() + $quantity > $documentQuantity + 0.0005) {
                throw new DomainException('Số lượng phân bổ vượt quá số lượng còn lại trên chứng từ đã hoàn tất.');
            }
            $allocatedQuery = $pdo->prepare(
                'SELECT COALESCE(SUM(quantity), 0)
                 FROM defective_return_dispositions WHERE defective_return_id = :id'
            );
            $allocatedQuery->execute(['id' => $recordId]);
            if ((float) $allocatedQuery->fetchColumn() + $quantity > (float) $record['quantity'] + 0.0005) {
                throw new DomainException('Tổng số lượng phân bổ vượt quá lượng hàng của hồ sơ.');
            }

            $pdo->prepare(
                'INSERT INTO defective_return_dispositions
                    (defective_return_id, disposition, quantity, document_type, document_code, created_by)
                 VALUES (:record_id, :disposition, :quantity, :document_type, :document_code, :created_by)'
            )->execute([
                        'record_id' => $recordId,
                        'disposition' => $disposition,
                        'quantity' => $quantity,
                        'document_type' => $documentType,
                        'document_code' => $documentCode,
                        'created_by' => $userId,
                    ]);
            $summaryQuery = $pdo->prepare(
                'SELECT COUNT(DISTINCT disposition), MIN(disposition)
                 FROM defective_return_dispositions WHERE defective_return_id = :id'
            );
            $summaryQuery->execute(['id' => $recordId]);
            [$dispositionCount, $singleDisposition] = $summaryQuery->fetch(PDO::FETCH_NUM);
            $summary = (int) $dispositionCount > 1 ? 'MULTIPLE' : $singleDisposition;
            $pdo->prepare("UPDATE defective_returns SET disposition = :disposition WHERE id = :id AND status = 'QC_DONE'")
                ->execute(['disposition' => $summary, 'id' => $recordId]);
            logAudit($pdo, 'ALLOCATE_DISPOSITION', 'DEFECTIVE_RETURN', (string) $recordId, [
                'disposition' => $disposition,
                'quantity' => $quantity,
                'document_type' => $documentType,
                'document_code' => $documentCode,
            ]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã liên kết ' . $quantity . ' đơn vị với chứng từ ' . $documentCode . '.';
        } elseif ($action === 'reject') {
            if (!$canManage && !hasRole(ROLE_QC)) {
                throw new DomainException('Chỉ QA/QC, Quản lý kho hoặc Ban Giám đốc được hủy bản ghi.');
            }
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $reason = trim(is_string($_POST['cancel_reason'] ?? null) ? $_POST['cancel_reason'] : '');
            if ($recordId === false || $reason === '' || mb_strlen($reason, 'UTF-8') > 500) {
                throw new DomainException('Mã bản ghi hoặc lý do hủy không hợp lệ.');
            }
            $recordQuery = $pdo->prepare('SELECT record_code, status FROM defective_returns WHERE id = :id FOR UPDATE');
            $recordQuery->execute(['id' => $recordId]);
            $record = $recordQuery->fetch();
            if ($record === false || !in_array($record['status'], ['OPEN', 'QC_DONE'], true)) {
                throw new DomainException('Chỉ bản ghi đang mở hoặc đã QC mới có thể hủy.');
            }

            $linkedDocuments = [
                [
                    "SELECT id FROM stock_transfers
                     WHERE defective_return_id = ?
                       AND status IN ('PENDING', 'IN_TRANSIT', 'COMPLETED')
                     LIMIT 1 FOR UPDATE",
                    $recordId,
                ],
                [
                    "SELECT id FROM stock_issues
                     WHERE defective_return_id = ?
                       AND status IN ('DRAFT', 'WAITING_APPROVAL', 'APPROVED', 'ISSUED')
                     LIMIT 1 FOR UPDATE",
                    $recordId,
                ],
                [
                    "SELECT id FROM stock_receipts
                     WHERE reference_doc = ?
                       AND receipt_type = 'DEFECTIVE_RETURN'
                       AND status IN ('PENDING', 'APPROVED', 'RECEIVED')
                     LIMIT 1 FOR UPDATE",
                    $record['record_code'],
                ],
                [
                    'SELECT id FROM defective_return_dispositions
                     WHERE defective_return_id = ?
                     LIMIT 1 FOR UPDATE',
                    $recordId,
                ],
            ];

            foreach ($linkedDocuments as $linkedDocument) {
                $linkedQuery = $pdo->prepare($linkedDocument[0]);
                $linkedQuery->execute([$linkedDocument[1]]);

                if ($linkedQuery->fetchColumn()) {
                    throw new DomainException(
                        'Không thể hủy hồ sơ vì đã có chứng từ đang xử lý hoặc đã hoàn tất. Hãy kiểm tra chứng từ liên quan.'
                    );
                }
            }

            $pdo->prepare("UPDATE defective_returns SET status = 'CANCELLED', notes = CONCAT(COALESCE(notes, ''), '\nHủy: ', :reason) WHERE id = :id")
                ->execute(['reason' => $reason, 'id' => $recordId]);
            logStatusHistory($pdo, 'DEFECTIVE_RETURN', $record['record_code'], $record['status'], 'CANCELLED', 'Kho', $reason);
            logAudit($pdo, 'REJECT', 'DEFECTIVE_RETURN', (string) $recordId, ['reason' => $reason]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã hủy bản ghi theo dõi; không thay đổi tồn kho.';
        } elseif ($action === 'complete') {
            if (!$canManage && !hasRole(ROLE_STAFF)) {
                throw new DomainException('Chỉ Nhân viên kho, Quản lý kho hoặc Ban Giám đốc được đóng bản ghi.');
            }
            $recordId = filter_var($_POST['record_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($recordId === false) {
                throw new DomainException('Mã bản ghi không hợp lệ.');
            }
            $recordQuery = $pdo->prepare('SELECT * FROM defective_returns WHERE id = :id FOR UPDATE');
            $recordQuery->execute(['id' => $recordId]);
            $record = $recordQuery->fetch();
            if ($record === false || $record['status'] !== 'QC_DONE' || $record['disposition'] === 'PENDING_QC') {
                throw new DomainException('Chỉ hồ sơ đã QC mới được đóng.');
            }
            $assertDefectiveRecordAccess($pdo, (int) $recordId);
            $allocationsQuery = $pdo->prepare(
                'SELECT disposition, quantity, document_type, document_code
                 FROM defective_return_dispositions
                 WHERE defective_return_id = :id
                 ORDER BY id FOR UPDATE'
            );
            $allocationsQuery->execute(['id' => $recordId]);
            $allocations = $allocationsQuery->fetchAll();
            $finalAllocated = 0.0;
            $movedAllocated = 0.0;
            $khlIssuedAllocated = 0.0;
            $issueWarehouseTypeQuery = $pdo->prepare(
                "SELECT w.type
                 FROM stock_issues i
                 JOIN warehouses w ON w.id = i.warehouse_id
                 WHERE i.issue_code = :document_code
                 LIMIT 1"
            );
            foreach ($allocations as $allocation) {
                $documentQuantity = $findCompletedDocumentQuantity(
                    $pdo,
                    $record,
                    $allocation['disposition'],
                    $allocation['document_type'],
                    $allocation['document_code']
                );
                if ($documentQuantity + 0.0005 < (float) $allocation['quantity']) {
                    throw new DomainException('Chứng từ ' . $allocation['document_code'] . ' không còn chứng minh đủ lượng đã phân bổ.');
                }
                $qty = (float) $allocation['quantity'];
                if ($allocation['disposition'] === 'MOVE_TO_DEFECTIVE') {
                    $movedAllocated += $qty;
                } else {
                    $finalAllocated += $qty;
                    if ($allocation['document_type'] === 'ISSUE') {
                        $issueWarehouseTypeQuery->execute(['document_code' => $allocation['document_code']]);
                        if ($issueWarehouseTypeQuery->fetchColumn() === 'DEFECTIVE_RETURN') {
                            $khlIssuedAllocated += $qty;
                        }
                    }
                }
            }
            $allocatedQuantity = $finalAllocated + max(0.0, $movedAllocated - $khlIssuedAllocated);
            if (abs($allocatedQuantity - (float) $record['quantity']) > 0.0005) {
                throw new DomainException('Chưa thể đóng: phải liên kết chứng từ đã hoàn tất cho toàn bộ số lượng '
                    . $record['quantity'] . '; hiện đã phân bổ ' . $allocatedQuantity . '.');
            }
            $pdo->prepare("UPDATE defective_returns SET status = 'COMPLETED', processed_by = :user_id, completed_at = NOW() WHERE id = :id AND status = 'QC_DONE'")
                ->execute(['user_id' => $userId, 'id' => $recordId]);
            logStatusHistory($pdo, 'DEFECTIVE_RETURN', $record['record_code'], 'QC_DONE', 'COMPLETED', 'Kho');
            logAudit($pdo, 'COMPLETE_TRACKING', 'DEFECTIVE_RETURN', (string) $recordId, ['disposition' => $record['disposition']]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã đóng hồ sơ sau khi đối chiếu đủ số lượng với các chứng từ kho đã hoàn tất.';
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
        error_log('Defective return workflow failed: ' . $e->getMessage());
        $flashType = 'danger';
        $flashText = 'Không thể cập nhật bản ghi hàng lỗi do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {
        setFlashMessage($flashType, $flashText);
        header('Location: ' . BASE_URL . '/pages/defective/');
        exit;
    }
}

$records = [];
$allocationsByRecord = [];
$products = [];
$lots = [];
$warehouses = [];
$locations = [];
$inventoryPositions = [];
$loadError = null;
if ($pdo instanceof PDO) {
    try {
        $recordSql = "
    SELECT d.id, d.record_code, d.source_type,
           d.reference_doc, d.product_id, d.lot_id,
           d.quantity, d.disposition,
           d.status, d.reason, d.notes, d.created_at,
           p.sku, p.name AS product_name,
           l.lot_number,
           w.code AS warehouse_code,
           wl.location_code,
           q.qc_code,
           q.passed_quantity,
           q.rejected_quantity,

           (
               (
                   SELECT COALESCE(SUM(dd.quantity), 0)
                   FROM defective_return_dispositions dd
                   WHERE dd.defective_return_id = d.id
                     AND dd.disposition <> 'MOVE_TO_DEFECTIVE'
               ) + GREATEST(
                   0,
                   (
                       SELECT COALESCE(SUM(dd2.quantity), 0)
                       FROM defective_return_dispositions dd2
                       WHERE dd2.defective_return_id = d.id
                         AND dd2.disposition = 'MOVE_TO_DEFECTIVE'
                   ) - (
                       SELECT COALESCE(SUM(dd3.quantity), 0)
                       FROM defective_return_dispositions dd3
                       JOIN stock_issues si3 ON si3.issue_code = dd3.document_code
                       JOIN warehouses w3 ON w3.id = si3.warehouse_id
                       WHERE dd3.defective_return_id = d.id
                         AND dd3.document_type = 'ISSUE'
                         AND dd3.disposition <> 'MOVE_TO_DEFECTIVE'
                         AND w3.type = 'DEFECTIVE_RETURN'
                   )
               )
           ) AS allocated_quantity,

           (
               SELECT COALESCE(SUM(ri.quantity), 0)
               FROM stock_receipts rr
               JOIN stock_receipt_items ri
                 ON ri.stock_receipt_id = rr.id
               JOIN warehouses rw
                 ON rw.id = rr.warehouse_id
               WHERE rr.receipt_type = 'DEFECTIVE_RETURN'
                 AND rw.type = 'FINISHED_GOODS'
                 AND rr.reference_doc = d.record_code
                 AND rr.qc_inspection_id = d.qc_inspection_id
                 AND rr.status IN ('PENDING', 'RECEIVED')
           ) AS restock_created_quantity,

           (
               SELECT COALESCE(SUM(ri.quantity), 0)
               FROM stock_receipts rr
               JOIN stock_receipt_items ri
                 ON ri.stock_receipt_id = rr.id
               JOIN warehouses rw
                 ON rw.id = rr.warehouse_id
               WHERE rr.receipt_type = 'DEFECTIVE_RETURN'
                 AND rw.type = 'DEFECTIVE_RETURN'
                 AND rr.reference_doc = d.record_code
                 AND rr.qc_inspection_id = d.qc_inspection_id
                 AND rr.status IN ('PENDING', 'RECEIVED')
           ) AS quarantine_created_quantity,

           cu.fullname AS creator,
           pu.fullname AS processor

    FROM defective_returns d
    JOIN products p ON p.id = d.product_id
    LEFT JOIN product_lots l ON l.id = d.lot_id
    LEFT JOIN warehouses w ON w.id = d.source_warehouse_id
    LEFT JOIN warehouse_locations wl ON wl.id = d.source_location_id
    LEFT JOIN qc_inspections q ON q.id = d.qc_inspection_id
    JOIN users cu ON cu.id = d.created_by
    LEFT JOIN users pu ON pu.id = d.processed_by
";

        if ($staffWarehouse !== null) {
            $recordSql .= ' WHERE ' . $defectiveScope;
        }

        $recordSql .= ' ORDER BY d.id DESC LIMIT 100';

        $recordQuery = $pdo->prepare($recordSql);
        $recordQuery->execute($defectiveParams);
        $records = $recordQuery->fetchAll();

        $allocationSql = "
    SELECT dd.defective_return_id,
           dd.disposition,
           dd.quantity,
           dd.document_type,
           dd.document_code
    FROM defective_return_dispositions dd
    JOIN defective_returns d
      ON d.id = dd.defective_return_id
";

        if ($staffWarehouse !== null) {
            $allocationSql .= ' WHERE ' . $defectiveScope;
        }

        $allocationSql .= ' ORDER BY dd.defective_return_id, dd.id';

        $allocationQuery = $pdo->prepare($allocationSql);
        $allocationQuery->execute($defectiveParams);
        $allocationRows = $allocationQuery->fetchAll();

        foreach ($allocationRows as $allocation) {
            $allocationsByRecord[
                (int) $allocation['defective_return_id']
            ][] = $allocation;
        }

        $products = $pdo->query(
            'SELECT id, sku, name FROM products ORDER BY sku'
        )->fetchAll();

        $lotSql = '
    SELECT l.id, l.product_id, l.lot_number
    FROM product_lots l
';

        $lotParams = [];

        if ($staffWarehouse !== null) {
            $lotSql .= '
        WHERE EXISTS (
            SELECT 1 FROM inventory i
            WHERE i.lot_id = l.id
              AND i.warehouse_id = :warehouse_id
        )
    ';

            $lotParams['warehouse_id'] = $staffWarehouse;
        }

        $lotSql .= ' ORDER BY l.id DESC';

        $lotQuery = $pdo->prepare($lotSql);
        $lotQuery->execute($lotParams);
        $lots = $lotQuery->fetchAll();

        $warehouseSql = "
    SELECT id, code, name, type
    FROM warehouses
    WHERE status = 'ACTIVE'
      AND is_audit_locked = 0
";

        $warehouseParams = [];

        if ($staffWarehouse !== null) {
            $warehouseSql .= ' AND id = :warehouse_id';
            $warehouseParams['warehouse_id'] = $staffWarehouse;
        }

        $warehouseSql .= ' ORDER BY code';

        $warehouseQuery = $pdo->prepare($warehouseSql);
        $warehouseQuery->execute($warehouseParams);
        $warehouses = $warehouseQuery->fetchAll();

        $locationSql = '
    SELECT id, warehouse_id, location_code
    FROM warehouse_locations
    WHERE 1 = 1
';

        $locationParams = [];

        if ($staffWarehouse !== null) {
            $locationSql .= ' AND warehouse_id = :warehouse_id';
            $locationParams['warehouse_id'] = $staffWarehouse;
        }

        $locationSql .= ' ORDER BY location_code';

        $locationQuery = $pdo->prepare($locationSql);
        $locationQuery->execute($locationParams);
        $locations = $locationQuery->fetchAll();

        $inventorySql = "
    SELECT i.id, i.warehouse_id, i.location_id,
           i.product_id, i.lot_id,
           i.quantity - i.reserved_quantity AS available,
           w.code AS warehouse_code,
           w.type AS warehouse_type,
           wl.location_code,
           l.lot_number,
           p.sku,
           p.name AS product_name,
           p.unit
    FROM inventory i
    JOIN warehouses w
      ON w.id = i.warehouse_id
     AND w.status = 'ACTIVE'
     AND w.is_audit_locked = 0
    JOIN warehouse_locations wl
      ON wl.id = i.location_id
     AND wl.status = 1
    JOIN products p ON p.id = i.product_id
    JOIN product_lots l ON l.id = i.lot_id
    WHERE i.quantity > i.reserved_quantity
";

        $inventoryParams = [];

        if ($staffWarehouse !== null) {
            $inventorySql .= ' AND i.warehouse_id = :warehouse_id';
            $inventoryParams['warehouse_id'] = $staffWarehouse;
        }

        $inventorySql .= ' ORDER BY w.code, p.sku, l.lot_number';

        $inventoryQuery = $pdo->prepare($inventorySql);
        $inventoryQuery->execute($inventoryParams);
        $inventoryPositions = $inventoryQuery->fetchAll();
    } catch (Throwable $e) {
        error_log('Defective return list failed: ' . $e->getMessage());
        $loadError = 'Không tải được dữ liệu hàng lỗi. Hãy kiểm tra schema.sql và migration WMS đã được áp dụng.';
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
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>Hàng lỗi & Trả về
            </h4>
            <p class="text-muted mb-0">Ghi nhận, kiểm định và đóng hồ sơ theo dõi hàng lỗi/trả về.</p>
        </div>
        <?php if ($canCreate): ?><a href="#create-defect" class="btn btn-primary"><i
                    class="fa-solid fa-plus me-1"></i>Ghi nhận</a><?php endif; ?>
    </div>
    <?php if ($flash): ?>
        <div class="alert alert-<?= wmsEsc($flash['type']) ?>"><?= wmsEsc($flash['message']) ?></div><?php endif; ?>
    <?php if ($loadError): ?>
        <div class="alert alert-danger"><?= wmsEsc($loadError) ?></div><?php endif; ?>
    <div class="alert alert-info">Sau khi hoàn tất giao dịch vật lý, liên kết chứng từ kho đã ghi sổ với hồ sơ này. Hệ
        thống đối chiếu mã hàng/lô, trạng thái và số lượng; chỉ đóng hồ sơ khi tổng lượng liên kết đủ bằng lượng đã ghi
        nhận.</div>
    <div class="table-responsive bg-white border rounded shadow-sm mb-4">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã hồ sơ</th>
                    <th>Nguồn / căn cứ</th>
                    <th>Sản phẩm / lô</th>
                    <th>SL</th>
                    <th>Kho / vị trí</th>
                    <th>QC</th>
                    <th>Phương án</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td class="fw-semibold"><?= wmsEsc($record['record_code']) ?>
                            <div class="small text-muted"><?= wmsEsc(formatDateTime($record['created_at'])) ?></div>
                        </td>
                        <td><?= wmsEsc($record['source_type']) ?>
                            <div class="small text-muted"><?= wmsEsc($record['reference_doc'] ?? '—') ?></div>
                        </td>
                        <td><?= wmsEsc($record['sku'] . ' · ' . $record['product_name']) ?>
                            <div class="small text-muted"><?= wmsEsc($record['lot_number'] ?? 'Chưa gắn lô') ?></div>
                        </td>
                        <td><?= (int) $record['quantity'] ?></td>
                        <td><?= wmsEsc($record['warehouse_code'] ?? '—') ?> / <?= wmsEsc($record['location_code'] ?? '—') ?>
                        </td>
                        <td><?= wmsEsc($record['qc_code'] ?? 'Chờ QC') ?></td>
                        <td><?= wmsEsc($dispositions[$record['disposition']] ?? $record['disposition']) ?></td>
                        <td><span
                                class="badge text-bg-<?= $record['status'] === 'COMPLETED' ? 'success' : ($record['status'] === 'OPEN' ? 'warning' : 'secondary') ?>"><?= wmsEsc($record['status']) ?></span>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($record['status'] === 'OPEN' && hasRole(ROLE_QC)): ?>
                                <details>
                                    <summary class="btn btn-sm btn-outline-primary">Kiểm định</summary>
                                    <form method="post" class="border rounded p-2 mt-1 bg-white">
                                        <?= csrfField() ?><input type="hidden" name="action" value="qc"><input type="hidden"
                                            name="record_id" value="<?= (int) $record['id'] ?>">
                                        <label class="form-label small">Số lượng đạt</label><input
                                            class="form-control form-control-sm mb-1" type="number" min="0"
                                            max="<?= (int) $record['quantity'] ?>" name="passed_quantity" value="0" required>
                                        <label class="form-label small">Số lượng không đạt</label><input
                                            class="form-control form-control-sm mb-1" type="number" min="0"
                                            max="<?= (int) $record['quantity'] ?>" name="rejected_quantity"
                                            value="<?= (int) $record['quantity'] ?>" required>
                                        <label class="form-label small">Phương án QC đề xuất</label><select
                                            class="form-select form-select-sm mb-1" name="disposition" required><?php foreach ($dispositions as $value => $label):
                                                if ($value === 'MULTIPLE')
                                                    continue; ?>
                                                <option value="<?= wmsEsc($value) ?>"><?= wmsEsc($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <label class="form-label small">Lý do / ghi nhận QC</label><textarea
                                            class="form-control form-control-sm mb-2" name="defect_reason" rows="2"
                                            maxlength="2000"></textarea>
                                        <button class="btn btn-sm btn-primary">Lưu kiểm định</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                            <?php if ($record['status'] === 'QC_DONE' && (hasRole(ROLE_MANAGER, ROLE_STAFF) || $canManage)): ?>
                                <?php $allocated = (float) $record['allocated_quantity']; ?>
                                <span class="small d-block mb-1">Phân bổ: <?= wmsEsc(number_format($allocated, 0, '.', '')) ?> /
                                    <?= (int) $record['quantity'] ?></span>
                                <?php
                                $passedQuantity = (float) ($record['passed_quantity'] ?? 0);
                                $restockCreatedQuantity = (float) $record['restock_created_quantity'];
                                $restockRemaining = max(0, $passedQuantity - $restockCreatedQuantity);
                                $rejectedQuantity = (float) ($record['rejected_quantity'] ?? 0);
                                $quarantineCreatedQuantity = (float) ($record['quarantine_created_quantity'] ?? 0);
                                $quarantineRemaining = max(0, $rejectedQuantity - $quarantineCreatedQuantity);
                                ?>
                                <?php if (
                                    $record['source_type'] === 'CUSTOMER_RETURN'
                                    && $restockRemaining > 0.0005
                                    && $record['lot_id'] !== null
                                    && (
                                        $staffWarehouse === null
                                        || (currentUser()['warehouse_type'] ?? '') === 'FINISHED_GOODS'
                                    )
                                ): ?>
                                    <details class="mb-1">
                                        <summary class="btn btn-sm btn-outline-success">Lập phiếu tái nhập</summary>
                                        <form method="post" class="border rounded p-2 mt-1 bg-white text-start">
                                            <?= csrfField() ?><input type="hidden" name="action"
                                                value="create_return_receipt"><input type="hidden" name="record_id"
                                                value="<?= (int) $record['id'] ?>">
                                            <label class="form-label small">Kho thành phẩm</label>
                                            <select class="form-select form-select-sm mb-1" name="warehouse_id" required>
                                                <option value="">-- Chọn kho --</option>
                                                <?php foreach ($warehouses as $warehouse):
                                                    if ($warehouse['type'] !== 'FINISHED_GOODS')
                                                        continue; ?>
                                                    <option value="<?= (int) $warehouse['id'] ?>">
                                                        <?= wmsEsc($warehouse['code'] . ' · ' . $warehouse['name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="form-label small">Vị trí nhập (chọn vị trí thuộc kho đã chọn)</label>
                                            <select class="form-select form-select-sm mb-1" name="location_id" required>
                                                <option value="">-- Chọn vị trí --</option>
                                                <?php foreach ($locations as $location): ?>
                                                    <option value="<?= (int) $location['id'] ?>">
                                                        <?= wmsEsc($location['location_code'] . ' · kho #' . $location['warehouse_id']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="form-label small">Số lượng (QC đạt còn tái nhập được:
                                                <?= wmsEsc(number_format($restockRemaining, 0, '.', '')) ?>)</label>
                                            <input class="form-control form-control-sm mb-2" type="number" name="quantity"
                                                min="1" max="<?= wmsEsc(number_format($restockRemaining, 0, '.', '')) ?>"
                                                step="1" required>
                                            <button class="btn btn-sm btn-success">Tạo phiếu chờ duyệt</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                                <?php if (
                                    $record['source_type'] === 'CUSTOMER_RETURN'
                                    && $quarantineRemaining > 0.0005
                                    && $record['lot_id'] !== null
                                    && (
                                        $staffWarehouse === null
                                        || (currentUser()['warehouse_type'] ?? '') === 'DEFECTIVE_RETURN'
                                    )
                                ): ?>
                                    <details class="mb-1">
                                        <summary class="btn btn-sm btn-outline-secondary">Nhập kho cách ly</summary>
                                        <form method="post" class="border rounded p-2 mt-1 bg-white text-start">
                                            <?= csrfField() ?><input type="hidden" name="action"
                                                value="create_quarantine_receipt"><input type="hidden" name="record_id"
                                                value="<?= (int) $record['id'] ?>">
                                            <label class="form-label small">Kho cách ly</label>
                                            <select class="form-select form-select-sm mb-1" name="warehouse_id" required>
                                                <?php foreach ($warehouses as $warehouse):
                                                    if ($warehouse['type'] !== 'DEFECTIVE_RETURN')
                                                        continue; ?>
                                                    <option value="<?= (int) $warehouse['id'] ?>">
                                                        <?= wmsEsc($warehouse['code'] . ' · ' . $warehouse['name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="form-label small">Vị trí kho cách ly</label>
                                            <select class="form-select form-select-sm mb-1" name="location_id" required>
                                                <option value="">-- Chọn vị trí --</option>
                                                <?php foreach ($locations as $location):
                                                    $isKhlLoc = false;
                                                    foreach ($warehouses as $wOpt) {
                                                        if ((int) $wOpt['id'] === (int) $location['warehouse_id'] && $wOpt['type'] === 'DEFECTIVE_RETURN') {
                                                            $isKhlLoc = true;
                                                            break;
                                                        }
                                                    }
                                                    if (!$isKhlLoc) continue; ?>
                                                    <option value="<?= (int) $location['id'] ?>">
                                                        <?= wmsEsc($location['location_code']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="form-label small">Số lượng lỗi cần nhập cách ly (tối đa:
                                                <?= wmsEsc(number_format($quarantineRemaining, 0, '.', '')) ?>)</label>
                                            <input class="form-control form-control-sm mb-2" type="number" name="quantity"
                                                min="1" max="<?= wmsEsc(number_format($quarantineRemaining, 0, '.', '')) ?>"
                                                step="1" required>
                                            <button class="btn btn-sm btn-secondary">Tạo phiếu nhập cách ly</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                                <?php
                                $matchingInventory = array_values(array_filter($inventoryPositions, static function (array $position) use ($record): bool {
                                    if (
                                        (int) $position['product_id'] !== (int) $record['product_id']
                                        || (int) $position['lot_id'] !== (int) $record['lot_id']
                                    ) {
                                        return false;
                                    }
                                    if ($record['source_type'] === 'CUSTOMER_RETURN') {
                                        return ($position['warehouse_type'] ?? '') === 'DEFECTIVE_RETURN';
                                    }
                                    return true;
                                }));
                                ?>
                                <?php if ($record['lot_id'] !== null && $matchingInventory !== []): ?>
                                    <details class="mb-1">
                                        <summary class="btn btn-sm btn-outline-warning">Lập phiếu xuất xử lý</summary>
                                        <form method="post" class="border rounded p-2 mt-1 bg-white text-start">
                                            <?= csrfField() ?><input type="hidden" name="action"
                                                value="create_defective_issue"><input type="hidden" name="record_id"
                                                value="<?= (int) $record['id'] ?>">
                                            <label class="form-label small">Phương án xử lý</label>
                                            <select class="form-select form-select-sm mb-1" name="disposition" required>
                                                <?php foreach (['RETURN_TO_SUPPLIER' => $dispositions['RETURN_TO_SUPPLIER'], 'REWORK_WORKSHOP' => $dispositions['REWORK_WORKSHOP'], 'DISPOSED' => $dispositions['DISPOSED']] as $value => $label): ?>
                                                    <?php if ($value === 'RETURN_TO_SUPPLIER' && $record['source_type'] !== 'SUPPLIER_RETURN')
                                                        continue; ?>
                                                    <option value="<?= wmsEsc($value) ?>"><?= wmsEsc($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="form-label small">Tồn nguồn · lô · vị trí</label>
                                            <select class="form-select form-select-sm mb-1" name="inventory_id" required>
                                                <option value="">-- Chọn tồn nguồn --</option>
                                                <?php foreach ($matchingInventory as $position): ?>
                                                    <option value="<?= (int) $position['id'] ?>">
                                                        <?= wmsEsc($position['warehouse_code'] . ' / ' . $position['location_code'] . ' · ' . $position['lot_number'] . ' · còn ' . $position['available'] . ' ' . $position['unit']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="form-label small">Số lượng</label>
                                            <input class="form-control form-control-sm mb-2" type="number" name="quantity"
                                                min="1" max="<?= (int) $record['quantity'] ?>" step="1" required>
                                            <button class="btn btn-sm btn-warning">Tạo phiếu chờ duyệt</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                                <?php if ($allocated + 0.0005 < (float) $record['quantity'] && $record['lot_id'] !== null): ?>
                                    <details class="mb-1">
                                        <summary class="btn btn-sm btn-outline-primary">Liên kết chứng từ</summary>
                                        <form method="post" class="border rounded p-2 mt-1 bg-white text-start">
                                            <?= csrfField() ?><input type="hidden" name="action" value="allocate"><input
                                                type="hidden" name="record_id" value="<?= (int) $record['id'] ?>">
                                            <label class="form-label small">Phương án xử lý</label>
                                            <select class="form-select form-select-sm mb-1" name="disposition" required>
                                                <?php foreach ($dispositions as $value => $label):
                                                    if (in_array($value, ['PENDING_QC', 'MULTIPLE'], true))
                                                        continue; ?>
                                                    <option value="<?= wmsEsc($value) ?>"><?= wmsEsc($label) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <label class="form-label small">Loại chứng từ đã hoàn tất</label>
                                            <select class="form-select form-select-sm mb-1" name="document_type" required>
                                                <option value="RECEIPT">Phiếu nhập hàng trả lại</option>
                                                <option value="ISSUE">Phiếu xuất trả NCC / bàn giao xưởng / hủy</option>
                                                <option value="TRANSFER">Điều chuyển đến kho cách ly</option>
                                            </select>
                                            <label class="form-label small">Mã chứng từ</label>
                                            <input class="form-control form-control-sm mb-1" name="document_code" maxlength="50"
                                                required>
                                            <label class="form-label small">Số lượng trên hồ sơ này</label>
                                            <input class="form-control form-control-sm mb-2" type="number" name="quantity"
                                                min="1" max="<?= max(0.001, (float) $record['quantity'] - $allocated) ?>"
                                                step="1" required>
                                            <button class="btn btn-sm btn-primary">Liên kết</button>
                                        </form>
                                    </details>
                                <?php elseif ($allocated + 0.0005 < (float) $record['quantity']): ?>
                                    <span class="small text-danger d-block">Chưa thể liên kết chứng từ tồn kho khi chưa xác định
                                        lô.</span>
                                <?php endif; ?>
                                <?php if ($allocated + 0.0005 >= (float) $record['quantity']): ?>
                                    <form method="post"
                                        onsubmit="return confirm('Đóng hồ sơ sau khi đối chiếu đủ số lượng chứng từ?');">
                                        <?= csrfField() ?><input type="hidden" name="action" value="complete"><input type="hidden"
                                            name="record_id" value="<?= (int) $record['id'] ?>">
                                        <button class="btn btn-sm btn-success">Đóng hồ sơ</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (in_array($record['status'], ['OPEN', 'QC_DONE'], true) && ($canManage || hasRole(ROLE_QC))): ?>
                                <form method="post" class="d-inline"
                                    onsubmit="const r=prompt('Lý do hủy:'); if(!r)return false; this.cancel_reason.value=r; return true;">
                                    <?= csrfField() ?><input type="hidden" name="action" value="reject"><input type="hidden"
                                        name="record_id" value="<?= (int) $record['id'] ?>"><input type="hidden"
                                        name="cancel_reason">
                                    <button class="btn btn-sm btn-outline-danger">Hủy</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php if (!empty($allocationsByRecord[(int) $record['id']])): ?>
                        <tr class="table-light">
                            <td colspan="9" class="small">
                                <strong>Chứng từ liên kết:</strong>
                                <?php foreach ($allocationsByRecord[(int) $record['id']] as $allocation): ?>
                                    <span
                                        class="badge text-bg-secondary me-1"><?= wmsEsc($dispositions[$allocation['disposition']] ?? $allocation['disposition']) ?>
                                        · <?= wmsEsc($allocation['document_code']) ?> ·
                                        <?= wmsEsc(number_format((float) $allocation['quantity'], 0, '.', '')) ?></span>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($record['reason'] !== '' || $record['notes'] !== ''): ?>
                        <tr class="table-light">
                            <td colspan="9" class="small"><strong>Lý do:</strong> <?= wmsEsc($record['reason']) ?>
                                <?= $record['notes'] ? ' · ' . wmsEsc($record['notes']) : '' ?>
                            </td>
                        </tr><?php endif; ?>
                <?php endforeach; ?>
                <?php if ($records === []): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Chưa có hồ sơ hàng lỗi/trả về.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($canCreate): ?>
        <div class="card border-0 shadow-sm mb-4" id="create-defect">
            <div class="card-header bg-white fw-bold">Ghi nhận hàng lỗi / hàng trả về</div>
            <div class="card-body">
                <form method="post"><input type="hidden" name="action" value="create"><?= csrfField() ?>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Nguồn phát sinh</label><select class="form-select"
                                name="source_type" required>
                                <option value="WAREHOUSE_DEFECTIVE">Hàng lỗi tại kho</option>
                                <option value="SUPPLIER_RETURN">Trả nhà cung cấp</option>
                                <option value="CUSTOMER_RETURN">Khách hàng trả</option>
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Mã hàng</label><select class="form-select"
                                name="product_id" required>
                                <option value="">Chọn sản phẩm</option><?php foreach ($products as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>">
                                        <?= wmsEsc($product['sku'] . ' · ' . $product['name']) ?>
                                    </option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Lô hàng (nếu có)</label><select class="form-select"
                                name="lot_id">
                                <option value="">Chưa xác định</option><?php foreach ($lots as $lot): ?>
                                    <option value="<?= (int) $lot['id'] ?>">
                                        <?= wmsEsc($lot['lot_number'] . ' · SP #' . $lot['product_id']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Số lượng</label><input class="form-control"
                                type="number" name="quantity" min="1" step="1" required></div>
                        <div class="col-md-4"><label class="form-label">Kho nguồn (nếu có)</label><select
                                class="form-select" name="warehouse_id">
                                <option value="">Không xác định</option><?php foreach ($warehouses as $warehouse): ?>
                                    <option value="<?= (int) $warehouse['id'] ?>">
                                        <?= wmsEsc($warehouse['code'] . ' · ' . $warehouse['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Vị trí nguồn (nếu có)</label><select
                                class="form-select" name="location_id">
                                <option value="">Không xác định</option><?php foreach ($locations as $location): ?>
                                    <option value="<?= (int) $location['id'] ?>">
                                        <?= wmsEsc($location['location_code'] . ' · kho #' . $location['warehouse_id']) ?>
                                    </option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-6"><label class="form-label">Chứng từ tham chiếu</label><input
                                class="form-control" name="reference_doc" maxlength="50"></div>
                        <div class="col-12"><label class="form-label">Lý do ghi nhận</label><textarea class="form-control"
                                name="reason" rows="2" maxlength="2000" required></textarea></div>
                        <div class="col-12"><label class="form-label">Ghi chú</label><textarea class="form-control"
                                name="notes" rows="2" maxlength="2000"></textarea></div>
                        <div class="col-12"><button class="btn btn-primary">Lưu hồ sơ</button></div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>