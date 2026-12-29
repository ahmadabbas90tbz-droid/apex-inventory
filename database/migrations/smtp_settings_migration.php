<?php
/**
 * Apex Inventory Management System
 * Super Admin SMTP Settings Migration
 */

require_once dirname(__DIR__, 2) . '/config/db.php';

$pdo = getDB();
if (!$pdo) {
    die("Database connection failed.\n");
}

echo "Beginning SMTP Settings Migration...\n";

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS `smtp_settings` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `smtp_enabled` TINYINT(1) NOT NULL DEFAULT 0,
        `smtp_host` VARCHAR(255) NOT NULL DEFAULT '',
        `smtp_port` INT UNSIGNED NOT NULL DEFAULT 587,
        `smtp_username` VARCHAR(255) NOT NULL DEFAULT '',
        `smtp_password_encrypted` TEXT NULL,
        `encryption_type` ENUM('tls', 'ssl', 'none') NOT NULL DEFAULT 'tls',
        `sender_email` VARCHAR(255) NOT NULL DEFAULT '',
        `sender_name` VARCHAR(255) NOT NULL DEFAULT 'Apex Inventory',
        `reply_to_email` VARCHAR(255) NULL,
        `last_test_status` ENUM('success', 'failed', 'never_tested') NOT NULL DEFAULT 'never_tested',
        `last_test_message` TEXT NULL,
        `last_tested_at` DATETIME NULL,
        `updated_by` BIGINT UNSIGNED NULL,
        `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_smtp_updated_by` (`updated_by`),
        CONSTRAINT `fk_smtp_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($sql);
    echo "[+] Created `smtp_settings` table successfully.\n";

    // Insert initial row if not already present, seeded with defaults from .env
    $count = (int)$pdo->query("SELECT COUNT(*) FROM smtp_settings")->fetchColumn();
    if ($count === 0) {
        $envFile = dirname(__DIR__, 2) . '/.env';
        $env = [];
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '#') === 0) continue;
                if (strpos($line, '=') !== false) {
                    list($k, $v) = explode('=', $line, 2);
                    $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
                }
            }
        }

        $host = $env['MAIL_HOST'] ?? '127.0.0.1';
        $port = (int)($env['MAIL_PORT'] ?? 1025);
        $username = ($env['MAIL_USERNAME'] ?? '') === 'null' ? '' : ($env['MAIL_USERNAME'] ?? '');
        $senderEmail = $env['MAIL_FROM_ADDRESS'] ?? 'noreply@apexinventory.com';
        $senderName = $env['MAIL_FROM_NAME'] ?? 'Apex Inventory';
        $encryption = in_array(strtolower($env['MAIL_ENCRYPTION'] ?? ''), ['tls', 'ssl', 'none']) ? strtolower($env['MAIL_ENCRYPTION']) : 'tls';

        $stmt = $pdo->prepare("
            INSERT INTO `smtp_settings` 
            (`smtp_enabled`, `smtp_host`, `smtp_port`, `smtp_username`, `smtp_password_encrypted`, `encryption_type`, `sender_email`, `sender_name`, `last_test_status`)
            VALUES (1, ?, ?, ?, NULL, ?, ?, ?, 'never_tested')
        ");
        $stmt->execute([$host, $port, $username, $encryption, $senderEmail, $senderName]);
        echo "[+] Seeded initial platform SMTP settings row.\n";
    }

} catch (Exception $e) {
    die("Error migrating smtp_settings: " . $e->getMessage() . "\n");
}

echo "SMTP Settings Migration completed successfully!\n";
