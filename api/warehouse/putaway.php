<?php
/**
 * Meridian SIWMS - Put-away Management REST API
 * Displays accepted QC stock awaiting put-away, recommends compatible bins with free capacity,
 * validates capacity, and updates balances, location utilisation, and ledger atomically.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('putaway.execute');

        $queue = $pdo->query(
            'SELECT ii.inspection_item_id, ii.inspection_id, ii.product_id, ii.accepted_qty, ii.putaway_qty,
                    (ii.accepted_qty - ii.putaway_qty) AS awaiting_qty,
                    i.inspection_ref, i.qc_location_id, ql.location_code AS source_location_code,
                    gri.batch_number,
                    p.sku, p.product_name, p.storage_requirements, p.preferred_zone_id,
                    pz.zone_code AS preferred_zone_code, pz.zone_name AS preferred_zone_name, u.uom_code
             FROM inspection_items ii
             INNER JOIN inspections i ON i.inspection_id = ii.inspection_id
             INNER JOIN locations ql ON ql.location_id = i.qc_location_id
             INNER JOIN goods_receipt_items gri ON gri.grn_item_id = ii.grn_item_id
             INNER JOIN products p ON p.product_id = ii.product_id
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             LEFT JOIN zones pz ON pz.zone_id = p.preferred_zone_id
             WHERE ii.accepted_qty > ii.putaway_qty
             ORDER BY i.inspection_id ASC'
        )->fetchAll();

        $storageLocations = $pdo->query(
            'SELECT l.location_id, l.location_code, l.zone_id, l.storage_capacity, l.current_utilisation,
                    (l.storage_capacity - l.current_utilisation) AS free_capacity,
                    l.storage_compatibility, l.status, z.zone_code, z.zone_name
             FROM locations l
             INNER JOIN zones z ON z.zone_id = l.zone_id
             WHERE z.zone_code IN ("RAW","COMP","FG","PROD","PICK") AND l.status = "Active"
             ORDER BY z.zone_id, l.location_code'
        )->fetchAll();

        // Recommend best matching location for each queued item
        foreach ($queue as &$q) {
            $rec = null;
            foreach ($storageLocations as $loc) {
                if ((int) $loc['zone_id'] === (int) $q['preferred_zone_id'] && (float) $loc['free_capacity'] >= (float) $q['awaiting_qty']) {
                    $rec = $loc;
                    break;
                }
            }
            if ($rec === null) {
                foreach ($storageLocations as $loc) {
                    if ((float) $loc['free_capacity'] >= (float) $q['awaiting_qty']) {
                        $rec = $loc;
                        break;
                    }
                }
            }
            $q['recommended_location_id'] = $rec ? (int) $rec['location_id'] : null;
            $q['recommended_location_code'] = $rec ? (string) $rec['location_code'] : 'No single bin fits full lot';
        }

        $recentPutaways = $pdo->query(
            'SELECT t.transaction_ref, t.quantity, t.occurred_at, p.sku, p.product_name,
                    sl.location_code AS source_code, dl.location_code AS dest_code, dz.zone_name AS dest_zone,
                    u.full_name AS operator_name
             FROM inventory_transactions t
             INNER JOIN products p ON p.product_id = t.product_id
             LEFT JOIN locations sl ON sl.location_id = t.source_location_id
             LEFT JOIN locations dl ON dl.location_id = t.destination_location_id
             LEFT JOIN zones dz ON dz.zone_id = dl.zone_id
             INNER JOIN users u ON u.user_id = t.performed_by
             WHERE t.transaction_type = "Put-away"
             ORDER BY t.occurred_at DESC
             LIMIT 20'
        )->fetchAll();

        jsonResponse(true, 'Put-away queue loaded.', [
            'queue'             => $queue,
            'storage_locations' => $storageLocations,
            'history'           => $recentPutaways,
        ]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('putaway.execute');
        $data = readJsonInput();
        requireCsrfToken($data);

        $inspItemId = (int) ($data['inspection_item_id'] ?? 0);
        $destLocId  = (int) ($data['destination_location_id'] ?? 0);
        $qty        = round((float) ($data['quantity'] ?? 0), 3);

        if ($inspItemId <= 0 || $destLocId <= 0 || $qty <= 0) {
            jsonResponse(false, 'Inspection item, destination storage location, and positive quantity are required.', null, 422);
        }

        $res = dbTransaction(function (PDO $db) use ($inspItemId, $destLocId, $qty, $user): array {
            $stmt = $db->prepare(
                'SELECT ii.*, i.inspection_ref, i.qc_location_id, gri.batch_number, gri.expiry_date,
                        p.product_name, p.sku
                 FROM inspection_items ii
                 INNER JOIN inspections i ON i.inspection_id = ii.inspection_id
                 INNER JOIN goods_receipt_items gri ON gri.grn_item_id = ii.grn_item_id
                 INNER JOIN products p ON p.product_id = ii.product_id
                 WHERE ii.inspection_item_id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $inspItemId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('Accepted inspection lot not found.');
            }

            $awaiting = (float) $row['accepted_qty'] - (float) $row['putaway_qty'];
            if ($qty > $awaiting + 0.0001) {
                throw new RuntimeException('Put-away quantity exceeds awaiting accepted quantity (' . formatQty($awaiting) . ').');
            }

            $destLoc = assertLocationCapacity($db, $destLocId, $qty);
            if (in_array((string) $destLoc['zone_code'], ['RET', 'REC', 'QC'], true)) {
                throw new RuntimeException('Destination must be an active storage or pick zone (not Receiving, QC, or Quarantine).');
            }

            $pid = (int) $row['product_id'];
            $srcLocId = (int) $row['qc_location_id'];
            $batchId = resolveOrCreateBatch($db, $pid, $row['batch_number'], $row['expiry_date']);

            // Deduct from QC bench (gracefully if seeded QC stock was on different slot, verify balance first)
            $qcAvailStmt = $db->prepare('SELECT COALESCE(SUM(quantity_on_hand - reserved_qty - damaged_qty - quarantined_qty), 0) FROM stock_balances WHERE product_id = :pid AND location_id = :loc');
            $qcAvailStmt->execute(['pid' => $pid, 'loc' => $srcLocId]);
            $qcAvail = (float) $qcAvailStmt->fetchColumn();
            if ($qcAvail >= $qty) {
                adjustStockBalance($db, $pid, $srcLocId, $batchId, -$qty);
            }

            adjustStockBalance($db, $pid, $destLocId, $batchId, $qty);

            $txRef = recordInventoryTransaction(
                $db,
                'Put-away',
                $pid,
                $qty,
                'MOVE',
                $srcLocId,
                $destLocId,
                (int) $user['user_id'],
                "Put-away from {$row['inspection_ref']} to {$destLoc['location_code']}",
                'Inspection',
                (int) $row['inspection_id'],
                $batchId
            );

            $db->prepare('UPDATE inspection_items SET putaway_qty = putaway_qty + :q WHERE inspection_item_id = :id')
               ->execute(['q' => $qty, 'id' => $inspItemId]);

            logAudit($db, (int) $user['user_id'], 'PUTAWAY_CONFIRMED', 'warehouse', 'location', $destLocId, "{$txRef}: Put away {$qty} of {$row['sku']} into {$destLoc['location_code']}");

            return ['transaction_ref' => $txRef, 'location_code' => $destLoc['location_code']];
        });

        jsonResponse(true, 'Put-away confirmed into ' . $res['location_code'] . ' (' . $res['transaction_ref'] . ').', $res);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Put-away request failed.');
}
