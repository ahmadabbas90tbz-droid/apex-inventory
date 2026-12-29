<?php
/**
 * Apex Inventory Management System
 * Phase 6 Migration: Super Admin Temporary Password Recovery Table
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();
if (!$pdo) {
    die("Database connection failed.\n");
}

echo "Beginning Phase 6 Migration...\n";

// 1. Create admin_password_resets table
try {
    $sql = "
    CREATE TABLE IF NOT EXISTS `admin_password_resets` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` BIGINT UNSIGNED NOT NULL,
        `initiated_by` BIGINT UNSIGNED NOT NULL,
        `temporary_password_hash` VARCHAR(255) NOT NULL,
        `temporary_password_prefix` VARCHAR(16) NULL,
        `status` ENUM('pending', 'verified', 'consumed', 'expired', 'revoked') NOT NULL DEFAULT 'pending',
        `delivery_status` ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
        `delivery_error` TEXT NULL,
        `issued_at` DATETIME NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `consumed_at` DATETIME NULL,
        `revoked_at` DATETIME NULL,
        `completed_at` DATETIME NULL,
        `otp_challenge_id` VARCHAR(64) NULL,
        `ip_address` VARCHAR(45) NOT NULL,
        `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_apr_user_status` (`user_id`, `status`),
        KEY `idx_apr_status` (`status`),
        KEY `idx_apr_expires` (`expires_at`),
        KEY `idx_apr_admin` (`initiated_by`),
        CONSTRAINT `fk_apr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_apr_admin` FOREIGN KEY (`initiated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);
    echo "[+] Created `admin_password_resets` table successfully.\n";
} catch (Exception $e) {
    die("Error creating admin_password_resets: " . $e->getMessage() . "\n");
}

echo "Phase 6 Migration completed successfully!\n";
