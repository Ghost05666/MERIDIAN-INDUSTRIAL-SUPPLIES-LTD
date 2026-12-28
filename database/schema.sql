-- =============================================================================
-- Meridian Industrial Supplies Ltd. - Smart Inventory & Warehouse Management System
-- File: database/schema.sql
-- Engine: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4_unicode_ci)
-- Tables: 38 integrated relational tables with FK constraints & CHECK guards
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+01:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `SIWMS_database`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `SIWMS_database`;

-- Drop any legacy v0 tables that may exist from earlier prototypes
DROP TABLE IF EXISTS `audit_log`, `customer_order_lines`, `inspection_outcomes`, `inventory_balances`,
  `pick_activities`, `purchase_order_lines`, `receipt_lines`, `receipts`, `return_lines`, `shipments`;

-- Drop tables in safe order for clean rebuilds
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `production_outputs`;
DROP TABLE IF EXISTS `production_materials`;
DROP TABLE IF EXISTS `production_orders`;
DROP TABLE IF EXISTS `bom_items`;
DROP TABLE IF EXISTS `bills_of_materials`;
DROP TABLE IF EXISTS `quarantine_records`;
DROP TABLE IF EXISTS `returns`;
DROP TABLE IF EXISTS `dispatches`;
DROP TABLE IF EXISTS `packing_records`;
DROP TABLE IF EXISTS `picking_tasks`;
DROP TABLE IF EXISTS `customer_order_items`;
DROP TABLE IF EXISTS `customer_orders`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `stock_transfers`;
DROP TABLE IF EXISTS `stock_reservations`;
DROP TABLE IF EXISTS `inventory_transactions`;
DROP TABLE IF EXISTS `stock_balances`;
DROP TABLE IF EXISTS `batches`;
DROP TABLE IF EXISTS `inspection_items`;
DROP TABLE IF EXISTS `inspections`;
DROP TABLE IF EXISTS `goods_receipt_items`;
DROP TABLE IF EXISTS `goods_receipts`;
DROP TABLE IF EXISTS `purchase_order_items`;
DROP TABLE IF EXISTS `purchase_orders`;
DROP TABLE IF EXISTS `product_suppliers`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `units_of_measurement`;
DROP TABLE IF EXISTS `product_categories`;
DROP TABLE IF EXISTS `locations`;
DROP TABLE IF EXISTS `zones`;
DROP TABLE IF EXISTS `warehouses`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

-- -----------------------------------------------------------------------------
-- 1. AUTHENTICATION & ACCESS CONTROL
-- -----------------------------------------------------------------------------

