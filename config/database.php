<?php
/**
 * Meridian SIWMS - Database Configuration
 *
 * Layer: Configuration / Data Access
 *
 * Purpose:
 * Manages database connection settings and provides a shared database handle
 * for server-side PHP operations.
 *
 * Expected functionality:
 * - Define MySQL connection parameters (host, port, database name, charset)
 * - Initialise and expose a shared PDO/MySQL connection instance
 * - Enforce strict error handling and transaction support for atomic updates
 */
