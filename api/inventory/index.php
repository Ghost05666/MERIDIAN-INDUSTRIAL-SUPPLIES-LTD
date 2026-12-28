<?php
/**
 * Meridian SIWMS - Inventory Management, Stock Transfers & Adjustments REST API
 * Enforces non-negative stock, destination capacity validation, RBAC, and atomic DB transactions.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('inventory.view');

        $search = trim((string) ($_GET['search'] ?? ''));
        $zoneId = (int) ($_GET['zone_id'] ?? 0);
        $catId  = (int) ($_GET['category_id'] ?? 0);

        $where = ['sb.quantity_on_hand > 0'];
        $params = [];
        if ($search !== '') {
            $where[] = '(p.sku LIKE :q1 OR p.product_name LIKE :q2 OR l.location_code LIKE :q3 OR COALESCE(b.batch_number,"") LIKE :q4)';
            $params['q1'] = "%{$search}%";
            $params['q2'] = "%{$search}%";
            $params['q3'] = "%{$search}%";
            $params['q4'] = "%{$search}%";
        }
        if ($zoneId > 0) {
            $where[] = 'z.zone_id = :zid';
            $params['zid'] = $zoneId;
        }
        if ($catId > 0) {
            $where[] = 'p.category_id = :cid';
            $params['cid'] = $catId;
        }

        $sql = 'SELECT sb.balance_id, sb.product_id, sb.location_id, sb.batch_id,
                       sb.quantity_on_hand, sb.reserved_qty, sb.damaged_qty, sb.quarantined_qty,
                       (sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty) AS available_qty,
                       (sb.quantity_on_hand * p.standard_unit_cost) AS inventory_value_ngn,
                       p.sku, p.product_name, p.standard_unit_cost, p.reorder_level,
                       pc.category_name, u.uom_code,
                       l.location_code, z.zone_id, z.zone_code, z.zone_name,
                       b.batch_number, b.expiry_date
                FROM stock_balances sb
                INNER JOIN products p ON p.product_id = sb.product_id
                INNER JOIN product_categories pc ON pc.category_id = p.category_id
                INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
                INNER JOIN locations l ON l.location_id = sb.location_id
                INNER JOIN zones z ON z.zone_id = l.zone_id
                LEFT JOIN batches b ON b.batch_id = sb.batch_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY z.zone_id ASC, l.location_code ASC, p.sku ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $balances = $stmt->fetchAll();

        foreach ($balances as &$row) {
            $avail = (float) $row['available_qty'];
            if ((float) $row['quarantined_qty'] > 0 && $avail <= 0) {
                $row['stock_status'] = 'Quarantined';
            } elseif ((float) $row['damaged_qty'] > 0 && $avail <= 0) {
                $row['stock_status'] = 'Damaged';
            } elseif ($avail <= 0) {
                $row['stock_status'] = 'Reserved';
            } elseif ($avail <= (float) $row['reorder_level']) {
                $row['stock_status'] = 'Low Stock';
            } else {
                $row['stock_status'] = 'Available';
            }
        }

        $transactions = $pdo->query(
            'SELECT t.*, p.sku, p.product_name,
                    sl.location_code AS source_code, dl.location_code AS dest_code,
                    u.full_name AS performed_by_name
             FROM inventory_transactions t
             INNER JOIN products p ON p.product_id = t.product_id
             LEFT JOIN locations sl ON sl.location_id = t.source_location_id
             LEFT JOIN locations dl ON dl.location_id = t.destination_location_id
             INNER JOIN users u ON u.user_id = t.performed_by
             ORDER BY t.occurred_at DESC, t.transaction_id DESC
             LIMIT 100'
        )->fetchAll();

        $transfers = $pdo->query(
            'SELECT st.*, p.sku, p.product_name, sl.location_code AS source_code, dl.location_code AS dest_code, u.full_name AS performed_by_name
             FROM stock_transfers st
             INNER JOIN products p ON p.product_id = st.product_id
             INNER JOIN locations sl ON sl.location_id = st.source_location_id
             INNER JOIN locations dl ON dl.location_id = st.destination_location_id
             INNER JOIN users u ON u.user_id = st.performed_by
             ORDER BY st.transfer_id DESC
             LIMIT 50'
        )->fetchAll();

        $reorderMonitor = $pdo->query(
            'SELECT p.product_id, p.sku, p.product_name, p.reorder_level, p.reorder_quantity, p.min_stock,
                    COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) AS available_qty
             FROM products p
             LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
             WHERE p.status = "Active"
             GROUP BY p.product_id
             HAVING available_qty <= p.reorder_level
             ORDER BY available_qty ASC'
        )->fetchAll();

        $expiringBatches = $pdo->query(
            'SELECT b.*, p.sku, p.product_name, COALESCE(SUM(sb.quantity_on_hand), 0) AS on_hand
             FROM batches b
             INNER JOIN products p ON p.product_id = b.product_id
             LEFT JOIN stock_balances sb ON sb.batch_id = b.batch_id
             WHERE b.expiry_date IS NOT NULL
             GROUP BY b.batch_id
             ORDER BY b.expiry_date ASC'
        )->fetchAll();

        jsonResponse(true, 'Inventory data loaded.', [
            'balances'         => $balances,
            'transactions'     => $transactions,
            'transfers'        => $transfers,
            'reorder_monitor'  => $reorderMonitor,
            'expiring_batches' => $expiringBatches,
            'zones'            => $pdo->query('SELECT zone_id, zone_code, zone_name FROM zones ORDER BY zone_id')->fetchAll(),
            'categories'       => $pdo->query('SELECT category_id, category_name FROM product_categories ORDER BY category_name')->fetchAll(),
            'products'         => $pdo->query('SELECT product_id, sku, product_name FROM products WHERE status = "Active" ORDER BY product_name')->fetchAll(),
            'locations'        => $pdo->query('SELECT l.location_id, l.location_code, l.storage_capacity, l.current_utilisation, l.status, z.zone_code, z.zone_name FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id ORDER BY z.zone_id, l.location_code')->fetchAll(),
        ]);
    }

    if ($method === 'POST') {
        $data = readJsonInput();
        requireCsrfToken($data);
        $action = (string) ($data['action'] ?? '');

        if ($action === 'transfer') {
            $user = requireApiPermission('inventory.transfer');
            $productId = (int) ($data['product_id'] ?? 0);
            $sourceId  = (int) ($data['source_location_id'] ?? 0);
            $destId    = (int) ($data['destination_location_id'] ?? 0);
            $qty       = round((float) ($data['quantity'] ?? 0), 3);
            $reason    = trim((string) ($data['reason'] ?? ''));

            if ($productId <= 0 || $sourceId <= 0 || $destId <= 0 || $qty <= 0 || $reason === '') {
                jsonResponse(false, 'Product, source location, destination location, positive quantity, and reason are required.', null, 422);
            }
            if ($sourceId === $destId) {
                jsonResponse(false, 'Source and destination locations must be different.', null, 422);
            }

            $res = dbTransaction(function (PDO $db) use ($productId, $sourceId, $destId, $qty, $reason, $user): array {
                // Verify source available stock (quarantined/damaged/reserved cannot be transferred normally)
                $srcStmt = $db->prepare(
                    'SELECT balance_id, batch_id, (quantity_on_hand - reserved_qty - damaged_qty - quarantined_qty) AS avail
                     FROM stock_balances
                     WHERE product_id = :pid AND location_id = :loc
                     ORDER BY avail DESC LIMIT 1 FOR UPDATE'
                );
                $srcStmt->execute(['pid' => $productId, 'loc' => $sourceId]);
                $slot = $srcStmt->fetch();
                if (!$slot || (float) $slot['avail'] < $qty - 0.0001) {
                    throw new RuntimeException('Insufficient available stock at the selected source location.');
                }

                $destLoc = assertLocationCapacity($db, $destId, $qty);
                $batchId = $slot['batch_id'] ? (int) $slot['batch_id'] : null;

                adjustStockBalance($db, $productId, $sourceId, $batchId, -$qty);
                adjustStockBalance($db, $productId, $destId, $batchId, $qty);

                $trfRef = generateReference('TRF');
                $db->prepare(
                    'INSERT INTO stock_transfers (transfer_ref, product_id, batch_id, source_location_id, destination_location_id, quantity, reason, status, performed_by)
                     VALUES (:ref, :pid, :bid, :src, :dst, :qty, :reason, "Completed", :uid)'
                )->execute([
                    'ref'    => $trfRef,
                    'pid'    => $productId,
                    'bid'    => $batchId,
                    'src'    => $sourceId,
                    'dst'    => $destId,
                    'qty'    => $qty,
                    'reason' => $reason,
                    'uid'    => (int) $user['user_id'],
                ]);
                $transferId = (int) $db->lastInsertId();

                recordInventoryTransaction($db, 'Transfer', $productId, $qty, 'MOVE', $sourceId, $destId, (int) $user['user_id'], "{$trfRef}: {$reason}", 'Transfer', $transferId, $batchId);
                logAudit($db, (int) $user['user_id'], 'STOCK_TRANSFER', 'inventory', 'stock_transfer', $transferId, "{$trfRef}: Moved {$qty} units to {$destLoc['location_code']}");

                return ['transfer_ref' => $trfRef];
            });

            jsonResponse(true, 'Stock transfer ' . $res['transfer_ref'] . ' completed atomically.', $res);
        }

        if ($action === 'adjust') {
            $user = requireApiPermission('inventory.adjust');
            $productId  = (int) ($data['product_id'] ?? 0);
            $locationId = (int) ($data['location_id'] ?? 0);
            $adjType    = (string) ($data['adjustment_type'] ?? 'increase'); // increase | decrease
            $qty        = round((float) ($data['quantity'] ?? 0), 3);
            $reason     = trim((string) ($data['reason'] ?? ''));

            if ($productId <= 0 || $locationId <= 0 || $qty <= 0 || $reason === '') {
                jsonResponse(false, 'Product, location, positive quantity, and adjustment reason are required.', null, 422);
            }

            $res = dbTransaction(function (PDO $db) use ($productId, $locationId, $adjType, $qty, $reason, $user): array {
                if ($adjType === 'increase') {
                    assertLocationCapacity($db, $locationId, $qty);
                    adjustStockBalance($db, $productId, $locationId, null, $qty);
                    $txRef = recordInventoryTransaction($db, 'Adjustment', $productId, $qty, 'IN', null, $locationId, (int) $user['user_id'], 'Stock Increase: ' . $reason, 'Adjustment', null);
                } else {
                    adjustStockBalance($db, $productId, $locationId, null, -$qty);
                    $txRef = recordInventoryTransaction($db, 'Adjustment', $productId, $qty, 'OUT', $locationId, null, (int) $user['user_id'], 'Stock Decrease: ' . $reason, 'Adjustment', null);
                }

                logAudit($db, (int) $user['user_id'], 'INVENTORY_ADJUSTED', 'inventory', 'product', $productId, "{$txRef}: {$adjType} {$qty} — {$reason}");
                return ['transaction_ref' => $txRef];
            });

            jsonResponse(true, 'Inventory adjustment recorded (' . $res['transaction_ref'] . ').', $res);
        }

        jsonResponse(false, 'Unknown inventory action.', null, 400);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Inventory request failed.');
}
