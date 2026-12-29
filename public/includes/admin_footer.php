<?php
/**
 * Super Admin Global Footer Partial
 * Apex Inventory Management System — Phase 3
 */
?>
</main>
</div>

<!-- Fixed Mobile Bottom Navigation for Super Admin -->
<?php require_once __DIR__ . '/admin_bottom_nav.php'; ?>

<!-- Toast Notifications Container -->
<div id="admin-toast-container" style="position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;"></div>

<!-- Scripts Loader -->
<script src="js/admin.js"></script>
<?php
if (!empty($pageScripts) && is_array($pageScripts)) {
    foreach ($pageScripts as $script) {
        echo '<script src="' . htmlspecialchars($script) . '"></script>' . "\n";
    }
}
?>
<script>
    if (window.lucide) {
        lucide.createIcons();
    }
</script>
</body>
</html>
