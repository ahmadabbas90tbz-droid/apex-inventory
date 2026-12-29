<?php
/**
 * Global Footer Partial
 * Apex Inventory Management System
 */
?>
<!-- Fixed Mobile Bottom Navigation & More Options Sheet -->
<?php require_once __DIR__ . '/bottom_nav.php'; ?>

<!-- Global Authentication Modals -->
<?php require_once __DIR__ . '/modals.php'; ?>

<!-- Toast Notifications Container -->
<div id="toast-container" class="toast-container"></div>

<!-- Scripts Loader -->
<script src="js/common.js"></script>
<?php
if (!empty($pageScripts) && is_array($pageScripts)) {
    foreach ($pageScripts as $script) {
        echo '<script src="' . htmlspecialchars($script) . '"></script>' . "\n";
    }
}
?>
</body>
</html>
