/**
 * Meridian SIWMS - Inventory, Stock Transfers & Ledger Controller
 */

(function () {
    "use strict";

    let initialized = false;

    async function load() {
        const qs = new URLSearchParams();
        const search = document.getElementById("inv-search")?.value.trim() || "";
        const z = document.getElementById("inv-zone-filter")?.value || "";
        const c = document.getElementById("inv-cat-filter")?.value || "";
        if (search) qs.set("search", search);
        if (z) qs.set("zone_id", z);
        if (c) qs.set("category_id", c);

        try {
            const res = await SiwmsApp.api("api/inventory/index.php?" + qs.toString());
            const d = res.data;

            if (!initialized) {
                initialized = true;
                document.getElementById("inv-zone-filter").innerHTML = '<option value="">All Zones</option>'
                    + d.zones.map((z) => `<option value="${z.zone_id}">${SiwmsApp.escapeHtml(z.zone_name + " (" + z.zone_code + ")")}</option>`).join("");
                document.getElementById("inv-cat-filter").innerHTML = '<option value="">All Categories</option>'
                    + d.categories.map((c) => `<option value="${c.category_id}">${SiwmsApp.escapeHtml(c.category_name)}</option>`).join("");

                const prodOpts = d.products.map((p) => `<option value="${p.product_id}">${SiwmsApp.escapeHtml(p.sku + " — " + p.product_name)}</option>`).join("");
                const locOpts = d.locations.map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code + " (" + l.zone_name + " · Used " + SiwmsApp.formatQty(l.current_utilisation) + "/" + SiwmsApp.formatQty(l.storage_capacity) + ")")}</option>`).join("");

                ["tf-product", "af-product"].forEach((id) => { const el = document.getElementById(id); if (el) el.innerHTML = prodOpts; });
                ["tf-source", "tf-dest", "af-loc"].forEach((id) => { const el = document.getElementById(id); if (el) el.innerHTML = locOpts; });
            }

            document.getElementById("inv-balances-tbody").innerHTML = d.balances.length ? d.balances.map((b) => `
                <tr>
                    <td><strong>${SiwmsApp.escapeHtml(b.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(b.sku)} &middot; ${SiwmsApp.escapeHtml(b.category_name)}</div></td>
                    <td><div class="font-semibold dash-tabular">${SiwmsApp.escapeHtml(b.location_code)}</div><div class="text-xs text-muted">${SiwmsApp.escapeHtml(b.zone_name)}</div></td>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(b.batch_number || "—")}</td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(b.quantity_on_hand)} ${SiwmsApp.escapeHtml(b.uom_code)}</td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(b.reserved_qty)}</td>
                    <td class="is-right dash-tabular text-success font-semibold">${SiwmsApp.formatQty(b.available_qty)}</td>
                    <td class="is-right dash-tabular text-error">${SiwmsApp.formatQty(b.damaged_qty)} / ${SiwmsApp.formatQty(b.quarantined_qty)}</td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatNgn(b.inventory_value_ngn)}</td>
                    <td>${SiwmsApp.statusBadge(b.stock_status)}</td>
                </tr>
            `).join("") : '<tr><td colspan="9" class="text-center text-muted">No stock balances match your filters.</td></tr>';

            document.getElementById("inv-transfers-tbody").innerHTML = d.transfers.length ? d.transfers.map((t) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(t.transfer_ref)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(t.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(t.sku)}</div></td>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(t.source_code)} &rarr; <strong>${SiwmsApp.escapeHtml(t.dest_code)}</strong></td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(t.quantity)}</td>
                    <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(t.reason)}</td>
                    <td>${SiwmsApp.escapeHtml(t.performed_by_name)}</td>
                    <td class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml((t.transferred_at || "").slice(0, 16))}</td>
                </tr>
            `).join("") : '<tr><td colspan="7" class="text-center text-muted">No stock transfers recorded.</td></tr>';

            document.getElementById("inv-ledger-tbody").innerHTML = d.transactions.map((t) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(t.transaction_ref)}</td>
                    <td>${SiwmsApp.statusBadge(t.transaction_type)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(t.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(t.sku)}</div></td>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(t.source_code || "External")} &rarr; ${SiwmsApp.escapeHtml(t.dest_code || "External")}</td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(t.quantity)}</td>
                    <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(t.reason || "")}</td>
                    <td>${SiwmsApp.escapeHtml(t.performed_by_name)}</td>
                    <td class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml((t.occurred_at || "").slice(0, 16))}</td>
                </tr>
            `).join("");

            document.getElementById("inv-reorder-tbody").innerHTML = d.reorder_monitor.length ? d.reorder_monitor.map((r) => `
                <tr>
                    <td><strong>${SiwmsApp.escapeHtml(r.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(r.sku)}</div></td>
                    <td class="is-right dash-tabular font-semibold ${Number(r.available_qty) <= 0 ? "text-error" : "text-warn"}">${SiwmsApp.formatQty(r.available_qty)}</td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(r.reorder_level)}</td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(r.reorder_quantity)}</td>
                </tr>
            `).join("") : '<tr><td colspan="4" class="text-center text-muted">All products are healthy above reorder levels.</td></tr>';

            document.getElementById("inv-expiry-tbody").innerHTML = d.expiring_batches.length ? d.expiring_batches.map((b) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(b.batch_number)}</td>
                    <td>${SiwmsApp.escapeHtml(b.product_name)}</td>
                    <td class="dash-tabular">${SiwmsApp.escapeHtml(b.expiry_date)}</td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(b.on_hand)}</td>
                </tr>
            `).join("") : '<tr><td colspan="4" class="text-center text-muted">No expiry-tracked batches found.</td></tr>';
        } catch (err) {
            SiwmsApp.notify("error", "Inventory error", err.message);
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        load();
        ["inv-search", "inv-zone-filter", "inv-cat-filter"].forEach((id) => {
            document.getElementById(id)?.addEventListener("input", load);
            document.getElementById(id)?.addEventListener("change", load);
        });
        document.getElementById("inv-reset")?.addEventListener("click", () => {
            document.getElementById("inv-search").value = "";
            document.getElementById("inv-zone-filter").value = "";
            document.getElementById("inv-cat-filter").value = "";
            load();
        });

        document.getElementById("transfer-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(e.target).entries());
            body.action = "transfer";
            try {
                const res = await SiwmsApp.api("api/inventory/index.php", { method: "POST", body });
                SiwmsApp.notify("success", "Transfer completed", res.message);
                SiwmsApp.closeModal("transfer-modal");
                e.target.reset();
                load();
            } catch (err) {
                SiwmsApp.notify("error", "Transfer blocked", err.message);
            }
        });

        document.getElementById("adjust-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(e.target).entries());
            body.action = "adjust";
            try {
                const res = await SiwmsApp.api("api/inventory/index.php", { method: "POST", body });
                SiwmsApp.notify("success", "Adjustment applied", res.message);
                SiwmsApp.closeModal("adjust-modal");
                e.target.reset();
                load();
            } catch (err) {
                SiwmsApp.notify("error", "Adjustment rejected", err.message);
            }
        });
    });
})();
