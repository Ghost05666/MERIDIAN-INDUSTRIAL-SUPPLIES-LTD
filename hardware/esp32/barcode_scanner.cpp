/**
 * Meridian SIWMS - Barcode Scanner Driver Implementation
 *
 * Layer: Embedded Hardware (C++ / Arduino ESP32)
 *
 * Purpose:
 * Implements serial/UART communication and payload parsing for warehouse
 * barcode scanning hardware.
 *
 * Expected functionality:
 * - Read raw bytes from the barcode scanner module
 * - Normalise and trim scanned SKU barcodes and WH1 location codes
 * - Signal scan-ready status and handle scanner read timeouts/errors
 */
