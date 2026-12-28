/**
 * Meridian SIWMS - Procurement & Suppliers Controller
 */

(function () {
    "use strict";

    let state = { suppliers: [], purchase_orders: [], products: [] };
    const cfg = document.querySelector("[data-can-manage]");
    const canManage = cfg?.getAttribute("data-can-manage") === "1";
    const canApprove = cfg?.getAttribute("data-can-approve") === "1";

    async function load() {
        try {
            const res = await SiwmsApp.api("api/procurement/index.php");
            state = res.data;
            renderPOs();
            renderSuppliers();
        } catch (err) {
            SiwmsApp.notify("error", "Procurement error", err.message);
        }
    }

    function renderPOs() {
        const tbody = document.getElementById("po-tbody");
        if (!tbody) return;
        tbody.innerHTML = state.purchase_orders.length ? state.purchase_orders.map((po) => {
            const itemsSummary = (po.items || []).map((i) => `${i.sku} (${SiwmsApp.formatQty(i.received_qty)}/${SiwmsApp.formatQty(i.ordered_qty)})`).join(", ");
            let actions = "";
            if (po.status === "Draft" && canManage) {
                actions += `<button type="button" class="dash-btn dash-btn--sm" data-po-status="Pending Approval" data-po-id="${po.po_id}">Submit</button>`;
            }
            if ((po.status === "Draft" || po.status === "Pending Approval") && canApprove) {
                actions += `<button type="button" class="dash-btn dash-btn--sm dash-btn--primary" data-po-status="Approved" data-po-id="${po.po_id}">Approve</button>`;
            }
            if (po.status === "Fully Received" && canApprove) {
                actions += `<button type="button" class="dash-btn dash-btn--sm" data-po-status="Closed" data-po-id="${po.po_id}">Close</button>`;
            }
            if (!["Closed", "Cancelled", "Fully Received"].includes(po.status) && canApprove) {
                actions += `<button type="button" class="dash-btn dash-btn--sm dash-btn--danger" data-po-status="Cancelled" data-po-id="${po.po_id}">Cancel</button>`;
            }
            return `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(po.po_number)}</td>
                    <td>${SiwmsApp.escapeHtml(po.supplier_name)}</td>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(po.order_date)}<br><span class="text-muted">Due: ${SiwmsApp.escapeHtml(po.expected_delivery_date || "—")}</span></td>
                    <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(itemsSummary || po.item_count + " lines")}</td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatNgn(po.total_cost)}</td>
                    <td>${SiwmsApp.statusBadge(po.status)}</td>
                    <td class="is-right"><div class="inline-flex gap-2">${actions || "—"}</div></td>
                </tr>
            `;
        }).join("") : '<tr><td colspan="7" class="text-center text-muted">No purchase orders found.</td></tr>';
    }

    function renderSuppliers() {
        const tbody = document.getElementById("sup-tbody");
        if (!tbody) return;
        tbody.innerHTML = state.suppliers.map((s) => `
            <tr>
                <td><strong>${SiwmsApp.escapeHtml(s.supplier_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(s.supplier_code)}</div></td>
                <td><div>${SiwmsApp.escapeHtml(s.contact_person)}</div><div class="text-xs text-muted">${SiwmsApp.escapeHtml(s.email)} &middot; ${SiwmsApp.escapeHtml(s.phone)}</div></td>
                <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(s.products_supplied || "—")}</td>
                <td class="dash-tabular">${s.lead_time_days} days</td>
                <td>${SiwmsApp.escapeHtml(s.payment_terms)}</td>
                <td>${SiwmsApp.statusBadge(s.status)}</td>
                <td class="is-right">${canManage ? `<button type="button" class="dash-btn dash-btn--sm" data-edit-sup="${s.supplier_id}">Edit</button>` : "—"}</td>
            </tr>
        `).join("");
    }

    function addPoLine() {
        const box = document.getElementById("po-lines-container");
        const opts = state.products.map((p) => `<option value="${p.product_id}" data-cost="${p.standard_unit_cost}">${SiwmsApp.escapeHtml(p.sku + " — " + p.product_name)}</option>`).join("");
        const row = document.createElement("div");
        row.className = "siwms-form-grid siwms-form-grid--3 po-line-row";
        row.innerHTML = `
            <select class="dash-select po-prod">${opts}</select>
            <input class="dash-input po-qty" type="number" step="0.001" min="0.001" value="10" placeholder="Quantity">
            <div class="flex gap-2">
                <input class="dash-input po-price" type="number" step="0.01" min="0" value="${state.products[0]?.standard_unit_cost || 0}" placeholder="Unit Price (NGN)">
                <button type="button" class="dash-btn dash-btn--danger po-remove">&times;</button>
            </div>
        `;
        row.querySelector(".po-prod").addEventListener("change", (e) => {
            const cost = e.target.selectedOptions[0]?.getAttribute("data-cost") || 0;
            row.querySelector(".po-price").value = cost;
            recalcTotals();
        });
        row.querySelectorAll("input").forEach((inp) => inp.addEventListener("input", recalcTotals));
        row.querySelector(".po-remove").addEventListener("click", () => { row.remove(); recalcTotals(); });
        box.appendChild(row);
        recalcTotals();
    }

    function recalcTotals() {
        let sub = 0;
        document.querySelectorAll(".po-line-row").forEach((r) => {
            const q = Number(r.querySelector(".po-qty")?.value || 0);
            const p = Number(r.querySelector(".po-price")?.value || 0);
            sub += q * p;
        });
        const vat = sub * 0.075;
        document.getElementById("pof-subtotal").textContent = SiwmsApp.formatNgn(sub);
        document.getElementById("pof-vat").textContent = SiwmsApp.formatNgn(vat);
        document.getElementById("pof-total").textContent = SiwmsApp.formatNgn(sub + vat);
    }

    document.addEventListener("DOMContentLoaded", () => {
        load();

        document.getElementById("btn-new-supplier")?.addEventListener("click", () => {
            document.getElementById("supplier-form").reset();
            document.getElementById("sf-id").value = 0;
            document.getElementById("sup-modal-title").textContent = "Add Supplier";
            SiwmsApp.openModal("supplier-modal");
        });

        document.getElementById("btn-new-po")?.addEventListener("click", () => {
            document.getElementById("po-form").reset();
            document.getElementById("pof-supplier").innerHTML = state.suppliers
                .filter((s) => s.status === "Active")
                .map((s) => `<option value="${s.supplier_id}">${SiwmsApp.escapeHtml(s.supplier_name)}</option>`).join("");
            const nextWeek = new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10);
            document.getElementById("pof-expected").value = nextWeek;
            document.getElementById("po-lines-container").innerHTML = "";
            addPoLine();
            SiwmsApp.openModal("po-modal");
        });

        document.getElementById("btn-add-po-line")?.addEventListener("click", addPoLine);

        document.getElementById("supplier-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(e.target).entries());
            body.action = "save_supplier";
            try {
                const res = await SiwmsApp.api("api/procurement/index.php", { method: "POST", body });
                SiwmsApp.notify("success", "Supplier saved", res.message);
                SiwmsApp.closeModal("supplier-modal");
                load();
            } catch (err) {
                SiwmsApp.notify("error", "Error", err.message);
            }
        });

        document.getElementById("po-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const items = Array.from(document.querySelectorAll(".po-line-row")).map((r) => ({
                product_id: Number(r.querySelector(".po-prod").value),
                ordered_qty: Number(r.querySelector(".po-qty").value),
                unit_price: Number(r.querySelector(".po-price").value),
            }));
            try {
                const res = await SiwmsApp.api("api/procurement/index.php", {
                    method: "POST",
                    body: {
                        action: "create_po",
                        supplier_id: Number(document.getElementById("pof-supplier").value),
                        expected_delivery_date: document.getElementById("pof-expected").value,
                        notes: document.getElementById("pof-notes").value,
                        submit_for_approval: document.getElementById("pof-submit-now").checked,
                        items,
                    },
                });
                SiwmsApp.notify("success", "PO Created", res.message);
                SiwmsApp.closeModal("po-modal");
                load();
            } catch (err) {
                SiwmsApp.notify("error", "PO Error", err.message);
            }
        });

        document.addEventListener("click", async (e) => {
            const editSup = e.target.closest("[data-edit-sup]");
            if (editSup) {
                const s = state.suppliers.find((x) => Number(x.supplier_id) === Number(editSup.getAttribute("data-edit-sup")));
                if (!s) return;
                document.getElementById("sup-modal-title").textContent = "Edit Supplier";
                document.getElementById("sf-id").value = s.supplier_id;
                document.getElementById("sf-name").value = s.supplier_name;
                document.getElementById("sf-contact").value = s.contact_person;
                document.getElementById("sf-email").value = s.email;
                document.getElementById("sf-phone").value = s.phone;
                document.getElementById("sf-lead").value = s.lead_time_days;
                document.getElementById("sf-terms").value = s.payment_terms;
                document.getElementById("sf-prods").value = s.products_supplied || "";
                document.getElementById("sf-address").value = s.address;
                document.getElementById("sf-status").value = s.status;
                SiwmsApp.openModal("supplier-modal");
                return;
            }

            const statusBtn = e.target.closest("[data-po-status]");
            if (statusBtn) {
                const nextStatus = statusBtn.getAttribute("data-po-status");
                const poId = Number(statusBtn.getAttribute("data-po-id"));
                const ok = await SiwmsApp.confirm("Update Purchase Order", `Change this purchase order status to "${nextStatus}"?`, nextStatus);
                if (!ok) return;
                try {
                    const res = await SiwmsApp.api("api/procurement/index.php", {
                        method: "POST",
                        body: { action: "update_po_status", po_id: poId, status: nextStatus },
                    });
                    SiwmsApp.notify("success", "PO Updated", res.message);
                    load();
                } catch (err) {
                    SiwmsApp.notify("error", "Update failed", err.message);
                }
            }
        });
    });
})();
