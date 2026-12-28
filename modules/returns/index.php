<?php
/**
 * Meridian SIWMS - Returns & Quarantine Management Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requirePermission('returns.manage');

$pageTitle = 'Returns & Quarantine';
$pageSubtitle = 'Register returned goods directly into restricted quarantine bays, inspect conditions, mark damaged stock, or release approved stock.';
$activeNav = 'returns';
$headerActions = '<button type="button" class="dash-btn dash-btn--primary" data-open-modal="return-modal"><i data-lucide="rotate-ccw" class="w-4 h-4"></i><span>Register Return</span></button>';

require __DIR__ . '/../../includes/navbar.php';
?>

<section class="bui-tray">
    <div class="bui-tray-head"><div><h2 class="bui-tray-title">Active Quarantine Holds</h2><span class="bui-tray-sub">Quarantined and damaged stock cannot be picked for customer or production orders</span></div></div>
    <div class="bui-inner-card">
        <div class="dash-table-scroll">
            <table class="dash-table">
                <thead><tr><th>Quarantine Ref</th><th>Source</th><th>Product</th><th>Hold Bay</th><th class="is-right">Qty</th><th>Reason</th><th>Status</th><th>Release Bin / Action</th></tr></thead>
                <tbody id="qrn-tbody"><tr><td colspan="8" class="text-center text-muted">Loading quarantine records...</td></tr></tbody>
            </table>
        </div>
    </div>
</section>

<section class="dash-table-card">
    <div class="bui-tray-head"><div><h2 class="bui-tray-title">Customer Returns History (RMA)</h2><span class="bui-tray-sub">All returned items automatically enter Returns &amp; Quarantine Area</span></div></div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Return Ref</th><th>Order</th><th>Product</th><th class="is-right">Qty</th><th>Condition</th><th>Reason</th><th>Status</th></tr></thead>
            <tbody id="ret-tbody"></tbody>
        </table>
    </div>
</section>

<div class="siwms-modal-backdrop" id="return-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Register Returned Goods</h2><button type="button" class="siwms-modal-close" data-close-modal="return-modal">&times;</button></div>
        <form id="return-form" class="siwms-form-grid">
            <div class="siwms-field"><label class="siwms-label">Dispatched Order (Optional)</label><select class="dash-select" name="order_id" id="rf-order"></select></div>
            <div class="siwms-field"><label class="siwms-label">Product *</label><select class="dash-select" name="product_id" id="rf-product" required></select></div>
            <div class="siwms-field"><label class="siwms-label">Quarantine Hold Bay *</label><select class="dash-select" name="location_id" id="rf-loc" required></select></div>
            <div class="siwms-field"><label class="siwms-label">Returned Quantity *</label><input class="dash-input" type="number" step="0.001" min="0.001" name="quantity" required></div>
            <div class="siwms-field siwms-field--full"><label class="siwms-label">Return Reason *</label><input class="dash-input" name="return_reason" required placeholder="Transit packaging damage or specification mismatch"></div>
            <div class="siwms-modal-foot siwms-field--full">
                <button type="button" class="dash-btn" data-close-modal="return-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Place in Quarantine</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    let releaseLocs = [];

    async function load() {
        try {
            const res = await SiwmsApp.api("api/returns/index.php");
            const d = res.data;
            releaseLocs = d.release_locations;

            document.getElementById("rf-order").innerHTML = '<option value="">— No linked order —</option>' + d.orders.map((o) => `<option value="${o.order_id}">${SiwmsApp.escapeHtml(o.order_number)}</option>`).join("");
            document.getElementById("rf-product").innerHTML = d.products.map((p) => `<option value="${p.product_id}">${SiwmsApp.escapeHtml(p.sku + " — " + p.product_name)}</option>`).join("");
            document.getElementById("rf-loc").innerHTML = d.ret_locations.map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code)}</option>`).join("");

            const locOpts = releaseLocs.map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code + " (" + l.zone_name + ")")}</option>`).join("");
            document.getElementById("qrn-tbody").innerHTML = d.quarantines.length ? d.quarantines.map((q) => `
                <tr data-qid="${q.quarantine_id}">
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(q.quarantine_ref)}</td>
                    <td>${SiwmsApp.escapeHtml(q.source_type)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(q.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(q.sku)}</div></td>
                    <td class="dash-tabular">${SiwmsApp.escapeHtml(q.location_code)}</td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(q.quantity)}</td>
                    <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(q.reason)}</td>
                    <td>${SiwmsApp.statusBadge(q.disposition)}</td>
                    <td>
                        ${q.disposition === "Hold" ? `
                            <div class="flex flex-wrap gap-2 items-center">
                                <select class="dash-select qrn-dest" style="height:36px;width:170px">${locOpts}</select>
                                <button type="button" class="dash-btn dash-btn--primary dash-btn--sm" data-q-action="Released">Release</button>
                                <button type="button" class="dash-btn dash-btn--danger dash-btn--sm" data-q-action="Damaged">Mark Damaged</button>
                            </div>
                        ` : `<span class="text-xs text-muted">${SiwmsApp.escapeHtml(q.dest_code || q.disposition)}</span>`}
                    </td>
                </tr>
            `).join("") : '<tr><td colspan="8" class="text-center text-muted">No quarantine records.</td></tr>';

            document.getElementById("ret-tbody").innerHTML = d.returns.length ? d.returns.map((r) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(r.return_ref)}</td>
                    <td class="dash-tabular">${SiwmsApp.escapeHtml(r.order_number || "—")}</td>
                    <td><strong>${SiwmsApp.escapeHtml(r.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(r.sku)}</div></td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(r.quantity)}</td>
                    <td>${SiwmsApp.statusBadge(r.product_condition)}</td>
                    <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(r.return_reason)}</td>
                    <td>${SiwmsApp.statusBadge(r.status)}</td>
                </tr>
            `).join("") : '<tr><td colspan="7" class="text-center text-muted">No customer returns registered.</td></tr>';
        } catch (err) {
            SiwmsApp.notify("error", "Returns error", err.message);
        }
    }

    document.getElementById("return-form").addEventListener("submit", async (e) => {
        e.preventDefault();
        const body = Object.fromEntries(new FormData(e.target).entries());
        body.action = "register_return";
        try {
            const res = await SiwmsApp.api("api/returns/index.php", { method: "POST", body });
            SiwmsApp.notify("success", "Return quarantined", res.message);
            SiwmsApp.closeModal("return-modal");
            e.target.reset();
            load();
        } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
    });

    document.addEventListener("click", async (e) => {
        const btn = e.target.closest("[data-q-action]");
        if (!btn) return;
        const tr = btn.closest("tr");
        const disposition = btn.getAttribute("data-q-action");
        const dest = tr.querySelector(".qrn-dest")?.value || 0;
        const ok = await SiwmsApp.confirm(disposition === "Released" ? "Release Stock to Available Inventory" : "Mark Stock as Damaged", "Confirm this quarantine disposition?", disposition);
        if (!ok) return;
        try {
            const res = await SiwmsApp.api("api/returns/index.php", {
                method: "POST",
                body: { action: "resolve_quarantine", quarantine_id: Number(tr.getAttribute("data-qid")), disposition, destination_location_id: Number(dest) },
            });
            SiwmsApp.notify("success", "Disposition saved", res.message);
            load();
        } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
    });

    load();
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
