<?php
$pageTitle = 'Chi tiết phiếu nhập xuất';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('documents');

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!in_array($type, ['receipt', 'issue'], true) || $id === false) {
    http_response_code(400);
    exit('Thông tin phiếu không hợp lệ.');
}

$pdo = Database::getConnection();
if (!$pdo instanceof PDO) {
    http_response_code(503);
    exit('Không thể kết nối cơ sở dữ liệu.');
}

try {
    $staffWarehouse = staffWarehouseId();

    if ($staffWarehouse !== null) {
        $scopeSql = $type === 'receipt'
            ? 'SELECT id FROM stock_receipts
               WHERE id = :id AND warehouse_id = :warehouse_id'
            : 'SELECT id FROM stock_issues
               WHERE id = :id AND warehouse_id = :warehouse_id';

        $scopeQuery = $pdo->prepare($scopeSql);

        $scopeQuery->execute([
            'id' => $id,
            'warehouse_id' => $staffWarehouse,
        ]);

        if (!$scopeQuery->fetchColumn()) {
            http_response_code(403);
            exit('Bạn không có quyền xem chứng từ của kho này.');
        }
    }

    if ($type === 'receipt') {
        $headerQuery = $pdo->prepare(
            'SELECT r.receipt_code AS code, r.receipt_type AS document_type,
                    r.reference_doc, r.status, COALESCE(r.receipt_date, r.created_at) AS doc_date,
                    r.notes, w.code AS warehouse_code, w.name AS warehouse_name,
                    creator.fullname AS creator, approver.fullname AS approver, q.qc_code
             FROM stock_receipts r
             JOIN warehouses w ON w.id = r.warehouse_id
             JOIN users creator ON creator.id = r.created_by
             LEFT JOIN users approver ON approver.id = r.approved_by
             LEFT JOIN qc_inspections q ON q.id = r.qc_inspection_id
             WHERE r.id = :id'
        );
        $headerQuery->execute(['id' => $id]);
        $document = $headerQuery->fetch();
        if ($document === false) {
            http_response_code(404);
            exit('Không tìm thấy phiếu nhập.');
        }
        $itemsQuery = $pdo->prepare(
            'SELECT p.sku, p.name AS product_name, p.unit, l.lot_number,
                    wl.location_code, ri.quantity, ri.unit_price
             FROM stock_receipt_items ri
             JOIN products p ON p.id = ri.product_id
             JOIN product_lots l ON l.id = ri.lot_id
             JOIN warehouse_locations wl ON wl.id = ri.location_id
             WHERE ri.stock_receipt_id = :id
             ORDER BY ri.id'
        );
    } else {
        $headerQuery = $pdo->prepare(
            'SELECT i.issue_code AS code, i.issue_type AS document_type,
                    i.reference_doc, i.status, COALESCE(i.issue_date, i.created_at) AS doc_date,
                    i.notes, i.defective_disposition, w.code AS warehouse_code,
                    w.name AS warehouse_name, creator.fullname AS creator,
                    approver.fullname AS approver
             FROM stock_issues i
             JOIN warehouses w ON w.id = i.warehouse_id
             JOIN users creator ON creator.id = i.created_by
             LEFT JOIN users approver ON approver.id = i.approved_by
             WHERE i.id = :id'
        );
        $headerQuery->execute(['id' => $id]);
        $document = $headerQuery->fetch();
        if ($document === false) {
            http_response_code(404);
            exit('Không tìm thấy phiếu xuất.');
        }
        $itemsQuery = $pdo->prepare(
            'SELECT p.sku, p.name AS product_name, p.unit, l.lot_number,
                    wl.location_code, ii.requested_quantity, ii.actual_quantity
             FROM stock_issue_items ii
             JOIN products p ON p.id = ii.product_id
             JOIN product_lots l ON l.id = ii.lot_id
             JOIN warehouse_locations wl ON wl.id = ii.location_id
             WHERE ii.stock_issue_id = :id
             ORDER BY ii.id'
        );
    }
    $itemsQuery->execute(['id' => $id]);
    $items = $itemsQuery->fetchAll();
} catch (Throwable $e) {
    error_log('[STOCK_DOCUMENT_DETAIL] ' . $e->getMessage());
    http_response_code(500);
    exit('Không tải được chi tiết phiếu. Hãy kiểm tra database và migration WMS.');
}

