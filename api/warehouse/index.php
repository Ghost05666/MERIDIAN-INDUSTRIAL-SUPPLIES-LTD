<?php
/**
 * Meridian SIWMS - Warehouse Structure, 2D/3D Visualisation & QR Location Lookup API
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('warehouse.view');

        // QR Scan or direct location inspection lookup (never bypasses auth/permissions)
        if (isset($_GET['location_code']) || isset($_GET['location_id'])) {
            $code = strtoupper(trim((string) ($_GET['location_code'] ?? '')));
            $locId = (int) ($_GET['location_id'] ?? 0);

            if ($code !== '') {
                $stmt = $pdo->prepare(
                    'SELECT l.*, z.zone_code, z.zone_name, z.zone_category, w.warehouse_name
                     FROM locations l
                     INNER JOIN zones z ON z.zone_id = l.zone_id
                     INNER JOIN warehouses w ON w.warehouse_id = l.warehouse_id
                     WHERE l.location_code = :code LIMIT 1'
                );
                $stmt->execute(['code' => $code]);
            } else {
                $stmt = $pdo->prepare(
                    'SELECT l.*, z.zone_code, z.zone_name, z.zone_category, w.warehouse_name
                     FROM locations l
                     INNER JOIN zones z ON z.zone_id = l.zone_id
                     INNER JOIN warehouses w ON w.warehouse_id = l.warehouse_id
                     WHERE l.location_id = :id LIMIT 1'
                );
                $stmt->execute(['id' => $locId]);
            }

            $loc = $stmt->fetch();
            if (!$loc) {
                jsonResponse(false, 'Warehouse location not found for code "' . ($code ?: (string) $locId) . '".', null, 404);
            }

            $id = (int) $loc['location_id'];
            $stockStmt = $pdo->prepare(
                'SELECT sb.*, (sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty) AS available_qty,
                        p.sku, p.product_name, u.uom_code, b.batch_number
                 FROM stock_balances sb
                 INNER JOIN products p ON p.product_id = sb.product_id
                 INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
                 LEFT JOIN batches b ON b.batch_id = sb.batch_id
                 WHERE sb.location_id = :id AND sb.quantity_on_hand > 0'
            );
            $stockStmt->execute(['id' => $id]);

            $txStmt = $pdo->prepare(
                'SELECT t.transaction_ref, t.transaction_type, t.quantity, t.occurred_at, p.sku, p.product_name, u.full_name AS performed_by
                 FROM inventory_transactions t
                 INNER JOIN products p ON p.product_id = t.product_id
                 INNER JOIN users u ON u.user_id = t.performed_by
                 WHERE t.source_location_id = :id1 OR t.destination_location_id = :id2
                 ORDER BY t.occurred_at DESC
                 LIMIT 10'
            );
            $txStmt->execute(['id1' => $id, 'id2' => $id]);

            jsonResponse(true, 'Location details loaded.', [
                'location'     => $loc,
                'products'     => $stockStmt->fetchAll(),
                'transactions' => $txStmt->fetchAll(),
            ]);
        }

        $warehouse = $pdo->query('SELECT * FROM warehouses LIMIT 1')->fetch();
        $zones = $pdo->query(
            'SELECT z.*,
                    COUNT(DISTINCT l.location_id) AS location_count,
                    COALESCE(SUM(l.storage_capacity), 0) AS total_capacity,
                    COALESCE(SUM(l.current_utilisation), 0) AS total_utilisation
             FROM zones z
             LEFT JOIN locations l ON l.zone_id = z.zone_id
             GROUP BY z.zone_id
             ORDER BY z.zone_id ASC'
        )->fetchAll();

        $locations = $pdo->query(
            'SELECT l.*, z.zone_code, z.zone_name, z.color_hex,
                    (SELECT COUNT(*) FROM stock_balances sb WHERE sb.location_id = l.location_id AND sb.quantity_on_hand > 0) AS sku_count,
                    (SELECT COALESCE(SUM(sb.quarantined_qty + sb.damaged_qty), 0) FROM stock_balances sb WHERE sb.location_id = l.location_id) AS hold_qty
             FROM locations l
             INNER JOIN zones z ON z.zone_id = l.zone_id
             ORDER BY z.zone_id ASC, l.location_code ASC'
        )->fetchAll();

        jsonResponse(true, 'Warehouse data loaded.', [
            'warehouse' => $warehouse,
            'zones'     => $zones,
            'locations' => $locations,
        ]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('warehouse.manage');
        $data = readJsonInput();
        requireCsrfToken($data);

        $locId   = (int) ($data['location_id'] ?? 0);
        $zoneId  = (int) ($data['zone_id'] ?? 0);
        $code    = strtoupper(trim((string) ($data['location_code'] ?? '')));
        $aisle   = strtoupper(trim((string) ($data['aisle'] ?? 'A01')));
        $rack    = strtoupper(trim((string) ($data['rack'] ?? 'R01')));
        $shelf   = strtoupper(trim((string) ($data['shelf'] ?? 'S01')));
        $bin     = strtoupper(trim((string) ($data['bin'] ?? 'B01')));
        $cap     = (float) ($data['storage_capacity'] ?? 0);
        $status  = (string) ($data['status'] ?? 'Active');
        $type    = trim((string) ($data['location_type'] ?? 'Pallet Rack'));
        $compat  = trim((string) ($data['storage_compatibility'] ?? 'General'));

        if ($zoneId <= 0 || $code === '' || $cap <= 0) {
            jsonResponse(false, 'Zone, unique location code, and positive storage capacity are required.', null, 422);
        }
        if (preg_match('/^Z(0[1-9]|10)\b/', $code)) {
            jsonResponse(false, 'Location code must use approved descriptive zone prefixes (REC, QC, RAW, COMP, FG, PROD, PICK, PACK, DISP, RET), never Z01-Z10.', null, 422);
        }

        $dup = $pdo->prepare('SELECT location_id FROM locations WHERE location_code = :c AND location_id != :id LIMIT 1');
        $dup->execute(['c' => $code, 'id' => $locId]);
        if ($dup->fetchColumn() !== false) {
            jsonResponse(false, 'Duplicate location code: ' . $code . ' already exists.', null, 409);
        }

        if ($locId > 0) {
            $pdo->prepare(
                'UPDATE locations SET zone_id=:z, location_code=:c, aisle=:a, rack=:r, shelf=:s, bin=:b,
                 location_type=:t, storage_compatibility=:comp, storage_capacity=:cap, status=:st
                 WHERE location_id=:id'
            )->execute([
                'z' => $zoneId, 'c' => $code, 'a' => $aisle, 'r' => $rack, 's' => $shelf, 'b' => $bin,
                't' => $type, 'comp' => $compat, 'cap' => $cap, 'st' => $status, 'id' => $locId,
            ]);
            logAudit($pdo, (int) $user['user_id'], 'LOCATION_UPDATED', 'warehouse', 'location', $locId, 'Updated location ' . $code);
            jsonResponse(true, 'Storage location updated successfully.');
        }

        $whId = (int) $pdo->query('SELECT warehouse_id FROM warehouses LIMIT 1')->fetchColumn() ?: 1;
        $pdo->prepare(
            'INSERT INTO locations (warehouse_id, zone_id, location_code, aisle, rack, shelf, bin, location_type, storage_compatibility, storage_capacity, status)
             VALUES (:w, :z, :c, :a, :r, :s, :b, :t, :comp, :cap, :st)'
        )->execute([
            'w' => $whId, 'z' => $zoneId, 'c' => $code, 'a' => $aisle, 'r' => $rack, 's' => $shelf, 'b' => $bin,
            't' => $type, 'comp' => $compat, 'cap' => $cap, 'st' => $status,
        ]);
        $newId = (int) $pdo->lastInsertId();
        logAudit($pdo, (int) $user['user_id'], 'LOCATION_CREATED', 'warehouse', 'location', $newId, 'Created location ' . $code);
        jsonResponse(true, 'Storage location ' . $code . ' created.', ['location_id' => $newId], 201);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Warehouse request failed.');
}
