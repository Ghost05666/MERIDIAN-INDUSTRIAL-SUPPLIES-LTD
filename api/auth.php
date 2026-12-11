<?php
/**
 * Meridian SIWMS - Authentication API Endpoint
 *
 * Layer: Backend / JSON API
 *
 * Purpose:
 * Handles operator login, password recovery requests, and session sign-out
 * backed by SIWMS_database.users and SIWMS_database.roles.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

/**
 * Emits a JSON response and terminates execution.
 */
function respondJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'logout') {
    logoutUser();
    header('Location: ../auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondJson(405, [
        'success' => false,
        'message' => 'Method not allowed.',
    ]);
}

$rawBody = file_get_contents('php://input');
$data = is_string($rawBody) && trim($rawBody) !== ''
    ? json_decode($rawBody, true)
    : $_POST;

if (!is_array($data)) {
    respondJson(400, [
        'success' => false,
        'message' => 'Invalid authentication request payload.',
    ]);
}

$action = (string) ($data['action'] ?? 'login');

if ($action === 'logout') {
    logoutUser();
    respondJson(200, [
        'success' => true,
        'redirect' => '../auth/login.php',
        'message' => 'Signed out successfully.',
    ]);
}

if ($action === 'forgot_password') {
    $email = trim((string) ($data['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respondJson(422, [
            'success' => false,
            'field' => 'email',
            'message' => 'Please enter a valid work email address.',
        ]);
    }

    respondJson(200, [
        'success' => true,
        'message' => 'If an active WH1 account matches ' . $email . ', recovery instructions have been queued.',
    ]);
}

if ($action !== 'login') {
    respondJson(400, [
        'success' => false,
        'message' => 'Unsupported authentication action.',
    ]);
}

$identifier = trim((string) ($data['email'] ?? ''));
$password = (string) ($data['password'] ?? '');
$rememberMe = !empty($data['remember_me']);

if ($identifier === '') {
    respondJson(422, [
        'success' => false,
        'field' => 'email',
        'message' => 'Please enter your work email or username.',
    ]);
}

if ($password === '') {
    respondJson(422, [
        'success' => false,
        'field' => 'password',
        'message' => 'Please enter your password.',
    ]);
}

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare(
        'SELECT u.user_id, u.role_id, u.username, u.full_name, u.password_hash, u.is_active, r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         WHERE u.username = :identifier
         LIMIT 1'
    );
    $stmt->execute(['identifier' => $identifier]);
    $user = $stmt->fetch();

    if (!$user && str_contains($identifier, '@')) {
        $localPart = explode('@', $identifier, 2)[0];
        $fallbackStmt = $pdo->prepare(
            'SELECT u.user_id, u.role_id, u.username, u.full_name, u.password_hash, u.is_active, r.role_name
             FROM users u
             INNER JOIN roles r ON r.role_id = u.role_id
             WHERE u.username = :local_part
             LIMIT 1'
        );
        $fallbackStmt->execute(['local_part' => $localPart]);
        $user = $fallbackStmt->fetch();
    }

    if (!$user || (int) $user['is_active'] !== 1) {
        respondJson(401, [
            'success' => false,
            'field' => 'email',
            'message' => 'Invalid credentials or inactive operator account.',
        ]);
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        respondJson(401, [
            'success' => false,
            'field' => 'password',
            'message' => 'Invalid credentials. Please check your password.',
        ]);
    }

    loginUser($user, $rememberMe);

    respondJson(200, [
        'success' => true,
        'redirect' => '../dashboard/index.php',
        'message' => 'Signed in as ' . (string) $user['full_name'] . ' (' . (string) $user['role_name'] . ').',
    ]);
} catch (Throwable $e) {
    respondJson(500, [
        'success' => false,
        'message' => 'Unable to reach SIWMS_database right now.',
    ]);
}
