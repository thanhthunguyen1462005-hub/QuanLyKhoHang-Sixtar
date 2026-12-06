<?php
/**
 * FR-20 & NFR-06: QUẢN LÝ TÀI KHOẢN & PHÂN QUYỀN
 */

$pageTitle = 'Quản Lý Tài Khoản & Phân Quyền (FR-20)';

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/wms_helpers.php';

requirePageAccess('users');

$pdo = Database::getConnection();

$resolveWarehouseAssignment = static function (PDO $pdo, int $roleId, $warehouseValue): ?int {

    $roleQuery = $pdo->prepare(
        'SELECT code FROM roles WHERE id = ?'
    );

    $roleQuery->execute([$roleId]);
    $roleCode = $roleQuery->fetchColumn();

    if ($roleCode === false) {
        throw new DomainException('Nhóm quyền không hợp lệ.');
    }

    if ($roleCode !== ROLE_STAFF) {
        return null;
    }

    $warehouseId = filter_var(
        $warehouseValue,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($warehouseId === false) {
        throw new DomainException(
            'Vui lòng chỉ định kho phụ trách cho nhân viên kho.'
        );
    }

    $warehouseQuery = $pdo->prepare(
        "SELECT id
         FROM warehouses
         WHERE id = ? AND status = 'ACTIVE'"
    );

    $warehouseQuery->execute([$warehouseId]);

    if (!$warehouseQuery->fetchColumn()) {
        throw new DomainException(
            'Kho được chỉ định không tồn tại hoặc không hoạt động.'
        );
    }

    return (int) $warehouseId;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $flashType = 'warning';
    $flashText = 'Yêu cầu không hợp lệ.';

    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {

        $flashText = 'Phiên làm việc không hợp lệ.';

    } elseif ($pdo === null) {

        $flashType = 'danger';
        $flashText = 'Không thể kết nối cơ sở dữ liệu.';

    } else {

        $action = $_POST['action'] ?? '';

        try {

            if ($action === 'create_user') {

                $username = trim((string) ($_POST['username'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');
                $fullname = trim((string) ($_POST['fullname'] ?? ''));
                $roleId = filter_var(
                    $_POST['role_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $email = trim((string) ($_POST['email'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));

                $workshopId = !empty($_POST['workshop_id'])
                    ? filter_var($_POST['workshop_id'], FILTER_VALIDATE_INT)
                    : null;

                if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
                    throw new DomainException(
                        'Tên đăng nhập chỉ gồm chữ, số, dấu chấm/gạch (3–50 ký tự).'
                    );
                }

                if (strlen($password) < 6) {
                    throw new DomainException(
                        'Mật khẩu chưa đủ độ mạnh (tối thiểu 6 ký tự).'
                    );
                }

                if ($fullname === '' || !$roleId) {
                    throw new DomainException(
                        'Vui lòng nhập đầy đủ Họ tên và Nhóm quyền.'
                    );
                }

                $pdo->beginTransaction();

                $dup = $pdo->prepare(
                    'SELECT id FROM users WHERE username = ? LIMIT 1'
                );

                $dup->execute([$username]);

                if ($dup->fetchColumn()) {
                    throw new DomainException(
                        'Tên đăng nhập đã được sử dụng.'
                    );
                }

                $warehouseId = $resolveWarehouseAssignment(
                    $pdo,
                    (int) $roleId,
                    $_POST['warehouse_id'] ?? ''
                );

                if ($warehouseId !== null) {
                    $workshopId = null;
                }

                $hash = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $pdo->prepare(
                    'INSERT INTO users (
                        role_id,
                        username,
                        password,
                        fullname,
                        email,
                        phone,
                        workshop_id,
                        warehouse_id,
                        is_active
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
                );

                $stmt->execute([
                    $roleId,
                    $username,
                    $hash,
                    $fullname,
                    $email ?: null,
                    $phone ?: null,
                    $workshopId ?: null,
                    $warehouseId
                ]);

                $newId = (int) $pdo->lastInsertId();

                $empCode = 'NV'
                    . date('y')
                    . str_pad((string) $roleId, 2, '0', STR_PAD_LEFT)
                    . str_pad((string) $newId, 4, '0', STR_PAD_LEFT);

                $accCode = 'TK'
                    . date('y')
                    . str_pad((string) $newId, 4, '0', STR_PAD_LEFT);

                $pdo->prepare(
                    'UPDATE users
                     SET employee_code = ?, account_code = ?
                     WHERE id = ?'
                )->execute([
                            $empCode,
                            $accCode,
                            $newId
                        ]);

                logAudit(
                    $pdo,
                    'INSERT',
                    'USER_ACCOUNT',
                    (string) $newId,
                    [
                        'username' => $username,
                        'fullname' => $fullname,
                        'role_id' => $roleId,
                        'account_code' => $accCode,
                        'warehouse_id' => $warehouseId
                    ]
                );

                $pdo->commit();

                $flashType = 'success';
                $flashText = 'Tạo tài khoản '
                    . $username . ' (' . $accCode . ') thành công.';

            } elseif ($action === 'update_user') {

                $userId = filter_var(
                    $_POST['user_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $fullname = trim((string) ($_POST['fullname'] ?? ''));

                $roleId = filter_var(
                    $_POST['role_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $email = trim((string) ($_POST['email'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));

                $workshopId = !empty($_POST['workshop_id'])
                    ? filter_var($_POST['workshop_id'], FILTER_VALIDATE_INT)
                    : null;

                $newPass = (string) ($_POST['password'] ?? '');

                if (!$userId || $fullname === '' || !$roleId) {
                    throw new DomainException(
                        'Thông tin cập nhật tài khoản không hợp lệ.'
                    );
                }

                if ($newPass !== '' && strlen($newPass) < 6) {
                    throw new DomainException(
                        'Mật khẩu mới phải có ít nhất 6 ký tự.'
                    );
                }

                $pdo->beginTransaction();

                $prevStmt = $pdo->prepare(
                    'SELECT username, fullname, role_id,
                            email, phone, workshop_id, warehouse_id
                     FROM users
                     WHERE id = ?
                     FOR UPDATE'
                );

                $prevStmt->execute([$userId]);
                $before = $prevStmt->fetch();

                if (!$before) {
                    throw new DomainException(
                        'Không tìm thấy tài khoản.'
                    );
                }

                $warehouseId = $resolveWarehouseAssignment(
                    $pdo,
                    (int) $roleId,
                    $_POST['warehouse_id'] ?? ''
                );

                if ($warehouseId !== null) {
                    $workshopId = null;
                }

                if ($newPass !== '') {

                    $pdo->prepare(
                        'UPDATE users
                         SET role_id = ?,
                             fullname = ?,
                             email = ?,
                             phone = ?,
                             workshop_id = ?,
                             warehouse_id = ?,
                             password = ?
                         WHERE id = ?'
                    )->execute([
                                $roleId,
                                $fullname,
                                $email ?: null,
                                $phone ?: null,
                                $workshopId ?: null,
                                $warehouseId,
                                password_hash($newPass, PASSWORD_BCRYPT),
                                $userId
                            ]);

                } else {

                    $pdo->prepare(
                        'UPDATE users
                         SET role_id = ?,
                             fullname = ?,
                             email = ?,
                             phone = ?,
                             workshop_id = ?,
                             warehouse_id = ?
                         WHERE id = ?'
                    )->execute([
                                $roleId,
                                $fullname,
                                $email ?: null,
                                $phone ?: null,
                                $workshopId ?: null,
                                $warehouseId,
                                $userId
                            ]);
                }

                logAudit(
                    $pdo,
                    'UPDATE',
                    'USER_ACCOUNT',
                    (string) $userId,
                    [
                        'username' => $before['username'],
                        'before' => $before,
                        'after' => [
                            'fullname' => $fullname,
                            'role_id' => $roleId,
                            'workshop_id' => $workshopId,
                            'warehouse_id' => $warehouseId,
                            'password_reset' => $newPass !== ''
                        ]
                    ]
                );

                $pdo->commit();

                $flashType = 'success';
                $flashText = 'Đã cập nhật tài khoản '
                    . $before['username'] . '.';

            } elseif ($action === 'toggle_active') {

                $userId = filter_var(
                    $_POST['user_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$userId) {
                    throw new DomainException(
                        'Tài khoản không hợp lệ.'
                    );
                }

                if ($userId === (int) currentUser()['id']) {
                    throw new DomainException(
                        'Không thể tự khóa tài khoản Quản trị đang đăng nhập.'
                    );
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    'SELECT username, is_active, role_id, warehouse_id
                     FROM users
                     WHERE id = ?
                     FOR UPDATE'
                );

                $stmt->execute([$userId]);

                $target = $stmt->fetch();

                if (!$target) {
                    throw new DomainException(
                        'Không tìm thấy tài khoản.'
                    );
                }

                $newActive = (int) $target['is_active'] === 1 ? 0 : 1;

                if ($newActive === 1) {

                    $resolveWarehouseAssignment(
                        $pdo,
                        (int) $target['role_id'],
                        $target['warehouse_id'] ?? ''
                    );
                }

                $pdo->prepare(
                    'UPDATE users SET is_active = ? WHERE id = ?'
                )->execute([
                            $newActive,
                            $userId
                        ]);

                logAudit(
                    $pdo,
                    $newActive === 0 ? 'LOCK' : 'UNLOCK',
                    'USER_ACCOUNT',
                    (string) $userId,
                    [
                        'username' => $target['username'],
                        'is_active' => $newActive
                    ]
                );

                $pdo->commit();

                $flashType = 'success';

                $flashText = (
                    $newActive === 0
                    ? 'Đã khóa tài khoản '
                    : 'Đã mở khóa tài khoản '
                ) . $target['username'] . '.';

            } else {

                throw new DomainException(
                    'Thao tác không hợp lệ.'
                );
            }

        } catch (DomainException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $flashText = $e->getMessage();

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Quản lý tài khoản: ' . $e->getMessage());

            $flashType = 'danger';
            $flashText = 'Không thể cập nhật tài khoản do lỗi hệ thống.';
        }
    }

    setFlashMessage($flashType, $flashText);

    header('Location: ' . BASE_URL . '/pages/users/');
    exit;
}

$flashMessage = consumeFlashMessage();

$users = [];
$roles = [];
$workshops = [];
$warehouses = [];
$loadError = '';

if ($pdo !== null) {

    try {

        $roles = $pdo->query(
            'SELECT id, code, name, description
             FROM roles
             ORDER BY id'
        )->fetchAll();

        $workshops = $pdo->query(
            'SELECT id, workshop_code, workshop_name
             FROM workshops
             ORDER BY id'
        )->fetchAll();

        $warehouses = $pdo->query(
            "SELECT id, code, name
             FROM warehouses
             WHERE status = 'ACTIVE'
             ORDER BY code"
        )->fetchAll();

        $users = $pdo->query(
            'SELECT u.*,
                    r.code AS role_code,
                    r.name AS role_name,
                    ws.workshop_name,
                    wh.code AS warehouse_code,
                    wh.name AS warehouse_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN workshops ws ON ws.id = u.workshop_id
             LEFT JOIN warehouses wh ON wh.id = u.warehouse_id
             ORDER BY u.id'
        )->fetchAll();

    } catch (Throwable $e) {

        error_log('Không tải được tài khoản: ' . $e->getMessage());

        $loadError = 'Không tải được danh sách tài khoản. Vui lòng kiểm tra cơ sở dữ liệu.';
    }

} else {

    $loadError = 'Không thể kết nối cơ sở dữ liệu.';
}

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
include __DIR__ . '/../../includes/navbar.php';

?>

<div class="page-container">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 bg-white p-3 rounded-3 border">

        <div>

            <h4 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-users-gear text-danger me-2"></i>
                Quản Lý Tài Khoản &amp; Phân Quyền (FR-20)
            </h4>

            <div class="text-muted small">
                Tạo tài khoản, gán nhóm quyền, phân công kho,
                phân công xưởng và khóa/mở khóa tài khoản nhân sự.
            </div>

        </div>

        <button class="btn btn-primary btn-sm" onclick="openCreateUser()" <?= $loadError !== '' ? 'disabled' : '' ?>>
            <i class="fa-solid fa-user-plus me-1"></i>
            Thêm Tài Khoản Mới
        </button>

    </div>

    <?php if ($loadError !== ''): ?>

        <div class="alert alert-danger">
            <?= wmsEsc($loadError) ?>
        </div>

    <?php endif; ?>

    <?php if ($flashMessage !== null): ?>

        <div class="alert alert-<?= wmsEsc($flashMessage['type']) ?> alert-dismissible fade show">

            <?= wmsEsc($flashMessage['message']) ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <div class="custom-table shadow-sm mb-4">

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>
                        <th>Mã TK / NV</th>
                        <th>Tên đăng nhập</th>
                        <th>Họ tên &amp; Liên hệ</th>
                        <th>Nhóm quyền</th>
                        <th>Kho / Xưởng phụ trách</th>
                        <th>Đăng nhập gần nhất</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($users as $u): ?>

                        <tr>

                            <td class="small">

                                <code>
                                                                <?= wmsEsc($u['account_code'] ?? ('TK-' . $u['id'])) ?>
                                                            </code>

                                <div class="text-muted">
                                    <?= wmsEsc($u['employee_code'] ?? '') ?>
                                </div>

                            </td>

                            <td class="fw-bold">
                                <?= wmsEsc($u['username']) ?>
                            </td>

                            <td>

                                <div class="fw-semibold">
                                    <?= wmsEsc($u['fullname']) ?>
                                </div>

                                <div class="small text-muted">
                                    <?= wmsEsc($u['email'] ?? '—') ?>
                                    &bull;
                                    <?= wmsEsc($u['phone'] ?? '—') ?>
                                </div>

                            </td>

                            <td>

                                <span class="badge bg-<?= wmsEsc(ROLES_LIST[$u['role_code']]['badge'] ?? 'secondary') ?>">
                                    <?= wmsEsc($u['role_name']) ?>
                                </span>

                            </td>

                            <td>

                                <?php if ($u['role_code'] === ROLE_STAFF): ?>

                                    <?php if (!empty($u['warehouse_code'])): ?>

                                        <div class="small text-primary fw-semibold">

                                            <?= wmsEsc(
                                                $u['warehouse_code'] . ' - '
                                                . $u['warehouse_name']
                                            ) ?>

                                        </div>

                                    <?php else: ?>

                                        <span class="small text-danger">
                                            Chưa phân công kho
                                        </span>

                                    <?php endif; ?>

                                <?php elseif (!empty($u['workshop_name'])): ?>

                                    <div class="small text-muted">
                                        <?= wmsEsc($u['workshop_name']) ?>
                                    </div>

                                <?php else: ?>

                                    <span class="text-muted">—</span>

                                <?php endif; ?>

                            </td>

                            <td class="small text-muted">

                                <?= formatDateTime($u['last_login']) ?>

                            </td>

                            <td>

                                <span class="badge <?= (int) $u['is_active'] === 1 ? 'bg-success' : 'bg-danger' ?>">

                                    <?= (int) $u['is_active'] === 1
                                        ? 'Hoạt động'
                                        : 'Đã khóa' ?>

                                </span>

                            </td>

                            <td class="text-end">

                                <?php
                                $editData = [
                                    'id' => $u['id'],
                                    'username' => $u['username'],
                                    'fullname' => $u['fullname'],
                                    'role_id' => $u['role_id'],
                                    'email' => $u['email'],
                                    'phone' => $u['phone'],
                                    'workshop_id' => $u['workshop_id'],
                                    'warehouse_id' => $u['warehouse_id']
                                ];
                                ?>

                                <button type="button" class="btn btn-sm btn-light border me-1"
                                    onclick="openEditUser(<?= wmsEsc(json_encode($editData, JSON_UNESCAPED_UNICODE)) ?>)">
                                    <i class="fa-solid fa-pen"></i>
                                </button>

                                <?php if ((int) $u['id'] !== (int) currentUser()['id']): ?>

                                    <form method="post" class="d-inline"
                                        onsubmit="return confirm('Xác nhận thay đổi trạng thái tài khoản?')">

                                        <?= csrfField() ?>

                                        <input type="hidden" name="action" value="toggle_active">

                                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">

                                        <button type="submit"
                                            class="btn btn-sm <?= (int) $u['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">

                                            <i
                                                class="fa-solid <?= (int) $u['is_active'] === 1 ? 'fa-lock' : 'fa-lock-open' ?>"></i>

                                        </button>

                                    </form>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if ($users === []): ?>

                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Không có dữ liệu tài khoản.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white fw-bold">
            Ma trận 9 Nhóm Quyền (RBAC)
        </div>

        <div class="table-responsive">

            <table class="table table-sm table-bordered mb-0">

                <thead class="table-light">

                    <tr>
                        <th>Mã</th>
                        <th>Tên Nhóm Quyền</th>
                        <th>Mô tả phạm vi chức năng</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($roles as $r): ?>

                        <tr>

                            <td>
                                <code><?= wmsEsc($r['code']) ?></code>
                            </td>

                            <td class="fw-semibold">
                                <?= wmsEsc($r['name']) ?>
                            </td>

                            <td class="small text-muted">
                                <?= wmsEsc($r['description']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- FORM THÊM VÀ CẬP NHẬT TÀI KHOẢN -->

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog">

        <div class="modal-content">

            <form method="post">

                <?= csrfField() ?>

                <input type="hidden" name="action" id="uAction" value="create_user">

                <input type="hidden" name="user_id" id="uId" value="">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold" id="userModalTitle">
                        Thêm Tài Khoản
                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label small fw-bold">
                                Tên đăng nhập *
                            </label>

                            <input type="text" name="username" id="uUsername" class="form-control form-control-sm"
                                maxlength="50" required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label small fw-bold" id="uPassLabel">
                                Mật khẩu (≥ 6 ký tự) *
                            </label>

                            <input type="password" name="password" id="uPassword" class="form-control form-control-sm"
                                minlength="6">

                        </div>

                        <div class="col-12">

                            <label class="form-label small fw-bold">
                                Họ và tên *
                            </label>

                            <input type="text" name="fullname" id="uFullname" class="form-control form-control-sm"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label small fw-bold">
                                Nhóm quyền *
                            </label>

                            <select name="role_id" id="uRole" class="form-select form-select-sm" required>

                                <?php foreach ($roles as $r): ?>

                                    <option value="<?= (int) $r['id'] ?>" data-role="<?= wmsEsc($r['code']) ?>">
                                        <?= wmsEsc($r['name']) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6" id="workshopAssignmentGroup">

                            <label class="form-label small fw-bold">
                                Xưởng phụ trách
                            </label>

                            <select name="workshop_id" id="uWorkshop" class="form-select form-select-sm">

                                <option value="">
                                    -- Không thuộc xưởng --
                                </option>

                                <?php foreach ($workshops as $ws): ?>

                                    <option value="<?= (int) $ws['id'] ?>">

                                        <?= wmsEsc(
                                            $ws['workshop_code'] . ' - '
                                            . $ws['workshop_name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6" id="warehouseAssignmentGroup">

                            <label class="form-label small fw-bold">
                                Kho phụ trách *
                            </label>

                            <select name="warehouse_id" id="uWarehouse" class="form-select form-select-sm">

                                <option value="">
                                    -- Chọn kho phụ trách --
                                </option>

                                <?php foreach ($warehouses as $wh): ?>

                                    <option value="<?= (int) $wh['id'] ?>">

                                        <?= wmsEsc(
                                            $wh['code'] . ' - '
                                            . $wh['name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label small fw-bold">
                                Email
                            </label>

                            <input type="email" name="email" id="uEmail" class="form-control form-control-sm">

                        </div>

                        <div class="col-md-6">

                            <label class="form-label small fw-bold">
                                Số điện thoại
                            </label>

                            <input type="text" name="phone" id="uPhone" class="form-control form-control-sm">

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">
                        Hủy
                    </button>

                    <button type="submit" class="btn btn-primary btn-sm">
                        Lưu tài khoản
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>

    function updateWarehouseAssignment() {

        const roleSelect = document.getElementById('uRole');

        const warehouseSelect = document.getElementById('uWarehouse');
        const warehouseGroup = document.getElementById('warehouseAssignmentGroup');

        const workshopSelect = document.getElementById('uWorkshop');
        const workshopGroup = document.getElementById('workshopAssignmentGroup');

        const selectedRole = roleSelect.options[roleSelect.selectedIndex];

        const roleCode = selectedRole
            ? selectedRole.dataset.role
            : '';

        const isStaff = roleCode === 'staff';

        warehouseGroup.style.display = isStaff ? '' : 'none';

        warehouseSelect.required = isStaff;
        warehouseSelect.disabled = !isStaff;

        workshopGroup.style.display = isStaff ? 'none' : '';

        if (isStaff) {
            workshopSelect.value = '';
        } else {
            warehouseSelect.value = '';
        }
    }

    function openCreateUser() {

        document.getElementById('userModalTitle').textContent =
            'Thêm Tài Khoản Nhân Sự';

        document.getElementById('uAction').value = 'create_user';

        document.getElementById('uId').value = '';

        document.getElementById('uUsername').value = '';
        document.getElementById('uUsername').readOnly = false;

        document.getElementById('uPassword').value = '';
        document.getElementById('uPassword').required = true;

        document.getElementById('uPassLabel').textContent =
            'Mật khẩu (≥ 6 ký tự) *';

        document.getElementById('uFullname').value = '';

        document.getElementById('uEmail').value = '';
        document.getElementById('uPhone').value = '';

        document.getElementById('uWorkshop').value = '';
        document.getElementById('uWarehouse').value = '';

        document.getElementById('uRole').selectedIndex = 0;

        updateWarehouseAssignment();

        bootstrap.Modal.getOrCreateInstance(
            document.getElementById('userModal')
        ).show();
    }

    function openEditUser(u) {

        document.getElementById('userModalTitle').textContent =
            'Cập Nhật Tài Khoản: ' + u.username;

        document.getElementById('uAction').value = 'update_user';

        document.getElementById('uId').value = u.id;

        document.getElementById('uUsername').value = u.username;
        document.getElementById('uUsername').readOnly = true;

        document.getElementById('uPassword').required = false;
        document.getElementById('uPassword').value = '';

        document.getElementById('uPassLabel').textContent =
            'Đặt lại mật khẩu (để trống nếu giữ nguyên)';

        document.getElementById('uFullname').value = u.fullname || '';

        document.getElementById('uRole').value = u.role_id;

        document.getElementById('uWorkshop').value = u.workshop_id || '';
        document.getElementById('uWarehouse').value = u.warehouse_id || '';

        document.getElementById('uEmail').value = u.email || '';
        document.getElementById('uPhone').value = u.phone || '';

        updateWarehouseAssignment();

        bootstrap.Modal.getOrCreateInstance(
            document.getElementById('userModal')
        ).show();
    }

    document.getElementById('uRole').addEventListener(
        'change',
        updateWarehouseAssignment
    );

    updateWarehouseAssignment();

</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>