$receiptTypeLabels = [
    'RAW_MATERIAL' => 'Nhập nguyên liệu',
    'FINISHED_GOODS' => 'Nhập thành phẩm',
    'DEFECTIVE_RETURN' => 'Tái nhập hàng lỗi/trả về',
];
$issueTypeLabels = [
    'TO_WORKSHOP' => 'Xuất cho xưởng',
    'TO_CUSTOMER' => 'Xuất cho khách hàng',
    'TRANSFER' => 'Xuất điều chuyển',
    'DISPOSAL' => 'Thanh lý/tiêu hủy',
];
$isReceipt = $type === 'receipt';
$subtypeLabels = $isReceipt ? $receiptTypeLabels : $issueTypeLabels;
$documentTypeLabel = $subtypeLabels[$document['document_type']] ?? $document['document_type'];
$backUrl = BASE_URL . '/pages/documents/stock_lookup.php?' . http_build_query([
    'type' => $isReceipt ? 'RECEIPT' : 'ISSUE',
]);
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-file-lines text-primary me-2"></i>Chi tiết phiếu <?= $isReceipt ? 'nhập' : 'xuất' ?></h4>
            <p class="text-muted mb-0"><?= wmsEsc($document['code']) ?> · <?= wmsEsc($documentTypeLabel) ?></p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= wmsEsc($backUrl) ?>">Quay lại tra cứu</a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Thông tin phiếu</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3"><small class="text-muted">Mã phiếu</small><div class="fw-semibold"><?= wmsEsc($document['code']) ?></div></div>
                <div class="col-md-3"><small class="text-muted">Chứng từ căn cứ</small><div class="fw-semibold"><?= wmsEsc($document['reference_doc']) ?></div></div>
                <div class="col-md-3"><small class="text-muted">Kho</small><div class="fw-semibold"><?= wmsEsc($document['warehouse_code'] . ' · ' . $document['warehouse_name']) ?></div></div>
                <div class="col-md-3"><small class="text-muted">Ngày phiếu</small><div class="fw-semibold"><?= wmsEsc(formatDateTime($document['doc_date'])) ?></div></div>
                <div class="col-md-3"><small class="text-muted">Trạng thái</small><div><span class="badge text-bg-secondary"><?= wmsEsc($document['status']) ?></span></div></div>
                <div class="col-md-3"><small class="text-muted">Người lập</small><div class="fw-semibold"><?= wmsEsc($document['creator']) ?></div></div>
                <div class="col-md-3"><small class="text-muted">Người duyệt</small><div class="fw-semibold"><?= wmsEsc($document['approver'] ?? 'Chưa duyệt') ?></div></div>
                <?php if ($isReceipt && isset($document['qc_code'])): ?>
                    <div class="col-md-3"><small class="text-muted">Biên bản QA/QC</small><div class="fw-semibold"><?= wmsEsc($document['qc_code'] ?? '—') ?></div></div>
                <?php endif; ?>
                <?php if (!$isReceipt && !empty($document['defective_disposition'])): ?>
                    <div class="col-md-3"><small class="text-muted">Hướng xử lý hàng lỗi</small><div class="fw-semibold"><?= wmsEsc($document['defective_disposition']) ?></div></div>
                <?php endif; ?>
                <?php if (!empty($document['notes'])): ?>
                    <div class="col-12"><small class="text-muted">Ghi chú</small><div><?= nl2br(wmsEsc($document['notes'])) ?></div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Chi tiết hàng hóa</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" data-paginate="false">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th><th>Hàng hóa</th><th>Số lô</th><th>Vị trí</th>
                        <?php if ($isReceipt): ?>
                            <th class="text-end">Số lượng nhập</th><th class="text-end">Đơn giá</th>
                        <?php else: ?>
                            <th class="text-end">Số lượng yêu cầu</th><th class="text-end">Số lượng xuất</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= wmsEsc($item['sku']) ?></td>
                            <td><?= wmsEsc($item['product_name']) ?></td>
                            <td><?= wmsEsc($item['lot_number']) ?></td>
                            <td><?= wmsEsc($item['location_code']) ?></td>
                            <?php if ($isReceipt): ?>
                                <td class="text-end"><?= number_format((float) $item['quantity'], 0, ',', '.') ?> <?= wmsEsc($item['unit']) ?></td>
                                <td class="text-end"><?= number_format((float) $item['unit_price'], 2, ',', '.') ?></td>
                            <?php else: ?>
                                <td class="text-end"><?= number_format((float) $item['requested_quantity'], 0, ',', '.') ?> <?= wmsEsc($item['unit']) ?></td>
                                <td class="text-end"><?= number_format((float) $item['actual_quantity'], 0, ',', '.') ?> <?= wmsEsc($item['unit']) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($items === []): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Phiếu chưa có dòng hàng.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
