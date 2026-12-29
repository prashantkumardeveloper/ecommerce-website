<?php
/**
 * PDO MySQL Database Connection
 * Reads all credentials from environment / .env (never hardcoded).
 */

require_once __DIR__ . '/env.php';

function env_value(string $key, ?string $default = null): ?string
{
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }
    $val = getenv($key);
    return $val !== false ? (string) $val : $default;
}

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    $host = env_value('DB_HOST');
    $port = env_value('DB_PORT', '3306');
    $name = env_value('DB_NAME');
    $user = env_value('DB_USER');
    $pass = env_value('DB_PASS');

    if ($host === null || $name === null || $user === null || $pass === null) {
        http_response_code(500);
        $hint = is_file($envFile)
            ? 'Ensure DB_HOST, DB_NAME, DB_USER, and DB_PASS are defined in your .env file.'
            : 'Copy .env.example to .env and configure your local database settings.';
        exit('Database configuration is missing. ' . htmlspecialchars($hint, ENT_QUOTES, 'UTF-8'));
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $sslMode = strtolower((string) env_value('DB_SSL', 'false'));
    if (in_array($sslMode, ['1', 'true', 'yes', 'required'], true)) {
        $caPath = env_value('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
        if ($caPath !== null && $caPath !== '' && is_file($caPath)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
        }
        $verify = strtolower((string) env_value('DB_SSL_VERIFY', 'true'));
        if (in_array($verify, ['0', 'false', 'no'], true)) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Unable to connect to the database. Verify MySQL is running in XAMPP and check your .env settings.');
    }

    return $pdo;
}
