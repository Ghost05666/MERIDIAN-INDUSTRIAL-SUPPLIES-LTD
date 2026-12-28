<?php
/**
 * Meridian SIWMS - Customer Orders, FIFO Picking, Packing & Dispatch Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = requirePermission('orders.view');
$canManage   = hasPermission('orders.manage', $currentUser);
$canFulfil   = hasPermission('fulfilment.execute', $currentUser);
$canDispatch = hasPermission('dispatch.confirm', $currentUser);

$pageTitle = 'Orders & Dispatch';
$pageSubtitle = 'Customer order management, FIFO stock reservation, picking, packing, and confirmed outbound dispatch.';
$activeNav = 'orders';
$headerActions = '';
if ($canManage) {
    $headerActions .= '<button type="button" class="dash-btn" data-open-modal="customer-modal"><i data-lucide="user-plus" class="w-4 h-4"></i><span>Add Customer</span></button>';
    $headerActions .= '<button type="button" class="dash-btn dash-btn--primary" id="btn-new-order"><i data-lucide="plus" class="w-4 h-4"></i><span>Create Order</span></button>';
}
$pageScripts = ['assets/js/orders.js'];

require __DIR__ . '/../../includes/navbar.php';
?>

<div class="dash-segmented" data-can-manage="<?= $canManage ? '1' : '0' ?>" data-can-fulfil="<?= $canFulfil ? '1' : '0' ?>" data-can-dispatch="<?= $canDispatch ? '1' : '0' ?>">
    <button type="button" class="dash-seg-btn is-active" data-tab-group="ord" data-tab-target="tab-orders">Customer Orders</button>
    <button type="button" class="dash-seg-btn" data-tab-group="ord" data-tab-target="tab-picking">FIFO Picking</button>
    <button type="button" class="dash-seg-btn" data-tab-group="ord" data-tab-target="tab-dispatch">Packing &amp; Dispatch</button>
    <button type="button" class="dash-seg-btn" data-tab-group="ord" data-tab-target="tab-customers">Customers</button>
</div>

<section id="tab-orders" data-tab-panel="ord" class="dash-table-card">
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>Order / Required</th><th>Items</th><th class="is-right">Total (NGN)</th><th>Status</th><th class="is-right">Actions</th></tr></thead>
            <tbody id="orders-tbody"><tr><td colspan="7" class="text-center text-muted">Loading customer orders...</td></tr></tbody>
        </table>
    </div>
</section>

<section id="tab-picking" data-tab-panel="ord" class="dash-table-card" hidden>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Task Ref</th><th>Order</th><th>Product</th><th>FIFO Source Bin</th><th class="is-right">Required</th><th>Picked Qty</th><th>Status</th><th class="is-right">Action</th></tr></thead>
            <tbody id="picking-tbody"></tbody>
        </table>
    </div>
</section>

<section id="tab-dispatch" data-tab-panel="ord" class="siwms-grid-2" hidden>
    <article class="bui-tray">
        <div class="bui-tray-head"><div><h2 class="bui-tray-title">Pack &amp; Confirm Outbound Dispatch</h2><span class="bui-tray-sub">Inventory is deducted strictly upon dispatch confirmation</span></div></div>
        <div class="bui-inner-card">
            <h3 class="bui-tray-title">1. Record Packing</h3>
            <form id="pack-form" class="siwms-form-grid">
                <div class="siwms-field"><label class="siwms-label">Order *</label><select class="dash-select" id="pk-order" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Packing Station *</label><select class="dash-select" id="pk-loc" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Packages</label><input class="dash-input" type="number" min="1" id="pk-count" value="1"></div>
                <div class="siwms-field"><label class="siwms-label">Total Weight (kg)</label><input class="dash-input" type="number" step="0.1" id="pk-weight" value="45"></div>
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Package Details</label><input class="dash-input" id="pk-details" value="Sealed industrial crate with barcode manifest"></div>
                <div class="siwms-field siwms-field--full"><button type="submit" class="dash-btn">Record Packing</button></div>
            </form>
            <hr style="border:none;border-top:1px solid var(--dash-border);margin:8px 0">
            <h3 class="bui-tray-title">2. Confirm Outbound Dispatch</h3>
            <form id="dispatch-form" class="siwms-form-grid">
                <div class="siwms-field"><label class="siwms-label">Order Ready for Dispatch *</label><select class="dash-select" id="dp-order" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Dispatch Bay *</label><select class="dash-select" id="dp-loc" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Carrier / Haulage *</label><input class="dash-input" id="dp-carrier" required placeholder="ABC Industrial Haulage"></div>
                <div class="siwms-field"><label class="siwms-label">Vehicle Plate</label><input class="dash-input" id="dp-vehicle" placeholder="LAG-442-XK"></div>
                <div class="siwms-field"><label class="siwms-label">Driver Name</label><input class="dash-input" id="dp-driver" placeholder="Driver full name"></div>
                <div class="siwms-field"><label class="siwms-label">Waybill Ref</label><input class="dash-input" id="dp-waybill" placeholder="WB-2026-091"></div>
                <div class="siwms-field siwms-field--full"><button type="submit" class="dash-btn dash-btn--primary">Confirm Dispatch &amp; Deduct Stock</button></div>
            </form>
        </div>
    </article>

    <article class="bui-tray">
        <div class="bui-tray-head"><div><h2 class="bui-tray-title">Dispatch &amp; Packing History</h2><span class="bui-tray-sub">Verified outbound shipments</span></div></div>
        <div class="bui-inner-card">
            <div class="dash-table-scroll">
                <table class="dash-table">
                    <thead><tr><th>Dispatch Ref</th><th>Order</th><th>Carrier / Waybill</th><th>Dock</th><th>Status</th></tr></thead>
                    <tbody id="dispatches-tbody"></tbody>
                </table>
            </div>
        </div>
    </article>
</section>

<section id="tab-customers" data-tab-panel="ord" class="dash-table-card" hidden>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Customer</th><th>Contact Person</th><th>Email &amp; Phone</th><th>Address</th><th>Status</th></tr></thead>
            <tbody id="customers-tbody"></tbody>
        </table>
    </div>
</section>

<!-- Add Customer Modal -->
<div class="siwms-modal-backdrop" id="customer-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Add Customer</h2><button type="button" class="siwms-modal-close" data-close-modal="customer-modal">&times;</button></div>
        <form id="customer-form" class="siwms-form-grid">
            <div class="siwms-field"><label class="siwms-label">Customer Name *</label><input class="dash-input" name="customer_name" required></div>
            <div class="siwms-field"><label class="siwms-label">Contact Person *</label><input class="dash-input" name="contact_person" required></div>
            <div class="siwms-field"><label class="siwms-label">Phone *</label><input class="dash-input" name="phone" required></div>
            <div class="siwms-field"><label class="siwms-label">Email *</label><input class="dash-input" type="email" name="email" required></div>
            <div class="siwms-field siwms-field--full"><label class="siwms-label">Address *</label><input class="dash-input" name="address" required></div>
            <div class="siwms-modal-foot siwms-field--full">
                <button type="button" class="dash-btn" data-close-modal="customer-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- Create Customer Order Modal -->
<div class="siwms-modal-backdrop" id="order-modal" hidden>
    <div class="siwms-modal siwms-modal--lg" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Create Customer Order (Auto-Reserve FIFO Stock)</h2><button type="button" class="siwms-modal-close" data-close-modal="order-modal">&times;</button></div>
        <form id="order-form">
            <div class="siwms-form-grid">
                <div class="siwms-field"><label class="siwms-label">Customer *</label><select class="dash-select" id="of-customer" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Required Delivery Date</label><input class="dash-input" type="date" id="of-required"></div>
            </div>
            <div class="mt-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="siwms-label">Order Products</span>
                    <button type="button" class="dash-btn dash-btn--sm" id="btn-add-order-line">+ Add Line</button>
                </div>
                <div id="order-lines" class="flex flex-col gap-2"></div>
            </div>
            <div class="siwms-field mt-3"><label class="siwms-label">Order Notes</label><textarea class="dash-textarea" id="of-notes"></textarea></div>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="order-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Create &amp; Reserve Stock</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
