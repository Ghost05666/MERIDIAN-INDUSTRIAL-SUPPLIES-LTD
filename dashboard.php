<?php
/**
 * Meridian SIWMS - Operational Dashboard
 * Displays all 14 live MySQL KPIs, 6 Chart.js analytics charts, recent transactions,
 * recent audit activities, alerts, and pending operational tasks in design.md styling.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/permissions.php';
require_once __DIR__ . '/includes/functions.php';

$currentUser = requirePermission('dashboard.view');

$pageTitle = 'Operations Dashboard';
$pageSubtitle = 'Live operational telemetry for Meridian Industrial Supplies Ltd. (Lagos Central Warehouse).';
$activeNav = 'dashboard';
$headerActions = '
    <a class="dash-btn" href="' . h(appUrl('modules/warehouse/index.php')) . '">
        <i data-lucide="map" class="w-4 h-4"></i><span>Warehouse Maps</span>
    </a>
    <a class="dash-btn dash-btn--primary" href="' . h(appUrl('modules/reports/index.php')) . '">
        <i data-lucide="bar-chart-3" class="w-4 h-4"></i><span>Reports</span>
    </a>';
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js',
    'assets/js/dashboard.js',
];

require __DIR__ . '/includes/navbar.php';
?>

<!-- 14 Live Operational KPI Cards -->
<section aria-label="Operational KPIs">
    <div class="siwms-grid-kpi" id="dashboard-kpi-grid">
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Registered Products</span><span class="dash-kpi-icon"><i data-lucide="package" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="total_products">--</strong><span class="dash-kpi-card-foot">Active SKUs in catalogue</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Total Inventory Qty</span><span class="dash-kpi-icon"><i data-lucide="boxes" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="total_quantity">--</strong><span class="dash-kpi-card-foot">Units on hand across all zones</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Inventory Valuation</span><span class="dash-kpi-icon"><i data-lucide="wallet" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="total_valuation_ngn">--</strong><span class="dash-kpi-card-foot">Calculated in NGN</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Available Stock</span><span class="dash-kpi-icon"><i data-lucide="check-circle-2" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular text-success" data-kpi="available_stock">--</strong><span class="dash-kpi-card-foot">Free for picking &amp; production</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Reserved Stock</span><span class="dash-kpi-icon"><i data-lucide="lock" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="reserved_stock">--</strong><span class="dash-kpi-card-foot">Allocated to open orders</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Low-Stock Products</span><span class="dash-kpi-icon"><i data-lucide="alert-triangle" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular text-warn" data-kpi="low_stock_products">--</strong><span class="dash-kpi-card-foot">At or below reorder level</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Out-of-Stock Products</span><span class="dash-kpi-icon"><i data-lucide="x-octagon" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular text-error" data-kpi="out_of_stock_products">--</strong><span class="dash-kpi-card-foot">Zero available balance</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Pending Inspections</span><span class="dash-kpi-icon"><i data-lucide="shield-alert" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="pending_inspections">--</strong><span class="dash-kpi-card-foot">GRNs awaiting QC clearance</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Pending Put-away</span><span class="dash-kpi-icon"><i data-lucide="arrow-down-to-line" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="pending_putaways">--</strong><span class="dash-kpi-card-foot">Accepted QC lots awaiting bin</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Active Purchase Orders</span><span class="dash-kpi-icon"><i data-lucide="shopping-cart" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="active_purchase_orders">--</strong><span class="dash-kpi-card-foot">Open supplier procurement</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Production Orders</span><span class="dash-kpi-icon"><i data-lucide="factory" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="production_orders">--</strong><span class="dash-kpi-card-foot">Planned &amp; in-progress builds</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Pending Dispatches</span><span class="dash-kpi-icon"><i data-lucide="truck" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="pending_dispatches">--</strong><span class="dash-kpi-card-foot">Staged in Dispatch &amp; Loading Area</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Quarantined Stock</span><span class="dash-kpi-icon"><i data-lucide="ban" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular text-error" data-kpi="quarantined_stock">--</strong><span class="dash-kpi-card-foot">Isolated in Returns &amp; Quarantine</span></article>
        <article class="dash-kpi-card"><div class="dash-kpi-card-top"><span class="dash-kpi-card-label">Capacity Utilisation</span><span class="dash-kpi-icon"><i data-lucide="gauge" class="w-4 h-4"></i></span></div><strong class="dash-kpi-card-num dash-tabular" data-kpi="capacity_utilisation">--</strong><span class="dash-kpi-card-foot">Across 10 operational zones</span></article>
    </div>
</section>

<!-- 6 Chart.js Analytics Visualisations -->
<section class="siwms-grid-2" aria-label="Inventory distribution charts">
    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Inventory by Product Category</h2><span class="bui-tray-sub">Quantity on hand by classification</span></div>
        </div>
        <div class="bui-inner-card"><div class="siwms-chart-box"><canvas id="chart-category"></canvas></div></div>
    </article>

    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Inventory by Warehouse Zone</h2><span class="bui-tray-sub">Ten approved descriptive zones</span></div>
        </div>
        <div class="bui-inner-card"><div class="siwms-chart-box"><canvas id="chart-zone"></canvas></div></div>
    </article>
</section>

<section class="siwms-grid-2" aria-label="Movement and capacity charts">
    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Monthly Stock Movements</h2><span class="bui-tray-sub">Inbound, outbound, and internal ledger volume</span></div>
        </div>
        <div class="bui-inner-card"><div class="siwms-chart-box"><canvas id="chart-movements"></canvas></div></div>
    </article>

    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Warehouse Capacity Utilisation</h2><span class="bui-tray-sub">Utilisation vs. capacity per operational zone</span></div>
        </div>
        <div class="bui-inner-card"><div class="siwms-chart-box"><canvas id="chart-capacity"></canvas></div></div>
    </article>
</section>

<section class="siwms-grid-2" aria-label="Procurement and production charts">
    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Purchase &amp; Receiving Trends</h2><span class="bui-tray-sub">Ordered vs. received supplier quantities</span></div>
        </div>
        <div class="bui-inner-card"><div class="siwms-chart-box"><canvas id="chart-procurement"></canvas></div></div>
    </article>

    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Production Output</h2><span class="bui-tray-sub">Planned vs. completed &amp; rejected units</span></div>
        </div>
        <div class="bui-inner-card"><div class="siwms-chart-box"><canvas id="chart-production"></canvas></div></div>
    </article>
</section>

<!-- Pending Tasks, Alerts & Recent Activity -->
<section class="siwms-grid-2" aria-label="Alerts and pending operational tasks">
    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Active Alerts &amp; Notifications</h2><span class="bui-tray-sub">Live exceptions requiring operator review</span></div>
            <a class="dash-btn dash-btn--sm" href="<?= h(appUrl('modules/notifications/index.php')) ?>">View All</a>
        </div>
        <div class="bui-inner-card" id="dashboard-alerts-list">
            <p class="text-muted">Loading active alerts...</p>
        </div>
    </article>

    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Pending Operational Tasks &amp; Audit Feed</h2><span class="bui-tray-sub">Quick actions &amp; latest system activity</span></div>
        </div>
        <div class="bui-inner-card">
            <div class="flex flex-wrap gap-2" id="dashboard-pending-tasks">
                <a class="dash-btn dash-btn--sm" href="<?= h(appUrl('modules/quality-control/index.php')) ?>">Inspect Pending GRNs (<span data-kpi-inline="pending_inspections">0</span>)</a>
                <a class="dash-btn dash-btn--sm" href="<?= h(appUrl('modules/warehouse/putaway.php')) ?>">Execute Put-away (<span data-kpi-inline="pending_putaways">0</span>)</a>
                <a class="dash-btn dash-btn--sm" href="<?= h(appUrl('modules/orders/index.php')) ?>">Confirm Dispatches (<span data-kpi-inline="pending_dispatches">0</span>)</a>
                <a class="dash-btn dash-btn--sm" href="<?= h(appUrl('modules/production/index.php')) ?>">Review Production (<span data-kpi-inline="production_orders">0</span>)</a>
            </div>
            <div id="dashboard-activity-list" class="mt-2">
                <p class="text-muted">Loading recent activity...</p>
            </div>
        </div>
    </article>
</section>

<!-- Recent Inventory Transactions -->
<section class="dash-table-card" aria-label="Recent inventory transactions">
    <div class="dash-table-toolbar">
        <div>
            <h2 class="bui-tray-title">Recent Inventory Transactions</h2>
            <span class="bui-tray-sub">Latest traceable movements from the immutable MySQL ledger</span>
        </div>
        <a class="dash-btn dash-btn--sm" href="<?= h(appUrl('modules/inventory/index.php')) ?>">Open Full Ledger</a>
    </div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Product</th>
                    <th>Route</th>
                    <th class="is-right">Quantity</th>
                    <th>Operator</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody id="dashboard-tx-body">
                <tr><td colspan="7" class="text-center text-muted">Loading transactions...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
