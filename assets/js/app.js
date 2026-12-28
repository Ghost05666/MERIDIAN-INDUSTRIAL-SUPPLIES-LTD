/**
 * Meridian SIWMS - Shared Frontend Core (Vanilla ES6+)
 * Handles API fetch + CSRF, sidebar drawer/collapse, modals, confirm dialogs,
 * tabs, formatting, and CSV export helpers.
 */

(function (global) {
    "use strict";

    function getBaseUrl() {
        return document.body.getAttribute("data-base-url") || "";
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return (meta && meta.getAttribute("content")) || document.body.getAttribute("data-csrf") || "";
    }

    function url(path) {
        const base = getBaseUrl().replace(/\/$/, "");
        const clean = String(path || "").replace(/^\//, "");
        return base + "/" + clean;
    }

    function notify(type, title, message) {
        if (global.SiwmsToast && typeof global.SiwmsToast.show === "function") {
            global.SiwmsToast.show({ type, title, message });
        } else {
            console[type === "error" ? "error" : "log"](title + ": " + message);
        }
    }

    async function api(path, options = {}) {
        const method = (options.method || "GET").toUpperCase();
        const isFormData = options.body instanceof FormData;
        const headers = Object.assign({ Accept: "application/json" }, options.headers || {});

        if (method !== "GET" && method !== "HEAD") {
            headers["X-CSRF-Token"] = getCsrfToken();
        }
        if (!isFormData && options.body && typeof options.body === "object") {
            headers["Content-Type"] = "application/json";
            options.body = JSON.stringify(options.body);
        }

        const resp = await fetch(url(path), {
            method,
            headers,
            body: options.body,
            credentials: "same-origin",
        });

        let payload = null;
        try {
            payload = await resp.json();
        } catch (_err) {
            throw new Error("Server returned an unexpected response (" + resp.status + ").");
        }

        if (!resp.ok || !payload || payload.success === false) {
            const msg = (payload && payload.message) || "Request failed (" + resp.status + ").";
            throw new Error(msg);
        }

        return payload;
    }

    function escapeHtml(val) {
        return String(val ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function formatNgn(val) {
        const n = Number(val || 0);
        return "₦" + n.toLocaleString("en-NG", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function formatQty(val) {
        const n = Number(val || 0);
        return Number.isInteger(n)
            ? n.toLocaleString("en-NG")
            : n.toLocaleString("en-NG", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function statusBadge(status) {
        const s = String(status || "");
        const lower = s.toLowerCase();
        let variant = "neutral";
        if (["active", "available", "approved", "completed", "dispatched", "delivered", "fully received", "released to stock", "released", "good", "closed"].includes(lower)) {
            variant = "success";
        } else if (["pending", "pending approval", "pending inspection", "partially received", "partially inspected", "in progress", "low stock", "reserved", "picking", "packed", "planned", "materials issued", "hold", "uninspected", "near capacity"].includes(lower)) {
            variant = "warning";
        } else if (["out of stock", "quarantined", "damaged", "defective", "expired", "blocked", "cancelled", "rejected", "disposed", "marked damaged", "inactive", "suspended", "over capacity"].includes(lower)) {
            variant = "danger";
        } else if (["draft", "inspected", "released for put-away"].includes(lower)) {
            variant = "info";
        }
        return '<span class="dash-status-pill dash-status-pill--' + variant + '">' + escapeHtml(s) + "</span>";
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.hidden = false;
            const focusable = el.querySelector("input, select, textarea, button");
            if (focusable) focusable.focus();
        }
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.hidden = true;
    }

    function confirmAction(title, message, confirmLabel = "Confirm") {
        return new Promise((resolve) => {
            const modal = document.getElementById("siwms-confirm-modal");
            const titleEl = document.getElementById("siwms-confirm-title");
            const msgEl = document.getElementById("siwms-confirm-message");
            const okBtn = document.getElementById("siwms-confirm-ok");
            if (!modal || !okBtn) {
                resolve(window.confirm(message));
                return;
            }
            titleEl.textContent = title;
            msgEl.textContent = message;
            okBtn.textContent = confirmLabel;
            modal.hidden = false;

            function cleanup(result) {
                modal.hidden = true;
                okBtn.removeEventListener("click", onOk);
                modal.querySelectorAll("[data-confirm-cancel]").forEach((b) => b.removeEventListener("click", onCancel));
                resolve(result);
            }
            function onOk() { cleanup(true); }
            function onCancel() { cleanup(false); }

            okBtn.addEventListener("click", onOk);
            modal.querySelectorAll("[data-confirm-cancel]").forEach((b) => b.addEventListener("click", onCancel));
        });
    }

    function initSidebar() {
        const shell = document.getElementById("dash-shell");
        const collapseBtn = document.getElementById("dash-collapse-btn");
        const menuToggle = document.getElementById("dash-menu-toggle");
        const wrap = document.getElementById("dash-sidebar-wrap");
        const backdrop = document.getElementById("dash-backdrop");

        if (shell && localStorage.getItem("siwms_sidebar_collapsed") === "1") {
            shell.classList.add("is-collapsed");
        }

        if (collapseBtn && shell) {
            collapseBtn.addEventListener("click", () => {
                shell.classList.toggle("is-collapsed");
                localStorage.setItem("siwms_sidebar_collapsed", shell.classList.contains("is-collapsed") ? "1" : "0");
            });
        }

        if (menuToggle && wrap && backdrop) {
            const setOpen = (open) => {
                wrap.classList.toggle("is-open", open);
                backdrop.classList.toggle("is-open", open);
                menuToggle.setAttribute("aria-expanded", String(open));
            };
            menuToggle.addEventListener("click", () => setOpen(!wrap.classList.contains("is-open")));
            backdrop.addEventListener("click", () => setOpen(false));
            document.addEventListener("keydown", (e) => {
                if (e.key === "Escape") {
                    setOpen(false);
                    document.querySelectorAll(".siwms-modal-backdrop:not([hidden])").forEach((m) => {
                        if (m.id !== "siwms-confirm-modal") m.hidden = true;
                    });
                }
            });
        }

        const quickBtn = document.getElementById("dash-quick-search");
        const focusSearch = () => {
            const input = document.querySelector('input[type="search"], [data-global-search]');
            if (input) {
                input.scrollIntoView({ behavior: "smooth", block: "center" });
                input.focus();
            } else {
                window.location.href = url("modules/products/index.php");
            }
        };
        if (quickBtn) quickBtn.addEventListener("click", focusSearch);
        document.addEventListener("keydown", (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
                e.preventDefault();
                focusSearch();
            }
        });
    }

    function initModalsAndTabs() {
        document.addEventListener("click", (e) => {
            const closeTrigger = e.target.closest("[data-close-modal]");
            if (closeTrigger) {
                closeModal(closeTrigger.getAttribute("data-close-modal"));
            }
            const openTrigger = e.target.closest("[data-open-modal]");
            if (openTrigger) {
                openModal(openTrigger.getAttribute("data-open-modal"));
            }
            const tabBtn = e.target.closest("[data-tab-target]");
            if (tabBtn) {
                const group = tabBtn.getAttribute("data-tab-group") || "default";
                const target = tabBtn.getAttribute("data-tab-target");
                document.querySelectorAll('[data-tab-group="' + group + '"][data-tab-target]').forEach((b) => {
                    b.classList.toggle("is-active", b === tabBtn);
                });
                document.querySelectorAll('[data-tab-panel="' + group + '"]').forEach((panel) => {
                    panel.hidden = panel.id !== target;
                });
            }
        });
    }

    function hydrateIcons() {
        if (global.lucide && typeof global.lucide.createIcons === "function") {
            global.lucide.createIcons();
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        initSidebar();
        initModalsAndTabs();
        hydrateIcons();
    });

    global.SiwmsApp = {
        url,
        api,
        notify,
        escapeHtml,
        formatNgn,
        formatQty,
        statusBadge,
        openModal,
        closeModal,
        confirm: confirmAction,
        hydrateIcons,
    };
})(window);
