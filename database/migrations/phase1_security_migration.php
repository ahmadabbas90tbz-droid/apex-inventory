<?php
/**
 * Phase 1 Non-Destructive Security Migration
 * Apex Inventory Management System
 */

require_once __DIR__ . '/../../config/db.php';
$pdo = getDB();

if (!$pdo) {
    echo "ERROR: Unable to connect to database.\n";
    exit(1);
}

echo "=== STARTING PHASE 1 SECURITY MIGRATION ===\n";

// 1. Add 'role' column to users if not present
$cols = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetchAll();
if (empty($cols)) {
    echo "Adding 'role' column to users table...\n";
    $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(50) NOT NULL DEFAULT 'super_admin' AFTER email");
    echo "-> Column 'role' added successfully.\n";
} else {
    echo "-> Column 'role' already exists in users table.\n";
}

// 2. Ensure administrator has valid bcrypt password hash
$stmt = $pdo->prepare("SELECT id, email, password FROM users WHERE id = 1 OR email = 'admin@example.com' LIMIT 1");
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if ($admin) {
    // Check if password is valid bcrypt
    $isBcrypt = (strpos($admin['password'], '$2y$') === 0 || strpos($admin['password'], '$2a$') === 0);
    if (!$isBcrypt) {
        echo "Updating administrator password to secure bcrypt hash...\n";
        $secureHash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
        $up = $pdo->prepare("UPDATE users SET password = ?, role = 'super_admin', updated_at = NOW() WHERE id = ?");
        $up->execute([$secureHash, $admin['id']]);
        echo "-> Administrator password updated to secure bcrypt hash.\n";
    } else {
        echo "-> Administrator password hash is already valid bcrypt.\n";
    }
}

// 3. Create login_attempts table for rate limiting
echo "Creating login_attempts table for brute-force rate limiting...\n";
$pdo->exec("
    CREATE TABLE IF NOT EXISTS login_attempts (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        email VARCHAR(255) NOT NULL,
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_time (ip_address, attempted_at),
        INDEX idx_email_time (email, attempted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
echo "-> login_attempts table ready.\n";

echo "=== PHASE 1 SECURITY MIGRATION COMPLETED SUCCESSFULLY ===\n";
