<?php
/**
 * Meridian SIWMS - Shared HTML Document Head & Frameless Top Navigation Bar
 */

declare(strict_types=1);

$pageTitle    = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$activeNav    = $activeNav ?? 'dashboard';
$headerActions = $headerActions ?? '';
$extraHead    = $extraHead ?? '';
$currentUser  = getCurrentUser();
$firstName    = explode(' ', trim((string) ($currentUser['full_name'] ?? 'Operator')))[0] ?: 'Operator';

$alertCount = 0;
try {
    $alertCount = (int) getDbConnection()->query('SELECT COUNT(*) FROM notifications WHERE is_acknowledged = 0')->fetchColumn();
} catch (Throwable $e) {
    $alertCount = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= h(csrfToken()) ?>">
    <meta name="app-base" content="<?= h(appBaseUrl()) ?>">
    <title><?= h($pageTitle) ?> &mdash; <?= h(SIWMS_APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= h(appUrl('assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= h(appUrl('assets/css/output.css')) ?>">
    <?= $extraHead ?>
</head>
<body data-csrf="<?= h(csrfToken()) ?>" data-base-url="<?= h(appBaseUrl()) ?>">
<a class="skip-link" href="#main-workspace">Skip to main content</a>

<div class="dash-shell" id="dash-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="dash-main" id="main-workspace">
        <div class="dash-container">
            <header class="dash-header-block">
                <div class="dash-breadcrumb-bar">
                    <button type="button" class="dash-menu-toggle" id="dash-menu-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="dash-sidebar">
                        <i data-lucide="menu" class="w-4 h-4"></i>
                    </button>
                    <span>Meridian Central Warehouse</span>
                    <span class="dash-crumb-sep">&rsaquo;</span>
                    <span><?= h($firstName) ?></span>
                    <span class="dash-crumb-sep">&rsaquo;</span>
                    <span class="dash-crumb-current"><?= h($pageTitle) ?></span>
                    <span class="dash-demo-pill ml-auto">Simulated Demo Data &middot; NGN</span>
                </div>

                <div class="dash-topbar">
                    <div>
                        <h1 class="dash-page-title"><?= h($pageTitle) ?></h1>
                        <?php if ($pageSubtitle !== ''): ?>
                            <p class="dash-page-subtitle"><?= h($pageSubtitle) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="dash-topbar-actions">
                        <a class="dash-btn" href="<?= h(appUrl('modules/notifications/index.php')) ?>">
                            <i data-lucide="bell" class="w-4 h-4"></i>
                            <span>Alerts</span>
                            <?php if ($alertCount > 0): ?>
                                <span class="dash-alert-count dash-tabular"><?= h((string) $alertCount) ?></span>
                            <?php endif; ?>
                        </a>
                        <?= $headerActions ?>
                    </div>
                </div>
            </header>