CREATE TABLE `roles` (
  `role_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_code` VARCHAR(40) NOT NULL,
  `role_name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_roles_code` (`role_code`),
  UNIQUE KEY `uq_roles_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `permission_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_key` VARCHAR(80) NOT NULL,
  `module_name` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`permission_id`),
  UNIQUE KEY `uq_permissions_key` (`permission_key`),
  KEY `idx_permissions_module` (`module_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `permission_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_role_permissions_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`permission_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `user_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` BIGINT UNSIGNED NOT NULL,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `department` VARCHAR(80) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `reset_token` VARCHAR(128) DEFAULT NULL,
  `reset_token_expires_at` DATETIME DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. WAREHOUSE STRUCTURE (1 Central Warehouse, 10 Approved Descriptive Zones)
-- -----------------------------------------------------------------------------

CREATE TABLE `warehouses` (
  `warehouse_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_code` VARCHAR(20) NOT NULL,
  `warehouse_name` VARCHAR(150) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(80) NOT NULL DEFAULT 'Lagos',
  `country` VARCHAR(80) NOT NULL DEFAULT 'Nigeria',
  `total_capacity` DECIMAL(14,3) NOT NULL DEFAULT 25000.000,
  `manager_name` VARCHAR(120) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`warehouse_id`),
  UNIQUE KEY `uq_warehouses_code` (`warehouse_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `zones` (
  `zone_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `zone_code` VARCHAR(10) NOT NULL,
  `zone_name` VARCHAR(100) NOT NULL,
  `zone_category` VARCHAR(40) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `storage_conditions` VARCHAR(120) DEFAULT 'Ambient Industrial',
  `map_x` INT NOT NULL DEFAULT 0,
  `map_y` INT NOT NULL DEFAULT 0,
  `map_w` INT NOT NULL DEFAULT 180,
  `map_h` INT NOT NULL DEFAULT 120,
  `color_hex` VARCHAR(16) NOT NULL DEFAULT '#484AE0',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`zone_id`),
  UNIQUE KEY `uq_zones_code` (`warehouse_id`, `zone_code`),
  UNIQUE KEY `uq_zones_name` (`warehouse_id`, `zone_name`),
  CONSTRAINT `fk_zones_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `locations` (
  `location_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `warehouse_id` BIGINT UNSIGNED NOT NULL,
  `zone_id` BIGINT UNSIGNED NOT NULL,
  `location_code` VARCHAR(50) NOT NULL,
  `aisle` VARCHAR(20) DEFAULT NULL,
  `rack` VARCHAR(20) DEFAULT NULL,
  `shelf` VARCHAR(20) DEFAULT NULL,
  `bin` VARCHAR(20) DEFAULT NULL,
  `location_type` VARCHAR(30) NOT NULL DEFAULT 'Storage',
  `storage_compatibility` VARCHAR(120) DEFAULT 'General',
  `storage_capacity` DECIMAL(14,3) NOT NULL DEFAULT 500.000 CHECK (`storage_capacity` > 0),
  `current_utilisation` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`current_utilisation` >= 0),
  `max_weight_kg` DECIMAL(14,3) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (`status` IN ('Active','Full','Blocked','Maintenance','Inactive')),
  `qr_code` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`location_id`),
  UNIQUE KEY `uq_locations_code` (`location_code`),
  KEY `idx_locations_zone` (`zone_id`),
  KEY `idx_locations_status` (`status`),
  CONSTRAINT `fk_locations_warehouse` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`warehouse_id`),
  CONSTRAINT `fk_locations_zone` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`zone_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. PRODUCT CATALOGUE & SUPPLIERS
-- -----------------------------------------------------------------------------

CREATE TABLE `product_categories` (
  `category_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_code` VARCHAR(20) NOT NULL,
  `category_name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `default_zone_code` VARCHAR(10) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_product_categories_code` (`category_code`),
  UNIQUE KEY `uq_product_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `units_of_measurement` (
  `uom_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uom_code` VARCHAR(20) NOT NULL,
  `uom_name` VARCHAR(60) NOT NULL,
  PRIMARY KEY (`uom_id`),
  UNIQUE KEY `uq_uom_code` (`uom_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `suppliers` (
  `supplier_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_code` VARCHAR(30) NOT NULL,
  `supplier_name` VARCHAR(160) NOT NULL,
  `contact_person` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `products_supplied` VARCHAR(255) DEFAULT NULL,
  `lead_time_days` INT UNSIGNED NOT NULL DEFAULT 7,
  `payment_terms` VARCHAR(80) NOT NULL DEFAULT 'Net 30',
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (`status` IN ('Active','Inactive','Suspended')),
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`supplier_id`),
  UNIQUE KEY `uq_suppliers_code` (`supplier_code`),
  KEY `idx_suppliers_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `product_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` VARCHAR(50) NOT NULL,
  `product_name` VARCHAR(160) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `subcategory` VARCHAR(80) DEFAULT NULL,
  `product_image` VARCHAR(255) DEFAULT NULL,
  `barcode` VARCHAR(80) DEFAULT NULL,
  `uom_id` BIGINT UNSIGNED NOT NULL,
  `min_stock` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`min_stock` >= 0),
  `max_stock` DECIMAL(14,3) NOT NULL DEFAULT 1000.000 CHECK (`max_stock` >= 0),
  `reorder_level` DECIMAL(14,3) NOT NULL DEFAULT 20.000 CHECK (`reorder_level` >= 0),
  `reorder_quantity` DECIMAL(14,3) NOT NULL DEFAULT 100.000 CHECK (`reorder_quantity` >= 0),
  `standard_unit_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00 CHECK (`standard_unit_cost` >= 0),
  `primary_supplier_id` BIGINT UNSIGNED DEFAULT NULL,
  `lead_time_days` INT UNSIGNED NOT NULL DEFAULT 7,
  `weight_kg` DECIMAL(10,3) DEFAULT NULL,
  `dimensions_cm` VARCHAR(60) DEFAULT NULL,
  `storage_requirements` VARCHAR(120) DEFAULT 'Ambient Dry Storage',
  `preferred_zone_id` BIGINT UNSIGNED DEFAULT NULL,
  `batch_tracking` TINYINT(1) NOT NULL DEFAULT 0,
  `expiry_tracking` TINYINT(1) NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (`status` IN ('Active','Inactive','Discontinued')),
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  UNIQUE KEY `uq_products_barcode` (`barcode`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_supplier` (`primary_supplier_id`),
  KEY `idx_products_zone` (`preferred_zone_id`),
  KEY `idx_products_status` (`status`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`category_id`),
  CONSTRAINT `fk_products_uom` FOREIGN KEY (`uom_id`) REFERENCES `units_of_measurement` (`uom_id`),
  CONSTRAINT `fk_products_supplier` FOREIGN KEY (`primary_supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_products_zone` FOREIGN KEY (`preferred_zone_id`) REFERENCES `zones` (`zone_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_suppliers` (
  `product_supplier_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `supplier_sku` VARCHAR(60) DEFAULT NULL,
  `unit_price` DECIMAL(14,2) NOT NULL DEFAULT 0.00 CHECK (`unit_price` >= 0),
  `lead_time_days` INT UNSIGNED NOT NULL DEFAULT 7,
  `is_preferred` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`product_supplier_id`),
  UNIQUE KEY `uq_product_supplier` (`product_id`, `supplier_id`),
  CONSTRAINT `fk_ps_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ps_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. PROCUREMENT, RECEIVING & QUALITY CONTROL
-- -----------------------------------------------------------------------------

CREATE TABLE `purchase_orders` (
  `po_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `po_number` VARCHAR(40) NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `order_date` DATE NOT NULL,
  `expected_delivery_date` DATE DEFAULT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Draft'
    CHECK (`status` IN ('Draft','Pending Approval','Approved','Partially Received','Fully Received','Closed','Cancelled')),
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `approved_by` BIGINT UNSIGNED DEFAULT NULL,
  `approved_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`po_id`),
  UNIQUE KEY `uq_po_number` (`po_number`),
  KEY `idx_po_supplier` (`supplier_id`),
  KEY `idx_po_status` (`status`),
  CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`),
  CONSTRAINT `fk_po_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_po_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `purchase_order_items` (
  `po_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `po_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `ordered_qty` DECIMAL(14,3) NOT NULL CHECK (`ordered_qty` > 0),
  `received_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`received_qty` >= 0),
  `unit_price` DECIMAL(14,2) NOT NULL CHECK (`unit_price` >= 0),
  `line_subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`po_item_id`),
  KEY `idx_poi_po` (`po_id`),
  KEY `idx_poi_product` (`product_id`),
  CONSTRAINT `fk_poi_po` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`po_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_poi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `goods_receipts` (
  `grn_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grn_number` VARCHAR(40) NOT NULL,
  `po_id` BIGINT UNSIGNED NOT NULL,
  `delivery_date` DATE NOT NULL,
  `delivery_reference` VARCHAR(80) NOT NULL,
  `receiving_location_id` BIGINT UNSIGNED NOT NULL,
  `received_by` BIGINT UNSIGNED NOT NULL,
  `discrepancy_notes` TEXT DEFAULT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Pending Inspection'
    CHECK (`status` IN ('Pending Inspection','Partially Inspected','Inspected','Completed')),
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`grn_id`),
  UNIQUE KEY `uq_grn_number` (`grn_number`),
  KEY `idx_grn_po` (`po_id`),
  KEY `idx_grn_status` (`status`),
  CONSTRAINT `fk_grn_po` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`po_id`),
  CONSTRAINT `fk_grn_location` FOREIGN KEY (`receiving_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_grn_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `goods_receipt_items` (
  `grn_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grn_id` BIGINT UNSIGNED NOT NULL,
  `po_item_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `delivered_qty` DECIMAL(14,3) NOT NULL CHECK (`delivered_qty` > 0),
  `inspected_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`inspected_qty` >= 0),
  `batch_number` VARCHAR(60) DEFAULT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `discrepancy_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `notes` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`grn_item_id`),
  KEY `idx_grni_grn` (`grn_id`),
  KEY `idx_grni_product` (`product_id`),
  CONSTRAINT `fk_grni_grn` FOREIGN KEY (`grn_id`) REFERENCES `goods_receipts` (`grn_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_grni_poi` FOREIGN KEY (`po_item_id`) REFERENCES `purchase_order_items` (`po_item_id`),
  CONSTRAINT `fk_grni_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inspections` (
  `inspection_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inspection_ref` VARCHAR(40) NOT NULL,
  `grn_id` BIGINT UNSIGNED NOT NULL,
  `qc_location_id` BIGINT UNSIGNED NOT NULL,
  `inspected_by` BIGINT UNSIGNED NOT NULL,
  `inspection_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `evidence_file` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Completed'
    CHECK (`status` IN ('Pending','Completed','Released for Put-away')),
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`inspection_id`),
  UNIQUE KEY `uq_inspections_ref` (`inspection_ref`),
  KEY `idx_inspections_grn` (`grn_id`),
  CONSTRAINT `fk_inspections_grn` FOREIGN KEY (`grn_id`) REFERENCES `goods_receipts` (`grn_id`),
  CONSTRAINT `fk_inspections_location` FOREIGN KEY (`qc_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_inspections_user` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inspection_items` (
  `inspection_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inspection_id` BIGINT UNSIGNED NOT NULL,
  `grn_item_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `inspected_qty` DECIMAL(14,3) NOT NULL CHECK (`inspected_qty` > 0),
  `accepted_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`accepted_qty` >= 0),
  `damaged_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`damaged_qty` >= 0),
  `quarantined_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`quarantined_qty` >= 0),
  `putaway_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`putaway_qty` >= 0),
  `rejection_reason` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  PRIMARY KEY (`inspection_item_id`),
  KEY `idx_ii_inspection` (`inspection_id`),
  KEY `idx_ii_grn_item` (`grn_item_id`),
  CONSTRAINT `fk_ii_inspection` FOREIGN KEY (`inspection_id`) REFERENCES `inspections` (`inspection_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ii_grn_item` FOREIGN KEY (`grn_item_id`) REFERENCES `goods_receipt_items` (`grn_item_id`),
  CONSTRAINT `fk_ii_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `chk_ii_reconciliation` CHECK (`accepted_qty` + `damaged_qty` + `quarantined_qty` = `inspected_qty`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. BATCHES, STOCK BALANCES, IMMUTABLE LEDGER, RESERVATIONS & TRANSFERS
-- -----------------------------------------------------------------------------

CREATE TABLE `batches` (
  `batch_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_number` VARCHAR(60) NOT NULL,
  `manufacture_date` DATE DEFAULT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `supplier_id` BIGINT UNSIGNED DEFAULT NULL,
  `unit_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (`status` IN ('Active','Quarantined','Expired','Depleted')),
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`batch_id`),
  UNIQUE KEY `uq_batches_product_num` (`product_id`, `batch_number`),
  KEY `idx_batches_expiry` (`expiry_date`),
  CONSTRAINT `fk_batches_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_batches_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_balances` (
  `balance_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED DEFAULT NULL,
  `batch_key` VARCHAR(60) NOT NULL DEFAULT 'DEFAULT',
  `quantity_on_hand` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`quantity_on_hand` >= 0),
  `reserved_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`reserved_qty` >= 0),
  `damaged_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`damaged_qty` >= 0),
  `quarantined_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`quarantined_qty` >= 0),
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`balance_id`),
  UNIQUE KEY `uq_stock_balance_slot` (`product_id`, `location_id`, `batch_key`),
  KEY `idx_sb_location` (`location_id`),
  KEY `idx_sb_batch` (`batch_id`),
  CONSTRAINT `fk_sb_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_sb_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_sb_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`batch_id`) ON DELETE SET NULL,
  CONSTRAINT `chk_sb_non_negative_available` CHECK (`quantity_on_hand` >= `reserved_qty` + `damaged_qty` + `quarantined_qty`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory_transactions` (
  `transaction_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_ref` VARCHAR(50) NOT NULL,
  `transaction_type` VARCHAR(40) NOT NULL
    CHECK (`transaction_type` IN (
      'Opening Balance','Goods Receipt','Quality Inspection','Put-away',
      'Transfer','Adjustment','Reservation','Reservation Release',
      'Picking','Dispatch','Return','Quarantine Release',
      'Material Issuance','Production Output'
    )),
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED DEFAULT NULL,
  `quantity` DECIMAL(14,3) NOT NULL CHECK (`quantity` > 0),
  `direction` VARCHAR(10) NOT NULL DEFAULT 'IN' CHECK (`direction` IN ('IN','OUT','MOVE','HOLD')),
  `source_location_id` BIGINT UNSIGNED DEFAULT NULL,
  `destination_location_id` BIGINT UNSIGNED DEFAULT NULL,
  `unit_cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `reference_type` VARCHAR(40) DEFAULT NULL,
  `reference_id` BIGINT UNSIGNED DEFAULT NULL,
  `reason` VARCHAR(255) DEFAULT NULL,
  `performed_by` BIGINT UNSIGNED NOT NULL,
  `occurred_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `uq_inv_tx_ref` (`transaction_ref`),
  KEY `idx_inv_tx_product` (`product_id`),
  KEY `idx_inv_tx_type` (`transaction_type`),
  KEY `idx_inv_tx_occurred` (`occurred_at`),
  KEY `idx_inv_tx_source` (`source_location_id`),
  KEY `idx_inv_tx_dest` (`destination_location_id`),
  CONSTRAINT `fk_inv_tx_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_inv_tx_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`batch_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_inv_tx_source` FOREIGN KEY (`source_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_inv_tx_dest` FOREIGN KEY (`destination_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_inv_tx_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_reservations` (
  `reservation_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_ref` VARCHAR(40) NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED DEFAULT NULL,
  `reference_type` VARCHAR(30) NOT NULL CHECK (`reference_type` IN ('Customer Order','Production Order')),
  `reference_id` BIGINT UNSIGNED NOT NULL,
  `reserved_qty` DECIMAL(14,3) NOT NULL CHECK (`reserved_qty` > 0),
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (`status` IN ('Active','Fulfilled','Released','Cancelled')),
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`reservation_id`),
  UNIQUE KEY `uq_res_ref` (`reservation_ref`),
  KEY `idx_res_product` (`product_id`),
  KEY `idx_res_ref_entity` (`reference_type`, `reference_id`),
  CONSTRAINT `fk_res_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_res_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_res_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`batch_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_res_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_transfers` (
  `transfer_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transfer_ref` VARCHAR(40) NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED DEFAULT NULL,
  `source_location_id` BIGINT UNSIGNED NOT NULL,
  `destination_location_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(14,3) NOT NULL CHECK (`quantity` > 0),
  `reason` VARCHAR(255) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Completed' CHECK (`status` IN ('Pending','Completed','Cancelled')),
  `performed_by` BIGINT UNSIGNED NOT NULL,
  `transferred_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transfer_id`),
  UNIQUE KEY `uq_transfer_ref` (`transfer_ref`),
  KEY `idx_transfer_product` (`product_id`),
  CONSTRAINT `fk_tr_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_tr_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`batch_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tr_source` FOREIGN KEY (`source_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_tr_dest` FOREIGN KEY (`destination_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_tr_user` FOREIGN KEY (`performed_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. CUSTOMERS, ORDERS, PICKING, PACKING, DISPATCH & RETURNS
-- -----------------------------------------------------------------------------

CREATE TABLE `customers` (
  `customer_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_code` VARCHAR(30) NOT NULL,
  `customer_name` VARCHAR(160) NOT NULL,
  `contact_person` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (`status` IN ('Active','Inactive')),
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `uq_customers_code` (`customer_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_orders` (
  `order_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `customer_id` BIGINT UNSIGNED NOT NULL,
  `order_date` DATE NOT NULL,
  `required_date` DATE DEFAULT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Pending'
    CHECK (`status` IN ('Pending','Reserved','Picking','Packed','Dispatched','Delivered','Cancelled')),
  `total_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uq_co_number` (`order_number`),
  KEY `idx_co_customer` (`customer_id`),
  KEY `idx_co_status` (`status`),
  CONSTRAINT `fk_co_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  CONSTRAINT `fk_co_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_order_items` (
  `order_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `ordered_qty` DECIMAL(14,3) NOT NULL CHECK (`ordered_qty` > 0),
  `reserved_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`reserved_qty` >= 0),
  `picked_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`picked_qty` >= 0),
  `unit_price` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `line_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`order_item_id`),
  KEY `idx_coi_order` (`order_id`),
  KEY `idx_coi_product` (`product_id`),
  CONSTRAINT `fk_coi_order` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_coi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `picking_tasks` (
  `picking_task_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_ref` VARCHAR(40) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `order_item_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `source_location_id` BIGINT UNSIGNED NOT NULL,
  `batch_id` BIGINT UNSIGNED DEFAULT NULL,
  `required_qty` DECIMAL(14,3) NOT NULL CHECK (`required_qty` > 0),
  `picked_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`picked_qty` >= 0),
  `discrepancy_notes` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Pending' CHECK (`status` IN ('Pending','In Progress','Completed','Discrepancy','Cancelled')),
  `assigned_to` BIGINT UNSIGNED DEFAULT NULL,
  `picked_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`picking_task_id`),
  UNIQUE KEY `uq_pick_ref` (`task_ref`),
  KEY `idx_pick_order` (`order_id`),
  CONSTRAINT `fk_pick_order` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pick_item` FOREIGN KEY (`order_item_id`) REFERENCES `customer_order_items` (`order_item_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pick_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_pick_location` FOREIGN KEY (`source_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_pick_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`batch_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pick_user` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `packing_records` (
  `packing_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `packing_ref` VARCHAR(40) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `packing_location_id` BIGINT UNSIGNED NOT NULL,
  `package_count` INT UNSIGNED NOT NULL DEFAULT 1,
  `total_weight_kg` DECIMAL(10,3) DEFAULT NULL,
  `package_details` VARCHAR(255) DEFAULT NULL,
  `packed_by` BIGINT UNSIGNED NOT NULL,
  `packed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`packing_id`),
  UNIQUE KEY `uq_pack_ref` (`packing_ref`),
  KEY `idx_pack_order` (`order_id`),
  CONSTRAINT `fk_pack_order` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`),
  CONSTRAINT `fk_pack_location` FOREIGN KEY (`packing_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_pack_user` FOREIGN KEY (`packed_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dispatches` (
  `dispatch_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dispatch_ref` VARCHAR(40) NOT NULL,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `dispatch_location_id` BIGINT UNSIGNED NOT NULL,
  `carrier_name` VARCHAR(120) NOT NULL,
  `vehicle_number` VARCHAR(60) DEFAULT NULL,
  `driver_name` VARCHAR(120) DEFAULT NULL,
  `waybill_number` VARCHAR(80) DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Pending' CHECK (`status` IN ('Pending','Dispatched','Delivered','Cancelled')),
  `dispatched_by` BIGINT UNSIGNED NOT NULL,
  `dispatched_at` DATETIME DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dispatch_id`),
  UNIQUE KEY `uq_dispatch_ref` (`dispatch_ref`),
  KEY `idx_dispatch_order` (`order_id`),
  CONSTRAINT `fk_disp_order` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`),
  CONSTRAINT `fk_disp_location` FOREIGN KEY (`dispatch_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_disp_user` FOREIGN KEY (`dispatched_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `returns` (
  `return_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `return_ref` VARCHAR(40) NOT NULL,
  `order_id` BIGINT UNSIGNED DEFAULT NULL,
  `customer_id` BIGINT UNSIGNED DEFAULT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(14,3) NOT NULL CHECK (`quantity` > 0),
  `return_reason` VARCHAR(255) NOT NULL,
  `product_condition` VARCHAR(40) NOT NULL DEFAULT 'Uninspected'
    CHECK (`product_condition` IN ('Uninspected','Good','Damaged','Defective','Expired')),
  `status` VARCHAR(30) NOT NULL DEFAULT 'Quarantined'
    CHECK (`status` IN ('Quarantined','Inspected','Released to Stock','Marked Damaged','Disposed')),
  `received_by` BIGINT UNSIGNED NOT NULL,
  `inspected_by` BIGINT UNSIGNED DEFAULT NULL,
  `approved_by` BIGINT UNSIGNED DEFAULT NULL,
  `inspection_notes` TEXT DEFAULT NULL,
  `returned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`return_id`),
  UNIQUE KEY `uq_return_ref` (`return_ref`),
  KEY `idx_ret_product` (`product_id`),
  KEY `idx_ret_status` (`status`),
  CONSTRAINT `fk_ret_order` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ret_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ret_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_ret_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_ret_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_ret_inspected_by` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_ret_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quarantine_records` (
  `quarantine_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quarantine_ref` VARCHAR(40) NOT NULL,
  `source_type` VARCHAR(30) NOT NULL CHECK (`source_type` IN ('Inspection','Return','Manual Hold')),
  `source_id` BIGINT UNSIGNED DEFAULT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `location_id` BIGINT UNSIGNED NOT NULL,
  `quantity` DECIMAL(14,3) NOT NULL CHECK (`quantity` > 0),
  `disposition` VARCHAR(30) NOT NULL DEFAULT 'Hold'
    CHECK (`disposition` IN ('Hold','Released','Damaged','Disposed')),
  `reason` VARCHAR(255) NOT NULL,
  `recorded_by` BIGINT UNSIGNED NOT NULL,
  `released_by` BIGINT UNSIGNED DEFAULT NULL,
  `destination_location_id` BIGINT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`quarantine_id`),
  UNIQUE KEY `uq_quarantine_ref` (`quarantine_ref`),
  KEY `idx_qr_product` (`product_id`),
  KEY `idx_qr_disp` (`disposition`),
  CONSTRAINT `fk_qr_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_qr_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_qr_dest` FOREIGN KEY (`destination_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_qr_recorded_by` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_qr_released_by` FOREIGN KEY (`released_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. MANUFACTURING, BOMs & MATERIAL REQUIREMENTS PLANNING (MRP)
-- -----------------------------------------------------------------------------

CREATE TABLE `bills_of_materials` (
  `bom_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bom_code` VARCHAR(40) NOT NULL,
  `finished_product_id` BIGINT UNSIGNED NOT NULL,
  `version` VARCHAR(20) NOT NULL DEFAULT '1.0',
  `status` VARCHAR(20) NOT NULL DEFAULT 'Active' CHECK (`status` IN ('Draft','Active','Archived')),
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bom_id`),
  UNIQUE KEY `uq_bom_code` (`bom_code`),
  UNIQUE KEY `uq_bom_product_ver` (`finished_product_id`, `version`),
  CONSTRAINT `fk_bom_product` FOREIGN KEY (`finished_product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_bom_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bom_items` (
  `bom_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bom_id` BIGINT UNSIGNED NOT NULL,
  `component_product_id` BIGINT UNSIGNED NOT NULL,
  `required_qty` DECIMAL(14,3) NOT NULL CHECK (`required_qty` > 0),
  `uom_id` BIGINT UNSIGNED NOT NULL,
  `scrap_factor_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`bom_item_id`),
  UNIQUE KEY `uq_bom_component` (`bom_id`, `component_product_id`),
  CONSTRAINT `fk_bi_bom` FOREIGN KEY (`bom_id`) REFERENCES `bills_of_materials` (`bom_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bi_component` FOREIGN KEY (`component_product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_bi_uom` FOREIGN KEY (`uom_id`) REFERENCES `units_of_measurement` (`uom_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `production_orders` (
  `production_order_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `finished_product_id` BIGINT UNSIGNED NOT NULL,
  `bom_id` BIGINT UNSIGNED NOT NULL,
  `planned_qty` DECIMAL(14,3) NOT NULL CHECK (`planned_qty` > 0),
  `completed_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`completed_qty` >= 0),
  `rejected_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`rejected_qty` >= 0),
  `start_date` DATE NOT NULL,
  `target_completion_date` DATE NOT NULL,
  `actual_completion_date` DATE DEFAULT NULL,
  `priority` VARCHAR(20) NOT NULL DEFAULT 'Normal' CHECK (`priority` IN ('Low','Normal','High','Urgent')),
  `status` VARCHAR(30) NOT NULL DEFAULT 'Planned'
    CHECK (`status` IN ('Planned','Materials Issued','In Progress','Completed','Cancelled')),
  `notes` TEXT DEFAULT NULL,
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`production_order_id`),
  UNIQUE KEY `uq_prod_order_num` (`order_number`),
  KEY `idx_prod_status` (`status`),
  CONSTRAINT `fk_prod_product` FOREIGN KEY (`finished_product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_prod_bom` FOREIGN KEY (`bom_id`) REFERENCES `bills_of_materials` (`bom_id`),
  CONSTRAINT `fk_prod_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `production_materials` (
  `production_material_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `production_order_id` BIGINT UNSIGNED NOT NULL,
  `component_product_id` BIGINT UNSIGNED NOT NULL,
  `source_location_id` BIGINT UNSIGNED DEFAULT NULL,
  `planned_qty` DECIMAL(14,3) NOT NULL CHECK (`planned_qty` > 0),
  `issued_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`issued_qty` >= 0),
  `consumed_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`consumed_qty` >= 0),
  `wastage_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`wastage_qty` >= 0),
  `issued_by` BIGINT UNSIGNED DEFAULT NULL,
  `issued_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`production_material_id`),
  UNIQUE KEY `uq_pm_order_comp` (`production_order_id`, `component_product_id`),
  CONSTRAINT `fk_pm_order` FOREIGN KEY (`production_order_id`) REFERENCES `production_orders` (`production_order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pm_component` FOREIGN KEY (`component_product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_pm_location` FOREIGN KEY (`source_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_pm_user` FOREIGN KEY (`issued_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `production_outputs` (
  `output_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `output_ref` VARCHAR(40) NOT NULL,
  `production_order_id` BIGINT UNSIGNED NOT NULL,
  `finished_product_id` BIGINT UNSIGNED NOT NULL,
  `destination_location_id` BIGINT UNSIGNED NOT NULL,
  `accepted_qty` DECIMAL(14,3) NOT NULL CHECK (`accepted_qty` >= 0),
  `rejected_qty` DECIMAL(14,3) NOT NULL DEFAULT 0.000 CHECK (`rejected_qty` >= 0),
  `batch_number` VARCHAR(60) DEFAULT NULL,
  `recorded_by` BIGINT UNSIGNED NOT NULL,
  `completed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` TEXT DEFAULT NULL,
  PRIMARY KEY (`output_id`),
  UNIQUE KEY `uq_po_out_ref` (`output_ref`),
  KEY `idx_po_out_order` (`production_order_id`),
  CONSTRAINT `fk_pout_order` FOREIGN KEY (`production_order_id`) REFERENCES `production_orders` (`production_order_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pout_product` FOREIGN KEY (`finished_product_id`) REFERENCES `products` (`product_id`),
  CONSTRAINT `fk_pout_location` FOREIGN KEY (`destination_location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_pout_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. NOTIFICATIONS & AUDIT LOGGING
-- -----------------------------------------------------------------------------

CREATE TABLE `notifications` (
  `notification_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `alert_type` VARCHAR(40) NOT NULL
    CHECK (`alert_type` IN (
      'Low Stock','Out of Stock','Near Capacity','Over Capacity',
      'Pending Inspection','Overdue Inspection','Quarantined Inventory',
      'Production Shortage','Delayed PO','Pending Dispatch','System'
    )),
  `severity` VARCHAR(20) NOT NULL DEFAULT 'warning' CHECK (`severity` IN ('info','warning','danger','success')),
  `title` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `entity_type` VARCHAR(40) DEFAULT NULL,
  `entity_id` BIGINT UNSIGNED DEFAULT NULL,
  `is_acknowledged` TINYINT(1) NOT NULL DEFAULT 0,
  `acknowledged_by` BIGINT UNSIGNED DEFAULT NULL,
  `acknowledged_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notif_ack` (`is_acknowledged`, `created_at`),
  KEY `idx_notif_type` (`alert_type`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `audit_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `module_name` VARCHAR(60) NOT NULL,
  `entity_type` VARCHAR(60) DEFAULT NULL,
  `entity_id` BIGINT UNSIGNED DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`audit_id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_module` (`module_name`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
