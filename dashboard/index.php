<?php
/**
 * Meridian SIWMS - Operations Dashboard
 *
 * Layer: Presentation / Dashboard
 *
 * Purpose:
 * Renders the authenticated Warehouse WH1 operations dashboard closely following the
 * BoardUI layout (spacious white canvas, soft-gray trays with elevated white inner cards)
 * styled with DESIGN.md (OKLCH steel neutrals, Plus Jakarta Sans, Apple HIG ergonomics).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$currentUser = requireAuth('../auth/login.php');

$fullName = (string) ($currentUser['full_name'] ?? 'WH1 Operator');
$firstName = explode(' ', trim($fullName))[0] ?: $fullName;
$roleName = (string) ($currentUser['role_name'] ?? 'Operator');
$initials = '';
foreach (preg_split('/\s+/', trim($fullName)) ?: [] as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}
$initials = substr($initials !== '' ? $initials : 'WH', 0, 2);

$operators = [];
$zones = [];
$balances = [];
$products = [];
$summary = [
    'total_units' => 0.0,
    'available_units' => 0.0,
    'inspection_units' => 0.0,
    'quarantine_units' => 0.0,
    'total_zones' => 10,
    'active_locations' => 0,
    'stocked_locations' => 0,
    'active_skus' => 0,
    'orders_count' => 0,
    'receipts_count' => 0,
];

try {
    $pdo = getDbConnection();

    $operators = $pdo->query(
        'SELECT u.user_id, u.username, u.full_name, u.is_active, r.role_name
         FROM users u
         INNER JOIN roles r ON r.role_id = u.role_id
         ORDER BY u.user_id DESC'
    )->fetchAll();

    $zones = $pdo->query(
        'SELECT z.zone_id, z.zone_code, z.zone_name,
                COUNT(DISTINCT l.location_id) AS location_count,
                COALESCE(SUM(ib.quantity), 0) AS total_qty,
                MAX(CASE WHEN ib.stock_status = "Quarantined" THEN 1 ELSE 0 END) AS has_quarantine
         FROM zones z
         LEFT JOIN locations l ON l.zone_id = z.zone_id AND l.is_active = 1
         LEFT JOIN inventory_balances ib ON ib.location_id = l.location_id
         GROUP BY z.zone_id, z.zone_code, z.zone_name
         ORDER BY z.zone_code ASC'
    )->fetchAll();

    $balances = $pdo->query(
        'SELECT ib.balance_id, ib.stock_status, ib.quantity, ib.updated_at_utc,
                p.sku, p.product_name, p.base_uom,
                l.location_code, l.location_type,
                z.zone_code, z.zone_name
         FROM inventory_balances ib
         INNER JOIN products p ON p.product_id = ib.product_id
         INNER JOIN locations l ON l.location_id = ib.location_id
         INNER JOIN zones z ON z.zone_id = l.zone_id
         ORDER BY ib.updated_at_utc DESC, ib.balance_id ASC'
    )->fetchAll();

    $products = $pdo->query(
        'SELECT product_id, sku, product_name
         FROM products
         WHERE is_active = 1
         ORDER BY sku ASC'
    )->fetchAll();

    $summary['total_zones'] = count($zones);
    $summary['active_locations'] = (int) $pdo->query('SELECT COUNT(*) FROM locations WHERE is_active = 1')->fetchColumn();
    $summary['stocked_locations'] = (int) $pdo->query('SELECT COUNT(DISTINCT location_id) FROM inventory_balances WHERE quantity > 0')->fetchColumn();
    $summary['active_skus'] = count($products);
    $summary['orders_count'] = (int) $pdo->query('SELECT COUNT(*) FROM purchase_orders')->fetchColumn()
        + (int) $pdo->query('SELECT COUNT(*) FROM customer_orders')->fetchColumn();
    $summary['receipts_count'] = (int) $pdo->query('SELECT COUNT(*) FROM receipts')->fetchColumn();

    foreach ($balances as $row) {
        $qty = (float) $row['quantity'];
        $status = (string) $row['stock_status'];
        $summary['total_units'] += $qty;
        if ($status === 'Available') {
            $summary['available_units'] += $qty;
        } elseif ($status === 'Quarantined') {
            $summary['quarantine_units'] += $qty;
        } else {
            $summary['inspection_units'] += $qty;
        }
    }
} catch (Throwable $e) {
    // Graceful empty fallback if DB is temporarily unreachable.
}

$maxZoneQty = 1.0;
foreach ($zones as $z) {
    $q = (float) ($z['total_qty'] ?? 0);
    if ($q > $maxZoneQty) {
        $maxZoneQty = $q;
    }
}

$holdUnits = $summary['inspection_units'] + $summary['quarantine_units'];
$availableShare = $summary['total_units'] > 0
    ? round(($summary['available_units'] / $summary['total_units']) * 100, 1)
    : 0.0;
$utilisationShare = $summary['active_locations'] > 0
    ? round(($summary['stocked_locations'] / $summary['active_locations']) * 100, 1)
    : 0.0;

/**
 * Formats quantities without unnecessary trailing decimals.
 */
