<?php
/**
 * Meridian SIWMS - Hardware Integration Service
 *
 * Layer: Business Logic & Data Access (PHP)
 *
 * Purpose:
 * Processes barcode scanner and ESP32 hardware events on the server side.
 *
 * Expected functionality:
 * - Resolve scanned barcode/QR payloads to registered products or WH1 bin locations
 * - Validate device identity, scan context, and operational workflow state
 * - Trigger InventoryService/TransactionService updates and return concise device acknowledgements
 */
