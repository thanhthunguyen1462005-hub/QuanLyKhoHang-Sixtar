<?php
/**
 * Hệ Thống Quản Lý Kho Hàng Nhà Máy (Industrial WMS)
 * Cấu hình kết nối Cơ sở dữ liệu MySQL qua PDO
 *
 * Thứ tự ưu tiên cấu hình:
 *   1. Biến môi trường (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_CHARSET, DB_SSL_CA, DB_SSL_VERIFY)
 *   2. File cục bộ không commit lên Git: config/database.local.php (xem mẫu config/database.local.example.php)
 *   3. Mặc định XAMPP local (localhost:3306, user root, không mật khẩu, DB quanlykhohang_db)
 */

$localDbConfigPath = __DIR__ . '/database.local.php';
$localDbConfig = [];
if (is_file($localDbConfigPath)) {
    $loaded = require $localDbConfigPath;
    if (is_array($loaded)) {
        $localDbConfig = $loaded;
    }
}

$resolveDbSetting = static function (string $envKey, string $localKey, $default) use ($localDbConfig) {
    $envVal = getenv($envKey);
    if ($envVal !== false && $envVal !== '') {
        return $envVal;
    }
    if (array_key_exists($localKey, $localDbConfig) && $localDbConfig[$localKey] !== null) {
        return $localDbConfig[$localKey];
    }
    return $default;
};

define('DB_HOST', (string) $resolveDbSetting('DB_HOST', 'host', 'localhost'));
define('DB_USER', (string) $resolveDbSetting('DB_USER', 'user', 'root'));
define('DB_PASS', (string) $resolveDbSetting('DB_PASS', 'pass', ''));
define('DB_NAME', (string) $resolveDbSetting('DB_NAME', 'dbname', 'quanlykhohang_db'));
define('DB_PORT', (int) $resolveDbSetting('DB_PORT', 'port', 3306));
define('DB_CHARSET', (string) $resolveDbSetting('DB_CHARSET', 'charset', 'utf8mb4'));

$rawSslCa = $resolveDbSetting('DB_SSL_CA', 'ssl_ca', '');
$resolvedSslCa = '';
if (is_string($rawSslCa) && trim($rawSslCa) !== '') {
    $trimmedCa = trim($rawSslCa);
    $isAbsolute = str_starts_with($trimmedCa, '/')
        || str_starts_with($trimmedCa, '\\')
        || (strlen($trimmedCa) >= 2 && $trimmedCa[1] === ':');
    $resolvedSslCa = $isAbsolute ? $trimmedCa : (__DIR__ . DIRECTORY_SEPARATOR . $trimmedCa);
}

$rawSslVerify = $resolveDbSetting('DB_SSL_VERIFY', 'ssl_verify', true);
$resolvedSslVerify = is_bool($rawSslVerify)
    ? $rawSslVerify
    : !in_array(strtolower((string) $rawSslVerify), ['0', 'false', 'no', 'off'], true);

define('DB_SSL_CA', $resolvedSslCa);
define('DB_SSL_VERIFY', $resolvedSslVerify);
define('DB_CONNECT_TIMEOUT', max(1, (int) $resolveDbSetting('DB_CONNECT_TIMEOUT', 'connect_timeout', 5)));

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): ?PDO
    {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => DB_CONNECT_TIMEOUT,
                ];

                if (DB_SSL_CA !== '') {
                    if (!is_file(DB_SSL_CA)) {
                        error_log("Database SSL CA file not found: " . DB_SSL_CA);
                    } elseif (!is_readable(DB_SSL_CA)) {
                        error_log("Database SSL CA file is not readable: " . DB_SSL_CA);
                        return null;
                    } elseif (defined('PDO::MYSQL_ATTR_SSL_CA')) {
                        $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
                        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = DB_SSL_VERIFY;
                        }
                    }
                }

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                // Chuẩn hóa sql_mode và múi giờ (+07:00) để đồng bộ giữa MySQL cloud (Aiven UTC) và XAMPP local
                try {
                    self::$instance->exec(
                        "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"
                    );
                    self::$instance->exec("SET time_zone = '+07:00'");
                } catch (PDOException $modeEx) {
                    error_log("Database sql_mode setup skipped: " . $modeEx->getMessage());
                }
            } catch (PDOException $e) {
                // Ghi nhận lỗi nhưng không crash nếu nhóm chưa kịp import DB
                $sslDiag = sprintf(
                    'host=%s port=%d ssl_ca=%s exists=%s readable=%s size=%s verify=%s openssl=%s',
                    DB_HOST,
                    DB_PORT,
                    DB_SSL_CA !== '' ? DB_SSL_CA : 'none',
                    DB_SSL_CA !== '' && is_file(DB_SSL_CA) ? 'yes' : 'no',
                    DB_SSL_CA !== '' && is_readable(DB_SSL_CA) ? 'yes' : 'no',
                    DB_SSL_CA !== '' && is_readable(DB_SSL_CA) ? (string) @filesize(DB_SSL_CA) : 'n/a',
                    DB_SSL_VERIFY ? 'true' : 'false',
                    extension_loaded('openssl') ? 'yes' : 'no'
                );
                error_log("Database connection failed: " . $e->getMessage() . " [" . $sslDiag . "]");
                return null;
            }
        }
        return self::$instance;
    }
}
