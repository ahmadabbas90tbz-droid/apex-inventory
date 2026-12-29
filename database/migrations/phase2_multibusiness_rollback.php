<?php
/**
 * Phase 2 Rollback: Revert Multi-Business Database Architecture
 * Apex Inventory Management System
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();

echo "Starting Phase 2 Rollback...\n";

try {
    $pdo->beginTransaction();

    $dropFk = function($table, $constraint) use ($pdo) {
        $sql = "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$table, $constraint]);
        if ($stmt->fetch()) {
            $pdo->exec("ALTER TABLE `$table` DROP FOREIGN KEY `$constraint`");
        }
    };

    $dropCol = function($table, $col) use ($pdo) {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$col]);
        if ($stmt->fetch()) {
            $pdo->exec("ALTER TABLE `$table` DROP COLUMN `$col`");
        }
    };

    // 1. Drop constraints from tenant tables
    $dropFk('products', 'fk_products_business');
    $dropFk('customers', 'fk_customers_business');
    $dropFk('vendors', 'fk_vendors_business');
    $dropFk('transactions', 'fk_transactions_business');
    $dropFk('notifications', 'fk_notifications_business');
    $dropFk('settings', 'fk_settings_business');

    // 2. Drop columns
    $dropCol('products', 'business_id');
    $dropCol('customers', 'business_id');
    $dropCol('vendors', 'business_id');
    $dropCol('transactions', 'business_id');
    $dropCol('notifications', 'business_id');

    // Re-add unique key on settings(key)
    $stmt = $pdo->query("SHOW INDEX FROM `settings` WHERE Key_name = 'unique_bus_setting'");
    if ($stmt->fetch()) {
        $pdo->exec("ALTER TABLE `settings` DROP INDEX `unique_bus_setting`");
    }
    $dropCol('settings', 'business_id');
    $stmt = $pdo->query("SHOW INDEX FROM `settings` WHERE Key_name = 'key'");
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE `settings` ADD UNIQUE KEY `key` (`key`)");
    }

    // 3. Drop business_users and businesses
    $pdo->exec("DROP TABLE IF EXISTS `business_users`");
    $pdo->exec("DROP TABLE IF EXISTS `businesses`");

    $pdo->commit();
    echo "\n>>> Phase 2 Rollback completed successfully! <<<\n";
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "\n[ERROR] Rollback failed: " . $e->getMessage() . "\n";
    exit(1);
}
