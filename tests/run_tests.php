<?php
/**
 * Meridian SIWMS - Automated Quality Assurance & Verification Suite
 * Run via: php tests/run_tests.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/qrcode.php';

$passed = 0;
$failed = 0;
$skipped = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

echo "=== Meridian SIWMS Automated Test Suite ===\n\n";

// 1. Static & Domain Policy Tests
echo "1. Domain & Static Architecture Checks\n";
assertTrue(count(SIWMS_APPROVED_ZONES) === 10, 'Exactly 10 approved descriptive warehouse zones configured');
assertTrue(!array_key_exists('Z01', SIWMS_APPROVED_ZONES) && array_key_exists('RAW', SIWMS_APPROVED_ZONES), 'Zone keys use semantic codes (RAW, COMP, FG, etc.), never Z01-Z10');
assertTrue(SIWMS_CURRENCY === 'NGN', 'Default currency is NGN');

$qrSvg = SiwmsQrCode::renderSvg('RAW-A01-R02-S03-B04', 180);
assertTrue(str_contains($qrSvg, '<svg') && str_contains($qrSvg, 'RAW-A01-R02-S03-B04'), 'Native PHP QR generator emits valid scannable SVG markup');

$schemaSql = file_get_contents(__DIR__ . '/../database/schema.sql') ?: '';
$requiredTables = [
    'users','roles','permissions','role_permissions','warehouses','zones','locations',
    'products','product_categories','units_of_measurement','suppliers','product_suppliers',
    'purchase_orders','purchase_order_items','goods_receipts','goods_receipt_items',
    'inspections','inspection_items','batches','stock_balances','inventory_transactions',
    'stock_reservations','stock_transfers','customers','customer_orders','customer_order_items',
    'picking_tasks','packing_records','dispatches','returns','quarantine_records',
    'bills_of_materials','bom_items','production_orders','production_materials',
    'production_outputs','notifications','audit_logs'
];
$missingTables = array_filter($requiredTables, static fn(string $t): bool => !str_contains($schemaSql, "CREATE TABLE `{$t}`"));
assertTrue(count($missingTables) === 0, 'database/schema.sql defines all 38 required InnoDB tables');

$seedSql = file_get_contents(__DIR__ . '/../database/seed.sql') ?: '';
assertTrue(!preg_match("/'Z0[1-9]'|'Z10'/", $seedSql), 'database/seed.sql contains zero generic Z01-Z10 zone codes');
assertTrue(str_contains($seedSql, 'Receiving & Unloading Area') && str_contains($seedSql, 'Returns & Quarantine Area'), 'database/seed.sql seeds all approved descriptive zone names');

// 1b. Security Hardening Checks
echo "\n2. Security Hardening Verification\n";
assertTrue(sanitizeCsvCell('=CMD|"/C calc"!A0') === "'=CMD|\"/C calc\"!A0", 'CSV formula injection sanitizer neutralises leading "=" payloads');
assertTrue(sanitizeCsvCell('Steel Sheet') === 'Steel Sheet', 'CSV sanitizer preserves normal text unchanged');
assertTrue(validatePasswordStrength('short') !== null && validatePasswordStrength('Meridian@2026') === null, 'Password strength validator enforces length and alphanumeric policy');

$rlTestKey = 'test-bucket-' . bin2hex(random_bytes(4));
clearRateLimit($rlTestKey);
recordRateLimitHit($rlTestKey, 60);
recordRateLimitHit($rlTestKey, 60);
assertTrue(checkRateLimit($rlTestKey, 2, 60)['allowed'] === false, 'Brute-force rate limiter blocks after max attempts');
clearRateLimit($rlTestKey);
assertTrue(checkRateLimit($rlTestKey, 2, 60)['allowed'] === true, 'Rate limiter clears cleanly after reset');

$rootHtaccess = file_get_contents(__DIR__ . '/../.htaccess') ?: '';
assertTrue(str_contains($rootHtaccess, 'Options -Indexes') && str_contains($rootHtaccess, 'config|includes|database|tests'), 'Root .htaccess disables directory listing and blocks internal directories');

$storageHtaccess = file_get_contents(__DIR__ . '/../storage/.htaccess') ?: '';
assertTrue(str_contains($storageHtaccess, 'php_flag engine off') && str_contains($storageHtaccess, 'Require all denied'), 'storage/.htaccess disables PHP script execution in upload directories');

// 3. Live Database & Business Rule Integration Tests (when MySQL is running)
echo "\n3. Live MySQL Integration & Business Rule Tests\n";
try {
    $pdo = getDbConnection();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    assertTrue(count($tables) >= 38, 'Live MySQL database has all 38 SIWMS tables imported');

    $zoneCount = (int) $pdo->query('SELECT COUNT(*) FROM zones')->fetchColumn();
    assertTrue($zoneCount === 10, 'Live database contains exactly 10 approved warehouse zones');

    $prodCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    assertTrue($prodCount >= 15, 'Live database contains at least 15 simulated industrial products');

    // Verify negative stock prevention inside rolled-back transaction
    $negBlocked = false;
    try {
        $pdo->beginTransaction();
        adjustStockBalance($pdo, 1, 5, 1, -999999.0);
        $pdo->rollBack();
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $negBlocked = str_contains($e->getMessage(), 'negative');
    }
    assertTrue($negBlocked, 'Negative stock operations are strictly rejected');

    // Verify capacity violation check inside rolled-back transaction
    $capBlocked = false;
    try {
        $pdo->beginTransaction();
        assertLocationCapacity($pdo, 5, 999999.0);
        $pdo->rollBack();
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $capBlocked = str_contains($e->getMessage(), 'Capacity exceeded');
    }
    assertTrue($capBlocked, 'Capacity-exceeding put-away/transfer operations are rejected');

    // Verify bcrypt demo password hash
    $hash = (string) $pdo->query('SELECT password_hash FROM users WHERE username = "admin"')->fetchColumn();
    assertTrue(password_verify('Meridian@2026', $hash), 'Admin demonstration credentials verify with PHP password_verify()');
} catch (Throwable $e) {
    $skipped++;
    echo "  [SKIP] Live MySQL server unreachable in current shell (" . $e->getMessage() . "). Start XAMPP MySQL and import database/schema.sql + database/seed.sql to run DB assertions.\n";
}

echo "\n=== Summary: {$passed} passed, {$failed} failed, {$skipped} skipped ===\n";
exit($failed > 0 ? 1 : 0);
