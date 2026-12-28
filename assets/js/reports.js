/**
 * Meridian SIWMS - Reports & Analytics Controller (12 Reports + Chart.js + CSV)
 */

(function () {
    "use strict";

    let chart = null;
    let filtersPopulated = false;

    function buildQuery(extra = {}) {
        const qs = new URLSearchParams({
            report: document.getElementById("rep-type").value,
            zone_id: document.getElementById("rep-zone").value,
            category_id: document.getElementById("rep-cat").value,
            product_id: document.getElementById("rep-prod").value,
            date_from: document.getElementById("rep-from").value,
            date_to: document.getElementById("rep-to").value,
            ...extra,
        });
        return qs.toString();
    }

    async function loadReport() {
        try {
            const res = await SiwmsApp.api("api/reports/index.php?" + buildQuery());
            const { kpis, columns, rows, zones, categories, products } = res.data;

            document.querySelectorAll("[data-rkpi]").forEach((el) => {
                const k = el.getAttribute("data-rkpi");
                el.textContent = k.endsWith("_pct") ? Number(kpis[k] || 0).toFixed(1) + "%" : Number(kpis[k] || 0).toFixed(2) + "x";
            });

            if (!filtersPopulated) {
                filtersPopulated = true;
                document.getElementById("rep-zone").innerHTML = '<option value="">All Zones</option>' + zones.map((z) => `<option value="${z.zone_id}">${SiwmsApp.escapeHtml(z.zone_name)}</option>`).join("");
                document.getElementById("rep-cat").innerHTML = '<option value="">All Categories</option>' + categories.map((c) => `<option value="${c.category_id}">${SiwmsApp.escapeHtml(c.category_name)}</option>`).join("");
                document.getElementById("rep-prod").innerHTML = '<option value="">All Products</option>' + products.map((p) => `<option value="${p.product_id}">${SiwmsApp.escapeHtml(p.sku + " — " + p.product_name)}</option>`).join("");
            }

            const keys = Object.keys(columns);
            document.getElementById("rep-thead").innerHTML = "<tr>" + keys.map((k) => `<th>${SiwmsApp.escapeHtml(columns[k])}</th>`).join("") + "</tr>";
            document.getElementById("rep-tbody").innerHTML = rows.length ? rows.map((r) =>
                "<tr>" + keys.map((k) => {
                    const v = r[k];
                    if (k === "status" || k === "disposition" || k === "transaction_type") return `<td>${SiwmsApp.statusBadge(v)}</td>`;
                    if (k.includes("cost") || k.includes("value") || k.includes("amount")) return `<td class="dash-tabular">${SiwmsApp.formatNgn(v)}</td>`;
                    return `<td class="dash-tabular">${SiwmsApp.escapeHtml(v ?? "—")}</td>`;
                }).join("") + "</tr>"
            ).join("") : `<tr><td colspan="${keys.length}" class="text-center text-muted">No records found for this report filter.</td></tr>`;

            // Render dynamic bar chart using first string col as label and first numeric col as value
            const ctx = document.getElementById("rep-chart");
            if (ctx && typeof Chart !== "undefined") {
                if (chart) chart.destroy();
                const sample = rows.slice(0, 12);
                const labelKey = keys[1] || keys[0];
                const numKey = keys.find((k) => sample.length && !isNaN(parseFloat(sample[0][k])) && !k.includes("date") && !k.includes("at")) || keys[keys.length - 1];
                chart = new Chart(ctx, {
                    type: "bar",
                    data: {
                        labels: sample.map((r) => String(r[labelKey] || "").slice(0, 22)),
                        datasets: [{
                            label: columns[numKey] || numKey,
                            data: sample.map((r) => Number(r[numKey] || 0)),
                            backgroundColor: "#484AE0",
                            borderRadius: 6,
                        }],
                    },
                    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
                });
            }
        } catch (err) {
            SiwmsApp.notify("error", "Report error", err.message);
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        loadReport();
        ["rep-type", "rep-zone", "rep-cat", "rep-prod", "rep-from", "rep-to"].forEach((id) => {
            document.getElementById(id)?.addEventListener("change", loadReport);
        });
        document.getElementById("btn-export-csv")?.addEventListener("click", () => {
            window.location.href = SiwmsApp.url("api/reports/index.php?" + buildQuery({ format: "csv" }));
        });
    });
})();
