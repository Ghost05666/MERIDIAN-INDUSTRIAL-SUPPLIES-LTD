<?php
/**
 * Meridian SIWMS - Operator Sign-In Page
 * Follows design.md split-screen OKLCH steel aesthetic & Apple HIG form ergonomics.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (getCurrentUser() !== null) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= h(csrfToken()) ?>">
    <title>Sign In &mdash; <?= h(SIWMS_APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= h(appUrl('assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= h(appUrl('assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= h(appUrl('assets/css/auth.css')) ?>">
</head>
<body>
    <main class="auth-shell">
        <section class="auth-form-panel" aria-label="Sign in form">
            <div class="auth-form-spacer" aria-hidden="true"></div>

            <div class="auth-form-container">
                <header class="auth-brand">
                    <div class="auth-brand-badge">
                        <img src="<?= h(appUrl('assets/images/brand-mark.svg')) ?>" alt="Meridian Industrial Supplies Ltd. logo" width="38" height="38">
                    </div>
                    <h1 class="auth-title">Welcome to Meridian SIWMS</h1>
                    <p class="auth-subtitle">Sign in to access Meridian Industrial Supplies Ltd. warehouse operations.</p>
                </header>

                <form class="auth-form" id="login-form" action="<?= h(appUrl('api/auth.php')) ?>" method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                    <div class="auth-status-banner" id="auth-status-banner" role="status" hidden></div>

                    <div class="auth-field">
                        <label class="auth-label" for="auth-email">Username or Work Email</label>
                        <input
                            class="auth-input"
                            id="auth-email"
                            name="email"
                            type="text"
                            autocomplete="username"
                            placeholder="admin@meridianindustrial.ng or admin"
                            required
                        >
                        <div class="auth-inline-error" id="auth-email-error" role="alert" hidden>
                            <span></span>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-label" for="auth-password">Password</label>
                        <div class="auth-input-wrap">
                            <input
                                class="auth-input auth-input--with-toggle"
                                id="auth-password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                placeholder="Enter your password"
                                required
                            >
                            <button
                                type="button"
                                class="auth-password-toggle"
                                id="toggle-password"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                <svg class="icon-eye" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg class="icon-eye-off" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                                    <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
                                    <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
                                    <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
                                    <path d="m2 2 20 20" />
                                </svg>
                            </button>
                        </div>
                        <div class="auth-inline-error" id="auth-password-error" role="alert" hidden>
                            <span></span>
                        </div>
                    </div>

                    <div class="auth-meta-row">
                        <label class="auth-checkbox-label">
                            <input class="auth-checkbox" type="checkbox" name="remember_me" id="auth-remember">
                            <span>Remember me</span>
                        </label>
                        <a class="auth-link" href="<?= h(appUrl('auth/forgot-password.php')) ?>">Forgot password?</a>
                    </div>

                    <button type="submit" class="auth-submit-btn" id="auth-submit-btn">Sign in</button>
                </form>

                <div class="auth-secondary-action">
                    <button type="button" class="auth-help-trigger" id="auth-help-trigger" aria-expanded="false" aria-controls="auth-help-box">
                        Local demo accounts &amp; sign-in help
                    </button>
                    <div class="auth-help-box" id="auth-help-box" hidden>
                        <strong>Simulated Local Accounts (Password: Meridian@2026)</strong><br>
                        Admin: <code>admin</code> &middot; Receiving/QC: <code>qc_lead</code> &middot; Operator: <code>operator</code><br>
                        Dispatch Rider: <code>rider</code> &middot; Procurement: <code>procurement</code><br>
                        Production: <code>production</code> &middot; Auditor: <code>auditor</code>
                    </div>
                </div>
            </div>

            <footer class="auth-legal-footer">
                Protected by <?= h(SIWMS_COMPANY_NAME) ?> &middot; <span class="auth-legal-note">Lagos Central Warehouse Access Policy</span>.
            </footer>
        </section>

        <?php require __DIR__ . '/auth/_showcase.php'; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="<?= h(appUrl('assets/js/notifications.js')) ?>" defer></script>
    <script src="<?= h(appUrl('assets/js/auth.js')) ?>" defer></script>
</body>
</html>
