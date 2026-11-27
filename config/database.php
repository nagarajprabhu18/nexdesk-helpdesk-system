<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    // Optional private local configuration for XAMPP. Environment variables take priority.
    $envFile = __DIR__ . '/../.env';
    if (is_file($envFile) && is_readable($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key); $value = trim(trim($value), "\"'");
            if (str_starts_with($key, 'NEXDESK_DB_') && getenv($key) === false) putenv($key . '=' . $value);
        }
    }
    $host = getenv('NEXDESK_DB_HOST') ?: '127.0.0.1';
    $port = getenv('NEXDESK_DB_PORT') ?: '3306';
    $name = getenv('NEXDESK_DB_NAME') ?: 'nexdesk';
    $user = getenv('NEXDESK_DB_USER');
    $pass = getenv('NEXDESK_DB_PASSWORD');
    $charset = getenv('NEXDESK_DB_CHARSET') ?: 'utf8mb4';
    if ($user === false || $pass === false) {
        throw new RuntimeException('Database environment is not configured. Set NEXDESK_DB_USER and NEXDESK_DB_PASSWORD.');
    }
    $socket = getenv('NEXDESK_DB_SOCKET');
    $dsn = $socket ? "mysql:unix_socket={$socket};dbname={$name};charset={$charset}" : "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
