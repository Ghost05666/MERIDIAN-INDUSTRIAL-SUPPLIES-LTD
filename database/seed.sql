-- =============================================================================
-- Meridian Industrial Supplies Ltd. (Lagos, Nigeria) - SIMULATED DEMONSTRATION DATA
-- File: database/seed.sql
-- Currency: Nigerian Naira (NGN)
-- NOTE: All records below are clearly identified SIMULATED demonstration data.
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+01:00';
USE `SIWMS_database`;

-- -----------------------------------------------------------------------------
-- 1. ROLES & PERMISSIONS
-- -----------------------------------------------------------------------------
INSERT INTO `roles` (`role_id`, `role_code`, `role_name`, `description`) VALUES
(1, 'ADMIN',           'Administrator',                       'Full system access across warehouse, procurement, production, reports, audit logs, and administration.'),
(2, 'RECEIVING_QC',    'Receiving & Quality Control Officer', 'Manage purchase order intake, Goods Receipt Notes, quality inspections, damaged/quarantined stock, and release for put-away.'),
(3, 'WAREHOUSE_OP',    'Warehouse Operator',                  'View inventory, perform put-away, execute stock transfers, scan QR codes, pick/pack customer orders, and prepare dispatches.'),
(4, 'DISPATCH_RIDER',  'Dispatch Rider',                      'View assigned outbound orders and dispatch schedules, confirm outbound loading/dispatch, and record proof of customer delivery.'),
(5, 'PROCUREMENT',     'Procurement Officer',                 'Manage product catalogue, suppliers, and Purchase Orders including approval and supplier performance reporting.'),
(6, 'PROD_SUPERVISOR', 'Production Supervisor',               'Manage Bills of Materials (BOMs), production orders, live MRP shortages, material issuance, and finished goods registration.'),
(7, 'AUDITOR',         'Inventory & Finance Auditor',         'Read-only oversight across inventory balances, NGN valuations, procurement, production, orders, and all 12 operational reports.');

INSERT INTO `permissions` (`permission_id`, `permission_key`, `module_name`, `description`) VALUES
(1,  'dashboard.view',          'dashboard',       'View operational dashboard and KPIs'),
(2,  'products.view',           'products',        'View product catalogue and details'),
(3,  'products.manage',         'products',        'Create, edit, and deactivate products'),
(4,  'inventory.view',          'inventory',       'View stock balances, batches, and ledger'),
(5,  'inventory.adjust',        'inventory',       'Perform approved inventory adjustments'),
(6,  'inventory.transfer',      'inventory',       'Execute stock transfers between locations'),
(7,  'warehouse.view',          'warehouse',       'View warehouse zones, locations, 2D/3D maps, and QR codes'),
(8,  'warehouse.manage',        'warehouse',       'Create and manage storage locations and structure'),
(9,  'putaway.execute',         'warehouse',       'Execute put-away of accepted stock into storage bins'),
(10, 'procurement.view',        'procurement',     'View suppliers and purchase orders'),
(11, 'procurement.manage',      'procurement',     'Create and edit suppliers and purchase orders'),
(12, 'procurement.approve',     'procurement',     'Approve, reject, or close purchase orders'),
(13, 'receiving.execute',       'receiving',       'Receive goods against approved purchase orders and create GRNs'),
(14, 'qc.inspect',              'quality-control', 'Perform quality inspections and release accepted stock'),
(15, 'orders.view',             'orders',          'View customers, customer orders, and fulfilment status'),
(16, 'orders.manage',           'orders',          'Create customers, customer orders, and manage stock reservations'),
(17, 'fulfilment.execute',      'orders',          'Execute picking, packing, and dispatch preparation'),
(18, 'dispatch.confirm',        'dispatch',        'Confirm outbound dispatch and deduct inventory'),
(19, 'returns.manage',          'returns',         'Register returns, inspect quarantined stock, and release approved stock'),
(20, 'production.view',         'production',      'View BOMs, production orders, and MRP calculations'),
(21, 'production.manage',       'production',      'Create BOMs, production orders, issue materials, and record completion'),
(22, 'reports.view',            'reports',         'View operational reports, KPIs, and export CSVs'),
(23, 'notifications.view',      'notifications',   'View and acknowledge system alerts'),
(24, 'admin.manage',            'administration',  'Manage users, roles, permissions, audit logs, and system settings');

-- Administrator: all 24 permissions
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `permission_id` FROM `permissions`;

-- Receiving & Quality Control Officer
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 1), (2, 2), (2, 4), (2, 7), (2, 10), (2, 13), (2, 14), (2, 19), (2, 22), (2, 23);

-- Warehouse Operator
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 1), (3, 2), (3, 4), (3, 6), (3, 7), (3, 9), (3, 15), (3, 17), (3, 18), (3, 20), (3, 21), (3, 23);

-- Dispatch Rider
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(4, 1), (4, 15), (4, 18), (4, 23);

-- Procurement Officer
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(5, 1), (5, 2), (5, 3), (5, 4), (5, 10), (5, 11), (5, 12), (5, 22), (5, 23);

-- Production Supervisor
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(6, 1), (6, 2), (6, 4), (6, 7), (6, 20), (6, 21), (6, 22), (6, 23);

-- Inventory & Finance Auditor (Read-only oversight)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(7, 1), (7, 2), (7, 4), (7, 7), (7, 10), (7, 15), (7, 20), (7, 22), (7, 23);

