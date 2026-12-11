<?php
/**
 * Meridian SIWMS - Stock Transfers Management
 *
 * Module: Warehouse Management (WH1)
 *
 * Purpose:
 * Executes controlled bin-to-bin and inter-zone stock movements within WH1.
 *
 * Expected functionality:
 * - Initiate transfers between validated source and destination location codes
 * - Verify sufficient non-negative source stock before permitting transfer
 * - Trigger atomic stock balance adjustments and transaction ledger entries
 */
