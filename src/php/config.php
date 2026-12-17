<?php
declare(strict_types=1);

/**
 * Load local environment values without overriding server-provided variables.
 */
function loadEnvFile(string $filePath): void
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '#') === 0) {
            continue;
        }

        $separatorPos = strpos($trimmed, '=');
        if ($separatorPos === false) {
            continue;
        }

        $name = trim(substr($trimmed, 0, $separatorPos));
        $value = trim(substr($trimmed, $separatorPos + 1));

        if (strlen($value) >= 2) {
            $firstChar = $value[0];
            $lastChar = $value[strlen($value) - 1];
            if (($firstChar === '"' && $lastChar === '"') || ($firstChar === "'" && $lastChar === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if ($name !== '' && getenv($name) === false) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
        }
    }
}

loadEnvFile(dirname(__DIR__, 2) . '/.env');

/**
 * Return an environment value or its fallback.
 */
function envValue(string $key, string $default = ''): string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

date_default_timezone_set(envValue('APP_TIMEZONE', 'America/Lima'));

/**
 * Return a reusable PDO connection configured for native prepared statements.
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Support application DB_* variables and platform MYSQL* variables.
    $host = envValue('DB_HOST', envValue('MYSQLHOST', '127.0.0.1'));
    $port = envValue('DB_PORT', envValue('MYSQLPORT', '3306'));
    $dbName = envValue('DB_NAME', envValue('MYSQLDATABASE', 'elementor_form_db'));
    $user = envValue('DB_USER', envValue('MYSQLUSER', 'root'));
    $pass = envValue('DB_PASS', envValue('MYSQLPASSWORD', ''));
    $charset = envValue('DB_CHARSET', 'utf8mb4');

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $host,
        $port,
        $dbName,
        $charset
    );

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