-- -----------------------------------------------------------------------------
-- 2. USERS (Local Dev Passwords — all hashed with PHP password_hash BCRYPT)
--    Password for all seeded demo accounts: Meridian@2026
-- -----------------------------------------------------------------------------
INSERT INTO `users` (`user_id`, `role_id`, `username`, `email`, `full_name`, `phone`, `department`, `password_hash`, `is_active`) VALUES
(1, 1, 'admin',       'admin@meridianindustrial.ng',       'Chukwuemeka Okafor [Demo]', '+234-803-555-0101', 'Operations Management',      '$2y$10$rl/3nh0LmNrG1Q7.o6OxhO0nD4.czXjRpsflYUSOTPQaq1Eph5eTG', 1),
(2, 2, 'qc_lead',     'qc@meridianindustrial.ng',          'Amina Yusuf [Demo]',        '+234-803-555-0102', 'Receiving & Quality Control','$2y$10$rl/3nh0LmNrG1Q7.o6OxhO0nD4.czXjRpsflYUSOTPQaq1Eph5eTG', 1),
(3, 3, 'operator',    'operator@meridianindustrial.ng',    'Babajide Adeyemi [Demo]',   '+234-803-555-0103', 'Warehouse Floor Operations', '$2y$10$rl/3nh0LmNrG1Q7.o6OxhO0nD4.czXjRpsflYUSOTPQaq1Eph5eTG', 1),
(4, 1, 'ghost',       'ghost@meridiansupplies.com',        'Meridian System Admin',     '+234-803-555-0100', 'IT & Systems',               '$2y$10$6PYbfgtO0GdNikEIFsnOFOaAH2KxQ.HZJNXEqQLtsIFiZ5bb9P/R2', 1),
(5, 4, 'rider',       'rider@meridianindustrial.ng',       'Tunde Adesina [Demo]',      '+234-803-555-0104', 'Dispatch & Fleet Logistics', '$2y$10$rl/3nh0LmNrG1Q7.o6OxhO0nD4.czXjRpsflYUSOTPQaq1Eph5eTG', 1),
(6, 5, 'procurement', 'procurement@meridianindustrial.ng', 'Funke Ogunleye [Demo]',     '+234-803-555-0105', 'Procurement & Supply Chain', '$2y$10$rl/3nh0LmNrG1Q7.o6OxhO0nD4.czXjRpsflYUSOTPQaq1Eph5eTG', 1),
(7, 6, 'production',  'production@meridianindustrial.ng',  'Engr. Segun Balogun [Demo]','+234-803-555-0106', 'Manufacturing & Assembly',   '$2y$10$rl/3nh0LmNrG1Q7.o6OxhO0nD4.czXjRpsflYUSOTPQaq1Eph5eTG', 1),
(8, 7, 'auditor',     'auditor@meridianindustrial.ng',     'Kemi Olatunji [Demo]',      '+234-803-555-0107', 'Internal Audit & Finance',   '$2y$10$rl/3nh0LmNrG1Q7.o6OxhO0nD4.czXjRpsflYUSOTPQaq1Eph5eTG', 1);

-- -----------------------------------------------------------------------------
-- 3. CENTRAL WAREHOUSE & TEN APPROVED DESCRIPTIVE ZONES (NO Z01/Z02/Z03)
-- -----------------------------------------------------------------------------
INSERT INTO `warehouses` (`warehouse_id`, `warehouse_code`, `warehouse_name`, `address`, `city`, `country`, `total_capacity`, `manager_name`, `is_active`) VALUES
(1, 'MIS-LAG-01', 'Meridian Central Industrial Warehouse [Simulated]', 'Plot 14, Oba Akran Industrial Estate, Ikeja', 'Lagos', 'Nigeria', 25000.000, 'Chukwuemeka Okafor [Demo]', 1);

INSERT INTO `zones` (`zone_id`, `warehouse_id`, `zone_code`, `zone_name`, `zone_category`, `description`, `storage_conditions`, `map_x`, `map_y`, `map_w`, `map_h`, `color_hex`) VALUES
(1,  1, 'REC',  'Receiving & Unloading Area',  'Inbound',    'Dock staging bays for incoming supplier deliveries and unloading.',            'Covered Loading Dock',   20,  20,  210, 120, '#0284C7'),
(2,  1, 'QC',   'Quality Inspection Area',     'Inspection', 'Dedicated inspection benches for testing and verifying incoming shipments.',   'Clean Bench Area',       250, 20,  200, 120, '#D97706'),
(3,  1, 'RAW',  'Raw Materials Storage',       'Storage',    'Heavy-duty pallet racking for steel coils, polymers, resins, and industrial raw stock.', 'Ambient Dry Heavy-Duty', 20,  160, 290, 175, '#484AE0'),
(4,  1, 'COMP', 'Components & Parts Storage',  'Storage',    'High-density shelving for precision bearings, valves, motors, and fasteners.', 'Climate-Controlled Dry', 330, 160, 290, 175, '#4F46E5'),
(5,  1, 'FG',   'Finished Goods Storage',      'Storage',    'Finished industrial assemblies ready for order allocation and picking.',       'Clean Dry Storage',      640, 160, 280, 175, '#059669'),
(6,  1, 'PROD', 'Production Supply Area',      'Production', 'Line-side staging area supplying active manufacturing and assembly orders.',   'Shop Floor Adjacent',    470, 20,  210, 120, '#7C3AED'),
(7,  1, 'PICK', 'Order Picking Area',          'Fulfilment', 'Fast-moving pick faces for FIFO customer order assembly.',                     'High-Access Pick Lanes', 20,  355, 290, 130, '#2563EB'),
(8,  1, 'PACK', 'Packing & Labelling Area',    'Fulfilment', 'Order consolidation, crating, weighing, and shipping label stations.',         'Ergonomic Pack Stations',330, 355, 290, 130, '#0D9488'),
(9,  1, 'DISP', 'Dispatch & Loading Area',     'Outbound',   'Outbound marshalling bays and dispatch docks for verified customer haulage.',  'Outbound Loading Bay',   640, 355, 280, 130, '#16A34A'),
(10, 1, 'RET',  'Returns & Quarantine Area',   'Restricted', 'Physically segregated hold bays for customer returns, damaged, and non-conforming stock.', 'Restricted Access Cage', 700, 20,  220, 120, '#DC2626');

