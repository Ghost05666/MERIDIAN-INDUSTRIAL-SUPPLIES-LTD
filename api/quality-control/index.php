<?php
/**
 * Meridian SIWMS - Quality Control Inspection REST API
 * Enforces: Accepted + Damaged + Quarantined = Inspected Quantity.
 * Only Accepted stock is released for put-away; Damaged/Quarantined remain restricted in RET.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('qc.inspect');

        $pendingItems = $pdo->query(
            'SELECT gri.grn_item_id, gri.grn_id, gri.product_id, gri.delivered_qty, gri.inspected_qty,
                    (gri.delivered_qty - gri.inspected_qty) AS remaining_qty, gri.batch_number,
                    g.grn_number, g.delivery_date, g.receiving_location_id, l.location_code AS rec_location,
                    p.sku, p.product_name, u.uom_code
             FROM goods_receipt_items gri
             INNER JOIN goods_receipts g ON g.grn_id = gri.grn_id
             INNER JOIN locations l ON l.location_id = g.receiving_location_id
             INNER JOIN products p ON p.product_id = gri.product_id
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             WHERE gri.delivered_qty > gri.inspected_qty
             ORDER BY g.grn_id DESC'
        )->fetchAll();

        $qcLocations = $pdo->query(
            'SELECT l.location_id, l.location_code, z.zone_name
             FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id
             WHERE z.zone_code = "QC" AND l.status IN ("Active","Full")
             ORDER BY l.location_code'
        )->fetchAll();

        $history = $pdo->query(
            'SELECT i.inspection_id, i.inspection_ref, i.inspection_date, i.status, i.evidence_file, i.notes,
                    g.grn_number, u.full_name AS inspector_name,
                    ii.inspected_qty, ii.accepted_qty, ii.damaged_qty, ii.quarantined_qty, ii.putaway_qty, ii.rejection_reason,
                    p.sku, p.product_name
             FROM inspections i
             INNER JOIN goods_receipts g ON g.grn_id = i.grn_id
             INNER JOIN users u ON u.user_id = i.inspected_by
             INNER JOIN inspection_items ii ON ii.inspection_id = i.inspection_id
             INNER JOIN products p ON p.product_id = ii.product_id
             ORDER BY i.inspection_id DESC'
        )->fetchAll();

        jsonResponse(true, 'Quality control data loaded.', [
            'pending_items' => $pendingItems,
            'qc_locations'  => $qcLocations,
            'history'       => $history,
        ]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('qc.inspect');
        $data = readJsonInput();
        requireCsrfToken($data);

        $grnItemId      = (int) ($data['grn_item_id'] ?? 0);
        $qcLocationId   = (int) ($data['qc_location_id'] ?? 0);
        $inspectedQty   = round((float) ($data['inspected_qty'] ?? 0), 3);
        $acceptedQty    = round((float) ($data['accepted_qty'] ?? 0), 3);
        $damagedQty     = round((float) ($data['damaged_qty'] ?? 0), 3);
        $quarantinedQty = round((float) ($data['quarantined_qty'] ?? 0), 3);
        $rejectionReason = trim((string) ($data['rejection_reason'] ?? ''));
        $notes          = trim((string) ($data['notes'] ?? ''));

        if ($grnItemId <= 0 || $qcLocationId <= 0 || $inspectedQty <= 0) {
            jsonResponse(false, 'Select a received lot, QC bench location, and positive inspected quantity.', null, 422);
        }
        if ($acceptedQty < 0 || $damagedQty < 0 || $quarantinedQty < 0) {
            jsonResponse(false, 'Inspection outcome quantities cannot be negative.', null, 422);
        }
        if (abs(($acceptedQty + $damagedQty + $quarantinedQty) - $inspectedQty) > 0.0001) {
            jsonResponse(false, 'Reconciliation error: Accepted + Damaged + Quarantined must exactly equal Inspected Quantity.', null, 422);
        }

        $evidencePath = null;
        if (!empty($_FILES['evidence_file']) && ($_FILES['evidence_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $evidencePath = handleSecureUpload($_FILES['evidence_file'], 'documents', [
                'image/jpeg'      => 'jpg',
                'image/png'       => 'png',
                'application/pdf' => 'pdf',
            ]);
        }

        $res = dbTransaction(function (PDO $db) use (
            $grnItemId, $qcLocationId, $inspectedQty, $acceptedQty, $damagedQty, $quarantinedQty, $rejectionReason, $notes, $evidencePath, $user
        ): array {
            $stmt = $db->prepare(
                'SELECT gri.*, g.grn_number, g.receiving_location_id
                 FROM goods_receipt_items gri
                 INNER JOIN goods_receipts g ON g.grn_id = gri.grn_id
                 WHERE gri.grn_item_id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $grnItemId]);
            $item = $stmt->fetch();
            if (!$item) {
                throw new RuntimeException('Received item not found.');
            }

            $remaining = (float) $item['delivered_qty'] - (float) $item['inspected_qty'];
            if ($inspectedQty > $remaining + 0.0001) {
                throw new RuntimeException('Inspected quantity exceeds remaining uninspected quantity (' . formatQty($remaining) . ').');
            }

            $pid = (int) $item['product_id'];
            $recLocId = (int) $item['receiving_location_id'];
            $batchId = resolveOrCreateBatch($db, $pid, $item['batch_number'], $item['expiry_date']);

            // Find RET hold location for damaged/quarantined stock
            $retLocId = (int) $db->query(
                'SELECT l.location_id FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id
                 WHERE z.zone_code = "RET" AND l.status = "Active" ORDER BY l.location_id ASC LIMIT 1'
            )->fetchColumn();
            if ($retLocId <= 0) {
                $retLocId = $qcLocationId;
            }

            $inspRef = generateReference('QC');
            $inspStatus = $acceptedQty > 0 ? 'Released for Put-away' : 'Completed';
            $db->prepare(
                'INSERT INTO inspections (inspection_ref, grn_id, qc_location_id, inspected_by, evidence_file, notes, status)
                 VALUES (:ref, :grn, :loc, :uid, :ev, :notes, :st)'
            )->execute([
                'ref'   => $inspRef,
                'grn'   => (int) $item['grn_id'],
                'loc'   => $qcLocationId,
                'uid'   => (int) $user['user_id'],
                'ev'    => $evidencePath,
                'notes' => $notes,
                'st'    => $inspStatus,
            ]);
            $inspectionId = (int) $db->lastInsertId();

            $db->prepare(
                'INSERT INTO inspection_items (inspection_id, grn_item_id, product_id, inspected_qty, accepted_qty, damaged_qty, quarantined_qty, rejection_reason, notes)
                 VALUES (:iid, :gi, :pid, :inq, :acc, :dmg, :qrn, :rej, :notes)'
            )->execute([
                'iid'   => $inspectionId,
                'gi'    => $grnItemId,
                'pid'   => $pid,
                'inq'   => $inspectedQty,
                'acc'   => $acceptedQty,
                'dmg'   => $damagedQty,
                'qrn'   => $quarantinedQty,
                'rej'   => $rejectionReason ?: null,
                'notes' => $notes,
            ]);

            // Deduct inspected quantity from Receiving Dock quarantine hold
            adjustStockBalance($db, $pid, $recLocId, $batchId, -$inspectedQty, 0.0, 0.0, -$inspectedQty);

            // Route Accepted stock to QC bench as available for put-away
            if ($acceptedQty > 0) {
                assertLocationCapacity($db, $qcLocationId, $acceptedQty);
                adjustStockBalance($db, $pid, $qcLocationId, $batchId, $acceptedQty, 0.0, 0.0, 0.0);
                recordInventoryTransaction($db, 'Quality Inspection', $pid, $acceptedQty, 'MOVE', $recLocId, $qcLocationId, (int) $user['user_id'], "QC {$inspRef} Accepted & released for put-away", 'Inspection', $inspectionId, $batchId);
            }

            // Route Damaged stock to Returns & Quarantine Area (unavailable)
            if ($damagedQty > 0) {
                adjustStockBalance($db, $pid, $retLocId, $batchId, $damagedQty, 0.0, $damagedQty, 0.0);
                recordInventoryTransaction($db, 'Quality Inspection', $pid, $damagedQty, 'HOLD', $recLocId, $retLocId, (int) $user['user_id'], "QC {$inspRef} Damaged: {$rejectionReason}", 'Inspection', $inspectionId, $batchId);
            }

            // Route Quarantined stock to Returns & Quarantine Area (unavailable) + quarantine_records
            if ($quarantinedQty > 0) {
                adjustStockBalance($db, $pid, $retLocId, $batchId, $quarantinedQty, 0.0, 0.0, $quarantinedQty);
                recordInventoryTransaction($db, 'Quality Inspection', $pid, $quarantinedQty, 'HOLD', $recLocId, $retLocId, (int) $user['user_id'], "QC {$inspRef} Quarantined: {$rejectionReason}", 'Inspection', $inspectionId, $batchId);
                $db->prepare(
                    'INSERT INTO quarantine_records (quarantine_ref, source_type, source_id, product_id, location_id, quantity, disposition, reason, recorded_by)
                     VALUES (:qref, "Inspection", :sid, :pid, :loc, :qty, "Hold", :reason, :uid)'
                )->execute([
                    'qref'   => generateReference('QRN'),
                    'sid'    => $inspectionId,
                    'pid'    => $pid,
                    'loc'    => $retLocId,
                    'qty'    => $quarantinedQty,
                    'reason' => $rejectionReason ?: 'Quality inspection quarantine hold',
                    'uid'    => (int) $user['user_id'],
                ]);
            }

            // Update GRN item inspected count and parent GRN status
            $db->prepare('UPDATE goods_receipt_items SET inspected_qty = inspected_qty + :q WHERE grn_item_id = :id')
               ->execute(['q' => $inspectedQty, 'id' => $grnItemId]);

            $grnId = (int) $item['grn_id'];
            $leftStmt = $db->prepare('SELECT COALESCE(SUM(delivered_qty - inspected_qty), 0) FROM goods_receipt_items WHERE grn_id = :id');
            $leftStmt->execute(['id' => $grnId]);
            $left = (float) $leftStmt->fetchColumn();
            $newGrnStatus = $left <= 0.0001 ? 'Inspected' : 'Partially Inspected';
            $db->prepare('UPDATE goods_receipts SET status = :st WHERE grn_id = :id')->execute(['st' => $newGrnStatus, 'id' => $grnId]);

            logAudit($db, (int) $user['user_id'], 'QC_INSPECTION_SUBMITTED', 'quality-control', 'inspection', $inspectionId, "{$inspRef}: Accepted={$acceptedQty}, Damaged={$damagedQty}, Quarantined={$quarantinedQty}");

            return ['inspection_id' => $inspectionId, 'inspection_ref' => $inspRef];
        });

        jsonResponse(true, 'Quality inspection ' . $res['inspection_ref'] . ' recorded and reconciled.', $res, 201);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Failed to process quality inspection.');
}
