<?php
$pageTitle = 'Tra cứu phiếu nhập xuất';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('documents');
$staffWarehouse = staffWarehouseId();

$filterError = null;
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
if (!in_array($type, ['', 'RECEIPT', 'ISSUE'], true)) {
    $type = '';
    $filterError = 'Loại phiếu không hợp lệ.';
}
$status = trim(is_string($_GET['status'] ?? null) ? $_GET['status'] : '');
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$dateFrom = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : '';
$dateTo = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : '';
$loadError = null;
$documents = [];

if (mb_strlen($status, 'UTF-8') > 50) {
    $status = mb_substr($status, 0, 50, 'UTF-8');
    $filterError = 'Trạng thái được giới hạn tối đa 50 ký tự.';
}
if (mb_strlen($search, 'UTF-8') > 100) {
    $search = mb_substr($search, 0, 100, 'UTF-8');
    $filterError = 'Từ khóa được giới hạn tối đa 100 ký tự.';
}
$isValidDate = static function (string $value): bool {
    if ($value === '') {
        return true;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    return $date !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $value;
};
if (!$isValidDate($dateFrom) || !$isValidDate($dateTo)) {
    $filterError = 'Khoảng thời gian không hợp lệ.';
    $dateFrom = '';
    $dateTo = '';
} elseif ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $filterError = 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
    $dateFrom = '';
    $dateTo = '';
}

$escapeLike = static function (string $value): string {
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
};
$makeConditions = static function (
    string $statusColumn,
    string $dateColumn,
    array $searchColumns,
    string $prefix
) use ($status, $search, $dateFrom, $dateTo, $escapeLike): array {
    $conditions = [];
    $parameters = [];
    if ($status !== '') {
        $conditions[] = $statusColumn . " LIKE :{$prefix}status ESCAPE '!'";
        $parameters[$prefix . 'status'] = '%' . $escapeLike($status) . '%';
    }
    if ($search !== '') {
        $searchConditions = [];
        $escapedSearch = '%' . $escapeLike($search) . '%';
        foreach ($searchColumns as $index => $column) {
            $parameter = $prefix . 'search' . $index;
            $searchConditions[] = $column . " LIKE :{$parameter} ESCAPE '!'";
            $parameters[$parameter] = $escapedSearch;
        }
        $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
    }
    if ($dateFrom !== '') {
        $conditions[] = $dateColumn . ' >= :' . $prefix . 'from';
        $parameters[$prefix . 'from'] = $dateFrom . ' 00:00:00';
    }
    if ($dateTo !== '') {
        $nextDay = (new DateTimeImmutable($dateTo))->modify('+1 day')->format('Y-m-d');
        $conditions[] = $dateColumn . ' < :' . $prefix . 'to';
        $parameters[$prefix . 'to'] = $nextDay . ' 00:00:00';
    }
    return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $parameters];
};

$pdo = Database::getConnection();
if (!$pdo instanceof PDO) {
    $loadError = 'Không thể kết nối cơ sở dữ liệu. Tra cứu phiếu cần MySQL đang hoạt động.';
} else {
    try {
        if ($type === '' || $type === 'RECEIPT') {
            [$whereSql, $parameters] = $makeConditions(
                'r.status',
                'COALESCE(r.receipt_date, r.created_at)',
                ['r.receipt_code', 'r.reference_doc', 'r.receipt_type', 'w.code', 'w.name'],
                'receipt_'
);

if ($staffWarehouse !== null) {
    $whereSql .= ($whereSql === '' ? ' WHERE ' : ' AND ')
        . 'r.warehouse_id = :staff_warehouse_id';

    $parameters['staff_warehouse_id'] = $staffWarehouse;
}

$query = $pdo->prepare(
                "SELECT 'RECEIPT' AS document_type, r.id, r.receipt_code AS code,
                        COALESCE(r.receipt_date, r.created_at) AS doc_date,
                        r.reference_doc AS reference, r.receipt_type AS document_subtype,
                        w.code AS warehouse_code, w.name AS warehouse_name, r.status,
                        creator.fullname AS creator,
                        (SELECT COUNT(*) FROM stock_receipt_items ri WHERE ri.stock_receipt_id = r.id) AS line_count
                 FROM stock_receipts r
                 JOIN warehouses w ON w.id = r.warehouse_id
                 JOIN users creator ON creator.id = r.created_by"
                . $whereSql .
                ' ORDER BY COALESCE(r.receipt_date, r.created_at) DESC, r.id DESC LIMIT 300'
            );
            $query->execute($parameters);
            $documents = array_merge($documents, $query->fetchAll());
        }

        if ($type === '' || $type === 'ISSUE') {
            [$whereSql, $parameters] = $makeConditions(
                'i.status',
                'COALESCE(i.issue_date, i.created_at)',
                ['i.issue_code', 'i.reference_doc', 'i.issue_type', 'w.code', 'w.name'],
                'issue_'
);

if ($staffWarehouse !== null) {
    $whereSql .= ($whereSql === '' ? ' WHERE ' : ' AND ')
        . 'i.warehouse_id = :staff_warehouse_id';

    $parameters['staff_warehouse_id'] = $staffWarehouse;
}

$query = $pdo->prepare(
                "SELECT 'ISSUE' AS document_type, i.id, i.issue_code AS code,
                        COALESCE(i.issue_date, i.created_at) AS doc_date,
                        i.reference_doc AS reference, i.issue_type AS document_subtype,
                        w.code AS warehouse_code, w.name AS warehouse_name, i.status,
                        creator.fullname AS creator,
                        (SELECT COUNT(*) FROM stock_issue_items ii WHERE ii.stock_issue_id = i.id) AS line_count
                 FROM stock_issues i
                 JOIN warehouses w ON w.id = i.warehouse_id
                 JOIN users creator ON creator.id = i.created_by"
                . $whereSql .
                ' ORDER BY COALESCE(i.issue_date, i.created_at) DESC, i.id DESC LIMIT 300'
            );
            $query->execute($parameters);
            $documents = array_merge($documents, $query->fetchAll());
        }

        usort($documents, static function (array $left, array $right): int {
            return strcmp((string) $right['doc_date'], (string) $left['doc_date']);
        });
        $documents = array_slice($documents, 0, 300);
    } catch (Throwable $e) {
        error_log('[STOCK_DOCUMENT_LOOKUP] ' . $e->getMessage());
        $documents = [];
        $loadError = 'Không tải được danh sách phiếu nhập/xuất. Hãy kiểm tra database và migration WMS.';
    }
}

