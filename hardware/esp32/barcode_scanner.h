/**
 * Meridian SIWMS - Barcode Scanner Driver Header
 *
 * Layer: Embedded Hardware (C++ / Arduino ESP32)
 *
 * Purpose:
 * Declares the interface for reading and parsing data from connected barcode
 * and QR scanning hardware using Arduino serial interfaces.
 *
 * Expected functionality:
 * - Initialise scanner HardwareSerial/UART communication
 * - Poll and buffer incoming product barcode and WH1 location QR payloads
 * - Validate scan framing and expose parsed scan events to esp32.ino
 */
