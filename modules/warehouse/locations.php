<?php
/**
 * Meridian SIWMS - Warehouse Locations Registry
 *
 * Module: Warehouse Management (WH1)
 *
 * Purpose:
 * Manages the hierarchical storage locations within warehouse WH1.
 *
 * Expected functionality:
 * - Maintain the hierarchy: Warehouse (WH1) -> Zone -> Aisle -> Rack -> Shelf -> Bin
 * - Register and validate unique location codes (WH1-Z{ZZ}-A{AA}-R{RR}-S{SS}-B{BB})
 * - Track bin capacity, occupancy status, and zone assignments (Z01-Z10)
 */
