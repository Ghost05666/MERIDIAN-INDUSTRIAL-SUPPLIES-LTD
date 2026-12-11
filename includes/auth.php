<?php
/**
 * Meridian SIWMS - Session Authentication Helpers
 *
 * Layer: Application / Security & Session Management
 *
 * Purpose:
 * Manages authenticated operator sessions, login state, and dashboard route guards.
 */

declare(strict_types=1);

/**
 * Starts a hardened PHP session if not already active.
 */
function startSiwmsSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('SIWMS_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Returns the authenticated operator array or null when signed out.
 */
function getCurrentUser(): ?array
{
    startSiwmsSession();
    if (!isset($_SESSION['siwms_user']) || !is_array($_SESSION['siwms_user'])) {
        return null;
    }
    return $_SESSION['siwms_user'];
}

/**
 * Stores authenticated operator details in the active session.
 */
function loginUser(array $user, bool $rememberMe = false): void
{
    startSiwmsSession();
    session_regenerate_id(true);

    if ($rememberMe) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            session_id(),
            [
                'expires' => time() + (60 * 60 * 24 * 14),
                'path' => $params['path'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    $_SESSION['siwms_user'] = [
        'user_id' => (int) ($user['user_id'] ?? 0),
        'role_id' => (int) ($user['role_id'] ?? 0),
        'username' => (string) ($user['username'] ?? ''),
        'full_name' => (string) ($user['full_name'] ?? 'WH1 Operator'),
        'role_name' => (string) ($user['role_name'] ?? 'Operator'),
    ];
}

/**
 * Clears the current session and removes the session cookie.
 */
function logoutUser(): void
{
    startSiwmsSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    session_destroy();
}

/**
 * Redirects unauthenticated visitors to the sign-in view and returns the active user.
 */
function requireAuth(string $loginPath = '../auth/login.php'): array
{
    $user = getCurrentUser();
    if ($user === null) {
        header('Location: ' . $loginPath);
        exit;
    }
    return $user;
}
