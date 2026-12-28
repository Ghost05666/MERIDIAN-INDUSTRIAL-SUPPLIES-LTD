<?php
/**
 * Meridian SIWMS - Product Catalogue Module
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = requirePermission('products.view');
$canManage = hasPermission('products.manage', $currentUser);

$pageTitle = 'Products Catalogue';
$pageSubtitle = 'Manage industrial SKUs, NGN standard costs, reorder thresholds, storage zones, and product stock history.';
$activeNav = 'products';
$headerActions = $canManage
    ? '<button type="button" class="dash-btn dash-btn--primary" id="btn-add-product"><i data-lucide="plus" class="w-4 h-4"></i><span>Add Product</span></button>'
    : '';
$pageScripts = ['assets/js/products.js'];

require __DIR__ . '/../../includes/navbar.php';
?>

<section class="dash-table-card" data-can-manage="<?= $canManage ? '1' : '0' ?>">
    <div class="dash-table-toolbar">
        <input type="search" class="dash-input dash-search-input" id="prod-search" placeholder="Search SKU, name, barcode..." data-global-search>
        <div class="dash-filter-group">
            <select class="dash-select dash-select--inline" id="prod-cat-filter"><option value="">All Categories</option></select>
            <select class="dash-select dash-select--inline" id="prod-status-filter">
                <option value="">All Statuses</option>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Discontinued">Discontinued</option>
            </select>
            <button type="button" class="dash-btn" id="prod-reset">Reset</button>
        </div>
    </div>

    <div class="dash-table-scroll">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Product &amp; SKU</th>
                    <th>Category</th>
                    <th>Preferred Zone</th>
                    <th class="is-right">Unit Cost (NGN)</th>
                    <th class="is-right">Available / On Hand</th>
                    <th class="is-right">Valuation (NGN)</th>
                    <th>Status</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody id="products-tbody">
                <tr><td colspan="8" class="text-center text-muted">Loading products...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Add / Edit Product Modal -->
<div class="siwms-modal-backdrop" id="product-form-modal" hidden>
    <div class="siwms-modal siwms-modal--lg" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
        <div class="siwms-modal-head">
            <h2 class="bui-tray-title" id="product-modal-title">Add Product</h2>
            <button type="button" class="siwms-modal-close" data-close-modal="product-form-modal">&times;</button>
        </div>
        <form id="product-form" enctype="multipart/form-data">
            <input type="hidden" name="product_id" id="pf-id" value="0">
            <div class="siwms-form-grid siwms-form-grid--3">
                <div class="siwms-field"><label class="siwms-label">SKU *</label><input class="dash-input" name="sku" id="pf-sku" required placeholder="MIS-RAW-010"></div>
                <div class="siwms-field"><label class="siwms-label">Product Name *</label><input class="dash-input" name="product_name" id="pf-name" required></div>
                <div class="siwms-field"><label class="siwms-label">Barcode</label><input class="dash-input" name="barcode" id="pf-barcode"></div>
                <div class="siwms-field"><label class="siwms-label">Category *</label><select class="dash-select" name="category_id" id="pf-category" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Subcategory</label><input class="dash-input" name="subcategory" id="pf-subcategory"></div>
                <div class="siwms-field"><label class="siwms-label">Unit of Measurement *</label><select class="dash-select" name="uom_id" id="pf-uom" required></select></div>
                <div class="siwms-field"><label class="siwms-label">Standard Unit Cost (NGN) *</label><input class="dash-input" type="number" step="0.01" min="0" name="standard_unit_cost" id="pf-cost" required></div>
                <div class="siwms-field"><label class="siwms-label">Primary Supplier</label><select class="dash-select" name="primary_supplier_id" id="pf-supplier"></select></div>
                <div class="siwms-field"><label class="siwms-label">Preferred Storage Zone</label><select class="dash-select" name="preferred_zone_id" id="pf-zone"></select></div>
                <div class="siwms-field"><label class="siwms-label">Minimum Stock</label><input class="dash-input" type="number" step="0.001" min="0" name="min_stock" id="pf-min" value="10"></div>
                <div class="siwms-field"><label class="siwms-label">Maximum Stock</label><input class="dash-input" type="number" step="0.001" min="0" name="max_stock" id="pf-max" value="500"></div>
                <div class="siwms-field"><label class="siwms-label">Reorder Level</label><input class="dash-input" type="number" step="0.001" min="0" name="reorder_level" id="pf-reorder" value="25"></div>
                <div class="siwms-field"><label class="siwms-label">Reorder Quantity</label><input class="dash-input" type="number" step="0.001" min="0" name="reorder_quantity" id="pf-reorder-qty" value="100"></div>
                <div class="siwms-field"><label class="siwms-label">Lead Time (Days)</label><input class="dash-input" type="number" min="1" name="lead_time_days" id="pf-lead" value="7"></div>
                <div class="siwms-field"><label class="siwms-label">Weight (kg)</label><input class="dash-input" type="number" step="0.001" min="0" name="weight_kg" id="pf-weight"></div>
                <div class="siwms-field"><label class="siwms-label">Dimensions (cm)</label><input class="dash-input" name="dimensions_cm" id="pf-dims" placeholder="100x50x30"></div>
                <div class="siwms-field"><label class="siwms-label">Storage Requirements</label><input class="dash-input" name="storage_requirements" id="pf-storage" value="Ambient Dry Storage"></div>
                <div class="siwms-field"><label class="siwms-label">Status</label><select class="dash-select" name="status" id="pf-status"><option value="Active">Active</option><option value="Inactive">Inactive</option><option value="Discontinued">Discontinued</option></select></div>
                <div class="siwms-field"><label class="siwms-label">Product Image (JPG/PNG/WebP)</label><input class="dash-input" type="file" name="product_image" accept="image/jpeg,image/png,image/webp"></div>
                <div class="siwms-field"><label class="siwms-label">Tracking Controls</label>
                    <div class="flex gap-4 items-center" style="min-height:44px">
                        <label class="flex items-center gap-2"><input type="checkbox" name="batch_tracking" id="pf-batch" value="1"> Batch</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="expiry_tracking" id="pf-expiry" value="1"> Expiry</label>
                    </div>
                </div>
                <div class="siwms-field siwms-field--full"><label class="siwms-label">Description</label><textarea class="dash-textarea" name="description" id="pf-desc"></textarea></div>
            </div>
            <div class="siwms-modal-foot mt-4">
                <button type="button" class="dash-btn" data-close-modal="product-form-modal">Cancel</button>
                <button type="submit" class="dash-btn dash-btn--primary" id="pf-submit">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- Product Detail Modal -->
<div class="siwms-modal-backdrop" id="product-detail-modal" hidden>
    <div class="siwms-modal siwms-modal--lg" role="dialog" aria-modal="true">
        <div class="siwms-modal-head">
            <h2 class="bui-tray-title" id="pd-title">Product Details</h2>
            <button type="button" class="siwms-modal-close" data-close-modal="product-detail-modal">&times;</button>
        </div>
        <div id="pd-body"></div>
        <div class="siwms-modal-foot">
            <button type="button" class="dash-btn dash-btn--primary" data-close-modal="product-detail-modal">Close</button>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
