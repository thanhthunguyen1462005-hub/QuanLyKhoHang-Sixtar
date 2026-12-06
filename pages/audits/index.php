<?php
/**
 * FR-15: QUẢN LÝ KIỂM KÊ & CÂN BẰNG TỒN KHO
 */
$pageTitle = 'Kiểm kê & Cân bằng tồn kho (FR-15)';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';
requirePageAccess('audits');

function assertAuditCounterAccess(array $audit, array $user): void
{
    if (!in_array($user['role'] ?? '', [ROLE_STAFF, ROLE_QC], true)) {
        throw new DomainException(
            'Chỉ nhân viên kiểm kê chéo hoặc QA/QC được phân công mới được nhập kết quả đếm.'
        );
    }

    $counterUserId = (int) ($audit['counter_user_id'] ?? 0);

    if ($counterUserId <= 0 || $counterUserId !== (int) ($user['id'] ?? 0)) {
        throw new DomainException(
            'Bạn không phải người được phân công kiểm kê chéo cho biên bản này.'
        );
    }

    if (
        ($user['warehouse_id'] ?? null) !== null
        && (int) $user['warehouse_id'] === (int) ($audit['warehouse_id'] ?? 0)
    ) {
        throw new DomainException(
            'Nhân viên phụ trách kho không được tự kiểm kê kho của mình (nguyên tắc kiểm kê chéo).'
        );
    }
}

$pdo = Database::getConnection();
$batchActivationError = '';

