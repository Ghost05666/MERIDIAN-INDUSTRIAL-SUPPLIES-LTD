<?php
/**
 * Meridian SIWMS - Session Sign-Out Endpoint
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = getCurrentUser();
if ($user !== null) {
    try {
        logAudit(getDbConnection(), (int) $user['user_id'], 'USER_LOGOUT', 'auth', 'user', (int) $user['user_id'], 'User signed out.');
    } catch (Throwable $e) {
        // Continue logout gracefully
    }
}

logoutUser();
header('Location: ' . appUrl('login.php'));
exit;
