<?php
/**
 * Meridian SIWMS - Administration Module (Users, Roles, Permissions & Audit Logs)
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requirePermission('admin.manage');

$pageTitle = 'Administration';
$pageSubtitle = 'Manage operator accounts, role-based access control permissions, and immutable security audit logs.';
$activeNav = 'administration';
$headerActions = '<button type="button" class="dash-btn" data-open-modal="role-modal"><i data-lucide="shield-plus" class="w-4 h-4"></i><span>Add Role</span></button>'
    . '<button type="button" class="dash-btn dash-btn--primary" id="btn-add-user"><i data-lucide="user-plus" class="w-4 h-4"></i><span>Add User</span></button>';

require __DIR__ . '/../../includes/navbar.php';
?>

<div class="dash-segmented" role="tablist">
    <button type="button" class="dash-seg-btn is-active" data-tab-group="admin" data-tab-target="tab-users">Users</button>
    <button type="button" class="dash-seg-btn" data-tab-group="admin" data-tab-target="tab-roles">Roles &amp; Permissions</button>
    <button type="button" class="dash-seg-btn" data-tab-group="admin" data-tab-target="tab-audit">Audit Logs</button>
</div>

<section id="tab-users" data-tab-panel="admin" class="dash-table-card">
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Department</th><th>Status</th><th>Last Login</th><th class="is-right">Action</th></tr></thead>
            <tbody id="admin-users-tbody"><tr><td colspan="7" class="text-center text-muted">Loading users...</td></tr></tbody>
        </table>
    </div>
</section>

<section id="tab-roles" data-tab-panel="admin" class="bui-tray" hidden>
    <div class="bui-tray-head">
        <div><h2 class="bui-tray-title">Role Permission Matrix</h2><span class="bui-tray-sub">Enforced server-side on every protected page and API endpoint</span></div>
        <select class="dash-select dash-select--inline" id="admin-role-select"></select>
    </div>
    <div class="bui-inner-card">
        <div class="siwms-grid-3" id="admin-perms-grid"></div>
        <div class="flex justify-end mt-4">
            <button type="button" class="dash-btn dash-btn--primary" id="btn-save-perms">Save Permissions</button>
        </div>
    </div>
</section>

<section id="tab-audit" data-tab-panel="admin" class="dash-table-card" hidden>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Timestamp</th><th>User</th><th>Module</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
            <tbody id="admin-audit-tbody"><tr><td colspan="6" class="text-center text-muted">Loading audit logs...</td></tr></tbody>
        </table>
    </div>
</section>

<div class="siwms-modal-backdrop" id="role-modal" hidden>
    <div class="siwms-modal siwms-modal--sm" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title">Add Custom Role</h2><button type="button" class="siwms-modal-close" data-close-modal="role-modal">&times;</button></div>
        <form id="role-form" class="flex flex-col gap-3">
            <div class="siwms-field"><label class="siwms-label">Role Name *</label><input class="dash-input" name="role_name" required placeholder="e.g. Fleet Manager"></div>
            <div class="siwms-field"><label class="siwms-label">Role Code</label><input class="dash-input" name="role_code" placeholder="e.g. FLEET_MGR"></div>
            <div class="siwms-field"><label class="siwms-label">Description</label><textarea class="dash-textarea" name="description" placeholder="Responsibilities for this role"></textarea></div>
            <div class="siwms-modal-foot">
                <button type="button" class="dash-btn" data-close-modal="role-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Create Role</button>
            </div>
        </form>
    </div>
</div>

<div class="siwms-modal-backdrop" id="user-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head">
            <h2 class="bui-tray-title" id="user-modal-title">Add User</h2>
            <button type="button" class="siwms-modal-close" data-close-modal="user-modal">&times;</button>
        </div>
        <form id="user-form">
            <input type="hidden" name="user_id" id="uf-id" value="0">
            <div class="siwms-form-grid">
                <div class="siwms-field"><label class="siwms-label">Full Name *</label><input class="dash-input" name="full_name" id="uf-name" required></div>
                <div class="siwms-field"><label class="siwms-label">Username *</label><input class="dash-input" name="username" id="uf-username" required></div>
                <div class="siwms-field"><label class="siwms-label">Work Email *</label><input class="dash-input" type="email" name="email" id="uf-email" required></div>
                <div class="siwms-field"><label class="siwms-label">Role *</label><select class="dash-select" name="role_id" id="uf-role" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Department</label><input class="dash-input" name="department" id="uf-dept"></div>
                <div class="siwms-field"><label class="siwms-label">Phone</label><input class="dash-input" name="phone" id="uf-phone"></div>
                <div class="siwms-field"><label class="siwms-label">Password (min 8 chars; blank keeps existing)</label><input class="dash-input" type="password" name="password" id="uf-pass"></div>
                <div class="siwms-field"><label class="siwms-label">Account Status</label><label class="flex items-center gap-2" style="min-height:44px"><input type="checkbox" name="is_active" id="uf-active" value="1" checked> Active</label></div>
            </div>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="user-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Save User</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    let adminData = { users: [], roles: [], permissions: [], role_permissions: {}, audit_logs: [] };

    async function loadAdmin() {
        try {
            const res = await SiwmsApp.api("api/administration/index.php");
            adminData = res.data;

            document.getElementById("admin-users-tbody").innerHTML = adminData.users.map((u) => `
                <tr>
                    <td><strong>${SiwmsApp.escapeHtml(u.full_name)}</strong><div class="text-xs text-muted">${SiwmsApp.escapeHtml(u.username)}</div></td>
                    <td>${SiwmsApp.escapeHtml(u.email)}</td>
                    <td>${SiwmsApp.escapeHtml(u.role_name)}</td>
                    <td>${SiwmsApp.escapeHtml(u.department || "—")}</td>
                    <td>${SiwmsApp.statusBadge(Number(u.is_active) === 1 ? "Active" : "Inactive")}</td>
                    <td class="dash-tabular text-xs text-muted">${SiwmsApp.escapeHtml((u.last_login_at || "Never").slice(0, 16))}</td>
                    <td class="is-right"><button type="button" class="dash-btn dash-btn--sm" data-edit-user="${u.user_id}">Edit</button></td>
                </tr>
            `).join("");

            const roleOpts = adminData.roles.map((r) => `<option value="${r.role_id}">${SiwmsApp.escapeHtml(r.role_name)}</option>`).join("");
            document.getElementById("uf-role").innerHTML = roleOpts;
            const roleSelect = document.getElementById("admin-role-select");
            if (!roleSelect.options.length) roleSelect.innerHTML = roleOpts;
            renderPerms();

            document.getElementById("admin-audit-tbody").innerHTML = adminData.audit_logs.map((a) => `
                <tr>
                    <td class="dash-tabular text-xs">${SiwmsApp.escapeHtml((a.created_at || "").slice(0, 19))}</td>
                    <td>${SiwmsApp.escapeHtml(a.full_name || "System")}</td>
                    <td>${SiwmsApp.statusBadge(a.module_name)}</td>
                    <td class="font-semibold text-xs">${SiwmsApp.escapeHtml(a.action)}</td>
                    <td class="text-xs text-secondary">${SiwmsApp.escapeHtml(a.details || "")}</td>
                    <td class="dash-tabular text-xs text-muted">${SiwmsApp.escapeHtml(a.ip_address || "")}</td>
                </tr>
            `).join("");
        } catch (err) {
            SiwmsApp.notify("error", "Admin error", err.message);
        }
    }

    function renderPerms() {
        const rid = Number(document.getElementById("admin-role-select").value || 1);
        const active = new Set(adminData.role_permissions[rid] || []);
        document.getElementById("admin-perms-grid").innerHTML = adminData.permissions.map((p) => `
            <label class="bui-inner-card" style="padding:12px;cursor:pointer;flex-direction:row;align-items:flex-start;gap:10px">
                <input type="checkbox" class="perm-check" value="${p.permission_id}" ${active.has(Number(p.permission_id)) ? "checked" : ""}>
                <div><div class="font-semibold text-xs">${SiwmsApp.escapeHtml(p.permission_key)}</div><div class="text-xs text-muted">${SiwmsApp.escapeHtml(p.description || "")}</div></div>
            </label>
        `).join("");
    }

    document.getElementById("admin-role-select").addEventListener("change", renderPerms);
    document.getElementById("btn-save-perms").addEventListener("click", async () => {
        const role_id = Number(document.getElementById("admin-role-select").value);
        const permission_ids = Array.from(document.querySelectorAll(".perm-check:checked")).map((c) => Number(c.value));
        try {
            const res = await SiwmsApp.api("api/administration/index.php", { method: "POST", body: { action: "update_role_permissions", role_id, permission_ids } });
            SiwmsApp.notify("success", "Permissions saved", res.message);
            loadAdmin();
        } catch (err) {
            SiwmsApp.notify("error", "Save failed", err.message);
        }
    });

    document.getElementById("btn-add-user").addEventListener("click", () => {
        document.getElementById("user-form").reset();
        document.getElementById("uf-id").value = 0;
        document.getElementById("uf-active").checked = true;
        document.getElementById("user-modal-title").textContent = "Add User";
        SiwmsApp.openModal("user-modal");
    });

    document.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-edit-user]");
        if (!btn) return;
        const u = adminData.users.find((x) => Number(x.user_id) === Number(btn.getAttribute("data-edit-user")));
        if (!u) return;
        document.getElementById("user-modal-title").textContent = "Edit User (" + u.username + ")";
        document.getElementById("uf-id").value = u.user_id;
        document.getElementById("uf-name").value = u.full_name;
        document.getElementById("uf-username").value = u.username;
        document.getElementById("uf-email").value = u.email;
        document.getElementById("uf-role").value = u.role_id;
        document.getElementById("uf-dept").value = u.department || "";
        document.getElementById("uf-phone").value = u.phone || "";
        document.getElementById("uf-pass").value = "";
        document.getElementById("uf-active").checked = Number(u.is_active) === 1;
        SiwmsApp.openModal("user-modal");
    });

    document.getElementById("role-form").addEventListener("submit", async (e) => {
        e.preventDefault();
        const body = Object.fromEntries(new FormData(e.target).entries());
        body.action = "create_role";
        try {
            const res = await SiwmsApp.api("api/administration/index.php", { method: "POST", body });
            SiwmsApp.notify("success", "Role created", res.message);
            SiwmsApp.closeModal("role-modal");
            e.target.reset();
            document.getElementById("admin-role-select").innerHTML = "";
            await loadAdmin();
            if (res.data && res.data.role_id) {
                document.getElementById("admin-role-select").value = res.data.role_id;
                renderPerms();
            }
        } catch (err) { SiwmsApp.notify("error", "Error", err.message); }
    });

    document.getElementById("user-form").addEventListener("submit", async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const body = Object.fromEntries(fd.entries());
        body.action = "save_user";
        body.is_active = document.getElementById("uf-active").checked ? 1 : 0;
        try {
            const res = await SiwmsApp.api("api/administration/index.php", { method: "POST", body });
            SiwmsApp.notify("success", "User saved", res.message);
            SiwmsApp.closeModal("user-modal");
            loadAdmin();
        } catch (err) {
            SiwmsApp.notify("error", "Error", err.message);
        }
    });

    loadAdmin();
});
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
