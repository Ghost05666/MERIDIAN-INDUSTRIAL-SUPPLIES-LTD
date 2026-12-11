<?php
/**
 * Meridian SIWMS - Warehouse Location Service
 *
 * Layer: Business Logic & Data Access (PHP)
 *
 * Purpose:
 * Enforces warehouse WH1 structure, approved zones, and hierarchical location rules.
 *
 * Expected functionality:
 * - Enforce single warehouse WH1 and approved zones Z01 through Z10
 * - Validate hierarchical location paths (Warehouse -> Zone -> Aisle -> Rack -> Shelf -> Bin)
 * - Parse, format, and validate WH1-Z{ZZ}-A{AA}-R{RR}-S{SS}-B{BB} codes and bin capacities
 */
