<?php
/**
 * Meridian SIWMS - Application Security Hardening Layer
 *
 * Addresses common web & vibe-coded application vulnerabilities:
 * - Strict HTTP security headers (CSP, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy)
 * - No-cache headers on dynamic responses (prevents back-button data exposure after logout)
 * - Persistent IP/identifier brute-force rate limiting for auth & sensitive endpoints
 * - CSV formula injection (Excel/DDE) neutralization
 * - Safe exception handling that never leaks raw SQL/PDO details to clients
 * - Password strength validation
 */

declare(strict_types=1);

/**
 * Emits hardened HTTP security headers on every non-CLI request.
 */
function sendSecurityHeaders(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header_remove('X-Powered-By');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Permitted-Cross-Domain-Policies: none');
    header('Permissions-Policy: geolocation=(), microphone=(), payment=(), usb=(), camera=(self)');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
    header('Pragma: no-cache');

    // Content Security Policy allowing self-hosted assets + pinned jsDelivr libraries (Chart.js, Lucide, Three.js, GSAP, html5-qrcode)
    $csp = implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline'",
        "img-src 'self' data: blob:",
        "font-src 'self' data:",
        "connect-src 'self'",
        "media-src 'self' blob:",
        "object-src 'none'",
        "base-uri 'self'",
        "frame-ancestors 'none'",
        "form-action 'self'",
    ]);
    header('Content-Security-Policy: ' . $csp);

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/**
 * Returns the client's IP address for rate-limiting and audit logging.
 */
function getClientIp(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

/**
 * Resolves the private directory used for rate-limit buckets.
 */
function rateLimitDir(): string
{
    $dir = sys_get_temp_dir() . '/siwms_ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

/**
 * Checks whether a rate-limit bucket is currently exceeded.
 * Returns ['allowed' => bool, 'retry_after' => int, 'attempts' => int].
 */
function checkRateLimit(string $bucketKey, int $maxAttempts = 5, int $windowSeconds = 900): array
{
    $file = rateLimitDir() . '/' . hash('sha256', $bucketKey) . '.json';
    $now = time();
    $attempts = [];

    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $attempts = array_values(array_filter(
                $decoded,
                static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
            ));
        }
    }

    if (count($attempts) >= $maxAttempts) {
        $oldest = (int) min($attempts);
        $retryAfter = max(1, $windowSeconds - ($now - $oldest));
        return ['allowed' => false, 'retry_after' => $retryAfter, 'attempts' => count($attempts)];
    }

    return ['allowed' => true, 'retry_after' => 0, 'attempts' => count($attempts)];
}

/**
 * Records a failed attempt against a rate-limit bucket.
 */
function recordRateLimitHit(string $bucketKey, int $windowSeconds = 900): void
{
    $file = rateLimitDir() . '/' . hash('sha256', $bucketKey) . '.json';
    $now = time();
    $attempts = [];

    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $attempts = array_values(array_filter(
                $decoded,
                static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSeconds
            ));
        }
    }

    $attempts[] = $now;
    @file_put_contents($file, json_encode($attempts), LOCK_EX);
}

/**
 * Clears a rate-limit bucket (e.g., after a successful sign-in).
 */
function clearRateLimit(string $bucketKey): void
{
    $file = rateLimitDir() . '/' . hash('sha256', $bucketKey) . '.json';
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Prevents CSV / Excel Formula Injection (DDE) by neutralising leading formula characters.
 */
function sanitizeCsvCell(mixed $value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
        return "'" . $str;
    }
    return $str;
}

/**
 * Enforces baseline password complexity (8+ characters with letters and numbers).
 */
function validatePasswordStrength(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

/**
 * Converts internal exceptions into safe API JSON errors without leaking SQL/PDO internals.
 */
function handleApiException(Throwable $e, string $fallbackMessage = 'An unexpected server error occurred.'): never
{
    error_log('[Meridian SIWMS API Error] ' . get_class($e) . ': ' . $e->getMessage());

    if ($e instanceof PDOException) {
        $sqlState = (string) $e->getCode();
        if ($sqlState === '23000') {
            $msg = str_contains($e->getMessage(), '1062')
                ? 'A record with that unique identifier already exists.'
                : 'Operation blocked by a database integrity constraint.';
            jsonResponse(false, $msg, null, 409);
        }
        jsonResponse(false, 'A database error occurred while processing your request.', null, 500);
    }

    // Domain/validation RuntimeExceptions contain deliberate user-facing business rule messages
    if ($e instanceof RuntimeException) {
        jsonResponse(false, $e->getMessage(), null, 422);
    }

    jsonResponse(false, $fallbackMessage, null, 500);
}
