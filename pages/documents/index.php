<?php
$pageTitle = 'Kho chứng từ & Tiến độ';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('documents');
$staffWarehouse = staffWarehouseId();

$pdo = Database::getConnection();
$documents = [];
$loadError = null;
$types = [
    'PO' => 'Đơn mua hàng',
    'SO' => 'Đơn bán hàng',
    'MATERIAL_REQUEST' => 'Yêu cầu nguyên liệu',
    'RECEIPT' => 'Phiếu nhập',
    'ISSUE' => 'Phiếu xuất',
    'TRANSFER' => 'Điều chuyển',
    'DEFECTIVE' => 'Hàng lỗi / trả về',
    'QC' => 'QA/QC',
    'AUDIT' => 'Kiểm kê',
    'AUDIT_LOG' => 'Nhật ký hệ thống',
];
if ($staffWarehouse !== null) {
    unset(
        $types['PO'],
        $types['SO'],
        $types['QC'],
        $types['AUDIT_LOG']
    );
}

$requestedType = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (!array_key_exists($requestedType, $types)) {
    $requestedType = '';
}
$requestedStatus = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
if (mb_strlen($requestedStatus, 'UTF-8') > 50) {
    $requestedStatus = '';
}
if (mb_strlen($search, 'UTF-8') > 100) {
    $search = mb_substr($search, 0, 100, 'UTF-8');
}

$addDocuments = static function (array $rows, string $type, string $label, string $url, ?callable $urlForRow = null) use (&$documents): void {
    foreach ($rows as $row) {
        $row['type'] = $type;
        $row['type_label'] = $label;
        $row['url'] = $urlForRow !== null ? $urlForRow($row) : $url;
        $documents[] = $row;
    }
};

