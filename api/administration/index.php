<?php
/**
 * Meridian SIWMS - Administration REST API (Users, Roles, Permissions & Audit Logs)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$user = requireApiPermission('admin.manage');
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        $users = $pdo->query(
            'SELECT u.user_id, u.role_id, u.username, u.email, u.full_name, u.phone, u.department, u.is_active, u.last_login_at, u.created_at,
                    r.role_name
             FROM users u
             INNER JOIN roles r ON r.role_id = u.role_id
             ORDER BY u.user_id ASC'
        )->fetchAll();

        $roles = $pdo->query('SELECT * FROM roles ORDER BY role_id ASC')->fetchAll();
        $permissions = $pdo->query('SELECT * FROM permissions ORDER BY module_name, permission_key')->fetchAll();
        $rpRows = $pdo->query('SELECT role_id, permission_id FROM role_permissions')->fetchAll();
        $rolePerms = [];
        foreach ($rpRows as $rp) {
            $rolePerms[(int) $rp['role_id']][] = (int) $rp['permission_id'];
        }

        $auditLogs = $pdo->query(
            'SELECT a.*, u.full_name, u.username
             FROM audit_logs a
             LEFT JOIN users u ON u.user_id = a.user_id
             ORDER BY a.created_at DESC, a.audit_id DESC
             LIMIT 100'
        )->fetchAll();

        jsonResponse(true, 'Administration data retrieved.', [
            'users'            => $users,
            'roles'            => $roles,
            'permissions'      => $permissions,
            'role_permissions' => $rolePerms,
            'audit_logs'       => $auditLogs,
        ]);
    }

    if ($method === 'POST') {
        $data = readJsonInput();
        requireCsrfToken($data);
        $action = (string) ($data['action'] ?? '');

        if ($action === 'save_user') {
            $uid      = (int) ($data['user_id'] ?? 0);
            $roleId   = (int) ($data['role_id'] ?? 0);
            $username = trim((string) ($data['username'] ?? ''));
            $email    = trim((string) ($data['email'] ?? ''));
            $fullName = trim((string) ($data['full_name'] ?? ''));
            $password = (string) ($data['password'] ?? '');

            if ($roleId <= 0 || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $fullName === '') {
                jsonResponse(false, 'Role, username, valid email, and full name are required.', null, 422);
            }

            if ($uid > 0) {
                // Prevent administrators from deactivating or demoting their own active account
                if ($uid === (int) $user['user_id'] && (empty($data['is_active']) || $roleId !== (int) $user['role_id'])) {
                    jsonResponse(false, 'You cannot deactivate your own account or change your own administrator role.', null, 422);
                }
                $sql = 'UPDATE users SET role_id = :rid, username = :un, email = :em, full_name = :fn, phone = :ph, department = :dept, is_active = :act';
                $params = [
                    'rid'  => $roleId,
                    'un'   => $username,
                    'em'   => $email,
                    'fn'   => $fullName,
                    'ph'   => trim((string) ($data['phone'] ?? '')) ?: null,
                    'dept' => trim((string) ($data['department'] ?? '')) ?: null,
                    'act'  => !empty($data['is_active']) ? 1 : 0,
                    'uid'  => $uid,
                ];
                if ($password !== '') {
                    $pwErr = validatePasswordStrength($password);
                    if ($pwErr !== null) {
                        jsonResponse(false, $pwErr, null, 422);
                    }
                    $sql .= ', password_hash = :phash';
                    $params['phash'] = password_hash($password, PASSWORD_BCRYPT);
                }
                $sql .= ' WHERE user_id = :uid';
                $pdo->prepare($sql)->execute($params);
                logAudit($pdo, (int) $user['user_id'], 'USER_UPDATED', 'administration', 'user', $uid, 'Updated user ' . $username);
                jsonResponse(true, 'User account updated.');
            }

            $pwErr = validatePasswordStrength($password);
            if ($pwErr !== null) {
                jsonResponse(false, $pwErr, null, 422);
            }
            $ins = $pdo->prepare(
                'INSERT INTO users (role_id, username, email, full_name, phone, department, password_hash, is_active)
                 VALUES (:rid, :un, :em, :fn, :ph, :dept, :phash, :act)'
            );
            $ins->execute([
                'rid'   => $roleId,
                'un'    => $username,
                'em'    => $email,
                'fn'    => $fullName,
                'ph'    => trim((string) ($data['phone'] ?? '')) ?: null,
                'dept'  => trim((string) ($data['department'] ?? '')) ?: null,
                'phash' => password_hash($password, PASSWORD_BCRYPT),
                'act'   => !empty($data['is_active']) ? 1 : 0,
            ]);
            $newId = (int) $pdo->lastInsertId();
            logAudit($pdo, (int) $user['user_id'], 'USER_CREATED', 'administration', 'user', $newId, 'Created user ' . $username);
            jsonResponse(true, 'User account created successfully.', ['user_id' => $newId], 201);
        }

        if ($action === 'create_role') {
            $roleName = trim((string) ($data['role_name'] ?? ''));
            $roleCode = strtoupper(preg_replace('/[^A-Z0-9_]/', '_', strtoupper(trim((string) ($data['role_code'] ?? $roleName)))));
            $desc     = trim((string) ($data['description'] ?? ''));
            if ($roleName === '' || $roleCode === '') {
                jsonResponse(false, 'Role name is required.', null, 422);
            }
            $pdo->prepare('INSERT INTO roles (role_code, role_name, description) VALUES (:c, :n, :d)')
                ->execute(['c' => substr($roleCode, 0, 40), 'n' => $roleName, 'd' => $desc ?: null]);
            $newRoleId = (int) $pdo->lastInsertId();
            // Grant dashboard.view by default so users with the new role can sign in
            $dashPerm = (int) $pdo->query('SELECT permission_id FROM permissions WHERE permission_key = "dashboard.view" LIMIT 1')->fetchColumn();
            if ($dashPerm > 0) {
                $pdo->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (:r, :p)')->execute(['r' => $newRoleId, 'p' => $dashPerm]);
            }
            logAudit($pdo, (int) $user['user_id'], 'ROLE_CREATED', 'administration', 'role', $newRoleId, "Created custom role {$roleName} ({$roleCode})");
            jsonResponse(true, 'Role "' . $roleName . '" created. Configure its permissions below.', ['role_id' => $newRoleId], 201);
        }

        if ($action === 'update_role_permissions') {
            $roleId = (int) ($data['role_id'] ?? 0);
            $permIds = is_array($data['permission_ids'] ?? null) ? array_map('intval', $data['permission_ids']) : [];
            if ($roleId <= 0) {
                jsonResponse(false, 'Valid role ID is required.', null, 422);
            }
            if ($roleId === 1) {
                $adminPermId = (int) $pdo->query('SELECT permission_id FROM permissions WHERE permission_key = "admin.manage" LIMIT 1')->fetchColumn();
                if ($adminPermId > 0 && !in_array($adminPermId, $permIds, true)) {
                    $permIds[] = $adminPermId;
                }
            }

            dbTransaction(function (PDO $db) use ($roleId, $permIds, $user): void {
                $db->prepare('DELETE FROM role_permissions WHERE role_id = :rid')->execute(['rid' => $roleId]);
                $ins = $db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (:rid, :pid)');
                foreach (array_unique($permIds) as $pid) {
                    if ($pid > 0) {
                        $ins->execute(['rid' => $roleId, 'pid' => $pid]);
                    }
                }
                logAudit($db, (int) $user['user_id'], 'ROLE_PERMISSIONS_UPDATED', 'administration', 'role', $roleId, 'Updated permissions for role #' . $roleId);
            });

            jsonResponse(true, 'Role permissions updated successfully.');
        }

        jsonResponse(false, 'Unknown administration action.', null, 400);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Administration request failed.');
}
