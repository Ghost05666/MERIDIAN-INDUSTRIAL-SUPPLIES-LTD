<?php
/**
 * Meridian SIWMS - Application Entrypoint
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (getCurrentUser() !== null) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

header('Location: ' . appUrl('login.php'));
exit;