$receiptTypeLabels = [
    'RAW_MATERIAL' => 'Nguyên liệu',
    'FINISHED_GOODS' => 'Thành phẩm',
    'DEFECTIVE_RETURN' => 'Hàng lỗi/trả về',
];
$issueTypeLabels = [
    'TO_WORKSHOP' => 'Xuất cho xưởng',
    'TO_CUSTOMER' => 'Xuất cho khách hàng',
    'TRANSFER' => 'Xuất điều chuyển',
    'DISPOSAL' => 'Thanh lý/tiêu hủy',
];
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-magnifying-glass text-primary me-2"></i>Tra cứu phiếu nhập xuất</h4>
            <p class="text-muted mb-0">Tìm phiếu theo mã, chứng từ căn cứ, kho, trạng thái hoặc ngày; chỉ xem dữ liệu, không thay đổi tồn kho.</p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/documents/">Kho chứng từ &amp; Tiến độ</a>
    </div>
    <?php if ($filterError !== null): ?><div class="alert alert-warning"><?= wmsEsc($filterError) ?></div><?php endif; ?>
    <?php if ($loadError !== null): ?><div class="alert alert-danger"><?= wmsEsc($loadError) ?></div><?php endif; ?>

    <form method="get" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label" for="documentType">Loại phiếu</label>
                    <select class="form-select" id="documentType" name="type">
                        <option value="" <?= $type === '' ? 'selected' : '' ?>>Nhập và xuất</option>
                        <option value="RECEIPT" <?= $type === 'RECEIPT' ? 'selected' : '' ?>>Phiếu nhập</option>
                        <option value="ISSUE" <?= $type === 'ISSUE' ? 'selected' : '' ?>>Phiếu xuất</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="documentSearch">Mã phiếu / tham chiếu / kho</label>
                    <input class="form-control" id="documentSearch" type="search" name="q" value="<?= wmsEsc($search) ?>" maxlength="100">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="documentStatus">Trạng thái</label>
                    <input class="form-control" id="documentStatus" name="status" value="<?= wmsEsc($status) ?>" maxlength="50" placeholder="Ví dụ: PENDING">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="dateFrom">Từ ngày</label>
                    <input class="form-control" id="dateFrom" type="date" name="from" value="<?= wmsEsc($dateFrom) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="dateTo">Đến ngày</label>
                    <input class="form-control" id="dateTo" type="date" name="to" value="<?= wmsEsc($dateTo) ?>">
                </div>
                <div class="col-md-1 d-grid">
                    <button class="btn btn-primary" type="submit" aria-label="Tra cứu"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
                <div class="col-12 text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>/pages/documents/stock_lookup.php">Xóa bộ lọc</a>
                </div>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted small">Tối đa 300 phiếu gần nhất phù hợp với điều kiện lọc.</span>
        <span class="badge text-bg-secondary"><?= count($documents) ?> phiếu</span>
    </div>
    <div class="table-responsive bg-white border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Ngày</th><th>Loại phiếu</th><th>Mã phiếu</th><th>Chứng từ căn cứ</th><th>Kho</th><th>Số dòng</th><th>Người lập</th><th>Trạng thái</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $document):
                    $isReceipt = $document['document_type'] === 'RECEIPT';
                    $subtypeLabels = $isReceipt ? $receiptTypeLabels : $issueTypeLabels;
                    $kindLabel = $isReceipt ? 'Nhập' : 'Xuất';
                    $subtypeLabel = $subtypeLabels[$document['document_subtype']] ?? $document['document_subtype'];
                    $detailUrl = BASE_URL . '/pages/documents/stock_detail.php?' . http_build_query([
                        'type' => $isReceipt ? 'receipt' : 'issue',
                        'id' => (int) $document['id'],
                    ]);
                ?>
                    <tr>
                        <td class="text-nowrap"><?= wmsEsc(formatDateTime($document['doc_date'])) ?></td>
                        <td><?= wmsEsc($kindLabel . ' · ' . $subtypeLabel) ?></td>
                        <td class="fw-semibold"><?= wmsEsc($document['code']) ?></td>
                        <td><?= wmsEsc($document['reference']) ?></td>
                        <td><?= wmsEsc($document['warehouse_code'] . ' · ' . $document['warehouse_name']) ?></td>
                        <td><?= (int) $document['line_count'] ?></td>
                        <td><?= wmsEsc($document['creator']) ?></td>
                        <td><span class="badge text-bg-<?= in_array($document['status'], ['APPROVED', 'RECEIVED', 'ISSUED'], true) ? 'success' : (in_array($document['status'], ['PENDING', 'WAITING_APPROVAL'], true) ? 'warning' : 'secondary') ?>"><?= wmsEsc($document['status']) ?></span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="<?= wmsEsc($detailUrl) ?>">Chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($documents === []): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4"><?= $loadError === null ? 'Không có phiếu phù hợp với điều kiện tra cứu.' : 'Không thể tải dữ liệu phiếu.' ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
