/**
 * Meridian SIWMS - Unbox Layout Interactions
 *
 * Layer: Frontend / JavaScript
 */

(function () {
    "use strict";

    const LOCATION_CODE_REGEX = /^WH1-Z(0[1-9]|10)-A\d{2}-R\d{2}-S\d{2}-B\d{2}$/;

    function isReducedMotion() {
        return Boolean(
            window.matchMedia &&
            window.matchMedia("(prefers-reduced-motion: reduce)").matches
        );
    }

    function runEntranceAnimation() {
        if (isReducedMotion() || !window.gsap) {
            return;
        }

        const targets = document.querySelectorAll("[data-hero-enter]");
        if (targets.length === 0) {
            return;
        }

        window.gsap.fromTo(
            targets,
            { opacity: 0, y: 18 },
            {
                opacity: 1,
                y: 0,
                duration: 0.5,
                stagger: 0.07,
                ease: "expo.out",
                clearProps: "transform,opacity"
            }
        );
    }

    function initLookupTabs() {
        const tabButtons = document.querySelectorAll("[data-lookup-tab]");
        const panels = document.querySelectorAll("[data-lookup-panel]");
        if (tabButtons.length === 0 || panels.length === 0) {
            return;
        }

        tabButtons.forEach(function (btn) {
            btn.addEventListener("click", function () {
                const target = btn.getAttribute("data-lookup-tab");
                tabButtons.forEach(function (other) {
                    const active = other === btn;
                    other.classList.toggle("is-active", active);
                    other.setAttribute("aria-selected", String(active));
                });

                panels.forEach(function (panel) {
                    panel.hidden = panel.getAttribute("data-lookup-panel") !== target;
                });
            });
        });
    }

    function initZoneInspector() {
        const dataEl = document.getElementById("wh1-zones-data");
        if (!dataEl) {
            return;
        }

        let zones = [];
        try {
            zones = JSON.parse(dataEl.textContent || "[]");
        } catch (_err) {
            return;
        }

        const zoneMap = new Map();
        zones.forEach(function (zone) {
            if (zone && zone.zone_code) {
                zoneMap.set(zone.zone_code, zone);
            }
        });

        const tabButtons = document.querySelectorAll("[data-zone-tab]");
        const codeEl = document.getElementById("inspector-zone-code");
        const nameEl = document.getElementById("inspector-zone-name");
        const descEl = document.getElementById("inspector-zone-desc");
        const locEl = document.getElementById("inspector-location-code");
        const typeEl = document.getElementById("inspector-location-type");

        function selectZone(zoneCode) {
            const zone = zoneMap.get(zoneCode);
            if (!zone) {
                return;
            }

            tabButtons.forEach(function (btn) {
                const active = btn.getAttribute("data-zone-tab") === zoneCode;
                btn.classList.toggle("is-active", active);
                btn.setAttribute("aria-selected", String(active));
            });

            if (codeEl) {
                codeEl.textContent = "WH1 / " + zone.zone_code;
            }
            if (nameEl) {
                nameEl.textContent = zone.zone_name;
            }
            if (descEl) {
                descEl.textContent = zone.description || "";
            }
            if (locEl) {
                locEl.textContent = zone.sample_location || ("WH1-" + zone.zone_code);
            }
            if (typeEl) {
                typeEl.textContent = zone.location_type || "Standard";
            }
        }

        tabButtons.forEach(function (btn) {
            btn.addEventListener("click", function () {
                const code = btn.getAttribute("data-zone-tab");
                if (code) {
                    selectZone(code);
                }
            });
        });
    }

    function initLocationValidator() {
        const form = document.getElementById("wh1-validator-form");
        const input = document.getElementById("wh1-code-input");

        if (!form || !input) {
            return;
        }

        function notify(title, message, type) {
            if (window.SiwmsToast && typeof window.SiwmsToast.show === "function") {
                window.SiwmsToast.show({
                    type: type || "info",
                    title: title,
                    message: message
                });
            }
        }

        form.addEventListener("submit", function (event) {
            event.preventDefault();
            const raw = input.value.trim().toUpperCase();
            input.value = raw;

            if (!raw) {
                notify(
                    "Location code required",
                    "Enter a 6-tier bin code such as WH1-Z03-A02-R04-S02-B05.",
                    "warning"
                );
                input.focus();
                return;
            }

            if (!LOCATION_CODE_REGEX.test(raw)) {
                notify(
                    "Invalid WH1 location format",
                    "Use WH1-Z{01-10}-A{00}-R{00}-S{00}-B{00}, for example WH1-Z03-A02-R04-S02-B05.",
                    "error"
                );
                input.focus();
                return;
            }

            const parts = raw.split("-");
            notify(
                "Valid WH1 bin address",
                "Warehouse " + parts[0] + " · Zone " + parts[1] + " · Aisle " + parts[2] + " · Rack " + parts[3] + " · Shelf " + parts[4] + " · Bin " + parts[5] + ".",
                "success"
            );
        });
    }

    function initDemoToastTrigger() {
        const trigger = document.getElementById("wh1-toast-preview");
        if (!trigger) {
            return;
        }

        trigger.addEventListener("click", function () {
            if (!window.SiwmsToast) {
                return;
            }
            window.SiwmsToast.show({
                title: "WH1 Scan Confirmed: Putaway Logged",
                message: "ESP32 node recorded +40 units at WH1-Z03-A02-R04-S02-B05.",
                actions: [
                    {
                        label: "Dismiss",
                        onClick: function (dismiss) {
                            dismiss();
                        }
                    },
                    {
                        label: "Sign in",
                        variant: "primary",
                        onClick: function () {
                            window.location.href = "auth/login.php";
                        }
                    }
                ]
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        runEntranceAnimation();
        initLookupTabs();
        initZoneInspector();
        initLocationValidator();
        initDemoToastTrigger();
    });
})();
