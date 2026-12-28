<?php
/**
 * Meridian SIWMS - Procurement & Suppliers Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = requirePermission('procurement.view');
$canManage  = hasPermission('procurement.manage', $currentUser);
$canApprove = hasPermission('procurement.approve', $currentUser);

$pageTitle = 'Procurement & Suppliers';
$pageSubtitle = 'Manage verified industrial suppliers and end-to-end Purchase Order approval workflows in NGN.';
$activeNav = 'procurement';
$headerActions = '';
if ($canManage) {
    $headerActions .= '<button type="button" class="dash-btn" id="btn-new-supplier"><i data-lucide="building-2" class="w-4 h-4"></i><span>Add Supplier</span></button>';
    $headerActions .= '<button type="button" class="dash-btn dash-btn--primary" id="btn-new-po"><i data-lucide="file-plus" class="w-4 h-4"></i><span>Create Purchase Order</span></button>';
}
$pageScripts = ['assets/js/procurement.js'];

require __DIR__ . '/../../includes/navbar.php';
?>

<div class="dash-segmented" data-can-manage="<?= $canManage ? '1' : '0' ?>" data-can-approve="<?= $canApprove ? '1' : '0' ?>">
    <button type="button" class="dash-seg-btn is-active" data-tab-group="proc" data-tab-target="tab-pos">Purchase Orders</button>
    <button type="button" class="dash-seg-btn" data-tab-group="proc" data-tab-target="tab-suppliers">Suppliers Directory</button>
</div>

<section id="tab-pos" data-tab-panel="proc" class="dash-table-card">
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>PO Number</th>
                    <th>Supplier</th>
                    <th>Order / Expected Date</th>
                    <th>Items</th>
                    <th class="is-right">Total (NGN, incl. 7.5% VAT)</th>
                    <th>Status</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody id="po-tbody"><tr><td colspan="7" class="text-center text-muted">Loading purchase orders...</td></tr></tbody>
        </table>
    </div>
</section>

<section id="tab-suppliers" data-tab-panel="proc" class="dash-table-card" hidden>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Contact</th>
                    <th>Products Supplied</th>
                    <th>Lead Time</th>
                    <th>Payment Terms</th>
                    <th>Status</th>
                    <th class="is-right">Action</th>
                </tr>
            </thead>
            <tbody id="sup-tbody"><tr><td colspan="7" class="text-center text-muted">Loading suppliers...</td></tr></tbody>
        </table>
    </div>
</section>

<!-- Supplier Modal -->
<div class="siwms-modal-backdrop" id="supplier-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head">
            <h2 class="bui-tray-title" id="sup-modal-title">Add Supplier</h2>
            <button type="button" class="siwms-modal-close" data-close-modal="supplier-modal">&times;</button>
        </div>
        <form id="supplier-form">
            <input type="hidden" name="supplier_id" id="sf-id" value="0">
            <div class="siwms-form-grid">
                <div class="siwms-field"><label class="siwms-label">Supplier Name *</label><input class="dash-input" name="supplier_name" id="sf-name" required></div>
                <div class="siwms-field"><label class="siwms-label">Contact Person *</label><input class="dash-input" name="contact_person" id="sf-contact" required></div>
                <div class="siwms-field"><label class="siwms-label">Email *</label><input class="dash-input" type="email" name="email" id="sf-email" required></div>
                <div class="siwms-field"><label class="siwms-label">Phone *</label><input class="dash-input" name="phone" id="sf-phone" required></div>
                <div class="siwms-field"><label class="siwms-label">Lead Time (Days)</label><input class="dash-input" type="number" min="1" name="lead_time_days" id="sf-lead" value="7"></div>
                <div class="siwms-field"><label class="siwms-label">Payment Terms</label><input class="dash-input" name="payment_terms" id="sf-terms" value="Net 30"></div>
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Products Supplied</label><input class="dash-input" name="products_supplied" id="sf-prods"></div>
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Address *</label><input class="dash-input" name="address" id="sf-address" required></div>
                <div class="siwms-field"><label class="siwms-label">Status</label><select class="dash-select" name="status" id="sf-status"><option value="Active">Active</option><option value="Inactive">Inactive</option><option value="Suspended">Suspended</option></select></div>
            </div>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="supplier-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Save Supplier</button>
            </div>
        </form>
    </div>
</div>

<!-- Create PO Modal -->
<div class="siwms-modal-backdrop" id="po-modal" hidden>
    <div class="siwms-modal siwms-modal--lg" role="dialog" aria-modal="true">
        <div class="siwms-modal-head">
            <h2 class="bui-tray-title">Create Purchase Order</h2>
            <button type="button" class="siwms-modal-close" data-close-modal="po-modal">&times;</button>
        </div>
        <form id="po-form">
            <div class="siwms-form-grid">
                <div class="siwms-field"><label class="siwms-label">Supplier *</label><select class="dash-select" id="pof-supplier" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Expected Delivery Date *</label><input class="dash-input" type="date" id="pof-expected" required></div>
            </div>
            <div class="mt-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="siwms-label">Order Line Items</span>
                    <button type="button" class="dash-btn dash-btn--sm" id="btn-add-po-line">+ Add Product Line</button>
                </div>
                <div id="po-lines-container" class="flex flex-col gap-2"></div>
                <div class="flex justify-end gap-4 mt-3 text-sm dash-tabular">
                    <span>Subtotal: <strong id="pof-subtotal">₦0.00</strong></span>
                    <span>VAT (7.5%): <strong id="pof-vat">₦0.00</strong></span>
                    <span>Total: <strong id="pof-total">₦0.00</strong></span>
                </div>
            </div>
            <div class="siwms-field mt-3"><label class="siwms-label">Notes</label><textarea class="dash-textarea" id="pof-notes"></textarea></div>
            <label class="flex items-center gap-2 mt-2"><input type="checkbox" id="pof-submit-now" checked> Submit immediately for approval</label>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="po-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Create Purchase Order</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
