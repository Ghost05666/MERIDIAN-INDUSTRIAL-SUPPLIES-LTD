<?php
/**
 * Meridian SIWMS - Goods Receiving (GRN) REST API
 * Supports partial deliveries on Approved / Partially Received POs and atomic GRN creation.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('receiving.execute');

        $approvedPos = $pdo->query(
            'SELECT po.po_id, po.po_number, po.status, po.expected_delivery_date, s.supplier_name
             FROM purchase_orders po
             INNER JOIN suppliers s ON s.supplier_id = po.supplier_id
             WHERE po.status IN ("Approved","Partially Received")
             ORDER BY po.po_id DESC'
        )->fetchAll();

        $poItems = $pdo->query(
            'SELECT poi.po_item_id, poi.po_id, poi.product_id, poi.ordered_qty, poi.received_qty,
                    (poi.ordered_qty - poi.received_qty) AS remaining_qty,
                    p.sku, p.product_name, u.uom_code
             FROM purchase_order_items poi
             INNER JOIN products p ON p.product_id = poi.product_id
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             WHERE poi.ordered_qty > poi.received_qty'
        )->fetchAll();

        $byPo = [];
        foreach ($poItems as $it) {
            $byPo[(int) $it['po_id']][] = $it;
        }
        foreach ($approvedPos as &$po) {
            $po['items'] = $byPo[(int) $po['po_id']] ?? [];
        }

        $recLocations = $pdo->query(
            'SELECT l.location_id, l.location_code, z.zone_name, l.storage_capacity, l.current_utilisation
             FROM locations l
             INNER JOIN zones z ON z.zone_id = l.zone_id
             WHERE z.zone_code = "REC" AND l.status IN ("Active","Full")
             ORDER BY l.location_code'
        )->fetchAll();

        $grns = $pdo->query(
            'SELECT g.*, po.po_number, s.supplier_name, l.location_code, u.full_name AS received_by_name,
                    (SELECT COALESCE(SUM(gri.delivered_qty),0) FROM goods_receipt_items gri WHERE gri.grn_id = g.grn_id) AS total_delivered
             FROM goods_receipts g
             INNER JOIN purchase_orders po ON po.po_id = g.po_id
             INNER JOIN suppliers s ON s.supplier_id = po.supplier_id
             INNER JOIN locations l ON l.location_id = g.receiving_location_id
             INNER JOIN users u ON u.user_id = g.received_by
             ORDER BY g.grn_id DESC'
        )->fetchAll();

        jsonResponse(true, 'Receiving queue loaded.', [
            'approved_pos'        => $approvedPos,
            'receiving_locations' => $recLocations,
            'goods_receipts'      => $grns,
        ]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('receiving.execute');
        $data = readJsonInput();
        requireCsrfToken($data);

        $poId       = (int) ($data['po_id'] ?? 0);
        $locId      = (int) ($data['receiving_location_id'] ?? 0);
        $deliveryRef = trim((string) ($data['delivery_reference'] ?? ''));
        $deliveryDate = trim((string) ($data['delivery_date'] ?? date('Y-m-d')));
        $discrepancyNotes = trim((string) ($data['discrepancy_notes'] ?? ''));
        $lines      = $data['items'] ?? [];

        if ($poId <= 0 || $locId <= 0 || $deliveryRef === '' || !is_array($lines) || count($lines) === 0) {
            jsonResponse(false, 'Purchase order, receiving dock location, delivery reference, and delivered quantities are required.', null, 422);
        }

        $result = dbTransaction(function (PDO $db) use ($poId, $locId, $deliveryRef, $deliveryDate, $discrepancyNotes, $lines, $user): array {
            $poStmt = $db->prepare('SELECT po_id, po_number, supplier_id, status FROM purchase_orders WHERE po_id = :id FOR UPDATE');
            $poStmt->execute(['id' => $poId]);
            $po = $poStmt->fetch();
            if (!$po || !in_array((string) $po['status'], ['Approved', 'Partially Received'], true)) {
                throw new RuntimeException('Only Approved or Partially Received purchase orders can receive deliveries.');
            }

            $totalIncoming = 0.0;
            $validated = [];
            foreach ($lines as $ln) {
                $poItemId = (int) ($ln['po_item_id'] ?? 0);
                $qty = (float) ($ln['delivered_qty'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $itStmt = $db->prepare('SELECT * FROM purchase_order_items WHERE po_item_id = :id AND po_id = :po FOR UPDATE');
                $itStmt->execute(['id' => $poItemId, 'po' => $poId]);
                $item = $itStmt->fetch();
                if (!$item) {
                    throw new RuntimeException('Invalid purchase order line item.');
                }
                $remaining = (float) $item['ordered_qty'] - (float) $item['received_qty'];
                if ($qty > $remaining + 0.0001) {
                    throw new RuntimeException('Delivered quantity exceeds remaining ordered quantity.');
                }
                $totalIncoming += $qty;
                $validated[] = [
                    'item'      => $item,
                    'delivered' => $qty,
                    'discrep'   => max(0.0, $remaining - $qty),
                    'batch'     => trim((string) ($ln['batch_number'] ?? '')),
                    'expiry'    => trim((string) ($ln['expiry_date'] ?? '')),
                ];
            }

            if (count($validated) === 0) {
                throw new RuntimeException('Enter at least one delivered quantity greater than zero.');
            }

            assertLocationCapacity($db, $locId, $totalIncoming);

            $grnNumber = generateReference('GRN');
            $insGrn = $db->prepare(
                'INSERT INTO goods_receipts (grn_number, po_id, delivery_date, delivery_reference, receiving_location_id, received_by, discrepancy_notes, status)
                 VALUES (:num, :po, :dt, :ref, :loc, :uid, :notes, "Pending Inspection")'
            );
            $insGrn->execute([
                'num'   => $grnNumber,
                'po'    => $poId,
                'dt'    => $deliveryDate,
                'ref'   => $deliveryRef,
                'loc'   => $locId,
                'uid'   => (int) $user['user_id'],
                'notes' => $discrepancyNotes,
            ]);
            $grnId = (int) $db->lastInsertId();

            foreach ($validated as $v) {
                $item = $v['item'];
                $pid = (int) $item['product_id'];
                $qty = $v['delivered'];

                $batchId = resolveOrCreateBatch($db, $pid, $v['batch'], $v['expiry'], (int) $po['supplier_id']);

                $db->prepare(
                    'INSERT INTO goods_receipt_items (grn_id, po_item_id, product_id, delivered_qty, batch_number, expiry_date, discrepancy_qty)
                     VALUES (:grn, :poi, :pid, :qty, :bn, :exp, :disc)'
                )->execute([
                    'grn'  => $grnId,
                    'poi'  => (int) $item['po_item_id'],
                    'pid'  => $pid,
                    'qty'  => $qty,
                    'bn'   => $v['batch'] ?: null,
                    'exp'  => $v['expiry'] ?: null,
                    'disc' => $v['discrep'],
                ]);

                $db->prepare('UPDATE purchase_order_items SET received_qty = received_qty + :qty WHERE po_item_id = :id')
                   ->execute(['qty' => $qty, 'id' => (int) $item['po_item_id']]);

                // Stage received goods in REC dock as quarantined/unreleased until QC approves them
                adjustStockBalance($db, $pid, $locId, $batchId, $qty, 0.0, 0.0, $qty);
                recordInventoryTransaction(
                    $db,
                    'Goods Receipt',
                    $pid,
                    $qty,
                    'IN',
                    null,
                    $locId,
                    (int) $user['user_id'],
                    "GRN {$grnNumber} (Ref: {$deliveryRef}) staged pending Quality Control",
                    'GRN',
                    $grnId,
                    $batchId,
                    (float) $item['unit_price']
                );
            }

            // Update PO status (Partially Received vs Fully Received)
            $remStmt = $db->prepare('SELECT COALESCE(SUM(ordered_qty - received_qty), 0) FROM purchase_order_items WHERE po_id = :id');
            $remStmt->execute(['id' => $poId]);
            $openRemaining = (float) $remStmt->fetchColumn();
            $newPoStatus = $openRemaining <= 0.0001 ? 'Fully Received' : 'Partially Received';
            $db->prepare('UPDATE purchase_orders SET status = :st WHERE po_id = :id')->execute(['st' => $newPoStatus, 'id' => $poId]);

            createNotificationIfMissing(
                $db,
                'Pending Inspection',
                'warning',
                'Pending Quality Inspection: ' . $grnNumber,
                sprintf('%s units delivered against %s await QC inspection.', formatQty($totalIncoming), $po['po_number']),
                'grn',
                $grnId
            );
            logAudit($db, (int) $user['user_id'], 'GRN_CREATED', 'receiving', 'goods_receipt', $grnId, "Created {$grnNumber} for {$po['po_number']} ({$newPoStatus})");

            return ['grn_id' => $grnId, 'grn_number' => $grnNumber, 'po_status' => $newPoStatus];
        });

        jsonResponse(true, 'Goods Receipt Note ' . $result['grn_number'] . ' created successfully.', $result, 201);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Failed to process goods receipt.');
}
