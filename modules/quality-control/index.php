<?php
/**
 * Meridian SIWMS - Quality Control Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requirePermission('qc.inspect');

$pageTitle = 'Quality Control';
$pageSubtitle = 'Inspect received shipments, reconcile Accepted + Damaged + Quarantined quantities, and release accepted stock for put-away.';
$activeNav = 'quality-control';

require __DIR__ . '/../../includes/navbar.php';
?>

<section class="bui-tray">
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Record Quality Inspection</h2><span class="bui-tray-sub">Strict reconciliation enforced: Accepted + Damaged + Quarantined = Inspected Quantity</span></div>
    </div>
    <div class="bui-inner-card">
        <form id="qc-form" enctype="multipart/form-data">
            <div class="siwms-form-grid siwms-form-grid--3">
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Received Goods Lot Awaiting Inspection *</label><select class="dash-select" name="grn_item_id" id="qc-item" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Quality Inspection Bench *</label><select class="dash-select" name="qc_location_id" id="qc-loc" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Inspected Quantity *</label><input class="dash-input" type="number" step="0.001" min="0.001" name="inspected_qty" id="qc-inspected" required></div>
                <div class="siwms-field"><label class="siwms-label">Accepted Quantity *</label><input class="dash-input" type="number" step="0.001" min="0" name="accepted_qty" id="qc-accepted" required></div>
                <div class="siwms-field"><label class="siwms-label">Damaged Quantity</label><input class="dash-input" type="number" step="0.001" min="0" name="damaged_qty" id="qc-damaged" value="0"></div>
                <div class="siwms-field"><label class="siwms-label">Quarantined Quantity</label><input class="dash-input" type="number" step="0.001" min="0" name="quarantined_qty" id="qc-quarantined" value="0"></div>
                <div class="siwms-field"><label class="siwms-label">Inspection Evidence (JPG/PNG/PDF)</label><input class="dash-input" type="file" name="evidence_file" accept="image/jpeg,image/png,application/pdf"></div>
                <div class="siwms-field"><label class="siwms-label">Rejection / Hold Reason</label><input class="dash-input" name="rejection_reason" id="qc-reason" placeholder="Required when Damaged or Quarantined > 0"></div>
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Inspection Notes</label><textarea class="dash-textarea" name="notes" id="qc-notes"></textarea></div>
            </div>
            <div class="flex items-center justify-between mt-3">
                <span class="text-sm dash-tabular" id="qc-reconcile-status">Reconciliation: Ready</span>
                <button type="submit" class="dash-btn dash-btn--primary">Submit Inspection Result</button>
            </div>
        </form>
    </div>
</section>

<section class="dash-table-card">
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Inspection History</h2><span class="bui-tray-sub">Completed inspections and put-away release status</span></div>
    </div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Ref</th><th>GRN</th><th>Product</th><th class="is-right">Inspected</th><th class="is-right">Accepted</th><th class="is-right">Damaged</th><th class="is-right">Quarantined</th><th>Inspector</th><th>Status</th></tr></thead>
            <tbody id="qc-history-tbody"><tr><td colspan="9" class="text-center text-muted">Loading inspections...</td></tr></tbody>
        </table>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", () => {
    let pending = [];

    function updateReconcile() {
        const i = Number(document.getElementById("qc-inspected").value || 0);
        const a = Number(document.getElementById("qc-accepted").value || 0);
        const d = Number(document.getElementById("qc-damaged").value || 0);
        const q = Number(document.getElementById("qc-quarantined").value || 0);
        const sum = a + d + q;
        const ok = i > 0 && Math.abs(sum - i) < 0.001;
        const el = document.getElementById("qc-reconcile-status");
        el.textContent = `Sum (${SiwmsApp.formatQty(sum)}) vs Inspected (${SiwmsApp.formatQty(i)}) — ${ok ? "Balanced" : "Must match"}`;
        el.className = "text-sm dash-tabular font-semibold " + (ok ? "text-success" : "text-error");
    }

    async function load() {
        try {
            const res = await SiwmsApp.api("api/quality-control/index.php");
            pending = res.data.pending_items;
            const itemSel = document.getElementById("qc-item");
            itemSel.innerHTML = pending.length
                ? pending.map((p) => `<option value="${p.grn_item_id}">${SiwmsApp.escapeHtml(p.grn_number + " · " + p.sku + " — " + p.product_name + " (Uninspected: " + SiwmsApp.formatQty(p.remaining_qty) + " at " + p.rec_location + ")")}</option>`).join("")
                : '<option value="">All received goods have been inspected</option>';

            document.getElementById("qc-loc").innerHTML = res.data.qc_locations.map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code + " — " + l.zone_name)}</option>`).join("");
            syncSelectedQty();

            document.getElementById("qc-history-tbody").innerHTML = res.data.history.length ? res.data.history.map((h) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(h.inspection_ref)}</td>
                    <td class="dash-tabular">${SiwmsApp.escapeHtml(h.grn_number)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(h.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(h.sku)}</div></td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(h.inspected_qty)}</td>
                    <td class="is-right dash-tabular text-success font-semibold">${SiwmsApp.formatQty(h.accepted_qty)}</td>
                    <td class="is-right dash-tabular text-warn">${SiwmsApp.formatQty(h.damaged_qty)}</td>
                    <td class="is-right dash-tabular text-error">${SiwmsApp.formatQty(h.quarantined_qty)}</td>
                    <td>${SiwmsApp.escapeHtml(h.inspector_name)}</td>
                    <td>${SiwmsApp.statusBadge(h.status)}</td>
                </tr>
            `).join("") : '<tr><td colspan="9" class="text-center text-muted">No inspection records yet.</td></tr>';
        } catch (err) {
            SiwmsApp.notify("error", "QC error", err.message);
        }
    }

    function syncSelectedQty() {
        const id = Number(document.getElementById("qc-item").value || 0);
        const it = pending.find((p) => Number(p.grn_item_id) === id);
        const rem = it ? Number(it.remaining_qty) : 0;
        document.getElementById("qc-inspected").value = rem;
        document.getElementById("qc-accepted").value = rem;
        document.getElementById("qc-damaged").value = 0;
        document.getElementById("qc-quarantined").value = 0;
        updateReconcile();
    }

    document.getElementById("qc-item").addEventListener("change", syncSelectedQty);
    ["qc-inspected", "qc-accepted", "qc-damaged", "qc-quarantined"].forEach((id) => {
        document.getElementById(id).addEventListener("input", updateReconcile);
    });

    document.getElementById("qc-form").addEventListener("submit", async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            const res = await SiwmsApp.api("api/quality-control/index.php", { method: "POST", body: fd });
            SiwmsApp.notify("success", "Inspection recorded", res.message);
            e.target.reset();
            load();
        } catch (err) {
            SiwmsApp.notify("error", "Inspection error", err.message);
        }
    });

    load();
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
