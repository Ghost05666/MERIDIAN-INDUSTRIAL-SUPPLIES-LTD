/**
 * Meridian SIWMS - Notifications & Alerts
 *
 * Layer: Frontend / JavaScript
 *
 * Purpose:
 * Displays user feedback, operational warnings, and low-stock notifications in the UI.
 *
 * Expected functionality:
 * - Render dismissible toast notifications for API actions and scan results
 * - Display low-stock, quarantine, and capacity warning alerts
 * - Poll or process backend notification payloads via api.js
 */

(function (global) {
    "use strict";

    const REGION_ID = "siwms-toast-region";
    const DEFAULT_DURATION = 5500;
    const MAX_VISIBLE_TOASTS = 5;

    const DEFAULT_TITLES = {
        info: "Notification",
        success: "Success",
        warning: "Attention",
        error: "Error"
    };

    const LOGO_URL = (function () {
        const currentScript = document.currentScript || document.querySelector('script[src*="notifications.js"]');
        if (currentScript && currentScript.src) {
            try {
                return new URL("../images/brand-mark.svg", currentScript.src).href;
            } catch (_err) {
                // Fall back to relative path below
            }
        }
        return "/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/assets/images/brand-mark.svg";
    })();

    const CLOSE_ICON = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

    const activeToasts = new Map();
    let toastSequence = 0;

    function getRegion() {
        let region = document.getElementById(REGION_ID);
        if (region) {
            return region;
        }

        region = document.createElement("div");
        region.id = REGION_ID;
        region.className = "siwms-toast-region";
        region.setAttribute("aria-live", "polite");
        region.setAttribute("aria-relevant", "additions removals");
        document.body.appendChild(region);
        return region;
    }

    function normalizeType(type) {
        if (type === "success" || type === "warning" || type === "error") {
            return type;
        }
        return "info";
    }

    function isReducedMotion() {
        return Boolean(
            global.matchMedia &&
            global.matchMedia("(prefers-reduced-motion: reduce)").matches
        );
    }

    function getGsap() {
        if (isReducedMotion()) {
            return null;
        }
        return global.gsap && typeof global.gsap.fromTo === "function" ? global.gsap : null;
    }

    function capturePositions(excludeElement) {
        const snapshots = [];
        activeToasts.forEach(function (record) {
            if (!record.closing && record.element !== excludeElement && record.element.isConnected) {
                snapshots.push({
                    element: record.element,
                    top: record.element.getBoundingClientRect().top
                });
            }
        });
        return snapshots;
    }

    function animateReflow(gsapLib, snapshots) {
        if (!gsapLib || snapshots.length === 0) {
            return;
        }
        snapshots.forEach(function (item) {
            if (!item.element.isConnected) {
                return;
            }
            const nextTop = item.element.getBoundingClientRect().top;
            const deltaY = item.top - nextTop;
            if (Math.abs(deltaY) < 0.5) {
                return;
            }
            gsapLib.fromTo(
                item.element,
                { y: deltaY },
                {
                    y: 0,
                    duration: 0.36,
                    ease: "power3.out",
                    overwrite: "auto",
                    force3D: true
                }
            );
        });
    }

    function animateEnter(gsapLib, record) {
        const el = record.element;
        if (isReducedMotion()) {
            el.classList.add("is-instant");
            return;
        }

        if (!gsapLib) {
            el.classList.add("siwms-toast--css");
            void el.offsetWidth;
            global.requestAnimationFrame(function () {
                el.classList.add("is-visible");
            });
            return;
        }

        const leading = el.querySelector(".siwms-toast__leading");
        const body = el.querySelector(".siwms-toast__body");

        gsapLib.fromTo(
            el,
            {
                opacity: 0,
                y: 22,
                scale: 0.96,
                transformOrigin: "100% 100%"
            },
            {
                opacity: 1,
                y: 0,
                scale: 1,
                duration: 0.44,
                ease: "expo.out",
                force3D: true,
                overwrite: "auto"
            }
        );

        if (leading) {
            gsapLib.fromTo(
                leading,
                { opacity: 0, scale: 0.78 },
                {
                    opacity: 1,
                    scale: 1,
                    duration: 0.42,
                    delay: 0.04,
                    ease: "back.out(1.6)",
                    force3D: true,
                    overwrite: "auto"
                }
            );
        }

        if (body) {
            gsapLib.fromTo(
                body,
                { opacity: 0, y: 6 },
                {
                    opacity: 1,
                    y: 0,
                    duration: 0.34,
                    delay: 0.06,
                    ease: "power2.out",
                    force3D: true,
                    overwrite: "auto"
                }
            );
        }
    }

    function dismissToast(id) {
        const record = activeToasts.get(id);
        if (!record || record.closing) {
            return;
        }

        record.closing = true;
        if (record.timerId !== null) {
            global.clearTimeout(record.timerId);
            record.timerId = null;
        }

        const el = record.element;
        el.style.pointerEvents = "none";
        const gsapLib = getGsap();

        const removeNow = function () {
            const snapshots = gsapLib ? capturePositions(el) : [];
            if (el.parentNode) {
                el.parentNode.removeChild(el);
            }
            activeToasts.delete(id);
            if (gsapLib) {
                animateReflow(gsapLib, snapshots);
            }
        };

        if (isReducedMotion()) {
            removeNow();
            return;
        }

        if (gsapLib) {
            const leading = el.querySelector(".siwms-toast__leading");
            const body = el.querySelector(".siwms-toast__body");
            gsapLib.killTweensOf([el, leading, body].filter(Boolean));
            gsapLib.to(el, {
                opacity: 0,
                x: 18,
                y: 4,
                scale: 0.96,
                duration: 0.24,
                ease: "power2.in",
                force3D: true,
                overwrite: true,
                onComplete: removeNow
            });
            return;
        }

        el.classList.add("siwms-toast--css");
        el.classList.remove("is-visible");
        el.classList.add("is-leaving");
        el.addEventListener("transitionend", removeNow, { once: true });
        global.setTimeout(removeNow, 260);
    }

    function scheduleAutoDismiss(record) {
        if (record.duration <= 0 || record.closing) {
            return;
        }
        if (record.timerId !== null) {
            global.clearTimeout(record.timerId);
        }
        record.timerId = global.setTimeout(function () {
            dismissToast(record.id);
        }, record.duration);
    }

    function pauseAutoDismiss(record) {
        if (record.timerId !== null) {
            global.clearTimeout(record.timerId);
            record.timerId = null;
        }
    }

    function createLeadingVisual(options) {
        const leading = document.createElement("div");
        leading.className = "siwms-toast__leading";

        const img = document.createElement("img");
        if (options.avatarUrl) {
            leading.classList.add("siwms-toast__leading--avatar");
            img.className = "siwms-toast__avatar";
            img.src = options.avatarUrl;
            img.alt = options.avatarAlt || "";
        } else {
            img.className = "siwms-toast__logo";
            img.src = options.logoUrl || LOGO_URL;
            img.alt = options.logoAlt || "Meridian SIWMS";
        }

        leading.appendChild(img);
        return leading;
    }

    function showToast(rawOptions) {
        if (!document.body) {
            return null;
        }

        const options = typeof rawOptions === "string"
            ? { message: rawOptions }
            : (rawOptions || {});

        const type = normalizeType(options.type);
        const titleText = options.title !== undefined && options.title !== null && options.title !== ""
            ? String(options.title)
            : DEFAULT_TITLES[type];
        const messageText = options.message !== undefined && options.message !== null
            ? String(options.message)
            : "";

        if (!titleText && !messageText) {
            return null;
        }

        const id = "siwms-toast-" + (++toastSequence);
        const duration = typeof options.duration === "number" ? options.duration : DEFAULT_DURATION;
        const dismissible = options.dismissible !== false;

        const toast = document.createElement("section");
        toast.id = id;
        toast.className = "siwms-toast siwms-toast--" + type;
        toast.setAttribute("data-type", type);
        toast.setAttribute("role", type === "error" || type === "warning" ? "alert" : "status");
        toast.setAttribute("aria-atomic", "true");

        toast.appendChild(createLeadingVisual(options));

        const body = document.createElement("div");
        body.className = "siwms-toast__body";

        if (titleText) {
            const title = document.createElement("h4");
            title.className = "siwms-toast__title";
            title.textContent = titleText;
            body.appendChild(title);
        }

        if (messageText) {
            const message = document.createElement("p");
            message.className = "siwms-toast__message";
            message.textContent = messageText;
            body.appendChild(message);
        }

        if (Array.isArray(options.actions) && options.actions.length > 0) {
            const actionsRow = document.createElement("div");
            actionsRow.className = "siwms-toast__actions";

            options.actions.forEach(function (action) {
                if (!action || !action.label) {
                    return;
                }
                const btn = document.createElement("button");
                btn.type = "button";
                btn.className = "siwms-toast__action" +
                    (action.variant === "primary" ? " siwms-toast__action--primary" : "");
                btn.textContent = String(action.label);
                btn.addEventListener("click", function () {
                    if (typeof action.onClick === "function") {
                        action.onClick(function () {
                            dismissToast(id);
                        });
                    } else {
                        dismissToast(id);
                    }
                });
                actionsRow.appendChild(btn);
            });

            if (actionsRow.childElementCount > 0) {
                body.appendChild(actionsRow);
            }
        }

        toast.appendChild(body);

        if (dismissible) {
            const closeBtn = document.createElement("button");
            closeBtn.type = "button";
            closeBtn.className = "siwms-toast__close";
            closeBtn.setAttribute("aria-label", "Dismiss notification");
            closeBtn.innerHTML = CLOSE_ICON;
            closeBtn.addEventListener("click", function () {
                dismissToast(id);
            });
            toast.appendChild(closeBtn);
        } else {
            const spacer = document.createElement("span");
            spacer.setAttribute("aria-hidden", "true");
            toast.appendChild(spacer);
        }

        const region = getRegion();
        if (activeToasts.size >= MAX_VISIBLE_TOASTS) {
            const oldestKey = activeToasts.keys().next().value;
            if (oldestKey) {
                dismissToast(oldestKey);
            }
        }

        const record = {
            id: id,
            element: toast,
            duration: duration,
            timerId: null,
            closing: false
        };

        toast.addEventListener("mouseenter", function () {
            pauseAutoDismiss(record);
        });
        toast.addEventListener("mouseleave", function () {
            scheduleAutoDismiss(record);
        });
        toast.addEventListener("focusin", function () {
            pauseAutoDismiss(record);
        });
        toast.addEventListener("focusout", function () {
            scheduleAutoDismiss(record);
        });

        activeToasts.set(id, record);

        const gsapLib = getGsap();
        const snapshots = gsapLib ? capturePositions(toast) : [];
        region.appendChild(toast);

        if (gsapLib) {
            animateReflow(gsapLib, snapshots);
        }
        animateEnter(gsapLib, record);

        scheduleAutoDismiss(record);
        return id;
    }

    function createTypedHelper(type) {
        return function (titleOrMessage, messageOrOptions, extraOptions) {
            if (typeof titleOrMessage === "object" && titleOrMessage !== null) {
                return showToast(Object.assign({}, titleOrMessage, { type: type }));
            }

            if (typeof messageOrOptions === "string") {
                return showToast(Object.assign({}, extraOptions || {}, {
                    type: type,
                    title: titleOrMessage,
                    message: messageOrOptions
                }));
            }

            const options = typeof messageOrOptions === "object" && messageOrOptions !== null
                ? messageOrOptions
                : {};

            return showToast(Object.assign({}, options, {
                type: type,
                title: options.title || DEFAULT_TITLES[type],
                message: titleOrMessage
            }));
        };
    }

    function clearToasts() {
        Array.from(activeToasts.keys()).forEach(dismissToast);
    }

    global.addEventListener("siwms:toast", function (event) {
        if (event && event.detail) {
            showToast(event.detail);
        }
    });

    const api = {
        show: showToast,
        info: createTypedHelper("info"),
        success: createTypedHelper("success"),
        warning: createTypedHelper("warning"),
        error: createTypedHelper("error"),
        dismiss: dismissToast,
        clear: clearToasts
    };

    global.SiwmsToast = api;
    global.MeridianNotifications = api;
})(window);

