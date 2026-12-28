<?php
/**
 * Meridian SIWMS - Authenticated Location QR Code Generator / Download Endpoint
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/qrcode.php';

requireApiPermission('warehouse.view');

$code = strtoupper(trim((string) ($_GET['code'] ?? '')));
if ($code === '') {
    http_response_code(400);
    echo 'Missing location code.';
    exit;
}

$size = max(120, min(480, (int) ($_GET['size'] ?? 200)));
$svg = SiwmsQrCode::renderSvg($code, $size);

header('Content-Type: image/svg+xml; charset=utf-8');
if (!empty($_GET['download'])) {
    $safe = preg_replace('/[^A-Z0-9_-]/', '', $code);
    header('Content-Disposition: attachment; filename="QR-' . $safe . '.svg"');
}
echo $svg;
