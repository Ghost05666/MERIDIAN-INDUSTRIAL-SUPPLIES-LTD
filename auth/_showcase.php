<?php
/**
 * Meridian SIWMS - Shared Auth Showcase Panel (design.md)
 * Uses strictly approved descriptive warehouse zone names and ZONE-AISLE-RACK-SHELF-BIN coding.
 */
?>
<aside class="auth-showcase-panel" aria-label="Meridian SIWMS capabilities">
    <canvas class="auth-cubes-bg" id="auth-cubes-canvas" aria-hidden="true"></canvas>

    <div class="auth-carousel" data-auth-carousel>
        <section class="auth-slide auth-slide--hero is-active" data-slide="0" aria-hidden="false">
            <h2 class="showcase-hero-heading">
                Control
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.15s">
                        <span class="showcase-pill-icon" style="background-color: #18181b; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" /><path d="m3.3 7 8.7 5 8.7-5" /><path d="M12 22V12" /></svg>
                        </span>
                        Inventory
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.24s">
                        <span class="showcase-pill-icon" style="background-color: #0284c7; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12" /><path d="m8 11 4 4 4-4" /><path d="M8 5H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-4" /></svg>
                        </span>
                        Receiving
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.33s">
                        <span class="showcase-pill-icon" style="background-color: #d97706; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" /><path d="m9 12 2 2 4-4" /></svg>
                        </span>
                        Quality Control
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.42s">
                        <span class="showcase-pill-icon" style="background-color: #484ae0; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="7" x="3" y="3" rx="1" /><rect width="7" height="7" x="14" y="3" rx="1" /><rect width="7" height="7" x="14" y="14" rx="1" /><rect width="7" height="7" x="3" y="14" rx="1" /></svg>
                        </span>
                        2D &amp; 3D Maps
                    </span>,
                </span>
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.51s">
                        <span class="showcase-pill-icon" style="background-color: #7c3aed; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 20a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8l-7 5V8l-7 5V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" /></svg>
                        </span>
                        Production MRP
                    </span>
                </span>
                and
                <span class="showcase-pill-wrap">
                    <span class="showcase-pill" style="--pill-delay: 0.60s">
                        <span class="showcase-pill-icon" style="background-color: #16a34a; color: #ffffff;" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17h4V5H2v12h3" /><path d="M20 17h2v-3.34a4 4 0 0 0-1.17-2.83L19 9h-5" /><circle cx="7.5" cy="17.5" r="2.5" /><circle cx="17.5" cy="17.5" r="2.5" /></svg>
                        </span>
                        Dispatch
                    </span>
                </span>
                in one ledger.
            </h2>

            <p class="showcase-hero-body" style="--fade-delay: 0.70s">
                Integrated enterprise warehouse, procurement, manufacturing, and distribution operations for Meridian Industrial Supplies Ltd. in Lagos, Nigeria.
            </p>

            <p class="showcase-hero-note" style="--fade-delay: 0.85s">
                10 Operational Zones &middot; Atomic MySQL Transactions &middot; Live QR &amp; 3D Visualisation
            </p>
        </section>

        <section class="auth-slide" data-slide="1" aria-hidden="true">
            <h2 class="auth-showcase-title">Structured Location Addressing.</h2>
            <p class="auth-showcase-subtitle">
                Every bin maps clearly across our ten descriptive operational zones with QR verification.
            </p>

            <div class="blueprint-spec">
                <div class="blueprint-eyebrow">Location Code Convention (ZONE-AISLE-RACK-SHELF-BIN)</div>
                <div class="blueprint-code">RAW-A01-R02-S03-B04</div>
                <div class="blueprint-segments">
                    <div class="blueprint-segment">
                        <span>Zone</span>
                        <strong>RAW</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Aisle</span>
                        <strong>A01</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Rack</span>
                        <strong>R02</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Shelf</span>
                        <strong>S03</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Bin</span>
                        <strong>B04</strong>
                    </div>
                    <div class="blueprint-segment">
                        <span>Zone Name</span>
                        <strong>Raw Materials</strong>
                    </div>
                </div>
            </div>
        </section>

        <section class="auth-slide" data-slide="2" aria-hidden="true">
            <h2 class="auth-showcase-title">End-to-End Traceability.</h2>
            <p class="auth-showcase-subtitle">
                Every receipt, inspection, put-away, production issue, and dispatch writes an immutable ledger record.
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
                            <td><strong>Goods Receipt</strong></td>
                            <td class="ledger-route">Supplier &rarr; REC-DOCK01</td>
                            <td class="ledger-delta">+120</td>
                        </tr>
                        <tr>
                            <td><strong>Put-away</strong></td>
                            <td class="ledger-route">QC-BENCH01 &rarr; RAW-A01-R01-S02-B02</td>
                            <td class="ledger-delta">+66</td>
                        </tr>
                        <tr>
                            <td><strong>Dispatch</strong></td>
                            <td class="ledger-route">DISP-DOCK01 &rarr; Customer</td>
                            <td class="ledger-delta">-10</td>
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
