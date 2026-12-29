<?php
/**
 * Phase 4 Rollback Migration: Business Email Invitation & First-Time Onboarding
 * Apex Inventory Management System
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();

echo "Starting Phase 4 Rollback...\n";

try {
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

    if ($hasTable('business_invitations')) {
        echo "Dropping 'business_invitations' table...\n";
        $pdo->exec("DROP TABLE IF EXISTS `business_invitations`");
    }

    if ($hasColumn('businesses', 'onboarding_status')) {
        echo "Dropping 'onboarding_status' from businesses...\n";
        $pdo->exec("ALTER TABLE `businesses` DROP COLUMN `onboarding_status`");
    }

    if ($hasColumn('businesses', 'date_format')) {
        echo "Dropping 'date_format' from businesses...\n";
        $pdo->exec("ALTER TABLE `businesses` DROP COLUMN `date_format`");
    }

    if ($hasColumn('businesses', 'invoice_prefix')) {
        echo "Dropping 'invoice_prefix' from businesses...\n";
        $pdo->exec("ALTER TABLE `businesses` DROP COLUMN `invoice_prefix`");
    }

    echo "Phase 4 Rollback completed successfully.\n";
} catch (Exception $e) {
    echo "ERROR during Phase 4 rollback: " . $e->getMessage() . "\n";
    exit(1);
}
