<?php
/**
 * Meridian SIWMS - Dashboard Data REST API
 * Returns all 14 live KPIs, 6 Chart.js datasets, recent transactions,
 * recent audit activities, alerts, and pending operational tasks.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requireApiPermission('dashboard.view');

try {
    $pdo = getDbConnection();
    syncOperationalNotifications($pdo);

    // 1. Core 14 KPIs
    $totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE status = "Active"')->fetchColumn();

    $stockAgg = $pdo->query(
        'SELECT
            COALESCE(SUM(sb.quantity_on_hand), 0) AS total_qty,
            COALESCE(SUM(sb.quantity_on_hand * p.standard_unit_cost), 0) AS total_valuation,
            COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) AS available_qty,
            COALESCE(SUM(sb.reserved_qty), 0) AS reserved_qty,
            COALESCE(SUM(sb.quarantined_qty), 0) AS quarantined_qty,
            COALESCE(SUM(sb.damaged_qty), 0) AS damaged_qty
         FROM stock_balances sb
         INNER JOIN products p ON p.product_id = sb.product_id'
    )->fetch();

    $stockHealth = $pdo->query(
        'SELECT
            SUM(CASE WHEN avail <= 0 THEN 1 ELSE 0 END) AS out_of_stock,
            SUM(CASE WHEN avail > 0 AND avail <= reorder_level THEN 1 ELSE 0 END) AS low_stock
         FROM (
            SELECT p.product_id, p.reorder_level,
                   COALESCE(SUM(sb.quantity_on_hand - sb.reserved_qty - sb.damaged_qty - sb.quarantined_qty), 0) AS avail
            FROM products p
            LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
            WHERE p.status = "Active"
            GROUP BY p.product_id, p.reorder_level
         ) t'
    )->fetch();

    $pendingInspections = (int) $pdo->query(
        'SELECT COUNT(*) FROM goods_receipts WHERE status IN ("Pending Inspection","Partially Inspected")'
    )->fetchColumn();

    $pendingPutaways = (int) $pdo->query(
        'SELECT COUNT(*) FROM inspection_items WHERE accepted_qty > putaway_qty'
    )->fetchColumn();

    $activePOs = (int) $pdo->query(
        'SELECT COUNT(*) FROM purchase_orders WHERE status IN ("Draft","Pending Approval","Approved","Partially Received")'
    )->fetchColumn();

    $activeProduction = (int) $pdo->query(
        'SELECT COUNT(*) FROM production_orders WHERE status IN ("Planned","Materials Issued","In Progress")'
    )->fetchColumn();

    $pendingDispatches = (int) $pdo->query(
        'SELECT COUNT(*) FROM dispatches WHERE status = "Pending"'
    )->fetchColumn();

    $capAgg = $pdo->query(
        'SELECT COALESCE(SUM(storage_capacity), 0) AS total_cap, COALESCE(SUM(current_utilisation), 0) AS total_util
         FROM locations WHERE status IN ("Active","Full")'
    )->fetch();
    $capPct = ((float) $capAgg['total_cap'] > 0)
        ? round(((float) $capAgg['total_util'] / (float) $capAgg['total_cap']) * 100, 1)
        : 0.0;

    $kpis = [
        'total_products'        => $totalProducts,
        'total_quantity'        => (float) $stockAgg['total_qty'],
        'total_valuation_ngn'   => (float) $stockAgg['total_valuation'],
        'available_stock'       => (float) $stockAgg['available_qty'],
        'reserved_stock'        => (float) $stockAgg['reserved_qty'],
        'low_stock_products'    => (int) ($stockHealth['low_stock'] ?? 0),
        'out_of_stock_products' => (int) ($stockHealth['out_of_stock'] ?? 0),
        'pending_inspections'   => $pendingInspections,
        'pending_putaways'      => $pendingPutaways,
        'active_purchase_orders'=> $activePOs,
        'production_orders'     => $activeProduction,
        'pending_dispatches'    => $pendingDispatches,
        'quarantined_stock'     => (float) $stockAgg['quarantined_qty'],
        'capacity_utilisation'  => $capPct,
    ];

    // 2. Charts
    $byCategory = $pdo->query(
        'SELECT pc.category_name AS label,
                COALESCE(SUM(sb.quantity_on_hand), 0) AS qty,
                COALESCE(SUM(sb.quantity_on_hand * p.standard_unit_cost), 0) AS valuation
         FROM product_categories pc
         LEFT JOIN products p ON p.category_id = pc.category_id
         LEFT JOIN stock_balances sb ON sb.product_id = p.product_id
         GROUP BY pc.category_id, pc.category_name
         ORDER BY qty DESC'
    )->fetchAll();

    $byZone = $pdo->query(
        'SELECT z.zone_code, z.zone_name AS label,
                COALESCE(SUM(sb.quantity_on_hand), 0) AS qty,
                COALESCE(SUM(l.storage_capacity), 0) AS capacity,
                COALESCE(SUM(l.current_utilisation), 0) AS utilisation
         FROM zones z
         LEFT JOIN locations l ON l.zone_id = z.zone_id
         LEFT JOIN stock_balances sb ON sb.location_id = l.location_id
         GROUP BY z.zone_id, z.zone_code, z.zone_name
         ORDER BY z.zone_id ASC'
    )->fetchAll();

    $monthlyMovements = $pdo->query(
        'SELECT DATE_FORMAT(occurred_at, "%Y-%m") AS month_key,
                SUM(CASE WHEN direction = "IN" THEN quantity ELSE 0 END) AS inbound_qty,
                SUM(CASE WHEN direction = "OUT" THEN quantity ELSE 0 END) AS outbound_qty,
                SUM(CASE WHEN direction IN ("MOVE","HOLD") THEN quantity ELSE 0 END) AS internal_qty
         FROM inventory_transactions
         GROUP BY DATE_FORMAT(occurred_at, "%Y-%m")
         ORDER BY month_key ASC
         LIMIT 12'
    )->fetchAll();

    $poReceivingTrends = $pdo->query(
        'SELECT DATE_FORMAT(po.order_date, "%Y-%m") AS month_key,
                COALESCE(SUM(poi.ordered_qty), 0) AS ordered_qty,
                COALESCE(SUM(poi.received_qty), 0) AS received_qty
         FROM purchase_orders po
         INNER JOIN purchase_order_items poi ON poi.po_id = po.po_id
         GROUP BY DATE_FORMAT(po.order_date, "%Y-%m")
         ORDER BY month_key ASC
         LIMIT 12'
    )->fetchAll();

    $productionOutput = $pdo->query(
        'SELECT p.product_name AS label,
                COALESCE(SUM(po.planned_qty), 0) AS planned_qty,
                COALESCE(SUM(po.completed_qty), 0) AS completed_qty,
                COALESCE(SUM(po.rejected_qty), 0) AS rejected_qty
         FROM production_orders po
         INNER JOIN products p ON p.product_id = po.finished_product_id
         GROUP BY p.product_id, p.product_name'
    )->fetchAll();

    // 3. Lists
    $recentTransactions = $pdo->query(
        'SELECT t.transaction_ref, t.transaction_type, t.quantity, t.direction, t.occurred_at,
                p.sku, p.product_name,
                sl.location_code AS source_code, dl.location_code AS dest_code,
                u.full_name AS performed_by
         FROM inventory_transactions t
         INNER JOIN products p ON p.product_id = t.product_id
         LEFT JOIN locations sl ON sl.location_id = t.source_location_id
         LEFT JOIN locations dl ON dl.location_id = t.destination_location_id
         INNER JOIN users u ON u.user_id = t.performed_by
         ORDER BY t.occurred_at DESC, t.transaction_id DESC
         LIMIT 8'
    )->fetchAll();

    $recentActivities = $pdo->query(
        'SELECT a.action, a.module_name, a.details, a.created_at, u.full_name
         FROM audit_logs a
         LEFT JOIN users u ON u.user_id = a.user_id
         ORDER BY a.created_at DESC, a.audit_id DESC
         LIMIT 8'
    )->fetchAll();

    $alerts = $pdo->query(
        'SELECT notification_id, alert_type, severity, title, message, created_at
         FROM notifications
         WHERE is_acknowledged = 0
         ORDER BY created_at DESC
         LIMIT 6'
    )->fetchAll();

    jsonResponse(true, 'Dashboard telemetry loaded.', [
        'kpis'                => $kpis,
        'charts'              => [
            'by_category'       => $byCategory,
            'by_zone'           => $byZone,
            'monthly_movements' => $monthlyMovements,
            'po_trends'         => $poReceivingTrends,
            'production_output' => $productionOutput,
        ],
        'recent_transactions' => $recentTransactions,
        'recent_activities'   => $recentActivities,
        'alerts'              => $alerts,
    ]);
} catch (Throwable $e) {
    jsonResponse(false, 'Failed to load dashboard data: ' . $e->getMessage(), null, 500);
}
