<?php
/**
 * Định nghĩa Hằng số và Thiết lập Hệ thống WMS
 * Bao gồm 9 Vai trò (Actors), 11 Kho chuẩn FR-02, Trạng thái chứng từ FR-19
 */

if (date_default_timezone_get() !== 'Asia/Ho_Chi_Minh') {
    date_default_timezone_set('Asia/Ho_Chi_Minh');
}

// Tự động nhận diện Base URL theo thư mục triển khai (vd: /QuanLyKhoHang-Sixtar, /QuanLyKhoHang, hoặc '' ở root)
function detectBaseUrl(): string
{
    $projectRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    $projectRootNorm = rtrim(str_replace('\\', '/', $projectRoot), '/');
    $caseInsensitive = DIRECTORY_SEPARATOR === '\\';

    $docRootRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if ($docRootRaw !== '') {
        $docRoot = realpath($docRootRaw) ?: $docRootRaw;
        $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');

        if ($docRootNorm !== '') {
            $matchesRoot = $caseInsensitive
                ? stripos($projectRootNorm, $docRootNorm) === 0
                : strpos($projectRootNorm, $docRootNorm) === 0;

            if ($matchesRoot) {
                $relative = substr($projectRootNorm, strlen($docRootNorm));
                if ($relative === '' || $relative[0] === '/') {
                    if ($relative === '') {
                        return '';
                    }
                    $segments = array_map('rawurlencode', array_filter(explode('/', $relative), static fn($s) => $s !== ''));
                    return '/' . implode('/', $segments);
                }
            }
        }
    }

    $scriptFilename = $_SERVER['SCRIPT_FILENAME'] ?? '';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    if ($scriptFilename !== '' && $scriptName !== '') {
        $scriptReal = realpath($scriptFilename) ?: $scriptFilename;
        $scriptRealNorm = str_replace('\\', '/', $scriptReal);
        $matchesProject = $caseInsensitive
            ? stripos($scriptRealNorm, $projectRootNorm . '/') === 0
            : strpos($scriptRealNorm, $projectRootNorm . '/') === 0;

        if ($matchesProject) {
            $relScript = substr($scriptRealNorm, strlen($projectRootNorm));
            $scriptNameNorm = str_replace('\\', '/', $scriptName);
            if (
                strlen($scriptNameNorm) >= strlen($relScript)
                && substr_compare($scriptNameNorm, $relScript, -strlen($relScript), strlen($relScript), $caseInsensitive) === 0
            ) {
                return rtrim(substr($scriptNameNorm, 0, -strlen($relScript)), '/');
            }
        }
    }

    return '/' . rawurlencode(basename($projectRoot));
}

