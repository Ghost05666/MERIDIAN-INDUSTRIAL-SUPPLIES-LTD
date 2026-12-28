<?php
/**
 * Meridian SIWMS - Products REST API
 * Supports list/filter, full product detail (stock, locations, valuation, history),
 * create, update, image upload, and deactivate with unique SKU enforcement.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = getDbConnection();

    if ($method === 'GET') {
        requireApiPermission('products.view');

        if (isset($_GET['id'])) {
            $pid = (int) $_GET['id'];
            $stmt = $pdo->prepare(
                'SELECT p.*, pc.category_name, u.uom_code, u.uom_name,
                        s.supplier_name, z.zone_code, z.zone_name
                 FROM products p
                 INNER JOIN product_categories pc ON pc.category_id = p.category_id
                 INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
                 LEFT JOIN suppliers s ON s.supplier_id = p.primary_supplier_id
                 LEFT JOIN zones z ON z.zone_id = p.preferred_zone_id
                 WHERE p.product_id = :pid'
            );
            $stmt->execute(['pid' => $pid]);
            $product = $stmt->fetch();
            if (!$product) {
                jsonResponse(false, 'Product not found.', null, 404);
            }

            $stockStmt = $pdo->prepare(
                'SELECT sb.*, l.location_code, z.zone_code, z.zone_name, b.batch_number, b.expiry_date
                 FROM stock_balances sb
                 INNER JOIN locations l ON l.location_id = sb.location_id
                 INNER JOIN zones z ON z.zone_id = l.zone_id
                 LEFT JOIN batches b ON b.batch_id = sb.batch_id
                 WHERE sb.product_id = :pid AND sb.quantity_on_hand > 0
                 ORDER BY z.zone_id, l.location_code'
            );
            $stockStmt->execute(['pid' => $pid]);
            $stocks = $stockStmt->fetchAll();

            $txStmt = $pdo->prepare(
                'SELECT t.transaction_ref, t.transaction_type, t.quantity, t.direction, t.reason, t.occurred_at,
                        sl.location_code AS source_code, dl.location_code AS dest_code, us.full_name AS performed_by
                 FROM inventory_transactions t
                 LEFT JOIN locations sl ON sl.location_id = t.source_location_id
                 LEFT JOIN locations dl ON dl.location_id = t.destination_location_id
                 INNER JOIN users us ON us.user_id = t.performed_by
                 WHERE t.product_id = :pid
                 ORDER BY t.occurred_at DESC
                 LIMIT 25'
            );
            $txStmt->execute(['pid' => $pid]);
            $transactions = $txStmt->fetchAll();

            $totalOnHand = array_reduce($stocks, static fn(float $acc, array $r): float => $acc + (float) $r['quantity_on_hand'], 0.0);
            $totalAvail  = array_reduce($stocks, static fn(float $acc, array $r): float => $acc + ((float) $r['quantity_on_hand'] - (float) $r['reserved_qty'] - (float) $r['damaged_qty'] - (float) $r['quarantined_qty']), 0.0);

            jsonResponse(true, 'Product detail loaded.', [
                'product'      => $product,
                'stocks'       => $stocks,
                'transactions' => $transactions,
                'summary'      => [
                    'total_on_hand'  => $totalOnHand,
                    'total_available'=> $totalAvail,
                    'valuation_ngn'  => $totalOnHand * (float) $product['standard_unit_cost'],
                ],
            ]);
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $categoryId = (int) ($_GET['category_id'] ?? 0);
        $status = trim((string) ($_GET['status'] ?? ''));

        $where = ['1=1'];
        $params = [];
        if ($search !== '') {
            $where[] = '(p.sku LIKE :q1 OR p.product_name LIKE :q2 OR p.barcode LIKE :q3)';
            $params['q1'] = "%{$search}%";
            $params['q2'] = "%{$search}%";
            $params['q3'] = "%{$search}%";
        }
        if ($categoryId > 0) {
            $where[] = 'p.category_id = :cid';
            $params['cid'] = $categoryId;
        }
        if ($status !== '') {
            $where[] = 'p.status = :st';
            $params['st'] = $status;
        }

        $sql = 'SELECT p.*, pc.category_name, u.uom_code, s.supplier_name, z.zone_code, z.zone_name,
                       COALESCE(SUM(sb.quantity_on_hand), 0) AS on_hand,
                       COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) AS available_qty,
                       COALESCE(SUM(sb.quantity_on_hand), 0) * p.standard_unit_cost AS valuation_ngn
                FROM products p
                INNER JOIN product_categories pc ON pc.category_id = p.category_id
                INNER JOIN units_of_measurement u ON u.uom_id = p.uom_id
                LEFT JOIN suppliers s ON s.supplier_id = p.primary_supplier_id
                LEFT JOIN zones z ON z.zone_id = p.preferred_zone_id
                LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
                WHERE ' . implode(' AND ', $where) . '
                GROUP BY p.product_id
                ORDER BY p.product_id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(true, 'Products retrieved.', [
            'products'   => $stmt->fetchAll(),
            'categories' => $pdo->query('SELECT * FROM product_categories ORDER BY category_name')->fetchAll(),
            'uoms'       => $pdo->query('SELECT * FROM units_of_measurement ORDER BY uom_name')->fetchAll(),
            'suppliers'  => $pdo->query('SELECT supplier_id, supplier_name FROM suppliers WHERE status = "Active" ORDER BY supplier_name')->fetchAll(),
            'zones'      => $pdo->query('SELECT zone_id, zone_code, zone_name FROM zones ORDER BY zone_id')->fetchAll(),
        ]);
    }

    if ($method === 'POST') {
        $user = requireApiPermission('products.manage');
        $data = readJsonInput();
        requireCsrfToken($data);

        $action = (string) ($data['action'] ?? 'save');

        if ($action === 'deactivate') {
            $pid = (int) ($data['product_id'] ?? 0);
            if ($pid <= 0) {
                jsonResponse(false, 'Valid product ID is required.', null, 422);
            }
            $upd = $pdo->prepare('UPDATE products SET status = "Inactive" WHERE product_id = :pid');
            $upd->execute(['pid' => $pid]);
            logAudit($pdo, (int) $user['user_id'], 'PRODUCT_DEACTIVATED', 'products', 'product', $pid, 'Product deactivated.');
            jsonResponse(true, 'Product deactivated successfully.');
        }

        $productId   = (int) ($data['product_id'] ?? 0);
        $sku         = strtoupper(trim((string) ($data['sku'] ?? '')));
        $productName = trim((string) ($data['product_name'] ?? ''));
        $categoryId  = (int) ($data['category_id'] ?? 0);
        $uomId       = (int) ($data['uom_id'] ?? 0);

        if ($sku === '' || $productName === '' || $categoryId <= 0 || $uomId <= 0) {
            jsonResponse(false, 'SKU, product name, category, and unit of measurement are required.', null, 422);
        }

        // Enforce unique SKU
        $dupStmt = $pdo->prepare('SELECT product_id FROM products WHERE sku = :sku AND product_id != :pid LIMIT 1');
        $dupStmt->execute(['sku' => $sku, 'pid' => $productId]);
        if ($dupStmt->fetchColumn() !== false) {
            jsonResponse(false, 'Duplicate SKU: "' . $sku . '" already exists.', null, 409);
        }

        $imagePath = null;
        if (!empty($_FILES['product_image']) && ($_FILES['product_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $imagePath = handleSecureUpload($_FILES['product_image'], 'product-images', [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ]);
        }

        $fields = [
            'sku'                  => $sku,
            'product_name'         => $productName,
            'description'          => trim((string) ($data['description'] ?? '')),
            'category_id'          => $categoryId,
            'subcategory'          => trim((string) ($data['subcategory'] ?? '')),
            'barcode'              => trim((string) ($data['barcode'] ?? '')) ?: null,
            'uom_id'               => $uomId,
            'min_stock'            => max(0.0, (float) ($data['min_stock'] ?? 0)),
            'max_stock'            => max(0.0, (float) ($data['max_stock'] ?? 1000)),
            'reorder_level'        => max(0.0, (float) ($data['reorder_level'] ?? 20)),
            'reorder_quantity'     => max(0.0, (float) ($data['reorder_quantity'] ?? 100)),
            'standard_unit_cost'   => max(0.0, (float) ($data['standard_unit_cost'] ?? 0)),
            'primary_supplier_id'  => ((int) ($data['primary_supplier_id'] ?? 0)) ?: null,
            'lead_time_days'       => max(1, (int) ($data['lead_time_days'] ?? 7)),
            'weight_kg'            => ($data['weight_kg'] ?? '') !== '' ? (float) $data['weight_kg'] : null,
            'dimensions_cm'        => trim((string) ($data['dimensions_cm'] ?? '')) ?: null,
            'storage_requirements' => trim((string) ($data['storage_requirements'] ?? 'Ambient Dry Storage')),
            'preferred_zone_id'    => ((int) ($data['preferred_zone_id'] ?? 0)) ?: null,
            'batch_tracking'       => !empty($data['batch_tracking']) ? 1 : 0,
            'expiry_tracking'      => !empty($data['expiry_tracking']) ? 1 : 0,
            'status'               => in_array(($data['status'] ?? 'Active'), ['Active', 'Inactive', 'Discontinued'], true) ? $data['status'] : 'Active',
        ];

        if ($productId > 0) {
            $imgSql = $imagePath !== null ? ', product_image = :product_image' : '';
            if ($imagePath !== null) {
                $fields['product_image'] = $imagePath;
            }
            $fields['product_id'] = $productId;

            $upd = $pdo->prepare(
                "UPDATE products SET
                    sku = :sku, product_name = :product_name, description = :description,
                    category_id = :category_id, subcategory = :subcategory, barcode = :barcode,
                    uom_id = :uom_id, min_stock = :min_stock, max_stock = :max_stock,
                    reorder_level = :reorder_level, reorder_quantity = :reorder_quantity,
                    standard_unit_cost = :standard_unit_cost, primary_supplier_id = :primary_supplier_id,
                    lead_time_days = :lead_time_days, weight_kg = :weight_kg, dimensions_cm = :dimensions_cm,
                    storage_requirements = :storage_requirements, preferred_zone_id = :preferred_zone_id,
                    batch_tracking = :batch_tracking, expiry_tracking = :expiry_tracking, status = :status
                    {$imgSql}
                 WHERE product_id = :product_id"
            );
            $upd->execute($fields);
            logAudit($pdo, (int) $user['user_id'], 'PRODUCT_UPDATED', 'products', 'product', $productId, 'Updated SKU ' . $sku);
            jsonResponse(true, 'Product updated successfully.', ['product_id' => $productId]);
        }

        $fields['product_image'] = $imagePath;
        $ins = $pdo->prepare(
            'INSERT INTO products (
                sku, product_name, description, category_id, subcategory, product_image, barcode,
                uom_id, min_stock, max_stock, reorder_level, reorder_quantity, standard_unit_cost,
                primary_supplier_id, lead_time_days, weight_kg, dimensions_cm, storage_requirements,
                preferred_zone_id, batch_tracking, expiry_tracking, status
             ) VALUES (
                :sku, :product_name, :description, :category_id, :subcategory, :product_image, :barcode,
                :uom_id, :min_stock, :max_stock, :reorder_level, :reorder_quantity, :standard_unit_cost,
                :primary_supplier_id, :lead_time_days, :weight_kg, :dimensions_cm, :storage_requirements,
                :preferred_zone_id, :batch_tracking, :expiry_tracking, :status
             )'
        );
        $ins->execute($fields);
        $newId = (int) $pdo->lastInsertId();
        logAudit($pdo, (int) $user['user_id'], 'PRODUCT_CREATED', 'products', 'product', $newId, 'Created SKU ' . $sku);
        jsonResponse(true, 'Product created successfully.', ['product_id' => $newId], 201);
    }

    jsonResponse(false, 'Method not allowed.', null, 405);
} catch (Throwable $e) {
    handleApiException($e, 'Product request failed.');
}
