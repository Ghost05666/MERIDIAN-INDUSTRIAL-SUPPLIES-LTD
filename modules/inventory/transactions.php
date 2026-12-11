<?php
/**
 * Meridian SIWMS - Inventory Transactions Ledger
 *
 * Module: Inventory Management
 *
 * Purpose:
 * Displays the immutable audit trail of all stock movements in warehouse WH1.
 *
 * Expected functionality:
 * - List transaction records (product ID, quantity, source/destination locations,
 *   stock status, transaction type, responsible user, timestamp, reference document)
 * - Filter and search historical stock movements for traceability
 * - Enforce read-only audit presentation matching atomic balance updates
 */
