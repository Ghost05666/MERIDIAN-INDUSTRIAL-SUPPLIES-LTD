<?php
/**
 * Meridian SIWMS - Reports & Analytics Module (12 Reports, 5 KPIs & CSV Export)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requirePermission('reports.view');

$pageTitle = 'Reports & Analytics';
$pageSubtitle = 'Twelve operational MySQL reports, five live warehouse KPIs, interactive filtering, charts, and CSV exports.';
$activeNav = 'reports';
$headerActions = '<button type="button" class="dash-btn dash-btn--primary" id="btn-export-csv"><i data-lucide="download" class="w-4 h-4"></i><span>Export CSV</span></button>';
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js',
    'assets/js/reports.js',
];

require __DIR__ . '/../../includes/navbar.php';
?>

<!-- 5 Live Warehouse KPIs -->
<section class="siwms-grid-kpi">
    <article class="dash-kpi-card"><span class="dash-kpi-card-label">Inventory Accuracy</span><strong class="dash-kpi-card-num dash-tabular text-success" data-rkpi="inventory_accuracy_pct">--</strong><span class="dash-kpi-card-foot">Ledger accuracy rate</span></article>
    <article class="dash-kpi-card"><span class="dash-kpi-card-label">Warehouse Utilisation</span><strong class="dash-kpi-card-num dash-tabular" data-rkpi="warehouse_utilisation_pct">--</strong><span class="dash-kpi-card-foot">Across active storage bins</span></article>
    <article class="dash-kpi-card"><span class="dash-kpi-card-label">Order Fulfilment Rate</span><strong class="dash-kpi-card-num dash-tabular" data-rkpi="order_fulfilment_rate_pct">--</strong><span class="dash-kpi-card-foot">Dispatched vs total orders</span></article>
    <article class="dash-kpi-card"><span class="dash-kpi-card-label">Stockout Rate</span><strong class="dash-kpi-card-num dash-tabular text-error" data-rkpi="stockout_rate_pct">--</strong><span class="dash-kpi-card-foot">Active SKUs with 0 available</span></article>
    <article class="dash-kpi-card"><span class="dash-kpi-card-label">Inventory Turnover</span><strong class="dash-kpi-card-num dash-tabular" data-rkpi="inventory_turnover">--</strong><span class="dash-kpi-card-foot">Outbound value / on-hand value</span></article>
</section>

<!-- Report Selector & Filters -->
<section class="bui-tray">
    <div class="bui-inner-card">
        <div class="siwms-form-grid siwms-form-grid--3">
            <div class="siwms-field">
                <label class="siwms-label">Report Type (12 Available)</label>
                <select class="dash-select" id="rep-type">
                    <option value="inventory_status">1. Inventory Status Report</option>
                    <option value="warehouse_utilisation">2. Warehouse Utilisation Report</option>
                    <option value="inventory_movements">3. Inventory Movement Report</option>
                    <option value="low_stock">4. Low Stock Report</option>
                    <option value="out_of_stock">5. Out-of-Stock Report</option>
                    <option value="supplier_delivery">6. Supplier Delivery Report</option>
                    <option value="purchase_orders">7. Purchase Order Report</option>
                    <option value="production">8. Production Report</option>
                    <option value="mrp">9. Material Requirements (MRP) Report</option>
                    <option value="order_fulfilment">10. Customer Order Fulfilment Report</option>
                    <option value="inventory_valuation">11. Inventory Valuation Report (NGN)</option>
                    <option value="returns_quarantine">12. Returns &amp; Quarantine Report</option>
                </select>
            </div>
            <div class="siwms-field"><label class="siwms-label">Warehouse Zone</label><select class="dash-select" id="rep-zone"><option value="">All Zones</option></select></div>
            <div class="siwms-field"><label class="siwms-label">Product Category</label><select class="dash-select" id="rep-cat"><option value="">All Categories</option></select></div>
            <div class="siwms-field"><label class="siwms-label">Product</label><select class="dash-select" id="rep-prod"><option value="">All Products</option></select></div>
            <div class="siwms-field"><label class="siwms-label">Date From</label><input class="dash-input" type="date" id="rep-from"></div>
            <div class="siwms-field"><label class="siwms-label">Date To</label><input class="dash-input" type="date" id="rep-to"></div>
        </div>
    </div>
</section>

<section class="bui-tray">
    <div class="bui-tray-head"><h2 class="bui-tray-title">Report Visual Summary</h2></div>
    <div class="bui-inner-card"><div class="siwms-chart-box"><canvas id="rep-chart"></canvas></div></div>
</section>

<section class="dash-table-card">
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead id="rep-thead"></thead>
            <tbody id="rep-tbody"><tr><td class="text-center text-muted">Loading report...</td></tr></tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
