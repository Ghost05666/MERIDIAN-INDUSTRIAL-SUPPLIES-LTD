<?php
/**
 * Meridian SIWMS - Warehouse Management Hub
 * Integrates: 2D SVG Floor Plan, 3D Three.js Warehouse Model, Locations CRUD,
 * and QR Label Generator + Camera/Manual Scanner — all driven by live MySQL data.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = requirePermission('warehouse.view');
$canManage = hasPermission('warehouse.manage', $currentUser);

$pageTitle = 'Warehouse Management';
$pageSubtitle = 'Meridian Central Industrial Warehouse — 10 approved operational zones, live 2D SVG & 3D Three.js visualisations, and QR location tracking.';
$activeNav = 'warehouse';
$headerActions = '
    <button type="button" class="dash-btn" onclick="window.print()"><i data-lucide="printer" class="w-4 h-4"></i><span>Print QR Labels</span></button>'
    . ($canManage ? '<button type="button" class="dash-btn dash-btn--primary" id="btn-add-location"><i data-lucide="plus" class="w-4 h-4"></i><span>Add Location</span></button>' : '');
$pageScripts = [
    'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js',
    'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js',
    'assets/js/warehouse.js',
];

require __DIR__ . '/../../includes/navbar.php';
?>

<div class="dash-segmented no-print" data-can-manage="<?= $canManage ? '1' : '0' ?>">
    <button type="button" class="dash-seg-btn is-active" data-tab-group="wh" data-tab-target="tab-2d">2D Floor Plan (SVG)</button>
    <button type="button" class="dash-seg-btn" data-tab-group="wh" data-tab-target="tab-3d" id="btn-tab-3d">3D Warehouse (Three.js)</button>
    <button type="button" class="dash-seg-btn" data-tab-group="wh" data-tab-target="tab-locs">Zones &amp; Locations</button>
    <button type="button" class="dash-seg-btn" data-tab-group="wh" data-tab-target="tab-qr">QR Labels &amp; Scanner</button>
</div>

<!-- 2D Interactive SVG Floor Plan -->
<section id="tab-2d" data-tab-panel="wh" class="siwms-grid-2" style="grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);">
    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">Interactive 2D Warehouse Floor Plan</h2><span class="bui-tray-sub">Click any zone or storage bin to inspect live MySQL inventory &amp; utilisation</span></div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="dash-status-pill dash-status-pill--success">Available</span>
                <span class="dash-status-pill dash-status-pill--info">Partial</span>
                <span class="dash-status-pill dash-status-pill--warning">Near Full</span>
                <span class="dash-status-pill dash-status-pill--danger">Full / Blocked / Hold</span>
            </div>
        </div>
        <div class="siwms-map-stage" id="wh-2d-container"></div>
    </article>

    <article class="bui-tray">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title" id="inspector-title">Zone &amp; Location Inspector</h2><span class="bui-tray-sub" id="inspector-sub">Select a zone or bin on the map</span></div>
        </div>
        <div class="bui-inner-card" id="wh-inspector-body">
            <p class="text-secondary text-sm">Click any of the ten operational zones or individual storage bins on the 2D floor plan (or 3D model) to inspect stored products, available quantities, capacity utilisation, and recent movements.</p>
        </div>
    </article>
</section>

<!-- 3D Three.js Warehouse Visualisation -->
<section id="tab-3d" data-tab-panel="wh" class="bui-tray" hidden>
    <div class="bui-tray-head">
        <div>
            <h2 class="bui-tray-title">Interactive 3D Warehouse Visualisation (Three.js)</h2>
            <span class="bui-tray-sub">Drag to orbit &middot; Scroll to zoom &middot; Hover or click any labelled 3D rack/bin to inspect live MySQL stock</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select class="dash-select dash-select--inline" id="wh-3d-zone-focus"><option value="">All Zones (Overview)</option></select>
            <button type="button" class="dash-btn dash-btn--sm dash-btn--accent" id="btn-3d-toggle-zone-labels" aria-pressed="true">Zone Labels: ON</button>
            <button type="button" class="dash-btn dash-btn--sm dash-btn--accent" id="btn-3d-toggle-bin-labels" aria-pressed="true">Bin Labels: ON</button>
            <button type="button" class="dash-btn dash-btn--sm" id="btn-3d-reset">Reset Camera</button>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="dash-status-pill dash-status-pill--success">Available (0%)</span>
        <span class="dash-status-pill dash-status-pill--info">Partially Occupied (1&ndash;79%)</span>
        <span class="dash-status-pill dash-status-pill--warning">Nearing Capacity (80&ndash;99%)</span>
        <span class="dash-status-pill dash-status-pill--danger">Full / Blocked / Quarantine Hold</span>
    </div>
    <div class="siwms-3d-stage" id="wh-3d-canvas"></div>
    <div class="bui-inner-card" id="wh-3d-inspector">
        <span class="text-sm text-secondary">Click any labelled 3D storage rack or dock bay above to inspect its real-time database contents.</span>
    </div>
</section>

<!-- Zones & Locations Directory -->
<section id="tab-locs" data-tab-panel="wh" class="dash-table-card" hidden>
    <div class="dash-table-toolbar">
        <input type="search" class="dash-input dash-search-input" id="loc-search" placeholder="Search location code or zone...">
        <select class="dash-select dash-select--inline" id="loc-zone-filter"><option value="">All 10 Operational Zones</option></select>
    </div>
    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead><tr><th>Location Code</th><th>Zone</th><th>Hierarchy (A-R-S-B)</th><th>Type</th><th>Utilisation</th><th>Status</th><th class="is-right">Actions</th></tr></thead>
            <tbody id="locs-tbody"></tbody>
        </table>
    </div>
</section>

<!-- QR Code Labels & Live Scanner -->
<section id="tab-qr" data-tab-panel="wh" class="flex flex-col gap-5" hidden>
    <article class="bui-tray no-print">
        <div class="bui-tray-head">
            <div><h2 class="bui-tray-title">QR Code Camera Scanner &amp; Manual Location Lookup</h2><span class="bui-tray-sub">Authenticated scan shows zone, hierarchy, stored products, utilisation, and recent movements</span></div>
        </div>
        <div class="bui-inner-card">
            <div class="siwms-grid-2">
                <div class="flex flex-col gap-3">
                    <form id="qr-manual-form" class="flex gap-2">
                        <input class="dash-input dash-tabular" id="qr-manual-input" placeholder="Enter location code e.g. RAW-A01-R01-S01-B01">
                        <button type="submit" class="dash-btn dash-btn--primary">Lookup</button>
                    </form>
                    <div class="flex gap-2">
                        <button type="button" class="dash-btn" id="btn-start-camera"><i data-lucide="camera" class="w-4 h-4"></i><span>Start Camera Scanner</span></button>
                        <button type="button" class="dash-btn dash-btn--danger" id="btn-stop-camera" hidden>Stop Camera</button>
                    </div>
                    <div id="qr-camera-reader" style="width:100%;max-width:360px"></div>
                </div>
                <div id="qr-scan-result" class="bui-inner-card" style="background:var(--dash-tray)">
                    <p class="text-secondary text-sm">Scan a location QR code or enter a code manually to inspect live stock.</p>
                </div>
            </div>
        </div>
    </article>

    <div class="siwms-qr-grid" id="qr-labels-grid"></div>
</section>

<!-- Add / Edit Location Modal -->
<div class="siwms-modal-backdrop" id="location-modal" hidden>
    <div class="siwms-modal" role="dialog" aria-modal="true">
        <div class="siwms-modal-head"><h2 class="bui-tray-title" id="loc-modal-title">Add Storage Location</h2><button type="button" class="siwms-modal-close" data-close-modal="location-modal">&times;</button></div>
        <form id="location-form" class="siwms-form-grid">
            <input type="hidden" name="location_id" id="lf-id" value="0">
            <div class="siwms-field"><label class="siwms-label">Operational Zone *</label><select class="dash-select" name="zone_id" id="lf-zone" required></select></div>
            <div class="siwms-field"><label class="siwms-label">Location Code (ZONE-AISLE-RACK-SHELF-BIN) *</label><input class="dash-input dash-tabular" name="location_code" id="lf-code" required placeholder="RAW-A03-R01-S01-B01"></div>
            <div class="siwms-field"><label class="siwms-label">Aisle</label><input class="dash-input" name="aisle" id="lf-aisle" value="A01"></div>
            <div class="siwms-field"><label class="siwms-label">Rack</label><input class="dash-input" name="rack" id="lf-rack" value="R01"></div>
            <div class="siwms-field"><label class="siwms-label">Shelf</label><input class="dash-input" name="shelf" id="lf-shelf" value="S01"></div>
            <div class="siwms-field"><label class="siwms-label">Bin</label><input class="dash-input" name="bin" id="lf-bin" value="B01"></div>
            <div class="siwms-field"><label class="siwms-label">Location Type</label><input class="dash-input" name="location_type" id="lf-type" value="Pallet Rack"></div>
            <div class="siwms-field"><label class="siwms-label">Storage Capacity (Units) *</label><input class="dash-input" type="number" step="0.001" min="1" name="storage_capacity" id="lf-cap" value="400" required></div>
            <div class="siwms-field"><label class="siwms-label">Compatibility</label><input class="dash-input" name="storage_compatibility" id="lf-compat" value="General"></div>
            <div class="siwms-field"><label class="siwms-label">Status</label><select class="dash-select" name="status" id="lf-status"><option value="Active">Active</option><option value="Full">Full</option><option value="Blocked">Blocked</option><option value="Maintenance">Maintenance</option></select></div>
            <div class="siwms-modal-foot siwms-field--full">
                <button type="button" class="dash-btn" data-close-modal="location-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary">Save Location</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