-- -----------------------------------------------------------------------------
-- 4. STORAGE LOCATIONS (~30 Realistic Locations Across All 10 Zones)
--    Convention: ZONE-AISLE-RACK-SHELF-BIN (and functional dock/bench codes)
-- -----------------------------------------------------------------------------
INSERT INTO `locations` (`location_id`, `warehouse_id`, `zone_id`, `location_code`, `aisle`, `rack`, `shelf`, `bin`, `location_type`, `storage_compatibility`, `storage_capacity`, `current_utilisation`, `max_weight_kg`, `status`) VALUES
-- Receiving & Unloading Area (REC)
(1,  1, 1,  'REC-DOCK01',          'DOCK', 'D01', 'S01', 'B01', 'Receiving Dock', 'General',      600.000, 120.000, 5000.000, 'Active'),
(2,  1, 1,  'REC-DOCK02',          'DOCK', 'D02', 'S01', 'B01', 'Receiving Dock', 'Heavy Pallet', 600.000, 0.000,   5000.000, 'Active'),
-- Quality Inspection Area (QC)
(3,  1, 2,  'QC-BENCH01',          'QC',   'B01', 'S01', 'B01', 'QC Bench',       'General',      300.000, 80.000,  1500.000, 'Active'),
(4,  1, 2,  'QC-BENCH02',          'QC',   'B02', 'S01', 'B01', 'QC Bench',       'Precision',    300.000, 0.000,   1200.000, 'Active'),
-- Raw Materials Storage (RAW)
(5,  1, 3,  'RAW-A01-R01-S01-B01', 'A01',  'R01', 'S01', 'B01', 'Pallet Rack',    'Raw Materials',500.000, 320.000, 4000.000, 'Active'),
(6,  1, 3,  'RAW-A01-R01-S02-B02', 'A01',  'R01', 'S02', 'B02', 'Pallet Rack',    'Raw Materials',500.000, 460.000, 4000.000, 'Active'),
(7,  1, 3,  'RAW-A01-R02-S03-B04', 'A01',  'R02', 'S03', 'B04', 'Pallet Rack',    'Raw Materials',400.000, 180.000, 3500.000, 'Active'),
(8,  1, 3,  'RAW-A02-R01-S01-B01', 'A02',  'R01', 'S01', 'B01', 'Pallet Rack',    'Raw Materials',400.000, 15.000,  3500.000, 'Active'),
(9,  1, 3,  'RAW-A02-R02-S02-B03', 'A02',  'R02', 'S02', 'B03', 'Pallet Rack',    'Raw Materials',400.000, 0.000,   3500.000, 'Active'),
-- Components & Parts Storage (COMP)
(10, 1, 4,  'COMP-A01-R01-S01-B01','A01',  'R01', 'S01', 'B01', 'Bin Shelf',      'Components',   600.000, 410.000, 1500.000, 'Active'),
(11, 1, 4,  'COMP-A01-R02-S02-B02','A01',  'R02', 'S02', 'B02', 'Bin Shelf',      'Components',   500.000, 240.000, 1500.000, 'Active'),
(12, 1, 4,  'COMP-A02-R01-S02-B03','A02',  'R01', 'S02', 'B03', 'Bin Shelf',      'Components',   500.000, 185.000, 1200.000, 'Active'),
(13, 1, 4,  'COMP-A02-R02-S01-B04','A02',  'R02', 'S01', 'B04', 'Bin Shelf',      'Components',   400.000, 380.000, 1200.000, 'Active'),
(14, 1, 4,  'COMP-A03-R01-S03-B01','A03',  'R01', 'S03', 'B01', 'Bin Shelf',      'Consumables',  450.000, 190.000, 1000.000, 'Active'),
-- Finished Goods Storage (FG)
(15, 1, 5,  'FG-A01-R01-S01-B01',  'A01',  'R01', 'S01', 'B01', 'Pallet Rack',    'Finished Goods',400.000, 145.000, 3000.000, 'Active'),
(16, 1, 5,  'FG-A01-R03-S01-B02',  'A01',  'R03', 'S01', 'B02', 'Pallet Rack',    'Finished Goods',400.000, 95.000,  3000.000, 'Active'),
(17, 1, 5,  'FG-A02-R01-S02-B01',  'A02',  'R01', 'S02', 'B01', 'Pallet Rack',    'Finished Goods',350.000, 62.000,  2500.000, 'Active'),
(18, 1, 5,  'FG-A02-R02-S02-B03',  'A02',  'R02', 'S02', 'B03', 'Pallet Rack',    'Finished Goods',350.000, 0.000,   2500.000, 'Active'),
-- Production Supply Area (PROD)
(19, 1, 6,  'PROD-LINE01-S01-B01', 'L01',  'R01', 'S01', 'B01', 'Line Staging',   'WIP & Supply', 350.000, 75.000,  2000.000, 'Active'),
(20, 1, 6,  'PROD-LINE02-S01-B02', 'L02',  'R01', 'S01', 'B02', 'Line Staging',   'WIP & Supply', 350.000, 40.000,  2000.000, 'Active'),
-- Order Picking Area (PICK)
(21, 1, 7,  'PICK-A01-B01',        'A01',  'R01', 'S01', 'B01', 'Pick Face',      'Finished Goods',250.000, 48.000,  1000.000, 'Active'),
(22, 1, 7,  'PICK-A01-B05',        'A01',  'R01', 'S01', 'B05', 'Pick Face',      'Components',   250.000, 65.000,  1000.000, 'Active'),
(23, 1, 7,  'PICK-A02-B02',        'A02',  'R01', 'S01', 'B02', 'Pick Face',      'Consumables',  250.000, 0.000,   1000.000, 'Active'),
-- Packing & Labelling Area (PACK)
(24, 1, 8,  'PACK-STN01',          'STN',  'P01', 'S01', 'B01', 'Pack Station',   'General',      300.000, 20.000,  1200.000, 'Active'),
(25, 1, 8,  'PACK-STN02',          'STN',  'P02', 'S01', 'B01', 'Pack Station',   'General',      300.000, 0.000,   1200.000, 'Active'),
-- Dispatch & Loading Area (DISP)
(26, 1, 9,  'DISP-DOCK01',         'DOCK', 'D01', 'S01', 'B01', 'Dispatch Bay',   'Outbound',     500.000, 30.000,  5000.000, 'Active'),
(27, 1, 9,  'DISP-DOCK02',         'DOCK', 'D02', 'S01', 'B01', 'Dispatch Bay',   'Outbound',     500.000, 0.000,   5000.000, 'Active'),
-- Returns & Quarantine Area (RET)
(28, 1, 10, 'RET-HOLD01',          'HOLD', 'Q01', 'S01', 'B01', 'Quarantine Bay', 'Restricted',   250.000, 18.000,  1500.000, 'Active'),
(29, 1, 10, 'RET-HOLD02',          'HOLD', 'Q02', 'S01', 'B01', 'Quarantine Bay', 'Restricted',   250.000, 6.000,   1500.000, 'Active'),
(30, 1, 10, 'RET-DAMAGE01',        'DMG',  'Q03', 'S01', 'B01', 'Damaged Bay',    'Restricted',   200.000, 4.000,   1500.000, 'Blocked');

-- -----------------------------------------------------------------------------
-- 5. PRODUCT CATEGORIES, UOMs & 3 SIMULATED NIGERIAN SUPPLIERS
-- -----------------------------------------------------------------------------
INSERT INTO `product_categories` (`category_id`, `category_code`, `category_name`, `description`, `default_zone_code`) VALUES
(1, 'RAW',  'Raw Materials',        'Primary steel, aluminium, polymer, and industrial chemical inputs.',  'RAW'),
(2, 'COMP', 'Components',           'Precision mechanical, hydraulic, and electrical assemblies.',         'COMP'),
(3, 'WIP',  'Work in Progress',     'Sub-assemblies currently staged in manufacturing.',                   'PROD'),
(4, 'FG',   'Finished Goods',       'Completed industrial equipment ready for customer fulfilment.',       'FG'),
(5, 'CONS', 'Consumables',          'Lubricants, abrasives, welding rods, and packaging supplies.',        'COMP'),
(6, 'MRO',  'Maintenance Supplies', 'Spare seals, filters, and preventive maintenance kits.',              'COMP');

INSERT INTO `units_of_measurement` (`uom_id`, `uom_code`, `uom_name`) VALUES
(1, 'PCS',  'Pieces'),
(2, 'KG',   'Kilograms'),
(3, 'LTR',  'Litres'),
(4, 'SET',  'Sets'),
(5, 'UNIT', 'Units'),
(6, 'BOX',  'Boxes'),
(7, 'MTR',  'Metres');

