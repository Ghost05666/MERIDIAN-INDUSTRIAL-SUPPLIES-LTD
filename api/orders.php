<?php
/**
 * Meridian SIWMS - Order Fulfilment API Endpoint
 *
 * Layer: Backend API (PHP)
 *
 * Purpose:
 * Handles JSON API requests for picking (Z07), packing (Z08), and dispatch (Z09) workflows.
 *
 * Expected functionality:
 * - Retrieve pick lists, packing manifests, and dispatch-ready orders
 * - Confirm picked, packed, and dispatched quantities with barcode verification
 * - Record atomic stock movements across Z07, Z08, Z09, and outbound dispatch
 */
