<?php
/**
 * Meridian SIWMS - Procurement & Suppliers REST API
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('procurement.view');

        $suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY supplier_id DESC')->fetchAll();

        $pos = $pdo->query(
            'SELECT po.*, s.supplier_name, u1.full_name AS created_by_name, u2.full_name AS approved_by_name,
                    (SELECT COUNT(*) FROM purchase_order_items poi WHERE poi.po_id = po.po_id) AS item_count
             FROM purchase_orders po
             INNER JOIN suppliers s ON s.supplier_id = po.supplier_id
             INNER JOIN users u1 ON u1.user_id = po.created_by
             LEFT JOIN users u2 ON u2.user_id = po.approved_by
             ORDER BY po.po_id DESC'
        )->fetchAll();

        $poItems = $pdo->query(
            'SELECT poi.*, p.sku, p.product_name, u.uom_code
             FROM purchase_order_items poi
             INNER JOIN products p ON p.product_id = poi.product_id
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             ORDER BY poi.po_item_id ASC'
        )->fetchAll();

        $itemsByPo = [];
        foreach ($poItems as $it) {
            $itemsByPo[(int) $it['po_id']][] = $it;
        }
        foreach ($pos as &$po) {
            $po['items'] = $itemsByPo[(int) $po['po_id']] ?? [];
        }

        $products = $pdo->query(
            'SELECT p.product_id, p.sku, p.product_name, p.standard_unit_cost, u.uom_code
             FROM products p
             INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
             WHERE p.status = "Active"
             ORDER BY p.product_name'
        )->fetchAll();

        jsonResponse(true, 'Procurement data retrieved.', [
            'suppliers'       => $suppliers,
            'purchase_orders' => $pos,
            'products'        => $products,
        ]);
    }

    if ($method === 'POST') {
        $data = readJsonInput();
        requireCsrfToken($data);
        $action = (string) ($data['action'] ?? '');

        if ($action === 'save_supplier') {
            $user = requireApiPermission('procurement.manage');
            $sid  = (int) ($data['supplier_id'] ?? 0);
            $name = trim((string) ($data['supplier_name'] ?? ''));
            $contact = trim((string) ($data['contact_person'] ?? ''));
            $email = trim((string) ($data['email'] ?? ''));
            $phone = trim((string) ($data['phone'] ?? ''));
            $address = trim((string) ($data['address'] ?? ''));

            if ($name === '' || $contact === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || $address === '') {
                jsonResponse(false, 'Supplier name, contact person, valid email, phone, and address are required.', null, 422);
            }

            $params = [
                'name'     => $name,
                'contact'  => $contact,
                'email'    => $email,
                'phone'    => $phone,
                'address'  => $address,
                'prods'    => trim((string) ($data['products_supplied'] ?? '')),
                'lead'     => max(1, (int) ($data['lead_time_days'] ?? 7)),
                'terms'    => trim((string) ($data['payment_terms'] ?? 'Net 30')),
                'status'   => in_array(($data['status'] ?? 'Active'), ['Active', 'Inactive', 'Suspended'], true) ? $data['status'] : 'Active',
            ];

            if ($sid > 0) {
                $params['sid'] = $sid;
                $pdo->prepare(
                    'UPDATE suppliers SET supplier_name=:name, contact_person=:contact, email=:email, phone=:phone,
                     address=:address, products_supplied=:prods, lead_time_days=:lead, payment_terms=:terms, status=:status
                     WHERE supplier_id=:sid'
                )->execute($params);
                logAudit($pdo, (int) $user['user_id'], 'SUPPLIER_UPDATED', 'procurement', 'supplier', $sid, 'Updated supplier ' . $name);
                jsonResponse(true, 'Supplier updated successfully.');
            }

            $params['code'] = generateReference('SUP');
            $pdo->prepare(
                'INSERT INTO suppliers (supplier_code, supplier_name, contact_person, email, phone, address, products_supplied, lead_time_days, payment_terms, status)
                 VALUES (:code, :name, :contact, :email, :phone, :address, :prods, :lead, :terms, :status)'
            )->execute($params);
            $newId = (int) $pdo->lastInsertId();
            logAudit($pdo, (int) $user['user_id'], 'SUPPLIER_CREATED', 'procurement', 'supplier', $newId, 'Created supplier ' . $name);
            jsonResponse(true, 'Supplier created successfully.', ['supplier_id' => $newId], 201);
        }

        if ($action === 'create_po') {
            $user = requireApiPermission('procurement.manage');
            $supplierId = (int) ($data['supplier_id'] ?? 0);
            $expectedDate = trim((string) ($data['expected_delivery_date'] ?? '')) ?: null;
            $items = $data['items'] ?? [];
            $submitNow = !empty($data['submit_for_approval']);

            if ($supplierId <= 0 || !is_array($items) || count($items) === 0) {
                jsonResponse(false, 'Select a supplier and add at least one product line.', null, 422);
            }

            $poId = dbTransaction(function (PDO $db) use ($supplierId, $expectedDate, $items, $submitNow, $data, $user): int {
                $poNumber = generateReference('PO');
                $status = $submitNow ? 'Pending Approval' : 'Draft';
                $subtotal = 0.0;
                $cleanItems = [];

                foreach ($items as $it) {
                    $pid = (int) ($it['product_id'] ?? 0);
                    $qty = (float) ($it['ordered_qty'] ?? 0);
                    $price = (float) ($it['unit_price'] ?? 0);
                    if ($pid <= 0 || $qty <= 0 || $price < 0) {
                        throw new RuntimeException('Every PO line must have a valid product, positive quantity, and non-negative unit price.');
                    }
                    $lineSub = round($qty * $price, 2);
                    $subtotal += $lineSub;
                    $cleanItems[] = ['pid' => $pid, 'qty' => $qty, 'price' => $price, 'sub' => $lineSub];
                }

                $tax = round($subtotal * 0.075, 2); // Nigerian 7.5% VAT
                $total = round($subtotal + $tax, 2);

                $insPo = $db->prepare(
                    'INSERT INTO purchase_orders (po_number, supplier_id, order_date, expected_delivery_date, status, subtotal, tax_amount, total_cost, notes, created_by)
                     VALUES (:num, :sid, CURDATE(), :exp, :st, :sub, :tax, :tot, :notes, :uid)'
                );
                $insPo->execute([
                    'num'   => $poNumber,
                    'sid'   => $supplierId,
                    'exp'   => $expectedDate,
                    'st'    => $status,
                    'sub'   => $subtotal,
                    'tax'   => $tax,
                    'tot'   => $total,
                    'notes' => trim((string) ($data['notes'] ?? '')),
                    'uid'   => (int) $user['user_id'],
                ]);
                $id = (int) $db->lastInsertId();

                $insItem = $db->prepare(
                    'INSERT INTO purchase_order_items (po_id, product_id, ordered_qty, unit_price, line_subtotal)
                     VALUES (:po, :pid, :qty, :price, :sub)'
                );
                foreach ($cleanItems as $ci) {
                    $insItem->execute(['po' => $id, 'pid' => $ci['pid'], 'qty' => $ci['qty'], 'price' => $ci['price'], 'sub' => $ci['sub']]);
                }

                logAudit($db, (int) $user['user_id'], 'PO_CREATED', 'procurement', 'purchase_order', $id, "Created {$poNumber} ({$status}) totalling NGN {$total}");
                return $id;
            });

            jsonResponse(true, 'Purchase order created successfully.', ['po_id' => $poId], 201);
        }

        if ($action === 'update_po_status') {
            $poId = (int) ($data['po_id'] ?? 0);
            $nextStatus = (string) ($data['status'] ?? '');
            $allowed = ['Pending Approval', 'Approved', 'Closed', 'Cancelled'];
            if ($poId <= 0 || !in_array($nextStatus, $allowed, true)) {
                jsonResponse(false, 'Valid purchase order ID and target status are required.', null, 422);
            }

            $user = in_array($nextStatus, ['Approved', 'Closed', 'Cancelled'], true)
                ? requireApiPermission('procurement.approve')
                : requireApiPermission('procurement.manage');

            dbTransaction(function (PDO $db) use ($poId, $nextStatus, $user): void {
                $stmt = $db->prepare('SELECT po_number, status FROM purchase_orders WHERE po_id = :id FOR UPDATE');
                $stmt->execute(['id' => $poId]);
                $po = $stmt->fetch();
                if (!$po) {
                    throw new RuntimeException('Purchase order not found.');
                }

                if ($nextStatus === 'Approved') {
                    $db->prepare('UPDATE purchase_orders SET status = "Approved", approved_by = :uid, approved_at = NOW() WHERE po_id = :id')
                       ->execute(['uid' => (int) $user['user_id'], 'id' => $poId]);
                } else {
                    $db->prepare('UPDATE purchase_orders SET status = :st WHERE po_id = :id')
                       ->execute(['st' => $nextStatus, 'id' => $poId]);
                }

                logAudit($db, (int) $user['user_id'], 'PO_STATUS_' . strtoupper(str_replace(' ', '_', $nextStatus)), 'procurement', 'purchase_order', $poId, $po['po_number'] . ' -> ' . $nextStatus);
            });

            jsonResponse(true, 'Purchase order status updated to ' . $nextStatus . '.');
        }

        jsonResponse(false, 'Unknown procurement action.', null, 400);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Procurement request failed.');
}