INSERT INTO `suppliers` (`supplier_id`, `supplier_code`, `supplier_name`, `contact_person`, `email`, `phone`, `address`, `products_supplied`, `lead_time_days`, `payment_terms`, `status`) VALUES
(1, 'SUP-LAG-001', 'Apapa Steel & Alloy Works Ltd. [Simulated]',         'Engr. Tunde Bakare',  'sales@apapasteel-demo.ng',      '+234-802-555-1101', '28 Wharf Road, Apapa Industrial Zone, Lagos',        'Cold-rolled steel sheets, stainless rods, aluminium billets', 5,  'Net 30', 'Active'),
(2, 'SUP-LAG-002', 'West Coast Hydraulics & Precision Parts [Simulated]','Ngozi Eze',           'orders@wchydraulics-demo.ng',   '+234-809-555-2202', 'Plot 9, Amuwo Odofin Commercial Layout, Lagos',      'Ball bearings, hydraulic valves, 3-phase motors, seal kits',  10, 'Net 45', 'Active'),
(3, 'SUP-OGN-003', 'Agbara Industrial Chemicals & Consumables [Simulated]','Ibrahim Danjuma', 'supply@agbarachem-demo.ng',     '+234-805-555-3303', 'Km 32 Lagos-Badagry Expressway, Agbara, Ogun State', 'Industrial gear oil, HDPE resin pellets, welding electrodes', 4,  'Net 15', 'Active');

-- -----------------------------------------------------------------------------
-- 6. FIFTEEN REALISTIC SIMULATED INDUSTRIAL PRODUCTS (NGN PRICING)
-- -----------------------------------------------------------------------------
INSERT INTO `products` (
  `product_id`, `sku`, `product_name`, `description`, `category_id`, `subcategory`, `barcode`, `uom_id`,
  `min_stock`, `max_stock`, `reorder_level`, `reorder_quantity`, `standard_unit_cost`,
  `primary_supplier_id`, `lead_time_days`, `weight_kg`, `dimensions_cm`, `storage_requirements`,
  `preferred_zone_id`, `batch_tracking`, `expiry_tracking`, `status`
) VALUES
(1,  'MIS-RAW-001', 'Cold-Rolled Carbon Steel Sheet (2mm)',       'Industrial grade CR4 steel sheet for heavy enclosure fabrication.',               1, 'Ferrous Metals',     '6150001000011', 1, 50.000,  500.000, 100.000, 200.000, 48500.00,  1, 5,  24.500, '200x100x0.2', 'Dry Heavy Pallet Rack', 3, 1, 0, 'Active'),
(2,  'MIS-RAW-002', 'Stainless Steel Round Bar 304 (25mm)',       'Corrosion-resistant 304 stainless steel shafting bar (3m lengths).',             1, 'Ferrous Metals',     '6150001000028', 1, 40.000,  400.000, 80.000,  150.000, 36200.00,  1, 6,  11.800, '300x2.5x2.5', 'Dry Cantilever / Rack', 3, 1, 0, 'Active'),
(3,  'MIS-RAW-003', 'HDPE Industrial Polymer Pellets (25kg Bag)', 'High-density polyethylene resin granules for injection moulding.',                1, 'Polymers',           '6150001000035', 2, 100.000, 800.000, 150.000, 300.000, 3850.00,   3, 4,  25.000, '60x40x15',    'Moisture-Controlled',   3, 1, 1, 'Active'),
(4,  'MIS-RAW-004', '6061-T6 Aluminium Extrusion Billet',         'Machinable structural aluminium alloy billet for CNC manifold blocks.',          1, 'Non-Ferrous Metals', '6150001000042', 1, 30.000,  250.000, 60.000,  100.000, 62000.00,  1, 7,  14.200, '100x15x15',   'Ambient Dry Storage',   3, 1, 0, 'Active'),
(5,  'MIS-CMP-001', 'SKF Deep Groove Ball Bearing 6208-2RS',      'Sealed industrial radial ball bearing for electric pumps and conveyors.',        2, 'Bearings',           '6150002000018', 1, 80.000,  600.000, 120.000, 250.000, 14800.00,  2, 8,  0.360,  '8x8x1.8',     'Climate-Controlled',    4, 1, 0, 'Active'),
(6,  'MIS-CMP-002', 'Hydraulic Directional Control Valve 4/3',    'High-pressure 315-bar solenoid operated hydraulic control valve.',               2, 'Hydraulics',         '6150002000025', 1, 20.000,  200.000, 40.000,  60.000,  128500.00, 2, 10, 4.850,  '22x12x14',    'Dry Shelf Storage',     4, 1, 0, 'Active'),
(7,  'MIS-CMP-003', '3-Phase Industrial Induction Motor (5.5kW)', 'IE3 high-efficiency cast-iron frame 415V 50Hz industrial electric motor.',       2, 'Electric Motors',    '6150002000032', 5, 10.000,  120.000, 25.000,  40.000,  295000.00, 2, 12, 42.000, '44x28x30',    'Heavy Bin / Pallet',    4, 1, 0, 'Active'),
(8,  'MIS-CMP-004', 'High-Tensile M12 Hex Flange Bolt Set (50pc)','Grade 10.9 zinc-plated structural steel fastener packs for pump frames.',        2, 'Fasteners',          '6150002000049', 4, 100.000, 700.000, 150.000, 300.000, 9400.00,   1, 4,  2.100,  '18x14x10',    'Ambient Bin Shelf',     4, 0, 0, 'Active'),
(9,  'MIS-WIP-001', 'Welded Pump Skid Base Frame (Sub-Assembly)', 'Fabricated and primed steel mounting frame awaiting motor & valve assembly.',    3, 'Fabricated Frames',  '6150003000015', 5, 15.000,  150.000, 25.000,  50.000,  142000.00, NULL,3, 38.000, '110x65x20',   'Production Line Bay',   6, 1, 0, 'Active'),
(10, 'MIS-FG-001',  'Meridian HPU-550 Hydraulic Power Unit',      'Complete 5.5kW industrial hydraulic power pack assembled in Ikeja facility.',    4, 'Power Packs',        '6150004000012', 5, 10.000,  150.000, 20.000,  35.000,  945000.00, NULL,5, 118.000,'120x75x85',   'Clean Dry Pallet Bay',  5, 1, 0, 'Active'),
(11, 'MIS-FG-002',  'Meridian Centrifugal Transfer Pump CP-200',  'Heavy-duty cast-iron industrial fluid transfer pump with stainless impeller.',   4, 'Industrial Pumps',   '6150004000029', 5, 15.000,  180.000, 30.000,  45.000,  520000.00, NULL,5, 68.000, '85x50x55',    'Clean Dry Pallet Bay',  5, 1, 0, 'Active'),
(12, 'MIS-FG-003',  'Meridian IP65 Industrial Control Cabinet',   'Pre-wired 415V motor starter and overload protection steel enclosure.',          4, 'Control Systems',    '6150004000036', 5, 12.000,  120.000, 20.000,  30.000,  385000.00, NULL,4, 29.500, '80x60x30',    'Climate-Controlled',    5, 1, 0, 'Active'),
(13, 'MIS-CON-001', 'ISO VG 68 Hydraulic & Gear Oil (20L Drum)',  'Anti-wear mineral hydraulic oil formulated for tropical operating temperatures.',5, 'Lubricants',         '6150005000019', 3, 40.000,  400.000, 80.000,  150.000, 42000.00,  3, 3,  18.600, '30x30x40',    'Bunded Spill Pallet',   4, 1, 1, 'Active'),
(14, 'MIS-CON-002', 'E7018 Low-Hydrogen Welding Electrodes (5kg)','Structural arc welding rods for carbon steel frame fabrication.',                5, 'Welding Supplies',   '6150005000026', 6, 30.000,  300.000, 60.000,  120.000, 18500.00,  3, 4,  5.200,  '36x10x8',     'Dry Humidity-Sealed',   4, 1, 0, 'Active'),
(15, 'MIS-MRO-001', 'Viton High-Temp Hydraulic Seal Kit',         'Preventive maintenance fluorocarbon O-ring and shaft seal replacement kit.',     6, 'Maintenance Kits',   '6150006000016', 4, 25.000,  250.000, 50.000,  100.000, 26500.00,  2, 7,  0.450,  '20x15x5',     'Climate-Controlled',    4, 1, 1, 'Active');

