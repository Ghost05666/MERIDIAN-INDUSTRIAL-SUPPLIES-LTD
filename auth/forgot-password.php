<?php
/**
 * Meridian SIWMS - Forgot Password Page
 *
 * Layer: Presentation / Authentication
 *
 * Purpose:
 * Renders the split-screen password recovery page matching the Meridian SIWMS sign-in UI.
 *
 * Expected functionality:
 * - Collect the operator's registered email address for password recovery
 * - Validate email input and submit reset requests to api/auth.php
 * - Provide navigation back to the sign-in page and display the shared showcase panel
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password &mdash; Meridian SIWMS</title>
    <link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
    <main class="auth-shell">
        <section class="auth-form-panel" aria-label="Password reset form">
            <div class="auth-form-spacer" aria-hidden="true"></div>

            <div class="auth-form-container">
                <header class="auth-brand">
                    <div class="auth-brand-badge">
                        <img src="../assets/images/brand-mark.svg" alt="Meridian SIWMS logo" width="26" height="26">
                    </div>
                    <h1 class="auth-title">Reset your password</h1>
                    <p class="auth-subtitle">Enter your work email to receive recovery instructions.</p>
                </header>

                <form class="auth-form" id="forgot-password-form" action="../api/auth.php" method="post" novalidate>
                    <div class="auth-status-banner" id="auth-status-banner" role="status" hidden></div>

                    <div class="auth-field">
                        <label class="auth-label" for="auth-email">Email</label>
                        <input
                            class="auth-input"
                            id="auth-email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            placeholder="operator@meridian-supplies.com"
                            required
                        >
                        <div class="auth-inline-error" id="auth-email-error" role="alert" hidden>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm1 15h-2v-2h2Zm0-4h-2V7h2Z" />
                            </svg>
                            <span></span>
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-btn" id="auth-submit-btn">Send reset link</button>
                </form>

                <div class="auth-secondary-action">
                    <a class="auth-link" href="login.php">Back to sign in</a>
                </div>
            </div>

            <footer class="auth-legal-footer">
                Protected by Meridian Industrial Supplies Ltd. <span class="auth-legal-note">Warehouse WH1 Access Policy</span>.
            </footer>
        </section>

        <?php require __DIR__ . '/_showcase.php'; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
    <script src="../assets/js/notifications.js" defer></script>
    <script src="../assets/js/auth.js" defer></script>
</body>
</html>