define('BASE_URL', detectBaseUrl());
define('APP_NAME', 'Coca-Cola WMS');
define('APP_VERSION', '1.0.0');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || str_starts_with(strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')), 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_URL . '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// 9 Vai trò người dùng (Actors theo đặc tả)
define('ROLE_ADMIN', 'admin');             // Quản trị hệ thống (FR-01, FR-20)
define('ROLE_DIRECTOR', 'director');       // Ban Giám đốc (FR-02, FR-15, FR-17)
define('ROLE_MANAGER', 'manager');         // Quản lý kho (FR-02 -> FR-19)
define('ROLE_STAFF', 'staff');             // Nhân viên kho / Thủ kho
define('ROLE_QC', 'qc');                   // QA / QC kiểm định chất lượng (FR-06, FR-08, FR-11)
define('ROLE_PROCUREMENT', 'procurement'); // Mua hàng (FR-05, FR-06)
define('ROLE_WORKSHOP', 'workshop');       // Xưởng sản xuất (FR-07, FR-08)
define('ROLE_PLANNING', 'planning');       // Lập kế hoạch (FR-07, FR-12)
define('ROLE_SALES', 'sales');             // Bán hàng (FR-09)

// Tên hiển thị của các vai trò
const ROLES_LIST = [
    ROLE_ADMIN => ['name' => 'Quản trị hệ thống', 'badge' => 'danger', 'icon' => 'fa-shield-halved'],
    ROLE_DIRECTOR => ['name' => 'Ban Giám đốc', 'badge' => 'primary', 'icon' => 'fa-user-tie'],
    ROLE_MANAGER => ['name' => 'Quản lý kho', 'badge' => 'warning', 'icon' => 'fa-user-gear'],
    ROLE_STAFF => ['name' => 'Nhân viên kho', 'badge' => 'info', 'icon' => 'fa-boxes-packing'],
    ROLE_QC => ['name' => 'QA/QC Chất lượng', 'badge' => 'success', 'icon' => 'fa-microscope'],
    ROLE_PROCUREMENT => ['name' => 'Bộ phận Mua hàng', 'badge' => 'secondary', 'icon' => 'fa-cart-shopping'],
    ROLE_WORKSHOP => ['name' => 'Xưởng sản xuất', 'badge' => 'dark', 'icon' => 'fa-industry'],
    ROLE_PLANNING => ['name' => 'Lập kế hoạch', 'badge' => 'teal', 'icon' => 'fa-calendar-days'],
    ROLE_SALES => ['name' => 'Bộ phận Bán hàng', 'badge' => 'purple', 'icon' => 'fa-truck-fast'],
];

// Danh sách 11 Kho chuẩn (FR-02)
const WAREHOUSES_DEF = [
    // 5 kho nguyên liệu và bao bì
    ['code' => 'KNL-01', 'name' => 'Kho nguyên liệu 01', 'type' => 'RAW_MATERIAL', 'capacity_m3' => 2500, 'location' => 'Khu A - kho nguyên liệu 01'],
    ['code' => 'KNL-02', 'name' => 'Kho nguyên liệu 02', 'type' => 'RAW_MATERIAL', 'capacity_m3' => 1800, 'location' => 'Khu A - kho nguyên liệu 02'],
    ['code' => 'KNL-03', 'name' => 'Kho nguyên liệu 03', 'type' => 'RAW_MATERIAL', 'capacity_m3' => 800, 'location' => 'Khu vực kho nguyên liệu 03'],
    ['code' => 'KNL-04', 'name' => 'Kho nguyên liệu 04', 'type' => 'RAW_MATERIAL', 'capacity_m3' => 3000, 'location' => 'Khu B - kho nguyên liệu 04'],
    ['code' => 'KNL-05', 'name' => 'Kho nguyên liệu 05', 'type' => 'RAW_MATERIAL', 'capacity_m3' => 2000, 'location' => 'Khu B - kho nguyên liệu 05'],
    // 5 kho thành phẩm theo quy cách và luồng phân phối
    ['code' => 'KTP-01', 'name' => 'Kho thành phẩm 01', 'type' => 'FINISHED_GOODS', 'capacity_m3' => 3500, 'location' => 'Khu vực kho thành phẩm 01'],
    ['code' => 'KTP-02', 'name' => 'Kho thành phẩm 02', 'type' => 'FINISHED_GOODS', 'capacity_m3' => 4000, 'location' => 'Khu vực kho thành phẩm 02'],
    ['code' => 'KTP-03', 'name' => 'Kho thành phẩm 03', 'type' => 'FINISHED_GOODS', 'capacity_m3' => 3000, 'location' => 'Khu vực kho thành phẩm 03'],
    ['code' => 'KTP-04', 'name' => 'Kho thành phẩm 04', 'type' => 'FINISHED_GOODS', 'capacity_m3' => 900, 'location' => 'Khu vực kho thành phẩm 04'],
    ['code' => 'KTP-05', 'name' => 'Kho thành phẩm 05', 'type' => 'FINISHED_GOODS', 'capacity_m3' => 2800, 'location' => 'Khu vực kho thành phẩm 05'],
    // 1 kho cách ly hàng lỗi và hàng trả về
    ['code' => 'KHL-01', 'name' => 'Kho cách ly hàng lỗi & hàng trả về', 'type' => 'DEFECTIVE_RETURN', 'capacity_m3' => 1500, 'location' => 'Khu cách ly chờ QA/QC xử lý'],
];

const PAGE_ROLE_ACCESS = [
    'dashboard' => [ROLE_ADMIN, ROLE_DIRECTOR, ROLE_MANAGER, ROLE_STAFF, ROLE_QC, ROLE_PROCUREMENT, ROLE_WORKSHOP, ROLE_PLANNING, ROLE_SALES],
    'warehouses' => [ROLE_DIRECTOR, ROLE_MANAGER],
    'locations' => [ROLE_MANAGER, ROLE_STAFF],
    'products' => [ROLE_DIRECTOR, ROLE_MANAGER, ROLE_STAFF, ROLE_QC, ROLE_PROCUREMENT, ROLE_WORKSHOP, ROLE_PLANNING, ROLE_SALES],
    'partners' => [ROLE_DIRECTOR, ROLE_MANAGER, ROLE_PROCUREMENT, ROLE_SALES],
    'inventory' => [ROLE_DIRECTOR, ROLE_MANAGER, ROLE_STAFF, ROLE_PROCUREMENT, ROLE_PLANNING, ROLE_SALES],
    'po' => [ROLE_MANAGER, ROLE_PROCUREMENT],
    'sales_orders' => [ROLE_DIRECTOR, ROLE_MANAGER, ROLE_SALES],
    'receipts_raw' => [ROLE_MANAGER, ROLE_STAFF],
    'receipts_finished' => [ROLE_MANAGER, ROLE_STAFF, ROLE_QC, ROLE_WORKSHOP],
    'issues_raw' => [ROLE_MANAGER, ROLE_STAFF, ROLE_WORKSHOP, ROLE_PLANNING],
    'issues_finished' => [ROLE_MANAGER, ROLE_STAFF, ROLE_SALES],
    'transfers' => [ROLE_MANAGER, ROLE_STAFF],
    'defective' => [ROLE_MANAGER, ROLE_STAFF, ROLE_QC, ROLE_PROCUREMENT, ROLE_WORKSHOP, ROLE_SALES],
    'production_planning' => [ROLE_PLANNING, ROLE_MANAGER],
    'production_output' => [ROLE_WORKSHOP],
    'material_requests' => [ROLE_MANAGER, ROLE_WORKSHOP, ROLE_PLANNING],
    'audits' => [ROLE_DIRECTOR, ROLE_MANAGER, ROLE_STAFF, ROLE_QC],
    'documents' => [ROLE_DIRECTOR, ROLE_MANAGER, ROLE_STAFF, ROLE_QC, ROLE_PROCUREMENT, ROLE_WORKSHOP, ROLE_PLANNING, ROLE_SALES],
    'reports' => [ROLE_DIRECTOR, ROLE_MANAGER],
    'audit_logs' => [ROLE_DIRECTOR, ROLE_MANAGER],
    'scanner' => [ROLE_MANAGER, ROLE_STAFF],
    'qaqc' => [ROLE_QC],
    'users' => [ROLE_ADMIN],
];


// Danh sách các trang đã hoàn thành phân quyền theo kho.
const WAREHOUSE_SCOPED_STAFF_PAGES = [
    'dashboard',
    'inventory',
    'receipts_raw',
    'receipts_finished',
    'issues_raw',
    'issues_finished',
    'locations',
    'audits',
    'transfers',
    'defective',
    'documents',
    'scanner',
    'products',
];
function currentUser(): ?array
{
    $sessionUser = $_SESSION['current_user'] ?? null;

    if (
        empty($_SESSION['authenticated'])
        || !is_array($sessionUser)
    ) {
        return null;
    }

    $id = (int) ($sessionUser['id'] ?? 0);

    if ($id <= 0) {
        return null;
    }

    static $cachedId = null;
    static $cachedUser = null;

    if ($cachedId === $id) {
        return $cachedUser;
    }

    require_once __DIR__ . '/database.php';

    try {

        $pdo = Database::getConnection();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException(
                'Không kết nối được cơ sở dữ liệu.'
            );
        }

        $stmt = $pdo->prepare(
            'SELECT
                u.id,
                u.username,
                u.fullname,
                u.email,
                r.code AS role,
                r.name AS role_name,
                u.workshop_id,
                u.warehouse_id,
                w.code AS warehouse_code,
                w.name AS warehouse_name,
                w.type AS warehouse_type
             FROM users u
             JOIN roles r
                ON r.id = u.role_id
             LEFT JOIN warehouses w
                ON w.id = u.warehouse_id
             WHERE u.id = ?
               AND u.is_active = 1'
        );

        $stmt->execute([$id]);

        $account = $stmt->fetch();

        $cachedId = $id;

        if (!$account) {

            unset(
                $_SESSION['authenticated'],
                $_SESSION['current_user']
            );

            return null;
        }

        $account['id'] = (int) $account['id'];

        $account['warehouse_id'] =
            $account['warehouse_id'] === null
            ? null
            : (int) $account['warehouse_id'];

        $account['workshop_id'] =
            $account['workshop_id'] === null
            ? null
            : (int) $account['workshop_id'];

        $cachedUser = $account;

        $_SESSION['current_user'] = $account;

        return $cachedUser;

    } catch (Throwable $e) {

        error_log(
            '[CURRENT_USER] ' . $e->getMessage()
        );

        unset(
            $_SESSION['authenticated'],
            $_SESSION['current_user']
        );

        return null;
    }
}