INSERT INTO `product_suppliers` (`product_id`, `supplier_id`, `supplier_sku`, `unit_price`, `lead_time_days`, `is_preferred`) VALUES
(1,  1, 'ASW-CR4-2MM',  48500.00,  5,  1),
(2,  1, 'ASW-SS304-25', 36200.00,  6,  1),
(3,  3, 'AIC-HDPE-25',  38500.00,  4,  1),
(4,  1, 'ASW-AL6061',   62000.00,  7,  1),
(5,  2, 'WCH-6208-2RS', 14800.00,  8,  1),
(6,  2, 'WCH-VALVE-43', 128500.00, 10, 1),
(7,  2, 'WCH-MTR-55KW', 295000.00, 12, 1),
(8,  1, 'ASW-M12-109',  9400.00,   4,  1),
(13, 3, 'AIC-VG68-20L', 42000.00,  3,  1),
(14, 3, 'AIC-E7018-5K', 18500.00,  4,  1),
(15, 2, 'WCH-VITON-KIT',26500.00,  7,  1);

-- -----------------------------------------------------------------------------
-- 7. BATCHES & OPENING STOCK BALANCES
-- -----------------------------------------------------------------------------
INSERT INTO `batches` (`batch_id`, `product_id`, `batch_number`, `manufacture_date`, `expiry_date`, `supplier_id`, `unit_cost`, `status`) VALUES
(1,  1,  'BTH-RAW01-2610', '2026-10-12', NULL,         1, 48500.00,  'Active'),
(2,  2,  'BTH-RAW02-2611', '2026-11-04', NULL,         1, 36200.00,  'Active'),
(3,  3,  'BTH-RAW03-2611', '2026-11-10', '2027-11-10', 3, 3850.00,   'Active'),
(4,  4,  'BTH-RAW04-2611', '2026-11-18', NULL,         1, 62000.00,  'Active'),
(5,  5,  'BTH-CMP01-2610', '2026-10-20', NULL,         2, 14800.00,  'Active'),
(6,  6,  'BTH-CMP02-2611', '2026-11-02', NULL,         2, 128500.00, 'Active'),
(7,  7,  'BTH-CMP03-2611', '2026-11-14', NULL,         2, 295000.00, 'Active'),
(8,  9,  'BTH-WIP01-2612', '2026-12-08', NULL,         NULL, 142000.00, 'Active'),
(9,  10, 'BTH-FG01-2612',  '2026-12-05', NULL,         NULL, 945000.00, 'Active'),
(10, 11, 'BTH-FG02-2612',  '2026-12-09', NULL,         NULL, 520000.00, 'Active'),
(11, 12, 'BTH-FG03-2612',  '2026-12-12', NULL,         NULL, 385000.00, 'Active'),
(12, 13, 'BTH-CON01-2611', '2026-11-01', '2027-05-01', 3, 42000.00,  'Active'),
(13, 14, 'BTH-CON02-2611', '2026-11-22', NULL,         3, 18500.00,  'Active'),
(14, 15, 'BTH-MRO01-2609', '2026-09-15', '2027-03-15', 2, 26500.00,  'Active');

INSERT INTO `stock_balances` (`balance_id`, `product_id`, `location_id`, `batch_id`, `batch_key`, `quantity_on_hand`, `reserved_qty`, `damaged_qty`, `quarantined_qty`) VALUES
-- Raw Materials
(1,  1,  5,  1,  'BTH-RAW01-2610', 320.000, 20.000, 0.000, 0.000),
(2,  2,  6,  2,  'BTH-RAW02-2611', 210.000, 0.000,  0.000, 0.000),
(3,  3,  6,  3,  'BTH-RAW03-2611', 250.000, 0.000,  0.000, 0.000),
(4,  4,  7,  4,  'BTH-RAW04-2611', 180.000, 0.000,  0.000, 0.000),
-- Low stock raw material example (below reorder level 60)
(5,  1,  8,  1,  'BTH-RAW01-2610', 15.000,  0.000,  0.000, 0.000),
-- Components & Consumables
(6,  5,  10, 5,  'BTH-CMP01-2610', 410.000, 40.000, 0.000, 0.000),
(7,  6,  11, 6,  'BTH-CMP02-2611', 85.000,  10.000, 0.000, 0.000),
(8,  7,  12, 7,  'BTH-CMP03-2611', 18.000,  5.000,  0.000, 0.000),  -- Low stock (< reorder 25)
(9,  8,  13, NULL,'DEFAULT',       380.000, 30.000, 0.000, 0.000),
(10, 13, 14, 12, 'BTH-CON01-2611', 110.000, 0.000,  0.000, 0.000),
(11, 14, 14, 13, 'BTH-CON02-2611', 80.000,  0.000,  0.000, 0.000),
-- Product 15 (Viton Seal Kit) intentionally at 0 available (Out-of-Stock alert demo) + 4 quarantined
(12, 15, 28, 14, 'BTH-MRO01-2609', 12.000,  0.000,  0.000, 12.000),
-- WIP in Production Supply
(13, 9,  19, 8,  'BTH-WIP01-2612', 45.000,  10.000, 0.000, 0.000),
-- Finished Goods
(14, 10, 15, 9,  'BTH-FG01-2612',  42.000,  6.000,  0.000, 0.000),
(15, 11, 16, 10, 'BTH-FG02-2612',  58.000,  8.000,  0.000, 0.000),
(16, 12, 17, 11, 'BTH-FG03-2612',  36.000,  4.000,  0.000, 0.000),
-- Pick Face Stock
(17, 10, 21, 9,  'BTH-FG01-2612',  12.000,  0.000,  0.000, 0.000),
(18, 5,  22, 5,  'BTH-CMP01-2610', 65.000,  0.000,  0.000, 0.000),
-- Receiving / QC / Quarantine / Damaged demo stock
(19, 1,  1,  1,  'BTH-RAW01-2610', 120.000, 0.000,  0.000, 120.000),
(20, 6,  3,  6,  'BTH-CMP02-2611', 30.000,  0.000,  0.000, 0.000),  -- Inspected & accepted awaiting put-away
(21, 11, 29, 10, 'BTH-FG02-2612',  6.000,   0.000,  0.000, 6.000),
(22, 6,  30, 6,  'BTH-CMP02-2611', 4.000,   0.000,  4.000, 0.000);

