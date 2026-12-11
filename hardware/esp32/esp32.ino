/**
 * Meridian SIWMS - ESP32 Arduino Firmware Sketch
 *
 * Layer: Embedded Hardware (C++ / Arduino ESP32)
 *
 * Purpose:
 * Primary Arduino sketch entry point (setup and loop) for the ESP32
 * microcontroller node in warehouse WH1.
 *
 * Expected functionality:
 * - Initialise serial monitor, status indicators, Wi-Fi, and barcode scanner in setup()
 * - Continuously poll barcode/QR scan events in loop()
 * - Dispatch scanned product and WH1 location payloads to api/hardware.php via api_client
 * - Provide operator feedback (LED/buzzer/serial) based on backend acknowledgements
 */
