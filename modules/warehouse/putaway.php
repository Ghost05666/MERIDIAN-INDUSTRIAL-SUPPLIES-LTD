<?php
/**
 * Meridian SIWMS - Put-away Management Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requirePermission('putaway.execute');

$pageTitle = 'Put-away Management';
$pageSubtitle = 'Move QC-accepted stock into compatible storage bins with automated location recommendation and capacity validation.';
$activeNav = 'putaway';

require __DIR__ . '/../../includes/navbar.php';
?>

<section class="bui-tray">
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Accepted Goods Awaiting Put-away</h2><span class="bui-tray-sub">Only QC-accepted goods appear here; damaged and quarantined stock are excluded</span></div>
    </div>
    <div class="bui-inner-card">
        <div class="dash-table-scroll">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Inspection Ref</th>
                        <th>Product</th>
                        <th>Preferred Zone</th>
                        <th class="is-right">Awaiting Qty</th>
                        <th>Recommended / Target Bin</th>
                        <th>Put-away Qty</th>
                        <th class="is-right">Action</th>
                    </tr>
                </thead>
                <tbody id="putaway-queue-tbody"><tr><td colspan="7" class="text-center text-muted">Loading put-away queue...</td></tr></tbody>
            </table>
        </div>
    </div>
</section>

<section class="dash-table-card">
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Recent Put-away Movements</h2><span class="bui-tray-sub">Traceable bin confirmations from the inventory ledger</span></div>
    </div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Ref</th><th>Product</th><th>Source &rarr; Destination</th><th>Zone</th><th class="is-right">Qty</th><th>Operator</th><th>Timestamp</th></tr></thead>
            <tbody id="putaway-history-tbody"><tr><td colspan="7" class="text-center text-muted">Loading put-away history...</td></tr></tbody>
        </table>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", () => {
    let locations = [];

    async function load() {
        try {
            const res = await SiwmsApp.api("api/warehouse/putaway.php");
            locations = res.data.storage_locations;
            const queue = res.data.queue;

            const qBody = document.getElementById("putaway-queue-tbody");
            qBody.innerHTML = queue.length ? queue.map((q) => {
                const locOpts = locations.map((l) => {
                    const sel = Number(l.location_id) === Number(q.recommended_location_id) ? "selected" : "";
                    return `<option value="${l.location_id}" ${sel}>${SiwmsApp.escapeHtml(l.location_code + " (" + l.zone_name + " · Free: " + SiwmsApp.formatQty(l.free_capacity) + ")")}</option>`;
                }).join("");
                return `
                    <tr data-insp-item="${q.inspection_item_id}">
                        <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(q.inspection_ref)}<div class="text-xs text-muted">${SiwmsApp.escapeHtml(q.source_location_code)}</div></td>
                        <td><strong>${SiwmsApp.escapeHtml(q.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(q.sku)}</div></td>
                        <td>${SiwmsApp.escapeHtml(q.preferred_zone_name || "Any Storage")}</td>
                        <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(q.awaiting_qty)} ${SiwmsApp.escapeHtml(q.uom_code)}</td>
                        <td><select class="dash-select pw-dest">${locOpts}</select></td>
                        <td><input class="dash-input pw-qty" type="number" step="0.001" min="0.001" max="${q.awaiting_qty}" value="${q.awaiting_qty}" style="width:110px"></td>
                        <td class="is-right"><button type="button" class="dash-btn dash-btn--primary dash-btn--sm pw-confirm">Confirm Put-away</button></td>
                    </tr>
                `;
            }).join("") : '<tr><td colspan="7" class="text-center text-muted">No accepted QC items awaiting put-away.</td></tr>';

            document.getElementById("putaway-history-tbody").innerHTML = res.data.history.length ? res.data.history.map((h) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(h.transaction_ref)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(h.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(h.sku)}</div></td>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(h.source_code || "QC")} &rarr; <strong>${SiwmsApp.escapeHtml(h.dest_code || "")}</strong></td>
                    <td>${SiwmsApp.escapeHtml(h.dest_zone || "")}</td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(h.quantity)}</td>
                    <td>${SiwmsApp.escapeHtml(h.operator_name)}</td>
                    <td class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml((h.occurred_at || "").slice(0, 16))}</td>
                </tr>
            `).join("") : '<tr><td colspan="7" class="text-center text-muted">No put-away movements yet.</td></tr>';
        } catch (err) {
            SiwmsApp.notify("error", "Put-away error", err.message);
        }
    }

    document.addEventListener("click", async (e) => {
        const btn = e.target.closest(".pw-confirm");
        if (!btn) return;
        const tr = btn.closest("tr");
        try {
            const res = await SiwmsApp.api("api/warehouse/putaway.php", {
                method: "POST",
                body: {
                    inspection_item_id: Number(tr.getAttribute("data-insp-item")),
                    destination_location_id: Number(tr.querySelector(".pw-dest").value),
                    quantity: Number(tr.querySelector(".pw-qty").value),
                },
            });
            SiwmsApp.notify("success", "Put-away confirmed", res.message);
            load();
        } catch (err) {
            SiwmsApp.notify("error", "Put-away blocked", err.message);
        }
    });

    load();
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
