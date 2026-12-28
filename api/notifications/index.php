<?php
/**
 * Meridian SIWMS - Notifications & Alerts REST API
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('notifications.view');
        syncOperationalNotifications($pdo);

        $rows = $pdo->query(
            'SELECT n.*, u.full_name AS ack_by_name
             FROM notifications n
             LEFT JOIN users u ON u.user_id = n.acknowledged_by
             ORDER BY n.is_acknowledged ASC, n.created_at DESC
             LIMIT 100'
        )->fetchAll();

        jsonResponse(true, 'Notifications retrieved.', ['notifications' => $rows]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('notifications.view');
        $data = readJsonInput();
        requireCsrfToken($data);
        $action = (string) ($data['action'] ?? 'acknowledge');

        if ($action === 'acknowledge_all') {
            $pdo->prepare('UPDATE notifications SET is_acknowledged = 1, acknowledged_by = :uid, acknowledged_at = NOW() WHERE is_acknowledged = 0')
                ->execute(['uid' => (int) $user['user_id']]);
            jsonResponse(true, 'All active alerts acknowledged.');
        }

        $nid = (int) ($data['notification_id'] ?? 0);
        if ($nid <= 0) {
            jsonResponse(false, 'Valid notification ID required.', null, 422);
        }
        $pdo->prepare('UPDATE notifications SET is_acknowledged = 1, acknowledged_by = :uid, acknowledged_at = NOW() WHERE notification_id = :id')
            ->execute(['uid' => (int) $user['user_id'], 'id' => $nid]);
        jsonResponse(true, 'Notification acknowledged.');
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Notifications request failed.');
}