function formatQty(float $value): string
{
    return floor($value) === $value
        ? number_format($value, 0)
        : number_format($value, 2);
}

/**
 * Escapes HTML output safely.
 */
function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operations Dashboard &mdash; Meridian SIWMS</title>
    <link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <a class="skip-link" href="#main-dashboard">Skip to dashboard content</a>

    <div class="dash-shell">
        <div class="dash-sidebar-backdrop" id="dash-backdrop" aria-hidden="true"></div>

        <!-- Sticky Rounded-3xl Left Sidebar (BoardUI exact pattern) -->
        <div class="dash-sidebar-wrap" id="dash-sidebar-wrap">
            <aside class="dash-sidebar" id="dash-sidebar" aria-label="Warehouse navigation">
                <div class="dash-sidebar-top">
                    <div class="dash-side-switcher" role="group" aria-label="Workspace view switcher">
                        <button type="button" class="dash-side-switch-btn is-active" data-scroll-target="#overview">Home</button>
                        <button type="button" class="dash-side-switch-btn" data-scroll-target="#zones-section">Zones</button>
                        <button type="button" class="dash-side-switch-btn" data-scroll-target="#balances-section">Stock</button>
                    </div>

                    <div class="dash-brand-row">
                        <a class="dash-brand-link" href="index.php">
                            <span class="dash-brand-badge">
                                <img src="../assets/images/brand-mark.svg" alt="" width="18" height="18">
                            </span>
                            <span class="dash-brand-title">Meridian SIWMS</span>
                        </a>
                        <span class="dash-wh-pill dash-tabular">WH1</span>
                    </div>

                    <button type="button" class="dash-quick-search" id="dash-quick-search">
                        <span class="dash-quick-search-left">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                            <span>Quick Search</span>
                        </span>
                        <span class="dash-kbd">&#8984;K</span>
                    </button>

                    <nav class="dash-nav-list" aria-label="Primary dashboard sections">
                        <a class="dash-nav-item is-active" href="#overview" aria-current="page">
                            <span class="dash-nav-item-left">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect width="7" height="9" x="3" y="3" rx="1" />
                                    <rect width="7" height="5" x="14" y="3" rx="1" />
                                    <rect width="7" height="9" x="14" y="12" rx="1" />
                                    <rect width="7" height="5" x="3" y="16" rx="1" />
                                </svg>
                                <span>Home</span>
                            </span>
                            <span class="dash-nav-badge dash-tabular"><?php echo h(formatQty($summary['total_units'])); ?></span>
                        </a>

                        <a class="dash-nav-item" href="#zones-section">
                            <span class="dash-nav-item-left">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                    <path d="m3.3 7 8.7 5 8.7-5" />
                                    <path d="M12 22V12" />
                                </svg>
                                <span>WH1 Zones</span>
                            </span>
                            <span class="dash-zone-code-tag dash-tabular"><?php echo h((string) $summary['total_zones']); ?></span>
                        </a>

                        <a class="dash-nav-item" href="#kpi-section">
                            <span class="dash-nav-item-left">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3v12" />
                                    <path d="m8 11 4 4 4-4" />
                                    <path d="M8 5H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4" />
                                </svg>
                                <span>Orders &amp; QC Hold</span>
                            </span>
                        </a>

                        <a class="dash-nav-item" href="#balances-section">
                            <span class="dash-nav-item-left">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18" />
                                    <path d="M3 12h18" />
                                    <path d="M3 18h18" />
                                </svg>
                                <span>Inventory Directory</span>
                            </span>
                        </a>
                    </nav>

                    <div class="dash-sidebar-section">
                        <h2 class="dash-sidebar-heading">Quick Zones</h2>
                        <div class="dash-zone-quick-list">
                            <?php foreach (array_slice($zones, 0, 5) as $zone) : ?>
                                <button
                                    type="button"
                                    class="dash-zone-quick-btn"
                                    data-filter-zone="<?php echo h((string) $zone['zone_code']); ?>"
                                >
                                    <span><?php echo h((string) $zone['zone_name']); ?></span>
                                    <span class="dash-zone-code-tag dash-tabular"><?php echo h((string) $zone['zone_code']); ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="dash-user-card">
                    <div class="dash-user-row">
                        <span class="dash-avatar" aria-hidden="true"><?php echo h($initials); ?></span>
                        <div class="dash-user-meta">
                            <span class="dash-user-name"><?php echo h($fullName); ?></span>
                            <span class="dash-user-role"><?php echo h($roleName); ?></span>
                        </div>
                    </div>
                    <a class="dash-logout-link" href="../api/auth.php?action=logout">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" x2="9" y1="12" y2="12" />
                        </svg>
                        <span>Sign Out</span>
                    </a>
                </div>
            </aside>
        </div>

        <!-- Wide-Open White Canvas Workspace (Lots of Breathing Room) -->
        <main class="dash-main" id="main-dashboard">
            <div class="dash-container">
                <header class="dash-header-block" id="overview">
                    <div class="dash-breadcrumb-bar">
                        <button type="button" class="dash-menu-toggle" id="dash-menu-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="dash-sidebar">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="4" x2="20" y1="6" y2="6" />
                                <line x1="4" x2="20" y1="12" y2="12" />
                                <line x1="4" x2="20" y1="18" y2="18" />
                            </svg>
                        </button>
                        <span>Warehouse WH1</span>
                        <span class="dash-crumb-sep">&rsaquo;</span>
                        <span><?php echo h($firstName); ?></span>
                        <span class="dash-crumb-sep">&rsaquo;</span>
                        <span class="dash-crumb-current">Home</span>
                    </div>

                    <div class="dash-topbar">
                        <h1 class="dash-page-title">Welcome <?php echo h($firstName); ?></h1>

                        <div class="dash-topbar-actions">
                            <button
                                type="button"
                                class="dash-btn"
                                id="dash-alerts-btn"
                                data-inspection-qty="<?php echo h(formatQty($summary['inspection_units'])); ?>"
                                data-quarantine-qty="<?php echo h(formatQty($summary['quarantine_units'])); ?>"
                            >
                                <span>Alerts</span>
                                <span class="dash-alert-count dash-tabular"><?php echo h(formatQty($holdUnits)); ?></span>
                            </button>
                            <a class="dash-btn" href="#balances-section">Filters</a>
                            <button type="button" class="dash-btn dash-btn--primary" id="dash-validator-toggle" aria-expanded="false" aria-controls="dash-validator-bar">
                                Verify bin
                            </button>
                        </div>
                    </div>
                </header>

                <!-- Collapsible 6-Tier WH1 Bin Validator -->
                <section class="dash-validator-bar" id="dash-validator-bar" aria-label="WH1 bin validator" hidden>
                    <form class="dash-validator-form" id="dash-validator-form" novalidate>
                        <input
                            class="dash-input dash-tabular"
                            id="dash-bin-input"
                            type="text"
                            value="WH1-Z03-A02-R04-S02-B05"
                            placeholder="Enter 6-tier bin code (WH1-Z03-A02-R04-S02-B05)"
                            aria-label="WH1 6-tier bin code"
                            autocomplete="off"
                        >
                        <button type="submit" class="dash-btn dash-btn--primary">Validate Bin</button>
                    </form>
                </section>

                <!-- Row 1: BoardUI Left 2x2 Operators Tray + Right Dual Sparkline Tray -->
                <section class="dash-row-1" aria-label="Operators and warehouse volume">
                    <!-- Left Tray: 2x2 White Operator Cards -->
                    <article class="bui-tray">
                        <div class="bui-tray-head">
                            <div>
                                <h2 class="bui-tray-title">Recent operators</h2>
                                <span class="bui-tray-sub dash-tabular"><?php echo h((string) count($operators)); ?> active in WH1</span>
                            </div>
                            <span class="dash-wh-pill dash-tabular" id="dash-op-page">Page 1</span>
                        </div>

                        <div class="bui-operators-grid">
                            <?php foreach ($operators as $idx => $op) : ?>
                                <?php
                                $opName = (string) ($op['full_name'] ?? 'Operator');
                                $opIni = strtoupper(substr($opName, 0, 2));
                                ?>
                                <div class="bui-op-card" data-operator-item <?php echo $idx >= 4 ? 'hidden' : ''; ?>>
                                    <div class="bui-op-top">
                                        <span class="bui-op-avatar" aria-hidden="true"><?php echo h($opIni); ?></span>
                                        <div>
                                            <span class="bui-op-name"><?php echo h($opName); ?></span>
                                            <span class="bui-op-time"><?php echo (int) $op['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span>
                                        </div>
                                    </div>
                                    <span class="bui-op-role-pill"><?php echo h((string) $op['role_name']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="dash-pager">
                            <button type="button" class="dash-pager-btn" id="dash-op-prev" disabled>Previous</button>
                            <button type="button" class="dash-pager-btn" id="dash-op-next" <?php echo count($operators) <= 4 ? 'disabled' : ''; ?>>Next</button>
                        </div>
                    </article>

                    <!-- Right Tray: Dual White Sparkline Panels -->
                    <article class="bui-tray">
                        <div class="bui-dual-metrics">
                            <div class="bui-inner-card">
                                <div class="bui-spark-head">
                                    <span class="bui-spark-label">Units on hand</span>
                                    <span class="dash-delta-pill dash-delta-pill--success dash-tabular"><?php echo h((string) $availableShare); ?>%</span>
                                </div>

                                <div class="dash-metric-row">
                                    <strong
                                        class="dash-kpi-value dash-tabular"
                                        id="dash-units-value"
                                        data-all="<?php echo h(formatQty($summary['total_units'])); ?>"
                                        data-available="<?php echo h(formatQty($summary['available_units'])); ?>"
                                        data-hold="<?php echo h(formatQty($holdUnits)); ?>"
                                    >
                                        <?php echo h(formatQty($summary['total_units'])); ?>
                                    </strong>
                                </div>

                                <div class="dash-segmented" role="group" aria-label="Stock metric mode">
                                    <button type="button" class="dash-seg-btn is-active" data-unit-mode="all">All</button>
                                    <button type="button" class="dash-seg-btn" data-unit-mode="available">Available</button>
                                    <button type="button" class="dash-seg-btn" data-unit-mode="hold">Hold</button>
                                </div>

                                <div class="dash-spark-wrap" aria-hidden="true">
                                    <svg viewBox="0 0 280 92" preserveAspectRatio="none">
                                        <defs>
                                            <linearGradient id="spark-indigo" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0%" stop-color="#484AE0" stop-opacity="0.22" />
                                                <stop offset="100%" stop-color="#484AE0" stop-opacity="0" />
                                            </linearGradient>
                                        </defs>
                                        <path d="M0 70 C38 66, 62 50, 96 52 C132 54, 152 32, 186 36 C220 40, 246 18, 280 16 L280 92 L0 92 Z" fill="url(#spark-indigo)" />
                                        <path d="M0 70 C38 66, 62 50, 96 52 C132 54, 152 32, 186 36 C220 40, 246 18, 280 16" fill="none" stroke="#484AE0" stroke-width="2.2" stroke-linecap="round" />
                                    </svg>
                                </div>
                            </div>

                            <div class="bui-inner-card">
                                <div class="bui-spark-head">
                                    <span class="bui-spark-label">Stocked bins</span>
                                    <span class="dash-delta-pill dash-delta-pill--indigo dash-tabular"><?php echo h((string) $utilisationShare); ?>%</span>
                                </div>

                                <div class="dash-metric-row">
                                    <strong class="dash-kpi-value dash-tabular">
                                        <?php echo h((string) $summary['stocked_locations']); ?> / <?php echo h((string) $summary['active_locations']); ?>
                                    </strong>
                                </div>

                                <div class="dash-card-eyebrow">Active WH1 locations (Z01&ndash;Z10)</div>

                                <div class="dash-spark-wrap" aria-hidden="true">
                                    <svg viewBox="0 0 280 92" preserveAspectRatio="none">
                                        <defs>
                                            <linearGradient id="spark-steel" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0%" stop-color="#1E293B" stop-opacity="0.16" />
                                                <stop offset="100%" stop-color="#1E293B" stop-opacity="0" />
                                            </linearGradient>
                                        </defs>
                                        <path d="M0 64 C44 60, 74 46, 110 48 C148 50, 178 28, 216 30 C244 31, 260 20, 280 22 L280 92 L0 92 Z" fill="url(#spark-steel)" />
                                        <path d="M0 64 C44 60, 74 46, 110 48 C148 50, 178 28, 216 30 C244 31, 260 20, 280 22" fill="none" stroke="#1E293B" stroke-width="2.2" stroke-linecap="round" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </article>
                </section>

                <!-- Row 2: BoardUI Analytics Split (Zone Bar Chart Tray + Zone Coverage Heatmap Tray) -->
                <section class="dash-row-2" id="zones-section" aria-label="Zone distribution and coverage">
                    <article class="bui-tray">
                        <div class="bui-tray-head">
                            <div>
                                <h2 class="bui-tray-title">Zone activity</h2>
                                <span class="bui-tray-sub">Distribution across Warehouse WH1</span>
                            </div>
                            <div class="dash-segmented" role="group" aria-label="Zone chart metric">
                                <button type="button" class="dash-seg-btn is-active" data-chart-mode="qty">Units</button>
                                <button type="button" class="dash-seg-btn" data-chart-mode="locs">Locations</button>
                            </div>
                        </div>

                        <div class="dash-bar-chart" id="dash-bar-chart">
                            <?php foreach ($zones as $z) : ?>
                                <?php
                                $zCode = (string) $z['zone_code'];
                                $zQty = (float) ($z['total_qty'] ?? 0);
                                $zLocs = (int) ($z['location_count'] ?? 0);
                                $qtyPct = $zQty > 0 ? max(12, min(100, (int) round(($zQty / $maxZoneQty) * 100))) : 6;
                                $locPct = $zLocs > 0 ? max(24, min(100, $zLocs * 50)) : 6;
                                ?>
                                <div
                                    class="dash-bar-col"
                                    title="<?php echo h($zCode . ' · ' . (string) $z['zone_name'] . ': ' . formatQty($zQty) . ' units / ' . $zLocs . ' loc'); ?>"
                                >
                                    <div class="dash-bar-track">
                                        <div
                                            class="dash-bar-fill"
                                            data-qty-pct="<?php echo h((string) $qtyPct); ?>"
                                            data-loc-pct="<?php echo h((string) $locPct); ?>"
                                            style="height: <?php echo h((string) $qtyPct); ?>%;"
                                        ></div>
                                    </div>
                                    <span class="dash-bar-label dash-tabular"><?php echo h($zCode); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>

                    <article class="bui-tray">
                        <div class="bui-tray-head">
                            <div>
                                <h2 class="bui-tray-title">WH1 zone coverage</h2>
                                <span class="bui-tray-sub">Select a zone to filter balances</span>
                            </div>
                        </div>

                        <div class="dash-mini-stats">
                            <div class="dash-mini-stat">
                                <strong class="dash-tabular"><?php echo h((string) $summary['total_zones']); ?></strong>
                                <span>Zones</span>
                            </div>
                            <div class="dash-mini-stat">
                                <strong class="dash-tabular"><?php echo h((string) $summary['active_skus']); ?></strong>
                                <span>Active SKUs</span>
                            </div>
                            <div class="dash-mini-stat">
                                <strong class="dash-tabular"><?php echo h(formatQty($summary['available_units'])); ?></strong>
                                <span>Available</span>
                            </div>
                            <div class="dash-mini-stat">
                                <strong class="dash-tabular"><?php echo h(formatQty($holdUnits)); ?></strong>
                                <span>Hold / QC</span>
                            </div>
                        </div>

                        <div class="bui-heatmap-card">
                            <div class="dash-zone-heatmap">
                                <?php foreach ($zones as $z) : ?>
                                    <?php
                                    $zCode = (string) $z['zone_code'];
                                    $zQty = (float) ($z['total_qty'] ?? 0);
                                    $cellClass = 'dash-heat-cell';
                                    if ((int) ($z['has_quarantine'] ?? 0) === 1) {
                                        $cellClass .= ' is-hold';
                                    } elseif ($zQty > 0) {
                                        $cellClass .= ' is-stocked';
                                    }
                                    ?>
                                    <button
                                        type="button"
                                        class="<?php echo h($cellClass); ?>"
                                        data-filter-zone="<?php echo h($zCode); ?>"
                                        title="<?php echo h((string) $z['zone_name'] . ' (' . formatQty($zQty) . ' units)'); ?>"
                                    >
                                        <strong class="dash-tabular"><?php echo h($zCode); ?></strong>
                                        <span class="dash-tabular"><?php echo h(formatQty($zQty)); ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </article>
                </section>

                <!-- Row 3: 4-Column Metric Strip -->
                <section class="dash-row-4" id="kpi-section" aria-label="Operational metrics">
                    <article class="dash-kpi-card">
                        <div class="dash-kpi-card-top">
                            <span class="dash-kpi-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                </svg>
                            </span>
                            <span class="dash-kpi-card-label">Available stock</span>
                        </div>
                        <strong class="dash-kpi-card-num dash-tabular"><?php echo h(formatQty($summary['available_units'])); ?></strong>
                        <span class="dash-kpi-card-foot">Ready for picking in Z03&ndash;Z04</span>
                    </article>

                    <article class="dash-kpi-card">
                        <div class="dash-kpi-card-top">
                            <span class="dash-kpi-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 7v5l3 3" />
                                </svg>
                            </span>
                            <span class="dash-kpi-card-label">Awaiting inspection</span>
                        </div>
                        <strong class="dash-kpi-card-num dash-tabular"><?php echo h(formatQty($summary['inspection_units'])); ?></strong>
                        <span class="dash-kpi-card-foot">Staged in Receiving Zone Z01</span>
                    </article>

                    <article class="dash-kpi-card">
                        <div class="dash-kpi-card-top">
                            <span class="dash-kpi-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 9v4" />
                                    <path d="M12 17h.01" />
                                    <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                                </svg>
                            </span>
                            <span class="dash-kpi-card-label">Quarantined hold</span>
                        </div>
                        <strong class="dash-kpi-card-num dash-tabular"><?php echo h(formatQty($summary['quarantine_units'])); ?></strong>
                        <span class="dash-kpi-card-foot">Isolated inside Zone Z10</span>
                    </article>

                    <article class="dash-kpi-card">
                        <div class="dash-kpi-card-top">
                            <span class="dash-kpi-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                                    <path d="M3 6h18" />
                                </svg>
                            </span>
                            <span class="dash-kpi-card-label">Orders &amp; receipts</span>
                        </div>
                        <strong class="dash-kpi-card-num dash-tabular">
                            <?php echo h((string) $summary['orders_count']); ?> / <?php echo h((string) $summary['receipts_count']); ?>
                        </strong>
                        <span class="dash-kpi-card-foot">Active PO/CO orders &amp; receipts</span>
                    </article>
                </section>

                <!-- Row 4: Full-Width BoardUI Total Results Table -->
                <section class="dash-table-section" id="balances-section" aria-label="Inventory balances directory">
                    <div class="dash-table-summary-bar">
                        <div>
                            <p class="dash-results-heading">Total Results</p>
                            <p class="dash-results-big dash-tabular" id="dash-results-count">
                                <?php echo h((string) count($balances)); ?> balances
                            </p>
                        </div>
                    </div>

                    <div class="dash-table-card">
                        <div class="dash-table-toolbar">
                            <input
                                type="search"
                                class="dash-search-input"
                                id="dash-table-search"
                                placeholder="Search SKU, product, bin..."
                                aria-label="Search SKU, product, or bin location"
                            >

                            <div class="dash-filter-group">
                                <select class="dash-select" id="dash-zone-filter" aria-label="Filter by zone">
                                    <option value="">All zones</option>
                                    <?php foreach ($zones as $z) : ?>
                                        <option value="<?php echo h((string) $z['zone_code']); ?>">
                                            <?php echo h((string) $z['zone_code'] . ' - ' . (string) $z['zone_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <select class="dash-select" id="dash-status-filter" aria-label="Filter by stock status">
                                    <option value="">All statuses</option>
                                    <option value="Available">Available</option>
                                    <option value="Awaiting Inspection">Awaiting Inspection</option>
                                    <option value="Quarantined">Quarantined</option>
                                </select>

                                <select class="dash-select" id="dash-sku-filter" aria-label="Filter by product SKU">
                                    <option value="">All products</option>
                                    <?php foreach ($products as $prod) : ?>
                                        <option value="<?php echo h((string) $prod['sku']); ?>">
                                            <?php echo h((string) $prod['sku'] . ' - ' . (string) $prod['product_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="button" class="dash-btn" id="dash-reset-filters">Reset</button>
                            </div>
                        </div>

                        <div class="dash-table-scroll">
                            <table class="dash-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Location Code</th>
                                        <th>Zone</th>
                                        <th>Status</th>
                                        <th>Last Updated</th>
                                        <th class="is-right">Quantity</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="dash-balance-tbody">
                                    <?php foreach ($balances as $row) : ?>
                                        <?php
                                        $status = (string) $row['stock_status'];
                                        $statusClass = 'dash-status-pill--inspection';
                                        if ($status === 'Available') {
                                            $statusClass = 'dash-status-pill--available';
                                        } elseif ($status === 'Quarantined') {
                                            $statusClass = 'dash-status-pill--quarantined';
                                        }
                                        $sku = (string) $row['sku'];
                                        $productName = (string) $row['product_name'];
                                        $locationCode = (string) $row['location_code'];
                                        $zoneCode = (string) $row['zone_code'];
                                        $qtyText = formatQty((float) $row['quantity']) . ' ' . (string) $row['base_uom'];
                                        ?>
                                        <tr
                                            data-balance-row
                                            data-zone="<?php echo h($zoneCode); ?>"
                                            data-status="<?php echo h($status); ?>"
                                            data-sku="<?php echo h($sku); ?>"
                                            data-search="<?php echo h(strtolower($sku . ' ' . $productName . ' ' . $locationCode . ' ' . $zoneCode . ' ' . $status)); ?>"
                                        >
                                            <td>
                                                <span class="dash-sku-name"><?php echo h($productName); ?></span>
                                                <span class="dash-sku-code dash-tabular"><?php echo h($sku); ?></span>
                                            </td>
                                            <td class="dash-tabular"><strong><?php echo h($locationCode); ?></strong></td>
                                            <td class="dash-tabular"><?php echo h($zoneCode . ' · ' . (string) $row['zone_name']); ?></td>
                                            <td>
                                                <span class="dash-status-pill <?php echo h($statusClass); ?>"><?php echo h($status); ?></span>
                                            </td>
                                            <td class="dash-tabular"><?php echo h(substr((string) $row['updated_at_utc'], 0, 16)); ?> UTC</td>
                                            <td class="is-right dash-tabular"><strong><?php echo h($qtyText); ?></strong></td>
                                            <td>
                                                <button
                                                    type="button"
                                                    class="dash-mini-btn"
                                                    data-inspect-bin="<?php echo h($locationCode); ?>"
                                                    data-inspect-sku="<?php echo h($sku . ' (' . $qtyText . ')'); ?>"
                                                    data-inspect-status="<?php echo h($status); ?>"
                                                >
                                                    Inspect
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="dash-empty-row" id="dash-empty-row" <?php echo count($balances) > 0 ? 'hidden' : ''; ?>>
                                        <td colspan="7">No WH1 inventory balances match the current filter criteria.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="../assets/js/notifications.js" defer></script>
    <script src="../assets/js/dashboard.js" defer></script>
</body>
</html>
