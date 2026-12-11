<?php
/**
 * Meridian SIWMS - Inventory Business Service
 *
 * Layer: Business Logic & Data Access (PHP)
 *
 * Purpose:
 * Encapsulates core inventory rules, stock balance queries, and product operations.
 *
 * Expected functionality:
 * - Manage product CRUD and barcode lookup operations
 * - Enforce non-negative stock balance constraints across all WH1 locations
 * - Coordinate with TransactionService so stock balances never change without a ledger record
 */
