/**
 * Meridian SIWMS - Authentication Page Interactions
 *
 * Layer: Frontend / JavaScript
 *
 * Purpose:
 * Handles client-side interactivity, validation, and backend API requests
 * on the authentication pages (login.php and forgot-password.php).
 *
 * Expected functionality:
 * - Password visibility toggling with accessible ARIA attributes
 * - Inline field validation and status banner updates
 * - Form submission to api/auth.php and graceful response handling
 * - SSO button feedback, sign-in help disclosure, and showcase carousel controls
 */

(function () {
    "use strict";

    const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function notify(type, title, message, banner) {
        if (window.SiwmsToast && typeof window.SiwmsToast.show === "function") {
            if (banner) {
                banner.textContent = "";
                banner.hidden = true;
            }
            window.SiwmsToast.show({
                type: type,
                title: title,
                message: message
            });
            return;
        }

        if (banner) {
            banner.textContent = message;
            banner.classList.toggle("auth-status-banner--error", type === "error" || type === "warning");
            banner.hidden = !message;
        }
    }

    function setFieldError(input, errorContainer, message, banner) {
        if (!input) {
            return;
        }
        input.setAttribute("aria-invalid", "true");
        if (window.SiwmsToast && typeof window.SiwmsToast.show === "function") {
            if (errorContainer) {
                errorContainer.hidden = true;
            }
            notify("error", "Validation error", message, banner);
            return;
        }
        if (errorContainer) {
            const textNode = errorContainer.querySelector("span");
            if (textNode) {
                textNode.textContent = message;
            }
            errorContainer.hidden = false;
        }
    }

    function clearFieldError(input, errorContainer) {
        if (!input) {
            return;
        }
        input.removeAttribute("aria-invalid");
        if (errorContainer) {
            const textNode = errorContainer.querySelector("span");
            if (textNode) {
                textNode.textContent = "";
            }
            errorContainer.hidden = true;
        }
    }

    function setStatusBanner(banner, message, isError, title) {
        if (!message) {
            if (banner) {
                banner.textContent = "";
                banner.hidden = true;
            }
            return;
        }
        const type = isError ? "error" : "info";
        notify(type, title || (isError ? "Authentication error" : "Notice"), message, banner);
    }

    function initPasswordToggle() {
        const toggleBtn = document.getElementById("toggle-password");
        const passwordInput = document.getElementById("auth-password");
        if (!toggleBtn || !passwordInput) {
            return;
        }

        const eyeIcon = toggleBtn.querySelector(".icon-eye");
        const eyeOffIcon = toggleBtn.querySelector(".icon-eye-off");

        function syncIconState() {
            const isRevealed = passwordInput.type === "text";
            toggleBtn.setAttribute("aria-pressed", String(isRevealed));
            toggleBtn.setAttribute("aria-label", isRevealed ? "Hide password" : "Show password");
            if (eyeIcon && eyeOffIcon) {
                eyeIcon.hidden = isRevealed;
                eyeOffIcon.hidden = !isRevealed;
            }
        }

        syncIconState();

        toggleBtn.addEventListener("click", function () {
            const isHidden = passwordInput.type === "password";
            passwordInput.type = isHidden ? "text" : "password";
            syncIconState();
        });
    }

    function initHelpDisclosure() {
        const trigger = document.getElementById("auth-help-trigger");
        const box = document.getElementById("auth-help-box");
        if (!trigger || !box) {
            return;
        }

        trigger.addEventListener("click", function () {
            const nextExpanded = box.hidden;
            box.hidden = !nextExpanded;
            trigger.setAttribute("aria-expanded", String(nextExpanded));
        });
    }

    function initSsoButtons(statusBanner) {
        const buttons = document.querySelectorAll("[data-sso-provider]");
        buttons.forEach(function (button) {
            button.addEventListener("click", function () {
                const provider = button.getAttribute("data-sso-provider") || "SSO";
                const label = provider.charAt(0).toUpperCase() + provider.slice(1);
                notify(
                    "info",
                    label + " single sign-on",
                    label + " single sign-on requires backend OAuth configuration in api/auth.php.",
                    statusBanner
                );
            });
        });
    }

    async function submitAuthPayload(endpoint, payload, submitBtn, defaultLabel) {
        submitBtn.disabled = true;
        submitBtn.textContent = "Please wait...";

        try {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = (csrfMeta && csrfMeta.getAttribute("content")) || "";
            const response = await fetch(endpoint, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-Token": csrfToken
                },
                body: JSON.stringify(payload)
            });

            const rawText = await response.text();
            if (!rawText.trim()) {
                return {
                    ok: false,
                    stub: true,
                    message: "Authentication endpoint (api/auth.php) is scaffolded and awaiting backend implementation."
                };
            }

            let data = null;
            try {
                data = JSON.parse(rawText);
            } catch (_parseErr) {
                return {
                    ok: false,
                    message: "Unexpected response received from authentication server."
                };
            }

            if (!response.ok || (data && data.success === false)) {
                return {
                    ok: false,
                    field: (data && data.data && data.data.field) || (data && data.field) || null,
                    message: (data && data.message) || "Authentication failed. Please check your credentials."
                };
            }

            return {
                ok: true,
                redirect: (data && data.data && data.data.redirect) || (data && data.redirect) || "dashboard.php",
                message: (data && data.message) || "Success."
            };
        } catch (_networkErr) {
            return {
                ok: false,
                message: "Unable to reach the authentication service. Please check your network connection."
            };
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = defaultLabel;
        }
    }

    function initForms(statusBanner) {
        const loginForm = document.getElementById("login-form");
        const forgotForm = document.getElementById("forgot-password-form");
        const form = loginForm || forgotForm;
        if (!form) {
            return;
        }

        const isLogin = Boolean(loginForm);
        const emailInput = document.getElementById("auth-email");
        const emailError = document.getElementById("auth-email-error");
        const passwordInput = document.getElementById("auth-password");
        const passwordError = document.getElementById("auth-password-error");
        const rememberInput = document.getElementById("auth-remember");
        const submitBtn = document.getElementById("auth-submit-btn");
        const defaultBtnLabel = submitBtn ? submitBtn.textContent : "Continue";

        if (emailInput) {
            emailInput.addEventListener("input", function () {
                clearFieldError(emailInput, emailError);
                setStatusBanner(statusBanner, "", false);
            });
        }

        if (passwordInput) {
            passwordInput.addEventListener("input", function () {
                clearFieldError(passwordInput, passwordError);
                setStatusBanner(statusBanner, "", false);
            });
        }

        form.addEventListener("submit", async function (event) {
            event.preventDefault();
            setStatusBanner(statusBanner, "", false);

            let firstErrorMessage = "";
            const emailValue = emailInput ? emailInput.value.trim() : "";

            if (!emailValue) {
                firstErrorMessage = isLogin ? "Please enter your username or email." : "Please enter your email address.";
                if (emailInput) {
                    emailInput.setAttribute("aria-invalid", "true");
                }
            } else if (!isLogin && !EMAIL_PATTERN.test(emailValue)) {
                firstErrorMessage = "Please enter a valid email address.";
                if (emailInput) {
                    emailInput.setAttribute("aria-invalid", "true");
                }
            } else {
                clearFieldError(emailInput, emailError);
            }

            if (isLogin && passwordInput) {
                if (!passwordInput.value) {
                    if (!firstErrorMessage) {
                        firstErrorMessage = "Please enter your password.";
                    }
                    passwordInput.setAttribute("aria-invalid", "true");
                } else {
                    clearFieldError(passwordInput, passwordError);
                }
            }

            if (firstErrorMessage || !submitBtn) {
                if (firstErrorMessage) {
                    notify("warning", "Check your details", firstErrorMessage, statusBanner);
                }
                return;
            }

            const payload = isLogin
                ? {
                      action: "login",
                      email: emailValue,
                      password: passwordInput.value,
                      remember_me: Boolean(rememberInput && rememberInput.checked)
                  }
                : {
                      action: "forgot_password",
                      email: emailValue
                  };

            const result = await submitAuthPayload(
                form.getAttribute("action") || "../api/auth.php",
                payload,
                submitBtn,
                defaultBtnLabel
            );

            if (result.ok) {
                if (isLogin && result.redirect) {
                    notify("success", "Signed in", result.message, statusBanner);
                    window.location.href = result.redirect;
                } else {
                    notify("success", "Request sent", result.message, statusBanner);
                }
                return;
            }

            if (result.field === "password" && passwordInput) {
                setFieldError(passwordInput, passwordError, result.message, statusBanner);
            } else if (result.field === "email" && emailInput) {
                setFieldError(emailInput, emailError, result.message, statusBanner);
            } else {
                notify(
                    result.stub ? "info" : "error",
                    result.stub ? "Backend setup required" : "Authentication error",
                    result.message,
                    statusBanner
                );
            }
        });
    }

    function initShowcaseCarousel() {
        const carousel = document.querySelector("[data-auth-carousel]");
        const dots = document.querySelectorAll("[data-slide-target]");
        if (!carousel || dots.length === 0) {
            return;
        }

        const slides = carousel.querySelectorAll(".auth-slide");
        const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        let currentIndex = 0;
        let timerId = null;

        function showSlide(index, moveFocus) {
            currentIndex = (index + slides.length) % slides.length;
            slides.forEach(function (slide, idx) {
                const active = idx === currentIndex;
                slide.classList.toggle("is-active", active);
                slide.setAttribute("aria-hidden", String(!active));
            });
            dots.forEach(function (dot, idx) {
                const active = idx === currentIndex;
                dot.classList.toggle("is-active", active);
                dot.setAttribute("aria-selected", String(active));
                if (active && moveFocus) {
                    dot.focus();
                }
            });
        }

        function startRotation() {
            if (prefersReducedMotion) {
                return;
            }
            stopRotation();
            timerId = window.setInterval(function () {
                showSlide(currentIndex + 1, false);
            }, 6000);
        }

        function stopRotation() {
            if (timerId !== null) {
                window.clearInterval(timerId);
                timerId = null;
            }
        }

        dots.forEach(function (dot) {
            dot.addEventListener("click", function () {
                const target = Number(dot.getAttribute("data-slide-target"));
                if (!Number.isNaN(target)) {
                    showSlide(target, false);
                    startRotation();
                }
            });

            dot.addEventListener("keydown", function (event) {
                if (event.key === "ArrowRight") {
                    event.preventDefault();
                    showSlide(currentIndex + 1, true);
                    stopRotation();
                } else if (event.key === "ArrowLeft") {
                    event.preventDefault();
                    showSlide(currentIndex - 1, true);
                    stopRotation();
                }
            });
        });

        carousel.addEventListener("mouseenter", stopRotation);
        carousel.addEventListener("mouseleave", startRotation);
        startRotation();
    }

    function initCubesBackground() {
        const canvas = document.getElementById("auth-cubes-canvas");
        const panel = canvas ? canvas.closest(".auth-showcase-panel") : null;
        if (!canvas || !panel) {
            return;
        }

        const ctx = canvas.getContext("2d");
        if (!ctx) {
            return;
        }

        const prefersReducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        // Exact Aceternity UI BackgroundCubesGrid (isometric) constants & defaults
        const SIM_HZ = 120;
        const STEP = 1 / SIM_HZ;
        const BRUSH_RADIUS = 1.1;
        const PUSH_PER_CELL = 0.16;

        const cellSize = 150;
        const gap = 0.025;
        const topColor = [250, 250, 249];   // #fafaf9
        const leftColor = [231, 229, 228];  // #e7e5e4
        const rightColor = [214, 211, 209]; // #d6d3d1
        const glowColor = [168, 162, 158];  // #a8a29e
        const amplitude = 0.7;
        const speed = 7;
        const damping = 0.08;
        const idleRipples = !prefersReducedMotion;
        const idleDelay = 1.5;
        const glow = 0.5;

        const c2 = Math.min((speed / SIM_HZ) ** 2, 0.5);
        const flowDrag = -Math.log(Math.min(Math.max(damping, 1e-4), 1));
        const settleDrag = -Math.log(0.02);
        const flowPull = 0.8;
        const settlePull = 3.5;
        const SETTLE_AFTER = 0.15;
        const SETTLE_RAMP = 0.8;
        const FLAT = 0.004;

        const HALF_W = cellSize * 0.5;
        const HALF_H = cellSize / (2 * Math.sqrt(3));
        const UNIT_Y = 2 * HALF_H;
        const TILE_R = 1 - gap;
        const DRAW_W = HALF_W * TILE_R;
        const DRAW_H = HALF_H * TILE_R;
        const COL_DROP = UNIT_Y * 3.5;

        let width = 0;
        let viewHeight = 0;
        let dpr = 1;

        let size = 0;
        let height = new Float32Array(0);
        let velocity = new Float32Array(0);
        let lastHeight = new Float32Array(0);
        let glowField = new Float32Array(0);
        let displayHeight = new Float32Array(0);

        let target = null;
        let brushAt = null;
        let idleTime = 0;
        let quietTime = 0;
        let idleTimer = 0;
        let autoMode = false;
        let lastEnergy = 0;
        let awake = true;
        let accumulator = 0;
        let lastFrameTime = performance.now();
        let rafId = null;

        function clamp(val, min, max) {
            return Math.min(Math.max(val, min), max);
        }

        function smoothstep(edge0, edge1, x) {
            const t = clamp((x - edge0) / (edge1 - edge0), 0, 1);
            return t * t * (3 - 2 * t);
        }

        function mixColor(a, b, t) {
            const k = clamp(t, 0, 1);
            const r = Math.round(a[0] + (b[0] - a[0]) * k);
            const g = Math.round(a[1] + (b[1] - a[1]) * k);
            const bl = Math.round(a[2] + (b[2] - a[2]) * k);
            return "rgb(" + r + "," + g + "," + bl + ")";
        }

        function build(count) {
            size = count;
            height = new Float32Array(size * size);
            velocity = new Float32Array(size * size);
            lastHeight = new Float32Array(size * size);
            glowField = new Float32Array(size * size);
            displayHeight = new Float32Array(size * size);
        }

        function resize() {
            width = panel.clientWidth;
            viewHeight = panel.clientHeight;
            if (width <= 0 || viewHeight <= 0) {
                return;
            }
            dpr = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(viewHeight * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            const needed = Math.ceil(((width + viewHeight * 2) / cellSize) * 1.1) + 4;
            if (needed > size) {
                build(needed);
            }
            awake = true;
        }

        function brush(gx, gz, strength, radius) {
            const r = radius !== undefined ? radius : BRUSH_RADIUS;
            const reach = Math.ceil(r * 3);
            const inv = 1 / (2 * r * r);
            const ci = Math.round(gx);
            const cj = Math.round(gz);

            for (let i = Math.max(1, ci - reach); i <= Math.min(size - 2, ci + reach); i += 1) {
                for (let j = Math.max(1, cj - reach); j <= Math.min(size - 2, cj + reach); j += 1) {
                    const dx = i - gx;
                    const dz = j - gz;
                    velocity[i * size + j] -= strength * Math.exp(-(dx * dx + dz * dz) * inv);
                }
            }
            awake = true;
        }

        function onPointerMove(event) {
            const rect = panel.getBoundingClientRect();
            const px = event.clientX - rect.left;
            const py = event.clientY - rect.top;
            if (px < 0 || px > rect.width || py < 0 || py > rect.height) {
                target = null;
                brushAt = null;
                return;
            }

            // Exact inverse of orthographic (1,1,1) projection onto y = 0 ground plane
            const dx = (px - width * 0.5) / HALF_W;
            const dy = (py - viewHeight * 0.5) / HALF_H;
            const half = (size - 1) * 0.5;
            target = {
                x: (dx + dy) * 0.5 + half,
                z: (dy - dx) * 0.5 + half
            };
            idleTime = 0;
            quietTime = 0;
            autoMode = false;
        }

        function applyPointer() {
            if (!target) {
                return;
            }
            if (!brushAt) {
                brushAt = { x: target.x, z: target.z };
                return;
            }
            const dx = target.x - brushAt.x;
            const dz = target.z - brushAt.z;
            const distance = Math.hypot(dx, dz);
            if (distance < 0.01) {
                return;
            }
            const samples = Math.ceil(distance / 0.35);
            const push = (Math.min(distance, 3) * PUSH_PER_CELL) / samples;
            for (let s = 1; s <= samples; s += 1) {
                brush(brushAt.x + (dx * s) / samples, brushAt.z + (dz * s) / samples, push);
            }
            brushAt = { x: target.x, z: target.z };
        }

        function step() {
            const ramp = autoMode ? 0 : clamp((idleTime - SETTLE_AFTER) / SETTLE_RAMP, 0, 1);
            const s = ramp * ramp * (3 - 2 * ramp);
            const keep = Math.exp(-(flowDrag + (settleDrag - flowDrag) * s) / SIM_HZ);
            const relax = Math.exp(-(flowPull + (settlePull - flowPull) * s) / SIM_HZ);
            lastHeight.set(height);

            for (let i = 1; i < size - 1; i += 1) {
                for (let j = 1; j < size - 1; j += 1) {
                    const k = i * size + j;
                    const edges = height[k - 1] + height[k + 1] + height[k - size] + height[k + size];
                    const corners =
                        height[k - size - 1] +
                        height[k - size + 1] +
                        height[k + size - 1] +
                        height[k + size + 1];
                    const laplacian = (4 * edges + corners - 20 * height[k]) / 6;
                    velocity[k] = (velocity[k] + c2 * laplacian) * keep;
                }
            }

            for (let k = 0; k < height.length; k += 1) {
                height[k] = (height[k] + velocity[k]) * relax;
            }

            for (let i = 1; i < size - 1; i += 1) {
                for (let j = 1; j < size - 1; j += 1) {
                    const k = i * size + j;
                    const energy =
                        (Math.abs(height[k]) * 4 +
                            Math.abs(height[k - 1]) +
                            Math.abs(height[k + 1]) +
                            Math.abs(height[k - size]) +
                            Math.abs(height[k + size])) /
                        8;
                    glowField[k] += (energy - glowField[k]) * (energy > glowField[k] ? 0.08 : 0.015);
                }
            }
        }

        function renderScene() {
            ctx.fillStyle = "rgb(250,250,249)";
            ctx.fillRect(0, 0, width, viewHeight);

            const half = (size - 1) * 0.5;
            const centerX = width * 0.5;
            const centerY = viewHeight * 0.5;

            for (let i = 0; i < size; i += 1) {
                const ox = i - half;
                for (let j = 0; j < size; j += 1) {
                    const oz = j - half;
                    const cx = centerX + (ox - oz) * HALF_W;
                    const baseCy = centerY + (ox + oz) * HALF_H;

                    // Cull off-screen cubes quickly
                    if (cx < -cellSize || cx > width + cellSize || baseCy < -COL_DROP || baseCy > viewHeight + COL_DROP) {
                        continue;
                    }

                    const k = i * size + j;
                    const x = displayHeight[k];
                    const blend = smoothstep(-0.6, 0.6, x);
                    const vHeight = x * 1.5 + (Math.tanh(x) - x * 1.5) * blend;
                    const cy = baseCy - vHeight * amplitude * UNIT_Y;
                    const g = clamp(glowField[k] * glow, 0, 1);

                    // Top face color (darkens slightly in troughs, plus soft glow tint)
                    let topRgb = topColor;
                    if (vHeight < 0) {
                        const troughMix = clamp(-vHeight, 0, 1) * 0.6;
                        topRgb = [
                            topColor[0] + (leftColor[0] - topColor[0]) * troughMix,
                            topColor[1] + (leftColor[1] - topColor[1]) * troughMix,
                            topColor[2] + (leftColor[2] - topColor[2]) * troughMix
                        ];
                    }
                    const topFill = mixColor(topRgb, glowColor, g * 0.2);

                    // Top diamond
                    ctx.beginPath();
                    ctx.moveTo(cx, cy - DRAW_H);
                    ctx.lineTo(cx + DRAW_W, cy);
                    ctx.lineTo(cx, cy + DRAW_H);
                    ctx.lineTo(cx - DRAW_W, cy);
                    ctx.closePath();
                    ctx.fillStyle = topFill;
                    ctx.fill();

                    // Left face (glow concentrated near top rim)
                    const bottomY = cy + COL_DROP;
                    if (g > 0.01) {
                        const gradL = ctx.createLinearGradient(0, cy, 0, cy + UNIT_Y * 1.6);
                        gradL.addColorStop(0, mixColor(leftColor, glowColor, g * 0.6));
                        gradL.addColorStop(1, mixColor(leftColor, glowColor, g * 0.05));
                        ctx.fillStyle = gradL;
                    } else {
                        ctx.fillStyle = "rgb(231,229,228)";
                    }
                    ctx.beginPath();
                    ctx.moveTo(cx - DRAW_W, cy);
                    ctx.lineTo(cx, cy + DRAW_H);
                    ctx.lineTo(cx, bottomY + DRAW_H);
                    ctx.lineTo(cx - DRAW_W, bottomY);
                    ctx.closePath();
                    ctx.fill();

                    // Right face (glow concentrated near top rim)
                    if (g > 0.01) {
                        const gradR = ctx.createLinearGradient(0, cy, 0, cy + UNIT_Y * 1.6);
                        gradR.addColorStop(0, mixColor(rightColor, glowColor, g * 0.6));
                        gradR.addColorStop(1, mixColor(rightColor, glowColor, g * 0.05));
                        ctx.fillStyle = gradR;
                    } else {
                        ctx.fillStyle = "rgb(214,211,209)";
                    }
                    ctx.beginPath();
                    ctx.moveTo(cx, cy + DRAW_H);
                    ctx.lineTo(cx + DRAW_W, cy);
                    ctx.lineTo(cx + DRAW_W, bottomY);
                    ctx.lineTo(cx, bottomY + DRAW_H);
                    ctx.closePath();
                    ctx.fill();
                }
            }
        }

        function tick(now) {
            const delta = Math.min((now - lastFrameTime) / 1000, 0.1);
            lastFrameTime = now;

            if (!prefersReducedMotion) {
                idleTime += delta;
                quietTime = !autoMode && idleTime > SETTLE_AFTER && lastEnergy < FLAT ? quietTime + delta : 0;
                if (idleRipples && !autoMode && quietTime > idleDelay) {
                    autoMode = true;
                }
                if (autoMode) {
                    idleTimer += delta;
                    if (idleTimer > 1.8) {
                        idleTimer = 0;
                        const spread = size * 0.15;
                        brush(
                            size * 0.5 + (Math.random() - 0.5) * spread * 2,
                            size * 0.5 + (Math.random() - 0.5) * spread * 2,
                            0.28,
                            1.8
                        );
                    }
                } else {
                    idleTimer = 1.8;
                }

                applyPointer();
            }

            if (awake) {
                accumulator = Math.min(accumulator + delta, STEP * 8);
                while (accumulator >= STEP) {
                    step();
                    accumulator -= STEP;
                }

                const alpha = accumulator / STEP;
                let wave = 0;
                let light = 0;
                for (let k = 0; k < height.length; k += 1) {
                    displayHeight[k] = lastHeight[k] + (height[k] - lastHeight[k]) * alpha;
                    wave = Math.max(wave, Math.abs(height[k]), Math.abs(velocity[k]) * 20);
                    light = Math.max(light, glowField[k]);
                }

                renderScene();
                lastEnergy = wave;
                if (Math.max(wave, light) < 1e-4) {
                    awake = false;
                }
            } else {
                lastEnergy = 0;
            }

            if (!prefersReducedMotion) {
                rafId = window.requestAnimationFrame(tick);
            } else {
                rafId = null;
            }
        }

        if (!prefersReducedMotion) {
            window.addEventListener("pointermove", onPointerMove);
        }

        if (typeof ResizeObserver !== "undefined") {
            const observer = new ResizeObserver(function () {
                resize();
                if (prefersReducedMotion) {
                    renderScene();
                }
            });
            observer.observe(panel);
        } else {
            window.addEventListener("resize", function () {
                resize();
                if (prefersReducedMotion) {
                    renderScene();
                }
            });
        }

        resize();
        renderScene();
        if (!prefersReducedMotion) {
            rafId = window.requestAnimationFrame(tick);
        }
    }

    document.addEventListener("DOMContentLoaded", function () {
        const statusBanner = document.getElementById("auth-status-banner");
        initPasswordToggle();
        initHelpDisclosure();
        initSsoButtons(statusBanner);
        initForms(statusBanner);
        initShowcaseCarousel();
        initCubesBackground();
    });
})();
