<?php
/**
 * Meridian SIWMS - Dispatch Confirmation REST API
 * Enforces business rule: Inventory is ONLY deducted when dispatch is successfully confirmed.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$user = requireApiPermission('dispatch.confirm');
$data = readJsonInput();
requireCsrfToken($data);

if (($data['action'] ?? '') === 'mark_delivered') {
    $dispatchId = (int) ($data['dispatch_id'] ?? 0);
    if ($dispatchId <= 0) {
        jsonResponse(false, 'Valid dispatch ID is required.', null, 422);
    }
    try {
        dbTransaction(function (PDO $db) use ($dispatchId, $user): void {
            $stmt = $db->prepare('SELECT dispatch_id, dispatch_ref, order_id, status FROM dispatches WHERE dispatch_id = :id FOR UPDATE');
            $stmt->execute(['id' => $dispatchId]);
            $disp = $stmt->fetch();
            if (!$disp || $disp['status'] !== 'Dispatched') {
                throw new RuntimeException('Only active Dispatched shipments can be marked Delivered.');
            }
            $db->prepare('UPDATE dispatches SET status = "Delivered" WHERE dispatch_id = :id')->execute(['id' => $dispatchId]);
            $db->prepare('UPDATE customer_orders SET status = "Delivered" WHERE order_id = :oid')->execute(['oid' => (int) $disp['order_id']]);
            logAudit($db, (int) $user['user_id'], 'DISPATCH_DELIVERED', 'dispatch', 'dispatch', $dispatchId, "Proof of delivery recorded for {$disp['dispatch_ref']}");
        });
        jsonResponse(true, 'Shipment marked as Delivered.');
    } catch (Throwable $e) {
        handleApiException($e, 'Failed to confirm delivery.');
    }
}

$orderId   = (int) ($data['order_id'] ?? 0);
$dispLocId = (int) ($data['dispatch_location_id'] ?? 0);
$carrier   = trim((string) ($data['carrier_name'] ?? ''));
$vehicle   = trim((string) ($data['vehicle_number'] ?? ''));
$driver    = trim((string) ($data['driver_name'] ?? ''));
$waybill   = trim((string) ($data['waybill_number'] ?? ''));
$notes     = trim((string) ($data['notes'] ?? ''));

if ($orderId <= 0 || $dispLocId <= 0 || $carrier === '') {
    jsonResponse(false, 'Packed customer order, dispatch dock location, and carrier name are required.', null, 422);
}

try {
    $res = dbTransaction(function (PDO $db) use ($orderId, $dispLocId, $carrier, $vehicle, $driver, $waybill, $notes, $user): array {
        $oStmt = $db->prepare('SELECT order_id, order_number, status FROM customer_orders WHERE order_id = :id FOR UPDATE');
        $oStmt->execute(['id' => $orderId]);
        $order = $oStmt->fetch();
        if (!$order) {
            throw new RuntimeException('Customer order not found.');
        }
        if (in_array((string) $order['status'], ['Dispatched', 'Delivered', 'Cancelled'], true)) {
            throw new RuntimeException('Order ' . $order['order_number'] . ' has already been ' . $order['status'] . '.');
        }

        // Deduct physical inventory & fulfil active stock reservations atomically
        $resStmt = $db->prepare(
            'SELECT * FROM stock_reservations WHERE reference_type = "Customer Order" AND reference_id = :oid AND status = "Active" FOR UPDATE'
        );
        $resStmt->execute(['oid' => $orderId]);
        $reservations = $resStmt->fetchAll();

        if (count($reservations) === 0) {
            throw new RuntimeException('No active stock reservations found for ' . $order['order_number'] . '. Cannot confirm dispatch.');
        }

        $dispRef = generateReference('DSP');
        $db->prepare(
            'INSERT INTO dispatches (dispatch_ref, order_id, dispatch_location_id, carrier_name, vehicle_number, driver_name, waybill_number, status, dispatched_by, dispatched_at, notes)
             VALUES (:ref, :oid, :loc, :car, :veh, :drv, :wb, "Dispatched", :uid, NOW(), :notes)'
        )->execute([
            'ref'   => $dispRef,
            'oid'   => $orderId,
            'loc'   => $dispLocId,
            'car'   => $carrier,
            'veh'   => $vehicle ?: null,
            'drv'   => $driver ?: null,
            'wb'    => $waybill ?: null,
            'uid'   => (int) $user['user_id'],
            'notes' => $notes,
        ]);
        $dispatchId = (int) $db->lastInsertId();

        foreach ($reservations as $r) {
            $qty = (float) $r['reserved_qty'];
            $pid = (int) $r['product_id'];
            $loc = (int) $r['location_id'];
            $bid = $r['batch_id'] ? (int) $r['batch_id'] : null;

            // Deduct BOTH on_hand and reserved_qty simultaneously (prevents negative stock)
            adjustStockBalance($db, $pid, $loc, $bid, -$qty, -$qty, 0.0, 0.0);

            $db->prepare('UPDATE stock_reservations SET status = "Fulfilled" WHERE reservation_id = :id')
               ->execute(['id' => (int) $r['reservation_id']]);

            recordInventoryTransaction(
                $db,
                'Dispatch',
                $pid,
                $qty,
                'OUT',
                $loc,
                null,
                (int) $user['user_id'],
                "Confirmed dispatch {$dispRef} for {$order['order_number']} via {$carrier}",
                'Dispatch',
                $dispatchId,
                $bid
            );
        }

        // Complete any remaining pending dispatch rows for this order & mark order Dispatched
        $db->prepare('UPDATE dispatches SET status = "Dispatched", dispatched_at = NOW() WHERE order_id = :oid AND dispatch_id != :did AND status = "Pending"')
           ->execute(['oid' => $orderId, 'did' => $dispatchId]);
        $db->prepare('UPDATE customer_orders SET status = "Dispatched" WHERE order_id = :oid')->execute(['oid' => $orderId]);

        logAudit($db, (int) $user['user_id'], 'DISPATCH_CONFIRMED', 'dispatch', 'dispatch', $dispatchId, "{$dispRef}: Dispatched {$order['order_number']} via {$carrier} and deducted inventory.");

        return ['dispatch_id' => $dispatchId, 'dispatch_ref' => $dispRef];
    });

    jsonResponse(true, 'Dispatch ' . $res['dispatch_ref'] . ' confirmed and inventory deducted.', $res, 201);
} catch (Throwable $e) {
    handleApiException($e, 'Dispatch confirmation failed.');
}
