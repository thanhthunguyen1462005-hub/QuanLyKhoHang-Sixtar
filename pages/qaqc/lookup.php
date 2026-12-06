<?php
$pageTitle = 'Tra cứu biên bản QA/QC';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
requirePageAccess('qaqc');

$pdo = Database::getConnection();
$errors = [];
$records = [];
$selectedInspection = null;
$criterionResults = [];
$selectedInspectionError = null;
$filterValues = [
    'qc_code' => '',
    'inspection_type' => '',
    'sku' => '',
    'product_name' => '',
    'lot_number' => '',
    'result' => '',
];
$allowedTypes = ['INCOMING_MATERIAL', 'PRODUCTION_OUTPUT', 'CUSTOMER_RETURN'];
$allowedResults = ['PASSED', 'REJECTED', 'PARTIAL'];
$typeLabels = [
    'INCOMING_MATERIAL' => 'Nguyên liệu đầu vào',
    'PRODUCTION_OUTPUT' => 'Thành phẩm đầu ra',
    'CUSTOMER_RETURN' => 'Hàng lỗi / trả về',
];
$resultLabels = [
    'PASSED' => 'Đạt',
    'REJECTED' => 'Không đạt',
    'PARTIAL' => 'Đạt một phần',
];

foreach (['qc_code', 'inspection_type', 'sku', 'product_name', 'lot_number', 'result'] as $field) {
    $value = is_string($_GET[$field] ?? null) ? trim($_GET[$field]) : '';
    if (mb_strlen($value, 'UTF-8') > 100) {
        $errors[] = 'Mỗi điều kiện tra cứu không được vượt quá 100 ký tự.';
        $value = mb_substr($value, 0, 100, 'UTF-8');
    }
    $filterValues[$field] = $value;
}

if ($filterValues['inspection_type'] !== ''
    && !in_array($filterValues['inspection_type'], $allowedTypes, true)) {
    $errors[] = 'Loại biên bản QA/QC không hợp lệ.';
    $filterValues['inspection_type'] = '';
}
if ($filterValues['result'] !== ''
    && !in_array($filterValues['result'], $allowedResults, true)) {
    $errors[] = 'Kết quả kiểm định không hợp lệ.';
    $filterValues['result'] = '';
}

