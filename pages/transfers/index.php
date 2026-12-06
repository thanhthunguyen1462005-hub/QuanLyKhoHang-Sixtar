<?php
/**
 * FR-10: Inter-warehouse transfer request, approval, dispatch and receipt.
 */
$pageTitle = 'Điều chuyển kho';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('transfers');

$pdo = Database::getConnection();
$flashType = null;
$flashText = null;
$canApprove = hasRole(ROLE_MANAGER);
$staffWarehouse = staffWarehouseId();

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
            $positionId = filter_var($_POST['inventory_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $destinationId = filter_var($_POST['to_warehouse_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $destinationLocationId = filter_var($_POST['to_location_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = wmsParseQuantity($_POST['quantity'] ?? null);
            $defectiveCode = trim(is_string($_POST['defective_return_code'] ?? null) ? $_POST['defective_return_code'] : '');
            $notes = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');
            if (
                $positionId === false || $destinationId === false || $destinationLocationId === false || $quantity === null
                || mb_strlen($notes, 'UTF-8') > 500 || mb_strlen($defectiveCode, 'UTF-8') > 50
            ) {
                throw new DomainException('Thông tin điều chuyển không hợp lệ.');
            }

            $sourceQuery = $pdo->prepare(
                'SELECT i.id, i.warehouse_id, i.location_id, i.product_id, i.lot_id,
                        i.quantity, i.reserved_quantity, w.type AS warehouse_type,
                        w.status AS warehouse_status, w.is_audit_locked,
                        l.qc_status, l.expiry_date
                 FROM inventory i
                 INNER JOIN warehouses w ON w.id = i.warehouse_id
                 INNER JOIN product_lots l ON l.id = i.lot_id
                 WHERE i.id = :id FOR UPDATE'
            );
            $sourceQuery->execute(['id' => $positionId]);
            $source = $sourceQuery->fetch();
            if ($source === false || $source['warehouse_status'] !== 'ACTIVE' || (int) $source['is_audit_locked'] === 1) {
                throw new DomainException('Kho nguồn không hoạt động hoặc đang khóa kiểm kê.');
            }
            assertWarehouseAccess((int) $source['warehouse_id']);



            if ((float) $source['quantity'] - (float) $source['reserved_quantity'] + 0.0005 < $quantity) {
                throw new DomainException('Số lượng điều chuyển vượt tồn khả dụng tại vị trí nguồn.');
            }

            $destinationQuery = $pdo->prepare(
                'SELECT id, type, status, is_audit_locked FROM warehouses WHERE id = :id FOR UPDATE'
            );
            $destinationQuery->execute(['id' => $destinationId]);
            $destination = $destinationQuery->fetch();
            if (
                $destination === false || $destination['status'] !== 'ACTIVE'
                || (int) $destination['is_audit_locked'] === 1
                || (int) $destination['id'] === (int) $source['warehouse_id']
            ) {
                throw new DomainException('Kho đích không hợp lệ hoặc trùng kho nguồn.');
            }
            $defectiveReturnId = null;
            if ($destination['type'] === 'DEFECTIVE_RETURN') {
                if ($defectiveCode === '') {
                    throw new DomainException('Điều chuyển vào kho cách ly phải gắn với mã hồ sơ hàng lỗi đã qua QC.');
                }
                $returnQuery = $pdo->prepare(
                    "SELECT id, record_code, product_id, lot_id, source_warehouse_id, source_location_id,
                            quantity, disposition, status
                     FROM defective_returns WHERE record_code = :record_code FOR UPDATE"
                );
                $returnQuery->execute(['record_code' => $defectiveCode]);
                $defectiveRecord = $returnQuery->fetch();
                if (
                    $defectiveRecord === false || $defectiveRecord['status'] !== 'QC_DONE'
                    || (int) $defectiveRecord['product_id'] !== (int) $source['product_id']
                    || (int) $defectiveRecord['lot_id'] !== (int) $source['lot_id']
                    || ($defectiveRecord['source_warehouse_id'] !== null
                        && (int) $defectiveRecord['source_warehouse_id'] !== (int) $source['warehouse_id'])
                    || ($defectiveRecord['source_location_id'] !== null
                        && (int) $defectiveRecord['source_location_id'] !== (int) $source['location_id'])
                ) {
                    throw new DomainException('Hồ sơ chưa qua QC hoặc không khớp mặt hàng, lô, kho/vị trí nguồn.');
                }
                if ($destination['type'] === $source['warehouse_type']) {
                    throw new DomainException('Kho cách ly phải khác kho nguồn.');
                }
                $allocatedQuery = $pdo->prepare(
                    'SELECT COALESCE(SUM(quantity), 0)
                     FROM defective_return_dispositions WHERE defective_return_id = :id'
                );
                $allocatedQuery->execute(['id' => $defectiveRecord['id']]);
                if (
                    (float) $allocatedQuery->fetchColumn()
                    + sumPendingDefectiveDispositionQuantity($pdo, (int) $defectiveRecord['id'])
                    + $quantity > (float) $defectiveRecord['quantity'] + 0.0005
                ) {
                    throw new DomainException('Tổng lượng đã phân bổ, chứng từ đang xử lý và điều chuyển mới vượt số lượng hồ sơ.');
                }
                $defectiveReturnId = (int) $defectiveRecord['id'];
            } elseif ($destination['type'] !== $source['warehouse_type']) {
                throw new DomainException('Chỉ điều chuyển giữa các kho cùng loại.');
            } elseif ($source['qc_status'] !== 'PASSED' || $source['expiry_date'] < date('Y-m-d')) {
                throw new DomainException('Không thể điều chuyển lô chưa đạt QC hoặc đã hết hạn vào kho thường.');
            }
            $locationQuery = $pdo->prepare(
                'SELECT id FROM warehouse_locations
                 WHERE id = :location_id AND warehouse_id = :warehouse_id AND status = 1 FOR UPDATE'
            );
            $locationQuery->execute(['location_id' => $destinationLocationId, 'warehouse_id' => $destinationId]);
            if (!$locationQuery->fetchColumn()) {
                throw new DomainException('Vị trí đích không thuộc kho đích hoặc đang ngừng sử dụng.');
            }

            $code = generateDocCode('DC');
            $insert = $pdo->prepare(
                "INSERT INTO stock_transfers
                    (transfer_code, from_warehouse_id, to_warehouse_id, created_by, defective_return_id, status, notes)
                 VALUES (:code, :source_id, :destination_id, :created_by, :defective_return_id, 'PENDING', :notes)"
            );
            $insert->execute([
                'code' => $code,
                'source_id' => $source['warehouse_id'],
                'destination_id' => $destinationId,
                'created_by' => $userId,
                'defective_return_id' => $defectiveReturnId,
                'notes' => $notes !== '' ? $notes : null,
            ]);
            $transferId = (int) $pdo->lastInsertId();
            $itemInsert = $pdo->prepare(
                'INSERT INTO stock_transfer_items
                    (transfer_id, product_id, lot_id, from_location_id, to_location_id, quantity)
                 VALUES (:transfer_id, :product_id, :lot_id, :from_location_id, :to_location_id, :quantity)'
            );
            $itemInsert->execute([
                'transfer_id' => $transferId,
                'product_id' => $source['product_id'],
                'lot_id' => $source['lot_id'],
                'from_location_id' => $source['location_id'],
                'to_location_id' => $destinationLocationId,
                'quantity' => $quantity,
            ]);
            logStatusHistory($pdo, 'STOCK_TRANSFER', $code, null, 'PENDING', 'Kho', $notes ?: null);
            logAudit($pdo, 'CREATE', 'STOCK_TRANSFER', (string) $transferId, ['code' => $code, 'quantity' => $quantity]);
            $pdo->commit();
            $flashType = 'success';
            $flashText = 'Đã tạo yêu cầu điều chuyển ' . $code . '. Tồn kho chỉ thay đổi sau khi Quản lý kho duyệt.';
        } elseif (in_array($action, ['approve', 'reject', 'complete'], true)) {
            $transferId = filter_var($_POST['transfer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($transferId === false) {
                throw new DomainException('Mã điều chuyển không hợp lệ.');
            }
            if (in_array($action, ['approve', 'reject'], true) && !$canApprove) {
                throw new DomainException('Chỉ Quản lý kho mới có quyền duyệt hoặc từ chối điều chuyển.');
            }

            $transferQuery = $pdo->prepare('SELECT * FROM stock_transfers WHERE id = :id FOR UPDATE');
            $transferQuery->execute(['id' => $transferId]);
            $transfer = $transferQuery->fetch();
            if ($transfer === false) {
                throw new DomainException('Không tìm thấy phiếu điều chuyển.');
            }

            if ($action === 'complete') {
                assertWarehouseAccess((int) $transfer['to_warehouse_id']);
            }
            $itemsQuery = $pdo->prepare(
                'SELECT id, product_id, lot_id, from_location_id, to_location_id, quantity
                 FROM stock_transfer_items WHERE transfer_id = :id ORDER BY id FOR UPDATE'
            );
            $itemsQuery->execute(['id' => $transferId]);
            $items = $itemsQuery->fetchAll();
            if ($items === []) {
                throw new DomainException('Phiếu điều chuyển chưa có dòng hàng.');
            }

            if ($action === 'reject') {
                if ($transfer['status'] !== 'PENDING') {
                    throw new DomainException('Chỉ yêu cầu đang chờ duyệt mới có thể từ chối.');
                }
                $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
                if ($reason === '' || mb_strlen($reason, 'UTF-8') > 500) {
                    throw new DomainException('Cần nhập lý do từ chối (tối đa 500 ký tự).');
                }
                $pdo->prepare("UPDATE stock_transfers SET status = 'REJECTED', notes = CONCAT(COALESCE(notes, ''), '\nTừ chối: ', ?) WHERE id = ?")
                    ->execute([$reason, $transferId]);
                logStatusHistory($pdo, 'STOCK_TRANSFER', $transfer['transfer_code'], 'PENDING', 'REJECTED', 'Kho', $reason);
                logAudit($pdo, 'REJECT', 'STOCK_TRANSFER', (string) $transferId, ['reason' => $reason]);
            } elseif ($action === 'approve') {
                if ($transfer['status'] !== 'PENDING') {
                    throw new DomainException('Phiếu không còn ở trạng thái chờ duyệt.');
                }

                if ($transfer['defective_return_id'] !== null) {

                    $defectiveLock = $pdo->prepare(
                        'SELECT status
                         FROM defective_returns
                         WHERE id = :id FOR UPDATE'
                    );

                    $defectiveLock->execute([
                        'id' => $transfer['defective_return_id'],
                    ]);

                    if ($defectiveLock->fetchColumn() !== 'QC_DONE') {
                        throw new DomainException(
                            'Hồ sơ hàng lỗi không còn hợp lệ. Không thể duyệt điều chuyển.'
                        );
                    }
                }

                // Kiem tra lai kho dich truoc khi xuat kho nguon.
                $destinationLock = $pdo->prepare(
                    'SELECT code, type, status, is_audit_locked
                     FROM warehouses
                     WHERE id = :id FOR UPDATE'
                );

                $destinationLock->execute([
                    'id' => $transfer['to_warehouse_id'],
                ]);

                $destinationWarehouse = $destinationLock->fetch();

                if (!$destinationWarehouse) {
                    throw new DomainException('Không tìm thấy kho đích.');
                }

                if ($destinationWarehouse['status'] !== 'ACTIVE') {
                    throw new DomainException(
                        'Kho đích hiện không hoạt động.'
                    );
                }

                if ((int) $destinationWarehouse['is_audit_locked'] === 1) {
                    throw new DomainException(
                        'Kho đích đang kiểm kê. Không thể duyệt điều chuyển.'
                    );
                }

                $destinationLocationCheck = $pdo->prepare(
                    'SELECT id FROM warehouse_locations
                     WHERE id = :location_id
                       AND warehouse_id = :warehouse_id
                       AND status = 1
                     FOR UPDATE'
                );

                $lotCheck = $pdo->prepare(
                    'SELECT qc_status, expiry_date
                     FROM product_lots
                     WHERE id = :id FOR UPDATE'
                );

                foreach ($items as $item) {
                    $destinationLocationCheck->execute([
                        'location_id' => $item['to_location_id'],
                        'warehouse_id' => $transfer['to_warehouse_id'],
                    ]);

                    if (!$destinationLocationCheck->fetchColumn()) {
                        throw new DomainException(
                            'Vị trí lưu trữ tại kho đích không còn hợp lệ.'
                        );
                    }

                    if ($destinationWarehouse['type'] !== 'DEFECTIVE_RETURN') {
                        $lotCheck->execute([
                            'id' => $item['lot_id'],
                        ]);

                        $currentLot = $lotCheck->fetch();

                        if (
                            !$currentLot
                            || $currentLot['qc_status'] !== 'PASSED'
                            || $currentLot['expiry_date'] < date('Y-m-d')
                        ) {
                            throw new DomainException(
                                'Lô hàng không đạt điều kiện điều chuyển vào kho thường.'
                            );
                        }
                    }

                    $change = adjustInventoryStock(
                        $pdo,
                        (int) $transfer['from_warehouse_id'],
                        (int) $item['from_location_id'],
                        (int) $item['product_id'],
                        (int) $item['lot_id'],
                        -(float) $item['quantity']
                    );
                    recordStockMovement(
                        $pdo,
                        'TRANSFER_OUT',
                        (int) $transfer['from_warehouse_id'],
                        (int) $item['from_location_id'],
                        (int) $item['product_id'],
                        (int) $item['lot_id'],
                        $change['before'],
                        $change['after'],
                        'STOCK_TRANSFER',
                        $transferId,
                        $transfer['transfer_code'],
                        $transfer['notes']
                    );
                }
                $pdo->prepare("UPDATE stock_transfers SET status = 'IN_TRANSIT', approved_by = :user_id, transfer_date = NOW() WHERE id = :id")
                    ->execute(['user_id' => $userId, 'id' => $transferId]);
                logStatusHistory($pdo, 'STOCK_TRANSFER', $transfer['transfer_code'], 'PENDING', 'IN_TRANSIT', 'Kho');
                logAudit($pdo, 'APPROVE_AND_DISPATCH', 'STOCK_TRANSFER', (string) $transferId);
            } else {
                if ($transfer['status'] !== 'IN_TRANSIT') {
                    throw new DomainException('Chỉ phiếu đang vận chuyển mới có thể xác nhận nhận hàng.');
                }
                if ($transfer['defective_return_id'] !== null) {
                    $returnLock = $pdo->prepare(
                        'SELECT status FROM defective_returns WHERE id = :id FOR UPDATE'
                    );
                    $returnLock->execute(['id' => $transfer['defective_return_id']]);
                    if ($returnLock->fetchColumn() !== 'QC_DONE') {
                        throw new DomainException('Hồ sơ hàng lỗi không còn ở trạng thái đã QC.');
                    }
                }
                foreach ($items as $item) {
                    $change = adjustInventoryStock(
                        $pdo,
                        (int) $transfer['to_warehouse_id'],
                        (int) $item['to_location_id'],
                        (int) $item['product_id'],
                        (int) $item['lot_id'],
                        (float) $item['quantity']
                    );
                    recordStockMovement(
                        $pdo,
                        'TRANSFER_IN',
                        (int) $transfer['to_warehouse_id'],
                        (int) $item['to_location_id'],
                        (int) $item['product_id'],
                        (int) $item['lot_id'],
                        $change['before'],
                        $change['after'],
                        'STOCK_TRANSFER',
                        $transferId,
                        $transfer['transfer_code'],
                        $transfer['notes']
                    );
                }
                $pdo->prepare("UPDATE stock_transfers SET status = 'COMPLETED' WHERE id = :id")
                    ->execute(['id' => $transferId]);
                if ($transfer['defective_return_id'] !== null) {
                    $totalTransferred = array_sum(array_map(static function (array $item): float {
                        return (float) $item['quantity'];
                    }, $items));
                    $pdo->prepare(
                        "INSERT INTO defective_return_dispositions
                            (defective_return_id, disposition, quantity, document_type, document_code, created_by)
                         VALUES (:return_id, 'MOVE_TO_DEFECTIVE', :quantity, 'TRANSFER', :document_code, :created_by)"
                    )->execute([
                                'return_id' => $transfer['defective_return_id'],
                                'quantity' => $totalTransferred,
                                'document_code' => $transfer['transfer_code'],
                                'created_by' => $userId,
                            ]);
                    $summaryQuery = $pdo->prepare(
                        'SELECT COUNT(DISTINCT disposition), MIN(disposition)
                         FROM defective_return_dispositions WHERE defective_return_id = :id'
                    );
                    $summaryQuery->execute(['id' => $transfer['defective_return_id']]);
                    [$dispositionCount, $singleDisposition] = $summaryQuery->fetch(PDO::FETCH_NUM);
                    $dispositionSummary = (int) $dispositionCount > 1 ? 'MULTIPLE' : $singleDisposition;
                    $pdo->prepare("UPDATE defective_returns SET disposition = :disposition WHERE id = :id AND status = 'QC_DONE'")
                        ->execute(['disposition' => $dispositionSummary, 'id' => $transfer['defective_return_id']]);
                }
                logStatusHistory($pdo, 'STOCK_TRANSFER', $transfer['transfer_code'], 'IN_TRANSIT', 'COMPLETED', 'Kho');
                logAudit($pdo, 'RECEIVE', 'STOCK_TRANSFER', (string) $transferId);
            }
            $pdo->commit();
            $flashType = 'success';
            $flashText = ['approve' => 'Đã duyệt và xuất kho; hàng đang vận chuyển.', 'reject' => 'Đã từ chối yêu cầu điều chuyển.', 'complete' => 'Đã xác nhận nhận hàng và cập nhật tồn kho đích.'][$action];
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
        error_log('Stock transfer failed: ' . $e->getMessage());
        $flashType = 'danger';
        $flashText = 'Không thể cập nhật phiếu điều chuyển do lỗi hệ thống hoặc cơ sở dữ liệu.';
    }

    if ($flashType !== null) {
        setFlashMessage($flashType, $flashText);
        header('Location: ' . BASE_URL . '/pages/transfers/');
        exit;
    }
}

$positions = [];
$warehouses = [];
$locationsByWarehouse = [];
$transfers = [];
$loadError = null;
if ($pdo !== null) {
    try {
        $positionSql = "
    SELECT i.id, i.warehouse_id, i.location_id, i.product_id, i.lot_id,
           i.quantity - i.reserved_quantity AS available,
           w.code AS warehouse_code,
           w.type AS warehouse_type,
           wl.location_code,
           p.sku,
           p.name AS product_name,
           p.unit,
           l.lot_number,
           l.expiry_date,
           l.qc_status
    FROM inventory i
    JOIN warehouses w ON w.id = i.warehouse_id
        AND w.status = 'ACTIVE'
        AND w.is_audit_locked = 0
    JOIN warehouse_locations wl ON wl.id = i.location_id
        AND wl.status = 1
    JOIN products p ON p.id = i.product_id
        AND p.status = 'ACTIVE'
    JOIN product_lots l ON l.id = i.lot_id
    WHERE i.quantity > i.reserved_quantity
";

        $positionParams = [];

        if ($staffWarehouse !== null) {
            $positionSql .= ' AND i.warehouse_id = :staff_warehouse';
            $positionParams['staff_warehouse'] = $staffWarehouse;
        }

        $positionSql .= ' ORDER BY w.code, p.sku, l.expiry_date';

        $positionQuery = $pdo->prepare($positionSql);
        $positionQuery->execute($positionParams);
        $positions = $positionQuery->fetchAll();
        $warehouses = $pdo->query("SELECT id, code, name, type FROM warehouses WHERE status = 'ACTIVE' AND is_audit_locked = 0 ORDER BY code")->fetchAll();
        $locationRows = $pdo->query(
            'SELECT id, warehouse_id, location_code FROM warehouse_locations WHERE status = 1 ORDER BY location_code'
        )->fetchAll();
        foreach ($locationRows as $location) {
            $locationsByWarehouse[(string) $location['warehouse_id']][] = [
                'id' => (int) $location['id'],
                'code' => $location['location_code'],
            ];
        }
        $transferSql = '
    SELECT t.id,
           t.transfer_code,
           t.status,
           t.notes,
           t.created_at,
           t.from_warehouse_id,
           t.to_warehouse_id,
           fw.code AS from_code,
           tw.code AS to_code,
           cu.fullname AS creator,
           au.fullname AS approver,
           GROUP_CONCAT(
               CONCAT(p.sku, \' / \', l.lot_number, \' × \', ti.quantity)
               ORDER BY ti.id SEPARATOR \'; \'
           ) AS item_summary
    FROM stock_transfers t
    JOIN warehouses fw ON fw.id = t.from_warehouse_id
    JOIN warehouses tw ON tw.id = t.to_warehouse_id
    JOIN users cu ON cu.id = t.created_by
    LEFT JOIN users au ON au.id = t.approved_by
    LEFT JOIN stock_transfer_items ti ON ti.transfer_id = t.id
    LEFT JOIN products p ON p.id = ti.product_id
    LEFT JOIN product_lots l ON l.id = ti.lot_id
';

        $transferParams = [];

        if ($staffWarehouse !== null) {
            $transferSql .= '
        WHERE (
            t.from_warehouse_id = :source_warehouse
            OR t.to_warehouse_id = :destination_warehouse
        )
    ';

            $transferParams['source_warehouse'] = $staffWarehouse;
            $transferParams['destination_warehouse'] = $staffWarehouse;
        }

        $transferSql .= ' GROUP BY t.id ORDER BY t.id DESC LIMIT 100';

        $transferQuery = $pdo->prepare($transferSql);
        $transferQuery->execute($transferParams);
        $transfers = $transferQuery->fetchAll();
    } catch (Throwable $e) {
        error_log('Stock transfer list failed: ' . $e->getMessage());
        $loadError = 'Không tải được dữ liệu điều chuyển. Hãy kiểm tra schema đã chạy migrations.';
    }
}
$flash = consumeFlashMessage();
$locationsJson = json_encode($locationsByWarehouse, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
$pageTitle = 'Điều chuyển kho';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-arrow-right-arrow-left text-primary me-2"></i>Điều chuyển nội
                bộ</h4>
            <p class="text-muted mb-0">Yêu cầu → Quản lý duyệt/xuất → Kho đích xác nhận nhận hàng. Tồn kho được cập nhật
                theo từng chặng.</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transferModal"><i
                class="fa-solid fa-plus me-1"></i>Tạo yêu cầu</button>
    </div>
    <?php if ($flash): ?>
        <div class="alert alert-<?= wmsEsc($flash['type']) ?>"><?= wmsEsc($flash['message']) ?></div><?php endif; ?>
    <?php if ($loadError): ?>
        <div class="alert alert-danger"><?= wmsEsc($loadError) ?></div><?php endif; ?>
    <div class="table-responsive bg-white border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã phiếu</th>
                    <th>Luồng kho</th>
                    <th>Hàng hóa / Lô / SL</th>
                    <th>Người tạo</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transfers as $transfer): ?>
                    <?php $badge = ['PENDING' => 'warning', 'IN_TRANSIT' => 'info', 'COMPLETED' => 'success', 'REJECTED' => 'secondary'][$transfer['status']] ?? 'secondary'; ?>
                    <tr>
                        <td class="fw-semibold"><?= wmsEsc($transfer['transfer_code']) ?></td>
                        <td><?= wmsEsc($transfer['from_code']) ?> <i class="fa-solid fa-arrow-right mx-1 text-muted"></i>
                            <?= wmsEsc($transfer['to_code']) ?>
                        </td>
                        <td><?= wmsEsc($transfer['item_summary'] ?? '—') ?></td>
                        <td><?= wmsEsc($transfer['creator']) ?></td>
                        <td><span class="badge text-bg-<?= $badge ?>"><?= wmsEsc($transfer['status']) ?></span></td>
                        <td><?= wmsEsc($transfer['created_at']) ?></td>
                        <td class="text-nowrap">
                            <?php if ($canApprove && $transfer['status'] === 'PENDING'): ?>
                                <form method="post" class="d-inline"><?= csrfField() ?><input type="hidden" name="transfer_id"
                                        value="<?= (int) $transfer['id'] ?>"><button class="btn btn-sm btn-success"
                                        name="action" value="approve">Duyệt & xuất</button></form>
                                <form method="post" class="d-inline" onsubmit="return confirm('Từ chối yêu cầu này?')">
                                    <?= csrfField() ?><input type="hidden" name="transfer_id"
                                        value="<?= (int) $transfer['id'] ?>"><input type="hidden" name="reason"
                                        value="Không đủ điều kiện điều chuyển"><button class="btn btn-sm btn-outline-danger"
                                        name="action" value="reject">Từ chối</button>
                                </form>
                            <?php elseif (
                                $transfer['status'] === 'IN_TRANSIT'
                                && (
                                    $staffWarehouse === null
                                    || $staffWarehouse === (int) $transfer['to_warehouse_id']
                                )
                            ): ?>
                                <form method="post" class="d-inline"
                                    onsubmit="return confirm('Xác nhận nhận đủ hàng tại kho đích?')"><?= csrfField() ?><input
                                        type="hidden" name="transfer_id" value="<?= (int) $transfer['id'] ?>"><button
                                        class="btn btn-sm btn-primary" name="action" value="complete">Xác nhận nhận</button>
                                </form>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($transfers === []): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Chưa có phiếu điều chuyển.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tạo yêu cầu điều chuyển</h5><button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body"><?= csrfField() ?><input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Tồn nguồn · Lô · Vị trí</label><select
                                class="form-select" name="inventory_id" id="sourcePosition" required>
                                <option value="">-- Chọn vị trí nguồn --</option>
                                <?php foreach ($positions as $position): ?>
                                    <option value="<?= (int) $position['id'] ?>"
                                        data-warehouse="<?= (int) $position['warehouse_id'] ?>"
                                        data-type="<?= wmsEsc($position['warehouse_type']) ?>"
                                        data-available="<?= wmsEsc(number_format((float) $position['available'], 3, '.', '')) ?>">
                                        <?= wmsEsc($position['warehouse_code'] . ' / ' . $position['location_code'] . ' · ' . $position['sku'] . ' · ' . $position['lot_number'] . ' · QC ' . $position['qc_status'] . ' · còn ' . $position['available'] . ' ' . $position['unit']) ?>
                                    </option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-6"><label class="form-label">Kho đích</label><select class="form-select"
                                name="to_warehouse_id" id="destinationWarehouse" required>
                                <option value="">-- Chọn kho --</option><?php foreach ($warehouses as $warehouse): ?>
                                    <option value="<?= (int) $warehouse['id'] ?>"
                                        data-type="<?= wmsEsc($warehouse['type']) ?>">
                                        <?= wmsEsc($warehouse['code'] . ' - ' . $warehouse['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select></div>
                        <div class="col-md-6"><label class="form-label">Vị trí đích</label><select class="form-select"
                                name="to_location_id" id="destinationLocation" required>
                                <option value="">-- Chọn vị trí --</option>
                            </select></div>
                        <div class="col-12"><label class="form-label">Mã hồ sơ hàng lỗi (bắt buộc khi kho đích là kho
                                cách ly)</label><input class="form-control" name="defective_return_code" maxlength="50"
                                placeholder="Ví dụ: HL-20261202-ABC123"></div>
                        <div class="col-md-4"><label class="form-label">Số lượng</label><input class="form-control"
                                type="number" min="0.001" step="0.001" name="quantity" id="transferQuantity" required>
                        </div>
                        <div class="col-md-8"><label class="form-label">Ghi chú</label><input class="form-control"
                                name="notes" maxlength="500"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary"
                        data-bs-dismiss="modal">Hủy</button><button class="btn btn-primary">Gửi yêu cầu</button></div>
            </form>
        </div>
    </div>
</div>
<script>
    (() => {
        const locs = <?= $locationsJson ?>;
        const source = document.getElementById('sourcePosition');
        const destination = document.getElementById('destinationWarehouse');
        const location = document.getElementById('destinationLocation');
        const quantity = document.getElementById('transferQuantity');
        function updateLocations() {
            const sourceOption = source.options[source.selectedIndex];
            const hasSource = sourceOption && sourceOption.value !== '';

            Array.from(destination.options).forEach(option => {
                if (!option.value) return;

                const sameWarehouse =
                    option.value === sourceOption?.dataset.warehouse;

                const sameType =
                    option.dataset.type === sourceOption?.dataset.type;

                const isQuarantine =
                    option.dataset.type === 'DEFECTIVE_RETURN';

                option.disabled =
                    !hasSource ||
                    sameWarehouse ||
                    (!sameType && !isQuarantine);
            });

            const selectedDestination =
                destination.options[destination.selectedIndex];

            if (selectedDestination && selectedDestination.disabled) {
                destination.value = '';
            }

            const wh = destination.value;

            location.innerHTML =
                '<option value="">-- Chọn vị trí --</option>';

            (locs[wh] || []).forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = item.code;
                location.appendChild(option);
            });

            if (hasSource) {
                quantity.max = sourceOption.dataset.available;
            } else {
                quantity.removeAttribute('max');
            }
        }
        source.addEventListener('change', updateLocations);
        destination.addEventListener('change', updateLocations);
    })();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>