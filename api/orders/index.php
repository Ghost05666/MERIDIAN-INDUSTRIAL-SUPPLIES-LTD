<?php
/**
 * Meridian SIWMS - Customer Orders, Reservations, FIFO Picking & Packing REST API
 * Note: Inventory quantity_on_hand is NOT deducted until Dispatch is confirmed in api/dispatch/index.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('orders.view');

        $customers = $pdo->query('SELECT * FROM customers ORDER BY customer_id DESC')->fetchAll();
        $orders = $pdo->query(
            'SELECT o.*, c.customer_name, u.full_name AS created_by_name
             FROM customer_orders o
             INNER JOIN customers c ON c.customer_id = o.customer_id
             INNER JOIN users u ON u.user_id = o.created_by
             ORDER BY o.order_id DESC'
        )->fetchAll();

        $oItems = $pdo->query(
            'SELECT oi.*, p.sku, p.product_name, u.uom_code
             FROM customer_order_items oi
             INNER JOIN products p ON p.product_id = oi.product_id
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id'
        )->fetchAll();
        $byOrder = [];
        foreach ($oItems as $it) {
            $byOrder[(int) $it['order_id']][] = $it;
        }
        foreach ($orders as &$ord) {
            $ord['items'] = $byOrder[(int) $ord['order_id']] ?? [];
        }

        $picks = $pdo->query(
            'SELECT pt.*, o.order_number, c.customer_name, p.sku, p.product_name,
                    l.location_code, z.zone_name, b.batch_number, u.full_name AS assigned_name
             FROM picking_tasks pt
             INNER JOIN customer_orders o ON o.order_id = pt.order_id
             INNER JOIN customers c ON c.customer_id = o.customer_id
             INNER JOIN products p ON p.product_id = pt.product_id
             INNER JOIN locations l ON l.location_id = pt.source_location_id
             INNER JOIN zones z ON z.zone_id = l.zone_id
             LEFT JOIN batches b ON b.batch_id = pt.batch_id
             LEFT JOIN users u ON u.user_id = pt.assigned_to
             ORDER BY pt.picking_task_id DESC'
        )->fetchAll();

        $packings = $pdo->query(
            'SELECT pk.*, o.order_number, c.customer_name, l.location_code, u.full_name AS packed_by_name
             FROM packing_records pk
             INNER JOIN customer_orders o ON o.order_id = pk.order_id
             INNER JOIN customers c ON c.customer_id = o.customer_id
             INNER JOIN locations l ON l.location_id = pk.packing_location_id
             INNER JOIN users u ON u.user_id = pk.packed_by
             ORDER BY pk.packing_id DESC'
        )->fetchAll();

        $dispatches = $pdo->query(
            'SELECT d.*, o.order_number, c.customer_name, l.location_code, u.full_name AS dispatched_by_name
             FROM dispatches d
             INNER JOIN customer_orders o ON o.order_id = d.order_id
             INNER JOIN customers c ON c.customer_id = o.customer_id
             INNER JOIN locations l ON l.location_id = d.dispatch_location_id
             INNER JOIN users u ON u.user_id = d.dispatched_by
             ORDER BY d.dispatch_id DESC'
        )->fetchAll();

        $products = $pdo->query(
            'SELECT p.product_id, p.sku, p.product_name, p.standard_unit_cost,
                    COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) AS available_qty
             FROM products p
             LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
             WHERE p.status = "Active"
             GROUP BY p.product_id
             ORDER BY p.product_name'
        )->fetchAll();

        $packLocs = $pdo->query('SELECT l.location_id, l.location_code FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id WHERE z.zone_code = "PACK"')->fetchAll();
        $dispLocs = $pdo->query('SELECT l.location_id, l.location_code FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id WHERE z.zone_code = "DISP"')->fetchAll();

        jsonResponse(true, 'Orders & fulfilment data loaded.', [
            'customers'         => $customers,
            'orders'            => $orders,
            'picking_tasks'     => $picks,
            'packing_records'   => $packings,
            'dispatches'        => $dispatches,
            'products'          => $products,
            'packing_locations' => $packLocs,
            'dispatch_locations'=> $dispLocs,
        ]);
    }

    if ($method === 'POST') {
        $data = readJsonInput();
        requireCsrfToken($data);
        $action = (string) ($data['action'] ?? '');

        if ($action === 'save_customer') {
            $user = requireApiPermission('orders.manage');
            $name = trim((string) ($data['customer_name'] ?? ''));
            $contact = trim((string) ($data['contact_person'] ?? ''));
            $phone = trim((string) ($data['phone'] ?? ''));
            $email = trim((string) ($data['email'] ?? ''));
            $address = trim((string) ($data['address'] ?? ''));
            if ($name === '' || $contact === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $address === '') {
                jsonResponse(false, 'All customer contact fields are required.', null, 422);
            }
            $pdo->prepare(
                'INSERT INTO customers (customer_code, customer_name, contact_person, phone, email, address, status)
                 VALUES (:code, :name, :contact, :phone, :email, :addr, "Active")'
            )->execute([
                'code'    => generateReference('CUS'),
                'name'    => $name,
                'contact' => $contact,
                'phone'   => $phone,
                'email'   => $email,
                'addr'    => $address,
            ]);
            $cid = (int) $pdo->lastInsertId();
            logAudit($pdo, (int) $user['user_id'], 'CUSTOMER_CREATED', 'orders', 'customer', $cid, 'Created customer ' . $name);
            jsonResponse(true, 'Customer added successfully.', ['customer_id' => $cid], 201);
        }

        if ($action === 'create_order') {
            $user = requireApiPermission('orders.manage');
            $customerId = (int) ($data['customer_id'] ?? 0);
            $requiredDate = trim((string) ($data['required_date'] ?? '')) ?: null;
            $items = $data['items'] ?? [];
            if ($customerId <= 0 || !is_array($items) || count($items) === 0) {
                jsonResponse(false, 'Select a customer and add at least one product.', null, 422);
            }

            $res = dbTransaction(function (PDO $db) use ($customerId, $requiredDate, $items, $data, $user): array {
                $orderNumber = generateReference('SO');
                $totalAmount = 0.0;

                $db->prepare(
                    'INSERT INTO customer_orders (order_number, customer_id, order_date, required_date, status, total_amount, notes, created_by)
                     VALUES (:num, :cid, CURDATE(), :req, "Reserved", 0.00, :notes, :uid)'
                )->execute([
                    'num'   => $orderNumber,
                    'cid'   => $customerId,
                    'req'   => $requiredDate,
                    'notes' => trim((string) ($data['notes'] ?? '')),
                    'uid'   => (int) $user['user_id'],
                ]);
                $orderId = (int) $db->lastInsertId();

                foreach ($items as $it) {
                    $pid = (int) ($it['product_id'] ?? 0);
                    $qty = round((float) ($it['ordered_qty'] ?? 0), 3);
                    if ($pid <= 0 || $qty <= 0) {
                        throw new RuntimeException('Each order item must specify a valid product and positive quantity.');
                    }

                    $pStmt = $db->prepare('SELECT sku, product_name, standard_unit_cost FROM products WHERE product_id = :pid');
                    $pStmt->execute(['pid' => $pid]);
                    $prod = $pStmt->fetch();
                    if (!$prod) {
                        throw new RuntimeException('Selected product does not exist.');
                    }

                    $unitPrice = isset($it['unit_price']) && (float) $it['unit_price'] > 0
                        ? (float) $it['unit_price']
                        : (float) $prod['standard_unit_cost'];
                    $lineTotal = round($qty * $unitPrice, 2);
                    $totalAmount += $lineTotal;

                    // FIFO stock allocation across non-restricted zones (PICK, FG, COMP, RAW)
                    $slotsStmt = $db->prepare(
                        'SELECT sb.balance_id, sb.location_id, sb.batch_id,
                                (sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty) AS avail
                         FROM stock_balances sb
                         INNER JOIN locations l ON l.location_id = sb.location_id
                         INNER JOIN zones z ON z.zone_id = l.zone_id
                         LEFT JOIN batches b ON b.batch_id = sb.batch_id
                         WHERE sb.product_id = :pid
                           AND z.zone_code IN ("PICK","FG","COMP","RAW")
                           AND (sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty) > 0
                         ORDER BY (b.expiry_date IS NULL) ASC, b.expiry_date ASC, sb.balance_id ASC
                         FOR UPDATE'
                    );
                    $slotsStmt->execute(['pid' => $pid]);
                    $slots = $slotsStmt->fetchAll();

                    $totalAvail = array_reduce($slots, static fn(float $a, array $s): float => $a + (float) $s['avail'], 0.0);
                    if ($totalAvail + 0.0001 < $qty) {
                        throw new RuntimeException(
                            sprintf('Insufficient available stock for %s (%s). Available: %s, Requested: %s.', $prod['product_name'], $prod['sku'], formatQty($totalAvail), formatQty($qty))
                        );
                    }

                    $db->prepare(
                        'INSERT INTO customer_order_items (order_id, product_id, ordered_qty, reserved_qty, unit_price, line_total)
                         VALUES (:oid, :pid, :oq, :rq, :up, :lt)'
                    )->execute(['oid' => $orderId, 'pid' => $pid, 'oq' => $qty, 'rq' => $qty, 'up' => $unitPrice, 'lt' => $lineTotal]);
                    $orderItemId = (int) $db->lastInsertId();

                    $remainingToReserve = $qty;
                    foreach ($slots as $slot) {
                        if ($remainingToReserve <= 0.0001) {
                            break;
                        }
                        $take = min($remainingToReserve, (float) $slot['avail']);
                        $locId = (int) $slot['location_id'];
                        $batchId = $slot['batch_id'] ? (int) $slot['batch_id'] : null;

                        adjustStockBalance($db, $pid, $locId, $batchId, 0.0, $take, 0.0, 0.0);

                        $db->prepare(
                            'INSERT INTO stock_reservations (reservation_ref, product_id, location_id, batch_id, reference_type, reference_id, reserved_qty, status, created_by)
                             VALUES (:ref, :pid, :loc, :bid, "Customer Order", :oid, :qty, "Active", :uid)'
                        )->execute([
                            'ref' => generateReference('RES'),
                            'pid' => $pid,
                            'loc' => $locId,
                            'bid' => $batchId,
                            'oid' => $orderId,
                            'qty' => $take,
                            'uid' => (int) $user['user_id'],
                        ]);

                        // Automatically generate FIFO picking task
                        $db->prepare(
                            'INSERT INTO picking_tasks (task_ref, order_id, order_item_id, product_id, source_location_id, batch_id, required_qty, status, assigned_to)
                             VALUES (:ref, :oid, :oiid, :pid, :loc, :bid, :qty, "Pending", :uid)'
                        )->execute([
                            'ref'  => generateReference('PCK'),
                            'oid'  => $orderId,
                            'oiid' => $orderItemId,
                            'pid'  => $pid,
                            'loc'  => $locId,
                            'bid'  => $batchId,
                            'qty'  => $take,
                            'uid'  => (int) $user['user_id'],
                        ]);

                        recordInventoryTransaction($db, 'Reservation', $pid, $take, 'HOLD', $locId, $locId, (int) $user['user_id'], "FIFO stock reserved for {$orderNumber}", 'Customer Order', $orderId, $batchId);
                        $remainingToReserve -= $take;
                    }
                }

                $db->prepare('UPDATE customer_orders SET total_amount = :tot WHERE order_id = :id')
                   ->execute(['tot' => $totalAmount, 'id' => $orderId]);

                logAudit($db, (int) $user['user_id'], 'CUSTOMER_ORDER_CREATED', 'orders', 'customer_order', $orderId, "Created {$orderNumber} with FIFO reservations and picking tasks.");
                return ['order_id' => $orderId, 'order_number' => $orderNumber];
            });

            jsonResponse(true, 'Customer order ' . $res['order_number'] . ' created, stock reserved, and FIFO picking tasks generated.', $res, 201);
        }

        if ($action === 'cancel_order') {
            $user = requireApiPermission('orders.manage');
            $orderId = (int) ($data['order_id'] ?? 0);
            dbTransaction(function (PDO $db) use ($orderId, $user): void {
                $stmt = $db->prepare('SELECT order_number, status FROM customer_orders WHERE order_id = :id FOR UPDATE');
                $stmt->execute(['id' => $orderId]);
                $order = $stmt->fetch();
                if (!$order) {
                    throw new RuntimeException('Customer order not found.');
                }
                if (in_array((string) $order['status'], ['Dispatched', 'Delivered', 'Cancelled'], true)) {
                    throw new RuntimeException('Orders already dispatched, delivered, or cancelled cannot be cancelled.');
                }

                // Release active stock reservations
                $resStmt = $db->prepare('SELECT * FROM stock_reservations WHERE reference_type = "Customer Order" AND reference_id = :id AND status = "Active" FOR UPDATE');
                $resStmt->execute(['id' => $orderId]);
                foreach ($resStmt->fetchAll() as $r) {
                    adjustStockBalance($db, (int) $r['product_id'], (int) $r['location_id'], $r['batch_id'] ? (int) $r['batch_id'] : null, 0.0, -(float) $r['reserved_qty']);
                    $db->prepare('UPDATE stock_reservations SET status = "Released" WHERE reservation_id = :rid')->execute(['rid' => (int) $r['reservation_id']]);
                    recordInventoryTransaction($db, 'Reservation Release', (int) $r['product_id'], (float) $r['reserved_qty'], 'MOVE', (int) $r['location_id'], (int) $r['location_id'], (int) $user['user_id'], "Released reservation on cancelled {$order['order_number']}", 'Customer Order', $orderId);
                }

                $db->prepare('UPDATE picking_tasks SET status = "Cancelled" WHERE order_id = :id AND status != "Completed"')->execute(['id' => $orderId]);
                $db->prepare('UPDATE customer_orders SET status = "Cancelled" WHERE order_id = :id')->execute(['id' => $orderId]);
                logAudit($db, (int) $user['user_id'], 'ORDER_CANCELLED', 'orders', 'customer_order', $orderId, "Cancelled {$order['order_number']} and released stock reservations.");
            });
            jsonResponse(true, 'Order cancelled and stock reservations released.');
        }

        if ($action === 'confirm_pick') {
            $user = requireApiPermission('fulfilment.execute');
            $taskId = (int) ($data['picking_task_id'] ?? 0);
            $pickedQty = round((float) ($data['picked_qty'] ?? 0), 3);
            $discrepancy = trim((string) ($data['discrepancy_notes'] ?? ''));

            dbTransaction(function (PDO $db) use ($taskId, $pickedQty, $discrepancy, $user): void {
                $stmt = $db->prepare('SELECT * FROM picking_tasks WHERE picking_task_id = :id FOR UPDATE');
                $stmt->execute(['id' => $taskId]);
                $task = $stmt->fetch();
                if (!$task || $task['status'] === 'Completed') {
                    throw new RuntimeException('Picking task not found or already completed.');
                }
                if ($pickedQty <= 0 || $pickedQty > (float) $task['required_qty'] + 0.0001) {
                    throw new RuntimeException('Picked quantity must be between 0 and required quantity.');
                }

                $status = abs($pickedQty - (float) $task['required_qty']) < 0.001 ? 'Completed' : 'Discrepancy';
                $db->prepare(
                    'UPDATE picking_tasks SET picked_qty = :pq, discrepancy_notes = :dn, status = :st, assigned_to = :uid, picked_at = NOW() WHERE picking_task_id = :id'
                )->execute(['pq' => $pickedQty, 'dn' => $discrepancy ?: null, 'st' => $status, 'uid' => (int) $user['user_id'], 'id' => $taskId]);

                $db->prepare('UPDATE customer_order_items SET picked_qty = picked_qty + :pq WHERE order_item_id = :id')
                   ->execute(['pq' => $pickedQty, 'id' => (int) $task['order_item_id']]);

                $db->prepare('UPDATE customer_orders SET status = "Picking" WHERE order_id = :id AND status = "Reserved"')
                   ->execute(['id' => (int) $task['order_id']]);

                recordInventoryTransaction($db, 'Picking', (int) $task['product_id'], $pickedQty, 'MOVE', (int) $task['source_location_id'], (int) $task['source_location_id'], (int) $user['user_id'], "Picked {$task['task_ref']} (inventory deduction deferred until dispatch confirmation)", 'Picking', $taskId, $task['batch_id'] ? (int) $task['batch_id'] : null);
                logAudit($db, (int) $user['user_id'], 'PICKING_CONFIRMED', 'orders', 'picking_task', $taskId, "Confirmed {$pickedQty} units on {$task['task_ref']}");
            });

            jsonResponse(true, 'Picking task confirmed.');
        }

        if ($action === 'pack_order') {
            $user = requireApiPermission('fulfilment.execute');
            $orderId = (int) ($data['order_id'] ?? 0);
            $packLocId = (int) ($data['packing_location_id'] ?? 0);
            $pkgCount = max(1, (int) ($data['package_count'] ?? 1));
            $weight = ($data['total_weight_kg'] ?? '') !== '' ? (float) $data['total_weight_kg'] : null;
            $details = trim((string) ($data['package_details'] ?? 'Standard industrial export crate'));

            if ($orderId <= 0 || $packLocId <= 0) {
                jsonResponse(false, 'Order and packing station are required.', null, 422);
            }

            $packRef = dbTransaction(function (PDO $db) use ($orderId, $packLocId, $pkgCount, $weight, $details, $user): string {
                $ref = generateReference('PKG');
                $db->prepare(
                    'INSERT INTO packing_records (packing_ref, order_id, packing_location_id, package_count, total_weight_kg, package_details, packed_by)
                     VALUES (:ref, :oid, :loc, :cnt, :wt, :det, :uid)'
                )->execute(['ref' => $ref, 'oid' => $orderId, 'loc' => $packLocId, 'cnt' => $pkgCount, 'wt' => $weight, 'det' => $details, 'uid' => (int) $user['user_id']]);

                $db->prepare('UPDATE customer_orders SET status = "Packed" WHERE order_id = :id')->execute(['id' => $orderId]);
                logAudit($db, (int) $user['user_id'], 'ORDER_PACKED', 'orders', 'customer_order', $orderId, "Packed order #{$orderId} ({$ref}, {$pkgCount} packages)");
                return $ref;
            });

            jsonResponse(true, 'Order packed (' . $packRef . ') and ready for dispatch.', ['packing_ref' => $packRef], 201);
        }

        jsonResponse(false, 'Unknown orders action.', null, 400);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Customer order request failed.');
}
