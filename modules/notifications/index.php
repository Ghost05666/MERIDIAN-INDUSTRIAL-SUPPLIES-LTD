<?php
/**
 * Meridian SIWMS - Notifications & Operational Alerts Centre
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requirePermission('notifications.view');

$pageTitle = 'Notifications & Alerts';
$pageSubtitle = 'Automated warehouse alerts for low stock, stockouts, capacity warnings, overdue inspections, quarantine holds, and MRP shortages.';
$activeNav = 'notifications';
$headerActions = '<button type="button" class="dash-btn dash-btn--primary" id="btn-ack-all"><i data-lucide="check-check" class="w-4 h-4"></i><span>Acknowledge All</span></button>';

require __DIR__ . '/../../includes/navbar.php';
?>

<section class="dash-table-card">
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Alert Type</th><th>Title &amp; Message</th><th>Severity</th><th>Status</th><th>Created</th><th class="is-right">Action</th></tr></thead>
            <tbody id="notif-tbody"><tr><td colspan="6" class="text-center text-muted">Loading notifications...</td></tr></tbody>
        </table>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", () => {
    async function load() {
        try {
            const res = await SiwmsApp.api("api/notifications/index.php");
            document.getElementById("notif-tbody").innerHTML = res.data.notifications.length ? res.data.notifications.map((n) => `
                <tr>
                    <td>${SiwmsApp.statusBadge(n.alert_type)}</td>
                    <td><strong>${SiwmsApp.escapeHtml(n.title)}</strong><div class="text-xs text-secondary">${SiwmsApp.escapeHtml(n.message)}</div></td>
                    <td><span class="dash-status-pill dash-status-pill--${SiwmsApp.escapeHtml(n.severity)}">${SiwmsApp.escapeHtml(n.severity)}</span></td>
                    <td>${Number(n.is_acknowledged) === 1 ? `<span class="text-xs text-muted">Ack by ${SiwmsApp.escapeHtml(n.ack_by_name || "User")}</span>` : '<span class="dash-status-pill dash-status-pill--warning">Open</span>'}</td>
                    <td class="dash-tabular text-xs text-muted">${SiwmsApp.escapeHtml((n.created_at || "").slice(0, 16))}</td>
                    <td class="is-right">${Number(n.is_acknowledged) === 0 ? `<button type="button" class="dash-btn dash-btn--sm" data-ack="${n.notification_id}">Acknowledge</button>` : "—"}</td>
                </tr>
            `).join("") : '<tr><td colspan="6" class="text-center text-muted">No notifications logged.</td></tr>';
        } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
    }

    document.getElementById("btn-ack-all").addEventListener("click", async () => {
        try {
            const res = await SiwmsApp.api("api/notifications/index.php", { method: "POST", body: { action: "acknowledge_all" } });
            SiwmsApp.notify("success", "Updated", res.message);
            load();
        } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
    });

    document.addEventListener("click", async (e) => {
        const btn = e.target.closest("[data-ack]");
        if (!btn) return;
        try {
            const res = await SiwmsApp.api("api/notifications/index.php", { method: "POST", body: { action: "acknowledge", notification_id: Number(btn.getAttribute("data-ack")) } });
            SiwmsApp.notify("success", "Acknowledged", res.message);
            load();
        } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
    });

    load();
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
