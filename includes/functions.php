<?php
/**
 * Meridian SIWMS - Shared Utility, Formatting, Ledger & Business Logic Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function h(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatQty(float|int|string $value): string
{
    $num = (float) $value;
    return floor($num) === $num ? number_format($num, 0) : number_format($num, 2);
}

function formatNgn(float|int|string $amount): string
{
    return SIWMS_CURRENCY_SYMBOL . number_format((float) $amount, 2);
}

function userInitials(string $fullName): string
{
    $initials = '';
    foreach (preg_split('/\s+/', trim($fullName)) ?: [] as $part) {
        if ($part !== '' && $part[0] !== '[') {
            $initials .= strtoupper(substr($part, 0, 1));
        }
    }
    return substr($initials !== '' ? $initials : 'MS', 0, 2);
}

function jsonResponse(bool $success, string $message, mixed $data = null, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data ?? (object) [],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return is_array($_POST) ? $_POST : [];
}

function generateReference(string $prefix): string
{
    $rand = strtoupper(bin2hex(random_bytes(3)));
    return sprintf('%s-%s-%s', strtoupper($prefix), date('Ymd'), $rand);
}

function logAudit(
    PDO $pdo,
    ?int $userId,
    string $action,
    string $moduleName,
    ?string $entityType = null,
    ?int $entityId = null,
    ?string $details = null
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, module_name, entity_type, entity_id, details, ip_address)
         VALUES (:user_id, :action, :module_name, :entity_type, :entity_id, :details, :ip)'
    );
    $stmt->execute([
        'user_id'     => $userId,
        'action'      => $action,
        'module_name' => $moduleName,
        'entity_type' => $entityType,
        'entity_id'   => $entityId,
        'details'     => $details,
        'ip'          => (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
    ]);
}

/**
 * Recalculates a storage location's current_utilisation and Full/Active status from live stock_balances.
 */
function syncLocationUtilisation(PDO $pdo, int $locationId): void
{
    $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(quantity_on_hand), 0) FROM stock_balances WHERE location_id = :loc');
    $sumStmt->execute(['loc' => $locationId]);
    $total = (float) $sumStmt->fetchColumn();

    $locStmt = $pdo->prepare('SELECT storage_capacity, status FROM locations WHERE location_id = :loc FOR UPDATE');
    $locStmt->execute(['loc' => $locationId]);
    $loc = $locStmt->fetch();
    if (!$loc) {
        return;
    }

    $status = (string) $loc['status'];
    if ($status === 'Active' || $status === 'Full') {
        $status = $total >= (float) $loc['storage_capacity'] ? 'Full' : 'Active';
    }

    $upd = $pdo->prepare(
        'UPDATE locations SET current_utilisation = :util, status = :status WHERE location_id = :loc'
    );
    $upd->execute([
        'util'   => $total,
        'status' => $status,
        'loc'    => $locationId,
    ]);
}

/**
 * Validates that a destination location is Active and has sufficient remaining capacity.
 */
function assertLocationCapacity(PDO $pdo, int $locationId, float $incomingQty): array
{
    $stmt = $pdo->prepare(
        'SELECT l.location_id, l.location_code, l.storage_capacity, l.current_utilisation, l.status, z.zone_code, z.zone_name
         FROM locations l
         INNER JOIN zones z ON z.zone_id = l.zone_id
         WHERE l.location_id = :loc
         FOR UPDATE'
    );
    $stmt->execute(['loc' => $locationId]);
    $loc = $stmt->fetch();

    if (!$loc) {
        throw new RuntimeException('Selected storage location does not exist.');
    }
    if (in_array((string) $loc['status'], ['Blocked', 'Maintenance', 'Inactive'], true)) {
        throw new RuntimeException('Location ' . $loc['location_code'] . ' is currently ' . $loc['status'] . ' and cannot accept stock.');
    }

    $remaining = (float) $loc['storage_capacity'] - (float) $loc['current_utilisation'];
    if ($incomingQty > $remaining + 0.0001) {
        throw new RuntimeException(
            sprintf(
                'Capacity exceeded at %s. Remaining capacity: %s, requested: %s.',
                $loc['location_code'],
                formatQty(max(0, $remaining)),
                formatQty($incomingQty)
            )
        );
    }

    return $loc;
}

/**
 * Atomically adjusts a stock_balances slot with strict non-negative stock guards.
 * Must be called inside dbTransaction().
 */
