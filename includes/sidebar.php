<?php
/**
 * Meridian SIWMS - Shared Floating Collapsible Sidebar (14-Module Navigation)
 * Styled per design.md: sticky 248px rounded-24px recessed tray with elevated active pill.
 */

declare(strict_types=1);

$navUser = getCurrentUser();
$activeNav = $activeNav ?? 'dashboard';
$unreadAlerts = 0;

try {
    $navPdo = getDbConnection();
    $unreadAlerts = (int) $navPdo->query('SELECT COUNT(*) FROM notifications WHERE is_acknowledged = 0')->fetchColumn();
} catch (Throwable $e) {
    $unreadAlerts = 0;
}

$navGroups = [
    'Overview' => [
        ['key' => 'dashboard',      'label' => 'Dashboard',               'icon' => 'layout-dashboard', 'href' => appUrl('dashboard.php'),                        'perm' => 'dashboard.view'],
        ['key' => 'products',       'label' => 'Products',                'icon' => 'package',          'href' => appUrl('modules/products/index.php'),           'perm' => 'products.view'],
        ['key' => 'inventory',      'label' => 'Inventory',               'icon' => 'boxes',            'href' => appUrl('modules/inventory/index.php'),          'perm' => 'inventory.view'],
        ['key' => 'warehouse',      'label' => 'Warehouse Management',    'icon' => 'warehouse',        'href' => appUrl('modules/warehouse/index.php'),          'perm' => 'warehouse.view'],
    ],
    'Inbound & Floor' => [
        ['key' => 'procurement',    'label' => 'Procurement & Suppliers', 'icon' => 'shopping-cart',    'href' => appUrl('modules/procurement/index.php'),        'perm' => 'procurement.view'],
        ['key' => 'receiving',      'label' => 'Goods Receiving',         'icon' => 'package-plus',     'href' => appUrl('modules/receiving/index.php'),          'perm' => 'receiving.execute'],
        ['key' => 'quality-control','label' => 'Quality Control',         'icon' => 'shield-check',     'href' => appUrl('modules/quality-control/index.php'),    'perm' => 'qc.inspect'],
        ['key' => 'putaway',        'label' => 'Put-away Management',     'icon' => 'arrow-down-to-line','href' => appUrl('modules/warehouse/putaway.php'),       'perm' => 'putaway.execute'],
    ],
    'Outbound & Manufacturing' => [
        ['key' => 'orders',         'label' => 'Orders & Dispatch',       'icon' => 'truck',            'href' => appUrl('modules/orders/index.php'),             'perm' => 'orders.view'],
        ['key' => 'production',     'label' => 'Production Planning',     'icon' => 'factory',          'href' => appUrl('modules/production/index.php'),         'perm' => 'production.view'],
        ['key' => 'returns',        'label' => 'Returns & Quarantine',    'icon' => 'rotate-ccw',       'href' => appUrl('modules/returns/index.php'),            'perm' => 'returns.manage'],
    ],
    'Intelligence & System' => [
        ['key' => 'reports',        'label' => 'Reports & Analytics',     'icon' => 'bar-chart-3',      'href' => appUrl('modules/reports/index.php'),            'perm' => 'reports.view'],
        ['key' => 'notifications',  'label' => 'Notifications',           'icon' => 'bell',             'href' => appUrl('modules/notifications/index.php'),      'perm' => 'notifications.view', 'badge' => $unreadAlerts],
        ['key' => 'administration', 'label' => 'Administration',          'icon' => 'settings',         'href' => appUrl('modules/administration/index.php'),     'perm' => 'admin.manage'],
    ],
];

$displayName = (string) ($navUser['full_name'] ?? 'Meridian Operator');
$displayRole = (string) ($navUser['role_name'] ?? 'Operator');
$displayInitials = userInitials($displayName);
?>
<div class="dash-sidebar-backdrop" id="dash-backdrop" aria-hidden="true"></div>

<div class="dash-sidebar-wrap" id="dash-sidebar-wrap">
    <aside class="dash-sidebar" id="dash-sidebar" aria-label="Primary SIWMS navigation">
        <div class="dash-sidebar-top">
            <div class="dash-brand-row">
                <a class="dash-brand-link" href="<?= h(appUrl('dashboard.php')) ?>">
                    <span class="dash-brand-badge">
                        <img src="<?= h(appUrl('assets/images/brand-mark.svg')) ?>" alt="" width="24" height="24">
                    </span>
                    <span class="dash-brand-title">Meridian SIWMS</span>
                </a>
                <button type="button" class="dash-collapse-btn" id="dash-collapse-btn" title="Collapse sidebar" aria-label="Toggle sidebar width">
                    <i data-lucide="panel-left-close" class="w-4 h-4"></i>
                </button>
            </div>

            <button type="button" class="dash-quick-search" id="dash-quick-search">
                <span class="dash-quick-search-left">
                    <i data-lucide="search" class="w-4 h-4"></i>
                    <span class="dash-nav-label">Quick Search</span>
                </span>
                <span class="dash-kbd">&#8984;K</span>
            </button>

            <nav class="dash-nav-groups" aria-label="SIWMS modules">
                <?php foreach ($navGroups as $groupLabel => $items): ?>
                    <?php
                    $visibleItems = array_filter($items, static fn(array $item): bool => hasPermission($item['perm'], $navUser));
                    if (empty($visibleItems)) {
                        continue;
                    }
                    ?>
                    <div class="dash-sidebar-section">
                        <h2 class="dash-sidebar-heading"><?= h($groupLabel) ?></h2>
                        <div class="dash-nav-list">
                            <?php foreach ($visibleItems as $item): ?>
                                <?php $isActive = ($activeNav === $item['key']); ?>
                                <a
                                    class="dash-nav-item<?= $isActive ? ' is-active' : '' ?>"
                                    href="<?= h($item['href']) ?>"
                                    <?= $isActive ? 'aria-current="page"' : '' ?>
                                    title="<?= h($item['label']) ?>"
                                >
                                    <span class="dash-nav-item-left">
                                        <i data-lucide="<?= h($item['icon']) ?>" class="w-4 h-4 shrink-0"></i>
                                        <span class="dash-nav-label"><?= h($item['label']) ?></span>
                                    </span>
                                    <?php if (!empty($item['badge'])): ?>
                                        <span class="dash-nav-badge dash-tabular"><?= h((string) $item['badge']) ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="dash-user-card">
            <div class="dash-user-row">
                <span class="dash-avatar" aria-hidden="true"><?= h($displayInitials) ?></span>
                <div class="dash-user-meta">
                    <span class="dash-user-name"><?= h($displayName) ?></span>
                    <span class="dash-user-role"><?= h($displayRole) ?></span>
                </div>
            </div>
            <a class="dash-logout-link" href="<?= h(appUrl('logout.php')) ?>">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span class="dash-nav-label">Sign Out</span>
            </a>
        </div>
    </aside>
</div>
