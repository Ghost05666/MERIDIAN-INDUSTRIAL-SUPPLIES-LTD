/**
 * Meridian SIWMS - Products Catalogue Controller
 */

(function () {
    "use strict";

    let catalogCache = { products: [], categories: [], uoms: [], suppliers: [], zones: [] };
    const canManage = document.querySelector("[data-can-manage]")?.getAttribute("data-can-manage") === "1";

    function fillSelect(el, items, valueKey, labelFn, placeholder) {
        if (!el) return;
        el.innerHTML = (placeholder !== null ? `<option value="">${placeholder}</option>` : "")
            + items.map((i) => `<option value="${SiwmsApp.escapeHtml(i[valueKey])}">${SiwmsApp.escapeHtml(labelFn(i))}</option>`).join("");
    }

    async function loadProducts() {
        const search = document.getElementById("prod-search")?.value.trim() || "";
        const cat = document.getElementById("prod-cat-filter")?.value || "";
        const st = document.getElementById("prod-status-filter")?.value || "";
        const qs = new URLSearchParams();
        if (search) qs.set("search", search);
        if (cat) qs.set("category_id", cat);
        if (st) qs.set("status", st);

        try {
            const res = await SiwmsApp.api("api/products/index.php?" + qs.toString());
            catalogCache = res.data;

            const catFilter = document.getElementById("prod-cat-filter");
            if (catFilter && catFilter.options.length <= 1) {
                fillSelect(catFilter, catalogCache.categories, "category_id", (c) => c.category_name, "All Categories");
                fillSelect(document.getElementById("pf-category"), catalogCache.categories, "category_id", (c) => c.category_name, null);
                fillSelect(document.getElementById("pf-uom"), catalogCache.uoms, "uom_id", (u) => u.uom_name + " (" + u.uom_code + ")", null);
                fillSelect(document.getElementById("pf-supplier"), catalogCache.suppliers, "supplier_id", (s) => s.supplier_name, "— Select Supplier —");
                fillSelect(document.getElementById("pf-zone"), catalogCache.zones, "zone_id", (z) => z.zone_name + " (" + z.zone_code + ")", "— Select Zone —");
            }

            const tbody = document.getElementById("products-tbody");
            if (!tbody) return;
            if (!catalogCache.products.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No products match your search criteria.</td></tr>';
                return;
            }

            tbody.innerHTML = catalogCache.products.map((p) => {
                const avail = Number(p.available_qty || 0);
                const reorder = Number(p.reorder_level || 0);
                const stockClass = avail <= 0 ? "text-error" : (avail <= reorder ? "text-warn" : "text-success");
                return `
                    <tr>
                        <td>
                            <div class="font-semibold">${SiwmsApp.escapeHtml(p.product_name)}</div>
                            <div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(p.sku)} &middot; ${SiwmsApp.escapeHtml(p.uom_code)}</div>
                        </td>
                        <td>${SiwmsApp.escapeHtml(p.category_name)}</td>
                        <td>${SiwmsApp.escapeHtml(p.zone_name || "Unassigned")}</td>
                        <td class="is-right dash-tabular">${SiwmsApp.formatNgn(p.standard_unit_cost)}</td>
                        <td class="is-right dash-tabular font-semibold ${stockClass}">${SiwmsApp.formatQty(avail)} / ${SiwmsApp.formatQty(p.on_hand)}</td>
                        <td class="is-right dash-tabular">${SiwmsApp.formatNgn(p.valuation_ngn)}</td>
                        <td>${SiwmsApp.statusBadge(p.status)}</td>
                        <td class="is-right">
                            <div class="inline-flex gap-2">
                                <button type="button" class="dash-btn dash-btn--sm" data-view-product="${p.product_id}">Details</button>
                                ${canManage ? `<button type="button" class="dash-btn dash-btn--sm" data-edit-product="${p.product_id}">Edit</button>` : ""}
                                ${canManage && p.status === "Active" ? `<button type="button" class="dash-btn dash-btn--sm dash-btn--danger" data-deactivate-product="${p.product_id}">Deactivate</button>` : ""}
                            </div>
                        </td>
                    </tr>
                `;
            }).join("");
        } catch (err) {
            SiwmsApp.notify("error", "Products error", err.message);
        }
    }

    function openForm(product = null) {
        const form = document.getElementById("product-form");
        if (!form) return;
        form.reset();
        document.getElementById("product-modal-title").textContent = product ? "Edit Product (" + product.sku + ")" : "Add New Product";
        document.getElementById("pf-id").value = product ? product.product_id : 0;
        if (product) {
            document.getElementById("pf-sku").value = product.sku || "";
            document.getElementById("pf-name").value = product.product_name || "";
            document.getElementById("pf-barcode").value = product.barcode || "";
            document.getElementById("pf-category").value = product.category_id || "";
            document.getElementById("pf-subcategory").value = product.subcategory || "";
            document.getElementById("pf-uom").value = product.uom_id || "";
            document.getElementById("pf-cost").value = product.standard_unit_cost || 0;
            document.getElementById("pf-supplier").value = product.primary_supplier_id || "";
            document.getElementById("pf-zone").value = product.preferred_zone_id || "";
            document.getElementById("pf-min").value = product.min_stock || 0;
            document.getElementById("pf-max").value = product.max_stock || 0;
            document.getElementById("pf-reorder").value = product.reorder_level || 0;
            document.getElementById("pf-reorder-qty").value = product.reorder_quantity || 0;
            document.getElementById("pf-lead").value = product.lead_time_days || 7;
            document.getElementById("pf-weight").value = product.weight_kg || "";
            document.getElementById("pf-dims").value = product.dimensions_cm || "";
            document.getElementById("pf-storage").value = product.storage_requirements || "";
            document.getElementById("pf-status").value = product.status || "Active";
            document.getElementById("pf-batch").checked = Number(product.batch_tracking) === 1;
            document.getElementById("pf-expiry").checked = Number(product.expiry_tracking) === 1;
            document.getElementById("pf-desc").value = product.description || "";
        }
        SiwmsApp.openModal("product-form-modal");
    }

    async function viewProduct(pid) {
        try {
            const res = await SiwmsApp.api("api/products/index.php?id=" + pid);
            const { product: p, stocks, transactions, summary } = res.data;
            document.getElementById("pd-title").textContent = p.product_name + " (" + p.sku + ")";
            const imgHtml = p.product_image
                ? `<img src="${SiwmsApp.url(p.product_image)}" alt="${SiwmsApp.escapeHtml(p.product_name)}" style="width:96px;height:96px;object-fit:cover;border-radius:12px;border:1px solid var(--dash-border)">`
                : "";
            document.getElementById("pd-body").innerHTML = `
                <div class="flex gap-4 items-center mb-4">
                    ${imgHtml}
                    <div class="siwms-grid-3 w-full">
                        <div class="dash-kpi-card"><span class="text-xs text-muted">Available / On Hand</span><strong class="dash-tabular">${SiwmsApp.formatQty(summary.total_available)} / ${SiwmsApp.formatQty(summary.total_on_hand)} ${SiwmsApp.escapeHtml(p.uom_code)}</strong></div>
                        <div class="dash-kpi-card"><span class="text-xs text-muted">Total Valuation</span><strong class="dash-tabular">${SiwmsApp.formatNgn(summary.valuation_ngn)}</strong></div>
                        <div class="dash-kpi-card"><span class="text-xs text-muted">Preferred Zone</span><strong>${SiwmsApp.escapeHtml(p.zone_name || "Unassigned")}</strong></div>
                    </div>
                </div>
                <p class="text-secondary text-sm mb-3">${SiwmsApp.escapeHtml(p.description || "No description provided.")}</p>
                <div class="text-xs text-muted mb-4">Supplier: <strong>${SiwmsApp.escapeHtml(p.supplier_name || "In-house / None")}</strong> &middot; Lead Time: ${p.lead_time_days}d &middot; Storage: ${SiwmsApp.escapeHtml(p.storage_requirements || "Ambient")} &middot; Barcode: ${SiwmsApp.escapeHtml(p.barcode || "—")}</div>
                <h3 class="bui-tray-title mb-2">Current Storage Locations</h3>
                <div class="dash-table-scroll mb-4">
                    <table class="dash-table">
                        <thead><tr><th>Location</th><th>Zone</th><th>Batch</th><th class="is-right">On Hand</th><th class="is-right">Reserved</th><th class="is-right">Quarantined</th></tr></thead>
                        <tbody>${stocks.length ? stocks.map((s) => `
                            <tr>
                                <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(s.location_code)}</td>
                                <td>${SiwmsApp.escapeHtml(s.zone_name)}</td>
                                <td class="dash-tabular">${SiwmsApp.escapeHtml(s.batch_number || "—")}</td>
                                <td class="is-right dash-tabular">${SiwmsApp.formatQty(s.quantity_on_hand)}</td>
                                <td class="is-right dash-tabular">${SiwmsApp.formatQty(s.reserved_qty)}</td>
                                <td class="is-right dash-tabular">${SiwmsApp.formatQty(s.quarantined_qty)}</td>
                            </tr>
                        `).join("") : '<tr><td colspan="6" class="text-center text-muted">No stock currently stored.</td></tr>'}</tbody>
                    </table>
                </div>
                <h3 class="bui-tray-title mb-2">Recent Transaction History</h3>
                <div class="dash-table-scroll">
                    <table class="dash-table">
                        <thead><tr><th>Ref</th><th>Type</th><th>Route</th><th class="is-right">Qty</th><th>User</th><th>Date</th></tr></thead>
                        <tbody>${transactions.length ? transactions.map((t) => `
                            <tr>
                                <td class="dash-tabular">${SiwmsApp.escapeHtml(t.transaction_ref)}</td>
                                <td>${SiwmsApp.statusBadge(t.transaction_type)}</td>
                                <td class="text-xs dash-tabular">${SiwmsApp.escapeHtml(t.source_code || "Ext")} &rarr; ${SiwmsApp.escapeHtml(t.dest_code || "Ext")}</td>
                                <td class="is-right dash-tabular">${SiwmsApp.formatQty(t.quantity)}</td>
                                <td>${SiwmsApp.escapeHtml(t.performed_by)}</td>
                                <td class="text-xs dash-tabular">${SiwmsApp.escapeHtml((t.occurred_at || "").slice(0, 16))}</td>
                            </tr>
                        `).join("") : '<tr><td colspan="6" class="text-center text-muted">No movement history yet.</td></tr>'}</tbody>
                    </table>
                </div>
            `;
            SiwmsApp.openModal("product-detail-modal");
        } catch (err) {
            SiwmsApp.notify("error", "Product detail error", err.message);
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        loadProducts();
        document.getElementById("btn-add-product")?.addEventListener("click", () => openForm(null));
        ["prod-search", "prod-cat-filter", "prod-status-filter"].forEach((id) => {
            document.getElementById(id)?.addEventListener("input", loadProducts);
            document.getElementById(id)?.addEventListener("change", loadProducts);
        });
        document.getElementById("prod-reset")?.addEventListener("click", () => {
            document.getElementById("prod-search").value = "";
            document.getElementById("prod-cat-filter").value = "";
            document.getElementById("prod-status-filter").value = "";
            loadProducts();
        });

        document.getElementById("product-form")?.addEventListener("submit", async (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            fd.append("action", "save");
            try {
                const res = await SiwmsApp.api("api/products/index.php", { method: "POST", body: fd });
                SiwmsApp.notify("success", "Product saved", res.message);
                SiwmsApp.closeModal("product-form-modal");
                loadProducts();
            } catch (err) {
                SiwmsApp.notify("error", "Save failed", err.message);
            }
        });

        document.addEventListener("click", async (e) => {
            const viewBtn = e.target.closest("[data-view-product]");
            if (viewBtn) return viewProduct(viewBtn.getAttribute("data-view-product"));

            const editBtn = e.target.closest("[data-edit-product]");
            if (editBtn) {
                const pid = Number(editBtn.getAttribute("data-edit-product"));
                const prod = catalogCache.products.find((p) => Number(p.product_id) === pid);
                if (prod) openForm(prod);
                return;
            }

            const deactBtn = e.target.closest("[data-deactivate-product]");
            if (deactBtn) {
                const ok = await SiwmsApp.confirm("Deactivate Product", "Deactivate this product from active catalogue selection?", "Deactivate");
                if (!ok) return;
                try {
                    const res = await SiwmsApp.api("api/products/index.php", {
                        method: "POST",
                        body: { action: "deactivate", product_id: Number(deactBtn.getAttribute("data-deactivate-product")) },
                    });
                    SiwmsApp.notify("success", "Product deactivated", res.message);
                    loadProducts();
                } catch (err) {
                    SiwmsApp.notify("error", "Error", err.message);
                }
            }
        });
    });
})();
