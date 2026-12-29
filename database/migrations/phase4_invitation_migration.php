<?php
/**
 * Phase 4 Migration: Business Email Invitation & First-Time Onboarding
 * Apex Inventory Management System
 * 
 * 1. Creates business_invitations table for cryptographic token tracking, status, and delivery.
 * 2. Adds onboarding_status, date_format, and invoice_prefix to businesses table.
 * 3. Backfills existing active businesses to onboarding_status = 'completed'.
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();

echo "Starting Phase 4 Business Invitation & Onboarding Database Migration...\n";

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

    // 1. Create business_invitations table
    if (!$hasTable('business_invitations')) {
        echo "Creating 'business_invitations' table...\n";
        $pdo->exec("
            CREATE TABLE `business_invitations` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `business_id` BIGINT(20) UNSIGNED NOT NULL,
                `invited_email` VARCHAR(255) NOT NULL,
                `invited_role` ENUM('owner','manager','staff') NOT NULL DEFAULT 'owner',
                `token_hash` CHAR(64) NOT NULL,
                `status` ENUM('pending','accepted','expired','revoked') NOT NULL DEFAULT 'pending',
                `delivery_status` ENUM('queued','sent','failed') NOT NULL DEFAULT 'sent',
                `delivery_error` TEXT NULL,
                `invited_by` BIGINT(20) UNSIGNED NULL,
                `expires_at` DATETIME NOT NULL,
                `accepted_at` DATETIME NULL,
                `revoked_at` DATETIME NULL,
                `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_inv_token_hash` (`token_hash`),
                INDEX `idx_inv_business_id` (`business_id`),
                INDEX `idx_inv_email` (`invited_email`),
                INDEX `idx_inv_status` (`status`),
                CONSTRAINT `fk_inv_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_inv_invited_by` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        echo "Created 'business_invitations' table.\n";
    } else {
        echo "'business_invitations' table already exists.\n";
    }

    // 2. Add columns to businesses table
    if (!$hasColumn('businesses', 'onboarding_status')) {
        echo "Adding 'onboarding_status' column to businesses...\n";
        $pdo->exec("
            ALTER TABLE `businesses` 
            ADD COLUMN `onboarding_status` ENUM('not_started','invitation_pending','invitation_accepted','setup_incomplete','completed') NOT NULL DEFAULT 'completed' 
            AFTER `status`
        ");
    }

    if (!$hasColumn('businesses', 'date_format')) {
        echo "Adding 'date_format' column to businesses...\n";
        $pdo->exec("
            ALTER TABLE `businesses` 
            ADD COLUMN `date_format` VARCHAR(20) NOT NULL DEFAULT 'YYYY-MM-DD' 
            AFTER `timezone`
        ");
    }

    if (!$hasColumn('businesses', 'invoice_prefix')) {
        echo "Adding 'invoice_prefix' column to businesses...\n";
        $pdo->exec("
            ALTER TABLE `businesses` 
            ADD COLUMN `invoice_prefix` VARCHAR(20) NOT NULL DEFAULT 'INV-' 
            AFTER `date_format`
        ");
    }

    // 3. Ensure existing active businesses are marked 'completed', pending businesses marked 'not_started' or 'invitation_pending'
    $pdo->exec("UPDATE `businesses` SET `onboarding_status` = 'completed' WHERE `status` = 'active'");
    $pdo->exec("UPDATE `businesses` SET `onboarding_status` = 'not_started' WHERE `status` = 'pending' AND `onboarding_status` = 'completed'");

    echo "Phase 4 Database Migration completed successfully!\n";
} catch (Exception $e) {
    echo "ERROR during Phase 4 migration: " . $e->getMessage() . "\n";
    exit(1);
}
