/**
 * Meridian SIWMS - Goods Receiving Controller
 */

(function () {
    "use strict";

    let state = { approved_pos: [], receiving_locations: [], goods_receipts: [] };

    async function load() {
        try {
            const res = await SiwmsApp.api("api/receiving/index.php");
            state = res.data;

            const poSel = document.getElementById("grn-po");
            poSel.innerHTML = state.approved_pos.length
                ? state.approved_pos.map((p) => `<option value="${p.po_id}">${SiwmsApp.escapeHtml(p.po_number + " — " + p.supplier_name + " (" + p.status + ")")}</option>`).join("")
                : '<option value="">No approved POs awaiting delivery</option>';

            const locSel = document.getElementById("grn-loc");
            locSel.innerHTML = state.receiving_locations.map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code + " (" + l.zone_name + " — Free: " + SiwmsApp.formatQty(l.storage_capacity - l.current_utilisation) + ")")}</option>`).join("");

            renderPoLines();
            renderHistory();
        } catch (err) {
            SiwmsApp.notify("error", "Receiving error", err.message);
        }
    }

    function renderPoLines() {
        const poId = Number(document.getElementById("grn-po").value || 0);
        const po = state.approved_pos.find((p) => Number(p.po_id) === poId);
        const tbody = document.getElementById("grn-lines-tbody");
        if (!po || !po.items.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No remaining items to receive for this Purchase Order.</td></tr>';
            return;
        }
        tbody.innerHTML = po.items.map((it) => `
            <tr data-po-item="${it.po_item_id}">
                <td><strong>${SiwmsApp.escapeHtml(it.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(it.sku)}</div></td>
                <td class="is-right dash-tabular">${SiwmsApp.formatQty(it.ordered_qty)}</td>
                <td class="is-right dash-tabular">${SiwmsApp.formatQty(it.received_qty)}</td>
                <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(it.remaining_qty)}</td>
                <td><input class="dash-input grn-qty" type="number" step="0.001" min="0" max="${it.remaining_qty}" value="${it.remaining_qty}"></td>
                <td><input class="dash-input grn-batch" placeholder="BTH-${new Date().getFullYear()}-01"></td>
                <td><input class="dash-input grn-expiry" type="date"></td>
            </tr>
        `).join("");
    }

    function renderHistory() {
        const tbody = document.getElementById("grn-history-tbody");
        tbody.innerHTML = state.goods_receipts.length ? state.goods_receipts.map((g) => `
            <tr>
                <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(g.grn_number)}</td>
                <td class="dash-tabular">${SiwmsApp.escapeHtml(g.po_number)}</td>
                <td>${SiwmsApp.escapeHtml(g.supplier_name)}</td>
                <td class="dash-tabular">${SiwmsApp.escapeHtml(g.location_code)}</td>
                <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(g.delivery_reference)}<div class="text-muted">${SiwmsApp.escapeHtml(g.delivery_date)}</div></td>
                <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(g.total_delivered)}</td>
                <td>${SiwmsApp.statusBadge(g.status)}</td>
                <td>${SiwmsApp.escapeHtml(g.received_by_name)}</td>
            </tr>
        `).join("") : '<tr><td colspan="8" class="text-center text-muted">No goods receipts recorded yet.</td></tr>';
    }

    document.addEventListener("DOMContentLoaded", () => {
        load();
        document.getElementById("grn-po")?.addEventListener("change", renderPoLines);
        document.getElementById("grn-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const items = Array.from(document.querySelectorAll("#grn-lines-tbody tr[data-po-item]")).map((tr) => ({
                po_item_id: Number(tr.getAttribute("data-po-item")),
                delivered_qty: Number(tr.querySelector(".grn-qty").value || 0),
                batch_number: tr.querySelector(".grn-batch").value.trim(),
                expiry_date: tr.querySelector(".grn-expiry").value,
            })).filter((i) => i.delivered_qty > 0);

            try {
                const res = await SiwmsApp.api("api/receiving/index.php", {
                    method: "POST",
                    body: {
                        po_id: Number(document.getElementById("grn-po").value),
                        receiving_location_id: Number(document.getElementById("grn-loc").value),
                        delivery_date: document.getElementById("grn-date").value,
                        delivery_reference: document.getElementById("grn-ref").value.trim(),
                        discrepancy_notes: document.getElementById("grn-notes").value.trim(),
                        items,
                    },
                });
                SiwmsApp.notify("success", "GRN Generated", res.message);
                document.getElementById("grn-ref").value = "";
                document.getElementById("grn-notes").value = "";
                load();
            } catch (err) {
                SiwmsApp.notify("error", "Receiving failed", err.message);
            }
        });
    });
})();
