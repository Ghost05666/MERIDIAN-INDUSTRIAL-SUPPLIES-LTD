<?php
/**
 * Meridian SIWMS - Application Configuration
 *
 * Centralises application constants, currency/timezone settings,
 * approved warehouse zones (NO Z01/Z02/Z03 labels), and path helpers.
 */

declare(strict_types=1);

if (!defined('SIWMS_ROOT')) {
    define('SIWMS_ROOT', dirname(__DIR__));
}

if (!defined('SIWMS_APP_NAME')) {
    define('SIWMS_APP_NAME', 'Meridian SIWMS');
}

if (!defined('SIWMS_COMPANY_NAME')) {
    define('SIWMS_COMPANY_NAME', 'Meridian Industrial Supplies Ltd.');
}

if (!defined('SIWMS_CURRENCY')) {
    define('SIWMS_CURRENCY', 'NGN');
}

if (!defined('SIWMS_CURRENCY_SYMBOL')) {
    define('SIWMS_CURRENCY_SYMBOL', '₦');
}

if (!defined('SIWMS_TIMEZONE')) {
    define('SIWMS_TIMEZONE', 'Africa/Lagos');
}

date_default_timezone_set(SIWMS_TIMEZONE);

// Prevent raw PHP errors/stack traces from leaking to end-users
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once SIWMS_ROOT . '/includes/security.php';
sendSecurityHeaders();

/**
 * Ten approved descriptive warehouse zones (short internal codes only).
 */
if (!defined('SIWMS_APPROVED_ZONES')) {
    define('SIWMS_APPROVED_ZONES', [
        'REC'  => 'Receiving & Unloading Area',
        'QC'   => 'Quality Inspection Area',
        'RAW'  => 'Raw Materials Storage',
        'COMP' => 'Components & Parts Storage',
        'FG'   => 'Finished Goods Storage',
        'PROD' => 'Production Supply Area',
        'PICK' => 'Order Picking Area',
        'PACK' => 'Packing & Labelling Area',
        'DISP' => 'Dispatch & Loading Area',
        'RET'  => 'Returns & Quarantine Area',
    ]);
}

/**
 * Resolves the web base path dynamically so URLs work under XAMPP subfolder or VirtualHost root.
 */
function appBaseUrl(): string
{
    static $baseUrl = null;
    if ($baseUrl !== null) {
        return $baseUrl;
    }

    $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = realpath(SIWMS_ROOT);

    if ($docRoot !== false && $appRoot !== false && str_starts_with($appRoot, $docRoot)) {
        $relative = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
        $baseUrl = rtrim($relative, '/');
        return $baseUrl;
    }

    $baseUrl = '/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD';
    return $baseUrl;
}

/**
 * Builds an absolute URL path within the application.
 */
function appUrl(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = appBaseUrl();
    return $clean === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $clean;
}