function adjustStockBalance(
    PDO $pdo,
    int $productId,
    int $locationId,
    ?int $batchId,
    float $deltaOnHand = 0.0,
    float $deltaReserved = 0.0,
    float $deltaDamaged = 0.0,
    float $deltaQuarantined = 0.0
): void {
    $batchKey = 'DEFAULT';
    if ($batchId !== null && $batchId > 0) {
        $bStmt = $pdo->prepare('SELECT batch_number FROM batches WHERE batch_id = :bid');
        $bStmt->execute(['bid' => $batchId]);
        $bn = $bStmt->fetchColumn();
        if (is_string($bn) && $bn !== '') {
            $batchKey = $bn;
        }
    }

    $sel = $pdo->prepare(
        'SELECT balance_id, quantity_on_hand, reserved_qty, damaged_qty, quarantined_qty
         FROM stock_balances
         WHERE product_id = :pid AND location_id = :loc AND batch_key = :bkey
         FOR UPDATE'
    );
    $sel->execute([
        'pid'  => $productId,
        'loc'  => $locationId,
        'bkey' => $batchKey,
    ]);
    $row = $sel->fetch();

    $newOnHand      = round(((float) ($row['quantity_on_hand'] ?? 0)) + $deltaOnHand, 3);
    $newReserved    = round(((float) ($row['reserved_qty'] ?? 0)) + $deltaReserved, 3);
    $newDamaged     = round(((float) ($row['damaged_qty'] ?? 0)) + $deltaDamaged, 3);
    $newQuarantined = round(((float) ($row['quarantined_qty'] ?? 0)) + $deltaQuarantined, 3);

    if ($newOnHand < -0.0001 || $newReserved < -0.0001 || $newDamaged < -0.0001 || $newQuarantined < -0.0001) {
        throw new RuntimeException('Operation rejected: inventory quantity cannot become negative.');
    }

    $newOnHand      = max(0.0, $newOnHand);
    $newReserved    = max(0.0, $newReserved);
    $newDamaged     = max(0.0, $newDamaged);
    $newQuarantined = max(0.0, $newQuarantined);

    if ($newOnHand + 0.0001 < ($newReserved + $newDamaged + $newQuarantined)) {
        throw new RuntimeException('Operation rejected: available stock is insufficient (stock is reserved, damaged, or quarantined).');
    }

    if ($row) {
        $upd = $pdo->prepare(
            'UPDATE stock_balances
             SET quantity_on_hand = :oh, reserved_qty = :res, damaged_qty = :dmg, quarantined_qty = :qrn, batch_id = COALESCE(:bid, batch_id)
             WHERE balance_id = :id'
        );
        $upd->execute([
            'oh'  => $newOnHand,
            'res' => $newReserved,
            'dmg' => $newDamaged,
            'qrn' => $newQuarantined,
            'bid' => $batchId,
            'id'  => (int) $row['balance_id'],
        ]);
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO stock_balances (product_id, location_id, batch_id, batch_key, quantity_on_hand, reserved_qty, damaged_qty, quarantined_qty)
             VALUES (:pid, :loc, :bid, :bkey, :oh, :res, :dmg, :qrn)'
        );
        $ins->execute([
            'pid'  => $productId,
            'loc'  => $locationId,
            'bid'  => $batchId,
            'bkey' => $batchKey,
            'oh'   => $newOnHand,
            'res'  => $newReserved,
            'dmg'  => $newDamaged,
            'qrn'  => $newQuarantined,
        ]);
    }

    syncLocationUtilisation($pdo, $locationId);
}

/**
 * Inserts an immutable inventory movement record into inventory_transactions.
 */
