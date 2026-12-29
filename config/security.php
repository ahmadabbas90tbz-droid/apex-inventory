<?php
/**
 * Apex Inventory Management System
 * Phase 1 — Secure Authentication & Security Foundation
 * 
 * Provides centralized session management, rate limiting,
 * CSRF protection, security headers, and authentication enforcement.
 */

if (!defined('APEX_SECURITY_LOADED')) {
    define('APEX_SECURITY_LOADED', true);

    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/business.php';
    require_once __DIR__ . '/audit.php';
    require_once __DIR__ . '/mail.php';

    // 1. Send Security Headers
    function sendSecurityHeaders() {
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('X-XSS-Protection: 1; mode=block');
            header('Referrer-Policy: strict-origin-when-cross-origin');
        }
    }

    // 2. Secure Session Initialization
    function initSecureSession() {
        if (session_status() === PHP_SESSION_NONE) {
            $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
                     || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

            session_set_cookie_params([
                'lifetime' => 0,                  // Session cookie lasts until browser is closed
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isSecure,          // Secure only when HTTPS is active
                'httponly' => true,               // Prevent JavaScript access to session cookie
                'samesite' => 'Lax'               // Prevent CSRF via cross-site requests
            ]);

            session_start();
        }

        // Enforce 2-hour (7200s) idle session timeout
        if (isset($_SESSION['user']) || isset($_SESSION['apex_user'])) {
            $now = time();
            $maxIdle = 7200; // 2 hours
            if (isset($_SESSION['last_activity']) && ($now - $_SESSION['last_activity'] > $maxIdle)) {
                // Session expired due to inactivity
                terminateSession();
                return false;
            }
            $_SESSION['last_activity'] = $now;
        }

        return true;
    }

    // 3. Complete Session Invalidation
    function terminateSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        @session_destroy();
    }

    // 4. CSRF Protection
    function getCsrfToken() {
        if (session_status() === PHP_SESSION_NONE) {
            initSecureSession();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function validateCsrfToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            initSecureSession();
        }
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (empty($sessionToken) || empty($token)) {
            return false;
        }
        return hash_equals($sessionToken, (string)$token);
    }

    // 5. Authentication & Authorization Checks
    function verifySessionVersion(?PDO $pdo = null): bool {
        $user = $_SESSION['user'] ?? $_SESSION['apex_user'] ?? null;
        if (empty($user) || empty($user['id'])) {
            return false;
        }

        static $checked = [];
        $userId = (int)$user['id'];
        if (isset($checked[$userId])) {
            return $checked[$userId];
        }

        if (!$pdo) {
            if (function_exists('getDB')) {
                $pdo = getDB();
            }
        }
        if (!$pdo) {
            return true; // Fail safe if DB connection temporarily unavailable
        }

        try {
            $stmt = $pdo->prepare("SELECT session_version, status FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $dbUser = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$dbUser || ($dbUser['status'] ?? 'active') !== 'active') {
                $checked[$userId] = false;
                terminateSession();
                return false;
            }

            $currentVer = (int)($dbUser['session_version'] ?? 1);
            $sessionVer = isset($user['session_version']) ? (int)$user['session_version'] : 1;

            if ($currentVer !== $sessionVer) {
                $checked[$userId] = false;
                terminateSession();
                return false;
            }

            $checked[$userId] = true;
            return true;
        } catch (Exception $e) {
            return true;
        }
    }

    function getAuthenticatedUser() {
        if (session_status() === PHP_SESSION_NONE) {
            initSecureSession();
        }
        return $_SESSION['user'] ?? $_SESSION['apex_user'] ?? null;
    }

    function isUserAuthenticated() {
        $user = getAuthenticatedUser();
        if (empty($user) || empty($user['id'])) {
            return false;
        }
        return verifySessionVersion();
    }

    function requireUserAuth() {
        sendSecurityHeaders();
        initSecureSession();

        if (!isUserAuthenticated()) {
            header("Location: index.php");
            exit;
        }

        requireFullAuthenticatedSession();
    }

    function isTemporaryRecoverySession(): bool {
        $user = getAuthenticatedUser();
        return !empty($user['is_temporary_recovery']);
    }

    function requireFullAuthenticatedSession() {
        if (isTemporaryRecoverySession()) {
            if (!defined('APEX_MANDATORY_PASSWORD_CHANGE_PAGE')) {
                header("Location: mandatory_change_password.php");
                exit;
            }
        }
    }

    function requireApiAuthentication() {
        sendSecurityHeaders();
        initSecureSession();

        if (!isUserAuthenticated()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => 'Unauthenticated',
                'message' => 'Your session has expired or you are not logged in.'
            ]);
            exit;
        }

        if (isTemporaryRecoverySession()) {
            $uri = $_SERVER['REQUEST_URI'] ?? '';
            if (strpos($uri, '/api/admin-recovery') === false && strpos($uri, '/api/logout') === false && strpos($uri, '/api/me') === false) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'code'    => 'TEMPORARY_RECOVERY_RESTRICTED',
                    'error'   => 'Forbidden',
                    'message' => 'Temporary password recovery session restricted. You must complete mandatory password reset before accessing business operations.'
                ]);
                exit;
            }
        }
    }

    function requireUserRole($role) {
        $user = getAuthenticatedUser();
        if (!$user || ($user['role'] !== $role && $user['role'] !== 'super_admin' && $user['role'] !== 'Super Admin')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => 'Forbidden',
                'message' => 'You do not have permission to perform this action.'
            ]);
            exit;
        }
    }

    // 6. Login Rate Limiting (Brute-Force Protection)
    function getClientIp() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($parts[0]);
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }

    function checkLoginRateLimit($email) {
        $pdo = getDB();
        if (!$pdo) return true; // Fail open only if database unavailable

        $ip = getClientIp();
        $window = 15; // 15 minutes window
        $maxAttempts = 5; // Max 5 failed attempts

        // Delete old attempts older than 24 hours (cleanup)
        try {
            $pdo->query("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        } catch (Exception $e) {}

        // Check attempts by IP or Email in the last 15 minutes
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM login_attempts 
            WHERE (ip_address = ? OR email = ?) 
              AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
        $stmt->execute([$ip, $email, $window]);
        $attempts = (int)$stmt->fetchColumn();

        return ($attempts < $maxAttempts);
    }

    function recordFailedLoginAttempt($email) {
        $pdo = getDB();
        if (!$pdo) return;

        $ip = getClientIp();
        try {
            $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, email, attempted_at) VALUES (?, ?, NOW())");
            $stmt->execute([$ip, $email]);
        } catch (Exception $e) {
            error_log("Failed to record login attempt: " . $e->getMessage());
        }
    }

    function clearFailedLoginAttempts($email) {
        $pdo = getDB();
        if (!$pdo) return;

        $ip = getClientIp();
        try {
            $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? OR email = ?");
            $stmt->execute([$ip, $email]);
        } catch (Exception $e) {
            error_log("Failed to clear login attempts: " . $e->getMessage());
        }
    }

    // 7. HMAC Secret Key for Recovery Challenges (Phase 5)
    function getRecoveryHmacKey(): string {
        static $key = null;
        if ($key !== null) return $key;

        $envFile = dirname(__DIR__) . '/.env';
        if (file_exists($envFile)) {
            $content = file_get_contents($envFile);
            if (preg_match('/^APP_KEY=(.+)$/m', $content, $m)) {
                $raw = trim($m[1], " \t\n\r\0\x0B\"'");
                if (!empty($raw)) {
                    $key = hash('sha256', $raw);
                    return $key;
                }
            }
        }

        $secretPath = dirname(__DIR__) . '/storage/recovery_secret.key';
        if (file_exists($secretPath)) {
            $key = trim(file_get_contents($secretPath));
        } else {
            $dir = dirname($secretPath);
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $key = bin2hex(random_bytes(32));
            @file_put_contents($secretPath, $key);
        }
        return $key;
    }

    // 8. OTP Rate Limiting & Cooldown Protection (Phase 5)
    function checkOtpRateLimit(string $email, string $ip, ?PDO $pdo = null): array {
        if (!$pdo) $pdo = getDB();
        if (!$pdo) return ['allowed' => true, 'error' => null];

        // 1. Account-level Cooldown: Reject if a challenge was created for this email within the last 60 seconds
        if (!empty($email)) {
            $cdStmt = $pdo->prepare("
                SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
                FROM password_reset_challenges
                WHERE email = ?
                ORDER BY id DESC LIMIT 1
            ");
            $cdStmt->execute([$email]);
            $row = $cdStmt->fetch(PDO::FETCH_ASSOC);
            if ($row && $row['elapsed'] !== null && (int)$row['elapsed'] < 60) {
                $remaining = 60 - (int)$row['elapsed'];
                return [
                    'allowed'   => false,
                    'cooldown'  => true,
                    'remaining' => $remaining,
                    'error'     => "Please wait {$remaining} seconds before requesting another verification code."
                ];
            }

            // 2. Account-level Window limit: Max 3 requests in the last 15 minutes for this email
            $winStmt = $pdo->prepare("
                SELECT COUNT(*) FROM password_reset_challenges
                WHERE email = ?
                  AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
            ");
            $winStmt->execute([$email]);
            $count = (int)$winStmt->fetchColumn();
            if ($count >= 3) {
                return [
                    'allowed'   => false,
                    'cooldown'  => false,
                    'remaining' => 900,
                    'error'     => "Too many reset requests for this account. Please try again after 15 minutes."
                ];
            }
        }

        // 3. IP-level flood protection: Max 20 requests in 15 minutes per IP
        if (!empty($ip)) {
            $ipStmt = $pdo->prepare("
                SELECT COUNT(*) FROM password_reset_challenges
                WHERE ip_address = ?
                  AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
            ");
            $ipStmt->execute([$ip]);
            $ipCount = (int)$ipStmt->fetchColumn();
            if ($ipCount >= 20) {
                return [
                    'allowed'   => false,
                    'cooldown'  => false,
                    'remaining' => 900,
                    'error'     => "Too many requests from this network. Please try again later."
                ];
            }
        }

        return ['allowed' => true, 'error' => null];
    }

    // 9. Generate Secure Temporary Password (Phase 6)
    function generateSecureTemporaryPassword(): string {
        $charsUpper   = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $charsLower   = 'abcdefghjkmnpqrstuvwxyz';
        $charsNum     = '23456789';
        $charsSpecial = '!@#$%&*';

        $passChars = [];
        for ($i = 0; $i < 4; $i++) $passChars[] = $charsUpper[random_int(0, strlen($charsUpper) - 1)];
        for ($i = 0; $i < 4; $i++) $passChars[] = $charsLower[random_int(0, strlen($charsLower) - 1)];
        for ($i = 0; $i < 4; $i++) $passChars[] = $charsNum[random_int(0, strlen($charsNum) - 1)];
        for ($i = 0; $i < 2; $i++) $passChars[] = $charsSpecial[random_int(0, strlen($charsSpecial) - 1)];
        
        $all = $charsUpper . $charsLower . $charsNum;
        for ($i = 0; $i < 2; $i++) $passChars[] = $all[random_int(0, strlen($all) - 1)];

        // Fisher-Yates cryptographically secure shuffle
        for ($i = count($passChars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            $tmp = $passChars[$i];
            $passChars[$i] = $passChars[$j];
            $passChars[$j] = $tmp;
        }

        $str = implode('', $passChars);
        return 'Apex-' . substr($str, 0, 4) . '-' . substr($str, 4, 4) . '-' . substr($str, 8, 4) . substr($str, 12);
    }

    // 10. Server-Side SMTP Credential Encryption (AES-256-GCM)
    function getSmtpEncryptionKey(): string {
        static $key = null;
        if ($key !== null) return $key;

        $envFile = dirname(__DIR__) . '/.env';
        if (file_exists($envFile)) {
            $content = file_get_contents($envFile);
            if (preg_match('/^SMTP_ENCRYPTION_KEY=(.+)$/m', $content, $m)) {
                $raw = trim($m[1], " \t\n\r\0\x0B\"'");
                if (!empty($raw)) {
                    $key = hash('sha256', 'smtp_credential_enc:' . $raw, true);
                    return $key;
                }
            }
            if (preg_match('/^APP_KEY=(.+)$/m', $content, $m)) {
                $raw = trim($m[1], " \t\n\r\0\x0B\"'");
                if (!empty($raw)) {
                    $key = hash('sha256', 'smtp_credential_enc:' . $raw, true);
                    return $key;
                }
            }
        }

        $secretPath = dirname(__DIR__) . '/storage/smtp_secret.key';
        if (file_exists($secretPath)) {
            $raw = trim(file_get_contents($secretPath));
            $key = hash('sha256', 'smtp_credential_enc:' . $raw, true);
        } else {
            $dir = dirname($secretPath);
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $raw = bin2hex(random_bytes(32));
            @file_put_contents($secretPath, $raw);
            $key = hash('sha256', 'smtp_credential_enc:' . $raw, true);
        }
        return $key;
    }

    /**
     * Authenticated AES-256-GCM encryption for sensitive SMTP credentials
     */
    function encryptSmtpCredential(string $plaintext): string {
        $key = getSmtpEncryptionKey();
        if (empty($key)) {
            throw new RuntimeException("Server-side SMTP encryption key is missing.");
        }
        $iv = random_bytes(12); // standard 96-bit IV for GCM
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ciphertext === false) {
            throw new RuntimeException("Encryption failure in AES-256-GCM.");
        }
        return base64_encode(json_encode([
            'c' => base64_encode($ciphertext),
            'i' => base64_encode($iv),
            't' => base64_encode($tag),
            'v' => 1
        ]));
    }

    /**
     * Authenticated AES-256-GCM decryption for sensitive SMTP credentials
     */
    function decryptSmtpCredential(?string $payload): ?string {
        if (empty($payload)) return null;
        $decoded = base64_decode($payload, true);
        if (!$decoded) return null;
        $data = json_decode($decoded, true);
        if (!is_array($data) || !isset($data['c'], $data['i'], $data['t'])) return null;

        $key = getSmtpEncryptionKey();
        if (empty($key)) return null;

        $ciphertext = base64_decode($data['c']);
        $iv = base64_decode($data['i']);
        $tag = base64_decode($data['t']);

        $decrypted = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return ($decrypted !== false) ? $decrypted : null;
    }
}
