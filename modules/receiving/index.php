<?php
/**
 * Meridian SIWMS - Goods Receiving (GRN) Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requirePermission('receiving.execute');

$pageTitle = 'Goods Receiving';
$pageSubtitle = 'Record full or partial supplier deliveries against approved Purchase Orders and generate Goods Receipt Notes (GRN).';
$activeNav = 'receiving';
$pageScripts = ['assets/js/receiving.js'];

require __DIR__ . '/../../includes/navbar.php';
?>

<section class="bui-tray">
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Record Incoming Delivery (Generate GRN)</h2><span class="bui-tray-sub">Goods are staged in Receiving &amp; Unloading Area until cleared by Quality Control</span></div>
    </div>
    <div class="bui-inner-card">
        <form id="grn-form">
            <div class="siwms-form-grid siwms-form-grid--3">
                <div class="siwms-field"><label class="siwms-label">Approved Purchase Order *</label><select class="dash-select" id="grn-po" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Receiving Dock Location *</label><select class="dash-select" id="grn-loc" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Delivery Date *</label><input class="dash-input" type="date" id="grn-date" value="<?= date('Y-m-d') ?>" required></div>
                <div class="siwms-field"><label class="siwms-label">Delivery / Waybill Reference *</label><input class="dash-input" id="grn-ref" required placeholder="WAYBILL-LAG-2026-019"></div>
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Discrepancy Notes</label><input class="dash-input" id="grn-notes" placeholder="Optional shortage, packaging, or delivery remarks"></div>
            </div>

            <div class="dash-table-scroll mt-4">
                <table class="dash-table">
                    <thead>
                        <tr><th>Product</th><th class="is-right">Ordered</th><th class="is-right">Already Received</th><th class="is-right">Remaining</th><th>Delivering Now *</th><th>Batch Number</th><th>Expiry Date</th></tr>
                    </thead>
                    <tbody id="grn-lines-tbody"><tr><td colspan="7" class="text-center text-muted">Select an approved Purchase Order to enter delivered quantities.</td></tr></tbody>
                </table>
            </div>

            <div class="flex justify-end mt-4">
                <button type="submit" class="dash-btn dash-btn--primary">Generate Goods Receipt Note (GRN)</button>
            </div>
        </form>
    </div>
</section>

<section class="dash-table-card">
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Receiving History (GRN Log)</h2><span class="bui-tray-sub">All inbound deliveries recorded at Meridian Central Warehouse</span></div>
    </div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>GRN Number</th><th>PO Number</th><th>Supplier</th><th>Dock Location</th><th>Delivery Ref</th><th class="is-right">Total Qty</th><th>Status</th><th>Received By</th></tr></thead>
            <tbody id="grn-history-tbody"><tr><td colspan="8" class="text-center text-muted">Loading receiving history...</td></tr></tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