function hasRole(...$roles): bool
{
    $user = currentUser();

    return $user !== null
        && in_array($user['role'], $roles, true);
}

// Lấy ID kho mà nhân viên được phân công.
function staffWarehouseId(): ?int
{
    $user = currentUser();

    if ($user === null) {
        throw new DomainException(
            'Phiên đăng nhập không hợp lệ.'
        );
    }

    // Các vai trò khác giữ nguyên phạm vi quyền hiện tại.
    if ($user['role'] !== ROLE_STAFF) {
        return null;
    }

    $warehouseId = (int) (
        $user['warehouse_id'] ?? 0
    );

    if (
        $warehouseId <= 0
        || empty($user['warehouse_type'])
    ) {
        throw new DomainException(
            'Tài khoản chưa được phân công kho.'
        );
    }

    return $warehouseId;
}

// Kiểm tra nhân viên có được xử lý chứng từ của kho hay không.
function assertWarehouseAccess(int $warehouseId): void
{
    $scope = staffWarehouseId();

    if (
        $warehouseId <= 0
        || (
            $scope !== null
            && $scope !== $warehouseId
        )
    ) {
        throw new DomainException(
            'Bạn không có quyền xử lý chứng từ của kho này.'
        );
    }
}

// Kiểm tra quyền truy cập chức năng.
// Pham vi tra cuu ton kho cua bo phan mua va ban hang.
function stockLookupWarehouseType(): ?string
{
    if (hasRole(ROLE_PROCUREMENT)) {
        return 'RAW_MATERIAL';
    }

    if (hasRole(ROLE_SALES)) {
        return 'FINISHED_GOODS';
    }

    return null;
}

