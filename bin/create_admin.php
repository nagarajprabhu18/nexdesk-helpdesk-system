<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}
require_once __DIR__ . '/../config/database.php';

function ask(string $label): string {
    fwrite(STDOUT, $label);
    return trim((string)fgets(STDIN));
}
function ask_password(string $label): string {
    fwrite(STDOUT, $label);
    $canHide = DIRECTORY_SEPARATOR !== '\\' && function_exists('shell_exec') && function_exists('posix_isatty') && posix_isatty(STDIN);
    if ($canHide) shell_exec('stty -echo');
    try { $password = rtrim((string)fgets(STDIN), "\r\n"); }
    finally { if ($canHide) { shell_exec('stty echo'); fwrite(STDOUT, "\n"); } }
    return $password;
}

try {
    $pdo = db();
    if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0) {
        fwrite(STDERR, "An administrator account already exists. No account was created.\n");
        exit(1);
    }
    $name = ask('Administrator name: ');
    $email = strtolower(ask('Administrator email: '));
    $password = ask_password('Password (10+ chars, letter and number): ');
    $confirm = ask_password('Confirm password: ');
    if (strlen($name) < 2 || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, "Enter a valid name and email address.\n");
        exit(1);
    }
    if (strlen($password) < 10 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password) || !hash_equals($password, $confirm)) {
        fwrite(STDERR, "Password did not meet the rules or confirmation did not match.\n");
        exit(1);
    }
    $stmt = $pdo->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'admin')");
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    fwrite(STDOUT, "Administrator account created. Sign in, then add categories and staff accounts.\n");
} catch (Throwable $error) {
    error_log((string)$error);
    fwrite(STDERR, "Could not create the administrator. Check database configuration and logs.\n");
    exit(1);
}
