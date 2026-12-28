<?php
/**
 * Meridian SIWMS - Database Configuration (PDO / InnoDB)
 *
 * Loads environment variables from .env / .env.local, exposes a shared
 * PDO connection with strict prepared statements, and provides atomic
 * dbTransaction() execution.
 */

declare(strict_types=1);

require_once __DIR__ . '/app.php';

function loadEnvFile(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (str_starts_with($trimmed, 'export ')) {
            $trimmed = ltrim(substr($trimmed, 7));
        }

        $separatorPos = strpos($trimmed, '=');
        if ($separatorPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $separatorPos));
        if ($key === '' || getenv($key) !== false || array_key_exists($key, $_ENV)) {
            continue;
        }

        $value = trim(substr($trimmed, $separatorPos + 1));
        $length = strlen($value);
        if (
            $length >= 2 &&
            (($value[0] === '"' && $value[$length - 1] === '"') ||
             ($value[0] === "'" && $value[$length - 1] === "'"))
        ) {
            $value = substr($value, 1, -1);
        } elseif (($commentPos = strpos($value, ' #')) !== false) {
            $value = rtrim(substr($value, 0, $commentPos));
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv($key . '=' . $value);
    }
}

function envValue(string $key, string $default = ''): string
{
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }

    $value = getenv($key);
    return $value !== false ? (string) $value : $default;
}

$rootDir = dirname(__DIR__);
loadEnvFile($rootDir . '/.env.local');
loadEnvFile($rootDir . '/.env');

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? (array) require $localConfigPath : [];

$dbDefaults = [
    'host'    => envValue('SIWMS_DB_HOST', envValue('DB_HOST', '127.0.0.1')),
    'port'    => (int) envValue('SIWMS_DB_PORT', envValue('DB_PORT', '3306')),
    'name'    => envValue('SIWMS_DB_NAME', envValue('DB_NAME', 'SIWMS_database')),
    'user'    => envValue('SIWMS_DB_USER', envValue('DB_USER', 'root')),
    'pass'    => envValue('SIWMS_DB_PASS', envValue('DB_PASS', '')),
    'charset' => envValue('SIWMS_DB_CHARSET', 'utf8mb4'),
    'socket'  => envValue('SIWMS_DB_SOCKET', ''),
];

$dbConfig = array_merge($dbDefaults, $localConfig);

if (!defined('DB_HOST'))    define('DB_HOST', (string) $dbConfig['host']);
if (!defined('DB_PORT'))    define('DB_PORT', (int) $dbConfig['port']);
if (!defined('DB_NAME'))    define('DB_NAME', (string) $dbConfig['name']);
if (!defined('DB_USER'))    define('DB_USER', (string) $dbConfig['user']);
if (!defined('DB_PASS'))    define('DB_PASS', (string) $dbConfig['pass']);
if (!defined('DB_CHARSET')) define('DB_CHARSET', (string) $dbConfig['charset']);
if (!defined('DB_SOCKET'))  define('DB_SOCKET', (string) $dbConfig['socket']);

function getDbConnection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    if (DB_NAME === '' || DB_USER === '') {
        throw new RuntimeException('Database configuration is incomplete. Set SIWMS_DB_NAME and SIWMS_DB_USER in .env.');
    }

    if (DB_SOCKET !== '') {
        $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', DB_SOCKET, DB_NAME, DB_CHARSET);
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $connection = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('Meridian SIWMS database connection failed: ' . $e->getMessage());
        throw new RuntimeException('Unable to connect to the SIWMS database. Ensure MySQL/MariaDB is running.', 0, $e);
    }

    return $connection;
}

/**
 * Executes a callback atomically within a database transaction.
 */
function dbTransaction(callable $callback): mixed
{
    $db = getDbConnection();
    $ownsTransaction = !$db->inTransaction();

    if ($ownsTransaction) {
        $db->beginTransaction();
    }

    try {
        $result = $callback($db);
        if ($ownsTransaction && $db->inTransaction()) {
            $db->commit();
        }
        return $result;
    } catch (Throwable $e) {
        if ($ownsTransaction && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}
