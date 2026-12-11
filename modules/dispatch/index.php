<?php
/**
 * Meridian SIWMS - Outbound Dispatch Module
 *
 * Module: Dispatch (Zone Z09)
 *
 * Purpose:
 * Manages outbound shipments, carrier handoff, and dispatch confirmation in zone Z09.
 *
 * Expected functionality:
 * - Track packed orders staged in Dispatch zone Z09
 * - Confirm outbound dispatch and deduct stock balances atomically with ledger entries
 * - Record dispatch reference documents, timestamps, and responsible users
 */
