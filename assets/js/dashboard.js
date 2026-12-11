/**
 * Meridian SIWMS - Dashboard Interactions
 *
 * Layer: Presentation / JavaScript
 *
 * Purpose:
 * Handles sidebar drawer navigation, ⌘K quick search shortcut, operator pagination,
 * metric mode toggles, interactive WH1 zone filtering, bin validation, and SiwmsToast alerts.
 */

(function () {
    "use strict";

    const BIN_PATTERN = /^WH1-Z(?:0[1-9]|10)-(?:A\d{2}-R\d{2}-S\d{2}-B\d{2}|[A-Z]{2,5}-\d{2})$/;

    function notify(type, title, message) {
        if (window.SiwmsToast && typeof window.SiwmsToast.show === "function") {
            window.SiwmsToast.show({
                type: type,
                title: title,
                message: message
            });
        }
    }

    function initSidebarDrawer() {
        const toggle = document.getElementById("dash-menu-toggle");
        const sidebarWrap = document.getElementById("dash-sidebar-wrap");
        const backdrop = document.getElementById("dash-backdrop");
        if (!toggle || !sidebarWrap || !backdrop) {
            return;
        }

        function setOpen(open) {
            sidebarWrap.classList.toggle("is-open", open);
            backdrop.classList.toggle("is-open", open);
            toggle.setAttribute("aria-expanded", String(open));
        }

        toggle.addEventListener("click", function () {
            setOpen(!sidebarWrap.classList.contains("is-open"));
        });

        backdrop.addEventListener("click", function () {
            setOpen(false);
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && sidebarWrap.classList.contains("is-open")) {
                setOpen(false);
                toggle.focus();
            }
        });

        document.querySelectorAll("[data-scroll-target]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const target = document.querySelector(btn.getAttribute("data-scroll-target") || "");
                document.querySelectorAll("[data-scroll-target]").forEach(function (other) {
                    other.classList.toggle("is-active", other === btn);
                });
                if (target) {
                    target.scrollIntoView({ behavior: "smooth", block: "start" });
                }
                setOpen(false);
            });
        });
    }

    function initOperatorPager() {
        const items = Array.from(document.querySelectorAll("[data-operator-item]"));
        const prevBtn = document.getElementById("dash-op-prev");
        const nextBtn = document.getElementById("dash-op-next");
        const pageLabel = document.getElementById("dash-op-page");
        if (items.length === 0 || !prevBtn || !nextBtn || !pageLabel) {
            return;
        }

        const pageSize = 4;
        const totalPages = Math.max(1, Math.ceil(items.length / pageSize));
        let currentPage = 0;

        function render() {
            const start = currentPage * pageSize;
            const end = start + pageSize;
            items.forEach(function (item, idx) {
                item.hidden = idx < start || idx >= end;
            });
            pageLabel.textContent = "Page " + (currentPage + 1) + " / " + totalPages;
            prevBtn.disabled = currentPage === 0;
            nextBtn.disabled = currentPage >= totalPages - 1;
        }

        prevBtn.addEventListener("click", function () {
            if (currentPage > 0) {
                currentPage -= 1;
                render();
            }
        });

        nextBtn.addEventListener("click", function () {
            if (currentPage < totalPages - 1) {
                currentPage += 1;
                render();
            }
        });

        render();
    }

    function initMetricSwitchers() {
        const unitValue = document.getElementById("dash-units-value");
        const unitButtons = document.querySelectorAll("[data-unit-mode]");
        if (unitValue && unitButtons.length > 0) {
            unitButtons.forEach(function (btn) {
                btn.addEventListener("click", function () {
                    const mode = btn.getAttribute("data-unit-mode") || "all";
                    const nextVal = unitValue.getAttribute("data-" + mode);
                    if (nextVal !== null) {
                        unitValue.textContent = nextVal;
                    }
                    unitButtons.forEach(function (other) {
                        other.classList.toggle("is-active", other === btn);
                    });
                });
            });
        }

        const chartButtons = document.querySelectorAll("[data-chart-mode]");
        const bars = document.querySelectorAll(".dash-bar-fill");
        if (chartButtons.length > 0 && bars.length > 0) {
            chartButtons.forEach(function (btn) {
                btn.addEventListener("click", function () {
                    const mode = btn.getAttribute("data-chart-mode") || "qty";
                    const attr = mode === "locs" ? "data-loc-pct" : "data-qty-pct";
                    bars.forEach(function (bar) {
                        const pct = bar.getAttribute(attr) || "6";
                        bar.style.height = pct + "%";
                    });
                    chartButtons.forEach(function (other) {
                        other.classList.toggle("is-active", other === btn);
                    });
                });
            });
        }
    }

    function initTableFiltering() {
        const searchInput = document.getElementById("dash-table-search");
        const zoneSelect = document.getElementById("dash-zone-filter");
        const statusSelect = document.getElementById("dash-status-filter");
        const skuSelect = document.getElementById("dash-sku-filter");
        const resetBtn = document.getElementById("dash-reset-filters");
        const countBadge = document.getElementById("dash-results-count");
        const emptyRow = document.getElementById("dash-empty-row");
        const rows = Array.from(document.querySelectorAll("[data-balance-row]"));
        const zoneButtons = document.querySelectorAll("[data-filter-zone]");

        function syncZoneButtons(activeZone) {
            zoneButtons.forEach(function (btn) {
                const code = btn.getAttribute("data-filter-zone") || "";
                const active = activeZone !== "" && code === activeZone;
                btn.classList.toggle("is-active", active);
                btn.classList.toggle("is-selected", active);
            });
        }

        function applyFilters() {
            const query = searchInput ? searchInput.value.trim().toLowerCase() : "";
            const zone = zoneSelect ? zoneSelect.value : "";
            const status = statusSelect ? statusSelect.value : "";
            const sku = skuSelect ? skuSelect.value : "";
            let visible = 0;

            rows.forEach(function (row) {
                const matchZone = !zone || row.getAttribute("data-zone") === zone;
                const matchStatus = !status || row.getAttribute("data-status") === status;
                const matchSku = !sku || row.getAttribute("data-sku") === sku;
                const matchQuery = !query || (row.getAttribute("data-search") || "").indexOf(query) !== -1;

                const show = matchZone && matchStatus && matchSku && matchQuery;
                row.hidden = !show;
                if (show) {
                    visible += 1;
                }
            });

            if (countBadge) {
                countBadge.textContent = visible + (visible === 1 ? " balance" : " balances");
            }
            if (emptyRow) {
                emptyRow.hidden = visible > 0;
            }
            syncZoneButtons(zone);
        }

        [searchInput, zoneSelect, statusSelect, skuSelect].forEach(function (control) {
            if (control) {
                control.addEventListener("input", applyFilters);
                control.addEventListener("change", applyFilters);
            }
        });

        zoneButtons.forEach(function (btn) {
            btn.addEventListener("click", function () {
                if (!zoneSelect) {
                    return;
                }
                const code = btn.getAttribute("data-filter-zone") || "";
                zoneSelect.value = zoneSelect.value === code ? "" : code;
                applyFilters();
                const tableSection = document.getElementById("balances-section");
                if (tableSection) {
                    tableSection.scrollIntoView({ behavior: "smooth", block: "nearest" });
                }
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener("click", function () {
                if (searchInput) searchInput.value = "";
                if (zoneSelect) zoneSelect.value = "";
                if (statusSelect) statusSelect.value = "";
                if (skuSelect) skuSelect.value = "";
                applyFilters();
                notify("info", "Filters cleared", "Showing all WH1 inventory balances.");
            });
        }

        const quickSearchBtn = document.getElementById("dash-quick-search");
        if (quickSearchBtn && searchInput) {
            quickSearchBtn.addEventListener("click", function () {
                searchInput.scrollIntoView({ behavior: "smooth", block: "center" });
                searchInput.focus();
            });
        }

        document.addEventListener("keydown", function (event) {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
                if (searchInput) {
                    event.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            }
        });
    }

    function initActionsAndValidator() {
        const validatorToggle = document.getElementById("dash-validator-toggle");
        const validatorBar = document.getElementById("dash-validator-bar");
        const validatorForm = document.getElementById("dash-validator-form");
        const binInput = document.getElementById("dash-bin-input");
        const alertsBtn = document.getElementById("dash-alerts-btn");

        if (validatorToggle && validatorBar) {
            validatorToggle.addEventListener("click", function () {
                const open = validatorBar.hidden;
                validatorBar.hidden = !open;
                validatorToggle.setAttribute("aria-expanded", String(open));
                if (open && binInput) {
                    binInput.focus();
                }
            });
        }

        if (validatorForm && binInput) {
            validatorForm.addEventListener("submit", function (event) {
                event.preventDefault();
                const code = binInput.value.trim().toUpperCase();
                binInput.value = code;

                if (!code) {
                    notify("warning", "Bin code required", "Enter a WH1 location code such as WH1-Z03-A02-R04-S02-B05.");
                    return;
                }
                if (!BIN_PATTERN.test(code)) {
                    notify("error", "Invalid WH1 format", "Use WH1-Z01..Z10-A00-R00-S00-B00 format for bin codes.");
                    return;
                }
                notify("success", "Valid WH1 bin address", code + " passed Warehouse WH1 6-tier verification.");
            });
        }

        if (alertsBtn) {
            alertsBtn.addEventListener("click", function () {
                const statusSelect = document.getElementById("dash-status-filter");
                if (statusSelect) {
                    statusSelect.value = "Quarantined";
                    statusSelect.dispatchEvent(new Event("change"));
                }
                const inspectionQty = alertsBtn.getAttribute("data-inspection-qty") || "0";
                const quarantineQty = alertsBtn.getAttribute("data-quarantine-qty") || "0";
                notify(
                    "warning",
                    "WH1 Hold & QC Notice",
                    inspectionQty + " units awaiting inspection and " + quarantineQty + " quarantined units."
                );
            });
        }

        document.querySelectorAll("[data-inspect-bin]").forEach(function (btn) {
            btn.addEventListener("click", function () {
                const bin = btn.getAttribute("data-inspect-bin") || "";
                const skuInfo = btn.getAttribute("data-inspect-sku") || "";
                const status = btn.getAttribute("data-inspect-status") || "";
                notify(
                    status === "Quarantined" ? "warning" : "info",
                    bin,
                    skuInfo + " · Status: " + status
                );
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        initSidebarDrawer();
        initOperatorPager();
        initMetricSwitchers();
        initTableFiltering();
        initActionsAndValidator();
    });
})();
