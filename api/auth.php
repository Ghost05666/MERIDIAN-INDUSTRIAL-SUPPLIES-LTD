<?php
/**
 * Meridian SIWMS - Authentication REST API Endpoint
 * Supports login (username or email), forgot-password token generation, and logout
 * with CSRF verification, bcrypt password_verify, and audit logging.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'logout') {
    logoutUser();
    header('Location: ' . appUrl('login.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$data = readJsonInput();
requireCsrfToken($data);

$action = (string) ($data['action'] ?? 'login');

if ($action === 'logout') {
    $u = getCurrentUser();
    if ($u !== null) {
        try {
            logAudit(getDbConnection(), (int) $u['user_id'], 'USER_LOGOUT', 'auth', 'user', (int) $u['user_id'], 'API sign out.');
        } catch (Throwable $e) {
        }
    }
    logoutUser();
    jsonResponse(true, 'Signed out successfully.', ['redirect' => appUrl('login.php')]);
}

if ($action === 'forgot_password') {
    $rlKey = 'forgot:' . getClientIp();
    $rl = checkRateLimit($rlKey, 5, 900);
    if (!$rl['allowed']) {
        header('Retry-After: ' . $rl['retry_after']);
        jsonResponse(false, 'Too many password reset requests. Please wait ' . ceil($rl['retry_after'] / 60) . ' minute(s) before trying again.', null, 429);
    }
    recordRateLimitHit($rlKey, 900);

    $email = trim((string) ($data['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Please enter a valid work email address.', ['field' => 'email'], 422);
    }

    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
        $stmt->execute(['email' => $email]);
        $uid = $stmt->fetchColumn();
        if ($uid !== false) {
            $token = bin2hex(random_bytes(24));
            $upd = $pdo->prepare(
                'UPDATE users SET reset_token = :tok, reset_token_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE user_id = :uid'
            );
            $upd->execute(['tok' => hash('sha256', $token), 'uid' => (int) $uid]);
            logAudit($pdo, (int) $uid, 'PASSWORD_RESET_REQUESTED', 'auth', 'user', (int) $uid, 'Password reset token generated.');
        }
    } catch (Throwable $e) {
        // Never leak internal account state
    }

    jsonResponse(true, 'If an active Meridian SIWMS account matches ' . $email . ', recovery instructions have been queued.');
}

if ($action !== 'login') {
    jsonResponse(false, 'Unsupported authentication action.', null, 400);
}

$identifier = trim((string) ($data['email'] ?? $data['username'] ?? ''));
$password   = (string) ($data['password'] ?? '');
$rememberMe = !empty($data['remember_me']);

if ($identifier === '') {
    jsonResponse(false, 'Please enter your username or work email.', ['field' => 'email'], 422);
}
if ($password === '') {
    jsonResponse(false, 'Please enter your password.', ['field' => 'password'], 422);
}

$loginBucket = 'login:' . getClientIp() . ':' . strtolower($identifier);
$rl = checkRateLimit($loginBucket, 5, 900);
if (!$rl['allowed']) {
    try {
        logAudit(getDbConnection(), null, 'LOGIN_RATE_LIMITED', 'auth', 'user', null, 'Rate limited login for ' . $identifier);
    } catch (Throwable $e) {
    }
    header('Retry-After: ' . $rl['retry_after']);
    jsonResponse(false, 'Too many failed login attempts. Please wait ' . ceil($rl['retry_after'] / 60) . ' minute(s) and try again.', ['field' => 'password'], 429);
}

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.role_id, u.username, u.email, u.full_name, u.password_hash, u.is_active,
                r.role_code, r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         WHERE u.username = :id1 OR u.email = :id2
         LIMIT 1'
    );
    $stmt->execute(['id1' => $identifier, 'id2' => $identifier]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        recordRateLimitHit($loginBucket, 900);
        jsonResponse(false, 'Invalid credentials or inactive account.', ['field' => 'email'], 401);
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        recordRateLimitHit($loginBucket, 900);
        logAudit($pdo, (int) $user['user_id'], 'LOGIN_FAILED', 'auth', 'user', (int) $user['user_id'], 'Incorrect password attempt.');
        jsonResponse(false, 'Invalid credentials. Please check your password.', ['field' => 'password'], 401);
    }

    clearRateLimit($loginBucket);
    loginUser($user, $rememberMe);
    logAudit($pdo, (int) $user['user_id'], 'USER_LOGIN', 'auth', 'user', (int) $user['user_id'], 'Signed in as ' . $user['role_name']);

    jsonResponse(true, 'Signed in as ' . (string) $user['full_name'] . ' (' . (string) $user['role_name'] . ').', [
        'redirect' => appUrl('dashboard.php'),
        'user'     => [
            'user_id'   => (int) $user['user_id'],
            'full_name' => (string) $user['full_name'],
            'role_name' => (string) $user['role_name'],
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse(false, 'Unable to reach the SIWMS database. Ensure MySQL is running and schema.sql/seed.sql are imported.', null, 500);
}
