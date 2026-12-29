<?php
/**
 * User Login Page
 * Apex Inventory Management System
 * Phase 1 — Secure Authentication & Security Foundation
 */

require_once dirname(__DIR__) . '/config/security.php';

sendSecurityHeaders();
initSecureSession();

// If already authenticated, redirect directly to dashboard
if (isUserAuthenticated()) {
    header("Location: dashboard.php");
    exit;
}

$loginError = '';

// Handle direct form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $submittedCsrf = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (!validateCsrfToken($submittedCsrf)) {
        $loginError = 'Security validation failed (CSRF). Please refresh the page and try again.';
    } elseif (empty($email) || empty($password)) {
        $loginError = 'Please provide both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loginError = 'Invalid email or password.';
    } elseif (!checkLoginRateLimit($email)) {
        $loginError = 'Too many failed login attempts. Please try again after 15 minutes.';
    } else {
        $pdo = getDB();
        $authenticated = false;
        $user = null;

        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT id, name, email, role, session_version, password FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $row = $stmt->fetch();

                if ($row && password_verify($password, $row['password'])) {
                    $authenticated = true;
                    $user = [
                        'id'              => (int)$row['id'],
                        'name'            => $row['name'],
                        'email'           => $row['email'],
                        'role'            => $row['role'],
                        'session_version' => (int)($row['session_version'] ?? 1)
                    ];
                } elseif ($row && ($row['status'] ?? 'active') === 'active') {
                    // Check for active temporary recovery credentials
                    $tStmt = $pdo->prepare("
                        SELECT *, (expires_at < NOW()) AS is_expired 
                        FROM admin_password_resets 
                        WHERE user_id = ? AND status IN ('pending', 'verified') 
                        ORDER BY id DESC LIMIT 1
                    ");
                    $tStmt->execute([$row['id']]);
                    $tempResetRow = $tStmt->fetch(PDO::FETCH_ASSOC);

                    if ($tempResetRow) {
                        if ((int)($tempResetRow['is_expired'] ?? 0) === 1) {
                            $pdo->prepare("UPDATE admin_password_resets SET status = 'expired' WHERE id = ?")->execute([$tempResetRow['id']]);
                            recordFailedLoginAttempt($email);
                            $loginError = 'Temporary password has expired (24-hour limit exceeded). Please contact your administrator.';
                        } elseif (password_verify($password, $tempResetRow['temporary_password_hash'])) {
                            clearFailedLoginAttempts($email);
                            session_regenerate_id(true);

                            $recoveryUserData = [
                                'id'                    => (int)$row['id'],
                                'name'                  => $row['name'],
                                'email'                 => $row['email'],
                                'role'                  => $row['role'] ?? 'user',
                                'session_version'       => (int)($row['session_version'] ?? 1),
                                'is_temporary_recovery' => true,
                                'admin_recovery_id'     => (int)$tempResetRow['id']
                            ];
                            $_SESSION['user'] = $recoveryUserData;
                            $_SESSION['apex_user'] = $recoveryUserData;
                            $_SESSION['last_activity'] = time();
                            unset($_SESSION['active_business_id']);

                            // Independent owner identity verification: generate fresh 6-digit OTP
                            $otpCode = (string)random_int(100000, 999999);
                            $challengeId = bin2hex(random_bytes(32));
                            $secretKey = getRecoveryHmacKey();
                            $otpVerifier = hash_hmac('sha256', $otpCode, $secretKey);

                            sendPasswordResetOtpEmail($row['email'], $otpCode, 15);

                            $insChal = $pdo->prepare("
                                INSERT INTO password_reset_challenges 
                                (user_id, challenge_identifier, email, otp_verifier, purpose, status, failed_attempts, ip_address, expires_at, created_at)
                                VALUES (?, ?, ?, ?, 'admin_recovery_verification', 'pending', 0, ?, NOW() + INTERVAL 15 MINUTE, NOW())
                            ");
                            $insChal->execute([
                                $row['id'],
                                $challengeId,
                                $row['email'],
                                $otpVerifier,
                                getClientIp()
                            ]);

                            $pdo->prepare("UPDATE admin_password_resets SET status = 'verified', otp_challenge_id = ? WHERE id = ?")
                               ->execute([$challengeId, $tempResetRow['id']]);

                            $_SESSION['admin_recovery_challenge_id'] = $challengeId;

                            logAdminActivity((int)$row['id'], 'temporary_password_login', 'user', (int)$row['id'], [
                                'email' => $row['email'],
                                'ip'    => getClientIp()
                            ], $pdo);

                            header("Location: mandatory_change_password.php");
                            exit;
                        }
                    }
                }
            } catch (Exception $e) {
                error_log("Login query error: " . $e->getMessage());
            }
        }

        if ($authenticated && $user) {
            clearFailedLoginAttempts($email);
            session_regenerate_id(true);

            $_SESSION['user'] = $user;
            $_SESSION['apex_user'] = $user;
            $_SESSION['last_activity'] = time();

            $redirect = ($user['role'] === 'super_admin') ? 'admin_dashboard.php' : 'dashboard.php';
            header("Location: {$redirect}");
            exit;
        } else {
            recordFailedLoginAttempt($email);
            $loginError = 'Invalid email or password.';
        }
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apex Inventory Management System - Login</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Stylesheet with cache buster -->
    <link rel="stylesheet" href="css/style.css?v=<?= file_exists(__DIR__ . '/css/style.css') ? filemtime(__DIR__ . '/css/style.css') : '1.1' ?>">
</head>
<body class="light-theme">
    
    <!-- Login Screen -->
    <div id="login-container" class="login-overlay active">
        <div class="login-card">
            <div class="login-header">
                <img id="login-logo" src="images/logo.png" alt="Apex Logo" class="brand-logo-large">
                <h2>Welcome Back</h2>
                <p>Login to access your inventory portal</p>
            </div>
            <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
                <div class="alert alert-success" style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:12px 14px; border-radius:10px; font-size:0.875rem; margin-bottom:16px; text-align:center;">
                    <i data-lucide="check-circle" style="vertical-align:middle; width:16px; height:16px; margin-right:4px;"></i>
                    Password reset successfully! Please sign in with your new password.
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['recovery']) && $_GET['recovery'] === 'success'): ?>
                <div class="alert alert-success" style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:12px 14px; border-radius:10px; font-size:0.875rem; margin-bottom:16px; text-align:center;">
                    <i data-lucide="check-circle" style="vertical-align:middle; width:16px; height:16px; margin-right:4px;"></i>
                    Permanent password established successfully! Please sign in with your new password.
                </div>
            <?php endif; ?>
            <form id="login-form" method="POST" action="index.php">
                <input type="hidden" name="csrf_token" id="login-csrf-token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div class="form-group">
                    <label for="login-email">Email Address</label>
                    <div class="input-wrapper">
                        <i data-lucide="mail"></i>
                        <input type="email" id="login-email" name="email" required placeholder="admin@example.com" value="<?= htmlspecialchars($_POST['email'] ?? 'admin@example.com') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <label for="login-password" style="margin-bottom:0;">Password</label>
                        <a href="forgot_password.php" class="forgot-password-link" style="font-size:0.8125rem; color:#4f46e5; text-decoration:none; font-weight:500;">Forgot Password?</a>
                    </div>
                    <div class="input-wrapper password-wrapper" style="position: relative;">
                        <i data-lucide="lock" class="input-icon-left"></i>
                        <input type="password" id="login-password" name="password" required placeholder="••••••••" autocomplete="current-password" style="padding-right: 44px !important;">
                        <button type="button" class="toggle-password-btn" id="toggle-login-password" aria-label="Show password" title="Show password" tabindex="0" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: transparent; border: none; cursor: pointer; color: #64748b; padding: 6px; display: inline-flex; align-items: center; justify-content: center; z-index: 10; border-radius: 6px;">
                            <svg id="eye-icon-show" class="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: block; pointer-events: none;"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg id="eye-icon-hide" class="eye-off-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none; pointer-events: none;"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                </div>
                <div id="login-error" class="error-alert <?= empty($loginError) ? 'hide' : '' ?>">
                    <?= htmlspecialchars($loginError ?: 'Invalid email or password.') ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="width: 100%; margin-top: 15px;">Sign In</button>
            </form>
        </div>
    </div>

    <!-- Scripts Loader with cache busters -->
    <script src="js/common.js?v=<?= file_exists(__DIR__ . '/js/common.js') ? filemtime(__DIR__ . '/js/common.js') : '1.1' ?>"></script>
    <script src="js/login.js?v=<?= file_exists(__DIR__ . '/js/login.js') ? filemtime(__DIR__ . '/js/login.js') : '1.1' ?>"></script>
</body>
</html>