-- -----------------------------------------------------------------------------
-- 8. SAMPLE PURCHASE ORDERS, GOODS RECEIPTS & QUALITY INSPECTIONS
-- -----------------------------------------------------------------------------
INSERT INTO `purchase_orders` (`po_id`, `po_number`, `supplier_id`, `order_date`, `expected_delivery_date`, `status`, `subtotal`, `tax_amount`, `total_cost`, `notes`, `created_by`, `approved_by`, `approved_at`) VALUES
(1, 'PO-2026-0001', 1, '2026-12-05', '2026-12-12', 'Partially Received', 13320000.00, 999000.00, 14319000.00, 'Simulated Q4 carbon steel & stainless bar replenishment.', 1, 1, '2026-12-06 09:30:00'),
(2, 'PO-2026-0002', 2, '2026-12-10', '2026-12-20', 'Approved',           13180000.00, 988500.00, 14168500.00, 'Simulated hydraulic valves, motors, and Viton seal kits.', 1, 1, '2026-12-11 11:15:00'),
(3, 'PO-2026-0003', 3, '2026-12-22', '2026-12-30', 'Pending Approval',    4520000.00, 339000.00,  4859000.00, 'Simulated hydraulic oil & welding electrodes order.',      1, NULL, NULL);

INSERT INTO `purchase_order_items` (`po_item_id`, `po_id`, `product_id`, `ordered_qty`, `received_qty`, `unit_price`, `line_subtotal`) VALUES
(1, 1, 1,  200.000, 120.000, 48500.00,  9700000.00),
(2, 1, 2,  100.000, 100.000, 36200.00,  3620000.00),
(3, 2, 6,  40.000,  0.000,   128500.00, 5140000.00),
(4, 2, 7,  20.000,  0.000,   295000.00, 5900000.00),
(5, 2, 15, 80.000,  0.000,   26500.00,  2120000.00),
(6, 3, 13, 80.000,  0.000,   42000.00,  3360000.00),
(7, 3, 14, 62.703,  0.000,   18500.00,  1160005.50);

INSERT INTO `goods_receipts` (`grn_id`, `grn_number`, `po_id`, `delivery_date`, `delivery_reference`, `receiving_location_id`, `received_by`, `discrepancy_notes`, `status`) VALUES
(1, 'GRN-2026-0001', 1, '2026-12-12', 'WAYBILL-APAPA-8841', 1, 2, 'Partial delivery on steel sheets (120 of 200 delivered).', 'Pending Inspection'),
(2, 'GRN-2026-0002', 1, '2026-12-14', 'WAYBILL-APAPA-8902', 1, 2, 'Full stainless bar delivery received in good packaging.', 'Inspected');

INSERT INTO `goods_receipt_items` (`grn_item_id`, `grn_id`, `po_item_id`, `product_id`, `delivered_qty`, `inspected_qty`, `batch_number`, `discrepancy_qty`, `notes`) VALUES
(1, 1, 1, 1, 120.000, 0.000,   'BTH-RAW01-2610', 80.000, 'Balance of 80 sheets scheduled on next flatbed truck.'),
(2, 2, 2, 2, 100.000, 100.000, 'BTH-RAW02-2611', 0.000,  'Delivered complete and transferred to QC.');

INSERT INTO `inspections` (`inspection_id`, `inspection_ref`, `grn_id`, `qc_location_id`, `inspected_by`, `inspection_date`, `notes`, `status`) VALUES
(1, 'QC-2026-0001', 2, 3, 2, '2026-12-14 14:20:00', 'Dimensional gauge and surface finish inspection passed on 96 units; 4 bent bars isolated.', 'Released for Put-away');

INSERT INTO `inspection_items` (`inspection_item_id`, `inspection_id`, `grn_item_id`, `product_id`, `inspected_qty`, `accepted_qty`, `damaged_qty`, `quarantined_qty`, `putaway_qty`, `rejection_reason`, `notes`) VALUES
(1, 1, 2, 2, 100.000, 96.000, 4.000, 0.000, 66.000, 'Transit bend on 4 bars', '30 accepted units still awaiting put-away from QC Bench 01.');

-- -----------------------------------------------------------------------------
-- 9. SAMPLE CUSTOMERS, ORDERS, PICKING, PACKING, DISPATCH & RETURNS
-- -----------------------------------------------------------------------------
INSERT INTO `customers` (`customer_id`, `customer_code`, `customer_name`, `contact_person`, `phone`, `email`, `address`, `status`) VALUES
(1, 'CUS-NG-001', 'Dangote Engineering Services [Simulated]', 'Engr. Sadiq Bello', '+234-803-555-7701', 'procurement@dangote-eng-demo.ng', 'Ikoyi Industrial Hub, Lagos', 'Active'),
(2, 'CUS-NG-002', 'Port Harcourt Marine Fabrication Ltd. [Simulated]', 'Chidinma Nwosu', '+234-806-555-7702', 'logistics@phmarine-demo.ng', 'Trans-Amadi Industrial Layout, Port Harcourt', 'Active'),
(3, 'CUS-NG-003', 'Kaduna Agro-Processing Mills [Simulated]', 'Musa Abdullahi', '+234-802-555-7703', 'ops@kadunaagro-demo.ng', 'Kakuri Industrial Area, Kaduna', 'Active');

INSERT INTO `customer_orders` (`order_id`, `order_number`, `customer_id`, `order_date`, `required_date`, `status`, `total_amount`, `notes`, `created_by`) VALUES
(1, 'SO-2026-0001', 1, '2026-12-18', '2026-12-30', 'Reserved',   8790000.00, 'Simulated hydraulic power units and centrifugal pumps.', 1),
(2, 'SO-2026-0002', 2, '2026-12-15', '2026-12-26', 'Packed',     4160000.00, 'Packed and staged for Lagos-PH interstate haulage.',     1),
(3, 'SO-2026-0003', 3, '2026-12-08', '2026-12-16', 'Dispatched', 3850000.00, 'Dispatched on verified waybill.',                        1);

INSERT INTO `customer_order_items` (`order_item_id`, `order_id`, `product_id`, `ordered_qty`, `reserved_qty`, `picked_qty`, `unit_price`, `line_total`) VALUES
(1, 1, 10, 6.000,  6.000, 0.000, 945000.00, 5670000.00),
(2, 1, 11, 6.000,  6.000, 0.000, 520000.00, 3120000.00),
(3, 2, 11, 8.000,  8.000, 8.000, 520000.00, 4160000.00),
(4, 3, 12, 10.000, 0.000, 10.000,385000.00, 3850000.00);

