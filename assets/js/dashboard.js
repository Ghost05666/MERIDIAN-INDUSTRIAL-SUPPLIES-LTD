/**
 * Meridian SIWMS - Operational Dashboard Controller (Chart.js + Live MySQL API)
 */

(function () {
    "use strict";

    const charts = {};

    function renderChart(canvasId, config) {
        const ctx = document.getElementById(canvasId);
        if (!ctx || typeof Chart === "undefined") return;
        if (charts[canvasId]) charts[canvasId].destroy();
        charts[canvasId] = new Chart(ctx, config);
    }

    async function loadDashboard() {
        try {
            const res = await SiwmsApp.api("api/dashboard/index.php");
            const { kpis, charts: c, recent_transactions, recent_activities, alerts } = res.data;

            // Populate 14 KPIs
            document.querySelectorAll("[data-kpi]").forEach((el) => {
                const key = el.getAttribute("data-kpi");
                const val = kpis[key];
                if (key === "total_valuation_ngn") {
                    el.textContent = SiwmsApp.formatNgn(val);
                } else if (key === "capacity_utilisation") {
                    el.textContent = Number(val || 0).toFixed(1) + "%";
                } else {
                    el.textContent = SiwmsApp.formatQty(val);
                }
            });

            document.querySelectorAll("[data-kpi-inline]").forEach((el) => {
                el.textContent = SiwmsApp.formatQty(kpis[el.getAttribute("data-kpi-inline")] || 0);
            });

            // 1. Inventory by Category
            renderChart("chart-category", {
                type: "doughnut",
                data: {
                    labels: c.by_category.map((r) => r.label),
                    datasets: [{
                        data: c.by_category.map((r) => Number(r.qty)),
                        backgroundColor: ["#1E293B", "#484AE0", "#0284C7", "#059669", "#D97706", "#DC2626"],
                        borderWidth: 2,
                        borderColor: "#FFFFFF",
                    }],
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "right" } } },
            });

            // 2. Inventory by Warehouse Zone
            renderChart("chart-zone", {
                type: "bar",
                data: {
                    labels: c.by_zone.map((r) => r.zone_code),
                    datasets: [{
                        label: "Units on Hand",
                        data: c.by_zone.map((r) => Number(r.qty)),
                        backgroundColor: "#484AE0",
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: (items) => {
                                    const row = c.by_zone[items[0].dataIndex];
                                    return row ? row.label + " (" + row.zone_code + ")" : "";
                                },
                            },
                        },
                    },
                    scales: { y: { beginAtZero: true } },
                },
            });

            // 3. Monthly Stock Movements
            renderChart("chart-movements", {
                type: "line",
                data: {
                    labels: c.monthly_movements.map((r) => r.month_key),
                    datasets: [
                        { label: "Inbound", data: c.monthly_movements.map((r) => Number(r.inbound_qty)), borderColor: "#059669", backgroundColor: "rgba(5,150,105,0.12)", fill: true, tension: 0.3 },
                        { label: "Outbound", data: c.monthly_movements.map((r) => Number(r.outbound_qty)), borderColor: "#DC2626", backgroundColor: "rgba(220,38,38,0.08)", fill: true, tension: 0.3 },
                        { label: "Internal Moves", data: c.monthly_movements.map((r) => Number(r.internal_qty)), borderColor: "#484AE0", tension: 0.3 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
            });

            // 4. Capacity Utilisation by Zone
            renderChart("chart-capacity", {
                type: "bar",
                data: {
                    labels: c.by_zone.map((r) => r.zone_code),
                    datasets: [
                        { label: "Used", data: c.by_zone.map((r) => Number(r.utilisation)), backgroundColor: "#1E293B", borderRadius: 5 },
                        { label: "Capacity", data: c.by_zone.map((r) => Number(r.capacity)), backgroundColor: "#CBD5E1", borderRadius: 5 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
            });

            // 5. Purchase & Receiving Trends
            renderChart("chart-procurement", {
                type: "bar",
                data: {
                    labels: c.po_trends.map((r) => r.month_key),
                    datasets: [
                        { label: "Ordered Qty", data: c.po_trends.map((r) => Number(r.ordered_qty)), backgroundColor: "#0284C7", borderRadius: 6 },
                        { label: "Received Qty", data: c.po_trends.map((r) => Number(r.received_qty)), backgroundColor: "#059669", borderRadius: 6 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
            });

            // 6. Production Output
            renderChart("chart-production", {
                type: "bar",
                data: {
                    labels: c.production_output.map((r) => r.label.slice(0, 22)),
                    datasets: [
                        { label: "Planned", data: c.production_output.map((r) => Number(r.planned_qty)), backgroundColor: "#94A3B8", borderRadius: 5 },
                        { label: "Completed", data: c.production_output.map((r) => Number(r.completed_qty)), backgroundColor: "#059669", borderRadius: 5 },
                        { label: "Rejected", data: c.production_output.map((r) => Number(r.rejected_qty)), backgroundColor: "#DC2626", borderRadius: 5 },
                    ],
                },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
            });

            // Alerts list
            const alertsEl = document.getElementById("dashboard-alerts-list");
            if (alertsEl) {
                if (!alerts.length) {
                    alertsEl.innerHTML = '<p class="text-muted">All operational alerts are acknowledged.</p>';
                } else {
                    alertsEl.innerHTML = alerts.map((a) => `
                        <div class="flex items-center justify-between gap-3" style="padding:10px 0;border-bottom:1px solid var(--dash-border)">
                            <div>
                                <div class="font-semibold">${SiwmsApp.escapeHtml(a.title)}</div>
                                <div class="text-xs text-secondary">${SiwmsApp.escapeHtml(a.message)}</div>
                            </div>
                            ${SiwmsApp.statusBadge(a.alert_type)}
                        </div>
                    `).join("");
                }
            }

            // Recent activity
            const actEl = document.getElementById("dashboard-activity-list");
            if (actEl) {
                actEl.innerHTML = recent_activities.length
                    ? recent_activities.map((a) => `
                        <div class="flex items-center justify-between gap-2 text-xs" style="padding:8px 0;border-bottom:1px solid var(--dash-border)">
                            <div><strong>${SiwmsApp.escapeHtml(a.action)}</strong> &middot; ${SiwmsApp.escapeHtml(a.details || "")}</div>
                            <span class="text-muted dash-tabular shrink-0">${SiwmsApp.escapeHtml((a.created_at || "").slice(0, 16))}</span>
                        </div>
                    `).join("")
                    : '<p class="text-muted">No recent audit activities.</p>';
            }

            // Recent transactions
            const txEl = document.getElementById("dashboard-tx-body");
            if (txEl) {
                txEl.innerHTML = recent_transactions.length
                    ? recent_transactions.map((t) => `
                        <tr>
                            <td class="dash-tabular font-semibold">${SiwmsApp.escapeHtml(t.transaction_ref)}</td>
                            <td>${SiwmsApp.statusBadge(t.transaction_type)}</td>
                            <td><strong>${SiwmsApp.escapeHtml(t.product_name)}</strong><div class="text-xs text-muted dash-tabular">${SiwmsApp.escapeHtml(t.sku)}</div></td>
                            <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml(t.source_code || "External")} &rarr; ${SiwmsApp.escapeHtml(t.dest_code || "External")}</td>
                            <td class="is-right dash-tabular font-semibold">${SiwmsApp.formatQty(t.quantity)}</td>
                            <td>${SiwmsApp.escapeHtml(t.performed_by)}</td>
                            <td class="dash-tabular text-xs text-muted">${SiwmsApp.escapeHtml((t.occurred_at || "").slice(0, 16))}</td>
                        </tr>
                    `).join("")
                    : '<tr><td colspan="7" class="text-center text-muted">No inventory transactions recorded yet.</td></tr>';
            }
        } catch (err) {
            SiwmsApp.notify("error", "Dashboard error", err.message);
        }
    }

    document.addEventListener("DOMContentLoaded", loadDashboard);
})();
