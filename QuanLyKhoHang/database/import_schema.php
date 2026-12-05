<?php
/**
 * CLI Schema Importer — QuanLyKhoHang-Sixtar (Coca-Cola WMS)
 *
 * Dùng PHP PDO (mysqlnd) hỗ trợ sẵn caching_sha2_password & SSL cho Aiven / MySQL 8 / MariaDB.
 * Chạy từ thư mục gốc dự án:
 *   C:\xampp\php\php.exe database\import_schema.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script này chỉ được chạy từ dòng lệnh (CLI).\n");
}

require_once __DIR__ . '/../config/database.php';

$schemaPath = __DIR__ . '/schema.sql';
if (!is_file($schemaPath)) {
    fwrite(STDERR, "Không tìm thấy file: {$schemaPath}\n");
    exit(1);
}

/**
 * Tách file SQL thành từng câu lệnh an toàn (bỏ qua comment và giữ nguyên chuỗi có dấu ;).
 *
 * @return list<string>
 */
function splitSqlStatements(string $sql): array
{
    // Xóa UTF-8 BOM nếu có
    if (str_starts_with($sql, "\xEF\xBB\xBF")) {
        $sql = substr($sql, 3);
    }

    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buffer .= $ch;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble && !$inBacktick) {
            if ($ch === '-' && $next === '-' && ($i + 2 >= $len || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\r" || $sql[$i + 2] === "\n")) {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($inSingle) {
            $buffer .= $ch;
            if ($ch === '\\' && $next !== '') {
                $buffer .= $next;
                $i++;
            } elseif ($ch === "'") {
                if ($next === "'") {
                    $buffer .= $next;
                    $i++;
                } else {
                    $inSingle = false;
                }
            }
            continue;
        }

        if ($inDouble) {
            $buffer .= $ch;
            if ($ch === '\\' && $next !== '') {
                $buffer .= $next;
                $i++;
            } elseif ($ch === '"') {
                if ($next === '"') {
                    $buffer .= $next;
                    $i++;
                } else {
                    $inDouble = false;
                }
            }
            continue;
        }

        if ($inBacktick) {
            $buffer .= $ch;
            if ($ch === '`') {
                if ($next === '`') {
                    $buffer .= $next;
                    $i++;
                } else {
                    $inBacktick = false;
                }
            }
            continue;
        }

        if ($ch === "'") {
            $inSingle = true;
            $buffer .= $ch;
        } elseif ($ch === '"') {
            $inDouble = true;
            $buffer .= $ch;
        } elseif ($ch === '`') {
            $inBacktick = true;
            $buffer .= $ch;
        } elseif ($ch === ';') {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

echo sprintf("Đang kết nối tới %s:%d (user=%s, db=%s, ssl=%s)...\n",
    DB_HOST,
    DB_PORT,
    DB_USER,
    DB_NAME,
    DB_SSL_CA !== '' ? basename(DB_SSL_CA) : 'off'
);

$dsn = sprintf('mysql:host=%s;port=%d;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => max(15, DB_CONNECT_TIMEOUT),
];

if (DB_SSL_CA !== '') {
    if (!is_file(DB_SSL_CA)) {
        fwrite(STDERR, "Không tìm thấy file SSL CA: " . DB_SSL_CA . "\n");
        exit(1);
    }
    if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = DB_SSL_VERIFY;
        }
    }
}

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    fwrite(STDERR, "Kết nối thất bại: " . $e->getMessage() . "\n");
    exit(1);
}

$sql = file_get_contents($schemaPath);
if ($sql === false) {
    fwrite(STDERR, "Không thể đọc file {$schemaPath}\n");
    exit(1);
}

// Nếu cấu hình DB_NAME khác mặc định quanlykhohang_db (vd: defaultdb), tự đồng bộ tên DB đích
if (DB_NAME !== 'quanlykhohang_db') {
    $safeDb = str_replace('`', '``', DB_NAME);
    $sql = preg_replace('/CREATE DATABASE IF NOT EXISTS `quanlykhohang_db`/', "CREATE DATABASE IF NOT EXISTS `{$safeDb}`", $sql, 1);
    $sql = preg_replace('/USE `quanlykhohang_db`/', "USE `{$safeDb}`", $sql, 1);
}

$statements = splitSqlStatements($sql);
echo sprintf("Bắt đầu import %d câu lệnh từ database/schema.sql...\n", count($statements));

$executed = 0;
foreach ($statements as $index => $stmt) {
    try {
        $pdo->exec($stmt);
        $executed++;
    } catch (PDOException $e) {
        $preview = preg_replace('/\s+/', ' ', substr($stmt, 0, 140));
        fwrite(STDERR, sprintf("Lỗi ở câu lệnh #%d (%s): %s\n", $index + 1, $preview, $e->getMessage()));
        exit(1);
    }
}

// Xác minh kết nối thực tế qua Database::getConnection()
$appPdo = Database::getConnection();
if ($appPdo === null) {
    fwrite(STDERR, "Import xong nhưng Database::getConnection() không kết nối được tới " . DB_NAME . ".\n");
    exit(1);
}

$tableCount = (int) $appPdo->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
$userCount = (int) $appPdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$warehouseCount = (int) $appPdo->query('SELECT COUNT(*) FROM warehouses')->fetchColumn();
$productCount = (int) $appPdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

echo sprintf(
    "Hoàn tất! Đã thực thi %d câu lệnh.\nXác minh DB `%s`: %d bảng | %d tài khoản | %d kho | %d sản phẩm.\n",
    $executed,
    DB_NAME,
    $tableCount,
    $userCount,
    $warehouseCount,
    $productCount
);
