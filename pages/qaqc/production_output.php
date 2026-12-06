<?php
$pageTitle = 'QA/QC thành phẩm sản xuất';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('qaqc');

$pdo = Database::getConnection();
$selected = filter_var($_GET['request'] ?? $_POST['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$errors = [];
$success = '';
$request = null;
$criteria = [];
$answers = [];
$passedQuantity = '';
$reason = '';
$preview = ($_POST['action'] ?? '') === 'preview';
$fetchRequest = static function (PDO $pdo, int $id) {
    $query = $pdo->prepare(
        "SELECT qr.id AS qc_request_id, qr.request_code AS qc_request_code,
                qr.reference_code, qr.expected_quantity, qr.status AS qc_request_status,
                fgi.id AS inbound_request_id, fgi.request_code, fgi.status AS inbound_status,
                pp.plan_code, p.id AS product_id, p.sku, p.name AS product_name, p.unit,
                l.id AS lot_id, l.lot_number
         FROM qc_requests qr
         JOIN finished_goods_inbound_requests fgi
           ON fgi.request_code COLLATE utf8mb4_unicode_ci = qr.reference_code COLLATE utf8mb4_unicode_ci
         JOIN production_plans pp ON pp.id = fgi.production_plan_id
         JOIN products p ON p.id = fgi.product_id
         JOIN product_lots l ON l.id = fgi.lot_id
         WHERE qr.id = :id AND qr.request_type = 'PRODUCTION_OUTPUT'
           AND qr.status = 'PENDING' AND fgi.status = 'WAITING_QC'
           AND p.type = 'FINISHED_GOODS' AND l.product_id = p.id AND qr.lot_id = l.id"
    );
    $query->execute(['id' => $id]);
    return $query->fetch();
};

if (!$pdo instanceof PDO) {
    $errors[] = 'Không kết nối được MySQL. Kiểm tra cấu hình cơ sở dữ liệu.';
} else {
    try {
        if ($selected !== false && $selected !== null) {
            $request = $fetchRequest($pdo, (int) $selected);
            if ($request !== false) {
                $criteriaQuery = $pdo->prepare(
                    'SELECT id, criterion_name, is_required FROM qc_criteria
                     WHERE product_id = :product_id AND is_active = 1 ORDER BY id'
                );
                $criteriaQuery->execute(['product_id' => $request['product_id']]);
                $criteria = $criteriaQuery->fetchAll();
            } else {
                $request = null;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['preview', 'save'], true)) {
            if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Phiên làm việc không hợp lệ. Hãy tải lại trang.';
            }
            if ($request === null) {
                $errors[] = 'Yêu cầu QC không tồn tại hoặc đã được xử lý.';
            }
            if ($criteria === []) {
                $errors[] = 'Thành phẩm chưa được thiết lập tiêu chí kiểm định.';
            }

            $answers = is_array($_POST['criteria'] ?? null) ? $_POST['criteria'] : [];
            foreach ($criteria as $criterion) {
                $value = $answers[$criterion['id']] ?? '';
                if ((int) $criterion['is_required'] === 1 && $value === '') {
                    $errors[] = 'Chưa nhập kết quả: ' . $criterion['criterion_name'];
                } elseif ($value !== '' && !in_array($value, ['PASSED', 'REJECTED'], true)) {
                    $errors[] = 'Kết quả không hợp lệ: ' . $criterion['criterion_name'];
                }
            }

            $expected = $request === null ? 0.0 : (float) $request['expected_quantity'];
            $passedInput = is_string($_POST['passed_quantity'] ?? null) || is_numeric($_POST['passed_quantity'] ?? null)
                ? trim((string) $_POST['passed_quantity'])
                : '';
            if (!is_numeric($passedInput) || !is_finite((float) $passedInput) || (float) $passedInput < 0 || floor((float) $passedInput) !== (float) $passedInput) {
                $errors[] = 'Số lượng đạt QC không hợp lệ.';
                $passedQuantity = '';
                $passed = 0.0;
            } else {
                $passed = (float) $passedInput;
                $passedQuantity = $passedInput;
                if (!is_finite($passed) || $passed < 0 || $passed > $expected) {
                    $errors[] = 'Số lượng đạt QC phải từ 0 đến số lượng lô.';
                }
            }

            $hasRejectedCriterion = in_array('REJECTED', array_values($answers), true);
            if ($hasRejectedCriterion && $passed > 0) {
                $errors[] = 'Có tiêu chí không đạt; số lượng đạt QC phải bằng 0.';
            }
            $rejected = max(0, round($expected - $passed, 3));
            $verdict = $passed <= 0 ? 'REJECTED' : ($rejected > 0 ? 'PARTIAL' : 'PASSED');
            $reason = trim(is_string($_POST['reason'] ?? null) ? $_POST['reason'] : '');
            if ($rejected > 0 && $reason === '') {
                $errors[] = 'Vui lòng nêu lý do cho số lượng không đạt.';
            }
            if (mb_strlen($reason, 'UTF-8') > 1000) {
                $errors[] = 'Lý do không được vượt quá 1.000 ký tự.';
            }

            $payloadHash = hash('sha256', json_encode(
                [$selected, $answers, $passedQuantity, $reason],
                JSON_UNESCAPED_UNICODE
            ));
            if (!$errors && $_POST['action'] === 'preview') {
                $_SESSION['production_qc_preview_hash'] = $payloadHash;
            }
            if (!$errors && $_POST['action'] === 'save'
                && !hash_equals((string) ($_SESSION['production_qc_preview_hash'] ?? ''), $payloadHash)) {
                $errors[] = 'Cần xem trước và xác nhận lại biên bản trước khi lưu.';
            }

            if (!$errors && $_POST['action'] === 'save' && $request !== null) {
                try {
                    $pdo->beginTransaction();
                    $lock = $pdo->prepare(
                        "SELECT fgi.status, fgi.request_code, fgi.lot_id, fgi.requested_quantity,
                                qr.id AS qc_request_id, qr.status AS qc_request_status
                         FROM finished_goods_inbound_requests fgi
                         JOIN qc_requests qr
                           ON qr.reference_code COLLATE utf8mb4_unicode_ci = fgi.request_code COLLATE utf8mb4_unicode_ci
                         WHERE fgi.id = :id AND qr.request_type = 'PRODUCTION_OUTPUT'
                         FOR UPDATE"
                    );
                    $lock->execute(['id' => $request['inbound_request_id']]);
                    $locked = $lock->fetch();
                    if ($locked === false || $locked['status'] !== 'WAITING_QC'
                        || $locked['qc_request_status'] !== 'PENDING'
                        || (int) $locked['lot_id'] !== (int) $request['lot_id']
                        || abs((float) $locked['requested_quantity'] - $expected) > 0.0005) {
                        throw new DomainException('Yêu cầu đã được xử lý hoặc dữ liệu lô đã thay đổi.');
                    }

                    $qcCode = generateDocCode('QC-TP');
                    $pdo->prepare(
                        "INSERT INTO qc_inspections
                            (qc_code, inspection_type, reference_code, inspector_id, inspection_date,
                             result, passed_quantity, rejected_quantity, defect_reason, notes, approval_status)
                         VALUES (:qc_code, 'PRODUCTION_OUTPUT', :reference_code, :inspector_id, NOW(),
                                 :result, :passed, :rejected, :reason, :notes, 'APPROVED')"
                    )->execute([
                        'qc_code' => $qcCode,
                        'reference_code' => $request['request_code'],
                        'inspector_id' => (int) currentUser()['id'],
                        'result' => $verdict,
                        'passed' => $passed,
                        'rejected' => $rejected,
                        'reason' => $rejected > 0 ? $reason : null,
                        'notes' => 'Yêu cầu QC: ' . $request['qc_request_code'] . ' · Lô: ' . $request['lot_number'],
                    ]);
                    $inspectionId = (int) $pdo->lastInsertId();

                    $insertResult = $pdo->prepare(
                        'INSERT INTO qc_criterion_results (inspection_id, criterion_id, result)
                         VALUES (:inspection_id, :criterion_id, :result)'
                    );
                    foreach ($criteria as $criterion) {
                        if (($answers[$criterion['id']] ?? '') !== '') {
                            $insertResult->execute([
                                'inspection_id' => $inspectionId,
                                'criterion_id' => (int) $criterion['id'],
                                'result' => $answers[$criterion['id']],
                            ]);
                        }
                    }
                    $pdo->prepare(
                        'INSERT INTO qc_request_inspections (request_id, inspection_id)
                         VALUES (:request_id, :inspection_id)'
                    )->execute([
                        'request_id' => (int) $request['qc_request_id'],
                        'inspection_id' => $inspectionId,
                    ]);
                    $pdo->prepare("UPDATE qc_requests SET status = 'COMPLETED' WHERE id = :id AND status = 'PENDING'")
                        ->execute(['id' => $request['qc_request_id']]);
                    $pdo->prepare('UPDATE product_lots SET qc_status = :status WHERE id = :id')
                        ->execute(['status' => $passed > 0 ? 'PASSED' : 'REJECTED', 'id' => $request['lot_id']]);
                    $newStatus = $passed > 0 ? 'PENDING_APPROVAL' : 'REJECTED';
                    $pdo->prepare(
                        'UPDATE finished_goods_inbound_requests
                         SET qc_inspection_id = :inspection_id, status = :status
                         WHERE id = :id AND status = \'WAITING_QC\''
                    )->execute([
                        'inspection_id' => $inspectionId,
                        'status' => $newStatus,
                        'id' => $request['inbound_request_id'],
                    ]);
                    logStatusHistory(
                        $pdo,
                        'FINISHED_GOODS_INBOUND',
                        $request['request_code'],
                        'WAITING_QC',
                        $newStatus,
                        'QA/QC',
                        $rejected > 0 ? $reason : null
                    );
                    logAudit($pdo, 'INSPECT', 'PRODUCTION_OUTPUT_QC', (string) $inspectionId, [
                        'request_code' => $request['request_code'],
                        'qc_code' => $qcCode,
                        'result' => $verdict,
                        'passed_quantity' => $passed,
                        'rejected_quantity' => $rejected,
                    ]);
                    $pdo->commit();
                    unset($_SESSION['production_qc_preview_hash']);
                    setFlashMessage('success', 'Đã lưu biên bản ' . $qcCode . ' (' . $verdict . ').');
                    header('Location: ' . BASE_URL . '/pages/qaqc/production_output.php');
                    exit;
                } catch (DomainException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = $e->getMessage();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('[PRODUCTION_OUTPUT_QC] ' . $e->getMessage());
                    $errors[] = 'Không thể lưu biên bản QA/QC do lỗi hệ thống hoặc cơ sở dữ liệu.';
                }
            }
        }

        $pending = $pdo->query(
            "SELECT qr.id, qr.request_code AS qc_request_code, qr.reference_code,
                    qr.expected_quantity, qr.created_at, pp.plan_code,
                    p.sku, p.name AS product_name, p.unit, l.lot_number
             FROM qc_requests qr
             JOIN finished_goods_inbound_requests fgi
               ON fgi.request_code COLLATE utf8mb4_unicode_ci = qr.reference_code COLLATE utf8mb4_unicode_ci
             JOIN production_plans pp ON pp.id = fgi.production_plan_id
             JOIN products p ON p.id = fgi.product_id
             JOIN product_lots l ON l.id = fgi.lot_id
             WHERE qr.request_type = 'PRODUCTION_OUTPUT' AND qr.status = 'PENDING'
               AND fgi.status = 'WAITING_QC' AND p.type = 'FINISHED_GOODS'
             ORDER BY qr.created_at, qr.id"
        )->fetchAll();
        $saved = $pdo->query(
            "SELECT i.qc_code, i.reference_code, i.inspection_date, i.result,
                    i.passed_quantity, i.rejected_quantity, i.defect_reason, u.fullname
             FROM qc_inspections i
             JOIN users u ON u.id = i.inspector_id
             WHERE i.inspection_type = 'PRODUCTION_OUTPUT'
             ORDER BY i.inspection_date DESC LIMIT 30"
        )->fetchAll();
    } catch (Throwable $e) {
        error_log('[PRODUCTION_OUTPUT_QC_LOAD] ' . $e->getMessage());
        $errors[] = 'Không tải được yêu cầu QC thành phẩm. Hãy kiểm tra migration WMS.';
        $pending = [];
        $saved = [];
    }
}

$flashMessage = consumeFlashMessage();
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';
?>
<div class="page-container">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-microscope text-primary me-2"></i>QA/QC thành phẩm sản xuất</h4>
            <p class="text-muted mb-0">Kiểm tra lô thành phẩm trước khi Quản lý kho chỉ định kho nhập.</p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/qaqc/">QC nguyên liệu</a>
    </div>
    <?php if ($flashMessage): ?><div class="alert alert-<?= $escape($flashMessage['type']) ?>"><?= $escape($flashMessage['message']) ?></div><?php endif; ?>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= $escape($error) ?></div><?php endforeach; ?>

    <?php if ($request !== null): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Yêu cầu <?= $escape($request['qc_request_code']) ?></h5>
                <div class="row g-3 mb-3">
                    <div class="col-md-3"><small class="text-muted">Yêu cầu nhập thành phẩm</small><div class="fw-semibold"><?= $escape($request['request_code']) ?></div></div>
                    <div class="col-md-3"><small class="text-muted">Kế hoạch</small><div class="fw-semibold"><?= $escape($request['plan_code']) ?></div></div>
                    <div class="col-md-3"><small class="text-muted">Thành phẩm</small><div class="fw-semibold"><?= $escape($request['sku'] . ' · ' . $request['product_name']) ?></div></div>
                    <div class="col-md-3"><small class="text-muted">Lô / số lượng</small><div class="fw-semibold"><?= $escape($request['lot_number']) ?> · <?= number_format((float) $request['expected_quantity'], 0, ',', '.') ?> <?= $escape($request['unit']) ?></div></div>
                </div>
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="request_id" value="<?= (int) $request['qc_request_id'] ?>">
                    <h6 class="fw-bold mt-4">Kết quả tiêu chí</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light"><tr><th>Tiêu chí</th><th>Kết quả</th></tr></thead>
                            <tbody>
                            <?php foreach ($criteria as $criterion): ?>
                                <tr>
                                    <td><?= $escape($criterion['criterion_name']) ?> <?= (int) $criterion['is_required'] === 1 ? '<span class="text-danger">*</span>' : '' ?></td>
                                    <td>
                                        <select class="form-select" name="criteria[<?= (int) $criterion['id'] ?>]" <?= (int) $criterion['is_required'] === 1 ? 'required' : '' ?>>
                                            <option value="">-- Chọn kết quả --</option>
                                            <option value="PASSED" <?= ($answers[$criterion['id']] ?? '') === 'PASSED' ? 'selected' : '' ?>>Đạt</option>
                                            <option value="REJECTED" <?= ($answers[$criterion['id']] ?? '') === 'REJECTED' ? 'selected' : '' ?>>Không đạt</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="passedQuantity">Số lượng đạt</label>
                            <input class="form-control" id="passedQuantity" name="passed_quantity" type="number" min="0" max="<?= wmsEsc($request['expected_quantity']) ?>" step="1" value="<?= wmsEsc($passedQuantity !== '' ? $passedQuantity : $request['expected_quantity']) ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="reason">Lý do nếu có số lượng không đạt</label>
                            <textarea class="form-control" id="reason" name="reason" rows="2" maxlength="1000"><?= $escape($reason) ?></textarea>
                        </div>
                    </div>
                    <?php if ($preview && $errors === []): ?>
                        <div class="alert alert-info mt-3">
                            Kết luận dự kiến: <strong><?= $passed <= 0 ? 'REJECTED' : ($passed < $expected ? 'PARTIAL' : 'PASSED') ?></strong>,
                            đạt <?= number_format($passed, 3, ',', '.') ?> / <?= number_format($expected, 3, ',', '.') ?>.
                            Kiểm tra lại trước khi xác nhận.
                        </div>
                    <?php endif; ?>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-outline-primary" name="action" value="preview">Kiểm tra / xem trước</button>
                        <?php if ($preview && $errors === []): ?><button class="btn btn-success" name="action" value="save">Xác nhận biên bản</button><?php endif; ?>
                        <a class="btn btn-light border" href="<?= BASE_URL ?>/pages/qaqc/production_output.php">Quay lại</a>
                    </div>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Yêu cầu QC đầu ra đang chờ</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Yêu cầu QC</th><th>Yêu cầu nhập / kế hoạch</th><th>Thành phẩm</th><th>Lô</th><th>Số lượng</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($pending ?? [] as $row): ?>
                        <tr>
                            <td><?= $escape($row['qc_request_code']) ?></td>
                            <td><?= $escape($row['reference_code']) ?><div class="small text-muted"><?= $escape($row['plan_code']) ?></div></td>
                            <td><?= $escape($row['sku'] . ' · ' . $row['product_name']) ?></td>
                            <td><?= $escape($row['lot_number']) ?></td>
                            <td><?= number_format((float) $row['expected_quantity'], 0, ',', '.') ?> <?= $escape($row['unit']) ?></td>
                            <td><a class="btn btn-sm btn-primary" href="?request=<?= (int) $row['id'] ?>">Lập biên bản</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (($pending ?? []) === []): ?><tr><td colspan="6" class="text-center text-muted py-4">Không có lô thành phẩm chờ QC.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Biên bản QC thành phẩm gần đây</div>
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Mã QC</th><th>Yêu cầu nhập</th><th>Ngày</th><th>QA/QC</th><th>Kết quả</th><th>Đạt / không đạt</th><th>Lý do</th></tr></thead>
                <tbody>
                <?php foreach ($saved ?? [] as $row): ?>
                    <tr>
                        <td><?= $escape($row['qc_code']) ?></td><td><?= $escape($row['reference_code']) ?></td>
                        <td><?= $escape($row['inspection_date']) ?></td><td><?= $escape($row['fullname']) ?></td>
                        <td><?= $escape($row['result']) ?></td>
                        <td><?= number_format((float) $row['passed_quantity'], 0, ',', '.') ?> / <?= number_format((float) $row['rejected_quantity'], 0, ',', '.') ?></td>
                        <td><?= $escape($row['defect_reason'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (($saved ?? []) === []): ?><tr><td colspan="7" class="text-center text-muted py-4">Chưa có biên bản QC thành phẩm.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