INSERT INTO `stock_reservations` (`reservation_id`, `reservation_ref`, `product_id`, `location_id`, `batch_id`, `reference_type`, `reference_id`, `reserved_qty`, `status`, `created_by`) VALUES
(1, 'RES-2026-0001', 10, 15, 9,  'Customer Order', 1, 6.000, 'Active', 1),
(2, 'RES-2026-0002', 11, 16, 10, 'Customer Order', 2, 8.000, 'Active', 1);

INSERT INTO `picking_tasks` (`picking_task_id`, `task_ref`, `order_id`, `order_item_id`, `product_id`, `source_location_id`, `batch_id`, `required_qty`, `picked_qty`, `status`, `assigned_to`, `picked_at`) VALUES
(1, 'PCK-2026-0001', 1, 1, 10, 15, 9,  6.000, 0.000, 'Pending',   3, NULL),
(2, 'PCK-2026-0002', 2, 3, 11, 16, 10, 8.000, 8.000, 'Completed', 3, '2026-12-20 10:15:00');

INSERT INTO `packing_records` (`packing_id`, `packing_ref`, `order_id`, `packing_location_id`, `package_count`, `total_weight_kg`, `package_details`, `packed_by`, `packed_at`) VALUES
(1, 'PKG-2026-0001', 2, 24, 4, 544.000, '4 ISPM-15 timber crates with shock indicators', 3, '2026-12-21 15:40:00');

INSERT INTO `dispatches` (`dispatch_id`, `dispatch_ref`, `order_id`, `dispatch_location_id`, `carrier_name`, `vehicle_number`, `driver_name`, `waybill_number`, `status`, `dispatched_by`, `dispatched_at`, `notes`) VALUES
(1, 'DSP-2026-0001', 3, 26, 'ABC Industrial Haulage Nigeria', 'LAG-442-XK', 'Sunday Ogunleye', 'WB-LAG-90341', 'Dispatched', 3, '2026-12-16 08:45:00', 'Signed gate pass verified by security.'),
(2, 'DSP-2026-0002', 2, 26, 'Chisco Heavy Freight',           'PHC-118-JM', 'Emeka Nwankwo',   'WB-LAG-90412', 'Pending',    3, NULL,                  'Awaiting morning convoy departure.');

INSERT INTO `returns` (`return_id`, `return_ref`, `order_id`, `customer_id`, `product_id`, `location_id`, `quantity`, `return_reason`, `product_condition`, `status`, `received_by`, `returned_at`) VALUES
(1, 'RMA-2026-0001', 3, 3, 11, 29, 6.000, 'Minor flange gasket scuffing noticed on unloading', 'Uninspected', 'Quarantined', 2, '2026-12-22 11:20:00');

INSERT INTO `quarantine_records` (`quarantine_id`, `quarantine_ref`, `source_type`, `source_id`, `product_id`, `location_id`, `quantity`, `disposition`, `reason`, `recorded_by`) VALUES
(1, 'QRN-2026-0001', 'Return',     1, 11, 29, 6.000,  'Hold', 'Customer return RMA-2026-0001 awaiting QC clearance.', 2),
(2, 'QRN-2026-0002', 'Inspection', 1, 15, 28, 12.000, 'Hold', 'Batch seal packaging moisture check pending.',         2);

-- -----------------------------------------------------------------------------
-- 10. MANUFACTURING: BOMs & PRODUCTION ORDERS
-- -----------------------------------------------------------------------------
INSERT INTO `bills_of_materials` (`bom_id`, `bom_code`, `finished_product_id`, `version`, `status`, `notes`, `created_by`) VALUES
(1, 'BOM-HPU-550-V1', 10, '1.0', 'Active', 'Standard assembly BOM for Meridian HPU-550 Hydraulic Power Unit.', 1),
(2, 'BOM-CP200-V1',   11, '1.0', 'Active', 'Standard assembly BOM for Meridian CP-200 Centrifugal Pump.',      1);

INSERT INTO `bom_items` (`bom_item_id`, `bom_id`, `component_product_id`, `required_qty`, `uom_id`, `scrap_factor_pct`) VALUES
(1, 1, 9,  1.000, 5, 0.00),  -- 1 Welded Pump Skid Base Frame
(2, 1, 7,  1.000, 5, 0.00),  -- 1 5.5kW 3-Phase Motor
(3, 1, 6,  2.000, 1, 0.00),  -- 2 Hydraulic Directional Control Valves
(4, 1, 5,  4.000, 1, 2.00),  -- 4 Deep Groove Ball Bearings
(5, 1, 8,  2.000, 4, 0.00),  -- 2 M12 Hex Bolt Sets
(6, 1, 13, 1.000, 3, 5.00),  -- 1 20L Drum Hydraulic Oil
(7, 2, 1,  2.000, 1, 3.00),  -- 2 Cold-Rolled Steel Sheets
(8, 2, 5,  2.000, 1, 0.00),  -- 2 Ball Bearings
(9, 2, 15, 1.000, 4, 0.00);  -- 1 Viton Seal Kit

INSERT INTO `production_orders` (`production_order_id`, `order_number`, `finished_product_id`, `bom_id`, `planned_qty`, `completed_qty`, `rejected_qty`, `start_date`, `target_completion_date`, `priority`, `status`, `notes`, `created_by`) VALUES
(1, 'PRD-2026-0001', 10, 1, 15.000, 0.000,  0.000, '2026-12-26', '2027-01-08', 'High',   'Planned',          'Q1 stock build for Lagos industrial orders.', 1),
(2, 'PRD-2026-0002', 11, 2, 20.000, 20.000, 1.000, '2026-12-01', '2026-12-10', 'Normal', 'Completed',        'Completed batch registered to FG-A01-R03-S01-B02.', 1);

INSERT INTO `production_materials` (`production_material_id`, `production_order_id`, `component_product_id`, `source_location_id`, `planned_qty`, `issued_qty`, `consumed_qty`, `wastage_qty`, `issued_by`, `issued_at`) VALUES
(1, 1, 9,  19, 15.000, 0.000,  0.000,  0.000, NULL, NULL),
(2, 1, 7,  12, 15.000, 0.000,  0.000,  0.000, NULL, NULL),
(3, 1, 6,  11, 30.000, 0.000,  0.000,  0.000, NULL, NULL),
(4, 1, 5,  10, 60.000, 0.000,  0.000,  0.000, NULL, NULL),
(5, 2, 1,  5,  40.000, 40.000, 39.000, 1.000, 3,    '2026-12-02 09:00:00'),
(6, 2, 5,  10, 40.000, 40.000, 40.000, 0.000, 3,    '2026-12-02 09:05:00');

