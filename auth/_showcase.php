<?php
/**
 * Meridian SIWMS - Auth Showcase Partial
 *
 * Layer: Presentation / Authentication Partial
 *
 * Purpose:
 * Renders the shared right-hand visual showcase panel used across authentication pages.
 *
 * Expected functionality:
 * - Display a 3-slide interactive carousel over the isometric BackgroundCubesGrid canvas
 * - Slide 1: Editorial Meridian SIWMS hero with inline module & hardware icon pills
 * - Slide 2: Warehouse WH1 6-tier location code specification (WH1-Z03-A02-R04-S02-B05)
 * - Slide 3: Atomic stock movement & ledger traceability summary
 * - Provide accessible pagination dot controls synced with auth.js
 */
?>
<aside class="auth-showcase-panel" aria-label="Meridian SIWMS capabilities">
    <canvas class="auth-cubes-bg" id="auth-cubes-canvas" aria-hidden="true"></canvas>

    <div class="auth-carousel" data-auth-carousel>
        <!-- Slide 1: Aceternity-style Inline Pill Hero for Meridian SIWMS -->
        <section class="auth-slide auth-slide--hero is-active" data-slide="0" aria-hidden="false">
            <h2 class="showcase-hero-heading">
                Track
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.15s">
                        <span class="showcase-pill-icon" style="background-color: #18181b; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                <path d="m3.3 7 8.7 5 8.7-5" />
                                <path d="M12 22V12" />
                            </svg>
                        </span>
                        Inventory
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.24s">
                        <span class="showcase-pill-icon" style="background-color: #0284c7; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3v12" />
                                <path d="m8 11 4 4 4-4" />
                                <path d="M8 5H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4" />
                            </svg>
                        </span>
                        Receiving
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.33s">
                        <span class="showcase-pill-icon" style="background-color: #16a34a; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="7" height="7" x="3" y="3" rx="1" />
                                <rect width="7" height="7" x="14" y="3" rx="1" />
                                <rect width="7" height="7" x="14" y="14" rx="1" />
                                <rect width="7" height="7" x="3" y="14" rx="1" />
                            </svg>
                        </span>
                        WH1 Zones
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.42s">
                        <span class="showcase-pill-icon" style="background-color: #ffffff; color: #111111;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 7V5a2 2 0 0 1 2-2h2" />
                                <path d="M17 3h2a2 2 0 0 1 2 2v2" />
                                <path d="M21 17v2a2 2 0 0 1-2 2h-2" />
                                <path d="M7 21H5a2 2 0 0 1-2-2v-2" />
                                <path d="M7 8v8M11 8v8M15 8v8M18 8v8" />
                            </svg>
                        </span>
                        Barcode Scans
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.51s">
                        <span class="showcase-pill-icon" style="background-color: #ea580c; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="12" height="12" x="6" y="6" rx="2" />
                                <path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4" />
                            </svg>
                        </span>
                        ESP32
                    </span>
                </span>
                and
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.60s">
                        <span class="showcase-pill-icon" style="background-color: #fcd34d; color: #241a00;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10 17h4V5H2v12h3" />
                                <path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5" />
                                <circle cx="7.5" cy="17.5" r="2.5" />
                                <circle cx="17.5" cy="17.5" r="2.5" />
                            </svg>
                        </span>
                        Dispatch
                    </span>
                </span>
                at once.
            </h2>

            <p class="showcase-hero-body" style="--fade-delay: 0.70s">
                Meridian SIWMS is smart warehouse management for Meridian Industrial Supplies Ltd.
                Centralise stock balances, enforce atomic movement records, and monitor every bin across Warehouse WH1.
            </p>

            <p class="showcase-hero-note" style="--fade-delay: 0.85s">
                Warehouse WH1 &middot; Zones Z01&ndash;Z10 &middot; Integrated Barcode &amp; ESP32 Hardware
            </p>
        </section>

        <!-- Slide 2: Flat WH1 Location Blueprint -->
        <section class="auth-slide" data-slide="1" aria-hidden="true">
            <h2 class="auth-showcase-title">Warehouse WH1 Precision.</h2>
            <p class="auth-showcase-subtitle">
                Every bin follows a strict 6-tier hierarchy across ten approved operational zones.
            </p>

            <div class="blueprint-spec">
                <div class="blueprint-eyebrow">Location Code Specification</div>
                <div class="blueprint-code">WH1-Z03-A02-R04-S02-B05</div>
                <div class="blueprint-segments">
                    <div class="blueprint-segment">
                        <span>Warehouse</span>
                        <strong>WH1</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Zone</span>
                        <strong>Z03</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Aisle</span>
                        <strong>A02</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Rack</span>
                        <strong>R04</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Shelf</span>
                        <strong>S02</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Bin</span>
                        <strong>B05</strong>
                    </div>
                </div>
            </div>
        </section>

        <!-- Slide 3: Hairline-Ruled Atomic Ledger -->
        <section class="auth-slide" data-slide="2" aria-hidden="true">
            <h2 class="auth-showcase-title">Atomic Stock Traceability.</h2>
            <p class="auth-showcase-subtitle">
                Every movement updates stock balances and ledger records together with zero negative stock.
            </p>

            <div class="ledger-spec">
                <table class="ledger-table">
                    <thead>
                        <tr>
                            <th>Operation</th>
                            <th>Route</th>
                            <th>Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Intake</strong></td>
                            <td class="ledger-route">Z01 &rarr; Z02</td>
                            <td class="ledger-delta">+120</td>
                        </tr>
                        <tr>
                            <td><strong>Putaway</strong></td>
                            <td class="ledger-route">Z02 &rarr; Z04-A01-R02-S01-B03</td>
                            <td class="ledger-delta">+120</td>
                        </tr>
                        <tr>
                            <td><strong>ESP32 Scan</strong></td>
                            <td class="ledger-route">WH1-Z07-A01-R01-S02-B01</td>
                            <td class="ledger-delta">OK</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="auth-carousel-dots" role="tablist" aria-label="Showcase slides">
        <button type="button" class="auth-dot is-active" role="tab" aria-selected="true" aria-label="Meridian SIWMS overview slide" data-slide-target="0"></button>
        <button type="button" class="auth-dot" role="tab" aria-selected="false" aria-label="Location hierarchy slide" data-slide-target="1"></button>
        <button type="button" class="auth-dot" role="tab" aria-selected="false" aria-label="Atomic traceability slide" data-slide-target="2"></button>
    </div>
</aside>
