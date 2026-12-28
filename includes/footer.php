<?php
/**
 * Meridian SIWMS - Shared Layout Footer & Frontend Script Loader
 */

declare(strict_types=1);

$pageScripts = $pageScripts ?? [];
?>
        </div>
    </main>
</div>

<!-- Reusable Accessible Confirmation Modal -->
<div class="siwms-modal-backdrop" id="siwms-confirm-modal" hidden>
    <div class="siwms-modal siwms-modal--sm" role="dialog" aria-modal="true" aria-labelledby="siwms-confirm-title">
        <div class="siwms-modal-head">
            <h2 class="bui-tray-title" id="siwms-confirm-title">Confirm Action</h2>
            <button type="button" class="siwms-modal-close" data-confirm-cancel aria-label="Close dialog">&times;</button>
        </div>
        <p class="text-secondary" id="siwms-confirm-message">Are you sure you want to proceed?</p>
        <div class="siwms-modal-foot">
            <button type="button" class="dash-btn" data-confirm-cancel>Cancel</button>
            <button type="button" class="dash-btn dash-btn--primary" id="siwms-confirm-ok">Confirm</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
<script src="<?= h(appUrl('assets/js/notifications.js')) ?>" defer></script>
<script src="<?= h(appUrl('assets/js/app.js')) ?>" defer></script>
<?php foreach ($pageScripts as $script): ?>
    <script src="<?= h(str_starts_with($script, 'http') ? $script : appUrl($script)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
