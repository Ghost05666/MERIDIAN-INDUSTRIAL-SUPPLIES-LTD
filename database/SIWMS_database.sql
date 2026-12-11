-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 11, 2026 at 05:10 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `SIWMS_database`
--
CREATE DATABASE IF NOT EXISTS `SIWMS_database` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `SIWMS_database`;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `audit_id` bigint(20) NOT NULL,
  `user_id` bigint(20) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_name` varchar(80) NOT NULL,
  `entity_id` bigint(20) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `occurred_at_utc` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_orders`
--

CREATE TABLE `customer_orders` (
  `order_id` bigint(20) NOT NULL,
  `order_number` varchar(40) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `order_status` varchar(30) NOT NULL DEFAULT 'Open' CHECK (`order_status` in ('Draft','Open','Picking','Packed','Dispatched','Cancelled')),
  `created_at_utc` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_orders`
--

INSERT INTO `customer_orders` (`order_id`, `order_number`, `customer_name`, `order_status`, `created_at_utc`) VALUES
(1, 'SO-2026-001', 'Sample Customer', 'Open', '2026-12-11 12:05:45');

-- --------------------------------------------------------

--
-- Table structure for table `customer_order_lines`
--

CREATE TABLE `customer_order_lines` (
  `order_line_id` bigint(20) NOT NULL,
  `order_id` bigint(20) NOT NULL,
  `product_id` bigint(20) NOT NULL,
  `ordered_qty` decimal(14,3) NOT NULL CHECK (`ordered_qty` > 0),
  `picked_qty` decimal(14,3) NOT NULL DEFAULT 0.000 CHECK (`picked_qty` >= 0 and `picked_qty` <= `ordered_qty`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_order_lines`
--

INSERT INTO `customer_order_lines` (`order_line_id`, `order_id`, `product_id`, `ordered_qty`, `picked_qty`) VALUES
(1, 1, 2, 5.000, 0.000),
(2, 1, 3, 10.000, 0.000);

-- --------------------------------------------------------

--
-- Table structure for table `inspections`
--

CREATE TABLE `inspections` (
  `inspection_id` bigint(20) NOT NULL,
  `receipt_line_id` bigint(20) NOT NULL,
  `inspected_by` bigint(20) NOT NULL,
  `inspected_qty` decimal(14,3) NOT NULL CHECK (`inspected_qty` > 0),
  `inspected_at_utc` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inspection_outcomes`
--

CREATE TABLE `inspection_outcomes` (
  `outcome_id` bigint(20) NOT NULL,
  `inspection_id` bigint(20) NOT NULL,
  `outcome_type` varchar(20) NOT NULL CHECK (`outcome_type` in ('Accepted','Rejected','Quarantined')),
  `quantity` decimal(14,3) NOT NULL CHECK (`quantity` > 0),
  `reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_balances`
--

CREATE TABLE `inventory_balances` (
  `balance_id` bigint(20) NOT NULL,
  `product_id` bigint(20) NOT NULL,
  `location_id` bigint(20) NOT NULL,
  `stock_status` varchar(40) NOT NULL CHECK (`stock_status` in ('Available','Awaiting Inspection','Quarantined','Returned','Damaged','Rejected','Awaiting Disposal')),
  `quantity` decimal(14,3) NOT NULL DEFAULT 0.000 CHECK (`quantity` >= 0),
  `updated_at_utc` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_balances`
--

INSERT INTO `inventory_balances` (`balance_id`, `product_id`, `location_id`, `stock_status`, `quantity`, `updated_at_utc`) VALUES
(1, 1, 1, 'Awaiting Inspection', 60.000, '2026-12-11 12:05:45'),
(2, 2, 1, 'Awaiting Inspection', 50.000, '2026-12-11 12:05:45'),
(3, 1, 3, 'Available', 25.000, '2026-12-11 12:05:45'),
(4, 2, 4, 'Available', 12.000, '2026-12-11 12:05:45'),
(5, 3, 10, 'Quarantined', 3.000, '2026-12-11 12:05:45');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_transactions`
--

CREATE TABLE `inventory_transactions` (
  `transaction_id` bigint(20) NOT NULL,
  `transaction_type` varchar(30) NOT NULL CHECK (`transaction_type` in ('Receipt','Put-away','Transfer','Pick','Dispatch','Return','Adjustment')),
  `product_id` bigint(20) NOT NULL,
  `quantity` decimal(14,3) NOT NULL CHECK (`quantity` > 0),
  `source_location_id` bigint(20) DEFAULT NULL,
  `destination_location_id` bigint(20) DEFAULT NULL,
  `performed_by` bigint(20) NOT NULL,
  `occurred_at_utc` datetime NOT NULL DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` bigint(20) NOT NULL,
  `zone_id` bigint(20) NOT NULL,
  `location_code` varchar(40) NOT NULL,
  `location_type` varchar(20) NOT NULL CHECK (`location_type` in ('Staging','Inspection','Storage','Picking','Packing','Dispatch','Quarantine')),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `capacity_qty` decimal(14,3) DEFAULT NULL,
  `capacity_uom` varchar(20) DEFAULT NULL,
  `max_weight` decimal(14,3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `zone_id`, `location_code`, `location_type`, `is_active`, `capacity_qty`, `capacity_uom`, `max_weight`) VALUES
(1, 1, 'WH1-Z01-REC-01', 'Staging', 1, NULL, NULL, NULL),
(2, 2, 'WH1-Z02-INS-01', 'Inspection', 1, NULL, NULL, NULL),
(3, 3, 'WH1-Z03-ST-01', 'Storage', 1, NULL, NULL, NULL),
(4, 4, 'WH1-Z04-ST-01', 'Storage', 1, NULL, NULL, NULL),
(5, 5, 'WH1-Z05-ST-01', 'Storage', 1, NULL, NULL, NULL),
(6, 6, 'WH1-Z06-SUP-01', 'Storage', 1, NULL, NULL, NULL),
(7, 7, 'WH1-Z07-PICK-01', 'Picking', 1, NULL, NULL, NULL),
(8, 8, 'WH1-Z08-PACK-01', 'Packing', 1, NULL, NULL, NULL),
(9, 9, 'WH1-Z09-DSP-01', 'Dispatch', 1, NULL, NULL, NULL),
(10, 10, 'WH1-Z10-RET-01', 'Quarantine', 1, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pick_activities`
--

CREATE TABLE `pick_activities` (
  `pick_id` bigint(20) NOT NULL,
  `order_line_id` bigint(20) NOT NULL,
  `product_id` bigint(20) NOT NULL,
  `location_id` bigint(20) NOT NULL,
  `picked_qty` decimal(14,3) NOT NULL CHECK (`picked_qty` > 0),
  `picked_by` bigint(20) NOT NULL,
  `picked_at_utc` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` bigint(20) NOT NULL,
  `sku` varchar(40) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `base_uom` varchar(20) NOT NULL,
  `reorder_level` decimal(14,3) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `sku`, `product_name`, `base_uom`, `reorder_level`, `is_active`) VALUES
(1, 'SKU-1001', 'Steel Fastener Set', 'piece', NULL, 1),
(2, 'SKU-1002', 'Bearing Component', 'piece', NULL, 1),
(3, 'SKU-1003', 'Packaging Carton', 'piece', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `po_id` bigint(20) NOT NULL,
  `po_number` varchar(40) NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `po_status` varchar(30) NOT NULL DEFAULT 'Open' CHECK (`po_status` in ('Draft','Open','Partially Received','Received','Cancelled')),
  `created_at_utc` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`po_id`, `po_number`, `supplier_name`, `po_status`, `created_at_utc`) VALUES
(1, 'PO-2026-001', 'Sample Supplier', 'Partially Received', '2026-12-11 12:05:45');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_lines`
--

CREATE TABLE `purchase_order_lines` (
  `po_line_id` bigint(20) NOT NULL,
  `po_id` bigint(20) NOT NULL,
  `product_id` bigint(20) NOT NULL,
  `ordered_qty` decimal(14,3) NOT NULL CHECK (`ordered_qty` > 0),
  `received_qty` decimal(14,3) NOT NULL DEFAULT 0.000 CHECK (`received_qty` >= 0 and `received_qty` <= `ordered_qty`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_order_lines`
--

INSERT INTO `purchase_order_lines` (`po_line_id`, `po_id`, `product_id`, `ordered_qty`, `received_qty`) VALUES
(1, 1, 1, 100.000, 60.000),
(2, 1, 2, 50.000, 50.000);

-- --------------------------------------------------------

--
-- Table structure for table `receipts`
--

CREATE TABLE `receipts` (
  `receipt_id` bigint(20) NOT NULL,
  `po_id` bigint(20) NOT NULL,
  `received_by` bigint(20) NOT NULL,
  `delivery_reference` varchar(80) DEFAULT NULL,
  `received_at_utc` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `receipts`
--

INSERT INTO `receipts` (`receipt_id`, `po_id`, `received_by`, `delivery_reference`, `received_at_utc`) VALUES
(1, 1, 2, 'DELIVERY-DEMO-001', '2026-12-11 12:05:45');

-- --------------------------------------------------------

--
-- Table structure for table `receipt_lines`
--

CREATE TABLE `receipt_lines` (
  `receipt_line_id` bigint(20) NOT NULL,
  `receipt_id` bigint(20) NOT NULL,
  `po_line_id` bigint(20) NOT NULL,
  `product_id` bigint(20) NOT NULL,
  `received_qty` decimal(14,3) NOT NULL CHECK (`received_qty` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `receipt_lines`
--

INSERT INTO `receipt_lines` (`receipt_line_id`, `receipt_id`, `po_line_id`, `product_id`, `received_qty`) VALUES
(1, 1, 1, 1, 60.000),
(2, 1, 2, 2, 50.000);

-- --------------------------------------------------------

--
-- Table structure for table `returns`
--

CREATE TABLE `returns` (
  `return_id` bigint(20) NOT NULL,
  `order_id` bigint(20) DEFAULT NULL,
  `shipment_id` bigint(20) DEFAULT NULL,
  `received_by` bigint(20) NOT NULL,
  `return_reference` varchar(80) DEFAULT NULL,
  `returned_at_utc` datetime NOT NULL DEFAULT current_timestamp(),
  `restricted_status` varchar(30) NOT NULL DEFAULT 'Quarantined' CHECK (`restricted_status` in ('Quarantined','Awaiting Inspection','Accepted','Rejected','Awaiting Disposal'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `return_lines`
--

CREATE TABLE `return_lines` (
  `return_line_id` bigint(20) NOT NULL,
  `return_id` bigint(20) NOT NULL,
  `product_id` bigint(20) NOT NULL,
  `returned_qty` decimal(14,3) NOT NULL CHECK (`returned_qty` > 0),
  `reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` bigint(20) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`) VALUES
(1, 'Administrator'),
(2, 'Receiving and QC'),
(3, 'Warehouse Operator');

-- --------------------------------------------------------

--
-- Table structure for table `shipments`
--

CREATE TABLE `shipments` (
  `shipment_id` bigint(20) NOT NULL,
  `order_id` bigint(20) NOT NULL,
  `dispatched_by` bigint(20) NOT NULL,
  `dispatch_reference` varchar(80) DEFAULT NULL,
  `dispatched_at_utc` datetime DEFAULT NULL,
  `shipment_status` varchar(30) NOT NULL DEFAULT 'Pending' CHECK (`shipment_status` in ('Pending','Dispatched','Delivered','Cancelled'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` bigint(20) NOT NULL,
  `role_id` bigint(20) NOT NULL,
  `username` varchar(80) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `password_hash` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at_utc` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `username`, `full_name`, `password_hash`, `is_active`, `created_at_utc`) VALUES
(1, 1, 'admin_demo', 'Demo Administrator', 'REPLACE_WITH_SECURE_PASSWORD_HASH', 1, '2026-12-11 12:05:45'),
(2, 2, 'qc_demo', 'Demo Receiving QC', 'REPLACE_WITH_SECURE_PASSWORD_HASH', 1, '2026-12-11 12:05:45'),
(3, 3, 'operator_demo', 'Demo Warehouse Operator', 'REPLACE_WITH_SECURE_PASSWORD_HASH', 1, '2026-12-11 12:05:45'),
(4, 1, 'ghost@meridiansupplies.com', 'Ghost User', '$2y$10$6PYbfgtO0GdNikEIFsnOFOaAH2KxQ.HZJNXEqQLtsIFiZ5bb9P/R2', 1, '2026-12-11 15:11:51');

-- --------------------------------------------------------

--
-- Table structure for table `zones`
--

CREATE TABLE `zones` (
  `zone_id` bigint(20) NOT NULL,
  `zone_code` varchar(3) NOT NULL,
  `zone_name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `zones`
--

INSERT INTO `zones` (`zone_id`, `zone_code`, `zone_name`) VALUES
(1, 'Z01', 'Receiving'),
(2, 'Z02', 'Inspection'),
(3, 'Z03', 'Raw Materials Storage'),
(4, 'Z04', 'Components Storage'),
(5, 'Z05', 'Finished Goods Storage'),
(6, 'Z06', 'Production Supply'),
(7, 'Z07', 'Picking'),
(8, 'Z08', 'Packing'),
(9, 'Z09', 'Dispatch'),
(10, 'Z10', 'Returns and Quarantine');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `fk_audit_log_user_id` (`user_id`);

--
-- Indexes for table `customer_orders`
--
ALTER TABLE `customer_orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `order_number` (`order_number`);

--
-- Indexes for table `customer_order_lines`
--
ALTER TABLE `customer_order_lines`
  ADD PRIMARY KEY (`order_line_id`),
  ADD KEY `fk_customer_order_lines_order_id` (`order_id`),
  ADD KEY `fk_customer_order_lines_product_id` (`product_id`);

--
-- Indexes for table `inspections`
--
ALTER TABLE `inspections`
  ADD PRIMARY KEY (`inspection_id`),
  ADD KEY `fk_inspections_receipt_line_id` (`receipt_line_id`),
  ADD KEY `fk_inspections_inspected_by` (`inspected_by`);

--
-- Indexes for table `inspection_outcomes`
--
ALTER TABLE `inspection_outcomes`
  ADD PRIMARY KEY (`outcome_id`),
  ADD KEY `fk_inspection_outcomes_inspection_id` (`inspection_id`);

--
-- Indexes for table `inventory_balances`
--
ALTER TABLE `inventory_balances`
  ADD PRIMARY KEY (`balance_id`),
  ADD UNIQUE KEY `product_id` (`product_id`,`location_id`,`stock_status`),
  ADD KEY `fk_inventory_balances_location_id` (`location_id`);

--
-- Indexes for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `fk_inventory_transactions_product_id` (`product_id`),
  ADD KEY `fk_inventory_transactions_source_location_id` (`source_location_id`),
  ADD KEY `fk_inventory_transactions_destination_location_id` (`destination_location_id`),
  ADD KEY `fk_inventory_transactions_performed_by` (`performed_by`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`),
  ADD UNIQUE KEY `location_code` (`location_code`),
  ADD KEY `fk_locations_zone_id` (`zone_id`);

--
-- Indexes for table `pick_activities`
--
ALTER TABLE `pick_activities`
  ADD PRIMARY KEY (`pick_id`),
  ADD KEY `fk_pick_activities_order_line_id` (`order_line_id`),
  ADD KEY `fk_pick_activities_product_id` (`product_id`),
  ADD KEY `fk_pick_activities_location_id` (`location_id`),
  ADD KEY `fk_pick_activities_picked_by` (`picked_by`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`po_id`),
  ADD UNIQUE KEY `po_number` (`po_number`);

--
-- Indexes for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  ADD PRIMARY KEY (`po_line_id`),
  ADD KEY `fk_purchase_order_lines_po_id` (`po_id`),
  ADD KEY `fk_purchase_order_lines_product_id` (`product_id`);

--
-- Indexes for table `receipts`
--
ALTER TABLE `receipts`
  ADD PRIMARY KEY (`receipt_id`),
  ADD KEY `fk_receipts_po_id` (`po_id`),
  ADD KEY `fk_receipts_received_by` (`received_by`);

--
-- Indexes for table `receipt_lines`
--
ALTER TABLE `receipt_lines`
  ADD PRIMARY KEY (`receipt_line_id`),
  ADD KEY `fk_receipt_lines_receipt_id` (`receipt_id`),
  ADD KEY `fk_receipt_lines_po_line_id` (`po_line_id`),
  ADD KEY `fk_receipt_lines_product_id` (`product_id`);

--
-- Indexes for table `returns`
--
ALTER TABLE `returns`
  ADD PRIMARY KEY (`return_id`),
  ADD UNIQUE KEY `return_reference` (`return_reference`),
  ADD KEY `fk_returns_order_id` (`order_id`),
  ADD KEY `fk_returns_shipment_id` (`shipment_id`),
  ADD KEY `fk_returns_received_by` (`received_by`);

--
-- Indexes for table `return_lines`
--
ALTER TABLE `return_lines`
  ADD PRIMARY KEY (`return_line_id`),
  ADD KEY `fk_return_lines_return_id` (`return_id`),
  ADD KEY `fk_return_lines_product_id` (`product_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`shipment_id`),
  ADD UNIQUE KEY `dispatch_reference` (`dispatch_reference`),
  ADD KEY `fk_shipments_order_id` (`order_id`),
  ADD KEY `fk_shipments_dispatched_by` (`dispatched_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `fk_users_role_id` (`role_id`);

--
-- Indexes for table `zones`
--
ALTER TABLE `zones`
  ADD PRIMARY KEY (`zone_id`),
  ADD UNIQUE KEY `zone_code` (`zone_code`),
  ADD UNIQUE KEY `zone_name` (`zone_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `audit_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_orders`
--
ALTER TABLE `customer_orders`
  MODIFY `order_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer_order_lines`
--
ALTER TABLE `customer_order_lines`
  MODIFY `order_line_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `inspections`
--
ALTER TABLE `inspections`
  MODIFY `inspection_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inspection_outcomes`
--
ALTER TABLE `inspection_outcomes`
  MODIFY `outcome_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_balances`
--
ALTER TABLE `inventory_balances`
  MODIFY `balance_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  MODIFY `transaction_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `pick_activities`
--
ALTER TABLE `pick_activities`
  MODIFY `pick_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `po_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  MODIFY `po_line_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `receipts`
--
ALTER TABLE `receipts`
  MODIFY `receipt_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `receipt_lines`
--
ALTER TABLE `receipt_lines`
  MODIFY `receipt_line_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `returns`
--
ALTER TABLE `returns`
  MODIFY `return_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `return_lines`
--
ALTER TABLE `return_lines`
  MODIFY `return_line_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `shipment_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `zones`
--
ALTER TABLE `zones`
  MODIFY `zone_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_log_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `customer_order_lines`
--
ALTER TABLE `customer_order_lines`
  ADD CONSTRAINT `fk_customer_order_lines_order_id` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_customer_order_lines_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `inspections`
--
ALTER TABLE `inspections`
  ADD CONSTRAINT `fk_inspections_inspected_by` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_inspections_receipt_line_id` FOREIGN KEY (`receipt_line_id`) REFERENCES `receipt_lines` (`receipt_line_id`);

--
-- Constraints for table `inspection_outcomes`
--
ALTER TABLE `inspection_outcomes`
  ADD CONSTRAINT `fk_inspection_outcomes_inspection_id` FOREIGN KEY (`inspection_id`) REFERENCES `inspections` (`inspection_id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_balances`
--
ALTER TABLE `inventory_balances`
  ADD CONSTRAINT `fk_inventory_balances_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `fk_inventory_balances_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD CONSTRAINT `fk_inventory_transactions_destination_location_id` FOREIGN KEY (`destination_location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `fk_inventory_transactions_performed_by` FOREIGN KEY (`performed_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_inventory_transactions_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `fk_inventory_transactions_source_location_id` FOREIGN KEY (`source_location_id`) REFERENCES `locations` (`location_id`);

--
-- Constraints for table `locations`
--
ALTER TABLE `locations`
  ADD CONSTRAINT `fk_locations_zone_id` FOREIGN KEY (`zone_id`) REFERENCES `zones` (`zone_id`);

--
-- Constraints for table `pick_activities`
--
ALTER TABLE `pick_activities`
  ADD CONSTRAINT `fk_pick_activities_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `fk_pick_activities_order_line_id` FOREIGN KEY (`order_line_id`) REFERENCES `customer_order_lines` (`order_line_id`),
  ADD CONSTRAINT `fk_pick_activities_picked_by` FOREIGN KEY (`picked_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_pick_activities_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `purchase_order_lines`
--
ALTER TABLE `purchase_order_lines`
  ADD CONSTRAINT `fk_purchase_order_lines_po_id` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`po_id`),
  ADD CONSTRAINT `fk_purchase_order_lines_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `receipts`
--
ALTER TABLE `receipts`
  ADD CONSTRAINT `fk_receipts_po_id` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`po_id`),
  ADD CONSTRAINT `fk_receipts_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `receipt_lines`
--
ALTER TABLE `receipt_lines`
  ADD CONSTRAINT `fk_receipt_lines_po_line_id` FOREIGN KEY (`po_line_id`) REFERENCES `purchase_order_lines` (`po_line_id`),
  ADD CONSTRAINT `fk_receipt_lines_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `fk_receipt_lines_receipt_id` FOREIGN KEY (`receipt_id`) REFERENCES `receipts` (`receipt_id`) ON DELETE CASCADE;

--
-- Constraints for table `returns`
--
ALTER TABLE `returns`
  ADD CONSTRAINT `fk_returns_order_id` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`),
  ADD CONSTRAINT `fk_returns_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_returns_shipment_id` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`shipment_id`);

--
-- Constraints for table `return_lines`
--
ALTER TABLE `return_lines`
  ADD CONSTRAINT `fk_return_lines_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`),
  ADD CONSTRAINT `fk_return_lines_return_id` FOREIGN KEY (`return_id`) REFERENCES `returns` (`return_id`) ON DELETE CASCADE;

--
-- Constraints for table `shipments`
--
ALTER TABLE `shipments`
  ADD CONSTRAINT `fk_shipments_dispatched_by` FOREIGN KEY (`dispatched_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_shipments_order_id` FOREIGN KEY (`order_id`) REFERENCES `customer_orders` (`order_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