if ($pdo instanceof PDO) {
    try {
        if ($staffWarehouse !== null) {

            $fetchScoped = static function (string $sql, array $params) use ($pdo): array {
                $query = $pdo->prepare($sql);
                $query->execute($params);
                return $query->fetchAll();
            };

            // Yêu cầu nguyên liệu được chỉ định cho kho.
            $addDocuments(
                $fetchScoped(
                    "SELECT mr.request_code AS code,
                            mr.status,
                            mr.created_at AS doc_date,
                            CONCAT(
                                COALESCE(w.workshop_name, 'Chưa chỉ định xưởng'),
                                ' · ',
                                mr.priority
                            ) AS detail,
                            pp.plan_code AS reference
                     FROM material_requests mr
                     JOIN production_plans pp
                       ON pp.id = mr.production_plan_id
                     LEFT JOIN workshops w
                       ON w.id = mr.workshop_id
                     WHERE mr.approved_warehouse_id = ?
                     ORDER BY mr.created_at DESC LIMIT 100",
                    [$staffWarehouse]
                ),
                'MATERIAL_REQUEST',
                $types['MATERIAL_REQUEST'],
                BASE_URL . '/pages/issues/?type=raw'
            );

            // Phiếu nhập của kho.
            $addDocuments(
                $fetchScoped(
                    "SELECT r.id,
                            r.receipt_code AS code,
                            r.status,
                            COALESCE(r.receipt_date, r.created_at) AS doc_date,
                            CONCAT(r.receipt_type, ' · ', w.code) AS detail,
                            r.reference_doc AS reference
                     FROM stock_receipts r
                     JOIN warehouses w ON w.id = r.warehouse_id
                     WHERE r.warehouse_id = ?
                     ORDER BY r.created_at DESC LIMIT 100",
                    [$staffWarehouse]
                ),
                'RECEIPT',
                $types['RECEIPT'],
                '',
                static function (array $row): string {
                    return BASE_URL
                        . '/pages/documents/stock_detail.php?type=receipt&id='
                        . (int) $row['id'];
                }
            );

            // Phiếu xuất của kho.
            $addDocuments(
                $fetchScoped(
                    "SELECT i.id,
                            i.issue_code AS code,
                            i.status,
                            COALESCE(i.issue_date, i.created_at) AS doc_date,
                            CONCAT(i.issue_type, ' · ', w.code) AS detail,
                            i.reference_doc AS reference
                     FROM stock_issues i
                     JOIN warehouses w ON w.id = i.warehouse_id
                     WHERE i.warehouse_id = ?
                     ORDER BY i.created_at DESC LIMIT 100",
                    [$staffWarehouse]
                ),
                'ISSUE',
                $types['ISSUE'],
                '',
                static function (array $row): string {
                    return BASE_URL
                        . '/pages/documents/stock_detail.php?type=issue&id='
                        . (int) $row['id'];
                }
            );

            // Phiếu điều chuyển có liên quan đến kho.
            $addDocuments(
                $fetchScoped(
                    "SELECT t.transfer_code AS code,
                            t.status,
                            COALESCE(t.transfer_date, t.created_at) AS doc_date,
                            CONCAT(sw.code, ' → ', dw.code) AS detail,
                            sw.code AS reference
                     FROM stock_transfers t
                     JOIN warehouses sw ON sw.id = t.from_warehouse_id
                     JOIN warehouses dw ON dw.id = t.to_warehouse_id
                     WHERE t.from_warehouse_id = ?
                        OR t.to_warehouse_id = ?
                     ORDER BY t.created_at DESC LIMIT 100",
                    [$staffWarehouse, $staffWarehouse]
                ),
                'TRANSFER',
                $types['TRANSFER'],
                BASE_URL . '/pages/transfers/'
            );

            // Hồ sơ hàng lỗi thuộc phạm vi kho.
            $addDocuments(
                $fetchScoped(
                    "SELECT d.record_code AS code,
                            d.status,
                            d.created_at AS doc_date,
                            CONCAT(
                                d.source_type, ' · ',
                                p.sku, ' × ', d.quantity
                            ) AS detail,
                            COALESCE(d.reference_doc, d.record_code) AS reference
                     FROM defective_returns d
                     JOIN products p ON p.id = d.product_id
                     WHERE d.source_warehouse_id = ?
                        OR EXISTS (
                            SELECT 1
                            FROM stock_transfers st
                            WHERE st.defective_return_id = d.id
                              AND st.to_warehouse_id = ?
                              AND st.status = 'COMPLETED'
                        )
                        OR EXISTS (
                            SELECT 1
                            FROM stock_receipts sr
                            WHERE sr.reference_doc = d.record_code
                              AND sr.receipt_type = 'DEFECTIVE_RETURN'
                              AND sr.warehouse_id = ?
                              AND sr.status IN ('PENDING', 'RECEIVED')
                        )
                     ORDER BY d.created_at DESC LIMIT 100",
                    [
                        $staffWarehouse,
                        $staffWarehouse,
                        $staffWarehouse
                    ]
                ),
                'DEFECTIVE',
                $types['DEFECTIVE'],
                BASE_URL . '/pages/defective/'
            );

            // Biên bản kiểm kê của kho.
            $addDocuments(
                $fetchScoped(
                    "SELECT a.audit_code AS code,
                            a.status,
                            a.created_at AS doc_date,
                            CONCAT(a.title, ' · ', w.code) AS detail,
                            w.code AS reference
                     FROM inventory_audits a
                     JOIN warehouses w ON w.id = a.warehouse_id
                     WHERE a.warehouse_id = ?
                     ORDER BY a.created_at DESC LIMIT 100",
                    [$staffWarehouse]
                ),
                'AUDIT',
                $types['AUDIT'],
                BASE_URL . '/pages/audits/'
            );

        } else {
            $addDocuments($pdo->query(
                'SELECT po.po_code AS code, po.status, po.created_at AS doc_date,
                    CONCAT(s.name, \' · \', FORMAT(po.total_amount, 0), \' ₫\') AS detail,
                    po.po_code AS reference
             FROM purchase_orders po JOIN suppliers s ON s.id = po.supplier_id
             ORDER BY po.created_at DESC LIMIT 100'
            )->fetchAll(), 'PO', $types['PO'], BASE_URL . '/pages/po/');

            $addDocuments($pdo->query(
                'SELECT so.order_code AS code, so.status, so.created_at AS doc_date,
                    CONCAT(c.name, \' · \', FORMAT(so.total_amount, 0), \' ₫\') AS detail,
                    so.order_code AS reference
             FROM sales_orders so JOIN customers c ON c.id = so.customer_id
             ORDER BY so.created_at DESC LIMIT 100'
            )->fetchAll(), 'SO', $types['SO'], BASE_URL . '/pages/sales_orders/');

            $addDocuments($pdo->query(
                'SELECT mr.request_code AS code, mr.status, mr.created_at AS doc_date,
                    CONCAT(COALESCE(w.workshop_name, \'Chưa chỉ định xưởng\'), \' · \', mr.priority) AS detail,
                    pp.plan_code AS reference
             FROM material_requests mr
             JOIN production_plans pp ON pp.id = mr.production_plan_id
             LEFT JOIN workshops w ON w.id = mr.workshop_id
             ORDER BY mr.created_at DESC LIMIT 100'
            )->fetchAll(), 'MATERIAL_REQUEST', $types['MATERIAL_REQUEST'], BASE_URL . '/pages/material_requests/');

            $addDocuments($pdo->query(
                'SELECT r.receipt_code AS code, r.status, COALESCE(r.receipt_date, r.created_at) AS doc_date,
                    CONCAT(r.receipt_type, \' · \', w.code) AS detail, r.reference_doc AS reference,
                    r.receipt_type AS source_type
             FROM stock_receipts r JOIN warehouses w ON w.id = r.warehouse_id
             ORDER BY r.created_at DESC LIMIT 100'
            )->fetchAll(), 'RECEIPT', $types['RECEIPT'], BASE_URL . '/pages/receipts/', static function (array $row): string {
                if ($row['source_type'] === 'DEFECTIVE_RETURN') {
                    return BASE_URL . '/pages/defective/';
                }
                return BASE_URL . '/pages/receipts/?type=' . ($row['source_type'] === 'RAW_MATERIAL' ? 'raw' : 'finished');
            });

            $addDocuments($pdo->query(
                'SELECT i.issue_code AS code, i.status, COALESCE(i.issue_date, i.created_at) AS doc_date,
                    CONCAT(i.issue_type, \' · \', w.code) AS detail, i.reference_doc AS reference,
                    i.issue_type AS source_type
             FROM stock_issues i JOIN warehouses w ON w.id = i.warehouse_id
             ORDER BY i.created_at DESC LIMIT 100'
            )->fetchAll(), 'ISSUE', $types['ISSUE'], BASE_URL . '/pages/issues/', static function (array $row): string {
                return BASE_URL . '/pages/issues/?type=' . ($row['source_type'] === 'TO_CUSTOMER' ? 'finished' : 'raw');
            });

            $addDocuments($pdo->query(
                'SELECT t.transfer_code AS code, t.status, COALESCE(t.transfer_date, t.created_at) AS doc_date,
                    CONCAT(sw.code, \' → \', dw.code) AS detail, sw.code AS reference
             FROM stock_transfers t
             JOIN warehouses sw ON sw.id = t.from_warehouse_id
             JOIN warehouses dw ON dw.id = t.to_warehouse_id
             ORDER BY t.created_at DESC LIMIT 100'
            )->fetchAll(), 'TRANSFER', $types['TRANSFER'], BASE_URL . '/pages/transfers/');

            $addDocuments($pdo->query(
                'SELECT d.record_code AS code, d.status, d.created_at AS doc_date,
                    CONCAT(d.source_type, \' · \', p.sku, \' × \', d.quantity) AS detail,
                    COALESCE(d.reference_doc, d.record_code) AS reference
             FROM defective_returns d JOIN products p ON p.id = d.product_id
             ORDER BY d.created_at DESC LIMIT 100'
            )->fetchAll(), 'DEFECTIVE', $types['DEFECTIVE'], BASE_URL . '/pages/defective/');

            $addDocuments($pdo->query(
                'SELECT q.qc_code AS code, q.approval_status AS status, q.inspection_date AS doc_date,
                    CONCAT(q.inspection_type, \' · \', q.result) AS detail, q.reference_code AS reference
             FROM qc_inspections q ORDER BY q.inspection_date DESC LIMIT 100'
            )->fetchAll(), 'QC', $types['QC'], BASE_URL . '/pages/qaqc/');

            $addDocuments($pdo->query(
                'SELECT a.audit_code AS code, a.status, a.created_at AS doc_date,
                    CONCAT(a.title, \' · \', w.code) AS detail, w.code AS reference
             FROM inventory_audits a JOIN warehouses w ON w.id = a.warehouse_id
             ORDER BY a.created_at DESC LIMIT 100'
            )->fetchAll(), 'AUDIT', $types['AUDIT'], BASE_URL . '/pages/audits/');

            $addDocuments($pdo->query(
                'SELECT CAST(al.id AS CHAR) AS code, al.action AS status, al.created_at AS doc_date,
                    CONCAT(al.module, \' · \', COALESCE(al.details, \'\')) AS detail,
                    COALESCE(al.record_id, \'\') AS reference
             FROM audit_logs al ORDER BY al.created_at DESC LIMIT 100'
            )->fetchAll(), 'AUDIT_LOG', $types['AUDIT_LOG'], BASE_URL . '/pages/audit_logs/');
        }
        $documents = array_values(array_filter($documents, static function (array $row) use ($requestedType, $requestedStatus, $search): bool {
            if ($requestedType !== '' && $row['type'] !== $requestedType) {
                return false;
            }
            if ($requestedStatus !== '' && stripos((string) $row['status'], $requestedStatus) === false) {
                return false;
            }
            if (
                $search !== '' && stripos(
                    (string) $row['code'] . ' ' . (string) $row['reference'] . ' ' . (string) $row['detail'],
                    $search
                ) === false
            ) {
                return false;
            }
            return true;
        }));
        usort($documents, static function (array $left, array $right): int {
            return strcmp((string) $right['doc_date'], (string) $left['doc_date']);
        });
        $documents = array_slice($documents, 0, 300);
    } catch (Throwable $e) {
        error_log('Document register failed: ' . $e->getMessage());
        $documents = [];
        $loadError = 'Không tải được kho chứng từ. Hãy kiểm tra schema.sql và migration WMS đã được áp dụng.';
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
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-folder-open text-primary me-2"></i>Kho chứng từ & Tiến độ
            </h4>
            <p class="text-muted mb-0">Danh mục tổng hợp chứng từ mua/bán, kho vận, QC và kiểm kê từ dữ liệu hiện có.
            </p>
        </div>
        <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/pages/documents/stock_lookup.php">
            <i class="fa-solid fa-magnifying-glass me-1"></i>Tra cứu phiếu nhập xuất
        </a>
    </div>
    <?php if ($flash): ?>
        <div class="alert alert-<?= wmsEsc($flash['type']) ?>"><?= wmsEsc($flash['message']) ?></div><?php endif; ?>
    <?php if ($loadError): ?>
        <div class="alert alert-danger"><?= wmsEsc($loadError) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" class="row g-2 align-items-end">
                <div class="col-md-3"><label class="form-label">Loại chứng từ</label><select class="form-select"
                        name="type">
                        <option value="">Tất cả</option><?php foreach ($types as $value => $label): ?>
                            <option value="<?= wmsEsc($value) ?>" <?= $requestedType === $value ? 'selected' : '' ?>>
                                <?= wmsEsc($label) ?>
                            </option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-3"><label class="form-label">Trạng thái</label><input class="form-control"
                        name="status" value="<?= wmsEsc($requestedStatus) ?>" maxlength="50"
                        placeholder="Ví dụ: PENDING"></div>
                <div class="col-md-4"><label class="form-label">Mã / tham chiếu / nội dung</label><input
                        class="form-control" name="q" value="<?= wmsEsc($search) ?>" maxlength="100"></div>
                <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary flex-grow-1">Lọc</button><a
                        class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/documents/">Xóa</a></div>
            </form>
        </div>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-2"><span class="text-muted small">Tối đa 300 chứng
            từ gần nhất trên các phân hệ.</span><span class="badge text-bg-secondary"><?= count($documents) ?> bản
            ghi</span></div>
    <div class="table-responsive bg-white border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Ngày</th>
                    <th>Loại</th>
                    <th>Mã chứng từ</th>
                    <th>Tham chiếu</th>
                    <th>Thông tin</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $document): ?>
                    <tr>
                        <td class="text-nowrap"><?= wmsEsc(formatDateTime($document['doc_date'])) ?></td>
                        <td><?= wmsEsc($document['type_label']) ?></td>
                        <td class="fw-semibold"><?= wmsEsc($document['code']) ?></td>
                        <td><?= wmsEsc($document['reference'] ?: '—') ?></td>
                        <td class="text-break"><?= wmsEsc($document['detail']) ?></td>
                        <td><span
                                class="badge text-bg-<?= in_array($document['status'], ['COMPLETED', 'RECEIVED', 'SHIPPED', 'APPROVED', 'APPROVED_FOR_RECEIPT', 'BALANCED'], true) ? 'success' : (in_array($document['status'], ['PENDING', 'WAITING_APPROVAL', 'QC_INSPECTING', 'WAITING_MANAGER', 'WAITING_DIRECTOR'], true) ? 'warning' : 'secondary') ?>"><?= wmsEsc($document['status']) ?></span>
                        </td>
                        <td>
                            <?php
                            $targetPageKey = match ($document['type']) {
                                'PO' => 'po',
                                'SO' => 'sales_orders',
                                'MATERIAL_REQUEST' => $staffWarehouse !== null ? 'issues_raw' : 'material_requests',
                                'RECEIPT' => $staffWarehouse !== null
                                    ? 'documents'
                                    : (($document['source_type'] ?? '') === 'DEFECTIVE_RETURN'
                                        ? 'defective'
                                        : (($document['source_type'] ?? '') === 'RAW_MATERIAL' ? 'receipts_raw' : 'receipts_finished')),
                                'ISSUE' => $staffWarehouse !== null
                                    ? 'documents'
                                    : (($document['source_type'] ?? '') === 'TO_CUSTOMER' ? 'issues_finished' : 'issues_raw'),
                                'TRANSFER' => 'transfers',
                                'DEFECTIVE' => 'defective',
                                'QC' => 'qaqc',
                                'AUDIT' => 'audits',
                                'AUDIT_LOG' => 'audit_logs',
                                default => '',
                            };
                            ?>
                            <?php if ($targetPageKey !== '' && canAccessPage($targetPageKey)): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= wmsEsc($document['url']) ?>">Mở phân hệ</a>
                            <?php else: ?>
                                <span class="small text-muted"><?= $document['type'] === 'QC' ? 'Chỉ QA/QC' : 'Chỉ xem' ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($documents === []): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Không có chứng từ phù hợp với bộ lọc.</td>
                    </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>