if ($pdo instanceof PDO) {
    try {
        $pdo->beginTransaction();

        $today = date('Y-m-d');

        $dueBatchQuery = $pdo->prepare(
            "SELECT id, batch_code
             FROM audit_batches
             WHERE status = 'PLANNED'
               AND start_date <= :start_date
               AND (end_date IS NULL OR end_date >= :end_date)
             ORDER BY id
             FOR UPDATE"
        );

        $dueBatchQuery->execute([
            'start_date' => $today,
            'end_date' => $today
        ]);

        $dueBatches = $dueBatchQuery->fetchAll();

        $activateBatch = $pdo->prepare(
            "UPDATE audit_batches
             SET status = 'IN_PROGRESS'
             WHERE id = :id AND status = 'PLANNED'"
        );

        $insertBatchHistory = $pdo->prepare(
            "INSERT INTO request_status_history
                (doc_type, doc_code, old_status, new_status,
                 department, changed_by, reason)
             VALUES ('AUDIT_BATCH', :batch_code, 'PLANNED',
                     'IN_PROGRESS', 'Hệ thống', NULL,
                     'Tự động bắt đầu theo ngày bắt đầu của đợt.')"
        );

        $insertBatchLog = $pdo->prepare(
            "INSERT INTO audit_logs
                (user_id, action, module, record_id, details)
             VALUES (NULL, 'AUTO_START', 'AUDIT_BATCH',
                     :record_id, :details)"
        );

        foreach ($dueBatches as $batch) {
            $activateBatch->execute(['id' => (int) $batch['id']]);

            if ($activateBatch->rowCount() !== 1) {
                continue;
            }

            $insertBatchHistory->execute([
                'batch_code' => $batch['batch_code']
            ]);

            $insertBatchLog->execute([
                'record_id' => (string) $batch['id'],
                'details' => json_encode(
                    [
                        'batch_code' => $batch['batch_code'],
                        'trigger' => 'scheduled_start'
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ),
            ]);
        }

        $pdo->commit();

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Audit batch automatic start failed: '
            . $exception->getMessage()
        );

        $batchActivationError = 'Không thể tự động bắt đầu đợt kiểm kê đến hạn. Vui lòng tải lại trang hoặc liên hệ quản trị hệ thống.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $batchActivationError !== '') {
    setFlashMessage('danger', $batchActivationError);
    header('Location: ' . BASE_URL . '/pages/audits/');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = is_string($_POST['action'] ?? null)
        ? $_POST['action'] : '';

    $auditId = filter_var(
        $_POST['audit_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $submittedReason = $_POST['rejection_reason'] ?? null;
    $flashType = 'danger';
    $flashText = 'Yêu cầu không hợp lệ.';

    $captureActions = [
        'create_batch',
        'complete_batch',
        'create_audit',
        'add_unidentified',
        'save_counts',
        'verify_audit',
    ];

    if (in_array($action, $captureActions, true)) {

        try {

            if ($pdo === null) {
                throw new RuntimeException(
                    'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra MySQL.'
                );
            }

            if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
                throw new DomainException(
                    'Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại.'
                );
            }

            if (in_array($action, ['create_batch', 'complete_batch'], true)) {

                if (!hasRole(ROLE_DIRECTOR)) {
                    throw new DomainException(
                        'Chỉ Ban Giám đốc mới được tạo hoặc kết thúc đợt kiểm kê.'
                    );
                }

                $batchId = filter_var(
                    $_POST['batch_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                $pdo->beginTransaction();

                if ($action === 'create_batch') {

                    $batchCode = strtoupper(trim(
                        is_string($_POST['batch_code'] ?? null)
                        ? $_POST['batch_code'] : ''
                    ));

                    $batchTitle = trim(
                        is_string($_POST['batch_title'] ?? null)
                        ? $_POST['batch_title'] : ''
                    );

                    $batchType = is_string($_POST['audit_type'] ?? null)
                        ? $_POST['audit_type'] : '';

                    $startDate = $_POST['start_date'] ?? '';
                    $endDate = $_POST['end_date'] ?? '';
                    $deadline = $_POST['approval_deadline'] ?? '';

                    $notes = trim(
                        is_string($_POST['batch_notes'] ?? null)
                        ? $_POST['batch_notes'] : ''
                    );

                    $validDate = static function ($value): bool {
                        if (!is_string($value) || $value === '') {
                            return false;
                        }

                        $date = DateTimeImmutable::createFromFormat(
                            '!Y-m-d',
                            $value
                        );

                        return $date !== false
                            && $date->format('Y-m-d') === $value;
                    };

                    if (
                        !preg_match('/^DOT-KK-[A-Z0-9]+(?:-[A-Z0-9]+)*$/D', $batchCode)
                        || $batchTitle === ''
                        || mb_strlen($batchTitle, 'UTF-8') > 200
                        || !in_array($batchType, ['PERIODIC', 'ADHOC'], true)
                        || !$validDate($startDate)
                        || !$validDate($endDate)
                        || $endDate < $startDate
                        || ($deadline !== ''
                            && (!$validDate($deadline) || $deadline < $endDate))
                        || mb_strlen($notes, 'UTF-8') > 2000
                    ) {

                        throw new DomainException(
                            'Thông tin đợt kiểm kê không hợp lệ.'
                        );
                    }

                    $duplicateBatch = $pdo->prepare(
                        'SELECT id FROM audit_batches
                         WHERE batch_code = :code
                         LIMIT 1 FOR UPDATE'
                    );

                    $duplicateBatch->execute(['code' => $batchCode]);

                    if ($duplicateBatch->fetchColumn()) {
                        throw new DomainException(
                            'Mã đợt kiểm kê đã tồn tại.'
                        );
                    }

                    $insertBatch = $pdo->prepare(
                        "INSERT INTO audit_batches
                            (batch_code, title, audit_type, start_date,
                             end_date, approval_deadline, status,
                             created_by, notes)
                         VALUES
                            (:code, :title, :type, :start_date,
                             :end_date, :deadline, 'PLANNED',
                             :created_by, :notes)"
                    );

                    $insertBatch->execute([
                        'code' => $batchCode,
                        'title' => $batchTitle,
                        'type' => $batchType,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'deadline' => $deadline !== '' ? $deadline : null,
                        'created_by' => currentUser()['id'],
                        'notes' => $notes !== '' ? $notes : null,
                    ]);

                    $newBatchId = (int) $pdo->lastInsertId();

                    logStatusHistory(
                        $pdo,
                        'AUDIT_BATCH',
                        $batchCode,
                        null,
                        'PLANNED',
                        'Ban Giám đốc'
                    );

                    logAudit(
                        $pdo,
                        'CREATE',
                        'AUDIT_BATCH',
                        (string) $newBatchId,
                        [
                            'batch_code' => $batchCode,
                            'audit_type' => $batchType,
                        ]
                    );

                    $pdo->commit();

                    $flashType = 'success';
                    $flashText = 'Đã tạo đợt kiểm kê '
                        . $batchCode
                        . '. Hệ thống sẽ tự bắt đầu vào ngày đã đặt.';

                } else {

                    if ($batchId === false) {
                        throw new DomainException(
                            'Mã đợt kiểm kê không hợp lệ.'
                        );
                    }

                    $batchQuery = $pdo->prepare(
                        'SELECT id, batch_code, status, start_date, end_date
                         FROM audit_batches
                         WHERE id = :id FOR UPDATE'
                    );

                    $batchQuery->execute(['id' => $batchId]);
                    $batch = $batchQuery->fetch();

                    if ($batch === false) {
                        throw new DomainException(
                            'Không tìm thấy đợt kiểm kê.'
                        );
                    }

                    if ($batch['status'] !== 'IN_PROGRESS') {
                        throw new DomainException(
                            'Chỉ kết thúc đợt đang thực hiện.'
                        );
                    }

                    $auditStateQuery = $pdo->prepare(
                        "SELECT COUNT(*) AS audit_count,
                                SUM(status IN (
                                    'IN_PROGRESS',
                                    'WAITING_MANAGER',
                                    'WAITING_DIRECTOR'
                                )) AS open_count,
                                COUNT(DISTINCT CASE
                                    WHEN status IN ('APPROVED', 'BALANCED') THEN warehouse_id
                                END) AS approved_warehouse_count
                         FROM inventory_audits
                         WHERE batch_id = :batch_id"
                    );

                    $auditStateQuery->execute([
                        'batch_id' => $batchId
                    ]);

                    $auditState = $auditStateQuery->fetch();

                    if (
                        (int) $auditState['audit_count'] === 0
                        || (int) $auditState['open_count'] > 0
                    ) {

                        throw new DomainException(
                            'Cần có ít nhất một biên bản và tất cả biên bản phải được xử lý xong trước khi kết thúc đợt.'
                        );
                    }

                    $batchTypeQuery = $pdo->prepare(
                        'SELECT audit_type FROM audit_batches WHERE id = :id'
                    );
                    $batchTypeQuery->execute(['id' => $batchId]);
                    $completedBatchType = (string) $batchTypeQuery->fetchColumn();

                    if ($completedBatchType === 'PERIODIC') {
                        $activeWhCount = (int) $pdo->query(
                            "SELECT COUNT(*) FROM warehouses WHERE status = 'ACTIVE'"
                        )->fetchColumn();

                        if ((int) $auditState['approved_warehouse_count'] < $activeWhCount) {
                            throw new DomainException(
                                'Đợt kiểm kê định kỳ bắt buộc phải có biên bản được phê duyệt cho toàn bộ '
                                . $activeWhCount
                                . ' kho đang hoạt động trước khi kết thúc đợt.'
                            );
                        }
                    }

                    $updateBatch = $pdo->prepare(
                        "UPDATE audit_batches
                         SET status = 'COMPLETED'
                         WHERE id = :id
                           AND status = 'IN_PROGRESS'"
                    );

                    $updateBatch->execute(['id' => $batchId]);

                    if ($updateBatch->rowCount() !== 1) {
                        throw new DomainException(
                            'Đợt kiểm kê vừa được cập nhật bởi người dùng khác.'
                        );
                    }

                    logStatusHistory(
                        $pdo,
                        'AUDIT_BATCH',
                        $batch['batch_code'],
                        'IN_PROGRESS',
                        'COMPLETED',
                        'Ban Giám đốc'
                    );

                    logAudit(
                        $pdo,
                        'COMPLETE',
                        'AUDIT_BATCH',
                        (string) $batchId,
                        ['batch_code' => $batch['batch_code']]
                    );

                    $flashText = 'Đã kết thúc đợt kiểm kê '
                        . $batch['batch_code'] . '.';

                    $pdo->commit();
                    $flashType = 'success';
                }

            } elseif ($action === 'create_audit') {

                if (!hasRole(ROLE_MANAGER)) {
                    throw new DomainException(
                        'Chỉ Quản lý kho mới được lập biên bản kiểm kê.'
                    );
                }

                $rawWarehouseId = $_POST['warehouse_id'] ?? null;
                $isBulkAllWarehouses = is_string($rawWarehouseId) && strtoupper(trim($rawWarehouseId)) === 'ALL';

                $warehouseId = $isBulkAllWarehouses
                    ? null
                    : filter_var(
                        $rawWarehouseId,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                $rawCounterId = $_POST['counter_user_id'] ?? null;
                $isAutoCounter = is_string($rawCounterId) && strtoupper(trim($rawCounterId)) === 'AUTO';

                $counterUserId = $isAutoCounter
                    ? null
                    : filter_var(
                        $rawCounterId,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                $title = trim(
                    is_string($_POST['title'] ?? null)
                    ? $_POST['title'] : ''
                );

                $auditDate = $_POST['audit_date'] ?? '';

                $batchId = ($_POST['batch_id'] ?? '') === ''
                    ? null
                    : filter_var(
                        $_POST['batch_id'],
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                $date = is_string($auditDate)
                    ? DateTimeImmutable::createFromFormat('!Y-m-d', $auditDate)
                    : false;

                if (
                    (!$isBulkAllWarehouses && $warehouseId === false)
                    || (!$isAutoCounter && $counterUserId === false)
                    || $title === ''
                    || mb_strlen($title, 'UTF-8') > 200
                    || $date === false
                    || $date->format('Y-m-d') !== $auditDate
                    || $batchId === false
                ) {

                    throw new DomainException(
                        'Thông tin biên bản kiểm kê hoặc người kiểm kê chéo không hợp lệ.'
                    );
                }

                if ($auditDate !== date('Y-m-d')) {
                    throw new DomainException(
                        'Ngày kiểm kê phải là hôm nay vì hệ thống sẽ ghi nhận tồn trên sổ làm mốc đối chiếu và tạm khóa giao dịch tại kho khi lập biên bản.'
                    );
                }

                $pdo->beginTransaction();

                $isPeriodicBatch = false;

                if ($batchId !== null) {

                    $batchQuery = $pdo->prepare(
                        'SELECT id, audit_type, status, start_date, end_date
                         FROM audit_batches
                         WHERE id = :id FOR UPDATE'
                    );

                    $batchQuery->execute(['id' => $batchId]);
                    $batch = $batchQuery->fetch();

                    if (
                        $batch === false
                        || $batch['status'] !== 'IN_PROGRESS'
                        || $batch['start_date'] > date('Y-m-d')
                        || ($batch['end_date'] !== null
                            && $batch['end_date'] < date('Y-m-d'))
                        || $auditDate < $batch['start_date']
                        || ($batch['end_date'] !== null
                            && $auditDate > $batch['end_date'])
                    ) {

                        throw new DomainException(
                            'Đợt chưa được bắt đầu, đã kết thúc hoặc ngày kiểm kê nằm ngoài thời gian của đợt.'
                        );
                    }

                    $isPeriodicBatch = $batch['audit_type'] === 'PERIODIC';
                }

                if ($isBulkAllWarehouses && !$isPeriodicBatch) {
                    throw new DomainException(
                        'Chỉ đợt kiểm kê định kỳ mới được lập biên bản hàng loạt cho toàn bộ kho. Đợt đột xuất cần chỉ định kho cụ thể.'
                    );
                }

                if ($isBulkAllWarehouses) {

                    $activeWarehouses = $pdo->query(
                        "SELECT id, code, name, status, is_audit_locked
                         FROM warehouses
                         WHERE status = 'ACTIVE'
                         ORDER BY code
                         FOR UPDATE"
                    )->fetchAll();

                    if ($activeWarehouses === []) {
                        throw new DomainException(
                            'Không có kho đang hoạt động để kiểm kê.'
                        );
                    }

                    $coveredWhQuery = $pdo->prepare(
                        "SELECT DISTINCT warehouse_id
                         FROM inventory_audits
                         WHERE batch_id = :batch_id
                           AND status IN (
                               'IN_PROGRESS',
                               'WAITING_MANAGER',
                               'WAITING_DIRECTOR',
                               'APPROVED',
                               'BALANCED'
                           )
                         FOR UPDATE"
                    );
                    $coveredWhQuery->execute(['batch_id' => $batchId]);
                    $coveredWhIds = array_map(
                        'intval',
                        $coveredWhQuery->fetchAll(PDO::FETCH_COLUMN)
                    );

                    $targetWarehouses = array_values(array_filter(
                        $activeWarehouses,
                        static fn(array $w): bool => !in_array((int) $w['id'], $coveredWhIds, true)
                    ));

                    if ($targetWarehouses === []) {
                        throw new DomainException(
                            'Tất cả các kho đang hoạt động đều đã có biên bản trong đợt kiểm kê định kỳ này.'
                        );
                    }

                    $activeAuditCheck = $pdo->prepare(
                        "SELECT id FROM inventory_audits
                         WHERE warehouse_id = :warehouse_id
                           AND status IN (
                               'IN_PROGRESS',
                               'WAITING_MANAGER',
                               'WAITING_DIRECTOR'
                           )
                         LIMIT 1 FOR UPDATE"
                    );

                    $blockedCodes = [];
                    foreach ($targetWarehouses as $w) {
                        $activeAuditCheck->execute(['warehouse_id' => (int) $w['id']]);
                        if ((int) $w['is_audit_locked'] === 1 || $activeAuditCheck->fetchColumn()) {
                            $blockedCodes[] = $w['code'];
                        }
                    }

                    if ($blockedCodes !== []) {
                        throw new DomainException(
                            'Không thể lập hàng loạt vì các kho sau đang tạm khóa hoặc có biên bản chưa hoàn tất: '
                            . implode(', ', $blockedCodes)
                        );
                    }

                    $eligibleCounterQuery = $pdo->prepare(
                        "SELECT u.id, u.username, u.fullname, u.warehouse_id, r.code AS role_code
                         FROM users u
                         INNER JOIN roles r ON r.id = u.role_id
                         WHERE u.is_active = 1
                           AND (
                               (r.code = 'staff' AND u.warehouse_id IS NOT NULL)
                               OR r.code = 'qc'
                           )
                         ORDER BY u.warehouse_id IS NULL ASC, u.warehouse_id ASC, u.id ASC"
                    );
                    $eligibleCounterQuery->execute();
                    $allCounters = $eligibleCounterQuery->fetchAll();

                    $staffCounters = array_values(array_filter(
                        $allCounters,
                        static fn(array $c): bool => $c['role_code'] === 'staff'
                    ));
                    $qcCounters = array_values(array_filter(
                        $allCounters,
                        static fn(array $c): bool => $c['role_code'] === 'qc'
                    ));

                    $fixedCounter = null;
                    if (!$isAutoCounter) {
                        foreach ($allCounters as $c) {
                            if ((int) $c['id'] === (int) $counterUserId) {
                                $fixedCounter = $c;
                                break;
                            }
                        }

                        if ($fixedCounter === null) {
                            throw new DomainException(
                                'Người kiểm kê chéo được chọn không hợp lệ hoặc đã bị khóa.'
                            );
                        }

                        if ($fixedCounter['warehouse_id'] !== null) {
                            $targetWhIds = array_map(
                                static fn(array $w): int => (int) $w['id'],
                                $targetWarehouses
                            );
                            if (in_array((int) $fixedCounter['warehouse_id'], $targetWhIds, true)) {
                                throw new DomainException(
                                    'Nhân viên thuộc kho nằm trong danh sách kiểm kê không thể tự kiểm kê kho của mình. Vui lòng chọn "Tự động phân công kiểm kê chéo" hoặc QA/QC.'
                                );
                            }
                        }
                    }

                    $insertAudit = $pdo->prepare(
                        "INSERT INTO inventory_audits
                            (batch_id, audit_code, warehouse_id,
                             title, audit_date, locked_at,
                             created_by, counter_user_id, status)
                         VALUES
                            (:batch_id, :audit_code, :warehouse_id,
                             :title, :audit_date, NOW(),
                             :created_by, :counter_user_id, 'IN_PROGRESS')"
                    );

                    $snapshot = $pdo->prepare(
                        'INSERT INTO inventory_audit_items
                            (audit_id, product_id, lot_id,
                             location_id, system_quantity)
                         SELECT :audit_id, product_id, lot_id,
                                location_id, quantity
                         FROM inventory
                         WHERE warehouse_id = :warehouse_id
                           AND quantity > 0'
                    );

                    $lockWarehouse = $pdo->prepare(
                        'UPDATE warehouses
                         SET is_audit_locked = 1
                         WHERE id = :id'
                    );

                    $createdCodes = [];
                    $emptyCodes = [];

                    foreach ($targetWarehouses as $idx => $w) {
                        $wid = (int) $w['id'];
                        $assignedCounter = $fixedCounter;

                        if ($isAutoCounter) {
                            $assignedCounter = null;
                            $staffCount = count($staffCounters);
                            if ($staffCount > 0) {
                                for ($step = 1; $step <= $staffCount; $step++) {
                                    $candidate = $staffCounters[($idx + $step) % $staffCount];
                                    if ((int) $candidate['warehouse_id'] !== $wid) {
                                        $assignedCounter = $candidate;
                                        break;
                                    }
                                }
                            }
                            if ($assignedCounter === null && $qcCounters !== []) {
                                $assignedCounter = $qcCounters[0];
                            }
                            if ($assignedCounter === null) {
                                throw new DomainException(
                                    'Không tìm thấy nhân viên kiểm kê chéo phù hợp cho kho ' . $w['code'] . '.'
                                );
                            }
                        }

                        $auditCode = generateDocCode('KK');
                        $suffix = ' (' . $w['code'] . ')';
                        $maxBaseLen = max(1, 200 - mb_strlen($suffix, 'UTF-8'));
                        $whTitle = mb_substr($title, 0, $maxBaseLen, 'UTF-8') . $suffix;

                        $insertAudit->execute([
                            'batch_id' => $batchId,
                            'audit_code' => $auditCode,
                            'warehouse_id' => $wid,
                            'title' => $whTitle,
                            'audit_date' => $auditDate,
                            'created_by' => currentUser()['id'],
                            'counter_user_id' => (int) $assignedCounter['id'],
                        ]);

                        $newAuditId = (int) $pdo->lastInsertId();

                        $snapshot->execute([
                            'audit_id' => $newAuditId,
                            'warehouse_id' => $wid,
                        ]);

                        if ($snapshot->rowCount() === 0) {
                            $emptyCodes[] = $w['code'];
                        }

                        $lockWarehouse->execute(['id' => $wid]);

                        logStatusHistory(
                            $pdo,
                            'INVENTORY_AUDIT',
                            $auditCode,
                            null,
                            'IN_PROGRESS',
                            'Kho'
                        );

                        logAudit(
                            $pdo,
                            'CREATE',
                            'INVENTORY_AUDIT',
                            (string) $newAuditId,
                            [
                                'audit_code' => $auditCode,
                                'warehouse_id' => $wid,
                                'counter_user_id' => (int) $assignedCounter['id'],
                                'periodic_bulk' => true,
                            ]
                        );

                        $createdCodes[] = $w['code'] . '→' . $assignedCounter['username'];
                    }

                    $pdo->commit();

                    $flashType = 'success';
                    $flashText = 'Đã lập ' . count($createdCodes) . ' biên bản kiểm kê định kỳ kèm phân công kiểm kê chéo: '
                        . implode(', ', $createdCodes) . '.';
                    if ($emptyCodes !== []) {
                        $flashText .= ' Các kho chưa có tồn kho (' . implode(', ', $emptyCodes) . ') đã được tạo biên bản trống để người kiểm kê chéo xác nhận.';
                    }

                } else {

                if ($isAutoCounter) {
                    throw new DomainException(
                        'Khi lập biên bản cho 1 kho cụ thể, vui lòng chọn trực tiếp người kiểm kê chéo.'
                    );
                }

                $counterQuery = $pdo->prepare(
                    "SELECT u.id, u.username, u.fullname, u.warehouse_id, r.code AS role_code
                     FROM users u
                     INNER JOIN roles r ON r.id = u.role_id
                     WHERE u.id = :id
                       AND u.is_active = 1
                       AND (
                           (r.code = 'staff' AND u.warehouse_id IS NOT NULL)
                           OR r.code = 'qc'
                       )
                     LIMIT 1"
                );
                $counterQuery->execute(['id' => $counterUserId]);
                $assignedCounter = $counterQuery->fetch();

                if ($assignedCounter === false) {
                    throw new DomainException(
                        'Người kiểm kê chéo được chọn không hợp lệ hoặc không hoạt động.'
                    );
                }

                if (
                    $assignedCounter['warehouse_id'] !== null
                    && (int) $assignedCounter['warehouse_id'] === (int) $warehouseId
                ) {
                    throw new DomainException(
                        'Không được phân công nhân viên thuộc chính kho đang kiểm kê. Vui lòng chọn nhân viên kho khác hoặc QA/QC để kiểm kê chéo.'
                    );
                }

                $warehouseQuery = $pdo->prepare(
                    'SELECT id, status, is_audit_locked
                     FROM warehouses
                     WHERE id = :id FOR UPDATE'
                );

                $warehouseQuery->execute(['id' => $warehouseId]);
                $warehouse = $warehouseQuery->fetch();

                if (
                    $warehouse === false
                    || $warehouse['status'] !== 'ACTIVE'
                    || (int) $warehouse['is_audit_locked'] === 1
                ) {

                    throw new DomainException(
                        'Kho không hoạt động hoặc đang có đợt kiểm kê chưa kết thúc.'
                    );
                }

                $activeAuditQuery = $pdo->prepare(
                    "SELECT id FROM inventory_audits
                     WHERE warehouse_id = :warehouse_id
                       AND status IN (
                           'IN_PROGRESS',
                           'WAITING_MANAGER',
                           'WAITING_DIRECTOR'
                       )
                     LIMIT 1 FOR UPDATE"
                );

                $activeAuditQuery->execute([
                    'warehouse_id' => $warehouseId
                ]);

                if ($activeAuditQuery->fetchColumn()) {
                    throw new DomainException(
                        'Kho đã có một biên bản kiểm kê đang xử lý.'
                    );
                }

                $auditCode = generateDocCode('KK');

                $insertAudit = $pdo->prepare(
                    "INSERT INTO inventory_audits
                        (batch_id, audit_code, warehouse_id,
                         title, audit_date, locked_at,
                         created_by, counter_user_id, status)
                     VALUES
                        (:batch_id, :audit_code, :warehouse_id,
                         :title, :audit_date, NOW(),
                         :created_by, :counter_user_id, 'IN_PROGRESS')"
                );

                $insertAudit->execute([
                    'batch_id' => $batchId,
                    'audit_code' => $auditCode,
                    'warehouse_id' => $warehouseId,
                    'title' => $title,
                    'audit_date' => $auditDate,
                    'created_by' => currentUser()['id'],
                    'counter_user_id' => (int) $assignedCounter['id'],
                ]);

                $newAuditId = (int) $pdo->lastInsertId();

                $snapshot = $pdo->prepare(
                    'INSERT INTO inventory_audit_items
                        (audit_id, product_id, lot_id,
                         location_id, system_quantity)
                     SELECT :audit_id, product_id, lot_id,
                            location_id, quantity
                     FROM inventory
                     WHERE warehouse_id = :warehouse_id
                       AND quantity > 0'
                );

                $snapshot->execute([
                    'audit_id' => $newAuditId,
                    'warehouse_id' => $warehouseId
                ]);

                if ($snapshot->rowCount() === 0 && !$isPeriodicBatch) {
                    throw new DomainException(
                        'Kho chưa có tồn kho để kiểm kê.'
                    );
                }

                $pdo->prepare(
                    'UPDATE warehouses
                     SET is_audit_locked = 1
                     WHERE id = :id'
                )->execute(['id' => $warehouseId]);

                logStatusHistory(
                    $pdo,
                    'INVENTORY_AUDIT',
                    $auditCode,
                    null,
                    'IN_PROGRESS',
                    'Kho'
                );

                logAudit(
                    $pdo,
                    'CREATE',
                    'INVENTORY_AUDIT',
                    (string) $newAuditId,
                    [
                        'audit_code' => $auditCode,
                        'warehouse_id' => $warehouseId,
                        'counter_user_id' => (int) $assignedCounter['id'],
                    ]
                );

                $pdo->commit();

                $flashType = 'success';
                $flashText = $snapshot->rowCount() === 0
                    ? 'Đã tạo biên bản ' . $auditCode
                        . ' (người kiểm kê chéo: ' . $assignedCounter['fullname'] . ' - ' . $assignedCounter['username'] . ')'
                        . ' cho kho hiện chưa có tồn kho trong đợt định kỳ và tạm khóa giao dịch.'
                    : 'Đã tạo biên bản ' . $auditCode
                        . ' và phân công kiểm kê chéo cho ' . $assignedCounter['fullname'] . ' (' . $assignedCounter['username'] . '). Hệ thống đã tạm khóa giao dịch tại kho.';
                }

            } elseif ($action === 'add_unidentified') {

                if (!hasRole(ROLE_STAFF, ROLE_QC) || $auditId === false) {
                    throw new DomainException(
                        'Bạn không có quyền ghi nhận hàng chưa xác định.'
                    );
                }

                $productId = filter_var(
                    $_POST['product_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                $locationId = filter_var(
                    $_POST['location_id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                $quantity = $_POST['actual_quantity'] ?? null;

                $reason = trim(
                    is_string($_POST['discrepancy_reason'] ?? null)
                    ? $_POST['discrepancy_reason'] : ''
                );

                if (
                    $productId === false
                    || $locationId === false
                    || !is_string($quantity)
                    || !preg_match('/^\d+$/D', $quantity)
                    || (float) $quantity <= 0
                    || (float) $quantity > 1000000000
                    || $reason === ''
                    || mb_strlen($reason, 'UTF-8') > 255
                ) {

                    throw new DomainException(
                        'Thông tin hàng chưa xác định không hợp lệ.'
                    );
                }

                $pdo->beginTransaction();

                $auditQuery = $pdo->prepare(
                    'SELECT audit_code, warehouse_id, counter_user_id, status
                     FROM inventory_audits
                     WHERE id = :id FOR UPDATE'
                );

                $auditQuery->execute(['id' => $auditId]);
                $audit = $auditQuery->fetch();

                if ($audit === false || $audit['status'] !== 'IN_PROGRESS') {
                    throw new DomainException(
                        'Biên bản không còn ở trạng thái đang kiểm đếm.'
                    );
                }

                assertAuditCounterAccess(
                    $audit,
                    currentUser()
                );

                $locationQuery = $pdo->prepare(
                    'SELECT id FROM warehouse_locations
                     WHERE id = :location_id
                       AND warehouse_id = :warehouse_id
                       AND status = 1 FOR UPDATE'
                );

                $locationQuery->execute([
                    'location_id' => $locationId,
                    'warehouse_id' => $audit['warehouse_id']
                ]);

                if (!$locationQuery->fetchColumn()) {
                    throw new DomainException(
                        'Vị trí phải thuộc kho đang kiểm kê và đang hoạt động.'
                    );
                }

                $duplicateQuery = $pdo->prepare(
                    'SELECT id FROM inventory_audit_items
                     WHERE audit_id = :audit_id
                       AND product_id = :product_id
                       AND location_id = :location_id
                       AND lot_id IS NULL
                     LIMIT 1 FOR UPDATE'
                );

                $duplicateQuery->execute([
                    'audit_id' => $auditId,
                    'product_id' => $productId,
                    'location_id' => $locationId
                ]);

                if ($duplicateQuery->fetchColumn()) {
                    throw new DomainException(
                        'Mặt hàng chưa xác định này đã được ghi nhận tại vị trí đã chọn.'
                    );
                }

                $productQuery = $pdo->prepare(
                    "SELECT id FROM products
                     WHERE id = :id AND status = 'ACTIVE'"
                );

                $productQuery->execute(['id' => $productId]);

                if (!$productQuery->fetchColumn()) {
                    throw new DomainException(
                        'Mặt hàng không tồn tại hoặc đã ngừng sử dụng.'
                    );
                }

                $pdo->prepare(
                    "INSERT INTO inventory_audit_items
                        (audit_id, product_id, lot_id, location_id,
                         system_quantity, actual_quantity,
                         item_condition, discrepancy_reason,
                         recommended_action)
                     VALUES
                        (:audit_id, :product_id, NULL, :location_id,
                         0, :actual_quantity, 'UNIDENTIFIED',
                         :reason,
                         'Giữ riêng; không đưa vào tồn kho khả dụng cho đến khi xác minh nguồn gốc và chất lượng.')"
                )->execute([
                            'audit_id' => $auditId,
                            'product_id' => $productId,
                            'location_id' => $locationId,
                            'actual_quantity' => filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false ? (int) $quantity : throw new DomainException('So luong phai la so nguyen duong.'),
                            'reason' => $reason,
                        ]);

                logAudit(
                    $pdo,
                    'CREATE',
                    'INVENTORY_AUDIT_ITEM',
                    (string) $auditId,
                    [
                        'item_condition' => 'UNIDENTIFIED',
                        'product_id' => $productId
                    ]
                );

                $pdo->commit();

                $flashType = 'success';
                $flashText = 'Đã ghi nhận hàng chưa xác định riêng; số lượng này không được cộng vào tồn kho.';

            } elseif ($action === 'save_counts') {

                if (!hasRole(ROLE_STAFF, ROLE_QC)) {
                    throw new DomainException(
                        'Chỉ nhân viên kiểm kê chéo hoặc QA/QC được phân công mới được nhập số đếm.'
                    );
                }

                if (
                    $auditId === false
                    || (isset($_POST['items']) && !is_array($_POST['items']))
                ) {

                    throw new DomainException(
                        'Danh sách kết quả kiểm kê không hợp lệ.'
                    );
                }

                $pdo->beginTransaction();

                $auditQuery = $pdo->prepare(
                    'SELECT audit_code, warehouse_id, counter_user_id, status
                     FROM inventory_audits
                     WHERE id = :id FOR UPDATE'
                );

                $auditQuery->execute(['id' => $auditId]);
                $audit = $auditQuery->fetch();

                if ($audit === false || $audit['status'] !== 'IN_PROGRESS') {
                    throw new DomainException(
                        'Biên bản không còn ở trạng thái đang kiểm đếm.'
                    );
                }

                assertAuditCounterAccess(
                    $audit,
                    currentUser()
                );

                $existingCountQuery = $pdo->prepare(
                    'SELECT COUNT(*) FROM inventory_audit_items
                     WHERE audit_id = :id FOR UPDATE'
                );
                $existingCountQuery->execute(['id' => $auditId]);
                $existingItemCount = (int) $existingCountQuery->fetchColumn();

                $submittedItems = $_POST['items'] ?? [];

                if ($existingItemCount === 0) {

                    if ($submittedItems !== []) {
                        throw new DomainException(
                            'Biên bản kho trống không có dòng hàng để cập nhật.'
                        );
                    }

                } else {

                    if ($submittedItems === []) {
                        throw new DomainException(
                            'Danh sách kết quả kiểm kê không hợp lệ.'
                        );
                    }

                    $updateItem = $pdo->prepare(
                        'UPDATE inventory_audit_items
                         SET actual_quantity = :actual_quantity,
                             item_condition = :item_condition,
                             discrepancy_reason = :reason,
                             recommended_action = :action
                         WHERE id = :item_id
                           AND audit_id = :audit_id'
                    );

                    $ownedItemQuery = $pdo->prepare(
                        'SELECT id FROM inventory_audit_items
                         WHERE id = :item_id
                           AND audit_id = :audit_id
                         FOR UPDATE'
                    );

                    $submittedItemIds = [];

                    foreach ($submittedItems as $itemId => $values) {

                        if (
                            !ctype_digit((string) $itemId)
                            || !is_array($values)
                        ) {

                            throw new DomainException(
                                'Dòng kiểm kê không hợp lệ.'
                            );
                        }

                        if (isset($submittedItemIds[(int) $itemId])) {
                            throw new DomainException(
                                'Dòng kiểm kê bị trùng.'
                            );
                        }

                        $submittedItemIds[(int) $itemId] = true;

                        $actual = $values['actual_quantity'] ?? null;
                        $condition = $values['item_condition'] ?? 'NORMAL';

                        $reason = trim(
                            is_string($values['discrepancy_reason'] ?? null)
                            ? $values['discrepancy_reason'] : ''
                        );

                        $recommendedAction = trim(
                            is_string($values['recommended_action'] ?? null)
                            ? $values['recommended_action'] : ''
                        );

                        if (
                            !is_string($actual)
                            || !preg_match('/^\d+$/D', $actual)
                            || (float) $actual > 1000000000
                            || !in_array(
                                $condition,
                                [
                                    'NORMAL',
                                    'DAMAGED',
                                    'EXPIRED',
                                    'UNIDENTIFIED'
                                ],
                                true
                            )
                            || mb_strlen($reason, 'UTF-8') > 255
                            || mb_strlen($recommendedAction, 'UTF-8') > 2000
                        ) {

                            throw new DomainException(
                                'Số lượng, tình trạng hoặc ghi chú kiểm kê không hợp lệ.'
                            );
                        }

                        $ownedItemQuery->execute([
                            'item_id' => (int) $itemId,
                            'audit_id' => $auditId
                        ]);

                        if (!$ownedItemQuery->fetchColumn()) {
                            throw new DomainException(
                                'Có dòng kiểm kê không thuộc biên bản này.'
                            );
                        }

                        $updateItem->execute([
                            'actual_quantity' => (int) $actual,
                            'item_condition' => $condition,
                            'reason' => $reason !== '' ? $reason : null,
                            'action' => $recommendedAction !== ''
                                ? $recommendedAction : null,
                            'item_id' => (int) $itemId,
                            'audit_id' => $auditId,
                        ]);
                    }

                    // Kiểm tra đã nhập đầy đủ số lượng kiểm đếm.
                    $countQuery = $pdo->prepare(
                        'SELECT COUNT(*) AS total_items,
                                SUM(actual_quantity IS NULL) AS missing_items
                         FROM inventory_audit_items
                         WHERE audit_id = :id'
                    );

                    $countQuery->execute(['id' => $auditId]);
                    $counts = $countQuery->fetch();

                    if (
                        (int) $counts['total_items'] === 0
                        || count($submittedItemIds) !== (int) $counts['total_items']
                        || (int) $counts['missing_items'] > 0
                    ) {

                        throw new DomainException(
                            'Kết quả kiểm kê chưa đầy đủ, vui lòng kiểm tra lại.'
                        );
                    }
                }

                // Lưu biên bản và tự động gửi Quản lý kho xác minh.
                $submitAudit = $pdo->prepare(
                    "UPDATE inventory_audits
                     SET status = 'WAITING_MANAGER'
                     WHERE id = :id
                       AND status = 'IN_PROGRESS'"
                );

                $submitAudit->execute(['id' => $auditId]);

                if ($submitAudit->rowCount() !== 1) {
                    throw new DomainException(
                        'Biên bản vừa được cập nhật. Vui lòng tải lại trang.'
                    );
                }

                logAudit(
                    $pdo,
                    'UPDATE',
                    'INVENTORY_AUDIT',
                    (string) $auditId,
                    ['event' => $existingItemCount === 0 ? 'EMPTY_CONFIRMED' : 'COUNT_CAPTURED']
                );

                logStatusHistory(
                    $pdo,
                    'INVENTORY_AUDIT',
                    $audit['audit_code'],
                    'IN_PROGRESS',
                    'WAITING_MANAGER',
                    'Ban kiểm kê'
                );

                logAudit(
                    $pdo,
                    'SUBMIT',
                    'INVENTORY_AUDIT',
                    (string) $auditId
                );

                $pdo->commit();

                $flashType = 'success';
                $flashText = 'Lập biên bản kiểm kê thành công. Biên bản đang chờ Quản lý kho xác minh.';

            } else {

                if (!hasRole(ROLE_MANAGER) || $auditId === false) {
                    throw new DomainException(
                        'Chỉ Quản lý kho mới được xác minh biên bản.'
                    );
                }

                $pdo->beginTransaction();

                $auditQuery = $pdo->prepare(
                    'SELECT audit_code, warehouse_id, status
                     FROM inventory_audits
                     WHERE id = :id FOR UPDATE'
                );

                $auditQuery->execute(['id' => $auditId]);
                $audit = $auditQuery->fetch();

                if ($audit === false || $audit['status'] !== 'WAITING_MANAGER') {
                    throw new DomainException(
                        'Biên bản không còn ở trạng thái chờ xác minh.'
                    );
                }

                $missingQuery = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM inventory_audit_items
                     WHERE audit_id = :id
                       AND actual_quantity IS NULL'
                );

                $missingQuery->execute(['id' => $auditId]);

                if ((int) $missingQuery->fetchColumn() > 0) {
                    throw new DomainException(
                        'Biên bản còn dòng chưa được kiểm đếm.'
                    );
                }

                $pdo->prepare(
                    "UPDATE inventory_audits
                     SET status = 'WAITING_DIRECTOR',
                         verified_by = :user_id
                     WHERE id = :id"
                )->execute([
                            'user_id' => currentUser()['id'],
                            'id' => $auditId
                        ]);

                logStatusHistory(
                    $pdo,
                    'INVENTORY_AUDIT',
                    $audit['audit_code'],
                    'WAITING_MANAGER',
                    'WAITING_DIRECTOR',
                    'Quản lý kho'
                );

                logAudit(
                    $pdo,
                    'VERIFY',
                    'INVENTORY_AUDIT',
                    (string) $auditId
                );

                $pdo->commit();

                $flashType = 'success';
                $flashText = 'Đã xác minh biên bản và chuyển Ban Giám đốc phê duyệt.';
            }

        } catch (DomainException $exception) {

            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $flashType = 'warning';
            $flashText = $exception->getMessage();

        } catch (Throwable $exception) {

            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Inventory audit workflow failed: '
                . $exception->getMessage()
            );

            $flashText = 'Không thể cập nhật biên bản do lỗi hệ thống. Giao dịch đã được hoàn tác.';
        }

        setFlashMessage($flashType, $flashText);
        header('Location: ' . BASE_URL . '/pages/audits/');
        exit;
    }

    if (!hasRole(ROLE_DIRECTOR)) {

        $flashType = 'warning';
        $flashText = 'Chỉ Ban Giám đốc mới có quyền phê duyệt hoặc từ chối biên bản kiểm kê.';

    } elseif (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {

        $flashType = 'warning';
        $flashText = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang và thử lại.';

    } elseif ($auditId === false || !in_array($action, ['approve', 'reject'], true)) {

        $flashType = 'warning';
        $flashText = 'Thông tin biên bản hoặc thao tác không hợp lệ.';

    } elseif ($pdo === null) {

        $flashText = 'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra MySQL.';

    } elseif (
        $action === 'reject'
        && (!is_string($submittedReason) || trim($submittedReason) === '')
    ) {

        $flashType = 'warning';
        $flashText = 'Vui lòng nhập lý do từ chối.';

    } else {

        $mailRecipient = null;
        $mailSubject = null;
        $mailBody = null;

        try {

            $pdo->beginTransaction();

            $auditQuery = $pdo->prepare(
                'SELECT id, batch_id, audit_code, title,
                        warehouse_id, created_by,
                        verified_by, status
                 FROM inventory_audits
                 WHERE id = :id
                 FOR UPDATE'
            );

            $auditQuery->execute(['id' => $auditId]);
            $audit = $auditQuery->fetch();

            if ($audit === false) {
                throw new DomainException(
                    'Không tìm thấy biên bản kiểm kê.'
                );
            }

            if (
                $audit['status'] !== 'WAITING_DIRECTOR'
                || $audit['verified_by'] === null
            ) {

                throw new DomainException(
                    'Biên bản không còn ở trạng thái chờ Ban Giám đốc duyệt hoặc chưa được Quản lý kho xác minh.'
                );
            }

            if ($action === 'approve') {

                $itemsQuery = $pdo->prepare(
                    'SELECT ai.id,
                            ai.product_id,
                            ai.lot_id,
                            ai.location_id,
                            ai.item_condition,
                            ai.system_quantity,
                            ai.actual_quantity,
                            ai.discrepancy_reason,
                            ai.recommended_action,
                            p.sku,
                            p.name AS product_name,
                            p.unit,
                            l.lot_number,
                            wl.location_code,
                            wl.warehouse_id AS location_warehouse_id
                     FROM inventory_audit_items ai
                     INNER JOIN products p
                        ON p.id = ai.product_id
                     LEFT JOIN product_lots l
                        ON l.id = ai.lot_id
                     INNER JOIN warehouse_locations wl
                        ON wl.id = ai.location_id
                     WHERE ai.audit_id = :audit_id
                     ORDER BY ai.id
                     FOR UPDATE'
                );

                $itemsQuery->execute(['audit_id' => $auditId]);
                $items = $itemsQuery->fetchAll();

                $auditChanges = [];

                if ($items === []) {
                    $isPeriodicEmptyAllowed = false;
                    if ($audit['batch_id'] !== null) {
                        $btQuery = $pdo->prepare(
                            'SELECT audit_type FROM audit_batches WHERE id = :id'
                        );
                        $btQuery->execute(['id' => $audit['batch_id']]);
                        $isPeriodicEmptyAllowed = $btQuery->fetchColumn() === 'PERIODIC';
                    }

                    if (!$isPeriodicEmptyAllowed) {
                        throw new DomainException(
                            'Biên bản chưa có dòng hàng kiểm kê để phê duyệt.'
                        );
                    }
                } else {

                $stockQuery = $pdo->prepare(
                    'SELECT id, quantity, reserved_quantity
                     FROM inventory
                     WHERE warehouse_id = :warehouse_id
                       AND location_id = :location_id
                       AND product_id = :product_id
                       AND lot_id = :lot_id
                     FOR UPDATE'
                );

                $adjustments = [];
                $checkedPositions = [];

                foreach ($items as $item) {

                    if (
                        (int) $item['location_warehouse_id']
                        !== (int) $audit['warehouse_id']
                    ) {

                        throw new DomainException(
                            'Vị trí lưu trữ trong biên bản không thuộc kho đang kiểm kê.'
                        );
                    }

                    if (
                        $item['actual_quantity'] === null
                        || (float) $item['system_quantity'] < 0
                        || (float) $item['actual_quantity'] < 0
                    ) {

                        throw new DomainException(
                            'Số lượng kiểm kê không hợp lệ.'
                        );
                    }

                    $positionKey = implode(':', [
                        $item['product_id'],
                        $item['lot_id'],
                        $item['location_id'],
                    ]);

                    if (isset($checkedPositions[$positionKey])) {
                        throw new DomainException(
                            'Biên bản có dòng hàng trùng vị trí tồn kho. Vui lòng chỉnh sửa biên bản trước khi duyệt.'
                        );
                    }

                    $checkedPositions[$positionKey] = true;

                    if ($item['lot_id'] === null) {

                        if (
                            $item['item_condition'] !== 'UNIDENTIFIED'
                            || abs((float) $item['system_quantity']) > 0.0005
                            || trim((string) $item['discrepancy_reason']) === ''
                        ) {

                            throw new DomainException(
                                'Dòng chưa xác định lô phải được ghi nhận riêng với tồn sổ bằng 0 và có lý do.'
                            );
                        }

                        $adjustments[] = [
                            'item' => $item,
                            'stock_id' => null,
                            'current_quantity' => 0.0,
                            'actual_quantity' => round(
                                (float) $item['actual_quantity'],
                                3
                            ),
                            'unidentified' => true,
                        ];

                        continue;
                    }

                    $stockQuery->execute([
                        'warehouse_id' => $audit['warehouse_id'],
                        'location_id' => $item['location_id'],
                        'product_id' => $item['product_id'],
                        'lot_id' => $item['lot_id'],
                    ]);

                    $stock = $stockQuery->fetch();

                    $currentQuantity = $stock === false
                        ? 0.0 : (float) $stock['quantity'];

                    if (
                        abs(
                            $currentQuantity
                            - (float) $item['system_quantity']
                        ) > 0.0005
                    ) {

                        throw new DomainException(
                            'Dữ liệu tồn kho đã biến động, vui lòng làm mới biên bản'
                        );
                    }

                    if (
                        $stock !== false
                        && (float) $item['actual_quantity'] + 0.0005
                        < (float) $stock['reserved_quantity']
                    ) {

                        throw new DomainException(
                            'Số lượng thực đếm thấp hơn lượng hàng đã được giữ cho phiếu xuất. Vui lòng xử lý các phiếu đang giữ hàng trước.'
                        );
                    }

                    $adjustments[] = [
                        'item' => $item,
                        'stock_id' => $stock === false
                            ? null : (int) $stock['id'],
                        'current_quantity' => $currentQuantity,
                        'actual_quantity' => round(
                            (float) $item['actual_quantity'],
                            3
                        ),
                        'unidentified' => false,
                    ];
                }

                $updateStock = $pdo->prepare(
                    'UPDATE inventory
                     SET quantity = :quantity
                     WHERE id = :id'
                );

                $insertStock = $pdo->prepare(
                    'INSERT INTO inventory
                        (warehouse_id, location_id,
                         product_id, lot_id, quantity)
                     VALUES
                        (:warehouse_id, :location_id,
                         :product_id, :lot_id, :quantity)'
                );

                $auditChanges = [];

                foreach ($adjustments as $adjustment) {

                    $item = $adjustment['item'];
                    $actualQuantity = $adjustment['actual_quantity'];

                    if ($adjustment['unidentified']) {

                        $auditChanges[] = [
                            'sku' => $item['sku'],
                            'unidentified_quantity' => $actualQuantity,
                            'stock_adjusted' => false,
                        ];

                        continue;
                    }

                    if ($adjustment['stock_id'] !== null) {

                        $updateStock->execute([
                            'quantity' => $actualQuantity,
                            'id' => $adjustment['stock_id'],
                        ]);

                    } elseif ($actualQuantity > 0) {

                        $insertStock->execute([
                            'warehouse_id' => $audit['warehouse_id'],
                            'location_id' => $item['location_id'],
                            'product_id' => $item['product_id'],
                            'lot_id' => $item['lot_id'],
                            'quantity' => $actualQuantity,
                        ]);
                    }

                    if (
                        abs(
                            $adjustment['current_quantity'] - $actualQuantity
                        ) > 0.0005
                    ) {

                        recordStockMovement(
                            $pdo,
                            'ADJUSTMENT',
                            (int) $audit['warehouse_id'],
                            (int) $item['location_id'],
                            (int) $item['product_id'],
                            (int) $item['lot_id'],
                            (float) $adjustment['current_quantity'],
                            (float) $actualQuantity,
                            'INVENTORY_AUDIT',
                            (int) $auditId,
                            $audit['audit_code'],
                            $item['discrepancy_reason']
                        );
                    }

                    if (
                        abs(
                            $adjustment['current_quantity'] - $actualQuantity
                        ) > 0.0005
                    ) {

                        $auditChanges[] = [
                            'sku' => $item['sku'],
                            'from' => $adjustment['current_quantity'],
                            'to' => $actualQuantity,
                        ];

                        $adjustmentInsert = $pdo->prepare(
                            'INSERT INTO inventory_adjustments
                                (adjustment_code, audit_id,
                                 warehouse_id, location_id,
                                 product_id, lot_id,
                                 adjustment_type,
                                 quantity_before,
                                 quantity_after,
                                 quantity_delta,
                                 reason, created_by)
                             VALUES
                                (:code, :audit_id,
                                 :warehouse_id, :location_id,
                                 :product_id, :lot_id,
                                 :type, :before_qty,
                                 :after_qty, :delta_qty,
                                 :reason, :created_by)'
                        );

                        $adjustmentInsert->execute([
                            'code' => generateDocCode('KKDC'),
                            'audit_id' => $auditId,
                            'warehouse_id' => $audit['warehouse_id'],
                            'location_id' => $item['location_id'],
                            'product_id' => $item['product_id'],
                            'lot_id' => $item['lot_id'],
                            'type' => $actualQuantity > $adjustment['current_quantity']
                                ? 'INCREASE' : 'DECREASE',
                            'before_qty' => $adjustment['current_quantity'],
                            'after_qty' => $actualQuantity,
                            'delta_qty' => $actualQuantity
                                - $adjustment['current_quantity'],
                            'reason' => $item['discrepancy_reason'],
                            'created_by' => currentUser()['id'],
                        ]);
                    }
                }
                }

                $approve = $pdo->prepare(
                    "UPDATE inventory_audits
                     SET status = 'APPROVED',
                         approved_by_director = :user_id,
                         approved_at = NOW()
                     WHERE id = :id
                       AND status = 'WAITING_DIRECTOR'"
                );

                $approve->execute([
                    'user_id' => currentUser()['id'],
                    'id' => $auditId
                ]);

                if ($approve->rowCount() !== 1) {
                    throw new DomainException(
                        'Biên bản vừa được xử lý bởi người dùng khác. Vui lòng tải lại danh sách.'
                    );
                }

                $pdo->prepare(
                    'UPDATE warehouses
                     SET is_audit_locked = 0
                     WHERE id = :warehouse_id'
                )->execute([
                            'warehouse_id' => $audit['warehouse_id']
                        ]);

                logStatusHistory(
                    $pdo,
                    'INVENTORY_AUDIT',
                    $audit['audit_code'],
                    'WAITING_DIRECTOR',
                    'APPROVED',
                    'Ban Giám đốc'
                );

                $logDetails = json_encode(
                    [
                        'audit_code' => $audit['audit_code'],
                        'inventory_adjustments' => $auditChanges,
                    ],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                $log = $pdo->prepare(
                    "INSERT INTO audit_logs
                        (user_id, action, module, record_id,
                         ip_address, user_agent, details)
                     VALUES
                        (:user_id, 'APPROVE', 'INVENTORY_AUDIT',
                         :record_id, :ip_address,
                         :user_agent, :details)"
                );

                $log->execute([
                    'user_id' => currentUser()['id'],
                    'record_id' => (string) $auditId,
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    'details' => $logDetails,
                ]);

                $pdo->commit();

                $flashType = 'success';
                $flashText = 'Phê duyệt biên bản kiểm kê thành công.';

            } else {

                $reason = trim($submittedReason);

                if (mb_strlen($reason, 'UTF-8') > 2000) {
                    throw new DomainException(
                        'Lý do từ chối không được vượt quá 2.000 ký tự.'
                    );
                }

                $recipientQuery = $pdo->prepare(
                    'SELECT fullname, email
                     FROM users WHERE id = :id'
                );

                $recipientQuery->execute([
                    'id' => $audit['created_by']
                ]);

                $recipient = $recipientQuery->fetch();

                $reject = $pdo->prepare(
                    "UPDATE inventory_audits
                     SET status = 'REJECTED',
                         rejected_by_director = :user_id,
                         rejected_at = NOW(),
                         rejection_reason = :reason
                     WHERE id = :id
                       AND status = 'WAITING_DIRECTOR'"
                );

                $reject->execute([
                    'user_id' => currentUser()['id'],
                    'reason' => $reason,
                    'id' => $auditId,
                ]);

                if ($reject->rowCount() !== 1) {
                    throw new DomainException(
                        'Biên bản vừa được xử lý bởi người dùng khác. Vui lòng tải lại danh sách.'
                    );
                }

                $pdo->prepare(
                    'UPDATE warehouses
                     SET is_audit_locked = 0
                     WHERE id = :warehouse_id'
                )->execute([
                            'warehouse_id' => $audit['warehouse_id']
                        ]);

                logStatusHistory(
                    $pdo,
                    'INVENTORY_AUDIT',
                    $audit['audit_code'],
                    'WAITING_DIRECTOR',
                    'REJECTED',
                    'Ban Giám đốc',
                    $reason
                );

                $notification = $pdo->prepare(
                    'INSERT INTO in_app_notifications
                        (user_id, audit_id, title, message)
                     VALUES
                        (:user_id, :audit_id, :title, :message)'
                );

                $notification->execute([
                    'user_id' => $audit['created_by'],
                    'audit_id' => $auditId,
                    'title' => 'Biên bản kiểm kê bị từ chối',
                    'message' => 'Biên bản '
                        . $audit['audit_code']
                        . ' bị từ chối. Lý do: '
                        . $reason,
                ]);

                $log = $pdo->prepare(
                    "INSERT INTO audit_logs
                        (user_id, action, module, record_id,
                         ip_address, user_agent, details)
                     VALUES
                        (:user_id, 'REJECT', 'INVENTORY_AUDIT',
                         :record_id, :ip_address,
                         :user_agent, :details)"
                );

                $log->execute([
                    'user_id' => currentUser()['id'],
                    'record_id' => (string) $auditId,
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    'details' => json_encode(
                        [
                            'audit_code' => $audit['audit_code'],
                            'rejection_reason' => $reason,
                        ],
                        JSON_UNESCAPED_UNICODE
                        | JSON_UNESCAPED_SLASHES
                    ),
                ]);

                if (
                    $recipient !== false
                    && filter_var(
                        $recipient['email'],
                        FILTER_VALIDATE_EMAIL
                    )
                ) {

                    $mailRecipient = $recipient['email'];

                    $mailSubject = '=?UTF-8?B?' .
                        base64_encode(
                            'Biên bản kiểm kê bị từ chối - '
                            . $audit['audit_code']
                        ) . '?=';

                    $mailBody = "Xin chào "
                        . $recipient['fullname']
                        . ",\r\n\r\n"
                        . "Biên bản kiểm kê "
                        . $audit['audit_code']
                        . " (" . $audit['title'] . ") đã bị từ chối.\r\n"
                        . "Lý do: " . $reason . "\r\n\r\n"
                        . "Vui lòng đăng nhập hệ thống để xem và xử lý lại biên bản.";
                }

                $pdo->commit();

                $flashType = 'success';
                $flashText = 'Đã từ chối biên bản kiểm kê và tạo thông báo trong hệ thống.';

                if ($mailRecipient === null) {

                    $flashType = 'warning';
                    $flashText .= ' Không gửi được email vì người lập biên bản chưa có địa chỉ email hợp lệ.';

                } else {

                    try {

                        $mailSent = mail(
                            $mailRecipient,
                            $mailSubject,
                            $mailBody,
                            "From: Coca-Cola WMS <noreply@factory.com>\r\nContent-Type: text/plain; charset=UTF-8"
                        );

                    } catch (Throwable $mailException) {

                        $mailSent = false;

                        error_log(
                            'Inventory audit rejection email failed for audit '
                            . $auditId
                            . ': '
                            . $mailException->getMessage()
                        );
                    }

                    if (!$mailSent) {

                        error_log(
                            'Inventory audit rejection email could not be sent for audit '
                            . $auditId
                            . '.'
                        );

                        $flashType = 'warning';

                        $flashText .= ' Email chưa gửi được; vui lòng kiểm tra cấu hình SMTP của PHP.';

                    } else {

                        $flashText = 'Đã từ chối biên bản và gửi thông báo trong hệ thống cùng email nội bộ.';
                    }
                }
            }

        } catch (DomainException $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $flashType = 'warning';
            $flashText = $exception->getMessage();

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Inventory audit decision failed for audit '
                . $auditId
                . ': '
                . $exception->getMessage()
            );

            $flashText = 'Không thể xử lý biên bản do lỗi hệ thống. Giao dịch đã được hoàn tác; vui lòng thử lại.';
        }
    }

    setFlashMessage($flashType, $flashText);
    header('Location: ' . BASE_URL . '/pages/audits/');
    exit;
}

$flashMessage = consumeFlashMessage();
$pageError = $batchActivationError;

$audits = [];
$notifications = [];
$auditWarehouses = [];
$auditBatches = [];
$auditBatchRows = [];
$auditProducts = [];
$auditLocations = [];

if ($pdo === null) {

    $pageError = 'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra MySQL.';

} else {

    try {

        $activeWarehouseCount = 0;

        if (hasRole(ROLE_DIRECTOR, ROLE_MANAGER)) {

            $activeWarehouseCount = (int) $pdo->query(
                "SELECT COUNT(*) FROM warehouses WHERE status = 'ACTIVE'"
            )->fetchColumn();

            $auditBatchRows = $pdo->query(
                "SELECT b.id,
                        b.batch_code,
                        b.title,
                        b.audit_type,
                        b.start_date,
                        b.end_date,
                        b.approval_deadline,
                        b.status,
                        b.notes,
                        u.fullname AS creator_name,

                        (SELECT COUNT(*)
                         FROM inventory_audits a
                         WHERE a.batch_id = b.id) AS audit_count,

                        (SELECT COUNT(*)
                         FROM inventory_audits a
                         WHERE a.batch_id = b.id
                           AND a.status IN (
                               'IN_PROGRESS',
                               'WAITING_MANAGER',
                               'WAITING_DIRECTOR'
                           )) AS open_audit_count,

                        (SELECT COUNT(DISTINCT a.warehouse_id)
                         FROM inventory_audits a
                         WHERE a.batch_id = b.id
                           AND a.status IN ('APPROVED', 'BALANCED')) AS approved_warehouse_count

                 FROM audit_batches b
                 JOIN users u ON u.id = b.created_by
                 ORDER BY b.start_date DESC, b.id DESC"
            )->fetchAll();
        }

        $auditCounters = [];

        if (hasRole(ROLE_MANAGER)) {

            $auditWarehouses = $pdo->query(
                "SELECT id, code, name
                 FROM warehouses
                 WHERE status = 'ACTIVE'
                 ORDER BY code"
            )->fetchAll();

            $auditCounters = $pdo->query(
                "SELECT u.id,
                        u.username,
                        u.fullname,
                        u.warehouse_id,
                        r.code AS role_code,
                        w.code AS warehouse_code
                 FROM users u
                 INNER JOIN roles r ON r.id = u.role_id
                 LEFT JOIN warehouses w ON w.id = u.warehouse_id
                 WHERE u.is_active = 1
                   AND (
                       (r.code = 'staff' AND u.warehouse_id IS NOT NULL)
                       OR r.code = 'qc'
                   )
                 ORDER BY r.code = 'qc' DESC, w.code ASC, u.username ASC"
            )->fetchAll();

            $auditBatches = $pdo->query(
                "SELECT id, batch_code, title, audit_type
                 FROM audit_batches
                 WHERE status = 'IN_PROGRESS'
                   AND start_date <= CURDATE()
                   AND (
                       end_date IS NULL
                       OR end_date >= CURDATE()
                   )
                 ORDER BY start_date DESC"
            )->fetchAll();
        }

        $staffWarehouse = staffWarehouseId();

        if (hasRole(ROLE_STAFF, ROLE_QC, ROLE_MANAGER)) {

            $auditProducts = $pdo->query(
                "SELECT id, sku, name, unit
                 FROM products
                 WHERE status = 'ACTIVE'
                 ORDER BY sku"
            )->fetchAll();

            if (hasRole(ROLE_MANAGER)) {
                $auditLocations = $pdo->query(
                    'SELECT id, warehouse_id, location_code
                     FROM warehouse_locations
                     WHERE status = 1
                     ORDER BY location_code'
                )->fetchAll();
            } else {
                $locationQuery = $pdo->prepare(
                    "SELECT id, warehouse_id, location_code
                     FROM warehouse_locations
                     WHERE status = 1
                       AND warehouse_id IN (
                           SELECT DISTINCT warehouse_id
                           FROM inventory_audits
                           WHERE counter_user_id = :counter_user_id
                             AND status = 'IN_PROGRESS'
                       )
                     ORDER BY location_code"
                );
                $locationQuery->execute([
                    'counter_user_id' => currentUser()['id'],
                ]);
                $auditLocations = $locationQuery->fetchAll();
            }
        }

        $auditScopeWhere = '';
        $auditScopeParams = [];

        if (hasRole(ROLE_STAFF)) {
            $auditScopeWhere = ' WHERE (
                a.counter_user_id = :counter_user_id
                OR (a.counter_user_id IS NULL AND a.warehouse_id = :staff_warehouse_id)
            )';
            $auditScopeParams = [
                'counter_user_id' => currentUser()['id'],
                'staff_warehouse_id' => $staffWarehouse,
            ];
        } elseif (hasRole(ROLE_QC)) {
            $auditScopeWhere = ' WHERE a.counter_user_id = :counter_user_id';
            $auditScopeParams = [
                'counter_user_id' => currentUser()['id'],
            ];
        }

        $auditRowsQuery = $pdo->prepare(
            'SELECT a.id,
                    a.warehouse_id,
                    a.counter_user_id,
                    a.audit_code,
                    a.title,
                    a.audit_date,
                    a.status,
                    a.notes,
                    a.rejection_reason,
                    a.approved_at,
                    a.rejected_at,
                    ab.batch_code,
                    ab.title AS batch_title,
                    w.code AS warehouse_code,
                    w.name AS warehouse_name,
                    creator.fullname AS creator_name,
                    counter.fullname AS counter_name,
                    counter.username AS counter_username,
                    cw.code AS counter_warehouse_code,
                    verifier.fullname AS verifier_name,
                    approver.fullname AS approver_name,
                    rejector.fullname AS rejector_name,
                    ai.id AS item_id,
                    ai.system_quantity,
                    ai.actual_quantity,
                    ai.item_condition,
                    ai.discrepancy_reason,
                    ai.recommended_action,
                    p.sku,
                    p.name AS product_name,
                    p.unit,
                    l.lot_number,
                    wl.location_code
             FROM inventory_audits a
             INNER JOIN warehouses w
                ON w.id = a.warehouse_id
             LEFT JOIN audit_batches ab
                ON ab.id = a.batch_id
             INNER JOIN users creator
                ON creator.id = a.created_by
             LEFT JOIN users counter
                ON counter.id = a.counter_user_id
             LEFT JOIN warehouses cw
                ON cw.id = counter.warehouse_id
             LEFT JOIN users verifier
                ON verifier.id = a.verified_by
             LEFT JOIN users approver
                ON approver.id = a.approved_by_director
             LEFT JOIN users rejector
                ON rejector.id = a.rejected_by_director
             LEFT JOIN inventory_audit_items ai
                ON ai.audit_id = a.id
             LEFT JOIN products p
                ON p.id = ai.product_id
             LEFT JOIN product_lots l
                ON l.id = ai.lot_id
             LEFT JOIN warehouse_locations wl
                ON wl.id = ai.location_id'
            . $auditScopeWhere .
            ' ORDER BY CASE
                        WHEN a.status = \'WAITING_DIRECTOR\'
                        THEN 0 ELSE 1
                      END,
                      a.audit_date DESC,
                      a.id DESC'
        );

        $auditRowsQuery->execute($auditScopeParams);

        $auditRows = $auditRowsQuery->fetchAll();

        foreach ($auditRows as $row) {

            $id = (int) $row['id'];

            if (!isset($audits[$id])) {

                $audits[$id] = [
                    'id' => $id,
                    'warehouse_id' => (int) $row['warehouse_id'],
                    'counter_user_id' => $row['counter_user_id'] !== null
                        ? (int) $row['counter_user_id'] : null,
                    'audit_code' => $row['audit_code'],
                    'title' => $row['title'],
                    'batch_code' => $row['batch_code'],
                    'batch_title' => $row['batch_title'],
                    'audit_date' => $row['audit_date'],
                    'status' => $row['status'],
                    'notes' => $row['notes'],
                    'rejection_reason' => $row['rejection_reason'],
                    'approved_at' => $row['approved_at'],
                    'rejected_at' => $row['rejected_at'],
                    'warehouse_code' => $row['warehouse_code'],
                    'warehouse_name' => $row['warehouse_name'],
                    'creator_name' => $row['creator_name'],
                    'counter_name' => $row['counter_name'],
                    'counter_username' => $row['counter_username'],
                    'counter_warehouse_code' => $row['counter_warehouse_code'],
                    'verifier_name' => $row['verifier_name'],
                    'approver_name' => $row['approver_name'],
                    'rejector_name' => $row['rejector_name'],
                    'items' => [],
                ];
            }

            if ($row['item_id'] !== null) {

                $audits[$id]['items'][] = [
                    'id' => (int) $row['item_id'],
                    'sku' => $row['sku'],
                    'product_name' => $row['product_name'],
                    'unit' => $row['unit'],
                    'lot_number' => $row['lot_number'],
                    'location_code' => $row['location_code'],
                    'system_quantity' => (float) $row['system_quantity'],
                    'actual_quantity' => $row['actual_quantity'] === null
                        ? null : (float) $row['actual_quantity'],
                    'difference' => $row['actual_quantity'] === null
                        ? null
                        : (float) $row['actual_quantity']
                        - (float) $row['system_quantity'],
                    'item_condition' => $row['item_condition'],
                    'discrepancy_reason' => $row['discrepancy_reason'],
                    'recommended_action' => $row['recommended_action'],
                ];
            }
        }

        $notificationQuery = $pdo->prepare(
            'SELECT title, message, created_at
             FROM in_app_notifications
             WHERE user_id = :user_id
             ORDER BY created_at DESC
             LIMIT 10'
        );

        $notificationQuery->execute([
            'user_id' => currentUser()['id']
        ]);

        $notifications = $notificationQuery->fetchAll();

    } catch (Throwable $exception) {

        error_log(
            'Inventory audit page could not load data: '
            . $exception->getMessage()
        );

        $pageError = 'Không thể tải dữ liệu kiểm kê. Vui lòng kiểm tra cơ sở dữ liệu và cấu trúc bảng.';
    }
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';

$statusLabels = [
    'IN_PROGRESS' => ['Đang kiểm kê', 'secondary'],
    'WAITING_MANAGER' => ['Chờ Quản lý kho xác minh', 'info'],
    'WAITING_DIRECTOR' => ['Chờ Ban Giám đốc duyệt', 'warning'],
    'APPROVED' => ['Đã duyệt', 'success'],
    'BALANCED' => ['Đã duyệt', 'success'],
    'REJECTED' => ['Từ chối', 'danger'],
];

$batchStatusLabels = [
    'PLANNED' => ['Chờ bắt đầu', 'secondary'],
    'IN_PROGRESS' => ['Đang thực hiện', 'primary'],
    'COMPLETED' => ['Đã kết thúc', 'success'],
];

?>

<div class="page-container">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-3 border">

        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-clipboard-check text-warning me-2"></i>Kiểm Kê &amp; Cân Bằng Tồn Kho (FR-15)
            </h4>

            <div class="text-muted small">
                Ban Giám đốc tạo đợt → hệ thống tự bắt đầu theo lịch → Quản lý kho lập biên bản → hệ thống ghi nhận tồn
                trên sổ làm mốc và tạm khóa giao dịch → Ban kiểm kê đếm → Quản lý xác minh → Ban Giám đốc phê duyệt.
            </div>
        </div>

        <?php if (hasRole(ROLE_MANAGER, ROLE_DIRECTOR)): ?>

            <a class="btn btn-outline-primary" href="<?= BASE_URL ?>/pages/audits/report.php">

                <i class="fa-solid fa-chart-column me-1"></i>
                Báo cáo kiểm kê

            </a>

        <?php endif; ?>

    </div>


    <?php if (hasRole(ROLE_DIRECTOR, ROLE_MANAGER)): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white fw-bold">
                Các đợt kiểm kê
            </div>

            <div class="card-body">

                <?php if (hasRole(ROLE_DIRECTOR)): ?>

                    <form method="post" class="row g-3 align-items-end mb-4">

                        <?= csrfField() ?>

                        <input type="hidden" name="action" value="create_batch">

                        <div class="col-lg-3">

                            <label class="form-label">
                                Mã đợt
                            </label>

                            <input class="form-control" name="batch_code" maxlength="50"
                                pattern="DOT-KK-[A-Za-z0-9]+(-[A-Za-z0-9]+)*" placeholder="DOT-KK-2027-Q1" required>

                        </div>

                        <div class="col-lg-3">

                            <label class="form-label">
                                Tên đợt
                            </label>

                            <input class="form-control" name="batch_title" maxlength="200"
                                placeholder="Đợt kiểm kê định kỳ Quý 1/2027" required>

                        </div>

                        <div class="col-lg-2">

                            <label class="form-label">
                                Loại đợt
                            </label>

                            <select class="form-select" name="audit_type" required>

                                <option value="PERIODIC">
                                    Định kỳ
                                </option>

                                <option value="ADHOC">
                                    Đột xuất
                                </option>

                            </select>

                        </div>

                        <div class="col-lg-2">

                            <label class="form-label">
                                Bắt đầu
                            </label>

                            <input class="form-control" type="date" name="start_date" required>

                        </div>

                        <div class="col-lg-2">

                            <label class="form-label">
                                Kết thúc
                            </label>

                            <input class="form-control" type="date" name="end_date" required>

                        </div>

                        <div class="col-lg-3">

                            <label class="form-label">
                                Hạn Ban Giám đốc duyệt xong (nếu có)
                            </label>

                            <input class="form-control" type="date" name="approval_deadline"
                                aria-describedby="approval-deadline-help">

                            <div class="form-text" id="approval-deadline-help">
                                Ngày dự kiến duyệt xong các biên bản thuộc đợt. Hệ thống chỉ lưu để theo dõi, chưa tự nhắc hoặc
                                chặn duyệt trễ hạn.
                            </div>

                        </div>

                        <div class="col-lg-7">

                            <label class="form-label">
                                Ghi chú (nếu có)
                            </label>

                            <input class="form-control" name="batch_notes" maxlength="2000">

                        </div>

                        <div class="col-lg-2 d-grid">

                            <button class="btn btn-primary" type="submit">
                                Tạo đợt
                            </button>

                        </div>

                    </form>

                    <div class="form-text mb-3">
                        Đợt tự chuyển sang đang thực hiện khi đến ngày bắt đầu. Quản lý kho có thể lập biên bản trong thời gian
                        của đợt.
                    </div>

                <?php endif; ?>

                <div class="table-responsive">

                    <table class="table table-sm table-hover align-middle mb-0">

                        <thead class="table-light">

                            <tr>

                                <th>Mã đợt</th>
                                <th>Tên đợt</th>
                                <th>Thời gian</th>
                                <th>Biên bản</th>
                                <th>Trạng thái</th>
                                <th>Người tạo</th>

                                <?php if (hasRole(ROLE_DIRECTOR)): ?>
                                    <th>Thao tác</th>
                                <?php endif; ?>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($auditBatchRows as $batch): ?>

                                <?php
                                $batchStatus = $batchStatusLabels[$batch['status']]
                                    ?? ['Không xác định', 'secondary'];
                                ?>

                                <tr>

                                    <td class="fw-semibold">
                                        <?= htmlspecialchars($batch['batch_code'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <div>
                                            <?= htmlspecialchars($batch['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <span class="badge <?= $batch['audit_type'] === 'PERIODIC'
                                            ? 'bg-primary-subtle text-primary border border-primary-subtle'
                                            : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' ?>">
                                            <?= $batch['audit_type'] === 'PERIODIC' ? 'Định kỳ (toàn bộ kho)' : 'Đột xuất (chỉ định kho)' ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars((string) ($batch['start_date'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                        –
                                        <?= htmlspecialchars((string) ($batch['end_date'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <div>
                                            <?= (int) $batch['audit_count'] ?>
                                            tổng /
                                            <?= (int) $batch['open_audit_count'] ?>
                                            đang xử lý
                                        </div>
                                        <?php if ($batch['audit_type'] === 'PERIODIC' && $activeWarehouseCount > 0): ?>
                                            <small class="text-muted">
                                                <?= (int) $batch['approved_warehouse_count'] ?>/<?= $activeWarehouseCount ?> kho đã duyệt
                                            </small>
                                        <?php endif; ?>
                                    </td>

                                    <td>

                                        <span
                                            class="badge text-bg-<?= htmlspecialchars($batchStatus[1], ENT_QUOTES, 'UTF-8') ?>">

                                            <?= htmlspecialchars($batchStatus[0], ENT_QUOTES, 'UTF-8') ?>

                                        </span>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars($batch['creator_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <?php if (hasRole(ROLE_DIRECTOR)): ?>

                                        <td class="text-nowrap">

                                            <?php
                                            $canCompleteBatch = $batch['status'] === 'IN_PROGRESS'
                                                && (int) $batch['audit_count'] > 0
                                                && (int) $batch['open_audit_count'] === 0
                                                && (
                                                    $batch['audit_type'] !== 'PERIODIC'
                                                    || (int) $batch['approved_warehouse_count'] >= $activeWarehouseCount
                                                );
                                            ?>
                                            <?php if ($batch['status'] === 'PLANNED'): ?>

                                                <span class="small text-muted">

                                                    Tự bắt đầu ngày

                                                    <?= htmlspecialchars(date('d/m/Y', strtotime($batch['start_date'])), ENT_QUOTES, 'UTF-8') ?>

                                                </span>

                                            <?php elseif ($canCompleteBatch): ?>

                                                <form method="post" class="d-inline"
                                                    onsubmit="return confirm('Kết thúc đợt sau khi mọi biên bản đã được xử lý?')">

                                                    <?= csrfField() ?>

                                                    <input type="hidden" name="action" value="complete_batch">

                                                    <input type="hidden" name="batch_id" value="<?= (int) $batch['id'] ?>">

                                                    <button class="btn btn-sm btn-outline-primary" type="submit">

                                                        Kết thúc đợt

                                                    </button>

                                                </form>

                                            <?php elseif (
                                                $batch['status'] === 'IN_PROGRESS'
                                                && $batch['audit_type'] === 'PERIODIC'
                                                && (int) $batch['open_audit_count'] === 0
                                                && (int) $batch['approved_warehouse_count'] < $activeWarehouseCount
                                            ): ?>

                                                <span class="small text-warning-emphasis">
                                                    Cần duyệt đủ <?= $activeWarehouseCount ?> kho
                                                </span>

                                            <?php else: ?>

                                                —

                                            <?php endif; ?>

                                        </td>

                                    <?php endif; ?>

                                </tr>

                            <?php endforeach; ?>

                            <?php if ($auditBatchRows === []): ?>

                                <tr>

                                    <td colspan="<?= hasRole(ROLE_DIRECTOR) ? 7 : 6 ?>" class="text-center text-muted">

                                        Chưa có đợt kiểm kê.

                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    <?php endif; ?>


    <?php if (hasRole(ROLE_MANAGER)): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white fw-bold">
                Lập biên bản kiểm kê
            </div>

            <div class="card-body">

                <?php if ($auditWarehouses === []): ?>

                    <div class="alert alert-info mb-0">
                        Không có kho đang hoạt động để kiểm kê.
                    </div>

                <?php else: ?>

                    <form method="post" class="row g-3 align-items-end" id="createAuditForm">

                        <?= csrfField() ?>

                        <input type="hidden" name="action" value="create_audit">

                        <div class="col-lg-3">

                            <label class="form-label">
                                Đợt đang thực hiện (nếu có)
                            </label>

                            <select class="form-select" name="batch_id" id="auditBatchSelect">

                                <option value="" data-audit-type="">
                                    Không gắn đợt (chỉ định kho)
                                </option>

                                <?php foreach ($auditBatches as $batch): ?>

                                    <option value="<?= (int) $batch['id'] ?>"
                                        data-audit-type="<?= htmlspecialchars($batch['audit_type'], ENT_QUOTES, 'UTF-8') ?>">

                                        <?= htmlspecialchars(
                                            $batch['batch_code']
                                            . ' ('
                                            . ($batch['audit_type'] === 'PERIODIC' ? 'Định kỳ' : 'Đột xuất')
                                            . ') · '
                                            . $batch['title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-lg-3">

                            <label class="form-label">
                                Kho cần kiểm kê
                            </label>

                            <select class="form-select" name="warehouse_id" id="auditWarehouseSelect" required>

                                <option value="">
                                    -- Chọn kho --
                                </option>

                                <option value="ALL" data-periodic-only="1" hidden disabled>
                                    Tất cả kho hoạt động (<?= count($auditWarehouses) ?> kho — Kiểm kê định kỳ)
                                </option>

                                <?php foreach ($auditWarehouses as $warehouse): ?>

                                    <option value="<?= (int) $warehouse['id'] ?>">

                                        <?= htmlspecialchars(
                                            $warehouse['code']
                                            . ' · '
                                            . $warehouse['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-lg-3">

                            <label class="form-label">
                                Người kiểm kê chéo
                            </label>

                            <select class="form-select" name="counter_user_id" id="auditCounterSelect" required>

                                <option value="">
                                    -- Chọn người đếm chéo --
                                </option>

                                <option value="AUTO" data-auto-option="1" hidden disabled>
                                    Tự động phân công chéo kho (xoay vòng)
                                </option>

                                <?php foreach ($auditCounters as $counter): ?>

                                    <?php
                                    $counterScope = $counter['role_code'] === 'qc'
                                        ? 'QA/QC Độc lập'
                                        : 'Kho ' . ($counter['warehouse_code'] ?? '');
                                    ?>

                                    <option value="<?= (int) $counter['id'] ?>"
                                        data-warehouse-id="<?= (int) ($counter['warehouse_id'] ?? 0) ?>">

                                        <?= htmlspecialchars(
                                            $counter['username']
                                            . ' · '
                                            . $counter['fullname']
                                            . ' (' . $counterScope . ')',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-lg-2">

                            <label class="form-label">
                                Tiêu đề
                            </label>

                            <input class="form-control" name="title" maxlength="200" required>

                        </div>


                        <div class="col-lg-2">

                            <label class="form-label">
                                Ngày kiểm kê
                            </label>

                            <input class="form-control" type="date" name="audit_date"
                                value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>"
                                max="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required>

                        </div>


                        <div class="col-lg-12 col-xl-2 d-grid">

                            <button class="btn btn-primary" type="submit">
                                Tạo
                            </button>

                        </div>

                    </form>

                    <div class="form-text mt-2" id="auditModeHint">
                        Kiểm kê chéo: nhân viên thuộc chính kho đang kiểm kê không được tự đếm kho mình; hãy chỉ định nhân viên kho khác hoặc QA/QC.
                    </div>

                    <script>
                        (function () {
                            const batchSelect = document.getElementById('auditBatchSelect');
                            const warehouseSelect = document.getElementById('auditWarehouseSelect');
                            const counterSelect = document.getElementById('auditCounterSelect');
                            const allOption = warehouseSelect.querySelector('option[value="ALL"]');
                            const autoCounterOption = counterSelect.querySelector('option[value="AUTO"]');
                            const hint = document.getElementById('auditModeHint');

                            function syncCounterOptions() {
                                const selectedWh = warehouseSelect.value;
                                const isAll = selectedWh === 'ALL';

                                autoCounterOption.hidden = !isAll;
                                autoCounterOption.disabled = !isAll;

                                Array.from(counterSelect.options).forEach((opt) => {
                                    if (!opt.value || opt.value === 'AUTO') {
                                        return;
                                    }
                                    const counterWh = opt.dataset.warehouseId || '0';
                                    // Khi lập 1 kho: ẩn nhân viên thuộc chính kho đó (bắt buộc kiểm kê chéo).
                                    // Khi lập tất cả kho: chỉ cho phép AUTO hoặc QA/QC độc lập (counterWh === '0').
                                    const blocked = isAll
                                        ? counterWh !== '0'
                                        : (selectedWh !== '' && counterWh === selectedWh);
                                    opt.hidden = blocked;
                                    opt.disabled = blocked;
                                });

                                if (isAll) {
                                    if (!counterSelect.value || counterSelect.selectedOptions[0]?.disabled) {
                                        counterSelect.value = 'AUTO';
                                    }
                                } else {
                                    if (counterSelect.value === 'AUTO' || counterSelect.selectedOptions[0]?.disabled) {
                                        counterSelect.value = '';
                                    }
                                }
                            }

                            function syncAuditWarehouseMode() {
                                const selected = batchSelect.options[batchSelect.selectedIndex];
                                const auditType = selected ? (selected.dataset.auditType || '') : '';
                                const isPeriodic = auditType === 'PERIODIC';

                                allOption.hidden = !isPeriodic;
                                allOption.disabled = !isPeriodic;

                                if (isPeriodic) {
                                    warehouseSelect.value = 'ALL';
                                    hint.innerHTML = 'Đợt <strong>Định kỳ</strong>: giữ <em>Tất cả kho hoạt động</em> + <em>Tự động phân công chéo kho</em> để lập đồng loạt 11 biên bản (mỗi kho do nhân viên kho khác hoặc QA/QC đếm), hoặc chọn 1 kho cụ thể để lập bù.';
                                } else {
                                    if (warehouseSelect.value === 'ALL') {
                                        warehouseSelect.value = '';
                                    }
                                    hint.innerHTML = 'Đợt <strong>Đột xuất / Không gắn đợt</strong>: chỉ định 1 kho cần kiểm và chọn <strong>Người kiểm kê chéo</strong> (hệ thống tự loại nhân viên thuộc chính kho đó để đảm bảo khách quan).';
                                }

                                syncCounterOptions();
                            }

                            batchSelect.addEventListener('change', syncAuditWarehouseMode);
                            warehouseSelect.addEventListener('change', syncCounterOptions);
                            syncAuditWarehouseMode();
                        })();
                    </script>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>


    <?php if ($flashMessage !== null): ?>

        <div class="alert alert-<?= htmlspecialchars($flashMessage['type'], ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show"
            role="alert">

            <?= htmlspecialchars($flashMessage['message'], ENT_QUOTES, 'UTF-8') ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng">
            </button>

        </div>

    <?php endif; ?>


    <?php if ($pageError !== ''): ?>

        <div class="alert alert-danger" role="alert">

            <?= htmlspecialchars($pageError, ENT_QUOTES, 'UTF-8') ?>

        </div>

    <?php endif; ?>


    <?php if ($notifications !== []): ?>

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white fw-bold">

                <i class="fa-regular fa-bell text-primary me-2"></i>
                Thông báo kiểm kê

            </div>

            <div class="list-group list-group-flush">

                <?php foreach ($notifications as $notification): ?>

                    <div class="list-group-item">

                        <div class="d-flex justify-content-between flex-wrap gap-2">

                            <strong>

                                <?= htmlspecialchars($notification['title'], ENT_QUOTES, 'UTF-8') ?>

                            </strong>

                            <small class="text-muted">

                                <?= htmlspecialchars($notification['created_at'], ENT_QUOTES, 'UTF-8') ?>

                            </small>

                        </div>

                        <div class="small mt-1">

                            <?= htmlspecialchars($notification['message'], ENT_QUOTES, 'UTF-8') ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    <?php endif; ?>


    <?php

if (staffAuditRestricted()) {

    $audits = array_values(
        array_filter(
            $audits,
            static function (array $audit): bool {

                return in_array(
                    $audit['status'],
                    [
                        'IN_PROGRESS',
                        'WAITING_MANAGER',
                        'WAITING_DIRECTOR'
                    ],
                    true
                );
            }
        )
    );
}

?>

<?php if ($audits === [] && $pageError === ''): ?>

        <div class="alert alert-info">
            Hiện chưa có biên bản kiểm kê trong hệ thống.
        </div>

    <?php endif; ?>


    <?php foreach ($audits as $audit): ?>

        <?php

        $status = $statusLabels[$audit['status']]
            ?? ['Không xác định', 'secondary'];

        $canDecide = hasRole(ROLE_DIRECTOR)
            && $audit['status'] === 'WAITING_DIRECTOR';

        $currentUser = currentUser();

        $canCount = hasRole(ROLE_STAFF, ROLE_QC)
            && $audit['status'] === 'IN_PROGRESS'
            && $audit['counter_user_id'] !== null
            && (int) $audit['counter_user_id'] === (int) ($currentUser['id'] ?? 0)
            && (($currentUser['warehouse_id'] ?? null) === null
                || (int) $currentUser['warehouse_id'] !== (int) $audit['warehouse_id']);

        $hideBookStock =
            $canCount || staffAuditRestricted();

        $canVerify = hasRole(ROLE_MANAGER)
            && $audit['status'] === 'WAITING_MANAGER';

        $previewLines = [];

        foreach ($audit['items'] as $item) {

            $previewLines[] =
                $item['sku']
                . ': '
                . number_format(
                    $item['system_quantity'],
                    0,
                    ',',
                    '.'
                )
                . ' → '
                . number_format(
                    (float) $item['actual_quantity'],
                    0,
                    ',',
                    '.'
                )
                . ' '
                . $item['unit'];
        }

        ?>

        <div id="audit-<?= (int) $audit['id'] ?>" class="card audit-slip shadow-sm mb-4 <?= $audit['status'] === 'WAITING_DIRECTOR'
               ? 'audit-slip-pending'
               : 'audit-slip-final' ?>">

            <div class="card-body audit-slip-body">

                <div class="audit-slip-header">

                    <div class="audit-slip-heading">

                        <span class="badge bg-light text-dark border mb-2">

                            <?= htmlspecialchars($audit['audit_code'], ENT_QUOTES, 'UTF-8') ?>

                        </span>

                        <span class="badge text-bg-<?= $status[1] ?> mb-2">

                            <?= htmlspecialchars($status[0], ENT_QUOTES, 'UTF-8') ?>

                        </span>

                        <h5 class="audit-slip-title">

                            <?= htmlspecialchars($audit['title'], ENT_QUOTES, 'UTF-8') ?>

                        </h5>

                        <div class="audit-slip-meta">

                            <?= htmlspecialchars($audit['warehouse_code'], ENT_QUOTES, 'UTF-8') ?>

                            ·

                            <?= htmlspecialchars($audit['warehouse_name'], ENT_QUOTES, 'UTF-8') ?>

                            · Ngày kiểm kê

                            <?= htmlspecialchars(date('d/m/Y', strtotime($audit['audit_date'])), ENT_QUOTES, 'UTF-8') ?>

                        </div>


                        <?php if ($audit['batch_code'] !== null): ?>

                            <div class="audit-slip-meta mt-1">

                                Đợt:

                                <strong>

                                    <?= htmlspecialchars($audit['batch_code'], ENT_QUOTES, 'UTF-8') ?>

                                </strong>

                                ·

                                <?= htmlspecialchars($audit['batch_title'], ENT_QUOTES, 'UTF-8') ?>

                            </div>

                        <?php else: ?>

                            <div class="audit-slip-meta mt-1">
                                Không gắn đợt
                            </div>

                        <?php endif; ?>


                        <div class="audit-slip-meta mt-1">

                            Người lập:

                            <strong>

                                <?= htmlspecialchars($audit['creator_name'], ENT_QUOTES, 'UTF-8') ?>

                            </strong>

                            · Người kiểm kê chéo:

                            <strong>

                                <?php if ($audit['counter_name'] !== null): ?>

                                    <?= htmlspecialchars(
                                        $audit['counter_name']
                                        . ' ('
                                        . $audit['counter_username']
                                        . ($audit['counter_warehouse_code'] !== null
                                            ? ' · ' . $audit['counter_warehouse_code']
                                            : ' · QA/QC')
                                        . ')',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                <?php else: ?>

                                    Chưa phân công chéo

                                <?php endif; ?>

                            </strong>

                            · Quản lý xác minh:

                            <strong>

                                <?= htmlspecialchars(
                                    $audit['verifier_name'] ?? 'Chưa xác minh',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </strong>

                        </div>

                    </div>


                    <?php if ($canDecide): ?>

                        <div class="audit-slip-actions">

                            <button type="button" class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal"
                                data-bs-target="#approveAuditModal" data-audit-id="<?= $audit['id'] ?>"
                                data-audit-code="<?= htmlspecialchars($audit['audit_code'], ENT_QUOTES, 'UTF-8') ?>"
                                data-audit-preview="<?= htmlspecialchars(implode("\n", $previewLines), ENT_QUOTES, 'UTF-8') ?>">

                                <i class="fa-solid fa-check me-1"></i>
                                Phê duyệt

                            </button>

                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal"
                                data-bs-target="#rejectAuditModal" data-audit-id="<?= $audit['id'] ?>"
                                data-audit-code="<?= htmlspecialchars($audit['audit_code'], ENT_QUOTES, 'UTF-8') ?>">

                                <i class="fa-solid fa-xmark me-1"></i>
                                Từ chối

                            </button>

                        </div>

                    <?php endif; ?>

                </div>


                <?php if ($canCount): ?>

                    <form method="post">

                        <?= csrfField() ?>

                        <input type="hidden" name="audit_id" value="<?= (int) $audit['id'] ?>">

                    <?php endif; ?>


                    <div class="table-responsive audit-table-wrap">

                        <table class="table table-bordered align-middle mb-0 audit-table">

                            <thead class="table-light">

                                <tr>

                                    <th>Mã hàng</th>
                                    <th>Tên hàng</th>
                                    <th>Vị trí</th>
                                    <th>Số lô</th>

                                    <?php if (!$hideBookStock): ?>

                                        <th class="text-center">Sổ sách</th>

                                    <?php endif; ?>

                                    <th class="text-center">Thực đếm</th>

                                    <?php if (!$hideBookStock): ?>

                                        <th class="text-center">Chênh lệch</th>

                                    <?php endif; ?>

                                    <th>Nguyên nhân / Đề xuất</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php if ($audit['items'] === []): ?>

                                    <tr>

                                        <td colspan="<?= $hideBookStock ? 6 : 8 ?>" class="text-center text-muted py-3">

                                            <?php if ($canCount): ?>
                                                Kho hiện chưa có tồn kho trên sổ sách. Nếu xác nhận kho trống, bấm <strong>Xác nhận kho trống &amp; gửi xác minh</strong>; nếu phát hiện hàng thực tế chưa xác định lô, hãy dùng biểu mẫu <strong>Ghi riêng</strong> bên dưới.
                                            <?php else: ?>
                                                Biên bản kho trống (0 dòng tồn kho trên sổ sách).
                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($audit['items'] as $item): ?>

                                        <tr>

                                            <td>

                                                <strong>

                                                    <?= htmlspecialchars($item['sku'], ENT_QUOTES, 'UTF-8') ?>

                                                </strong>

                                            </td>

                                            <td>

                                                <?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8') ?>

                                            </td>

                                            <td>

                                                <code class="audit-location">

                                                                                                                                                                                                                                                                                                <?= htmlspecialchars($item['location_code'], ENT_QUOTES, 'UTF-8') ?>

                                                                                                                                                                                                                                                                                            </code>

                                            </td>

                                            <td>

                                                <?= htmlspecialchars(
                                                    $item['lot_number'] ?? 'Chưa xác định lô',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>

                                            </td>


                                            <?php if (!$hideBookStock): ?>

                                                <td class="text-center">

                                                    <strong>

                                                        <?= number_format($item['system_quantity'], 0, ',', '.') ?>

                                                    </strong>

                                                    <span class="audit-unit">

                                                        <?= htmlspecialchars($item['unit'], ENT_QUOTES, 'UTF-8') ?>

                                                    </span>

                                                </td>

                                            <?php endif; ?>


                                            <td class="text-center text-danger">

                                                <?php if ($canCount): ?>

                                                    <input class="form-control form-control-sm text-end" type="number" min="0"
                                                        max="1000000000" step="1"
                                                        name="items[<?= (int) $item['id'] ?>][actual_quantity]" value="<?= $item['actual_quantity'] === null
                                                               ? ''
                                                               : htmlspecialchars(
                                                                   number_format($item['actual_quantity'], 0, '.', ''),
                                                                   ENT_QUOTES,
                                                                   'UTF-8'
                                                               ) ?>" required>

                                                <?php else: ?>

                                                    <strong>

                                                        <?= $item['actual_quantity'] === null
                                                            ? '—'
                                                            : number_format(
                                                                $item['actual_quantity'],
                                                                0,
                                                                ',',
                                                                '.'
                                                            ) ?>

                                                    </strong>

                                                <?php endif; ?>

                                                <span class="audit-unit">

                                                    <?= htmlspecialchars($item['unit'], ENT_QUOTES, 'UTF-8') ?>

                                                </span>

                                            </td>


                                            <?php if (!$hideBookStock): ?>

                                                <td class="text-center fw-bold <?= $item['difference'] === null
                                                    ? 'text-muted'
                                                    : (
                                                        abs((float) $item['difference']) < 0.0005
                                                        ? 'text-success'
                                                        : 'text-danger'
                                                    ) ?>">

                                                    <?= $item['difference'] === null
                                                        ? '—'
                                                        : (
                                                            ((float) $item['difference'] > 0 ? '+' : '')
                                                            . number_format(
                                                                (float) $item['difference'],
                                                                0,
                                                                ',',
                                                                '.'
                                                            )
                                                        ) ?>

                                                    <span class="audit-unit">

                                                        <?= htmlspecialchars($item['unit'], ENT_QUOTES, 'UTF-8') ?>

                                                    </span>

                                                </td>

                                            <?php endif; ?>


                                            <td class="audit-reason">

                                                <?php if ($canCount): ?>

                                                    <select class="form-select form-select-sm mb-1"
                                                        name="items[<?= (int) $item['id'] ?>][item_condition]">

                                                        <?php foreach ([
                                                            'NORMAL' => 'Bình thường',
                                                            'DAMAGED' => 'Hư hỏng',
                                                            'EXPIRED' => 'Hết hạn',
                                                            'UNIDENTIFIED' => 'Chưa xác định'
                                                        ] as $condition => $label): ?>

                                                            <option value="<?= $condition ?>" <?= $item['item_condition'] === $condition ? 'selected' : '' ?>>

                                                                <?= $label ?>

                                                            </option>

                                                        <?php endforeach; ?>

                                                    </select>

                                                    <input class="form-control form-control-sm mb-1"
                                                        name="items[<?= (int) $item['id'] ?>][discrepancy_reason]" maxlength="255"
                                                        value="<?= htmlspecialchars($item['discrepancy_reason'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                        placeholder="Nguyên nhân chênh lệch / bất thường">

                                                    <textarea class="form-control form-control-sm"
                                                        name="items[<?= (int) $item['id'] ?>][recommended_action]" maxlength="2000"
                                                        rows="2"
                                                        placeholder="Đề xuất xử lý"><?= htmlspecialchars($item['recommended_action'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                                                <?php else: ?>

                                                    <div>

                                                        <?= htmlspecialchars($item['discrepancy_reason'] ?: '—', ENT_QUOTES, 'UTF-8') ?>

                                                    </div>

                                                <?php endif; ?>


                                                <?php if (
                                                    !$canCount
                                                    && $item['recommended_action'] !== null
                                                    && $item['recommended_action'] !== ''
                                                ): ?>

                                                    <div class="text-muted mt-1">

                                                        <strong>Đề xuất:</strong>

                                                        <?= htmlspecialchars($item['recommended_action'], ENT_QUOTES, 'UTF-8') ?>

                                                    </div>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>


                    <?php if ($canCount): ?>

                        <div class="d-flex justify-content-end gap-2 mt-3">

                            <button class="btn btn-primary" type="submit" name="action" value="save_counts">

                                <?= $audit['items'] === [] ? 'Xác nhận kho trống &amp; gửi xác minh' : 'Lưu biên bản' ?>

                            </button>

                        </div>

                    </form>


                    <form method="post" class="row g-2 align-items-end mt-2">

                        <?= csrfField() ?>

                        <input type="hidden" name="action" value="add_unidentified">

                        <input type="hidden" name="audit_id" value="<?= (int) $audit['id'] ?>">

                        <div class="col-lg-3">

                            <label class="form-label small">
                                Hàng hóa nhận diện được
                            </label>

                            <select class="form-select form-select-sm" name="product_id" required>

                                <option value="">
                                    -- Chọn mặt hàng --
                                </option>

                                <?php foreach ($auditProducts as $product): ?>

                                    <option value="<?= (int) $product['id'] ?>">

                                        <?= htmlspecialchars(
                                            $product['sku']
                                            . ' · '
                                            . $product['name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-lg-3">

                            <label class="form-label small">
                                Vị trí phát hiện
                            </label>

                            <select class="form-select form-select-sm" name="location_id" required>

                                <option value="">
                                    -- Chọn vị trí --
                                </option>

                                <?php foreach ($auditLocations as $location): ?>

                                    <?php if (
                                        (int) $location['warehouse_id']
                                        === (int) $audit['warehouse_id']
                                    ): ?>

                                        <option value="<?= (int) $location['id'] ?>">

                                            <?= htmlspecialchars(
                                                $location['location_code'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </option>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-lg-2">

                            <label class="form-label small">
                                Số lượng thực tế
                            </label>

                            <input class="form-control form-control-sm" type="number" name="actual_quantity" min="1"
                                max="1000000000" step="1" required>

                        </div>


                        <div class="col-lg-3">

                            <label class="form-label small">
                                Thông tin / nguyên nhân
                            </label>

                            <input class="form-control form-control-sm" name="discrepancy_reason" maxlength="255" required>

                        </div>


                        <div class="col-lg-1 d-grid">

                            <button class="btn btn-sm btn-outline-warning" type="submit">

                                Ghi riêng

                            </button>

                        </div>

                    </form>

                    <div class="form-text text-end">

                        Hàng chưa xác định lô được ghi nhận riêng và không tự động cộng vào tồn kho.

                    </div>


                <?php elseif ($canVerify): ?>

                    <form method="post" class="d-flex justify-content-end mt-3">

                        <?= csrfField() ?>

                        <input type="hidden" name="audit_id" value="<?= (int) $audit['id'] ?>">

                        <button class="btn btn-primary" type="submit" name="action" value="verify_audit">

                            Xác minh &amp; trình Ban Giám đốc

                        </button>

                    </form>

                <?php endif; ?>


                <?php if (
                    $audit['status'] === 'APPROVED'
                    || $audit['status'] === 'BALANCED'
                ): ?>

                    <div class="small text-success mt-3">

                        Đã duyệt bởi

                        <?= htmlspecialchars(
                            $audit['approver_name'] ?? 'Ban Giám đốc',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        <?php if ($audit['approved_at'] !== null): ?>

                            ·

                            <?= htmlspecialchars($audit['approved_at'], ENT_QUOTES, 'UTF-8') ?>

                        <?php endif; ?>

                    </div>


                <?php elseif ($audit['status'] === 'REJECTED'): ?>

                    <div class="small text-danger mt-3">

                        Từ chối bởi

                        <?= htmlspecialchars(
                            $audit['rejector_name'] ?? 'Ban Giám đốc',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        <?php if ($audit['rejected_at'] !== null): ?>

                            ·

                            <?= htmlspecialchars($audit['rejected_at'], ENT_QUOTES, 'UTF-8') ?>

                        <?php endif; ?>

                        <div>

                            <strong>Lý do:</strong>

                            <?= htmlspecialchars($audit['rejection_reason'] ?? '', ENT_QUOTES, 'UTF-8') ?>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endforeach; ?>

</div>


<?php if (hasRole(ROLE_DIRECTOR)): ?>

    <div class="modal fade" id="approveAuditModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Xác nhận phê duyệt
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng">
                    </button>

                </div>

                <form method="post">

                    <div class="modal-body">

                        <p>
                            Bạn xác nhận phê duyệt biên bản
                            <strong id="approveAuditCode"></strong>?
                        </p>

                        <div class="alert alert-warning mb-0">

                            <strong>
                                Điều chỉnh tồn kho dự kiến
                            </strong>

                            <pre id="approveAuditPreview" class="mb-0 mt-2 text-wrap"></pre>

                            <small>
                                Nếu không có chênh lệch, tồn kho sẽ được giữ nguyên.
                            </small>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <?= csrfField() ?>

                        <input type="hidden" name="action" value="approve">

                        <input type="hidden" name="audit_id" id="approveAuditId">

                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">

                            Hủy bỏ

                        </button>

                        <button type="submit" class="btn btn-success">

                            Xác nhận

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    <div class="modal fade" id="rejectAuditModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold text-danger">
                        Từ chối biên bản kiểm kê
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng">
                    </button>

                </div>

                <form method="post">

                    <div class="modal-body">

                        <p>
                            Biên bản:
                            <strong id="rejectAuditCode"></strong>
                        </p>

                        <label for="rejectionReason" class="form-label">

                            Lý do từ chối
                            <span class="text-danger">*</span>

                        </label>

                        <textarea class="form-control" id="rejectionReason" name="rejection_reason" rows="4"
                            maxlength="2000" required></textarea>

                    </div>

                    <div class="modal-footer">

                        <?= csrfField() ?>

                        <input type="hidden" name="action" value="reject">

                        <input type="hidden" name="audit_id" id="rejectAuditId">

                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">

                            Hủy bỏ

                        </button>

                        <button type="submit" class="btn btn-danger">

                            Xác nhận từ chối

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    <script>

        document.getElementById('approveAuditModal')
            .addEventListener('show.bs.modal', function (event) {

                const button = event.relatedTarget;

                document.getElementById('approveAuditId').value =
                    button.dataset.auditId;

                document.getElementById('approveAuditCode').textContent =
                    button.dataset.auditCode;

                document.getElementById('approveAuditPreview').textContent =
                    button.dataset.auditPreview
                    || 'Không có chênh lệch tồn kho.';
            });


        document.getElementById('rejectAuditModal')
            .addEventListener('show.bs.modal', function (event) {

                const button = event.relatedTarget;

                document.getElementById('rejectAuditId').value =
                    button.dataset.auditId;

                document.getElementById('rejectAuditCode').textContent =
                    button.dataset.auditCode;
            });

    </script>

<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>