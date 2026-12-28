<?php
/**
 * Meridian SIWMS - Inventory Management, Transfers, Adjustments & Movement Ledger
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = requirePermission('inventory.view');
$canTransfer = hasPermission('inventory.transfer', $currentUser);
$canAdjust   = hasPermission('inventory.adjust', $currentUser);

$pageTitle = 'Inventory Management';
$pageSubtitle = 'Real-time stock balances, NGN valuation, batch/expiry monitoring, atomic stock transfers, and immutable movement ledger.';
$activeNav = 'inventory';
$headerActions = '';
if ($canAdjust) {
    $headerActions .= '<button type="button" class="dash-btn" data-open-modal="adjust-modal"><i data-lucide="sliders" class="w-4 h-4"></i><span>Stock Adjustment</span></button>';
}
if ($canTransfer) {
    $headerActions .= '<button type="button" class="dash-btn dash-btn--primary" data-open-modal="transfer-modal"><i data-lucide="arrow-left-right" class="w-4 h-4"></i><span>Transfer Stock</span></button>';
}
$pageScripts = ['assets/js/inventory.js'];

require __DIR__ . '/../../includes/navbar.php';
?>

<div class="dash-segmented">
    <button type="button" class="dash-seg-btn is-active" data-tab-group="inv" data-tab-target="tab-stock">Stock Overview</button>
    <button type="button" class="dash-seg-btn" data-tab-group="inv" data-tab-target="tab-transfers">Stock Transfers</button>
    <button type="button" class="dash-seg-btn" data-tab-group="inv" data-tab-target="tab-ledger">Movement Ledger</button>
    <button type="button" class="dash-seg-btn" data-tab-group="inv" data-tab-target="tab-reorder">Reorder &amp; Expiry</button>
</div>

<section id="tab-stock" data-tab-panel="inv" class="dash-table-card">
    <div class="dash-table-toolbar">
        <input type="search" class="dash-input dash-search-input" id="inv-search" placeholder="Search SKU, product, bin, batch..." data-global-search>
        <div class="dash-filter-group">
            <select class="dash-select dash-select--inline" id="inv-zone-filter"><option value="">All Zones</option></select>
            <select class="dash-select dash-select--inline" id="inv-cat-filter"><option value="">All Categories</option></select>
            <button type="button" class="dash-btn" id="inv-reset">Reset</button>
        </div>
    </div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Product &amp; SKU</th>
                    <th>Warehouse Zone &amp; Bin</th>
                    <th>Batch</th>
                    <th class="is-right">On Hand</th>
                    <th class="is-right">Reserved</th>
                    <th class="is-right">Available</th>
                    <th class="is-right">Damaged / QRN</th>
                    <th class="is-right">Value (NGN)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="inv-balances-tbody"><tr><td colspan="9" class="text-center text-muted">Loading inventory...</td></tr></tbody>
        </table>
    </div>
</section>

<section id="tab-transfers" data-tab-panel="inv" class="dash-table-card" hidden>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Transfer Ref</th><th>Product</th><th>Source &rarr; Destination</th><th class="is-right">Qty</th><th>Reason</th><th>Operator</th><th>Date</th></tr></thead>
            <tbody id="inv-transfers-tbody"></tbody>
        </table>
    </div>
</section>

<section id="tab-ledger" data-tab-panel="inv" class="dash-table-card" hidden>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Transaction Ref</th><th>Type</th><th>Product</th><th>Route</th><th class="is-right">Qty</th><th>Reason</th><th>User</th><th>Timestamp</th></tr></thead>
            <tbody id="inv-ledger-tbody"></tbody>
        </table>
    </div>
</section>

<section id="tab-reorder" data-tab-panel="inv" class="siwms-grid-2" hidden>
    <article class="bui-tray">
        <div class="bui-tray-head"><div><h2 class="bui-tray-title">Reorder Monitoring</h2><span class="bui-tray-sub">Products at or below reorder threshold</span></div></div>
        <div class="bui-inner-card">
            <div class="dash-table-scroll">
                <table class="dash-table">
                    <thead><tr><th>Product</th><th class="is-right">Available</th><th class="is-right">Reorder Level</th><th class="is-right">Suggest Qty</th></tr></thead>
                    <tbody id="inv-reorder-tbody"></tbody>
                </table>
            </div>
        </div>
    </article>
    <article class="bui-tray">
        <div class="bui-tray-head"><div><h2 class="bui-tray-title">Batch &amp; Expiry Monitor</h2><span class="bui-tray-sub">Tracked shelf-life batches</span></div></div>
        <div class="bui-inner-card">
            <div class="dash-table-scroll">
                <table class="dash-table">
                    <thead><tr><th>Batch</th><th>Product</th><th>Expiry Date</th><th class="is-right">On Hand</th></tr></thead>
                    <tbody id="inv-expiry-tbody"></tbody>
                </table>
            </div>
        </div>
    </article>
</section>

<!-- Stock Transfer Modal -->
<div class="siwms-modal-backdrop" id="transfer-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Transfer Stock Between Locations</h2><button type="button" class="siwms-modal-close" data-close-modal="transfer-modal">&times;</button></div>
        <form id="transfer-form">
            <div class="siwms-form-grid">
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Product *</label><select class="dash-select" name="product_id" id="tf-product" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Source Location *</label><select class="dash-select" name="source_location_id" id="tf-source" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Destination Location *</label><select class="dash-select" name="destination_location_id" id="tf-dest" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Transfer Quantity *</label><input class="dash-input" type="number" step="0.001" min="0.001" name="quantity" required></div>
                <div class="siwms-field"><label class="siwms-label">Transfer Reason *</label><input class="dash-input" name="reason" required placeholder="Pick-face replenishment"></div>
            </div>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="transfer-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Confirm Transfer</button>
            </div>
        </form>
    </div>
</div>

<!-- Stock Adjustment Modal -->
<div class="siwms-modal-backdrop" id="adjust-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Approved Stock Adjustment</h2><button type="button" class="siwms-modal-close" data-close-modal="adjust-modal">&times;</button></div>
        <form id="adjust-form">
            <div class="siwms-form-grid">
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Product *</label><select class="dash-select" name="product_id" id="af-product" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Storage Location *</label><select class="dash-select" name="location_id" id="af-loc" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Adjustment Type *</label><select class="dash-select" name="adjustment_type"><option value="increase">Increase (+)</option><option value="decrease">Decrease (-)</option></select></div>
                <div class="siwms-field"><label class="siwms-label">Quantity *</label><input class="dash-input" type="number" step="0.001" min="0.001" name="quantity" required></div>
                <div class="siwms-field"><label class="siwms-label">Audit Reason *</label><input class="dash-input" name="reason" required placeholder="Physical cycle count reconciliation"></div>
            </div>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="adjust-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Apply Adjustment</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
