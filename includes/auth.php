<?php
/**
 * Meridian SIWMS - Session Authentication & CSRF Security Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function startSiwmsSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('SIWMS_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    if (empty($_SESSION['siwms_csrf_token'])) {
        $_SESSION['siwms_csrf_token'] = bin2hex(random_bytes(32));
    }
}

function csrfToken(): string
{
    startSiwmsSession();
    return (string) ($_SESSION['siwms_csrf_token'] ?? '');
}

function verifyCsrfToken(?string $token = null): bool
{
    startSiwmsSession();
    $sessionToken = (string) ($_SESSION['siwms_csrf_token'] ?? '');
    if ($sessionToken === '') {
        return false;
    }

    $candidate = $token;
    if ($candidate === null || $candidate === '') {
        $candidate = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '');
    }

    return $candidate !== '' && hash_equals($sessionToken, $candidate);
}

function requireCsrfToken(?array $jsonBody = null): void
{
    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($jsonBody['csrf_token'] ?? $_POST['csrf_token'] ?? ''));
    if (!verifyCsrfToken($token)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Invalid or expired CSRF security token. Please refresh and try again.',
            'data'    => null,
        ]);
        exit;
    }
}

function getCurrentUser(): ?array
{
    startSiwmsSession();
    if (!isset($_SESSION['siwms_user']) || !is_array($_SESSION['siwms_user'])) {
        return null;
    }
    return $_SESSION['siwms_user'];
}

function loginUser(array $user, bool $rememberMe = false): void
{
    startSiwmsSession();
    session_regenerate_id(true);
    $_SESSION['siwms_csrf_token'] = bin2hex(random_bytes(32));

    if ($rememberMe) {
        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => time() + (60 * 60 * 24 * 14),
            'path'     => $params['path'],
            'secure'   => (bool) $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    $permissions = [];
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare(
            'SELECT p.permission_key
             FROM role_permissions rp
             INNER JOIN permissions p ON p.permission_id = rp.permission_id
             WHERE rp.role_id = :role_id'
        );
        $stmt->execute(['role_id' => (int) ($user['role_id'] ?? 0)]);
        $permissions = array_column($stmt->fetchAll(), 'permission_key');

        $upd = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE user_id = :uid');
        $upd->execute(['uid' => (int) ($user['user_id'] ?? 0)]);
    } catch (Throwable $e) {
        $permissions = [];
    }

    $_SESSION['siwms_user'] = [
        'user_id'     => (int) ($user['user_id'] ?? 0),
        'role_id'     => (int) ($user['role_id'] ?? 0),
        'role_code'   => (string) ($user['role_code'] ?? ''),
        'role_name'   => (string) ($user['role_name'] ?? 'Operator'),
        'username'    => (string) ($user['username'] ?? ''),
        'email'       => (string) ($user['email'] ?? ''),
        'full_name'   => (string) ($user['full_name'] ?? 'Meridian Operator'),
        'permissions' => $permissions,
    ];
}

function logoutUser(): void
{
    startSiwmsSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $params['path'],
            'secure'   => (bool) $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
}

function requireAuth(?string $loginPath = null): array
{
    $user = getCurrentUser();
    if ($user === null) {
        $target = $loginPath ?? appUrl('login.php');
        header('Location: ' . $target);
        exit;
    }
    return $user;
}

function requireApiAuth(): array
{
    $user = getCurrentUser();
    if ($user === null) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required. Please sign in to continue.',
            'data'    => null,
        ]);
        exit;
    }
    return $user;
}