// Kiem ke mu: nhan vien khong duoc doc ton so sach.
function staffAuditRestricted(): bool
{
    $user = currentUser();

    if (!$user || $user['role'] !== ROLE_STAFF) {
        return false;
    }

    static $restricted = null;

    if ($restricted !== null) {
        return $restricted;
    }

    $warehouseId = (int) ($user['warehouse_id'] ?? 0);

    if ($warehouseId <= 0) {
        return $restricted = true;
    }

    try {

        require_once __DIR__ . '/database.php';

        $pdo = Database::getConnection();

        if (!$pdo instanceof PDO) {
            return $restricted = true;
        }

        $stmt = $pdo->prepare(
            "SELECT CASE
                WHEN w.is_audit_locked = 1
                OR EXISTS (
                    SELECT 1
                    FROM inventory_audits a
                    WHERE a.warehouse_id = w.id
                    AND a.status IN (
                        'IN_PROGRESS',
                        'WAITING_MANAGER',
                        'WAITING_DIRECTOR'
                    )
                )
                THEN 1
                ELSE 0
             END
             FROM warehouses w
             WHERE w.id = ?"
        );

        $stmt->execute([$warehouseId]);

        $state = $stmt->fetchColumn();

        return $restricted =
            $state === false || (int) $state === 1;

    } catch (Throwable $e) {

        error_log(
            'Audit permission check: ' . $e->getMessage()
        );

        return $restricted = true;
    }
}

