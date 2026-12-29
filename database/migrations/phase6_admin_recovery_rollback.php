<?php
/**
 * Apex Inventory Management System
 * Phase 6 Migration Rollback
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();
if (!$pdo) {
    die("Database connection failed.\n");
}

echo "Beginning Phase 6 Rollback...\n";

try {
    $pdo->exec("DROP TABLE IF EXISTS `admin_password_resets`");
    echo "[-] Dropped `admin_password_resets` table.\n";
} catch (Exception $e) {
    echo "[!] Error dropping admin_password_resets: " . $e->getMessage() . "\n";
}

echo "Phase 6 Rollback completed.\n";
