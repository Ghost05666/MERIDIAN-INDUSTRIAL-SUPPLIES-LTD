<?php
/**
 * Meridian SIWMS - Returns & Quarantine Management REST API
 * Enforces business rule: Returned goods ALWAYS enter Quarantine and never automatically become available stock.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('returns.manage');

        $returns = $pdo->query(
            'SELECT r.*, p.sku, p.product_name, l.location_code, c.customer_name, o.order_number, u.full_name AS received_by_name
             FROM returns r
             INNER JOIN products p ON p.product_id = r.product_id
             INNER JOIN locations l ON l.location_id = r.location_id
             LEFT JOIN customers c ON c.customer_id = r.customer_id
             LEFT JOIN customer_orders o ON o.order_id = r.order_id
             INNER JOIN users u ON u.user_id = r.received_by
             ORDER BY r.return_id DESC'
        )->fetchAll();

        $quarantines = $pdo->query(
            'SELECT q.*, p.sku, p.product_name, l.location_code, dl.location_code AS dest_code, u.full_name AS recorded_by_name
             FROM quarantine_records q
             INNER JOIN products p ON p.product_id = q.product_id
             INNER JOIN locations l ON l.location_id = q.location_id
             LEFT JOIN locations dl ON dl.location_id = q.destination_location_id
             INNER JOIN users u ON u.user_id = q.recorded_by
             ORDER BY q.quarantine_id DESC'
        )->fetchAll();

        $retLocs = $pdo->query('SELECT l.location_id, l.location_code FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id WHERE z.zone_code = "RET" AND l.status = "Active"')->fetchAll();
        $releaseLocs = $pdo->query('SELECT l.location_id, l.location_code, z.zone_name FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id WHERE z.zone_code IN ("FG","COMP","RAW") AND l.status = "Active" ORDER BY z.zone_id, l.location_code')->fetchAll();
        $products = $pdo->query('SELECT product_id, sku, product_name FROM products WHERE status = "Active" ORDER BY product_name')->fetchAll();
        $orders = $pdo->query('SELECT order_id, order_number, customer_id FROM customer_orders WHERE status IN ("Dispatched","Delivered") ORDER BY order_id DESC')->fetchAll();

        jsonResponse(true, 'Returns & quarantine records loaded.', [
            'returns'           => $returns,
            'quarantines'       => $quarantines,
            'ret_locations'     => $retLocs,
            'release_locations' => $releaseLocs,
            'products'          => $products,
            'orders'            => $orders,
        ]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('returns.manage');
        $data = readJsonInput();
        requireCsrfToken($data);
        $action = (string) ($data['action'] ?? '');

        if ($action === 'register_return') {
            $productId = (int) ($data['product_id'] ?? 0);
            $locId     = (int) ($data['location_id'] ?? 0);
            $qty       = round((float) ($data['quantity'] ?? 0), 3);
            $reason    = trim((string) ($data['return_reason'] ?? ''));
            $orderId   = ((int) ($data['order_id'] ?? 0)) ?: null;

            if ($productId <= 0 || $locId <= 0 || $qty <= 0 || $reason === '') {
                jsonResponse(false, 'Product, quarantine bay, positive quantity, and return reason are required.', null, 422);
            }

            $ref = dbTransaction(function (PDO $db) use ($productId, $locId, $qty, $reason, $orderId, $user): string {
                assertLocationCapacity($db, $locId, $qty);
                $customerId = null;
                if ($orderId !== null) {
                    $cStmt = $db->prepare('SELECT customer_id FROM customer_orders WHERE order_id = :oid');
                    $cStmt->execute(['oid' => $orderId]);
                    $cid = $cStmt->fetchColumn();
                    if ($cid !== false) $customerId = (int) $cid;
                }

                $retRef = generateReference('RMA');
                $db->prepare(
                    'INSERT INTO returns (return_ref, order_id, customer_id, product_id, location_id, quantity, return_reason, product_condition, status, received_by)
                     VALUES (:ref, :oid, :cid, :pid, :loc, :qty, :reason, "Uninspected", "Quarantined", :uid)'
                )->execute(['ref' => $retRef, 'oid' => $orderId, 'cid' => $customerId, 'pid' => $productId, 'loc' => $locId, 'qty' => $qty, 'reason' => $reason, 'uid' => (int) $user['user_id']]);
                $returnId = (int) $db->lastInsertId();

                // Place into quarantined_qty (NEVER available_qty!)
                adjustStockBalance($db, $productId, $locId, null, $qty, 0.0, 0.0, $qty);

                $db->prepare(
                    'INSERT INTO quarantine_records (quarantine_ref, source_type, source_id, product_id, location_id, quantity, disposition, reason, recorded_by)
                     VALUES (:qref, "Return", :sid, :pid, :loc, :qty, "Hold", :reason, :uid)'
                )->execute(['qref' => generateReference('QRN'), 'sid' => $returnId, 'pid' => $productId, 'loc' => $locId, 'qty' => $qty, 'reason' => "{$retRef}: {$reason}", 'uid' => (int) $user['user_id']]);

                recordInventoryTransaction($db, 'Return', $productId, $qty, 'HOLD', null, $locId, (int) $user['user_id'], "Customer return {$retRef} placed in quarantine: {$reason}", 'Return', $returnId);
                logAudit($db, (int) $user['user_id'], 'RETURN_REGISTERED', 'returns', 'return', $returnId, "{$retRef}: {$qty} units quarantined.");
                return $retRef;
            });

            jsonResponse(true, 'Return ' . $ref . ' registered and isolated in Returns & Quarantine Area.', ['return_ref' => $ref], 201);
        }

        if ($action === 'resolve_quarantine') {
            $qId = (int) ($data['quarantine_id'] ?? 0);
            $decision = (string) ($data['disposition'] ?? ''); // Released | Damaged
            $destLocId = (int) ($data['destination_location_id'] ?? 0);

            if ($qId <= 0 || !in_array($decision, ['Released', 'Damaged'], true)) {
                jsonResponse(false, 'Valid quarantine record and disposition (Released or Damaged) are required.', null, 422);
            }

            dbTransaction(function (PDO $db) use ($qId, $decision, $destLocId, $user): void {
                $stmt = $db->prepare('SELECT * FROM quarantine_records WHERE quarantine_id = :id FOR UPDATE');
                $stmt->execute(['id' => $qId]);
                $q = $stmt->fetch();
                if (!$q || $q['disposition'] !== 'Hold') {
                    throw new RuntimeException('Quarantine record not found or already resolved.');
                }

                $pid = (int) $q['product_id'];
                $srcLoc = (int) $q['location_id'];
                $qty = (float) $q['quantity'];

                if ($decision === 'Released') {
                    if ($destLocId <= 0) {
                        throw new RuntimeException('Select a destination storage bin to release approved stock.');
                    }
                    $dest = assertLocationCapacity($db, $destLocId, $qty);

                    // Remove from quarantine hold and transfer to available storage
                    adjustStockBalance($db, $pid, $srcLoc, null, -$qty, 0.0, 0.0, -$qty);
                    adjustStockBalance($db, $pid, $destLocId, null, $qty, 0.0, 0.0, 0.0);

                    $db->prepare('UPDATE quarantine_records SET disposition = "Released", released_by = :uid, destination_location_id = :dst, resolved_at = NOW() WHERE quarantine_id = :id')
                       ->execute(['uid' => (int) $user['user_id'], 'dst' => $destLocId, 'id' => $qId]);
                    if ($q['source_type'] === 'Return' && $q['source_id']) {
                        $db->prepare('UPDATE returns SET status = "Released to Stock", product_condition = "Good", approved_by = :uid, resolved_at = NOW() WHERE return_id = :id')
                           ->execute(['uid' => (int) $user['user_id'], 'id' => (int) $q['source_id']]);
                    }
                    recordInventoryTransaction($db, 'Quarantine Release', $pid, $qty, 'MOVE', $srcLoc, $destLocId, (int) $user['user_id'], "Approved release of {$q['quarantine_ref']} into {$dest['location_code']}", 'Quarantine', $qId);
                    logAudit($db, (int) $user['user_id'], 'QUARANTINE_RELEASED', 'returns', 'quarantine', $qId, "Released {$qty} units from {$q['quarantine_ref']} to {$dest['location_code']}");
                } else {
                    // Move from quarantined_qty to damaged_qty (remains unavailable)
                    adjustStockBalance($db, $pid, $srcLoc, null, 0.0, 0.0, $qty, -$qty);
                    $db->prepare('UPDATE quarantine_records SET disposition = "Damaged", released_by = :uid, resolved_at = NOW() WHERE quarantine_id = :id')
                       ->execute(['uid' => (int) $user['user_id'], 'id' => $qId]);
                    if ($q['source_type'] === 'Return' && $q['source_id']) {
                        $db->prepare('UPDATE returns SET status = "Marked Damaged", product_condition = "Damaged", inspected_by = :uid, resolved_at = NOW() WHERE return_id = :id')
                           ->execute(['uid' => (int) $user['user_id'], 'id' => (int) $q['source_id']]);
                    }
                    logAudit($db, (int) $user['user_id'], 'QUARANTINE_MARKED_DAMAGED', 'returns', 'quarantine', $qId, "Marked {$qty} units on {$q['quarantine_ref']} as Damaged.");
                }
            });

            jsonResponse(true, 'Quarantine record updated (' . $decision . ').');
        }

        jsonResponse(false, 'Unknown returns action.', null, 400);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Returns & quarantine request failed.');
}
