<?php
/**
 * Apex Inventory Management System
 * Phase 5 Migration Rollback
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();
if (!$pdo) {
    die("Database connection failed.\n");
}

echo "Beginning Phase 5 Rollback...\n";

try {
    $pdo->exec("DROP TABLE IF EXISTS `password_reset_challenges`");
    echo "[-] Dropped `password_reset_challenges` table.\n";
} catch (Exception $e) {
    echo "[!] Error dropping password_reset_challenges: " . $e->getMessage() . "\n";
}

try {
    $cols = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'session_version'")->fetchAll();
    if (!empty($cols)) {
        $pdo->exec("ALTER TABLE `users` DROP COLUMN `session_version`");
        echo "[-] Dropped `session_version` from `users` table.\n";
    }
} catch (Exception $e) {
    echo "[!] Error dropping session_version: " . $e->getMessage() . "\n";
}

echo "Phase 5 Rollback completed.\n";
