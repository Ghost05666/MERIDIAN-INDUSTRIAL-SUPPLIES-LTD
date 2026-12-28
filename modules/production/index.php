<?php
/**
 * Meridian SIWMS - Production Planning, BOMs & Material Requirements Planning (MRP)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = requirePermission('production.view');
$canManage = hasPermission('production.manage', $currentUser);

$pageTitle = 'Production Planning & MRP';
$pageSubtitle = 'Manage versioned Bills of Materials (BOM), run live Material Requirements Planning (MRP), issue components, and register finished goods.';
$activeNav = 'production';
$headerActions = $canManage
    ? '<button type="button" class="dash-btn" id="btn-new-bom"><i data-lucide="layers" class="w-4 h-4"></i><span>Create BOM</span></button>'
      . '<button type="button" class="dash-btn dash-btn--primary" id="btn-new-prod"><i data-lucide="factory" class="w-4 h-4"></i><span>New Production Order</span></button>'
    : '';
$pageScripts = ['assets/js/production.js'];

require __DIR__ . '/../../includes/navbar.php';
?>

<div class="dash-segmented" data-can-manage="<?= $canManage ? '1' : '0' ?>">
    <button type="button" class="dash-seg-btn is-active" data-tab-group="prod" data-tab-target="tab-orders">Production Orders</button>
    <button type="button" class="dash-seg-btn" data-tab-group="prod" data-tab-target="tab-mrp">MRP Shortages</button>
    <button type="button" class="dash-seg-btn" data-tab-group="prod" data-tab-target="tab-boms">Bills of Materials (BOM)</button>
</div>

<section id="tab-orders" data-tab-panel="prod" class="flex flex-col gap-4"></section>

<section id="tab-mrp" data-tab-panel="prod" class="dash-table-card" hidden>
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Live Material Requirements Planning (MRP)</h2><span class="bui-tray-sub">Calculates Gross Requirements, Available Stock, Reserved Stock, Scheduled PO Receipts, and Net Shortages</span></div>
    </div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Component</th><th class="is-right">Gross Req</th><th class="is-right">Available</th><th class="is-right">Reserved</th><th class="is-right">Scheduled POs</th><th class="is-right">Net Req</th><th class="is-right">Shortage</th><th>Status</th></tr></thead>
            <tbody id="mrp-tbody"></tbody>
        </table>
    </div>
</section>

<section id="tab-boms" data-tab-panel="prod" class="dash-table-card" hidden>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>BOM Code</th><th>Finished Product</th><th>Version</th><th>Components Required</th><th>Status</th></tr></thead>
            <tbody id="boms-tbody"></tbody>
        </table>
    </div>
</section>

<!-- Create BOM Modal -->
<div class="siwms-modal-backdrop" id="bom-modal" hidden>
    <div class="siwms-modal siwms-modal--lg" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Create Bill of Materials (BOM)</h2><button type="button" class="siwms-modal-close" data-close-modal="bom-modal">&times;</button></div>
        <form id="bom-form">
            <div class="siwms-form-grid">
                <div class="siwms-field"><label class="siwms-label">Finished Product *</label><select class="dash-select" id="bf-fg" required></select></div>
                <div class="siwms-field"><label class="siwms-label">BOM Version *</label><input class="dash-input" id="bf-version" value="1.1" required></div>
            </div>
            <div class="mt-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="siwms-label">Component Lines</span>
                    <button type="button" class="dash-btn dash-btn--sm" id="btn-add-bom-line">+ Add Component</button>
                </div>
                <div id="bom-lines" class="flex flex-col gap-2"></div>
            </div>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="bom-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Save BOM</button>
            </div>
        </form>
    </div>
</div>

<!-- Create Production Order Modal -->
<div class="siwms-modal-backdrop" id="prod-order-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Create Production Order</h2><button type="button" class="siwms-modal-close" data-close-modal="prod-order-modal">&times;</button></div>
        <form id="prod-order-form" class="siwms-form-grid">
            <div class="siwms-field siwms-field--full"><label class="siwms-label">Bill of Materials *</label><select class="dash-select" name="bom_id" id="prf-bom" required></select></div>
            <div class="siwms-field"><label class="siwms-label">Planned Output Qty *</label><input class="dash-input" type="number" step="0.001" min="1" name="planned_qty" value="5" required></div>
            <div class="siwms-field"><label class="siwms-label">Priority</label><select class="dash-select" name="priority"><option value="Normal">Normal</option><option value="High">High</option><option value="Urgent">Urgent</option><option value="Low">Low</option></select></div>
            <div class="siwms-field"><label class="siwms-label">Start Date *</label><input class="dash-input" type="date" name="start_date" value="<?= date('Y-m-d') ?>" required></div>
            <div class="siwms-field"><label class="siwms-label">Target Completion *</label><input class="dash-input" type="date" name="target_completion_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required></div>
            <div class="siwms-field siwms-field--full"><label class="siwms-label">Notes</label><input class="dash-input" name="notes" placeholder="Batch manufacturing schedule notes"></div>
            <div class="siwms-modal-foot siwms-field--full">
                <button type="button" class="dash-btn" data-close-modal="prod-order-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Create Production Order</button>
            </div>
        </form>
    </div>
</div>

<!-- Complete Production Modal -->
<div class="siwms-modal-backdrop" id="complete-prod-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Record Production Completion</h2><button type="button" class="siwms-modal-close" data-close-modal="complete-prod-modal">&times;</button></div>
        <form id="complete-prod-form" class="siwms-form-grid">
            <input type="hidden" name="production_order_id" id="cpf-id">
            <div class="siwms-field siwms-field--full"><label class="siwms-label">Finished Goods Storage Bin *</label><select class="dash-select" name="destination_location_id" id="cpf-loc" required></select></div>
            <div class="siwms-field"><label class="siwms-label">Accepted Finished Units *</label><input class="dash-input" type="number" step="0.001" min="0.001" name="accepted_qty" id="cpf-acc" required></div>
            <div class="siwms-field"><label class="siwms-label">Rejected Units</label><input class="dash-input" type="number" step="0.001" min="0" name="rejected_qty" value="0"></div>
            <div class="siwms-field siwms-field--full"><label class="siwms-label">Finished Batch Number</label><input class="dash-input" name="batch_number" value="BTH-FG-<?= date('Ymd') ?>"></div>
            <div class="siwms-field siwms-field--full"><label class="siwms-label">Completion Notes</label><input class="dash-input" name="notes" placeholder="Quality check passed and transferred to Finished Goods Storage"></div>
            <div class="siwms-modal-foot siwms-field--full">
                <button type="button" class="dash-btn" data-close-modal="complete-prod-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Complete &amp; Register Finished Goods</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
