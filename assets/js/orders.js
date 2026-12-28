/**
 * Meridian SIWMS - Orders, FIFO Picking, Packing & Dispatch Controller
 */

(function () {
    "use strict";

    let state = { customers: [], orders: [], picking_tasks: [], dispatches: [], products: [], packing_locations: [], dispatch_locations: [] };
    const cfg = document.querySelector("[data-can-manage]");
    const canManage = cfg?.getAttribute("data-can-manage") === "1";
    const canDispatch = cfg?.getAttribute("data-can-dispatch") === "1";

    async function load() {
        try {
            const res = await SiwmsApp.api("api/orders/index.php");
            state = res.data;

            document.getElementById("orders-tbody").innerHTML = state.orders.length ? state.orders.map((o) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(o.order_number)}</td>
                    <td>${SiwmsApp.escapeHtml(o.customer_name)}</td>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(o.order_date)}<br><span class="text-muted">Req: ${SiwmsApp.escapeHtml(o.required_date || "—")}</span></td>
                    <td class="text-xs text-secondary">${(o.items || []).map((i) => `${SiwmsApp.escapeHtml(i.sku)} × ${SiwmsApp.formatQty(i.ordered_qty)}`).join(", ")}</td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatNgn(o.total_amount)}</td>
                    <td>${SiwmsApp.statusBadge(o.status)}</td>
                    <td class="is-right">
                        ${canManage && !["Dispatched", "Delivered", "Cancelled"].includes(o.status)
                            ? `<button type="button" class="dash-btn dash-btn--sm dash-btn--danger" data-cancel-order="${o.order_id}">Cancel &amp; Release</button>`
                            : "—"}
                    </td>
                </tr>
            `).join("") : '<tr><td colspan="7" class="text-center text-muted">No customer orders yet.</td></tr>';

            document.getElementById("picking-tbody").innerHTML = state.picking_tasks.length ? state.picking_tasks.map((pt) => `
                <tr data-pick-id="${pt.picking_task_id}">
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(pt.task_ref)}</td>
                    <td class="dash-tabular">${SiwmsApp.escapeHtml(pt.order_number)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(pt.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(pt.sku)}</div></td>
                    <td><strong class="dash-tabular">${SiwmsApp.escapeHtml(pt.location_code)}</strong><div class="text-xs text-muted">${SiwmsApp.escapeHtml(pt.zone_name)}</div></td>
                    <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(pt.required_qty)}</td>
                    <td>${pt.status === "Completed" ? `<span class="dash-tabular">${SiwmsApp.formatQty(pt.picked_qty)}</span>` : `<input class="dash-input pick-qty" type="number" step="0.001" min="0.001" max="${pt.required_qty}" value="${pt.required_qty}" style="width:95px">`}</td>
                    <td>${SiwmsApp.statusBadge(pt.status)}</td>
                    <td class="is-right">${pt.status === "Pending" ? `<button type="button" class="dash-btn dash-btn--primary dash-btn--sm btn-confirm-pick">Confirm Pick</button>` : "—"}</td>
                </tr>
            `).join("") : '<tr><td colspan="8" class="text-center text-muted">No picking tasks generated.</td></tr>';

            const openOrders = state.orders.filter((o) => ["Reserved", "Picking", "Packed"].includes(o.status));
            const orderOpts = openOrders.length
                ? openOrders.map((o) => `<option value="${o.order_id}">${SiwmsApp.escapeHtml(o.order_number + " — " + o.customer_name + " (" + o.status + ")")}</option>`).join("")
                : '<option value="">No open orders</option>';
            document.getElementById("pk-order").innerHTML = orderOpts;
            document.getElementById("dp-order").innerHTML = orderOpts;
            document.getElementById("pk-loc").innerHTML = state.packing_locations.map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code)}</option>`).join("");
            document.getElementById("dp-loc").innerHTML = state.dispatch_locations.map((l) => `<option value="${l.location_id}">${SiwmsApp.escapeHtml(l.location_code)}</option>`).join("");

            document.getElementById("dispatches-tbody").innerHTML = state.dispatches.map((d) => `
                <tr>
                    <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(d.dispatch_ref)}</td>
                    <td class="dash-tabular">${SiwmsApp.escapeHtml(d.order_number)}</td>
                    <td class="text-xs"><strong>${SiwmsApp.escapeHtml(d.carrier_name)}</strong><div class="text-muted">${SiwmsApp.escapeHtml(d.waybill_number || "—")}</div></td>
                    <td class="dash-tabular">${SiwmsApp.escapeHtml(d.location_code)}</td>
                    <td>
                        <div class="flex items-center gap-2">
                            ${SiwmsApp.statusBadge(d.status)}
                            ${canDispatch && d.status === "Dispatched" ? `<button type="button" class="dash-btn dash-btn--sm" data-mark-delivered="${d.dispatch_id}">Mark Delivered</button>` : ""}
                        </div>
                    </td>
                </tr>
            `).join("");

            document.getElementById("customers-tbody").innerHTML = state.customers.map((c) => `
                <tr>
                    <td><strong>${SiwmsApp.escapeHtml(c.customer_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(c.customer_code)}</div></td>
                    <td>${SiwmsApp.escapeHtml(c.contact_person)}</td>
                    <td class="text-xs">${SiwmsApp.escapeHtml(c.email)}<br>${SiwmsApp.escapeHtml(c.phone)}</td>
                    <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(c.address)}</td>
                    <td>${SiwmsApp.statusBadge(c.status)}</td>
                </tr>
            `).join("");
        } catch (err) {
            SiwmsApp.notify("error", "Orders error", err.message);
        }
    }

    function addOrderLine() {
        const box = document.getElementById("order-lines");
        const opts = state.products.map((p) => `<option value="${p.product_id}" data-cost="${p.standard_unit_cost}">${SiwmsApp.escapeHtml(p.sku + " — " + p.product_name + " (Avail: " + SiwmsApp.formatQty(p.available_qty) + ")")}</option>`).join("");
        const row = document.createElement("div");
        row.className = "siwms-form-grid siwms-form-grid--3 ord-line-row";
        row.innerHTML = `
            <select class="dash-select ord-prod">${opts}</select>
            <input class="dash-input ord-qty" type="number" step="0.001" min="0.001" value="1" placeholder="Qty">
            <div class="flex gap-2">
                <input class="dash-input ord-price" type="number" step="0.01" value="${state.products[0]?.standard_unit_cost || 0}" placeholder="Unit Price">
                <button type="button" class="dash-btn dash-btn--danger ord-rem">&times;</button>
            </div>
        `;
        row.querySelector(".ord-prod").addEventListener("change", (e) => {
            row.querySelector(".ord-price").value = e.target.selectedOptions[0]?.getAttribute("data-cost") || 0;
        });
        row.querySelector(".ord-rem").addEventListener("click", () => row.remove());
        box.appendChild(row);
    }

    document.addEventListener("DOMContentLoaded", () => {
        load();

        document.getElementById("btn-new-order")?.addEventListener("click", () => {
            document.getElementById("order-form").reset();
            document.getElementById("of-customer").innerHTML = state.customers.map((c) => `<option value="${c.customer_id}">${SiwmsApp.escapeHtml(c.customer_name)}</option>`).join("");
            document.getElementById("of-required").value = new Date(Date.now() + 5 * 86400000).toISOString().slice(0, 10);
            document.getElementById("order-lines").innerHTML = "";
            addOrderLine();
            SiwmsApp.openModal("order-modal");
        });
        document.getElementById("btn-add-order-line")?.addEventListener("click", addOrderLine);

        document.getElementById("customer-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const body = Object.fromEntries(new FormData(e.target).entries());
            body.action = "save_customer";
            try {
                const res = await SiwmsApp.api("api/orders/index.php", { method: "POST", body });
                SiwmsApp.notify("success", "Customer added", res.message);
                SiwmsApp.closeModal("customer-modal");
                e.target.reset();
                load();
            } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
        });

        document.getElementById("order-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const items = Array.from(document.querySelectorAll(".ord-line-row")).map((r) => ({
                product_id: Number(r.querySelector(".ord-prod").value),
                ordered_qty: Number(r.querySelector(".ord-qty").value),
                unit_price: Number(r.querySelector(".ord-price").value),
            }));
            try {
                const res = await SiwmsApp.api("api/orders/index.php", {
                    method: "POST",
                    body: {
                        action: "create_order",
                        customer_id: Number(document.getElementById("of-customer").value),
                        required_date: document.getElementById("of-required").value,
                        notes: document.getElementById("of-notes").value,
                        items,
                    },
                });
                SiwmsApp.notify("success", "Order created", res.message);
                SiwmsApp.closeModal("order-modal");
                load();
            } catch (err) { SiwmsApp.notify("error", "Order blocked", err.message); }
        });

        document.getElementById("pack-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            try {
                const res = await SiwmsApp.api("api/orders/index.php", {
                    method: "POST",
                    body: {
                        action: "pack_order",
                        order_id: Number(document.getElementById("pk-order").value),
                        packing_location_id: Number(document.getElementById("pk-loc").value),
                        package_count: Number(document.getElementById("pk-count").value),
                        total_weight_kg: document.getElementById("pk-weight").value,
                        package_details: document.getElementById("pk-details").value,
                    },
                });
                SiwmsApp.notify("success", "Packed", res.message);
                load();
            } catch (err) { SiwmsApp.notify("error", "Packing error", err.message); }
        });

        document.getElementById("dispatch-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const ok = await SiwmsApp.confirm("Confirm Outbound Dispatch", "Confirming dispatch will permanently deduct reserved inventory from stock balances.", "Confirm Dispatch");
            if (!ok) return;
            try {
                const res = await SiwmsApp.api("api/dispatch/index.php", {
                    method: "POST",
                    body: {
                        order_id: Number(document.getElementById("dp-order").value),
                        dispatch_location_id: Number(document.getElementById("dp-loc").value),
                        carrier_name: document.getElementById("dp-carrier").value,
                        vehicle_number: document.getElementById("dp-vehicle").value,
                        driver_name: document.getElementById("dp-driver").value,
                        waybill_number: document.getElementById("dp-waybill").value,
                    },
                });
                SiwmsApp.notify("success", "Dispatched", res.message);
                e.target.reset();
                load();
            } catch (err) { SiwmsApp.notify("error", "Dispatch failed", err.message); }
        });

        document.addEventListener("click", async (e) => {
            const pickBtn = e.target.closest(".btn-confirm-pick");
            if (pickBtn) {
                const tr = pickBtn.closest("tr");
                try {
                    const res = await SiwmsApp.api("api/orders/index.php", {
                        method: "POST",
                        body: {
                            action: "confirm_pick",
                            picking_task_id: Number(tr.getAttribute("data-pick-id")),
                            picked_qty: Number(tr.querySelector(".pick-qty").value),
                        },
                    });
                    SiwmsApp.notify("success", "Picked", res.message);
                    load();
                } catch (err) { SiwmsApp.notify("error", "Pick error", err.message); }
                return;
            }

            const delivBtn = e.target.closest("[data-mark-delivered]");
            if (delivBtn) {
                const ok = await SiwmsApp.confirm("Confirm Customer Delivery", "Mark this dispatched shipment and customer order as Delivered?", "Mark Delivered");
                if (!ok) return;
                try {
                    const res = await SiwmsApp.api("api/dispatch/index.php", {
                        method: "POST",
                        body: { action: "mark_delivered", dispatch_id: Number(delivBtn.getAttribute("data-mark-delivered")) },
                    });
                    SiwmsApp.notify("success", "Delivered", res.message);
                    load();
                } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
                return;
            }

            const cancelBtn = e.target.closest("[data-cancel-order]");
            if (cancelBtn) {
                const ok = await SiwmsApp.confirm("Cancel Order", "Cancel this order and release all active stock reservations?", "Cancel Order");
                if (!ok) return;
                try {
                    const res = await SiwmsApp.api("api/orders/index.php", {
                        method: "POST",
                        body: { action: "cancel_order", order_id: Number(cancelBtn.getAttribute("data-cancel-order")) },
                    });
                    SiwmsApp.notify("success", "Order cancelled", res.message);
                    load();
                } catch (err) { SiwmsApp.notify("error", "Cancel failed", err.message); }
            }
        });
    });
})();
