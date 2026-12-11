/**
 * Meridian SIWMS - Barcode Scanner Driver Header
 *
 * Layer: Embedded Hardware (C++ / ESP32)
 *
 * Purpose:
 * Declares the interface for reading and parsing data from connected barcode
 * and QR scanning hardware.
 *
 * Expected functionality:
 * - Initialise scanner serial/UART communication
 * - Poll and buffer incoming product barcode and WH1 location QR payloads
 * - Validate scan framing and expose parsed scan events to main.cpp
 */
