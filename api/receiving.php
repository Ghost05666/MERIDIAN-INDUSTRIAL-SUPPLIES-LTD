<?php
/**
 * Meridian SIWMS - Receiving & Inspection API Endpoint
 *
 * Layer: Backend API (PHP)
 *
 * Purpose:
 * Handles JSON API requests for inbound purchase orders, receiving (Z01), and inspection (Z02).
 *
 * Expected functionality:
 * - Fetch and update purchase order intake status
 * - Record goods receipt into zone Z01 and inspection decisions in zone Z02
 * - Trigger atomic stock additions and transaction ledger entries upon receipt/approval
 */
