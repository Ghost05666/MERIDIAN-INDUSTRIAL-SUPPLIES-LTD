/**
 * Meridian SIWMS - Production Planning, BOMs & MRP Controller
 */

(function () {
    "use strict";

    let state = { boms: [], production_orders: [], mrp: [], products: [], locations: [], uoms: [] };
    const canManage = document.querySelector("[data-can-manage]")?.getAttribute("data-can-manage") === "1";

    async function load() {
        try {
            const res = await SiwmsApp.api("api/production/index.php");
            state = res.data;

            const srcLocOpts = state.locations
                .filter((l) => ["RAW", "COMP", "PROD"].includes(l.zone_code))
                .map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code + " (" + l.zone_code + ")")}</option>`).join("");

            document.getElementById("tab-orders").innerHTML = state.production_orders.map((po) => `
                <article class="bui-tray">
                    <div class="bui-tray-head">
                        <div>
                            <h2 class="bui-tray-title">${SiwmsApp.escapeHtml(po.order_number)} &mdash; ${SiwmsApp.escapeHtml(po.product_name)}</h2>
                            <span class="bui-tray-sub dash-tabular">BOM: ${SiwmsApp.escapeHtml(po.bom_code)} v${SiwmsApp.escapeHtml(po.bom_version)} &middot; Planned: ${SiwmsApp.formatQty(po.planned_qty)} &middot; Completed: ${SiwmsApp.formatQty(po.completed_qty)} &middot; Priority: ${SiwmsApp.escapeHtml(po.priority)}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            ${SiwmsApp.statusBadge(po.status)}
                            ${canManage && !["Completed", "Cancelled"].includes(po.status)
                                ? `<button type="button" class="dash-btn dash-btn--primary dash-btn--sm" data-complete-po="${po.production_order_id}" data-planned="${po.planned_qty}">Complete Production</button>`
                                : ""}
                        </div>
                    </div>
                    <div class="bui-inner-card">
                        <div class="dash-table-scroll">
                            <table class="dash-table">
                                <thead><tr><th>Component</th><th class="is-right">Planned</th><th class="is-right">Issued</th><th class="is-right">Wastage</th><th>Issue From Bin</th><th>Issue / Waste Qty</th><th class="is-right">Action</th></tr></thead>
                                <tbody>
                                    ${(po.materials || []).map((m) => {
                                        const rem = Math.max(0, Number(m.planned_qty) - Number(m.issued_qty));
                                        return `
                                            <tr data-pm-id="${m.production_material_id}">
                                                <td><strong>${SiwmsApp.escapeHtml(m.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(m.sku)}</div></td>
                                                <td class="is-right dash-tabular">${SiwmsApp.formatQty(m.planned_qty)} ${SiwmsApp.escapeHtml(m.uom_code)}</td>
                                                <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(m.issued_qty)}</td>
                                                <td class="is-right dash-tabular text-warn">${SiwmsApp.formatQty(m.wastage_qty)}</td>
                                                <td>${rem > 0 && canManage && po.status !== "Completed" ? `<select class="dash-select pm-loc" style="height:36px">${srcLocOpts}</select>` : `<span class="text-xs text-muted">${SiwmsApp.escapeHtml(m.source_code || "Issued")}</span>`}</td>
                                                <td>${rem > 0 && canManage && po.status !== "Completed" ? `<div class="flex gap-2"><input class="dash-input pm-qty" type="number" step="0.001" value="${rem}" style="height:36px;width:85px"><input class="dash-input pm-waste" type="number" step="0.001" value="0" placeholder="Waste" style="height:36px;width:72px"></div>` : "—"}</td>
                                                <td class="is-right">${rem > 0 && canManage && po.status !== "Completed" ? `<button type="button" class="dash-btn dash-btn--sm btn-issue-mat">Issue</button>` : SiwmsApp.statusBadge("Completed")}</td>
                                            </tr>
                                        `;
                                    }).join("")}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </article>
            `).join("");

            document.getElementById("mrp-tbody").innerHTML = state.mrp.length ? state.mrp.map((r) => `
                <tr>
                    <td><strong>${SiwmsApp.escapeHtml(r.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(r.sku)}</div></td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(r.gross_requirement)} ${SiwmsApp.escapeHtml(r.uom_code)}</td>
                    <td class="is-right dash-tabular text-success">${SiwmsApp.formatQty(r.available_stock)}</td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(r.reserved_stock)}</td>
                    <td class="is-right dash-tabular">${SiwmsApp.formatQty(r.scheduled_receipts)}</td>
                    <td class="is-right dash-tabular font-semibold ${Number(r.net_requirement) > 0 ? "text-warn" : ""}">${SiwmsApp.formatQty(r.net_requirement)}</td>
                    <td class="is-right dash-tabular font-semibold ${Number(r.shortage_after_po) > 0 ? "text-error" : "text-success"}">${SiwmsApp.formatQty(r.shortage_after_po)}</td>
                    <td>${Number(r.shortage_after_po) > 0 ? SiwmsApp.statusBadge("Out of Stock") : (Number(r.net_requirement) > 0 ? SiwmsApp.statusBadge("Low Stock") : SiwmsApp.statusBadge("Available"))}</td>
                </tr>
            `).join("") : '<tr><td colspan="8" class="text-center text-muted">No open production material requirements.</td></tr>';

            document.getElementById("boms-tbody").innerHTML = state.boms.map((b) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(b.bom_code)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(b.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(b.sku)}</div></td>
                    <td class="dash-tabular">v${SiwmsApp.escapeHtml(b.version)}</td>
                    <td class="text-xs text-secondary">${(b.items || []).map((i) => `${SiwmsApp.escapeHtml(i.sku)} × ${SiwmsApp.formatQty(i.required_qty)} ${SiwmsApp.escapeHtml(i.uom_code)}`).join(", ")}</td>
                    <td>${SiwmsApp.statusBadge(b.status)}</td>
                </tr>
            `).join("");
        } catch (err) {
            SiwmsApp.notify("error", "Production error", err.message);
        }
    }

    function addBomLine() {
        const opts = state.products.map((p) => `<option value="${p.product_id}" data-uom="${p.uom_id}">${SiwmsApp.escapeHtml(p.sku + " — " + p.product_name)}</option>`).join("");
        const row = document.createElement("div");
        row.className = "siwms-form-grid siwms-form-grid--3 bom-line-row";
        row.innerHTML = `
            <select class="dash-select bl-comp">${opts}</select>
            <input class="dash-input bl-qty" type="number" step="0.001" min="0.001" value="1" placeholder="Required Qty">
            <div class="flex gap-2">
                <input class="dash-input bl-scrap" type="number" step="0.1" min="0" value="0" placeholder="Scrap %">
                <button type="button" class="dash-btn dash-btn--danger bl-rem">&times;</button>
            </div>
        `;
        row.querySelector(".bl-rem").addEventListener("click", () => row.remove());
        document.getElementById("bom-lines").appendChild(row);
    }

    document.addEventListener("DOMContentLoaded", () => {
        load();

        document.getElementById("btn-new-bom")?.addEventListener("click", () => {
            document.getElementById("bf-fg").innerHTML = state.products.map((p) => `<option value="${p.product_id}">${SiwmsApp.escapeHtml(p.sku + " — " + p.product_name)}</option>`).join("");
            document.getElementById("bom-lines").innerHTML = "";
            addBomLine();
            SiwmsApp.openModal("bom-modal");
        });
        document.getElementById("btn-add-bom-line")?.addEventListener("click", addBomLine);

        document.getElementById("btn-new-prod")?.addEventListener("click", () => {
            document.getElementById("prf-bom").innerHTML = state.boms.map((b) => `<option value="${b.bom_id}">${SiwmsApp.escapeHtml(b.bom_code + " — " + b.product_name + " (v" + b.version + ")")}</option>`).join("");
            SiwmsApp.openModal("prod-order-modal");
        });

        document.getElementById("bom-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const items = Array.from(document.querySelectorAll(".bom-line-row")).map((r) => {
                const sel = r.querySelector(".bl-comp");
                return {
                    component_product_id: Number(sel.value),
                    uom_id: Number(sel.selectedOptions[0]?.getAttribute("data-uom") || 1),
                    required_qty: Number(r.querySelector(".bl-qty").value),
                    scrap_factor_pct: Number(r.querySelector(".bl-scrap").value || 0),
                };
            });
            try {
                const res = await SiwmsApp.api("api/production/index.php", {
                    method: "POST",
                    body: { action: "create_bom", finished_product_id: Number(document.getElementById("bf-fg").value), version: document.getElementById("bf-version").value, items },
                });
                SiwmsApp.notify("success", "BOM created", res.message);
                SiwmsApp.closeModal("bom-modal");
                load();
            } catch (err) { SiwmsApp.notify("error", "BOM error", err.message); }
        });

        document.getElementById("prod-order-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(e.target).entries());
            body.action = "create_order";
            try {
                const res = await SiwmsApp.api("api/production/index.php", { method: "POST", body });
                SiwmsApp.notify("success", "Order created", res.message);
                SiwmsApp.closeModal("prod-order-modal");
                load();
            } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
        });

        document.getElementById("complete-prod-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(e.target).entries());
            body.action = "complete_production";
            try {
                const res = await SiwmsApp.api("api/production/index.php", { method: "POST", body });
                SiwmsApp.notify("success", "Production completed", res.message);
                SiwmsApp.closeModal("complete-prod-modal");
                load();
            } catch (err) { SiwmsApp.notify("error", "Completion failed", err.message); }
        });

        document.addEventListener("click", async (e) => {
            const issueBtn = e.target.closest(".btn-issue-mat");
            if (issueBtn) {
                const tr = issueBtn.closest("tr");
                try {
                    const res = await SiwmsApp.api("api/production/index.php", {
                        method: "POST",
                        body: {
                            action: "issue_material",
                            production_material_id: Number(tr.getAttribute("data-pm-id")),
                            source_location_id: Number(tr.querySelector(".pm-loc").value),
                            issued_qty: Number(tr.querySelector(".pm-qty").value),
                            wastage_qty: Number(tr.querySelector(".pm-waste").value || 0),
                        },
                    });
                    SiwmsApp.notify("success", "Material issued", res.message);
                    load();
                } catch (err) { SiwmsApp.notify("error", "Issuance failed", err.message); }
                return;
            }

            const compBtn = e.target.closest("[data-complete-po]");
            if (compBtn) {
                document.getElementById("cpf-id").value = compBtn.getAttribute("data-complete-po");
                document.getElementById("cpf-acc").value = compBtn.getAttribute("data-planned");
                document.getElementById("cpf-loc").innerHTML = state.locations
                    .filter((l) => l.zone_code === "FG")
                    .map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code + " (Free: " + SiwmsApp.formatQty(l.free_capacity) + ")")}</option>`).join("");
                SiwmsApp.openModal("complete-prod-modal");
            }
        });
    });
})();