function canAccessPage(string $page): bool
{
    $user = currentUser();

    // Trong luc kiem ke, nhan vien chi duoc vao
    // dashboard va trang nhap so dem kiem ke.
    if (
        staffAuditRestricted()
        && !in_array(
            $page,
            ['dashboard', 'audits'],
            true
        )
    ) {
        return false;
    }

    if ($user === null) {
        return false;
    }

    if (
        !in_array(
            $user['role'],
            PAGE_ROLE_ACCESS[$page] ?? [],
            true
        )
    ) {
        return false;
    }

    // Các vai trò không phải nhân viên kho giữ nguyên quyền.
    if ($user['role'] !== ROLE_STAFF) {
        return true;
    }

    // Nhân viên bắt buộc phải được phân công kho.
    if (
        empty($user['warehouse_id'])
        || empty($user['warehouse_type'])
    ) {
        return false;
    }

    // Chặn các trang chưa hoàn thành phân quyền theo kho.
    if (
        !in_array(
            $page,
            WAREHOUSE_SCOPED_STAFF_PAGES,
            true
        )
    ) {
        return false;
    }

    // Chỉ kho nguyên liệu được nhập/xuất nguyên liệu.
    if (
        in_array(
            $page,
            ['receipts_raw', 'issues_raw'],
            true
        )
    ) {
        return $user['warehouse_type']
            === 'RAW_MATERIAL';
    }

    // Chỉ kho thành phẩm được nhập/xuất thành phẩm.
    if (
        in_array(
            $page,
            ['receipts_finished', 'issues_finished'],
            true
        )
    ) {
        return $user['warehouse_type']
            === 'FINISHED_GOODS';
    }

    return true;
}

function requirePageAccess(string $page): void
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, private, max-age=0');
        header('Pragma: no-cache');
    }
    $user = currentUser();

    if ($user === null) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }

    if (canAccessPage($page)) {
        return;
    }

    if ($user['role'] === ROLE_STAFF) {

        http_response_code(403);

        $message = empty($user['warehouse_id'])
            || empty($user['warehouse_type'])
            ? 'Tài khoản chưa được phân công kho phụ trách.'
            : (
                staffAuditRestricted()
                    ? 'Kho đang kiểm kê. Nhân viên chỉ được nhập số đếm kiểm kê cho đến khi kho được mở khóa.'
                    : 'Tài khoản không có quyền truy cập chức năng này.'
            );

        echo '<!DOCTYPE html>
        <html lang="vi">
        <head>
            <meta charset="UTF-8">
            <title>Thông báo phân quyền</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    background: #f1f5f9;
                    text-align: center;
                    padding: 80px 20px;
                }
                .notice {
                    background: white;
                    padding: 40px;
                    max-width: 600px;
                    margin: auto;
                    border-radius: 12px;
                }
                button, a {
                    display: inline-block;
                    background: #dc2626;
                    color: white;
                    padding: 12px 24px;
                    border: none;
                    border-radius: 6px;
                    cursor: pointer;
                    text-decoration: none;
                    margin: 8px;
                }
                form {
                    display: inline-block;
                }
            </style>
        </head>
        <body>
            <div class="notice">
                <h2 style="color: #dc2626;">
                    Không có quyền truy cập
                </h2>';

        echo '<p>Tài khoản: <strong>'
            . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8')
            . '</strong></p>';

        echo '<p>'
            . htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
            . '</p>';

        if (canAccessPage('dashboard')) {
            echo '<a href="' . BASE_URL . '/pages/dashboard/">
                Về trang chủ
            </a>';
        }

        echo '<form method="post" action="' . BASE_URL . '/auth/logout.php">'
            . csrfField()
            . '<button type="submit">Đăng xuất</button>
            </form>';

        echo '</div></body></html>';

        exit;
    }

    setFlashMessage(
        'warning',
        'Tài khoản của bạn không được cấp quyền truy cập chức năng này.'
    );

    header('Location: ' . BASE_URL . '/pages/dashboard/');
    exit;
}
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function isValidCsrfToken($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function setFlashMessage(string $type, string $message): void
{
    $_SESSION['flash_message'] = ['type' => $type, 'message' => $message];
}

function consumeFlashMessage(): ?array
{
    $message = $_SESSION['flash_message'] ?? null;
    unset($_SESSION['flash_message']);

    return $message;
}

// Helper format tiền tệ & ngày tháng
function formatCurrency($amount): string
{
    return number_format($amount, 0, ',', '.') . ' ₫';
}

function formatDate($dateStr): string
{
    if (!$dateStr)
        return '---';
    return date('d/m/Y', strtotime($dateStr));
}

function formatDateTime($dateStr): string
{
    if (!$dateStr)
        return '---';
    return date('d/m/Y H:i', strtotime($dateStr));
}

require_once __DIR__ . '/../includes/wms_helpers.php';
