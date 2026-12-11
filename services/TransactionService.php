<?php
/**
 * Meridian SIWMS - Stock Transaction Ledger Service
 *
 * Layer: Business Logic & Data Access (PHP)
 *
 * Purpose:
 * Enforces atomic stock movements and immutable transaction logging for inventory traceability.
 *
 * Expected functionality:
 * - Wrap stock balance updates and transaction ledger inserts inside a single database transaction
 * - Record required traceability fields: product ID, quantity, source location,
 *   destination location, stock status, transaction type, user responsible, timestamp, and reference document
 * - Reject any movement that would cause a negative stock balance
 */