INSERT INTO `production_outputs` (`output_id`, `output_ref`, `production_order_id`, `finished_product_id`, `destination_location_id`, `accepted_qty`, `rejected_qty`, `batch_number`, `recorded_by`, `completed_at`, `notes`) VALUES
(1, 'OUT-2026-0001', 2, 11, 16, 19.000, 1.000, 'BTH-FG02-2612', 1, '2026-12-09 16:40:00', '19 units passed hydrostatic pressure test; 1 casing rejected.');

-- -----------------------------------------------------------------------------
-- 11. SAMPLE STOCK TRANSFERS & IMMUTABLE INVENTORY LEDGER TRANSACTIONS
-- -----------------------------------------------------------------------------
INSERT INTO `stock_transfers` (`transfer_id`, `transfer_ref`, `product_id`, `batch_id`, `source_location_id`, `destination_location_id`, `quantity`, `reason`, `status`, `performed_by`, `transferred_at`) VALUES
(1, 'TRF-2026-0001', 10, 9, 15, 21, 12.000, 'Replenish Order Picking Area fast-mover bin', 'Completed', 3, '2026-12-19 10:10:00'),
(2, 'TRF-2026-0002', 5,  5, 10, 22, 65.000, 'Replenish Components pick lane for Q4 orders',  'Completed', 3, '2026-12-20 11:30:00');

INSERT INTO `inventory_transactions` (
  `transaction_ref`, `transaction_type`, `product_id`, `batch_id`, `quantity`, `direction`,
  `source_location_id`, `destination_location_id`, `unit_cost`, `reference_type`, `reference_id`, `reason`, `performed_by`, `occurred_at`
) VALUES
('TXN-2026-0001', 'Opening Balance',   1,  1,  320.000, 'IN',   NULL, 5,  48500.00,  'System',     NULL, 'Simulated opening balance',                 1, '2026-11-01 08:00:00'),
('TXN-2026-0002', 'Opening Balance',   5,  5,  475.000, 'IN',   NULL, 10, 14800.00,  'System',     NULL, 'Simulated opening balance',                 1, '2026-11-01 08:05:00'),
('TXN-2026-0003', 'Opening Balance',   10, 9,  54.000,  'IN',   NULL, 15, 945000.00, 'System',     NULL, 'Simulated opening finished goods stock',    1, '2026-11-15 09:00:00'),
('TXN-2026-0004', 'Material Issuance', 1,  1,  40.000,  'MOVE', 5,    19, 48500.00,  'Production', 2,    'Issued steel sheets to PRD-2026-0002',      3, '2026-12-02 09:00:00'),
('TXN-2026-0005', 'Production Output', 11, 10, 19.000,  'IN',   19,   16, 520000.00, 'Production', 2,    'Finished CP-200 pumps registered to FG',    1, '2026-12-09 16:40:00'),
('TXN-2026-0006', 'Goods Receipt',     1,  1,  120.000, 'IN',   NULL, 1,  48500.00,  'GRN',        1,    'Partial delivery GRN-2026-0001 on PO-0001', 2, '2026-12-12 10:30:00'),
('TXN-2026-0007', 'Put-away',          2,  2,  66.000,  'MOVE', 3,    6,  36200.00,  'Inspection', 1,    'Put-away accepted stainless bars to RAW',   3, '2026-12-15 09:15:00'),
('TXN-2026-0008', 'Dispatch',          12, 11, 10.000,  'OUT',  26,   NULL,385000.00,'Dispatch',   1,    'Confirmed dispatch DSP-2026-0001',          3, '2026-12-16 08:45:00'),
('TXN-2026-0009', 'Transfer',          10, 9,  12.000,  'MOVE', 15,   21, 945000.00, 'Transfer',   1,    'Pick-face replenishment TRF-2026-0001',     3, '2026-12-19 10:10:00'),
('TXN-2026-0010', 'Return',            11, 10, 6.000,   'HOLD', NULL, 29, 520000.00, 'Return',     1,    'Customer return RMA-2026-0001 quarantined', 2, '2026-12-22 11:20:00');

-- -----------------------------------------------------------------------------
-- 12. NOTIFICATIONS & AUDIT LOGS
-- -----------------------------------------------------------------------------
INSERT INTO `notifications` (`alert_type`, `severity`, `title`, `message`, `entity_type`, `entity_id`, `is_acknowledged`) VALUES
('Out of Stock',         'danger',  'Out of Stock: Viton High-Temp Hydraulic Seal Kit', 'MIS-MRO-001 has 0 available units (12 held in Returns & Quarantine Area).', 'product', 15, 0),
('Low Stock',            'warning', 'Low Stock: 3-Phase Induction Motor (5.5kW)',       'MIS-CMP-003 has 13 available units (below reorder level of 25).',           'product', 7,  0),
('Near Capacity',        'warning', 'Location Nearing Capacity: COMP-A02-R02-S01-B04',  'Location utilisation is at 95.0% (380 / 400 units).',                       'location',13, 0),
('Pending Inspection',   'warning', 'Pending Quality Inspection: GRN-2026-0001',        '120 Cold-Rolled Steel Sheets staged at REC-DOCK01 await QC inspection.',    'grn',     1,  0),
('Quarantined Inventory','danger',  'Quarantined Stock Hold: Returns & Quarantine Area','18 units across 2 products remain quarantined and unavailable for picking.','zone',    10, 0),
('Production Shortage',  'warning', 'MRP Material Shortage on PRD-2026-0001',           '3-Phase Induction Motor (5.5kW) has a net shortfall of 2 units for planned build.', 'production_order', 1, 0),
('Pending Dispatch',     'info',    'Pending Outbound Dispatch: DSP-2026-0002',         'Order SO-2026-0002 is packed and staged at DISP-DOCK01 for dispatch.',      'dispatch',2,  0);

INSERT INTO `audit_logs` (`user_id`, `action`, `module_name`, `entity_type`, `entity_id`, `details`, `ip_address`) VALUES
(1, 'SEED_INITIALISED', 'administration', 'warehouse', 1, 'Simulated Meridian SIWMS demonstration dataset initialised for Lagos central warehouse.', '127.0.0.1'),
(1, 'PO_APPROVED',      'procurement',    'purchase_order', 2, 'Approved PO-2026-0002 for West Coast Hydraulics & Precision Parts.', '127.0.0.1'),
(2, 'GRN_CREATED',      'receiving',      'goods_receipt', 1, 'Recorded GRN-2026-0001 against PO-2026-0001 (120 steel sheets).', '127.0.0.1'),
(2, 'QC_COMPLETED',     'quality-control','inspection', 1, 'Completed QC-2026-0001: 96 accepted, 4 damaged, 0 quarantined.', '127.0.0.1'),
(3, 'DISPATCH_CONFIRMED','dispatch',      'dispatch', 1, 'Confirmed DSP-2026-0001 for SO-2026-0003 and deducted 10 units.', '127.0.0.1');
