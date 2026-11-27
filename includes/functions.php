<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (Throwable $error): void {
    error_log((string)$error);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo 'An unexpected application error occurred. Please try again later.';
});

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value);
    return $count === false ? strlen($value) : $count;
}

function app_path(string $path = ''): string
{
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (preg_match('~^(.*?)/(admin|employee|technician|tickets|actions|reports)(/|$)~', $script, $match)) {
        $base = $match[1];
    } else {
        $base = dirname($script);
        if ($base === '/' || $base === '.') {
            $base = '';
        }
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function go(string $path): never
{
    header('Location: ' . app_path($path));
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        go('login.php');
    }

    $query = db()->prepare('SELECT id,name,email,role,is_active FROM users WHERE id=?');
    $query->execute([$user['id']]);
    $freshUser = $query->fetch();
    if (!$freshUser || !(int)$freshUser['is_active']) {
        $_SESSION = [];
        session_destroy();
        go('login.php');
    }

    $_SESSION['user'] = $freshUser;
    return $freshUser;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        require __DIR__ . '/403.php';
        exit;
    }
    return $user;
}

function valid_date(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Your form expired. Go back, refresh, and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $value = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $value;
}

function audit(string $action, ?int $ticketId = null, ?int $targetUserId = null, array $details = []): void
{
    $user = current_user();
    $query = db()->prepare(
        'INSERT INTO activity_logs (user_id, ticket_id, target_user_id, action, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $query->execute([
        $user['id'] ?? null,
        $ticketId,
        $targetUserId,
        $action,
        json_encode($details, JSON_UNESCAPED_SLASHES),
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

function notify(int $userId, ?int $ticketId, string $message): void
{
    $query = db()->prepare('INSERT INTO notifications (user_id, ticket_id, message) VALUES (?, ?, ?)');
    $query->execute([$userId, $ticketId, $message]);
}

function ticket_access(array $user, int $ticketId): array
{
    $query = db()->prepare(
        'SELECT t.*, c.name category_name, creator.name creator_name, tech.name technician_name
         FROM tickets t
         JOIN categories c ON c.id=t.category_id
         JOIN users creator ON creator.id=t.created_by
         LEFT JOIN users tech ON tech.id=t.assigned_to
         WHERE t.id=?'
    );
    $query->execute([$ticketId]);
    $ticket = $query->fetch();

    if (!$ticket) {
        http_response_code(404);
        exit('Ticket not found.');
    }

    $isAdmin = $user['role'] === 'admin';
    $isRequester = (int)$ticket['created_by'] === (int)$user['id'];
    $isAssignedTechnician = $user['role'] === 'technician'
        && (int)$ticket['assigned_to'] === (int)$user['id'];
    $isUnassignedForQueue = $user['role'] === 'technician' && $ticket['assigned_to'] === null;
    if (!$isAdmin && !$isRequester && !$isAssignedTechnician && !$isUnassignedForQueue) {
        http_response_code(403);
        require __DIR__ . '/403.php';
        exit;
    }

    return $ticket;
}

function status_class(string $status): string
{
    return strtolower(str_replace(' ', '-', $status));
}

function role_label(string $role): string
{
    return ucfirst($role);
}

function formatted_date(?string $date): string
{
    return $date ? date('M j, Y · g:i A', strtotime($date)) : '—';
}
