<?php
/**
 * Meridian SIWMS - Warehouse API Endpoint
 *
 * Layer: Backend API (PHP)
 *
 * Purpose:
 * Exposes JSON endpoints for warehouse WH1 zones, locations, transfers, and floor-plan data.
 *
 * Expected functionality:
 * - Query location hierarchy (WH1 -> Zone -> Aisle -> Rack -> Shelf -> Bin)
 * - Validate WH1-Z{ZZ}-A{AA}-R{RR}-S{SS}-B{BB} location codes and zone capacity
 * - Execute inter-zone and bin-to-bin stock transfers atomically
 */
