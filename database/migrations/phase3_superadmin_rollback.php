<?php
/**
 * Phase 3 Rollback: Revert Super Admin Schema Changes
 * Apex Inventory Management System
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();

echo "Starting Phase 3 Rollback...\n";

try {
    $dropCol = function($table, $col) use ($pdo) {
        $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $col]);
        if ($stmt->fetch()) {
            $pdo->exec("ALTER TABLE `$table` DROP COLUMN `$col`");
        }
    };

    // 1. Drop audit logs table
    $pdo->exec("DROP TABLE IF EXISTS `admin_activity_logs`");

    // 2. Drop columns from businesses
    $dropCol('businesses', 'owner_name');
    $dropCol('businesses', 'owner_email');

    // 3. Drop column from users
    $dropCol('users', 'status');

    echo "\n>>> Phase 3 Rollback completed successfully! <<<\n";
} catch (Exception $e) {
    echo "\n[ERROR] Rollback failed: " . $e->getMessage() . "\n";
    exit(1);
}
