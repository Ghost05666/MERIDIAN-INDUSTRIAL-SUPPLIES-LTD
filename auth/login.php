<?php
/**
 * Meridian SIWMS - User Sign In Page
 *
 * Layer: Presentation / Authentication
 *
 * Purpose:
 * Renders the split-screen sign-in interface for Meridian Industrial Supplies Ltd.
 *
 * Expected functionality:
 * - Offer SSO sign-in options (Google, Microsoft) alongside email and password login
 * - Provide password visibility toggling, remember-me option, and password reset link
 * - Display inline field validation errors and submit credentials to api/auth.php
 * - Render the shared Meridian SIWMS capabilities showcase panel
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In &mdash; Meridian SIWMS</title>
    <link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
    <main class="auth-shell">
        <section class="auth-form-panel" aria-label="Sign in form">
            <div class="auth-form-spacer" aria-hidden="true"></div>

            <div class="auth-form-container">
                <header class="auth-brand">
                    <div class="auth-brand-badge">
                        <img src="../assets/images/brand-mark.svg" alt="Meridian SIWMS logo" width="26" height="26">
                    </div>
                    <h1 class="auth-title">Welcome to Meridian SIWMS</h1>
                    <p class="auth-subtitle">Sign in to access Warehouse WH1 operations.</p>
                </header>

                <div class="auth-sso-group">
                    <button type="button" class="auth-sso-btn" data-sso-provider="google">
                        <span class="auth-sso-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4" />
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853" />
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05" />
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335" />
                            </svg>
                        </span>
                        <span>Sign in with Google</span>
                    </button>

                    <button type="button" class="auth-sso-btn" data-sso-provider="microsoft">
                        <span class="auth-sso-icon" aria-hidden="true">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none">
                                <rect x="2" y="2" width="9" height="9" fill="#F25022" />
                                <rect x="13" y="2" width="9" height="9" fill="#7FBA00" />
                                <rect x="2" y="13" width="9" height="9" fill="#00A4EF" />
                                <rect x="13" y="13" width="9" height="9" fill="#FFB900" />
                            </svg>
                        </span>
                        <span>Sign in with Microsoft</span>
                    </button>
                </div>

                <div class="auth-divider" aria-hidden="true">OR</div>

                <form class="auth-form" id="login-form" action="../api/auth.php" method="post" novalidate>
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
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm1 15h-2v-2h2Zm0-4h-2V7h2Z" />
                            </svg>
                            <span></span>
                        </div>
                    </div>

                    <div class="auth-meta-row">
                        <label class="auth-checkbox-label">
                            <input class="auth-checkbox" type="checkbox" name="remember_me" id="auth-remember">
                            <span>Remember me</span>
                        </label>
                        <a class="auth-link" href="forgot-password.php">Forgot password?</a>
                    </div>

                    <button type="submit" class="auth-submit-btn" id="auth-submit-btn">Continue</button>
                </form>

                <div class="auth-secondary-action">
                    <button type="button" class="auth-help-trigger" id="auth-help-trigger" aria-expanded="false" aria-controls="auth-help-box">
                        Have trouble signing in?
                    </button>
                    <div class="auth-help-box" id="auth-help-box" hidden>
                        Use your Meridian Industrial Supplies Ltd. work email. If your WH1 operator account is locked or not yet provisioned, contact your warehouse administrator.
                    </div>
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
