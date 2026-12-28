<?php
/**
 * Meridian SIWMS - Role-Based Access Control (RBAC) Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function refreshUserPermissions(array &$user): array
{
    if (!empty($user['permissions']) && is_array($user['permissions'])) {
        return $user['permissions'];
    }

    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare(
            'SELECT p.permission_key
             FROM role_permissions rp
             INNER JOIN permissions p ON p.permission_id = rp.permission_id
             WHERE rp.role_id = :role_id'
        );
        $stmt->execute(['role_id' => (int) ($user['role_id'] ?? 0)]);
        $perms = array_column($stmt->fetchAll(), 'permission_key');
        $user['permissions'] = $perms;
        if (isset($_SESSION['siwms_user'])) {
            $_SESSION['siwms_user']['permissions'] = $perms;
        }
        return $perms;
    } catch (Throwable $e) {
        return [];
    }
}

function isAdmin(?array $user = null): bool
{
    $u = $user ?? getCurrentUser();
    if ($u === null) {
        return false;
    }
    return strtoupper((string) ($u['role_code'] ?? '')) === 'ADMIN'
        || (int) ($u['role_id'] ?? 0) === 1
        || strtolower((string) ($u['role_name'] ?? '')) === 'administrator';
}

function hasPermission(string $permissionKey, ?array $user = null): bool
{
    $u = $user ?? getCurrentUser();
    if ($u === null) {
        return false;
    }
    if (isAdmin($u)) {
        return true;
    }
    $perms = refreshUserPermissions($u);
    return in_array($permissionKey, $perms, true);
}

function hasAnyPermission(array $permissionKeys, ?array $user = null): bool
{
    foreach ($permissionKeys as $key) {
        if (hasPermission($key, $user)) {
            return true;
        }
    }
    return false;
}

/**
 * Enforces permission on protected PHP pages.
 */
function requirePermission(string|array $permissions): array
{
    $user = requireAuth();
    $keys = is_array($permissions) ? $permissions : [$permissions];

    if (!hasAnyPermission($keys, $user)) {
        http_response_code(403);
        $pageTitle = 'Access Denied';
        $activeNav = '';
        require __DIR__ . '/navbar.php';
        echo '<section class="bui-tray"><div class="bui-inner-card">';
        echo '<h2 class="bui-tray-title">Access Denied</h2>';
        echo '<p class="text-secondary">Your role (<strong>' . htmlspecialchars((string) $user['role_name'], ENT_QUOTES, 'UTF-8') . '</strong>) does not have permission to access this module.</p>';
        echo '<div><a class="dash-btn dash-btn--primary" href="' . htmlspecialchars(appUrl('dashboard.php'), ENT_QUOTES, 'UTF-8') . '">Return to Dashboard</a></div>';
        echo '</div></section>';
        require __DIR__ . '/footer.php';
        exit;
    }

    return $user;
}

/**
 * Enforces permission on protected REST API endpoints.
 */
function requireApiPermission(string|array $permissions): array
{
    $user = requireApiAuth();
    $keys = is_array($permissions) ? $permissions : [$permissions];

    if (!hasAnyPermission($keys, $user)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'You do not have permission to perform this action.',
            'data'    => null,
        ]);
        exit;
    }

    return $user;
}