function recordInventoryTransaction(
    PDO $pdo,
    string $type,
    int $productId,
    float $quantity,
    string $direction,
    ?int $sourceLocationId,
    ?int $destinationLocationId,
    int $performedBy,
    string $reason,
    ?string $referenceType = null,
    ?int $referenceId = null,
    ?int $batchId = null,
    ?float $unitCost = null
): string {
    if ($unitCost === null) {
        $costStmt = $pdo->prepare('SELECT standard_unit_cost FROM products WHERE product_id = :pid');
        $costStmt->execute(['pid' => $productId]);
        $unitCost = (float) $costStmt->fetchColumn();
    }

    $ref = generateReference('TXN');
    $stmt = $pdo->prepare(
        'INSERT INTO inventory_transactions (
            transaction_ref, transaction_type, product_id, batch_id, quantity, direction,
            source_location_id, destination_location_id, unit_cost, reference_type, reference_id, reason, performed_by
         ) VALUES (
            :ref, :type, :pid, :bid, :qty, :dir,
            :src, :dst, :cost, :rtype, :rid, :reason, :uid
         )'
    );
    $stmt->execute([
        'ref'    => $ref,
        'type'   => $type,
        'pid'    => $productId,
        'bid'    => $batchId,
        'qty'    => $quantity,
        'dir'    => $direction,
        'src'    => $sourceLocationId,
        'dst'    => $destinationLocationId,
        'cost'   => $unitCost,
        'rtype'  => $referenceType,
        'rid'    => $referenceId,
        'reason' => $reason,
        'uid'    => $performedBy,
    ]);

    return $ref;
}

/**
 * Finds or creates a batch record for a product.
 */
