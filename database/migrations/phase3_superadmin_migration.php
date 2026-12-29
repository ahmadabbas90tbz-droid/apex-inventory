<?php
/**
 * Phase 3 Migration: Super Admin Panel & Business Management
 * Apex Inventory Management System
 * 
 * Creates admin_activity_logs table for audit tracking.
 * Adds owner_email, owner_name to businesses for pending onboarding tracking.
 * Adds status column to users table for account state management.
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();

echo "Starting Phase 3 Super Admin Database Migration...\n";

try {
    // Helper closures
    $hasColumn = function($table, $col) use ($pdo) {
        $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute([$table, $col]);
        return (bool)$stmt->fetch();
    };

    $hasTable = function($table) use ($pdo) {
        $stmt = $pdo->prepare("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $stmt->execute([$table]);
        return (bool)$stmt->fetch();
    };

    // 1. Create admin_activity_logs table
    if (!$hasTable('admin_activity_logs')) {
        echo "Creating 'admin_activity_logs' table...\n";
        $pdo->exec("
            CREATE TABLE `admin_activity_logs` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `admin_user_id` BIGINT(20) UNSIGNED NOT NULL,
                `action` VARCHAR(100) NOT NULL,
                `target_type` VARCHAR(50) NOT NULL,
                `target_id` BIGINT(20) UNSIGNED NULL,
                `details` TEXT NULL,
                `ip_address` VARCHAR(45) NULL,
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_audit_admin` (`admin_user_id`),
                INDEX `idx_audit_action` (`action`),
                INDEX `idx_audit_created` (`created_at`),
                CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    }

    // 2. Add owner_email and owner_name to businesses
    if (!$hasColumn('businesses', 'owner_email')) {
        echo "Adding 'owner_email' column to businesses...\n";
        $pdo->exec("ALTER TABLE `businesses` ADD COLUMN `owner_email` VARCHAR(255) NULL AFTER `business_email`");
    }
    if (!$hasColumn('businesses', 'owner_name')) {
        echo "Adding 'owner_name' column to businesses...\n";
        $pdo->exec("ALTER TABLE `businesses` ADD COLUMN `owner_name` VARCHAR(255) NULL AFTER `owner_email`");
    }

    // Backfill default business owner info
    $pdo->exec("UPDATE `businesses` SET `owner_email` = 'admin@example.com', `owner_name` = 'Administrator' WHERE `id` = 1 AND `owner_email` IS NULL");

    // 3. Add status column to users
    if (!$hasColumn('users', 'status')) {
        echo "Adding 'status' column to users...\n";
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `status` ENUM('active', 'inactive', 'pending', 'suspended') NOT NULL DEFAULT 'active' AFTER `role`");
    }

    // Initial audit log entry
    $checkLog = $pdo->query("SELECT id FROM admin_activity_logs LIMIT 1")->fetch();
    if (!$checkLog) {
        $insLog = $pdo->prepare("INSERT INTO admin_activity_logs (admin_user_id, action, target_type, target_id, details, ip_address) VALUES (1, 'phase3_migration_initialized', 'system', 1, 'Phase 3 Super Admin Foundation initialized.', '127.0.0.1')");
        $insLog->execute();
    }

    echo "\n>>> Phase 3 Super Admin Migration completed successfully! <<<\n";

} catch (Exception $e) {
    echo "\n[ERROR] Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