$selectedInspectionId = null;
if (array_key_exists('inspection_id', $_GET)) {
    $selectedInspectionId = filter_var(
        $_GET['inspection_id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($selectedInspectionId === false) {
        $selectedInspectionId = null;
        $selectedInspectionError = 'Mã biên bản cần xem không hợp lệ.';
    }
}

$inspectionFromSql = "
    FROM qc_inspections i
    JOIN users inspector ON inspector.id = i.inspector_id
    LEFT JOIN raw_material_qc_lot_details raw_detail ON raw_detail.qc_inspection_id = i.id
    LEFT JOIN product_lots raw_lot ON raw_lot.id = raw_detail.lot_id
    LEFT JOIN qc_request_inspections qri ON qri.inspection_id = i.id
    LEFT JOIN qc_requests qr ON qr.id = qri.request_id
    LEFT JOIN product_lots request_lot ON request_lot.id = qr.lot_id
    LEFT JOIN finished_goods_inbound_requests finished_request ON finished_request.qc_inspection_id = i.id
    LEFT JOIN defective_returns defective ON defective.qc_inspection_id = i.id
    LEFT JOIN product_lots lot ON lot.id = COALESCE(raw_lot.id, request_lot.id, finished_request.lot_id, defective.lot_id)
    LEFT JOIN products product ON product.id = COALESCE(raw_lot.product_id, request_lot.product_id, finished_request.product_id, defective.product_id)
";
$inspectionSelectSql = "
    SELECT i.id, i.qc_code, i.inspection_type, i.reference_code, i.inspection_date,
           i.result, i.passed_quantity, i.rejected_quantity, i.defect_reason,
           i.notes, i.approval_status, inspector.fullname AS inspector_name,
           product.sku, product.name AS product_name, lot.lot_number,
           COALESCE(raw_detail.delivered_qty, finished_request.requested_quantity,
                    defective.quantity, i.passed_quantity + i.rejected_quantity) AS inspected_quantity
";

if (!$pdo instanceof PDO) {
    $errors[] = 'Không thể kết nối cơ sở dữ liệu QA/QC.';
} else {
    try {
        $conditions = [];
        $parameters = [];
        $likeValue = static function (string $value): string {
            return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value) . '%';
        };
        $likeFilters = [
            'qc_code' => 'i.qc_code',
            'sku' => 'product.sku',
            'product_name' => 'product.name',
            'lot_number' => 'lot.lot_number',
        ];
        foreach ($likeFilters as $field => $column) {
            if ($filterValues[$field] !== '') {
                $conditions[] = $column . " LIKE :{$field} ESCAPE '!'";
                $parameters[$field] = $likeValue($filterValues[$field]);
            }
        }
        if ($filterValues['inspection_type'] !== '') {
            $conditions[] = 'i.inspection_type = :inspection_type';
            $parameters['inspection_type'] = $filterValues['inspection_type'];
        }
        if ($filterValues['result'] !== '') {
            $conditions[] = 'i.result = :result';
            $parameters['result'] = $filterValues['result'];
        }

        $whereSql = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
        $recordsQuery = $pdo->prepare(
            $inspectionSelectSql . $inspectionFromSql . $whereSql
            . ' ORDER BY i.inspection_date DESC, i.id DESC'
        );
        $recordsQuery->execute($parameters);
        $records = $recordsQuery->fetchAll(PDO::FETCH_ASSOC);

        if ($selectedInspectionId !== null) {
            $inspectionQuery = $pdo->prepare(
                $inspectionSelectSql . $inspectionFromSql . ' WHERE i.id = :id'
            );
            $inspectionQuery->execute(['id' => $selectedInspectionId]);
            $selectedInspection = $inspectionQuery->fetch(PDO::FETCH_ASSOC);
            if ($selectedInspection === false) {
                $selectedInspection = null;
                $selectedInspectionError = 'Không tìm thấy biên bản QA/QC.';
            } else {
                $criteriaQuery = $pdo->prepare(
                    'SELECT c.criterion_name, r.result, r.notes
                     FROM qc_criterion_results r
                     JOIN qc_criteria c ON c.id = r.criterion_id
                     WHERE r.inspection_id = :inspection_id
                     ORDER BY c.id'
                );
                $criteriaQuery->execute(['inspection_id' => $selectedInspectionId]);
                $criterionResults = $criteriaQuery->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (Throwable $e) {
        error_log('[QAQC_LOOKUP] ' . $e->getMessage());
        $errors[] = 'Không thể tải kết quả tra cứu QA/QC. Hãy kiểm tra schema và dữ liệu QA/QC.';
        $records = [];
        $selectedInspection = null;
        $criterionResults = [];
    }
}

$filterQuery = http_build_query($filterValues);
$typeLabel = static fn (string $value): string => $typeLabels[$value] ?? $value;
$resultLabel = static fn (string $value): string => $resultLabels[$value] ?? $value;
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-magnifying-glass text-primary me-2"></i>Tra cứu biên bản QA/QC</h4>
            <p class="text-muted mb-0">Lọc biên bản theo mã, loại, hàng hóa, lô hoặc kết quả kiểm định.</p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/qaqc/">Quay lại QA/QC</a>
    </div>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger" role="alert"><?= $escape($error) ?></div>
    <?php endforeach; ?>

    <div id="qc-lookup" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="qcCode">Mã biên bản QA/QC</label>
                    <input class="form-control" id="qcCode" name="qc_code" maxlength="100" value="<?= $escape($filterValues['qc_code']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="inspectionType">Loại biên bản</label>
                    <select class="form-select" id="inspectionType" name="inspection_type">
                        <option value="">Tất cả</option>
                        <?php foreach ($typeLabels as $value => $label): ?>
                            <option value="<?= $escape($value) ?>" <?= $filterValues['inspection_type'] === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="result">Kết quả kiểm định</label>
                    <select class="form-select" id="result" name="result">
                        <option value="">Tất cả</option>
                        <?php foreach ($resultLabels as $value => $label): ?>
                            <option value="<?= $escape($value) ?>" <?= $filterValues['result'] === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="sku">Mã hàng / nguyên liệu</label>
                    <input class="form-control" id="sku" name="sku" maxlength="100" value="<?= $escape($filterValues['sku']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="productName">Tên hàng / nguyên liệu</label>
                    <input class="form-control" id="productName" name="product_name" maxlength="100" value="<?= $escape($filterValues['product_name']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="lotNumber">Mã lô</label>
                    <input class="form-control" id="lotNumber" name="lot_number" maxlength="100" value="<?= $escape($filterValues['lot_number']) ?>">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i>Tra cứu</button>
                    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/qaqc/lookup.php">Xóa bộ lọc</a>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted small">Tìm thấy <?= count($records) ?> biên bản.</span>
    </div>
    <div class="table-responsive bg-white border rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>Mã biên bản</th><th>Loại</th><th>Mã hàng / tên hàng</th><th>Mã lô</th><th>Ngày kiểm định</th><th>QA/QC</th><th>Kết quả</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td class="fw-semibold"><?= $escape($record['qc_code']) ?><small class="d-block text-muted"><?= $escape($record['reference_code']) ?></small></td>
                    <td><?= $escape($typeLabel($record['inspection_type'])) ?></td>
                    <td><?= $escape($record['sku'] ?: '—') ?><small class="d-block text-muted"><?= $escape($record['product_name'] ?: 'Chưa xác định') ?></small></td>
                    <td><?= $escape($record['lot_number'] ?: '—') ?></td>
                    <td class="text-nowrap"><?= $escape($record['inspection_date']) ?></td>
                    <td><?= $escape($record['inspector_name']) ?></td>
                    <td><?= $escape($resultLabel($record['result'])) ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="?<?= $escape($filterQuery) ?>&amp;inspection_id=<?= (int) $record['id'] ?>#inspection-details">Xem chi tiết</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($records === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Không tìm thấy biên bản QA/QC phù hợp.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($selectedInspectionError): ?>
        <div class="alert alert-warning mt-4" role="status"><?= $escape($selectedInspectionError) ?></div>
    <?php endif; ?>

    <?php if ($selectedInspection): ?>
        <section id="inspection-details" class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
                <h5 class="fw-semibold mb-0">Biên bản <?= $escape($selectedInspection['qc_code']) ?></h5>
                <a class="btn btn-sm btn-outline-secondary" href="?<?= $escape($filterQuery) ?>#qc-lookup">Đóng chi tiết</a>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-4"><strong>Loại:</strong> <?= $escape($typeLabel($selectedInspection['inspection_type'])) ?></div>
                    <div class="col-md-4"><strong>Mã tham chiếu:</strong> <?= $escape($selectedInspection['reference_code']) ?></div>
                    <div class="col-md-4"><strong>Trạng thái duyệt:</strong> <?= $escape($selectedInspection['approval_status']) ?></div>
                    <div class="col-md-4"><strong>Mã hàng / SKU:</strong> <?= $escape($selectedInspection['sku'] ?: '—') ?></div>
                    <div class="col-md-4"><strong>Tên hàng:</strong> <?= $escape($selectedInspection['product_name'] ?: '—') ?></div>
                    <div class="col-md-4"><strong>Mã lô:</strong> <?= $escape($selectedInspection['lot_number'] ?: '—') ?></div>
                    <div class="col-md-4"><strong>Ngày kiểm định:</strong> <?= $escape($selectedInspection['inspection_date']) ?></div>
                    <div class="col-md-4"><strong>Nhân viên QA/QC:</strong> <?= $escape($selectedInspection['inspector_name']) ?></div>
                    <div class="col-md-4"><strong>Kết quả:</strong> <?= $escape($resultLabel($selectedInspection['result'])) ?></div>
                    <div class="col-md-4"><strong>Số lượng kiểm định:</strong> <?= number_format((float) $selectedInspection['inspected_quantity'], 0, ',', '.') ?></div>
                    <div class="col-md-4"><strong>Số lượng đạt:</strong> <?= number_format((float) $selectedInspection['passed_quantity'], 0, ',', '.') ?></div>
                    <div class="col-md-4"><strong>Số lượng không đạt:</strong> <?= number_format((float) $selectedInspection['rejected_quantity'], 0, ',', '.') ?></div>
                    <div class="col-md-6"><strong>Lý do không đạt:</strong> <?= nl2br($escape($selectedInspection['defect_reason'] ?: '—')) ?></div>
                    <div class="col-md-6"><strong>Ghi chú:</strong> <?= nl2br($escape($selectedInspection['notes'] ?: '—')) ?></div>
                </div>

                <h6 class="fw-semibold">Kết quả từng tiêu chí</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light"><tr><th>Tiêu chí</th><th>Kết quả</th><th>Ghi chú</th></tr></thead>
                        <tbody>
                        <?php foreach ($criterionResults as $criterion): ?>
                            <tr>
                                <td><?= $escape($criterion['criterion_name']) ?></td>
                                <td><?= $escape($resultLabel($criterion['result'])) ?></td>
                                <td><?= $escape($criterion['notes'] ?: '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($criterionResults === []): ?>
                            <tr><td colspan="3" class="text-center text-muted">Biên bản không có kết quả tiêu chí chi tiết được lưu.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
