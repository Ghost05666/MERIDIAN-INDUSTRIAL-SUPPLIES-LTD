<?php
/**
 * Meridian SIWMS - Reports & Analytics REST API
 * Provides all 12 operational reports, 5 live KPIs, date/product/category/zone filters, and CSV export.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requireApiPermission('reports.view');

try {
    $pdo = getDbConnection();
    $reportType = (string) ($_GET['report'] ?? 'inventory_status');
    $format     = (string) ($_GET['format'] ?? 'json');
    $dateFrom   = trim((string) ($_GET['date_from'] ?? ''));
    $dateTo     = trim((string) ($_GET['date_to'] ?? ''));
    $zoneId     = (int) ($_GET['zone_id'] ?? 0);
    $catId      = (int) ($_GET['category_id'] ?? 0);
    $productId  = (int) ($_GET['product_id'] ?? 0);

    // Calculate 5 Executive KPIs from live MySQL records
    $totalActiveProds = max(1, (int) $pdo->query('SELECT COUNT(*) FROM products WHERE status = "Active"')->fetchColumn());
    $outOfStockCount = (int) $pdo->query(
        'SELECT COUNT(*) FROM (
            SELECT p.product_id, COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty),0) AS av
            FROM products p LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
            WHERE p.status = "Active" GROUP BY p.product_id HAVING av <= 0
         ) t'
    )->fetchColumn();
    $stockoutRate = round(($outOfStockCount / $totalActiveProds) * 100, 1);

    $cap = $pdo->query('SELECT COALESCE(SUM(storage_capacity),0) AS c, COALESCE(SUM(current_utilisation),0) AS u FROM locations WHERE status IN ("Active","Full")')->fetch();
    $warehouseUtil = ((float) $cap['c'] > 0) ? round(((float) $cap['u'] / (float) $cap['c']) * 100, 1) : 0.0;

    $ordStats = $pdo->query('SELECT COUNT(*) AS tot, SUM(CASE WHEN status IN ("Dispatched","Delivered") THEN 1 ELSE 0 END) AS done FROM customer_orders WHERE status != "Cancelled"')->fetch();
    $fulfilmentRate = ((int) $ordStats['tot'] > 0) ? round(((int) $ordStats['done'] / (int) $ordStats['tot']) * 100, 1) : 100.0;

    $adjCount = (int) $pdo->query('SELECT COUNT(*) FROM inventory_transactions WHERE transaction_type = "Adjustment"')->fetchColumn();
    $txCount  = max(1, (int) $pdo->query('SELECT COUNT(*) FROM inventory_transactions')->fetchColumn());
    $invAccuracy = round(max(0.0, 100.0 - (($adjCount / $txCount) * 100)), 1);

    $outboundVal = (float) $pdo->query('SELECT COALESCE(SUM(quantity * unit_cost), 0) FROM inventory_transactions WHERE direction = "OUT"')->fetchColumn();
    $avgInvVal   = max(1.0, (float) $pdo->query('SELECT COALESCE(SUM(sb.quantity_on_hand * p.standard_unit_cost), 0) FROM stock_balances sb INNER JOIN products p ON p.product_id = sb.product_id')->fetchColumn());
    $invTurnover = round($outboundVal / $avgInvVal, 2);

    $kpis = [
        'inventory_accuracy_pct'   => $invAccuracy,
        'warehouse_utilisation_pct'=> $warehouseUtil,
        'order_fulfilment_rate_pct'=> $fulfilmentRate,
        'stockout_rate_pct'        => $stockoutRate,
        'inventory_turnover'       => $invTurnover,
    ];

    $rows = [];
    $columns = [];
    $params = [];

    switch ($reportType) {
        case 'warehouse_utilisation':
            $columns = ['zone_name' => 'Warehouse Zone', 'location_code' => 'Location Code', 'storage_capacity' => 'Capacity', 'current_utilisation' => 'Used', 'utilisation_pct' => 'Utilisation %', 'status' => 'Status'];
            $sql = 'SELECT z.zone_name, l.location_code, l.storage_capacity, l.current_utilisation,
                           ROUND(CASE WHEN l.storage_capacity > 0 THEN (l.current_utilisation / l.storage_capacity) * 100 ELSE 0 END, 1) AS utilisation_pct,
                           l.status
                    FROM locations l INNER JOIN zones z ON z.zone_id = l.zone_id
                    WHERE 1=1' . ($zoneId > 0 ? ' AND z.zone_id = :zid' : '') . ' ORDER BY utilisation_pct DESC';
            if ($zoneId > 0) $params['zid'] = $zoneId;
            $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
            break;

        case 'inventory_movements':
            $columns = ['transaction_ref' => 'Ref', 'transaction_type' => 'Type', 'sku' => 'SKU', 'product_name' => 'Product', 'quantity' => 'Qty', 'direction' => 'Dir', 'performed_by' => 'Operator', 'occurred_at' => 'Timestamp'];
            $w = ['1=1'];
            if ($dateFrom !== '') { $w[] = 'DATE(t.occurred_at) >= :df'; $params['df'] = $dateFrom; }
            if ($dateTo !== '')   { $w[] = 'DATE(t.occurred_at) <= :dt'; $params['dt'] = $dateTo; }
            if ($productId > 0)   { $w[] = 't.product_id = :pid'; $params['pid'] = $productId; }
            $sql = 'SELECT t.transaction_ref, t.transaction_type, p.sku, p.product_name, t.quantity, t.direction, u.full_name AS performed_by, t.occurred_at
                    FROM inventory_transactions t INNER JOIN products p ON p.product_id = t.product_id INNER JOIN users u ON u.user_id = t.performed_by
                    WHERE ' . implode(' AND ', $w) . ' ORDER BY t.occurred_at DESC LIMIT 200';
            $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
            break;

        case 'low_stock':
        case 'out_of_stock':
            $columns = ['sku' => 'SKU', 'product_name' => 'Product', 'category_name' => 'Category', 'available_qty' => 'Available', 'reorder_level' => 'Reorder Level', 'reorder_quantity' => 'Suggest Reorder'];
            $having = $reportType === 'out_of_stock' ? 'available_qty <= 0' : 'available_qty > 0 AND available_qty <= p.reorder_level';
            $sql = "SELECT p.sku, p.product_name, pc.category_name,
                           COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) AS available_qty,
                           p.reorder_level, p.reorder_quantity
                    FROM products p INNER JOIN product_categories pc ON pc.category_id = p.category_id
                    LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
                    WHERE p.status = 'Active'" . ($catId > 0 ? ' AND p.category_id = :cid' : '') . "
                    GROUP BY p.product_id HAVING {$having} ORDER BY available_qty ASC";
            if ($catId > 0) $params['cid'] = $catId;
            $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
            break;

        case 'supplier_delivery':
            $columns = ['supplier_name' => 'Supplier', 'total_pos' => 'Total POs', 'total_ordered' => 'Ordered Qty', 'total_received' => 'Received Qty', 'fulfilment_pct' => 'Delivery %'];
            $rows = $pdo->query(
                'SELECT s.supplier_name, COUNT(DISTINCT po.po_id) AS total_pos,
                        COALESCE(SUM(poi.ordered_qty), 0) AS total_ordered, COALESCE(SUM(poi.received_qty), 0) AS total_received,
                        ROUND(CASE WHEN SUM(poi.ordered_qty) > 0 THEN (SUM(poi.received_qty) / SUM(poi.ordered_qty)) * 100 ELSE 0 END, 1) AS fulfilment_pct
                 FROM suppliers s LEFT JOIN purchase_orders po ON po.supplier_id = s.supplier_id
                 LEFT JOIN purchase_order_items poi ON poi.po_id = po.po_id GROUP BY s.supplier_id'
            )->fetchAll();
            break;

        case 'purchase_orders':
            $columns = ['po_number' => 'PO Number', 'supplier_name' => 'Supplier', 'order_date' => 'Order Date', 'expected_delivery_date' => 'Expected', 'total_cost' => 'Total (NGN)', 'status' => 'Status'];
            $rows = $pdo->query('SELECT po.po_number, s.supplier_name, po.order_date, po.expected_delivery_date, po.total_cost, po.status FROM purchase_orders po INNER JOIN suppliers s ON s.supplier_id = po.supplier_id ORDER BY po.po_id DESC')->fetchAll();
            break;

        case 'production':
            $columns = ['order_number' => 'Prod Order', 'product_name' => 'Finished Good', 'planned_qty' => 'Planned', 'completed_qty' => 'Completed', 'rejected_qty' => 'Rejected', 'status' => 'Status'];
            $rows = $pdo->query('SELECT po.order_number, p.product_name, po.planned_qty, po.completed_qty, po.rejected_qty, po.status FROM production_orders po INNER JOIN products p ON p.product_id = po.finished_product_id ORDER BY po.production_order_id DESC')->fetchAll();
            break;

        case 'mrp':
            $columns = ['sku' => 'Component SKU', 'product_name' => 'Component', 'gross_req' => 'Gross Req', 'available_qty' => 'Available', 'scheduled_receipts' => 'Scheduled POs', 'net_shortage' => 'Net Shortage'];
            $rows = $pdo->query(
                'SELECT p.sku, p.product_name,
                        COALESCE(SUM(pm.planned_qty - pm.issued_qty), 0) AS gross_req,
                        (SELECT COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) FROM stock_balances sb WHERE sb.product_id = p.product_id) AS available_qty,
                        (SELECT COALESCE(SUM(poi.ordered_qty - poi.received_qty), 0) FROM purchase_order_items poi INNER JOIN purchase_orders po ON po.po_id = poi.po_id WHERE poi.product_id = p.product_id AND po.status IN ("Approved","Partially Received")) AS scheduled_receipts,
                        GREATEST(0, COALESCE(SUM(pm.planned_qty - pm.issued_qty), 0) - (SELECT COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) FROM stock_balances sb WHERE sb.product_id = p.product_id)) AS net_shortage
                 FROM production_materials pm
                 INNER JOIN production_orders po ON po.production_order_id = pm.production_order_id AND po.status IN ("Planned","Materials Issued","In Progress")
                 INNER JOIN products p ON p.product_id = pm.component_product_id
                 GROUP BY p.product_id'
            )->fetchAll();
            break;

        case 'order_fulfilment':
            $columns = ['order_number' => 'Order #', 'customer_name' => 'Customer', 'order_date' => 'Order Date', 'total_amount' => 'Total (NGN)', 'status' => 'Status'];
            $rows = $pdo->query('SELECT o.order_number, c.customer_name, o.order_date, o.total_amount, o.status FROM customer_orders o INNER JOIN customers c ON c.customer_id = o.customer_id ORDER BY o.order_id DESC')->fetchAll();
            break;

        case 'inventory_valuation':
            $columns = ['sku' => 'SKU', 'product_name' => 'Product', 'category_name' => 'Category', 'on_hand' => 'On Hand', 'standard_unit_cost' => 'Unit Cost (NGN)', 'total_value_ngn' => 'Total Value (NGN)'];
            $rows = $pdo->query(
                'SELECT p.sku, p.product_name, pc.category_name, COALESCE(SUM(sb.quantity_on_hand), 0) AS on_hand,
                        p.standard_unit_cost, ROUND(COALESCE(SUM(sb.quantity_on_hand), 0) * p.standard_unit_cost, 2) AS total_value_ngn
                 FROM products p INNER JOIN product_categories pc ON pc.category_id = p.category_id
                 LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
                 GROUP BY p.product_id ORDER BY total_value_ngn DESC'
            )->fetchAll();
            break;

        case 'returns_quarantine':
            $columns = ['quarantine_ref' => 'Ref', 'source_type' => 'Source', 'sku' => 'SKU', 'product_name' => 'Product', 'quantity' => 'Qty', 'disposition' => 'Disposition', 'reason' => 'Reason'];
            $rows = $pdo->query('SELECT q.quarantine_ref, q.source_type, p.sku, p.product_name, q.quantity, q.disposition, q.reason FROM quarantine_records q INNER JOIN products p ON p.product_id = q.product_id ORDER BY q.quarantine_id DESC')->fetchAll();
            break;

        case 'inventory_status':
        default:
            $columns = ['sku' => 'SKU', 'product_name' => 'Product', 'zone_name' => 'Zone', 'location_code' => 'Bin', 'quantity_on_hand' => 'On Hand', 'available_qty' => 'Available', 'reserved_qty' => 'Reserved', 'quarantined_qty' => 'Quarantined'];
            $w = ['sb.quantity_on_hand > 0'];
            if ($zoneId > 0)    { $w[] = 'z.zone_id = :zid'; $params['zid'] = $zoneId; }
            if ($catId > 0)     { $w[] = 'p.category_id = :cid'; $params['cid'] = $catId; }
            if ($productId > 0) { $w[] = 'p.product_id = :pid'; $params['pid'] = $productId; }
            $sql = 'SELECT p.sku, p.product_name, z.zone_name, l.location_code, sb.quantity_on_hand,
                           (sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty) AS available_qty,
                           sb.reserved_qty, sb.quarantined_qty
                    FROM stock_balances sb INNER JOIN products p ON p.product_id = sb.product_id
                    INNER JOIN locations l ON l.location_id = sb.location_id INNER JOIN zones z ON z.zone_id = l.zone_id
                    WHERE ' . implode(' AND ', $w) . ' ORDER BY z.zone_id, l.location_code';
            $st = $pdo->prepare($sql); $st->execute($params); $rows = $st->fetchAll();
            break;
    }

    if ($format === 'csv') {
        $filename = 'meridian_siwms_' . preg_replace('/[^a-z0-9_]/', '', $reportType) . '_' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fputcsv($out, array_values($columns));
        foreach ($rows as $r) {
            $line = [];
            foreach (array_keys($columns) as $key) {
                $line[] = sanitizeCsvCell($r[$key] ?? '');
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    jsonResponse(true, 'Report generated.', [
        'kpis'       => $kpis,
        'columns'    => $columns,
        'rows'       => $rows,
        'zones'      => $pdo->query('SELECT zone_id, zone_name FROM zones ORDER BY zone_id')->fetchAll(),
        'categories' => $pdo->query('SELECT category_id, category_name FROM product_categories ORDER BY category_name')->fetchAll(),
        'products'   => $pdo->query('SELECT product_id, sku, product_name FROM products ORDER BY product_name')->fetchAll(),
    ]);
} catch (Throwable $e) {
    handleApiException($e, 'Failed to generate report.');
}
