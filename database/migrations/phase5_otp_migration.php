<?php
/**
 * Apex Inventory Management System
 * Phase 5 Migration: Password Reset Challenges & Session Version
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();
if (!$pdo) {
    die("Database connection failed.\n");
}

echo "Beginning Phase 5 Migration...\n";

// 1. Add session_version column to users table if not exists
try {
    $cols = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'session_version'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `role`");
        echo "[+] Added `session_version` column to `users` table.\n";
    } else {
        echo "[i] Column `session_version` already exists on `users` table.\n";
    }
} catch (Exception $e) {
    die("Error adding session_version: " . $e->getMessage() . "\n");
}

// 2. Create password_reset_challenges table
try {
    $sql = "
    CREATE TABLE IF NOT EXISTS `password_reset_challenges` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` BIGINT UNSIGNED NOT NULL,
        `challenge_identifier` VARCHAR(64) NOT NULL,
        `email` VARCHAR(255) NOT NULL,
        `otp_verifier` VARCHAR(64) NOT NULL,
        `purpose` VARCHAR(32) NOT NULL DEFAULT 'password_reset',
        `reset_token_hash` VARCHAR(64) NULL,
        `reset_token_expires_at` DATETIME NULL,
        `status` ENUM('pending', 'verified', 'consumed', 'expired', 'revoked') NOT NULL DEFAULT 'pending',
        `delivery_status` ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
        `delivery_error` TEXT NULL,
        `failed_attempts` INT NOT NULL DEFAULT 0,
        `ip_address` VARCHAR(45) NOT NULL,
        `expires_at` DATETIME NOT NULL,
        `consumed_at` DATETIME NULL,
        `revoked_at` DATETIME NULL,
        `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `idx_prc_challenge` (`challenge_identifier`),
        KEY `idx_prc_user_status` (`user_id`, `status`),
        KEY `idx_prc_email` (`email`),
        KEY `idx_prc_reset_token` (`reset_token_hash`),
        KEY `idx_prc_expires` (`expires_at`),
        CONSTRAINT `fk_prc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);
    echo "[+] Created `password_reset_challenges` table.\n";
} catch (Exception $e) {
    die("Error creating password_reset_challenges: " . $e->getMessage() . "\n");
}

echo "Phase 5 Migration completed successfully!\n";