function resolveOrCreateBatch(PDO $pdo, int $productId, ?string $batchNumber, ?string $expiryDate = null, ?int $supplierId = null): ?int
{
    $clean = trim((string) $batchNumber);
    if ($clean === '') {
        return null;
    }

    $sel = $pdo->prepare('SELECT batch_id FROM batches WHERE product_id = :pid AND batch_number = :bn LIMIT 1');
    $sel->execute(['pid' => $productId, 'bn' => $clean]);
    $existing = $sel->fetchColumn();
    if ($existing !== false) {
        return (int) $existing;
    }

    $costStmt = $pdo->prepare('SELECT standard_unit_cost FROM products WHERE product_id = :pid');
    $costStmt->execute(['pid' => $productId]);
    $unitCost = (float) $costStmt->fetchColumn();

    $ins = $pdo->prepare(
        'INSERT INTO batches (product_id, batch_number, expiry_date, supplier_id, unit_cost, status)
         VALUES (:pid, :bn, :exp, :sup, :cost, "Active")'
    );
    $ins->execute([
        'pid'  => $productId,
        'bn'   => $clean,
        'exp'  => ($expiryDate !== null && trim($expiryDate) !== '') ? $expiryDate : null,
        'sup'  => $supplierId,
        'cost' => $unitCost,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Generates an alert notification if an unacknowledged one for the same entity/type does not already exist.
 */
function createNotificationIfMissing(
    PDO $pdo,
    string $alertType,
    string $severity,
    string $title,
    string $message,
    ?string $entityType = null,
    ?int $entityId = null
): void {
    $check = $pdo->prepare(
        'SELECT notification_id FROM notifications
         WHERE alert_type = :type AND entity_type <=> :etype AND entity_id <=> :eid AND is_acknowledged = 0
         LIMIT 1'
    );
    $check->execute([
        'type'  => $alertType,
        'etype' => $entityType,
        'eid'   => $entityId,
    ]);
    if ($check->fetchColumn() !== false) {
        return;
    }

    $ins = $pdo->prepare(
        'INSERT INTO notifications (alert_type, severity, title, message, entity_type, entity_id)
         VALUES (:type, :sev, :title, :msg, :etype, :eid)'
    );
    $ins->execute([
        'type'  => $alertType,
        'sev'   => $severity,
        'title' => $title,
        'msg'   => $message,
        'etype' => $entityType,
        'eid'   => $entityId,
    ]);
}

/**
 * Scans live database state to refresh operational alerts.
 */
function syncOperationalNotifications(PDO $pdo): void
{
    // 1. Low stock & out-of-stock products
    $prodRows = $pdo->query(
        'SELECT p.product_id, p.sku, p.product_name, p.reorder_level,
                COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) AS avail_qty
         FROM products p
         LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
         WHERE p.status = "Active"
         GROUP BY p.product_id, p.sku, p.product_name, p.reorder_level'
    )->fetchAll();

    foreach ($prodRows as $p) {
        $avail = (float) $p['avail_qty'];
        $reorder = (float) $p['reorder_level'];
        if ($avail <= 0) {
            createNotificationIfMissing(
                $pdo,
                'Out of Stock',
                'danger',
                'Out of Stock: ' . $p['product_name'],
                $p['sku'] . ' currently has 0 available units across all zones.',
                'product',
                (int) $p['product_id']
            );
        } elseif ($avail <= $reorder) {
            createNotificationIfMissing(
                $pdo,
                'Low Stock',
                'warning',
                'Low Stock: ' . $p['product_name'],
                $p['sku'] . ' available stock (' . formatQty($avail) . ') is at or below reorder level (' . formatQty($reorder) . ').',
                'product',
                (int) $p['product_id']
            );
        }
    }

    // 2. Locations nearing (>= 85%) or over capacity
    $locRows = $pdo->query(
        'SELECT location_id, location_code, storage_capacity, current_utilisation
         FROM locations WHERE status IN ("Active","Full")'
    )->fetchAll();

    foreach ($locRows as $loc) {
        $cap = (float) $loc['storage_capacity'];
        $util = (float) $loc['current_utilisation'];
        if ($cap <= 0) {
            continue;
        }
        $pct = ($util / $cap) * 100;
        if ($pct > 100) {
            createNotificationIfMissing(
                $pdo,
                'Over Capacity',
                'danger',
                'Over Capacity: ' . $loc['location_code'],
                sprintf('%s is at %.1f%% (%s / %s).', $loc['location_code'], $pct, formatQty($util), formatQty($cap)),
                'location',
                (int) $loc['location_id']
            );
        } elseif ($pct >= 85) {
            createNotificationIfMissing(
                $pdo,
                'Near Capacity',
                'warning',
                'Location Nearing Capacity: ' . $loc['location_code'],
                sprintf('%s is at %.1f%% (%s / %s).', $loc['location_code'], $pct, formatQty($util), formatQty($cap)),
                'location',
                (int) $loc['location_id']
            );
        }
    }

    // 3. Delayed purchase orders
    $delayedPos = $pdo->query(
        'SELECT po_id, po_number, expected_delivery_date
         FROM purchase_orders
         WHERE status IN ("Approved","Partially Received") AND expected_delivery_date < CURDATE()'
    )->fetchAll();

    foreach ($delayedPos as $po) {
        createNotificationIfMissing(
            $pdo,
            'Delayed PO',
            'warning',
            'Delayed Purchase Order: ' . $po['po_number'],
            'Expected delivery date ' . $po['expected_delivery_date'] . ' has passed.',
            'purchase_order',
            (int) $po['po_id']
        );
    }

    // 4. Overdue inspections (> 2 days pending)
    $overdueGrns = $pdo->query(
        'SELECT grn_id, grn_number, delivery_date
         FROM goods_receipts
         WHERE status IN ("Pending Inspection","Partially Inspected") AND delivery_date < DATE_SUB(CURDATE(), INTERVAL 2 DAY)'
    )->fetchAll();

    foreach ($overdueGrns as $grn) {
        createNotificationIfMissing(
            $pdo,
            'Overdue Inspection',
            'warning',
            'Overdue Quality Inspection: ' . $grn['grn_number'],
            'Received on ' . $grn['delivery_date'] . ' and still awaiting inspection completion.',
            'grn',
            (int) $grn['grn_id']
        );
    }
}

/**
 * Validates and stores uploaded images or inspection evidence files safely.
 */
function handleSecureUpload(array $file, string $subFolder, array $allowedMimes, int $maxBytes = 5242880): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed.');
    }
    if ((int) ($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Uploaded file exceeds maximum allowed size (5MB).');
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Invalid upload source.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpPath);
    if (!isset($allowedMimes[$mime])) {
        throw new RuntimeException('Unsupported file type: ' . $mime);
    }

    // Verify genuine binary signatures (prevents polyglot PHP/HTML scripts disguised as images/PDFs)
    if (str_starts_with($mime, 'image/')) {
        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false || ($imgInfo[0] ?? 0) < 1 || ($imgInfo[1] ?? 0) < 1) {
            throw new RuntimeException('Uploaded file is not a valid image.');
        }
    } elseif ($mime === 'application/pdf') {
        $fh = @fopen($tmpPath, 'rb');
        $magic = $fh ? fread($fh, 5) : '';
        if ($fh) fclose($fh);
        if ($magic !== '%PDF-') {
            throw new RuntimeException('Uploaded file is not a valid PDF document.');
        }
    }

    $ext = $allowedMimes[$mime];
    $dir = SIWMS_ROOT . '/storage/' . trim($subFolder, '/');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $fileName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $targetPath = $dir . '/' . $fileName;

    if (!move_uploaded_file($tmpPath, $targetPath)) {
        throw new RuntimeException('Failed to store uploaded file.');
    }

    return 'storage/' . trim($subFolder, '/') . '/' . $fileName;
}
