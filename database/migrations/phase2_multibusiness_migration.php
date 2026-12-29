<?php
/**
 * Phase 2 Migration: Multi-Business Database Architecture & Data Isolation
 * Apex Inventory Management System
 * 
 * Safely creates businesses & business_users tables.
 * Adds business_id tenant association to products, customers, vendors, transactions, notifications, and settings.
 * Backfills existing data to default business (id=1, "Apex Inventory") owned by user id=1.
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();

echo "Starting Phase 2 Multi-Business Database Migration...\n";

try {
    $pdo->beginTransaction();

    // 1. Create businesses table
    echo "Creating 'businesses' table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `businesses` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `business_name` VARCHAR(255) NOT NULL,
            `business_email` VARCHAR(255) NULL,
            `business_phone` VARCHAR(50) NULL,
            `business_address` TEXT NULL,
            `currency` VARCHAR(10) NOT NULL DEFAULT '$',
            `timezone` VARCHAR(50) NOT NULL DEFAULT 'UTC',
            `status` ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'active',
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_bus_status` (`status`),
            INDEX `idx_bus_name` (`business_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Ensure default primary business exists
    $checkBus = $pdo->query("SELECT id FROM businesses WHERE id = 1")->fetch();
    if (!$checkBus) {
        echo "Creating default business 'Apex Inventory' (id=1)...\n";
        // Fetch company name from settings if exists
        $compName = 'Apex Inventory';
        $curr = '$';
        $setRows = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` IN ('company_name', 'currency')")->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!empty($setRows['company_name'])) $compName = $setRows['company_name'];
        if (!empty($setRows['currency'])) $curr = $setRows['currency'];

        $insBus = $pdo->prepare("INSERT INTO businesses (id, business_name, business_email, currency, timezone, status) VALUES (1, ?, 'admin@example.com', ?, 'UTC', 'active')");
        $insBus->execute([$compName, $curr]);
    }

    // 3. Create business_users table
    echo "Creating 'business_users' table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `business_users` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `business_id` BIGINT(20) UNSIGNED NOT NULL,
            `user_id` BIGINT(20) UNSIGNED NOT NULL,
            `role` ENUM('owner', 'manager', 'staff') NOT NULL DEFAULT 'owner',
            `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `unique_business_user` (`business_id`, `user_id`),
            INDEX `idx_bu_user` (`user_id`, `status`),
            CONSTRAINT `fk_bu_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_bu_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 4. Ensure administrator is owner of default business
    $checkMembership = $pdo->query("SELECT id FROM business_users WHERE business_id = 1 AND user_id = 1")->fetch();
    if (!$checkMembership) {
        echo "Assigning user 1 as owner of default business...\n";
        $insMem = $pdo->prepare("INSERT INTO business_users (business_id, user_id, role, status) VALUES (1, 1, 'owner', 'active')");
        $insMem->execute();
    }

    // Helper closure to check column existence
    $hasColumn = function($table, $col) use ($pdo) {
        $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $col]);
        return (bool)$stmt->fetch();
    };

    // Helper closure to check FK existence
    $hasConstraint = function($table, $constraint) use ($pdo) {
        $sql = "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$table, $constraint]);
        return (bool)$stmt->fetch();
    };

    // Helper closure to check index existence
    $hasIndex = function($table, $idx) use ($pdo) {
        $stmt = $pdo->prepare("SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
        $stmt->execute([$table, $idx]);
        return (bool)$stmt->fetch();
    };

    // 5. Migrate Products table
    echo "Migrating 'products' table...\n";
    if (!$hasColumn('products', 'business_id')) {
        $pdo->exec("ALTER TABLE `products` ADD COLUMN `business_id` BIGINT(20) UNSIGNED NULL AFTER `id`");
    }
    $pdo->exec("UPDATE `products` SET `business_id` = 1 WHERE `business_id` IS NULL");
    $pdo->exec("ALTER TABLE `products` MODIFY COLUMN `business_id` BIGINT(20) UNSIGNED NOT NULL");
    if (!$hasIndex('products', 'idx_products_business')) {
        $pdo->exec("ALTER TABLE `products` ADD INDEX `idx_products_business` (`business_id`)");
    }
    if (!$hasConstraint('products', 'fk_products_business')) {
        $pdo->exec("ALTER TABLE `products` ADD CONSTRAINT `fk_products_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE");
    }

    // 6. Migrate Customers table
    echo "Migrating 'customers' table...\n";
    if (!$hasColumn('customers', 'business_id')) {
        $pdo->exec("ALTER TABLE `customers` ADD COLUMN `business_id` BIGINT(20) UNSIGNED NULL AFTER `id`");
    }
    $pdo->exec("UPDATE `customers` SET `business_id` = 1 WHERE `business_id` IS NULL");
    $pdo->exec("ALTER TABLE `customers` MODIFY COLUMN `business_id` BIGINT(20) UNSIGNED NOT NULL");
    if (!$hasIndex('customers', 'idx_customers_business')) {
        $pdo->exec("ALTER TABLE `customers` ADD INDEX `idx_customers_business` (`business_id`)");
    }
    if (!$hasConstraint('customers', 'fk_customers_business')) {
        $pdo->exec("ALTER TABLE `customers` ADD CONSTRAINT `fk_customers_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE");
    }

    // 7. Migrate Vendors table
    echo "Migrating 'vendors' table...\n";
    if (!$hasColumn('vendors', 'business_id')) {
        $pdo->exec("ALTER TABLE `vendors` ADD COLUMN `business_id` BIGINT(20) UNSIGNED NULL AFTER `id`");
    }
    $pdo->exec("UPDATE `vendors` SET `business_id` = 1 WHERE `business_id` IS NULL");
    $pdo->exec("ALTER TABLE `vendors` MODIFY COLUMN `business_id` BIGINT(20) UNSIGNED NOT NULL");
    if (!$hasIndex('vendors', 'idx_vendors_business')) {
        $pdo->exec("ALTER TABLE `vendors` ADD INDEX `idx_vendors_business` (`business_id`)");
    }
    if (!$hasConstraint('vendors', 'fk_vendors_business')) {
        $pdo->exec("ALTER TABLE `vendors` ADD CONSTRAINT `fk_vendors_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE");
    }

    // 8. Migrate Transactions table
    echo "Migrating 'transactions' table...\n";
    if (!$hasColumn('transactions', 'business_id')) {
        $pdo->exec("ALTER TABLE `transactions` ADD COLUMN `business_id` BIGINT(20) UNSIGNED NULL AFTER `id`");
    }
    $pdo->exec("UPDATE `transactions` SET `business_id` = 1 WHERE `business_id` IS NULL");
    $pdo->exec("ALTER TABLE `transactions` MODIFY COLUMN `business_id` BIGINT(20) UNSIGNED NOT NULL");
    if (!$hasIndex('transactions', 'idx_transactions_business')) {
        $pdo->exec("ALTER TABLE `transactions` ADD INDEX `idx_transactions_business` (`business_id`)");
    }
    if (!$hasIndex('transactions', 'idx_trans_bus_date')) {
        $pdo->exec("ALTER TABLE `transactions` ADD INDEX `idx_trans_bus_date` (`business_id`, `transaction_date`)");
    }
    if (!$hasConstraint('transactions', 'fk_transactions_business')) {
        $pdo->exec("ALTER TABLE `transactions` ADD CONSTRAINT `fk_transactions_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE");
    }

    // 9. Migrate Notifications table
    echo "Migrating 'notifications' table...\n";
    if (!$hasColumn('notifications', 'business_id')) {
        $pdo->exec("ALTER TABLE `notifications` ADD COLUMN `business_id` BIGINT(20) UNSIGNED NULL AFTER `id`");
    }
    $pdo->exec("UPDATE `notifications` SET `business_id` = 1 WHERE `business_id` IS NULL");
    $pdo->exec("ALTER TABLE `notifications` MODIFY COLUMN `business_id` BIGINT(20) UNSIGNED NOT NULL");
    if (!$hasIndex('notifications', 'idx_notifications_business')) {
        $pdo->exec("ALTER TABLE `notifications` ADD INDEX `idx_notifications_business` (`business_id`)");
    }
    if (!$hasIndex('notifications', 'idx_notif_bus_read')) {
        $pdo->exec("ALTER TABLE `notifications` ADD INDEX `idx_notif_bus_read` (`business_id`, `is_read`)");
    }
    if (!$hasConstraint('notifications', 'fk_notifications_business')) {
        $pdo->exec("ALTER TABLE `notifications` ADD CONSTRAINT `fk_notifications_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE");
    }

    // 10. Migrate Settings table
    echo "Migrating 'settings' table...\n";
    if (!$hasColumn('settings', 'business_id')) {
        $pdo->exec("ALTER TABLE `settings` ADD COLUMN `business_id` BIGINT(20) UNSIGNED NULL AFTER `id`");
    }
    $pdo->exec("UPDATE `settings` SET `business_id` = 1 WHERE `business_id` IS NULL");
    $pdo->exec("ALTER TABLE `settings` MODIFY COLUMN `business_id` BIGINT(20) UNSIGNED NOT NULL");

    // Drop old unique key on `key` if present
    if ($hasIndex('settings', 'key')) {
        $pdo->exec("ALTER TABLE `settings` DROP INDEX `key`");
    }
    if ($hasIndex('settings', 'settings_key_unique')) {
        $pdo->exec("ALTER TABLE `settings` DROP INDEX `settings_key_unique`");
    }
    if (!$hasIndex('settings', 'unique_bus_setting')) {
        $pdo->exec("ALTER TABLE `settings` ADD UNIQUE KEY `unique_bus_setting` (`business_id`, `key`)");
    }
    if (!$hasConstraint('settings', 'fk_settings_business')) {
        $pdo->exec("ALTER TABLE `settings` ADD CONSTRAINT `fk_settings_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE");
    }

    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
    echo "\n>>> Phase 2 Multi-Business Migration completed successfully! <<<\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "\n[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
