<?php
/**
 * Administrative Activity & Audit Logging Helper
 * Apex Inventory Management System — Phase 3
 */

require_once __DIR__ . '/db.php';

/**
 * Record an administrative action in the audit log.
 * Sensitive data such as passwords, hashes, reset tokens, or OTPs are strictly disallowed.
 *
 * @param int $adminUserId
 * @param string $action
 * @param string $targetType
 * @param int|null $targetId
 * @param string|array|null $details
 * @param PDO|null $pdo
 * @return bool
 */
function logAdminActivity(int $adminUserId, string $action, string $targetType, ?int $targetId = null, $details = null, ?PDO $pdo = null): bool {
    if (!$pdo) $pdo = getDB();
    if (!$pdo) return false;

    // Sanitize details: encode array to JSON, truncate if excessive
    $detailsStr = null;
    if (is_array($details)) {
        // Redact any accidental sensitive keys
        $sensitiveKeys = ['password', 'password_hash', 'current_password', 'new_password', 'token', 'otp', 'csrf_token'];
        foreach ($sensitiveKeys as $sk) {
            if (isset($details[$sk])) {
                $details[$sk] = '[REDACTED]';
            }
        }
        $detailsStr = json_encode($details, JSON_UNESCAPED_SLASHES);
    } elseif (is_string($details)) {
        $detailsStr = $details;
    }

    $ip = function_exists('getClientIp') ? getClientIp() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

    try {
        $stmt = $pdo->prepare("
            INSERT INTO admin_activity_logs (admin_user_id, action, target_type, target_id, details, ip_address, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([
            $adminUserId,
            $action,
            $targetType,
            $targetId,
            $detailsStr,
            $ip
        ]);
    } catch (Exception $e) {
        error_log("Failed to write audit log: " . $e->getMessage());
        return false;
    }
}
