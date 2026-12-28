<?php
/**
 * Meridian SIWMS - Password Recovery Page
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= h(csrfToken()) ?>">
    <title>Reset Password &mdash; <?= h(SIWMS_APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= h(appUrl('assets/images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= h(appUrl('assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= h(appUrl('assets/css/auth.css')) ?>">
</head>
<body>
    <main class="auth-shell">
        <section class="auth-form-panel" aria-label="Password reset form">
            <div class="auth-form-spacer" aria-hidden="true"></div>

            <div class="auth-form-container">
                <header class="auth-brand">
                    <div class="auth-brand-badge">
                        <img src="<?= h(appUrl('assets/images/brand-mark.svg')) ?>" alt="Meridian SIWMS logo" width="38" height="38">
                    </div>
                    <h1 class="auth-title">Reset your password</h1>
                    <p class="auth-subtitle">Enter your registered work email to generate a recovery request.</p>
                </header>

                <form class="auth-form" id="forgot-password-form" action="<?= h(appUrl('api/auth.php')) ?>" method="post" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                    <div class="auth-status-banner" id="auth-status-banner" role="status" hidden></div>

                    <div class="auth-field">
                        <label class="auth-label" for="auth-email">Work Email</label>
                        <input
                            class="auth-input"
                            id="auth-email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            placeholder="admin@meridianindustrial.ng"
                            required
                        >
                        <div class="auth-inline-error" id="auth-email-error" role="alert" hidden>
                            <span></span>
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-btn" id="auth-submit-btn">Send recovery link</button>
                </form>

                <div class="auth-secondary-action">
                    <a class="auth-link" href="<?= h(appUrl('login.php')) ?>">Back to sign in</a>
                </div>
            </div>

            <footer class="auth-legal-footer">
                Protected by <?= h(SIWMS_COMPANY_NAME) ?> &middot; <span class="auth-legal-note">Lagos Central Warehouse Access Policy</span>.
            </footer>
        </section>

        <?php require __DIR__ . '/_showcase.php'; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="<?= h(appUrl('assets/js/notifications.js')) ?>" defer></script>
    <script src="<?= h(appUrl('assets/js/auth.js')) ?>" defer></script>
</body>
</html>
