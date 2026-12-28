<?php
/**
 * Meridian SIWMS - Production Planning, BOMs & Material Requirements Planning (MRP) API
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('production.view');

        $boms = $pdo->query(
            'SELECT b.*, p.sku, p.product_name, u.full_name AS created_by_name
             FROM bills_of_materials b
             INNER JOIN products p ON p.product_id = b.finished_product_id
             INNER JOIN users u ON u.user_id = b.created_by
             ORDER BY b.bom_id DESC'
        )->fetchAll();

        $bomItems = $pdo->query(
            'SELECT bi.*, p.sku, p.product_name, u.uom_code
             FROM bom_items bi
             INNER JOIN products p ON p.product_id = bi.component_product_id
             INNER JOIN units_of_measurement u ON u.uom_id = bi.uom_id'
        )->fetchAll();
        $byBom = [];
        foreach ($bomItems as $bi) {
            $byBom[(int) $bi['bom_id']][] = $bi;
        }
        foreach ($boms as &$b) {
            $b['items'] = $byBom[(int) $b['bom_id']] ?? [];
        }

        $orders = $pdo->query(
            'SELECT po.*, p.sku, p.product_name, b.bom_code, b.version AS bom_version, u.full_name AS created_by_name
             FROM production_orders po
             INNER JOIN products p ON p.product_id = po.finished_product_id
             INNER JOIN bills_of_materials b ON b.bom_id = po.bom_id
             INNER JOIN users u ON u.user_id = po.created_by
             ORDER BY po.production_order_id DESC'
        )->fetchAll();

        $materials = $pdo->query(
            'SELECT pm.*, p.sku, p.product_name, u.uom_code, l.location_code AS source_code, us.full_name AS issued_by_name
             FROM production_materials pm
             INNER JOIN products p ON p.product_id = pm.component_product_id
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             LEFT JOIN locations l ON l.location_id = pm.source_location_id
             LEFT JOIN users us ON us.user_id = pm.issued_by'
        )->fetchAll();
        $byOrder = [];
        foreach ($materials as $m) {
            $byOrder[(int) $m['production_order_id']][] = $m;
        }
        foreach ($orders as &$ord) {
            $ord['materials'] = $byOrder[(int) $ord['production_order_id']] ?? [];
        }

        // Live MRP Engine across all open production orders
        $mrp = $pdo->query(
            'SELECT p.product_id, p.sku, p.product_name, u.uom_code,
                    COALESCE(SUM(pm.planned_qty - pm.issued_qty), 0) AS gross_requirement,
                    (SELECT COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0)
                     FROM stock_balances sb WHERE sb.product_id = p.product_id) AS available_stock,
                    (SELECT COALESCE(SUM(sb.reserved_qty), 0)
                     FROM stock_balances sb WHERE sb.product_id = p.product_id) AS reserved_stock,
                    (SELECT COALESCE(SUM(poi.ordered_qty - poi.received_qty), 0)
                     FROM purchase_order_items poi
                     INNER JOIN purchase_orders pur ON pur.po_id = poi.po_id
                     WHERE poi.product_id = p.product_id AND pur.status IN ("Approved","Partially Received")) AS scheduled_receipts
             FROM production_materials pm
             INNER JOIN production_orders po ON po.production_order_id = pm.production_order_id
                AND po.status IN ("Planned","Materials Issued","In Progress")
             INNER JOIN products p ON p.product_id = pm.component_product_id
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             GROUP BY p.product_id, p.sku, p.product_name, u.uom_code
             ORDER BY gross_requirement DESC'
        )->fetchAll();

        foreach ($mrp as &$row) {
            $gross = (float) $row['gross_requirement'];
            $avail = (float) $row['available_stock'];
            $sched = (float) $row['scheduled_receipts'];
            $row['net_requirement'] = max(0.0, round($gross - $avail, 3));
            $row['shortage_after_po'] = max(0.0, round($gross - ($avail + $sched), 3));
        }

        $products = $pdo->query(
            'SELECT p.product_id, p.sku, p.product_name, p.uom_id, u.uom_code, pc.category_code
             FROM products p
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             INNER JOIN product_categories pc ON pc.category_id = p.category_id
             WHERE p.status = "Active"
             ORDER BY p.product_name'
        )->fetchAll();

        $storageLocs = $pdo->query(
            'SELECT l.location_id, l.location_code, z.zone_code, z.zone_name,
                    (l.storage_capacity - l.current_utilisation) AS free_capacity
             FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id
             WHERE l.status = "Active"
             ORDER BY z.zone_id, l.location_code'
        )->fetchAll();

        jsonResponse(true, 'Production & MRP data loaded.', [
            'boms'              => $boms,
            'production_orders' => $orders,
            'mrp'               => $mrp,
            'products'          => $products,
            'locations'         => $storageLocs,
            'uoms'              => $pdo->query('SELECT * FROM units_of_measurement ORDER BY uom_name')->fetchAll(),
        ]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('production.manage');
        $data = readJsonInput();
        requireCsrfToken($data);
        $action = (string) ($data['action'] ?? '');

        if ($action === 'create_bom') {
            $fgId = (int) ($data['finished_product_id'] ?? 0);
            $version = trim((string) ($data['version'] ?? '1.0'));
            $items = $data['items'] ?? [];

            if ($fgId <= 0 || $version === '' || !is_array($items) || count($items) === 0) {
                jsonResponse(false, 'Finished product, BOM version, and at least one component are required.', null, 422);
            }

            $bomId = dbTransaction(function (PDO $db) use ($fgId, $version, $items, $data, $user): int {
                $code = generateReference('BOM');
                $db->prepare(
                    'INSERT INTO bills_of_materials (bom_code, finished_product_id, version, status, notes, created_by)
                     VALUES (:code, :fg, :ver, "Active", :notes, :uid)'
                )->execute(['code' => $code, 'fg' => $fgId, 'ver' => $version, 'notes' => trim((string) ($data['notes'] ?? '')), 'uid' => (int) $user['user_id']]);
                $id = (int) $db->lastInsertId();

                $ins = $db->prepare('INSERT INTO bom_items (bom_id, component_product_id, required_qty, uom_id, scrap_factor_pct) VALUES (:bid, :cid, :qty, :uom, :scrap)');
                foreach ($items as $it) {
                    $cid = (int) ($it['component_product_id'] ?? 0);
                    $qty = (float) ($it['required_qty'] ?? 0);
                    $uom = (int) ($it['uom_id'] ?? 1);
                    if ($cid <= 0 || $qty <= 0 || $cid === $fgId) {
                        throw new RuntimeException('Each BOM component must be valid, distinct from the finished good, and have a positive quantity.');
                    }
                    $ins->execute(['bid' => $id, 'cid' => $cid, 'qty' => $qty, 'uom' => $uom, 'scrap' => (float) ($it['scrap_factor_pct'] ?? 0)]);
                }
                logAudit($db, (int) $user['user_id'], 'BOM_CREATED', 'production', 'bom', $id, "Created {$code} v{$version}");
                return $id;
            });

            jsonResponse(true, 'Bill of Materials created successfully.', ['bom_id' => $bomId], 201);
        }

        if ($action === 'create_order') {
            $bomId = (int) ($data['bom_id'] ?? 0);
            $plannedQty = round((float) ($data['planned_qty'] ?? 0), 3);
            $startDate = trim((string) ($data['start_date'] ?? date('Y-m-d')));
            $targetDate = trim((string) ($data['target_completion_date'] ?? date('Y-m-d', strtotime('+7 days'))));
            $priority = in_array(($data['priority'] ?? 'Normal'), ['Low', 'Normal', 'High', 'Urgent'], true) ? $data['priority'] : 'Normal';

            if ($bomId <= 0 || $plannedQty <= 0) {
                jsonResponse(false, 'Select an active BOM and enter a positive planned quantity.', null, 422);
            }

            $res = dbTransaction(function (PDO $db) use ($bomId, $plannedQty, $startDate, $targetDate, $priority, $data, $user): array {
                $bStmt = $db->prepare('SELECT * FROM bills_of_materials WHERE bom_id = :id');
                $bStmt->execute(['id' => $bomId]);
                $bom = $bStmt->fetch();
                if (!$bom) {
                    throw new RuntimeException('Selected Bill of Materials not found.');
                }

                $orderNum = generateReference('PRD');
                $db->prepare(
                    'INSERT INTO production_orders (order_number, finished_product_id, bom_id, planned_qty, start_date, target_completion_date, priority, status, notes, created_by)
                     VALUES (:num, :fg, :bom, :qty, :sd, :td, :pri, "Planned", :notes, :uid)'
                )->execute([
                    'num'   => $orderNum,
                    'fg'    => (int) $bom['finished_product_id'],
                    'bom'   => $bomId,
                    'qty'   => $plannedQty,
                    'sd'    => $startDate,
                    'td'    => $targetDate,
                    'pri'   => $priority,
                    'notes' => trim((string) ($data['notes'] ?? '')),
                    'uid'   => (int) $user['user_id'],
                ]);
                $prodOrderId = (int) $db->lastInsertId();

                // Populate planned materials from BOM
                $biStmt = $db->prepare('SELECT * FROM bom_items WHERE bom_id = :bid');
                $biStmt->execute(['bid' => $bomId]);
                $insMat = $db->prepare('INSERT INTO production_materials (production_order_id, component_product_id, planned_qty) VALUES (:poid, :cid, :pqty)');
                foreach ($biStmt->fetchAll() as $bi) {
                    $scrapMult = 1 + (((float) $bi['scrap_factor_pct']) / 100);
                    $gross = round((float) $bi['required_qty'] * $plannedQty * $scrapMult, 3);
                    $insMat->execute(['poid' => $prodOrderId, 'cid' => (int) $bi['component_product_id'], 'pqty' => $gross]);
                }

                logAudit($db, (int) $user['user_id'], 'PRODUCTION_ORDER_CREATED', 'production', 'production_order', $prodOrderId, "Created {$orderNum} (Planned: {$plannedQty})");
                return ['production_order_id' => $prodOrderId, 'order_number' => $orderNum];
            });

            jsonResponse(true, 'Production order ' . $res['order_number'] . ' created with MRP requirements.', $res, 201);
        }

        if ($action === 'issue_material') {
            $pmId = (int) ($data['production_material_id'] ?? 0);
            $srcLocId = (int) ($data['source_location_id'] ?? 0);
            $issueQty = round((float) ($data['issued_qty'] ?? 0), 3);
            $wastageQty = max(0.0, round((float) ($data['wastage_qty'] ?? 0), 3));

            if ($pmId <= 0 || $srcLocId <= 0 || $issueQty <= 0) {
                jsonResponse(false, 'Production material line, source location, and positive issued quantity are required.', null, 422);
            }

            dbTransaction(function (PDO $db) use ($pmId, $srcLocId, $issueQty, $wastageQty, $user): void {
                $stmt = $db->prepare(
                    'SELECT pm.*, po.order_number
                     FROM production_materials pm
                     INNER JOIN production_orders po ON po.production_order_id = pm.production_order_id
                     WHERE pm.production_material_id = :id FOR UPDATE'
                );
                $stmt->execute(['id' => $pmId]);
                $pm = $stmt->fetch();
                if (!$pm) {
                    throw new RuntimeException('Production material line not found.');
                }

                $compId = (int) $pm['component_product_id'];
                // Validate available material at source location
                $slotStmt = $db->prepare(
                    'SELECT batch_id, (quantity_on_hand - reserved_qty - damaged_qty - quarantined_qty) AS avail
                     FROM stock_balances WHERE product_id = :pid AND location_id = :loc ORDER BY avail DESC LIMIT 1 FOR UPDATE'
                );
                $slotStmt->execute(['pid' => $compId, 'loc' => $srcLocId]);
                $slot = $slotStmt->fetch();
                if (!$slot || (float) $slot['avail'] + 0.0001 < $issueQty) {
                    throw new RuntimeException('Insufficient available material at the selected storage location.');
                }

                $prodLocId = (int) $db->query('SELECT l.location_id FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id WHERE z.zone_code = "PROD" AND l.status = "Active" LIMIT 1')->fetchColumn();
                $batchId = $slot['batch_id'] ? (int) $slot['batch_id'] : null;

                // Deduct from source storage bin (consumed into production order)
                adjustStockBalance($db, $compId, $srcLocId, $batchId, -$issueQty);

                $consumed = max(0.0, round($issueQty - $wastageQty, 3));
                $db->prepare(
                    'UPDATE production_materials
                     SET source_location_id = :loc, issued_qty = issued_qty + :iq, consumed_qty = consumed_qty + :cq, wastage_qty = wastage_qty + :wq, issued_by = :uid, issued_at = NOW()
                     WHERE production_material_id = :id'
                )->execute(['loc' => $srcLocId, 'iq' => $issueQty, 'cq' => $consumed, 'wq' => $wastageQty, 'uid' => (int) $user['user_id'], 'id' => $pmId]);

                $db->prepare('UPDATE production_orders SET status = "Materials Issued" WHERE production_order_id = :id AND status = "Planned"')
                   ->execute(['id' => (int) $pm['production_order_id']]);

                recordInventoryTransaction($db, 'Material Issuance', $compId, $issueQty, 'OUT', $srcLocId, $prodLocId ?: null, (int) $user['user_id'], "Issued to {$pm['order_number']} (Consumed: {$consumed}, Wastage: {$wastageQty})", 'Production', (int) $pm['production_order_id'], $batchId);
                logAudit($db, (int) $user['user_id'], 'MATERIAL_ISSUED', 'production', 'production_order', (int) $pm['production_order_id'], "Issued {$issueQty} units to {$pm['order_number']}");
            });

            jsonResponse(true, 'Materials issued to production order and ledger updated.');
        }

        if ($action === 'complete_production') {
            $orderId = (int) ($data['production_order_id'] ?? 0);
            $destLocId = (int) ($data['destination_location_id'] ?? 0);
            $acceptedQty = round((float) ($data['accepted_qty'] ?? 0), 3);
            $rejectedQty = max(0.0, round((float) ($data['rejected_qty'] ?? 0), 3));
            $batchNum = trim((string) ($data['batch_number'] ?? ('BTH-FG-' . date('Ymd'))));
            $notes = trim((string) ($data['notes'] ?? ''));

            if ($orderId <= 0 || $destLocId <= 0 || $acceptedQty <= 0) {
                jsonResponse(false, 'Production order, Finished Goods bin, and positive accepted output are required.', null, 422);
            }

            $outRef = dbTransaction(function (PDO $db) use ($orderId, $destLocId, $acceptedQty, $rejectedQty, $batchNum, $notes, $user): string {
                $stmt = $db->prepare('SELECT * FROM production_orders WHERE production_order_id = :id FOR UPDATE');
                $stmt->execute(['id' => $orderId]);
                $po = $stmt->fetch();
                if (!$po || in_array((string) $po['status'], ['Completed', 'Cancelled'], true)) {
                    throw new RuntimeException('Production order not found or already closed.');
                }

                $dest = assertLocationCapacity($db, $destLocId, $acceptedQty);
                $fgId = (int) $po['finished_product_id'];
                $batchId = resolveOrCreateBatch($db, $fgId, $batchNum);
                $ref = generateReference('OUT');

                $db->prepare(
                    'INSERT INTO production_outputs (output_ref, production_order_id, finished_product_id, destination_location_id, accepted_qty, rejected_qty, batch_number, recorded_by, notes)
                     VALUES (:ref, :poid, :fg, :dst, :acc, :rej, :bn, :uid, :notes)'
                )->execute(['ref' => $ref, 'poid' => $orderId, 'fg' => $fgId, 'dst' => $destLocId, 'acc' => $acceptedQty, 'rej' => $rejectedQty, 'bn' => $batchNum, 'uid' => (int) $user['user_id'], 'notes' => $notes]);

                // Register accepted finished goods in Finished Goods Storage
                adjustStockBalance($db, $fgId, $destLocId, $batchId, $acceptedQty);
                $db->prepare('UPDATE production_orders SET completed_qty = completed_qty + :acc, rejected_qty = rejected_qty + :rej, actual_completion_date = CURDATE(), status = "Completed" WHERE production_order_id = :id')
                   ->execute(['acc' => $acceptedQty, 'rej' => $rejectedQty, 'id' => $orderId]);

                recordInventoryTransaction($db, 'Production Output', $fgId, $acceptedQty, 'IN', null, $destLocId, (int) $user['user_id'], "Completed {$po['order_number']} ({$ref}) stored at {$dest['location_code']}", 'Production', $orderId, $batchId);
                logAudit($db, (int) $user['user_id'], 'PRODUCTION_COMPLETED', 'production', 'production_order', $orderId, "{$ref}: Registered {$acceptedQty} finished goods into {$dest['location_code']} (Rejected: {$rejectedQty})");
                return $ref;
            });

            jsonResponse(true, 'Production completed (' . $outRef . ') and finished goods registered in inventory.', ['output_ref' => $outRef], 201);
        }

        jsonResponse(false, 'Unknown production action.', null, 400);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Production request failed.');
}
