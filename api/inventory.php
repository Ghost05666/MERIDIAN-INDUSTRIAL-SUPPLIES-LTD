<?php
/**
 * Meridian SIWMS - Inventory API Endpoint
 *
 * Layer: Backend API (PHP)
 *
 * Purpose:
 * Exposes JSON endpoints for product catalogue, stock balance, and transaction queries.
 *
 * Expected functionality:
 * - Retrieve products, stock levels, and low-stock alerts for frontend views
 * - Route stock adjustment and movement requests through InventoryService and TransactionService
 * - Enforce authentication, input validation, and atomic inventory integrity rules
 */
