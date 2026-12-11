<?php
/**
 * Meridian SIWMS - Hardware Integration API Endpoint
 *
 * Layer: Backend API (PHP / Hardware Gateway)
 *
 * Purpose:
 * Provides a dedicated API boundary for ESP32 devices and barcode scanners,
 * isolated from web dashboard presentation logic.
 *
 * Expected functionality:
 * - Authenticate and register incoming requests from ESP32 hardware nodes
 * - Receive scanned product barcodes and WH1 location QR payloads
 * - Delegate hardware scan processing to HardwareService and return device status responses
 */
