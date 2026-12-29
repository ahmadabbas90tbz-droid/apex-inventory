<?php
/**
 * Apex Inventory Management System
 * Super Admin SMTP Settings Rollback
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();
if (!$pdo) {
    die("Database connection failed.\n");
}

echo "Rolling back SMTP Settings Migration...\n";

try {
    $pdo->exec("DROP TABLE IF EXISTS `smtp_settings`");
    echo "[+] Dropped `smtp_settings` table.\n";
} catch (Exception $e) {
    die("Error rolling back smtp_settings: " . $e->getMessage() . "\n");
}

echo "SMTP Settings Rollback completed successfully!\n";
