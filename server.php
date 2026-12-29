<?php
/**
 * Apex Inventory Management System — Universal PHP Backend & Database API Server
 * Connects directly to MySQL inventory_db via PDO.
 * Serves all REST API endpoints and static frontend assets from public/
 */

require_once __DIR__ . '/config/security.php';
sendSecurityHeaders();
initSecureSession();

// 1. Load Environment Settings (.env)
$env = [];
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val, " \t\n\r\0\x0B\"'");
            $env[$key] = $val;
        }
    }
}

// Database Credentials
$dbHost = $env['DB_HOST'] ?? '127.0.0.1';
$dbPort = $env['DB_PORT'] ?? '3306';
$dbName = $env['DB_DATABASE'] ?? 'inventory_db';
$dbUser = $env['DB_USERNAME'] ?? 'root';
$dbPass = $env['DB_PASSWORD'] ?? '';

// Establish PDO MySQL Connection
function getDB() {
    global $dbHost, $dbPort, $dbName, $dbUser, $dbPass;
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Database connection failed',
                'message' => $e->getMessage()
            ]);
            exit;
        }
    }
    return $pdo;
}

// 2. Request Parsing
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Handle CORS
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($origin)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header("Access-Control-Allow-Credentials: true");
} else {
    header("Access-Control-Allow-Origin: *");
}
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN");
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Serve Static Frontend Files if requested
$publicDir = __DIR__ . '/public';

// Normalize root to /index.html
if ($uri === '/' || $uri === '') {
    $uri = '/index.html';
}

$staticFilePath = $publicDir . $uri;

// If URI is NOT an API request and points to an existing file in public/
if (strpos($uri, '/api') !== 0 && file_exists($staticFilePath) && !is_dir($staticFilePath)) {
    $mimeMap = [
        'html' => 'text/html; charset=UTF-8',
        'htm'  => 'text/html; charset=UTF-8',
        'css'  => 'text/css; charset=UTF-8',
        'js'   => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'ttf'  => 'font/ttf',
    ];
    $ext = strtolower(pathinfo($staticFilePath, PATHINFO_EXTENSION));
    $contentType = $mimeMap[$ext] ?? mime_content_type($staticFilePath) ?: 'application/octet-stream';
    header("Content-Type: {$contentType}");
    readfile($staticFilePath);
    exit;
}

// If URI is not API and file not found, try appending .html in public/
if (strpos($uri, '/api') !== 0 && file_exists($staticFilePath . '.html')) {
    header("Content-Type: text/html; charset=UTF-8");
    readfile($staticFilePath . '.html');
    exit;
}

// Helper: Read JSON payload
function getJsonInput() {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?: [];
}

// Helper: JSON Response
function sendJson($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data);
    exit;
}

// ==========================================================
// API ROUTING
// ==========================================================

// Check if route matches /api/...
$apiPos = strpos($uri, '/api');
if ($apiPos !== false) {
    $db = getDB();
    $apiPath = substr($uri, $apiPos + 4); // strip everything up to '/api'

    // Status check
    if ($apiPath === '/status' && $method === 'GET') {
        sendJson([
            'status' => 'online',
            'app_name' => 'Apex Inventory Laravel API',
            'version' => '1.0.0',
            'database' => 'MySQL Connected (inventory_db)'
        ]);
    }

    // ---------------- AUTH ----------------
    if ($apiPath === '/login' && $method === 'POST') {
        $input = getJsonInput();
        $email = trim($input['email'] ?? '');
        $password = trim($input['password'] ?? '');

        if (empty($email) || empty($password)) {
            sendJson(['success' => false, 'message' => 'Please provide both email and password.'], 400);
        }

        if (!checkLoginRateLimit($email)) {
            sendJson([
                'success' => false,
                'message' => 'Too many failed login attempts. Please try again after 15 minutes.'
            ], 429);
        }

        $stmt = $db->prepare("SELECT id, name, email, role, session_version, password FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            clearFailedLoginAttempts($email);
            session_regenerate_id(true);

            $authUserData = [
                'id'              => (int)$user['id'],
                'name'            => $user['name'],
                'email'           => $user['email'],
                'role'            => $user['role'] ?? 'super_admin',
                'session_version' => (int)($user['session_version'] ?? 1)
            ];
            $_SESSION['user'] = $authUserData;
            $_SESSION['apex_user'] = $authUserData;
            $_SESSION['last_activity'] = time();

            // Establish active business context
            $businesses = getUserBusinesses((int)$user['id'], $db);
            $activeBus = null;
            if (!empty($businesses)) {
                $_SESSION['active_business_id'] = (int)$businesses[0]['id'];
                $activeBus = $businesses[0];
            } else {
                unset($_SESSION['active_business_id']);
            }

            sendJson([
                'success'    => true,
                'message'    => 'Logged in successfully.',
                'user'       => $authUserData,
                'business'   => $activeBus,
                'businesses' => $businesses,
                'redirect'   => ($authUserData['role'] === 'super_admin') ? 'admin_dashboard.php' : 'dashboard.php',
                'csrf_token' => getCsrfToken()
            ]);
        } else {
            // Phase 6: Check for active temporary recovery credentials
            $tempAuth = false;
            $tempResetRow = null;
            if ($user && ($user['status'] ?? 'active') === 'active') {
                $tStmt = $db->prepare("
                    SELECT *, (expires_at < NOW()) AS is_expired 
                    FROM admin_password_resets 
                    WHERE user_id = ? AND status IN ('pending', 'verified') 
                    ORDER BY id DESC LIMIT 1
                ");
                $tStmt->execute([$user['id']]);
                $tempResetRow = $tStmt->fetch(PDO::FETCH_ASSOC);

                if ($tempResetRow) {
                    if ((int)($tempResetRow['is_expired'] ?? 0) === 1) {
                        $db->prepare("UPDATE admin_password_resets SET status = 'expired' WHERE id = ?")->execute([$tempResetRow['id']]);
                        recordFailedLoginAttempt($email);
                        sendJson([
                            'success' => false,
                            'code'    => 'EXPIRED_TEMPORARY_PASSWORD',
                            'message' => 'Temporary password has expired (24-hour limit exceeded). Please contact your administrator.'
                        ], 401);
                    }

                    if (password_verify($password, $tempResetRow['temporary_password_hash'])) {
                        $tempAuth = true;
                    }
                }
            }

            if ($tempAuth && $tempResetRow) {
                clearFailedLoginAttempts($email);
                session_regenerate_id(true);

                // Establish strictly RESTRICTED temporary recovery session (NO business access)
                $recoveryUserData = [
                    'id'                    => (int)$user['id'],
                    'name'                  => $user['name'],
                    'email'                 => $user['email'],
                    'role'                  => $user['role'] ?? 'user',
                    'session_version'       => (int)($user['session_version'] ?? 1),
                    'is_temporary_recovery' => true,
                    'admin_recovery_id'     => (int)$tempResetRow['id']
                ];
                $_SESSION['user'] = $recoveryUserData;
                $_SESSION['apex_user'] = $recoveryUserData;
                $_SESSION['last_activity'] = time();
                unset($_SESSION['active_business_id']);

                // Independent owner identity verification: generate a fresh 6-digit OTP
                $otpCode = (string)random_int(100000, 999999);
                $challengeId = bin2hex(random_bytes(32));
                $secretKey = getRecoveryHmacKey();
                $otpVerifier = hash_hmac('sha256', $otpCode, $secretKey);

                sendPasswordResetOtpEmail($user['email'], $otpCode, 15);

                $insChal = $db->prepare("
                    INSERT INTO password_reset_challenges 
                    (user_id, challenge_identifier, email, otp_verifier, purpose, status, failed_attempts, ip_address, expires_at, created_at)
                    VALUES (?, ?, ?, ?, 'admin_recovery_verification', 'pending', 0, ?, NOW() + INTERVAL 15 MINUTE, NOW())
                ");
                $insChal->execute([
                    $user['id'],
                    $challengeId,
                    $user['email'],
                    $otpVerifier,
                    getClientIp()
                ]);

                $db->prepare("UPDATE admin_password_resets SET status = 'verified', otp_challenge_id = ? WHERE id = ?")
                   ->execute([$challengeId, $tempResetRow['id']]);

                $_SESSION['admin_recovery_challenge_id'] = $challengeId;

                logAdminActivity((int)$user['id'], 'temporary_password_login', 'user', (int)$user['id'], [
                    'email' => $user['email'],
                    'ip'    => getClientIp()
                ], $db);

                sendJson([
                    'success'                  => true,
                    'requires_password_change' => true,
                    'is_temporary_recovery'    => true,
                    'message'                  => 'Temporary password accepted. For security, a verification code has been dispatched to your registered email to confirm account ownership.',
                    'redirect'                 => 'mandatory_change_password.php',
                    'challenge_id'             => $challengeId,
                    'csrf_token'               => getCsrfToken()
                ]);
            }

            recordFailedLoginAttempt($email);
            sendJson([
                'success' => false,
                'message' => 'Invalid email or password.'
            ], 401);
        }
    }

    if ($apiPath === '/logout' && $method === 'POST') {
        terminateSession();
        sendJson([
            'success' => true,
            'message' => 'Logged out successfully.'
        ]);
    }

    if ($apiPath === '/me' && $method === 'GET') {
        if (isUserAuthenticated()) {
            $user = getAuthenticatedUser();
            $curBus = getCurrentBusiness($db);
            $businesses = getUserBusinesses((int)$user['id'], $db);

            sendJson([
                'authenticated'   => true,
                'user'            => $user,
                'active_business' => $curBus,
                'businesses'      => $businesses,
                'csrf_token'      => getCsrfToken()
            ]);
        } else {
            sendJson(['authenticated' => false]);
        }
    }

    // =============================================================
    // PUBLIC INVITATION ENDPOINTS (Phase 4)
    // =============================================================
    if ($apiPath === '/invitations/validate' && $method === 'GET') {
        $token = trim($_GET['token'] ?? '');
        if (strlen($token) < 16) {
            sendJson(['success' => false, 'valid' => false, 'code' => 'INVALID', 'message' => 'Invitation token is missing or invalid.'], 400);
        }

        $tokenHash = hash('sha256', $token);
        $stmt = $db->prepare("
            SELECT i.*, (i.expires_at < NOW()) as is_expired, b.business_name, b.status as business_status, b.onboarding_status, b.owner_name, b.currency, b.timezone
            FROM business_invitations i
            JOIN businesses b ON i.business_id = b.id
            WHERE i.token_hash = ?
            LIMIT 1
        ");
        $stmt->execute([$tokenHash]);
        $inv = $stmt->fetch();

        if (!$inv) {
            sendJson(['success' => false, 'valid' => false, 'code' => 'INVALID', 'message' => 'Invalid or expired invitation link.'], 404);
        }

        if ($inv['status'] === 'revoked') {
            sendJson(['success' => false, 'valid' => false, 'code' => 'REVOKED', 'message' => 'This invitation has been revoked by the system administrator.'], 400);
        }

        if ($inv['status'] === 'accepted') {
            sendJson(['success' => false, 'valid' => false, 'code' => 'ACCEPTED', 'message' => 'This invitation has already been accepted. Please sign in to your account.'], 400);
        }

        if ($inv['status'] === 'expired' || !empty($inv['is_expired']) || strtotime($inv['expires_at']) < time()) {
            if ($inv['status'] !== 'expired') {
                $db->prepare("UPDATE business_invitations SET status = 'expired' WHERE id = ?")->execute([$inv['id']]);
            }
            sendJson(['success' => false, 'valid' => false, 'code' => 'EXPIRED', 'message' => 'This invitation expired after 48 hours. Please contact your administrator for a new link.'], 400);
        }

        if ($inv['business_status'] === 'suspended') {
            sendJson(['success' => false, 'valid' => false, 'code' => 'BUSINESS_SUSPENDED', 'message' => 'The business account associated with this invitation is currently suspended.'], 403);
        }

        // Check if invited email belongs to an existing registered user
        $uStmt = $db->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
        $uStmt->execute([$inv['invited_email']]);
        $existingUser = $uStmt->fetch();

        $isCurrentUser = false;
        if (isUserAuthenticated()) {
            $sessUser = getAuthenticatedUser();
            if (strtolower($sessUser['email'] ?? '') === strtolower($inv['invited_email'])) {
                $isCurrentUser = true;
            }
        }

        sendJson([
            'success'          => true,
            'valid'            => true,
            'business_name'    => $inv['business_name'],
            'invited_email'    => $inv['invited_email'],
            'owner_name'       => $inv['owner_name'],
            'user_exists'      => (bool)$existingUser,
            'is_current_user'  => $isCurrentUser,
            'csrf_token'       => getCsrfToken()
        ]);
    }

    if ($apiPath === '/invitations/accept' && $method === 'POST') {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
        if (!validateCsrfToken($csrfToken)) {
            sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
        }

        $input = getJsonInput();
        $token = trim($input['token'] ?? '');
        $name = trim($input['name'] ?? '');
        $password = $input['password'] ?? '';
        $passwordConfirm = $input['password_confirm'] ?? '';

        if (strlen($token) < 16) {
            sendJson(['success' => false, 'message' => 'Valid invitation token is required.'], 400);
        }

        $tokenHash = hash('sha256', $token);

        try {
            $db->beginTransaction();

            // Row-level lock to prevent concurrent acceptance race conditions
            $stmt = $db->prepare("
                SELECT i.*, (i.expires_at < NOW()) as is_expired, b.business_name, b.status as business_status, b.onboarding_status, b.owner_name
                FROM business_invitations i
                JOIN businesses b ON i.business_id = b.id
                WHERE i.token_hash = ?
                FOR UPDATE
            ");
            $stmt->execute([$tokenHash]);
            $inv = $stmt->fetch();

            if (!$inv) {
                if ($db->inTransaction()) $db->rollBack();
                sendJson(['success' => false, 'message' => 'Invalid or expired invitation link.'], 404);
            }

            if ($inv['status'] !== 'pending') {
                if ($db->inTransaction()) $db->rollBack();
                sendJson(['success' => false, 'message' => "This invitation has already been {$inv['status']}."], 400);
            }

            if (!empty($inv['is_expired']) || strtotime($inv['expires_at']) < time()) {
                $db->prepare("UPDATE business_invitations SET status = 'expired' WHERE id = ?")->execute([$inv['id']]);
                if ($db->inTransaction()) $db->commit();
                sendJson(['success' => false, 'message' => 'This invitation expired after 48 hours.'], 400);
            }

            if ($inv['business_status'] === 'suspended') {
                if ($db->inTransaction()) $db->rollBack();
                sendJson(['success' => false, 'message' => 'The business associated with this invitation is suspended.'], 403);
            }

            $invitedEmail = $inv['invited_email'];
            $businessId   = (int)$inv['business_id'];

            // Check if user exists
            $uStmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $uStmt->execute([$invitedEmail]);
            $existingUser = $uStmt->fetch();

            $userId = null;
            $userName = '';
            $userRole = 'user';

            if ($existingUser) {
                // User already exists.
                // Verify credentials or active authenticated session
                $authenticatedAsThisUser = false;
                if (isUserAuthenticated()) {
                    $curSess = getAuthenticatedUser();
                    if (strtolower($curSess['email'] ?? '') === strtolower($invitedEmail)) {
                        $authenticatedAsThisUser = true;
                    }
                }

                if (!$authenticatedAsThisUser) {
                    if (empty($password)) {
                        if ($db->inTransaction()) $db->rollBack();
                        sendJson(['success' => false, 'message' => 'Please provide your existing account password to confirm acceptance.'], 422);
                    }
                    if (!password_verify($password, $existingUser['password'])) {
                        if ($db->inTransaction()) $db->rollBack();
                        sendJson(['success' => false, 'message' => 'Incorrect password for existing account.'], 401);
                    }
                }

                $userId = (int)$existingUser['id'];
                $userName = $existingUser['name'];
                $userRole = $existingUser['role'];
            } else {
                // New user - must create private password
                if (strlen($password) < 12) {
                    if ($db->inTransaction()) $db->rollBack();
                    sendJson(['success' => false, 'message' => 'Password must be at least 12 characters long.'], 422);
                }
                if ($password !== $passwordConfirm) {
                    if ($db->inTransaction()) $db->rollBack();
                    sendJson(['success' => false, 'message' => 'Passwords do not match.'], 422);
                }

                $userName = $name ?: ($inv['owner_name'] ?: 'Business Owner');
                $pwHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                $insU = $db->prepare("
                    INSERT INTO users (name, email, password, role, status, created_at, updated_at)
                    VALUES (?, ?, ?, 'user', 'active', NOW(), NOW())
                ");
                $insU->execute([$userName, $invitedEmail, $pwHash]);
                $userId = (int)$db->lastInsertId();

                logAdminActivity($userId, 'user_created', 'user', $userId, "Business owner account created via invitation for {$invitedEmail}", $db);
            }

            // Establish business_users membership if not present
            $memCheck = $db->prepare("SELECT id FROM business_users WHERE business_id = ? AND user_id = ? LIMIT 1");
            $memCheck->execute([$businessId, $userId]);
            if (!$memCheck->fetch()) {
                $insMem = $db->prepare("
                    INSERT INTO business_users (business_id, user_id, role, status, created_at, updated_at)
                    VALUES (?, ?, 'owner', 'active', NOW(), NOW())
                ");
                $insMem->execute([$businessId, $userId]);
            }

            // Invalidate/Accept invitation atomically
            $updInv = $db->prepare("UPDATE business_invitations SET status = 'accepted', accepted_at = NOW() WHERE id = ?");
            $updInv->execute([$inv['id']]);

            // Update business onboarding status
            $updBus = $db->prepare("
                UPDATE businesses 
                SET onboarding_status = 'invitation_accepted', owner_email = ?, owner_name = ?
                WHERE id = ?
            ");
            $updBus->execute([$invitedEmail, $userName, $businessId]);

            logAdminActivity($userId, 'invitation_accepted', 'business_invitation', (int)$inv['id'], "Invitation accepted by {$invitedEmail} for business {$inv['business_name']}", $db);

            $db->commit();

            // Establish secure session
            session_regenerate_id(true);
            $authData = [
                'id'    => $userId,
                'name'  => $userName,
                'email' => $invitedEmail,
                'role'  => $userRole
            ];
            $_SESSION['user'] = $authData;
            $_SESSION['apex_user'] = $authData;
            $_SESSION['active_business_id'] = $businessId;
            $_SESSION['last_activity'] = time();

            sendJson([
                'success'    => true,
                'message'    => 'Invitation accepted successfully! Welcome to Apex Inventory.',
                'redirect'   => 'onboarding.php',
                'csrf_token' => getCsrfToken()
            ]);
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            sendJson(['success' => false, 'message' => 'Acceptance failed: ' . $e->getMessage()], 500);
        }
    }

    // =============================================================
    // PUBLIC FORGOT PASSWORD & EMAIL OTP ENDPOINTS (Phase 5)
    // =============================================================

    // 1. Request Password Reset OTP
    if (($apiPath === '/forgot-password' || $apiPath === '/forgot-password/request') && $method === 'POST') {
        $input = getJsonInput();
        $email = trim(strtolower($input['email'] ?? ''));
        $ip = getClientIp();

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendJson(['success' => false, 'message' => 'Please provide a valid registered email address.'], 422);
        }

        // Rate limiting: 60s cooldown & max 3 requests per 15 min
        $rl = checkOtpRateLimit($email, $ip, $db);
        if (!$rl['allowed']) {
            sendJson([
                'success'   => false,
                'code'      => ($rl['cooldown'] ?? false) ? 'COOLDOWN' : 'RATE_LIMITED',
                'message'   => $rl['error'],
                'remaining' => $rl['remaining'] ?? 60
            ], 429);
        }

        // Look up account
        $stmt = $db->prepare("SELECT id, name, email, role, status FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $respChallenge = null;

        // Account must exist and be strictly 'active'
        if ($user && ($user['status'] ?? '') === 'active') {
            // Revoke any previous pending challenges for this user
            $db->prepare("UPDATE password_reset_challenges SET status = 'revoked', revoked_at = NOW() WHERE user_id = ? AND status = 'pending'")
               ->execute([$user['id']]);

            // Generate cryptographically secure 6-digit numeric OTP
            $otpCode = (string)random_int(100000, 999999);
            $challengeId = bin2hex(random_bytes(32));
            $secretKey = getRecoveryHmacKey();
            $otpVerifier = hash_hmac('sha256', $otpCode, $secretKey);

            // Send branded OTP email
            $sendRes = sendPasswordResetOtpEmail($user['email'], $otpCode, 5);
            $delivStatus = $sendRes['success'] ? 'sent' : 'failed';
            $delivErr = $sendRes['success'] ? null : ($sendRes['error'] ?? 'Delivery failed');

            // Insert challenge with 5-minute expiry
            $ins = $db->prepare("
                INSERT INTO password_reset_challenges 
                (user_id, challenge_identifier, email, otp_verifier, purpose, status, delivery_status, delivery_error, failed_attempts, ip_address, expires_at, created_at)
                VALUES (?, ?, ?, ?, 'password_reset', 'pending', ?, ?, 0, ?, NOW() + INTERVAL 5 MINUTE, NOW())
            ");
            $ins->execute([
                $user['id'],
                $challengeId,
                $user['email'],
                $otpVerifier,
                $delivStatus,
                $delivErr,
                $ip
            ]);

            logAdminActivity((int)$user['id'], 'password_reset_requested', 'user', (int)$user['id'], [
                'email'    => $user['email'],
                'ip'       => $ip,
                'delivery' => $delivStatus
            ], $db);

            $_SESSION['active_reset_challenge'] = $challengeId;
            $respChallenge = $challengeId;
        } else {
            // Ineligible or non-existent account: generate dummy challenge for constant timing and uniform response
            $respChallenge = bin2hex(random_bytes(32));
            $_SESSION['active_reset_challenge'] = $respChallenge;
        }

        // Generic response protects against user account enumeration
        sendJson([
            'success'          => true,
            'message'          => 'If an eligible account exists for this email, a verification code will be sent.',
            'challenge_id'     => $respChallenge,
            'cooldown_seconds' => 60,
            'expires_in'       => 300,
            'csrf_token'       => getCsrfToken()
        ]);
    }

    // 2. Resend OTP
    if ($apiPath === '/forgot-password/resend' && $method === 'POST') {
        $input = getJsonInput();
        $challengeId = trim($input['challenge_id'] ?? ($_SESSION['active_reset_challenge'] ?? ''));
        $ip = getClientIp();

        if (empty($challengeId)) {
            sendJson(['success' => false, 'message' => 'Recovery challenge identifier is required.'], 400);
        }

        $stmt = $db->prepare("SELECT * FROM password_reset_challenges WHERE challenge_identifier = ? LIMIT 1");
        $stmt->execute([$challengeId]);
        $challenge = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($challenge && $challenge['status'] === 'pending') {
            $rl = checkOtpRateLimit($challenge['email'], $ip, $db);
            if (!$rl['allowed']) {
                sendJson([
                    'success'   => false,
                    'code'      => ($rl['cooldown'] ?? false) ? 'COOLDOWN' : 'RATE_LIMITED',
                    'message'   => $rl['error'],
                    'remaining' => $rl['remaining'] ?? 60
                ], 429);
            }

            // Revoke current pending challenge
            $db->prepare("UPDATE password_reset_challenges SET status = 'revoked', revoked_at = NOW() WHERE id = ?")
               ->execute([$challenge['id']]);

            // Generate fresh OTP and fresh challenge identifier
            $newOtp = (string)random_int(100000, 999999);
            $newChallengeId = bin2hex(random_bytes(32));
            $secretKey = getRecoveryHmacKey();
            $newVerifier = hash_hmac('sha256', $newOtp, $secretKey);

            $sendRes = sendPasswordResetOtpEmail($challenge['email'], $newOtp, 5);
            $delivStatus = $sendRes['success'] ? 'sent' : 'failed';
            $delivErr = $sendRes['success'] ? null : ($sendRes['error'] ?? 'Delivery failed');

            $ins = $db->prepare("
                INSERT INTO password_reset_challenges 
                (user_id, challenge_identifier, email, otp_verifier, purpose, status, delivery_status, delivery_error, failed_attempts, ip_address, expires_at, created_at)
                VALUES (?, ?, ?, ?, 'password_reset', 'pending', ?, ?, 0, ?, NOW() + INTERVAL 5 MINUTE, NOW())
            ");
            $ins->execute([
                $challenge['user_id'],
                $newChallengeId,
                $challenge['email'],
                $newVerifier,
                $delivStatus,
                $delivErr,
                $ip
            ]);

            $_SESSION['active_reset_challenge'] = $newChallengeId;

            sendJson([
                'success'          => true,
                'message'          => 'A new verification code has been dispatched.',
                'challenge_id'     => $newChallengeId,
                'cooldown_seconds' => 60,
                'expires_in'       => 300,
                'csrf_token'       => getCsrfToken()
            ]);
        } else {
            // Dummy cooldown or generic response
            sendJson([
                'success'          => true,
                'message'          => 'A new verification code has been dispatched.',
                'challenge_id'     => bin2hex(random_bytes(32)),
                'cooldown_seconds' => 60
            ]);
        }
    }

    // 3. Verify OTP
    if ($apiPath === '/forgot-password/verify-otp' && $method === 'POST') {
        $input = getJsonInput();
        $challengeId = trim($input['challenge_id'] ?? ($_SESSION['active_reset_challenge'] ?? ''));
        $otp = trim($input['otp'] ?? '');

        if (!preg_match('/^\d{6}$/', $otp)) {
            sendJson(['success' => false, 'code' => 'INVALID_FORMAT', 'message' => 'Please enter a valid 6-digit verification code.'], 422);
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT *, (expires_at < NOW()) AS is_expired FROM password_reset_challenges WHERE challenge_identifier = ? FOR UPDATE");
            $stmt->execute([$challengeId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $db->rollBack();
                sendJson(['success' => false, 'code' => 'INVALID', 'message' => 'Invalid or expired verification code.'], 400);
            }

            // Check if already consumed
            if ($row['consumed_at'] !== null || $row['status'] === 'consumed') {
                $db->rollBack();
                sendJson(['success' => false, 'code' => 'ALREADY_CONSUMED', 'message' => 'This verification code has already been used.'], 400);
            }

            // Check if revoked
            if ($row['revoked_at'] !== null || $row['status'] === 'revoked') {
                $db->rollBack();
                sendJson(['success' => false, 'code' => 'REVOKED', 'message' => 'This verification code has been revoked. Please request a new code.'], 400);
            }

            // Check expiration (5 minutes)
            if ((int)($row['is_expired'] ?? 0) === 1) {
                $db->prepare("UPDATE password_reset_challenges SET status = 'expired' WHERE id = ?")->execute([$row['id']]);
                $db->commit();
                sendJson(['success' => false, 'code' => 'EXPIRED', 'message' => 'Verification code has expired. Please request a new code.'], 400);
            }

            // Check max failed attempts (5)
            if ((int)$row['failed_attempts'] >= 5) {
                $db->prepare("UPDATE password_reset_challenges SET status = 'revoked', revoked_at = NOW() WHERE id = ?")->execute([$row['id']]);
                $db->commit();
                sendJson(['success' => false, 'code' => 'MAX_ATTEMPTS', 'message' => 'Maximum verification attempts exceeded. Please request a new code.'], 429);
            }

            // Verify HMAC using constant-time comparison
            $secretKey = getRecoveryHmacKey();
            $expectedVerifier = hash_hmac('sha256', $otp, $secretKey);
            $isValid = hash_equals($row['otp_verifier'], $expectedVerifier);

            if (!$isValid) {
                $newFailed = (int)$row['failed_attempts'] + 1;
                $newStatus = ($newFailed >= 5) ? 'revoked' : $row['status'];
                $revAt = ($newFailed >= 5) ? date('Y-m-d H:i:s') : null;

                $db->prepare("UPDATE password_reset_challenges SET failed_attempts = ?, status = ?, revoked_at = ? WHERE id = ?")
                   ->execute([$newFailed, $newStatus, $revAt, $row['id']]);
                $db->commit();

                $remainingAttempts = max(0, 5 - $newFailed);
                $msg = ($newFailed >= 5) 
                    ? 'Maximum verification attempts exceeded. Please request a new code.' 
                    : 'Invalid or expired verification code.';
                $httpCode = ($newFailed >= 5) ? 429 : 400;

                sendJson([
                    'success'            => false,
                    'code'               => ($newFailed >= 5) ? 'MAX_ATTEMPTS' : 'INVALID',
                    'message'            => $msg,
                    'attempts_remaining' => $remainingAttempts
                ], $httpCode);
            }

            // Successful OTP verification: generate short-lived restricted 256-bit reset authorization token (10 mins)
            $rawResetToken = bin2hex(random_bytes(32));
            $resetTokenHash = hash('sha256', $rawResetToken);

            $db->prepare("
                UPDATE password_reset_challenges 
                SET status = 'verified',
                    consumed_at = NOW(),
                    reset_token_hash = ?,
                    reset_token_expires_at = NOW() + INTERVAL 10 MINUTE
                WHERE id = ?
            ")->execute([$resetTokenHash, $row['id']]);

            $db->commit();

            // Store in server-side session
            $_SESSION['password_reset_auth_token'] = $rawResetToken;
            $_SESSION['password_reset_user_id'] = (int)$row['user_id'];

            logAdminActivity((int)$row['user_id'], 'otp_verification_succeeded', 'user', (int)$row['user_id'], [
                'email' => $row['email'],
                'ip'    => getClientIp()
            ], $db);

            sendJson([
                'success'     => true,
                'message'     => 'Verification code confirmed. You may now create a new password.',
                'reset_token' => $rawResetToken,
                'expires_in'  => 600,
                'csrf_token'  => getCsrfToken()
            ]);
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            sendJson(['success' => false, 'message' => 'Verification failed: ' . $e->getMessage()], 500);
        }
    }

    // 4. Validate Reset Authorization Token
    if ($apiPath === '/forgot-password/validate-token' && $method === 'GET') {
        $token = trim($_GET['token'] ?? ($_SESSION['password_reset_auth_token'] ?? ''));
        if (strlen($token) < 32) {
            sendJson(['success' => false, 'valid' => false, 'message' => 'Reset authorization token is invalid or missing.'], 400);
        }

        $tokenHash = hash('sha256', $token);
        $stmt = $db->prepare("SELECT id, user_id, email, reset_token_expires_at, (reset_token_expires_at < NOW()) AS is_token_expired, status FROM password_reset_challenges WHERE reset_token_hash = ? AND status = 'verified' LIMIT 1");
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || (int)($row['is_token_expired'] ?? 0) === 1) {
            sendJson(['success' => false, 'valid' => false, 'message' => 'Password reset authorization has expired or is invalid.'], 400);
        }

        sendJson([
            'success'    => true,
            'valid'      => true,
            'email'      => $row['email'],
            'csrf_token' => getCsrfToken()
        ]);
    }

    // 5. Complete Password Reset
    if ($apiPath === '/forgot-password/reset-password' && $method === 'POST') {
        $input = getJsonInput();
        $resetToken = trim($input['reset_token'] ?? ($_SESSION['password_reset_auth_token'] ?? ''));
        $newPassword = $input['new_password'] ?? ($input['password'] ?? '');
        $confirmPassword = $input['confirm_password'] ?? ($input['password_confirm'] ?? '');

        if (empty($resetToken) || strlen($resetToken) < 32) {
            sendJson(['success' => false, 'code' => 'INVALID_TOKEN', 'message' => 'Password reset authorization is invalid or missing.'], 403);
        }

        if (strlen($newPassword) < 12) {
            sendJson(['success' => false, 'message' => 'Password must be at least 12 characters long.'], 422);
        }

        if ($newPassword !== $confirmPassword) {
            sendJson(['success' => false, 'message' => 'Passwords do not match.'], 422);
        }

        $tokenHash = hash('sha256', $resetToken);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT *, (reset_token_expires_at < NOW()) AS is_token_expired FROM password_reset_challenges WHERE reset_token_hash = ? AND status = 'verified' FOR UPDATE");
            $stmt->execute([$tokenHash]);
            $challenge = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$challenge) {
                $db->rollBack();
                sendJson(['success' => false, 'code' => 'UNAUTHORIZED', 'message' => 'Password reset authorization is invalid or has already been consumed.'], 403);
            }

            if ((int)($challenge['is_token_expired'] ?? 0) === 1) {
                $db->prepare("UPDATE password_reset_challenges SET status = 'expired' WHERE id = ?")->execute([$challenge['id']]);
                $db->commit();
                sendJson(['success' => false, 'code' => 'EXPIRED', 'message' => 'Password reset authorization has expired. Please restart the recovery process.'], 400);
            }

            // Update user password and increment session_version to invalidate previous active sessions
            $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare("
                UPDATE users 
                SET password = ?, 
                    session_version = session_version + 1, 
                    updated_at = NOW() 
                WHERE id = ?
            ")->execute([$hashedPassword, $challenge['user_id']]);

            // Invalidate current reset challenge and any remaining challenges for this user
            $db->prepare("UPDATE password_reset_challenges SET status = 'consumed', consumed_at = NOW() WHERE id = ?")
               ->execute([$challenge['id']]);
            $db->prepare("UPDATE password_reset_challenges SET status = 'revoked', revoked_at = NOW() WHERE user_id = ? AND status IN ('pending', 'verified') AND id != ?")
               ->execute([$challenge['user_id'], $challenge['id']]);

            $db->commit();

            // Clear temporary recovery session variables
            unset($_SESSION['password_reset_auth_token']);
            unset($_SESSION['password_reset_user_id']);
            unset($_SESSION['active_reset_challenge']);

            // Send security notification email
            sendPasswordChangedAlert($challenge['email']);

            // Log security event
            logAdminActivity((int)$challenge['user_id'], 'password_reset_completed', 'user', (int)$challenge['user_id'], [
                'email'            => $challenge['email'],
                'sessions_revoked' => true,
                'ip'               => getClientIp()
            ], $db);

            sendJson([
                'success'  => true,
                'message'  => 'Your password has been reset successfully. You can now sign in with your new password.',
                'redirect' => 'index.php?reset=success'
            ]);
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            sendJson(['success' => false, 'message' => 'Failed to reset password: ' . $e->getMessage()], 500);
        }
    }

    // =============================================================
    // PUBLIC / RESTRICTED ADMIN RECOVERY ENDPOINTS (Phase 6)
    // =============================================================

    // 1. Verify OTP for Temporary Password Recovery
    if ($apiPath === '/admin-recovery/verify-otp' && $method === 'POST') {
        if (!isTemporaryRecoverySession()) {
            sendJson(['success' => false, 'code' => 'UNAUTHORIZED', 'message' => 'No active temporary recovery session.'], 403);
        }

        $input = getJsonInput();
        $challengeId = trim($input['challenge_id'] ?? ($_SESSION['admin_recovery_challenge_id'] ?? ''));
        $otp = trim($input['otp'] ?? '');
        $user = getAuthenticatedUser();

        if (!preg_match('/^\d{6}$/', $otp)) {
            sendJson(['success' => false, 'code' => 'INVALID_FORMAT', 'message' => 'Please enter a valid 6-digit verification code.'], 422);
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                SELECT *, (expires_at < NOW()) AS is_expired 
                FROM password_reset_challenges 
                WHERE challenge_identifier = ? AND purpose = 'admin_recovery_verification'
                FOR UPDATE
            ");
            $stmt->execute([$challengeId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || (int)$row['user_id'] !== (int)$user['id']) {
                $db->rollBack();
                sendJson(['success' => false, 'code' => 'INVALID', 'message' => 'Invalid or expired verification session.'], 400);
            }

            if ($row['consumed_at'] !== null || $row['status'] === 'consumed') {
                $db->rollBack();
                sendJson(['success' => false, 'code' => 'ALREADY_CONSUMED', 'message' => 'This verification code has already been used.'], 400);
            }

            if ($row['revoked_at'] !== null || $row['status'] === 'revoked') {
                $db->rollBack();
                sendJson(['success' => false, 'code' => 'REVOKED', 'message' => 'This verification challenge has been revoked.'], 400);
            }

            if ((int)($row['is_expired'] ?? 0) === 1) {
                $db->prepare("UPDATE password_reset_challenges SET status = 'expired' WHERE id = ?")->execute([$row['id']]);
                $db->commit();
                sendJson(['success' => false, 'code' => 'EXPIRED', 'message' => 'Verification code has expired. Please request a new code.'], 400);
            }

            if ((int)$row['failed_attempts'] >= 5) {
                $db->prepare("UPDATE password_reset_challenges SET status = 'revoked', revoked_at = NOW() WHERE id = ?")->execute([$row['id']]);
                $db->commit();
                sendJson(['success' => false, 'code' => 'MAX_ATTEMPTS', 'message' => 'Maximum verification attempts exceeded.'], 429);
            }

            $secretKey = getRecoveryHmacKey();
            $expectedVerifier = hash_hmac('sha256', $otp, $secretKey);
            $isValid = hash_equals($row['otp_verifier'], $expectedVerifier);

            if (!$isValid) {
                $newFailed = (int)$row['failed_attempts'] + 1;
                $newStatus = ($newFailed >= 5) ? 'revoked' : $row['status'];
                $revAt = ($newFailed >= 5) ? date('Y-m-d H:i:s') : null;

                $db->prepare("UPDATE password_reset_challenges SET failed_attempts = ?, status = ?, revoked_at = ? WHERE id = ?")
                   ->execute([$newFailed, $newStatus, $revAt, $row['id']]);
                $db->commit();

                $remainingAttempts = max(0, 5 - $newFailed);
                $httpCode = ($newFailed >= 5) ? 429 : 400;

                sendJson([
                    'success'            => false,
                    'code'               => ($newFailed >= 5) ? 'MAX_ATTEMPTS' : 'INVALID',
                    'message'            => ($newFailed >= 5) ? 'Maximum verification attempts exceeded.' : 'Invalid verification code.',
                    'attempts_remaining' => $remainingAttempts
                ], $httpCode);
            }

            // Valid OTP
            $authToken = bin2hex(random_bytes(32));
            $db->prepare("
                UPDATE password_reset_challenges 
                SET status = 'verified',
                    consumed_at = NOW(),
                    reset_token_hash = ?,
                    reset_token_expires_at = NOW() + INTERVAL 15 MINUTE
                WHERE id = ?
            ")->execute([hash('sha256', $authToken), $row['id']]);

            $db->commit();

            $_SESSION['admin_recovery_auth_token'] = $authToken;
            $_SESSION['admin_recovery_verified'] = true;

            logAdminActivity((int)$user['id'], 'admin_recovery_otp_verified', 'user', (int)$user['id'], [
                'email' => $user['email'],
                'ip'    => getClientIp()
            ], $db);

            sendJson([
                'success'    => true,
                'message'    => 'Account ownership verified. Please set your new permanent password.',
                'auth_token' => $authToken,
                'csrf_token' => getCsrfToken()
            ]);
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            sendJson(['success' => false, 'message' => 'Verification failed: ' . $e->getMessage()], 500);
        }
    }

    // 2. Resend OTP for Temporary Password Recovery
    if ($apiPath === '/admin-recovery/resend-otp' && $method === 'POST') {
        if (!isTemporaryRecoverySession()) {
            sendJson(['success' => false, 'code' => 'UNAUTHORIZED', 'message' => 'No active temporary recovery session.'], 403);
        }

        $user = getAuthenticatedUser();
        $ip = getClientIp();

        $rl = checkOtpRateLimit($user['email'], $ip, $db);
        if (!$rl['allowed']) {
            sendJson([
                'success'   => false,
                'code'      => ($rl['cooldown'] ?? false) ? 'COOLDOWN' : 'RATE_LIMITED',
                'message'   => $rl['error'],
                'remaining' => $rl['remaining'] ?? 60
            ], 429);
        }

        // Revoke existing pending challenges for admin recovery
        $db->prepare("UPDATE password_reset_challenges SET status = 'revoked', revoked_at = NOW() WHERE user_id = ? AND purpose = 'admin_recovery_verification' AND status = 'pending'")
           ->execute([$user['id']]);

        $otpCode = (string)random_int(100000, 999999);
        $challengeId = bin2hex(random_bytes(32));
        $secretKey = getRecoveryHmacKey();
        $otpVerifier = hash_hmac('sha256', $otpCode, $secretKey);

        sendPasswordResetOtpEmail($user['email'], $otpCode, 15);

        $insChal = $db->prepare("
            INSERT INTO password_reset_challenges 
            (user_id, challenge_identifier, email, otp_verifier, purpose, status, failed_attempts, ip_address, expires_at, created_at)
            VALUES (?, ?, ?, ?, 'admin_recovery_verification', 'pending', 0, ?, NOW() + INTERVAL 15 MINUTE, NOW())
        ");
        $insChal->execute([
            $user['id'],
            $challengeId,
            $user['email'],
            $otpVerifier,
            $ip
        ]);

        $_SESSION['admin_recovery_challenge_id'] = $challengeId;

        sendJson([
            'success'          => true,
            'message'          => 'A new verification code has been dispatched to your email.',
            'challenge_id'     => $challengeId,
            'cooldown_seconds' => 60,
            'csrf_token'       => getCsrfToken()
        ]);
    }

    // 3. Complete Mandatory Password Change
    if ($apiPath === '/admin-recovery/complete' && $method === 'POST') {
        if (!isTemporaryRecoverySession()) {
            sendJson(['success' => false, 'code' => 'UNAUTHORIZED', 'message' => 'No active temporary recovery session.'], 403);
        }

        if (empty($_SESSION['admin_recovery_auth_token'])) {
            sendJson(['success' => false, 'code' => 'OTP_REQUIRED', 'message' => 'Identity verification via email code must be completed first.'], 403);
        }

        $input = getJsonInput();
        $newPassword = $input['new_password'] ?? ($input['password'] ?? '');
        $confirmPassword = $input['confirm_password'] ?? ($input['password_confirm'] ?? '');
        $user = getAuthenticatedUser();
        $recoveryId = (int)($user['admin_recovery_id'] ?? 0);

        if (strlen($newPassword) < 12) {
            sendJson(['success' => false, 'message' => 'Password must be at least 12 characters long.'], 422);
        }

        if ($newPassword !== $confirmPassword) {
            sendJson(['success' => false, 'message' => 'Passwords do not match.'], 422);
        }

        $db->beginTransaction();
        try {
            // Lock and verify user record
            $uStmt = $db->prepare("SELECT id, email, role, status FROM users WHERE id = ? FOR UPDATE");
            $uStmt->execute([$user['id']]);
            $dbUser = $uStmt->fetch(PDO::FETCH_ASSOC);

            if (!$dbUser) {
                $db->rollBack();
                sendJson(['success' => false, 'message' => 'User account not found.'], 404);
            }

            // Hash new permanent password using PASSWORD_BCRYPT (cost 12)
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);

            // Update user password and increment session_version to invalidate all existing sessions
            $db->prepare("
                UPDATE users 
                SET password = ?,
                    session_version = session_version + 1,
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([$newHash, $user['id']]);

            // Mark temporary reset record as consumed
            if ($recoveryId > 0) {
                $db->prepare("
                    UPDATE admin_password_resets 
                    SET status = 'consumed',
                        consumed_at = NOW(),
                        completed_at = NOW(),
                        updated_at = NOW()
                    WHERE id = ?
                ")->execute([$recoveryId]);
            }

            // Revoke any other pending or verified admin resets for this user
            $db->prepare("
                UPDATE admin_password_resets 
                SET status = 'revoked',
                    revoked_at = NOW(),
                    updated_at = NOW()
                WHERE user_id = ? AND status IN ('pending', 'verified')
            ")->execute([$user['id']]);

            // Invalidate challenges
            $db->prepare("
                UPDATE password_reset_challenges 
                SET status = 'consumed',
                    consumed_at = NOW()
                WHERE user_id = ? AND purpose = 'admin_recovery_verification' AND status IN ('pending', 'verified')
            ")->execute([$user['id']]);

            $db->commit();

            // Send security alert to owner's registered email
            sendPasswordChangedAlert($dbUser['email']);

            // Audit log
            logAdminActivity((int)$user['id'], 'admin_recovery_completed', 'user', (int)$user['id'], [
                'email'            => $dbUser['email'],
                'sessions_revoked' => true,
                'ip'               => getClientIp()
            ], $db);

            // Destroy restricted session completely
            terminateSession();

            sendJson([
                'success'  => true,
                'message'  => 'Your permanent password has been set successfully. Please sign in with your new credentials.',
                'redirect' => 'index.php?recovery=success'
            ]);
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            sendJson(['success' => false, 'message' => 'Failed to complete recovery: ' . $e->getMessage()], 500);
        }
    }

    // 4. Cancel Temporary Recovery Session
    if ($apiPath === '/admin-recovery/cancel' && $method === 'POST') {
        terminateSession();
        sendJson([
            'success'  => true,
            'message'  => 'Temporary recovery session cancelled.',
            'redirect' => 'index.php'
        ]);
    }

    // Enforce server-side authentication on all remaining private API endpoints
    requireApiAuthentication();

    // =============================================================
    // SUPER ADMIN API ENDPOINTS (Restricted to super_admin)
    // =============================================================
    if (strpos($apiPath, '/admin') === 0) {
        requireUserRole('super_admin');
        $adminUser = getAuthenticatedUser();
        $adminId = (int)$adminUser['id'];

        // 1. Dashboard Statistics
        if ($apiPath === '/admin/stats' && $method === 'GET') {
            $totalBus = (int)$db->query("SELECT COUNT(*) FROM businesses")->fetchColumn();
            $activeBus = (int)$db->query("SELECT COUNT(*) FROM businesses WHERE status = 'active'")->fetchColumn();
            $pendingBus = (int)$db->query("SELECT COUNT(*) FROM businesses WHERE status = 'pending'")->fetchColumn();
            $suspendedBus = (int)$db->query("SELECT COUNT(*) FROM businesses WHERE status = 'suspended'")->fetchColumn();
            $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $totalOwners = (int)$db->query("SELECT COUNT(DISTINCT user_id) FROM business_users WHERE role = 'owner'")->fetchColumn();

            $recentBusStmt = $db->query("SELECT id, business_name, business_email, owner_name, owner_email, currency, status, created_at FROM businesses ORDER BY id DESC LIMIT 5");
            $recentBusinesses = $recentBusStmt->fetchAll();

            $recentLogsStmt = $db->query("SELECT l.*, u.name as admin_name FROM admin_activity_logs l LEFT JOIN users u ON l.admin_user_id = u.id ORDER BY l.id DESC LIMIT 6");
            $recentLogs = $recentLogsStmt->fetchAll();

            sendJson([
                'success' => true,
                'stats' => [
                    'total_businesses'      => $totalBus,
                    'active_businesses'     => $activeBus,
                    'pending_businesses'    => $pendingBus,
                    'suspended_businesses'  => $suspendedBus,
                    'total_users'           => $totalUsers,
                    'total_business_owners' => $totalOwners
                ],
                'recent_businesses' => $recentBusinesses,
                'recent_logs'       => $recentLogs
            ]);
        }

        // 2. Business Management List (Paginated & Filterable)
        if ($apiPath === '/admin/businesses' && $method === 'GET') {
            $search = trim($_GET['search'] ?? '');
            $status = trim($_GET['status'] ?? '');
            $page   = max(1, (int)($_GET['page'] ?? 1));
            $limit  = max(1, min(100, (int)($_GET['limit'] ?? 10)));
            $offset = ($page - 1) * $limit;

            $where = "WHERE 1=1";
            $params = [];

            if ($status !== '' && in_array($status, ['active', 'pending', 'suspended'])) {
                $where .= " AND b.status = ?";
                $params[] = $status;
            }

            if ($search !== '') {
                $where .= " AND (b.business_name LIKE ? OR b.business_email LIKE ? OR b.owner_email LIKE ? OR b.owner_name LIKE ?)";
                $s = "%$search%";
                $params[] = $s;
                $params[] = $s;
                $params[] = $s;
                $params[] = $s;
            }

            // Count total
            $countStmt = $db->prepare("SELECT COUNT(*) FROM businesses b $where");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            // Fetch records with owner info and latest invitation status
            $sql = "
                SELECT b.*, 
                       u.id as assigned_owner_id, 
                       u.name as assigned_owner_name, 
                       u.email as assigned_owner_email,
                       u.status as assigned_owner_status,
                       (SELECT COUNT(*) FROM business_users bu2 WHERE bu2.business_id = b.id) as user_count,
                       (SELECT bi.status FROM business_invitations bi WHERE bi.business_id = b.id ORDER BY bi.id DESC LIMIT 1) as latest_invitation_status,
                       (SELECT bi.delivery_status FROM business_invitations bi WHERE bi.business_id = b.id ORDER BY bi.id DESC LIMIT 1) as latest_delivery_status,
                       (SELECT bi.expires_at FROM business_invitations bi WHERE bi.business_id = b.id ORDER BY bi.id DESC LIMIT 1) as latest_invitation_expires_at
                FROM businesses b
                LEFT JOIN business_users bu ON bu.business_id = b.id AND bu.role = 'owner'
                LEFT JOIN users u ON bu.user_id = u.id
                $where
                ORDER BY b.id DESC
                LIMIT $limit OFFSET $offset
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $businesses = $stmt->fetchAll();

            sendJson([
                'success' => true,
                'data' => $businesses,
                'pagination' => [
                    'total' => $total,
                    'page'  => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]);
        }

        // 3. Add Business (Pending Registration)
        if ($apiPath === '/admin/businesses' && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $input = getJsonInput();
            $busName    = trim($input['business_name'] ?? '');
            $ownerEmail = trim($input['owner_email'] ?? '');
            $ownerName  = trim($input['owner_name'] ?? '');
            $phone      = trim($input['business_phone'] ?? '');
            $address    = trim($input['business_address'] ?? '');
            $currency   = trim($input['currency'] ?? '$');
            $timezone   = trim($input['timezone'] ?? 'UTC');

            if (strlen($busName) < 2) {
                sendJson(['success' => false, 'message' => 'Business name must be at least 2 characters.'], 422);
            }

            if (!filter_var($ownerEmail, FILTER_VALIDATE_EMAIL)) {
                sendJson(['success' => false, 'message' => 'Please provide a valid owner email address.'], 422);
            }

            // Check if business with exact same name already exists
            $dupStmt = $db->prepare("SELECT id FROM businesses WHERE LOWER(business_name) = LOWER(?) LIMIT 1");
            $dupStmt->execute([$busName]);
            if ($dupStmt->fetch()) {
                sendJson(['success' => false, 'message' => 'A business with this name already exists.'], 422);
            }

            try {
                $db->beginTransaction();

                $insStmt = $db->prepare("
                    INSERT INTO businesses (business_name, business_email, owner_email, owner_name, business_phone, business_address, currency, timezone, status, onboarding_status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'not_started', NOW())
                ");
                $insStmt->execute([
                    $busName,
                    $ownerEmail,
                    $ownerEmail,
                    $ownerName ?: 'Pending Owner',
                    $phone ?: null,
                    $address ?: null,
                    $currency ?: '$',
                    $timezone ?: 'UTC'
                ]);
                $newBusId = (int)$db->lastInsertId();

                logAdminActivity($adminId, 'business_created', 'business', $newBusId, "Registered pending business: {$busName} (Owner: {$ownerEmail})", $db);

                // Check if admin requested sending invitation immediately
                $sendInvite = !empty($input['send_invitation']);
                $invitationResult = null;
                if ($sendInvite) {
                    $invitationResult = createAndSendBusinessInvitation($newBusId, $ownerEmail, $ownerName ?: 'Pending Owner', $busName, $adminId, $db);
                    $act = ($invitationResult['delivery_status'] === 'sent') ? 'invitation_sent' : 'invitation_failed';
                    logAdminActivity($adminId, $act, 'business_invitation', $invitationResult['invitation_id'], "Invitation to {$ownerEmail} for business {$busName} ({$invitationResult['delivery_status']})", $db);
                }

                $db->commit();

                $fetchStmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
                $fetchStmt->execute([$newBusId]);
                $created = $fetchStmt->fetch();

                sendJson([
                    'success'    => true,
                    'message'    => $sendInvite ? 'Business registered and invitation dispatched to owner.' : 'Business registered successfully as Pending.',
                    'business'   => $created,
                    'invitation' => $invitationResult
                ], 201);
            } catch (Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                sendJson(['success' => false, 'message' => 'Failed to create business: ' . $e->getMessage()], 500);
            }
        }

        // 4. View Business Details
        if (preg_match('#^/admin/businesses/(\d+)$#', $apiPath, $matches) && $method === 'GET') {
            $id = (int)$matches[1];
            $stmt = $db->prepare("
                SELECT b.*, 
                       u.id as assigned_owner_id, 
                       u.name as assigned_owner_name, 
                       u.email as assigned_owner_email,
                       u.status as assigned_owner_status,
                       bu.role as assigned_owner_role,
                       bu.created_at as membership_created_at
                FROM businesses b
                LEFT JOIN business_users bu ON bu.business_id = b.id AND bu.role = 'owner'
                LEFT JOIN users u ON bu.user_id = u.id
                WHERE b.id = ?
            ");
            $stmt->execute([$id]);
            $bus = $stmt->fetch();
            if (!$bus) {
                sendJson(['success' => false, 'message' => 'Business not found.'], 404);
            }

            // Fetch users belonging to this business
            $uStmt = $db->prepare("
                SELECT u.id, u.name, u.email, u.status as user_status, bu.role, bu.status as membership_status, bu.created_at
                FROM business_users bu
                JOIN users u ON bu.user_id = u.id
                WHERE bu.business_id = ?
                ORDER BY bu.id ASC
            ");
            $uStmt->execute([$id]);
            $members = $uStmt->fetchAll();

            // Fetch recent administrative logs for this business
            $lStmt = $db->prepare("
                SELECT l.*, u.name as admin_name 
                FROM admin_activity_logs l 
                LEFT JOIN users u ON l.admin_user_id = u.id 
                WHERE l.target_type = 'business' AND l.target_id = ? 
                ORDER BY l.id DESC LIMIT 10
            ");
            $lStmt->execute([$id]);
            $logs = $lStmt->fetchAll();

            // Summary counts without exposing confidential rows
            $prodCount = (int)$db->query("SELECT COUNT(*) FROM products WHERE business_id = $id")->fetchColumn();
            $custCount = (int)$db->query("SELECT COUNT(*) FROM customers WHERE business_id = $id")->fetchColumn();
            $vendCount = (int)$db->query("SELECT COUNT(*) FROM vendors WHERE business_id = $id")->fetchColumn();
            $txCount   = (int)$db->query("SELECT COUNT(*) FROM transactions WHERE business_id = $id")->fetchColumn();

            // Fetch invitation history for this business
            $invStmt = $db->prepare("
                SELECT id, business_id, invited_email, invited_role, status, delivery_status, delivery_error, expires_at, accepted_at, revoked_at, created_at
                FROM business_invitations 
                WHERE business_id = ? 
                ORDER BY id DESC
            ");
            $invStmt->execute([$id]);
            $invitations = $invStmt->fetchAll();

            sendJson([
                'success'       => true,
                'business'      => $bus,
                'members'       => $members,
                'invitations'   => $invitations,
                'counts'        => [
                    'products'     => $prodCount,
                    'customers'    => $custCount,
                    'vendors'      => $vendCount,
                    'transactions' => $txCount
                ],
                'activity_logs' => $logs
            ]);
        }

        // 5. Edit Business Details
        if (preg_match('#^/admin/businesses/(\d+)$#', $apiPath, $matches) && ($method === 'PUT' || $method === 'POST')) {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $id = (int)$matches[1];
            $chk = $db->prepare("SELECT * FROM businesses WHERE id = ?");
            $chk->execute([$id]);
            $existing = $chk->fetch();
            if (!$existing) {
                sendJson(['success' => false, 'message' => 'Business not found.'], 404);
            }

            $input = getJsonInput();
            $busName  = trim($input['business_name'] ?? $existing['business_name']);
            $phone    = trim($input['business_phone'] ?? $existing['business_phone']);
            $address  = trim($input['business_address'] ?? $existing['business_address']);
            $currency = trim($input['currency'] ?? $existing['currency']);
            $timezone = trim($input['timezone'] ?? $existing['timezone']);

            if (strlen($busName) < 2) {
                sendJson(['success' => false, 'message' => 'Business name must be at least 2 characters.'], 422);
            }

            $upd = $db->prepare("
                UPDATE businesses 
                SET business_name = ?, business_phone = ?, business_address = ?, currency = ?, timezone = ?
                WHERE id = ?
            ");
            $upd->execute([$busName, $phone, $address, $currency, $timezone, $id]);

            logAdminActivity($adminId, 'business_updated', 'business', $id, "Updated metadata for business: {$busName}", $db);

            sendJson(['success' => true, 'message' => 'Business details updated successfully.']);
        }

        // 6. Business Account Status Management (Suspend / Reactivate / Activate)
        if (preg_match('#^/admin/businesses/(\d+)/status$#', $apiPath, $matches) && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $id = (int)$matches[1];
            $stmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
            $stmt->execute([$id]);
            $bus = $stmt->fetch();
            if (!$bus) {
                sendJson(['success' => false, 'message' => 'Business not found.'], 404);
            }

            $input = getJsonInput();
            $action = trim($input['action'] ?? '');
            $reason = trim($input['reason'] ?? '');

            if (!in_array($action, ['suspend', 'reactivate', 'activate'])) {
                sendJson(['success' => false, 'message' => 'Invalid status action requested.'], 422);
            }

            if ($action === 'suspend') {
                if ($bus['status'] === 'suspended') {
                    sendJson(['success' => false, 'message' => 'Business is already suspended.'], 422);
                }
                $db->prepare("UPDATE businesses SET status = 'suspended' WHERE id = ?")->execute([$id]);
                logAdminActivity($adminId, 'business_suspended', 'business', $id, "Business suspended. Reason: " . ($reason ?: 'Administrative discretion'), $db);
                sendJson(['success' => true, 'message' => "Business '{$bus['business_name']}' has been suspended.", 'status' => 'suspended']);
            }

            if ($action === 'reactivate') {
                if ($bus['status'] !== 'suspended') {
                    sendJson(['success' => false, 'message' => 'Only suspended businesses can be reactivated.'], 422);
                }
                $db->prepare("UPDATE businesses SET status = 'active' WHERE id = ?")->execute([$id]);
                logAdminActivity($adminId, 'business_reactivated', 'business', $id, "Business reactivated from suspension.", $db);
                sendJson(['success' => true, 'message' => "Business '{$bus['business_name']}' has been reactivated.", 'status' => 'active']);
            }

            if ($action === 'activate') {
                if ($bus['status'] === 'active') {
                    sendJson(['success' => false, 'message' => 'Business is already active.'], 422);
                }
                $db->prepare("UPDATE businesses SET status = 'active' WHERE id = ?")->execute([$id]);
                logAdminActivity($adminId, 'business_activated', 'business', $id, "Business manually activated.", $db);
                sendJson(['success' => true, 'message' => "Business '{$bus['business_name']}' is now active.", 'status' => 'active']);
            }
        }

        // 6b. Send Invitation to Business Owner
        if (preg_match('#^/admin/businesses/(\d+)/invite$#', $apiPath, $matches) && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $id = (int)$matches[1];
            $stmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
            $stmt->execute([$id]);
            $bus = $stmt->fetch();
            if (!$bus) {
                sendJson(['success' => false, 'message' => 'Business not found.'], 404);
            }

            if ($bus['status'] === 'suspended') {
                sendJson(['success' => false, 'message' => 'Cannot send invitation for a suspended business account.'], 403);
            }

            $input = getJsonInput();
            $targetEmail = trim($input['owner_email'] ?? $bus['owner_email'] ?? '');
            $targetName  = trim($input['owner_name'] ?? $bus['owner_name'] ?? '');

            if (!filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                sendJson(['success' => false, 'message' => 'Valid owner email address is required.'], 422);
            }

            $res = createAndSendBusinessInvitation($id, $targetEmail, $targetName, $bus['business_name'], $adminId, $db);
            if ($res['success']) {
                $act = ($res['delivery_status'] === 'sent') ? 'invitation_sent' : 'invitation_failed';
                logAdminActivity($adminId, $act, 'business_invitation', $res['invitation_id'], "Invitation to {$targetEmail} for business {$bus['business_name']} ({$res['delivery_status']})", $db);

                sendJson([
                    'success'         => true,
                    'message'         => ($res['delivery_status'] === 'sent') ? 'Invitation email sent successfully.' : 'Invitation created, but email delivery failed: ' . ($res['delivery_error'] ?? 'Unknown error'),
                    'delivery_status' => $res['delivery_status'],
                    'delivery_error'  => $res['delivery_error'],
                    'expires_at'      => $res['expires_at'],
                    'activation_url'  => $res['activation_url']
                ]);
            } else {
                sendJson(['success' => false, 'message' => 'Failed to create invitation: ' . ($res['error'] ?? 'Unknown error')], 500);
            }
        }

        // 6c. Resend Invitation
        if (preg_match('#^/admin/businesses/(\d+)/resend-invite$#', $apiPath, $matches) && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $id = (int)$matches[1];
            $stmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
            $stmt->execute([$id]);
            $bus = $stmt->fetch();
            if (!$bus) {
                sendJson(['success' => false, 'message' => 'Business not found.'], 404);
            }

            if ($bus['status'] === 'suspended') {
                sendJson(['success' => false, 'message' => 'Cannot resend invitation for a suspended business account.'], 403);
            }

            $input = getJsonInput();
            $targetEmail = trim($input['owner_email'] ?? $bus['owner_email'] ?? '');
            $targetName  = trim($input['owner_name'] ?? $bus['owner_name'] ?? '');

            if (!filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
                sendJson(['success' => false, 'message' => 'Valid owner email address is required.'], 422);
            }

            $res = createAndSendBusinessInvitation($id, $targetEmail, $targetName, $bus['business_name'], $adminId, $db);
            if ($res['success']) {
                logAdminActivity($adminId, 'invitation_resent', 'business_invitation', $res['invitation_id'], "Resent invitation to {$targetEmail} for business {$bus['business_name']} (previous pending invalidated)", $db);

                sendJson([
                    'success'         => true,
                    'message'         => ($res['delivery_status'] === 'sent') ? 'Invitation resent successfully.' : 'New invitation created, but email delivery failed: ' . ($res['delivery_error'] ?? 'Unknown error'),
                    'delivery_status' => $res['delivery_status'],
                    'delivery_error'  => $res['delivery_error'],
                    'expires_at'      => $res['expires_at'],
                    'activation_url'  => $res['activation_url']
                ]);
            } else {
                sendJson(['success' => false, 'message' => 'Failed to resend invitation: ' . ($res['error'] ?? 'Unknown error')], 500);
            }
        }

        // 6d. Revoke Pending Invitation
        if (preg_match('#^/admin/businesses/(\d+)/revoke-invite$#', $apiPath, $matches) && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $id = (int)$matches[1];
            $stmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
            $stmt->execute([$id]);
            $bus = $stmt->fetch();
            if (!$bus) {
                sendJson(['success' => false, 'message' => 'Business not found.'], 404);
            }

            $upd = $db->prepare("
                UPDATE business_invitations 
                SET status = 'revoked', revoked_at = NOW() 
                WHERE business_id = ? AND status = 'pending'
            ");
            $upd->execute([$id]);
            $revokedCount = $upd->rowCount();

            if ($revokedCount > 0) {
                $db->prepare("UPDATE businesses SET onboarding_status = 'not_started' WHERE id = ? AND onboarding_status = 'invitation_pending'")->execute([$id]);
                logAdminActivity($adminId, 'invitation_revoked', 'business', $id, "Revoked active pending invitation(s) for {$bus['business_name']}", $db);
                sendJson(['success' => true, 'message' => 'Pending invitation revoked successfully.']);
            } else {
                sendJson(['success' => false, 'message' => 'No active pending invitation found to revoke.'], 422);
            }
        }

        // 6e. Get Invitation History for Business
        if (preg_match('#^/admin/businesses/(\d+)/invitations$#', $apiPath, $matches) && $method === 'GET') {
            $id = (int)$matches[1];
            $stmt = $db->prepare("
                SELECT id, business_id, invited_email, invited_role, status, delivery_status, delivery_error, expires_at, accepted_at, revoked_at, created_at
                FROM business_invitations 
                WHERE business_id = ?
                ORDER BY id DESC
            ");
            $stmt->execute([$id]);
            $invs = $stmt->fetchAll();
            sendJson(['success' => true, 'data' => $invs]);
        }

        // 7. Users / Business Owners Management List
        if ($apiPath === '/admin/users' && $method === 'GET') {
            $search = trim($_GET['search'] ?? '');
            $role   = trim($_GET['role'] ?? '');
            $status = trim($_GET['status'] ?? '');
            $page   = max(1, (int)($_GET['page'] ?? 1));
            $limit  = max(1, min(100, (int)($_GET['limit'] ?? 10)));
            $offset = ($page - 1) * $limit;

            $where = "WHERE 1=1";
            $params = [];

            if ($role !== '' && $role !== 'all') {
                if ($role === 'super_admin') {
                    $where .= " AND u.role = 'super_admin'";
                } else {
                    $where .= " AND bu.role = ?";
                    $params[] = $role;
                }
            }

            if ($status !== '' && $status !== 'all') {
                $where .= " AND u.status = ?";
                $params[] = $status;
            }

            if ($search !== '') {
                $where .= " AND (u.name LIKE ? OR u.email LIKE ? OR b.business_name LIKE ?)";
                $s = "%$search%";
                $params[] = $s;
                $params[] = $s;
                $params[] = $s;
            }

            $countSql = "
                SELECT COUNT(DISTINCT u.id) 
                FROM users u
                LEFT JOIN business_users bu ON bu.user_id = u.id
                LEFT JOIN businesses b ON bu.business_id = b.id
                $where
            ";
            $countStmt = $db->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "
                SELECT u.id, u.name, u.email, u.role as platform_role, u.status as account_status, u.created_at,
                       GROUP_CONCAT(CONCAT(b.business_name, ' (', bu.role, ')') SEPARATOR ', ') as businesses_summary,
                       (SELECT apr.status FROM admin_password_resets apr WHERE apr.user_id = u.id AND apr.expires_at >= NOW() AND apr.status IN ('pending', 'verified') ORDER BY apr.id DESC LIMIT 1) AS active_temp_status,
                       (SELECT apr.expires_at FROM admin_password_resets apr WHERE apr.user_id = u.id AND apr.expires_at >= NOW() AND apr.status IN ('pending', 'verified') ORDER BY apr.id DESC LIMIT 1) AS active_temp_expires_at,
                       (SELECT apr.temporary_password_prefix FROM admin_password_resets apr WHERE apr.user_id = u.id AND apr.expires_at >= NOW() AND apr.status IN ('pending', 'verified') ORDER BY apr.id DESC LIMIT 1) AS active_temp_prefix
                FROM users u
                LEFT JOIN business_users bu ON bu.user_id = u.id
                LEFT JOIN businesses b ON bu.business_id = b.id
                $where
                GROUP BY u.id
                ORDER BY u.id DESC
                LIMIT $limit OFFSET $offset
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $users = $stmt->fetchAll();

            sendJson([
                'success' => true,
                'data' => $users,
                'pagination' => [
                    'total' => $total,
                    'page'  => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]);
        }

        // 8. User Details View
        if (preg_match('#^/admin/users/(\d+)$#', $apiPath, $matches) && $method === 'GET') {
            $id = (int)$matches[1];
            $stmt = $db->prepare("SELECT id, name, email, role as platform_role, status as account_status, created_at, updated_at FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $u = $stmt->fetch();
            if (!$u) {
                sendJson(['success' => false, 'message' => 'User account not found.'], 404);
            }

            // Fetch business memberships
            $mStmt = $db->prepare("
                SELECT bu.id, bu.role as membership_role, bu.status as membership_status, bu.created_at,
                       b.id as business_id, b.business_name, b.status as business_status, b.currency
                FROM business_users bu
                JOIN businesses b ON bu.business_id = b.id
                WHERE bu.user_id = ?
                ORDER BY b.id ASC
            ");
            $mStmt->execute([$id]);
            $memberships = $mStmt->fetchAll();

            sendJson([
                'success'     => true,
                'user'        => $u,
                'memberships' => $memberships
            ]);
        }

        // 9. Update User Account Status
        if (preg_match('#^/admin/users/(\d+)/status$#', $apiPath, $matches) && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $id = (int)$matches[1];
            if ($id === $adminId) {
                sendJson(['success' => false, 'message' => 'You cannot modify your own administrative account status.'], 422);
            }

            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $targetUser = $stmt->fetch();
            if (!$targetUser) {
                sendJson(['success' => false, 'message' => 'User not found.'], 404);
            }

            $input = getJsonInput();
            $newStatus = trim($input['status'] ?? '');
            if (!in_array($newStatus, ['active', 'inactive', 'suspended'])) {
                sendJson(['success' => false, 'message' => 'Invalid status transition.'], 422);
            }

            $db->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
            logAdminActivity($adminId, 'user_status_updated', 'user', $id, "Updated user '{$targetUser['email']}' status to: {$newStatus}", $db);

            sendJson(['success' => true, 'message' => "User status updated to '{$newStatus}'."]);
        }

        // 9b. Generate 24-Hour Temporary Password (Phase 6)
        if (preg_match('#^/admin/users/(\d+)/temporary-password$#', $apiPath, $matches) && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $targetId = (int)$matches[1];
            $input = getJsonInput();
            $adminPassword = $input['admin_password'] ?? '';

            // Step-up authentication: require Super Admin password
            if (empty($adminPassword)) {
                sendJson(['success' => false, 'code' => 'STEP_UP_REQUIRED', 'message' => 'Administrator password is required to authorize temporary password generation.'], 401);
            }

            $aStmt = $db->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $aStmt->execute([$adminId]);
            $adminRow = $aStmt->fetch(PDO::FETCH_ASSOC);

            if (!$adminRow || !password_verify($adminPassword, $adminRow['password'])) {
                sendJson(['success' => false, 'code' => 'INVALID_ADMIN_PASSWORD', 'message' => 'Incorrect administrative password.'], 401);
            }

            // Target user check
            $tStmt = $db->prepare("SELECT id, name, email, role, status FROM users WHERE id = ? LIMIT 1");
            $tStmt->execute([$targetId]);
            $targetUser = $tStmt->fetch(PDO::FETCH_ASSOC);

            if (!$targetUser) {
                sendJson(['success' => false, 'message' => 'User account not found.'], 404);
            }

            // Cannot generate for super_admin
            if (($targetUser['role'] ?? '') === 'super_admin') {
                sendJson(['success' => false, 'message' => 'Temporary password recovery cannot be initiated for Super Admin accounts.'], 403);
            }

            // Cannot generate for suspended user
            if (($targetUser['status'] ?? '') === 'suspended') {
                sendJson(['success' => false, 'message' => 'Cannot generate temporary password for a suspended user account.'], 403);
            }

            // Generate cryptographically secure temporary password (>128 bits entropy)
            $tempPassword = generateSecureTemporaryPassword();
            $tempHash = password_hash($tempPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            $prefix = substr($tempPassword, 0, 9); // e.g. "Apex-1A2B"
            $ip = getClientIp();

            $db->beginTransaction();
            try {
                // Revoke any existing active temporary resets for this user
                $db->prepare("
                    UPDATE admin_password_resets 
                    SET status = 'revoked', revoked_at = NOW(), updated_at = NOW() 
                    WHERE user_id = ? AND status IN ('pending', 'verified')
                ")->execute([$targetId]);

                // Insert new 24-hour reset record
                $ins = $db->prepare("
                    INSERT INTO admin_password_resets 
                    (user_id, initiated_by, temporary_password_hash, temporary_password_prefix, status, delivery_status, delivery_error, issued_at, expires_at, ip_address, created_at, updated_at)
                    VALUES (?, ?, ?, ?, 'pending', 'pending', NULL, NOW(), NOW() + INTERVAL 24 HOUR, ?, NOW(), NOW())
                ");
                $ins->execute([
                    $targetId,
                    $adminId,
                    $tempHash,
                    $prefix,
                    $ip
                ]);
                $resetId = (int)$db->lastInsertId();

                // Fetch authoritative formatted expiration from MySQL
                $expStmt = $db->prepare("SELECT expires_at FROM admin_password_resets WHERE id = ?");
                $expStmt->execute([$resetId]);
                $expiresAt = $expStmt->fetchColumn();

                $db->commit();

                // Send security notification email to the Business Owner
                $mailRes = sendAdminRecoveryNotificationEmail($targetUser['email'], $expiresAt);
                $delivStatus = $mailRes['success'] ? 'sent' : 'failed';
                $delivErr = $mailRes['success'] ? null : ($mailRes['error'] ?? 'Delivery failed');

                $db->prepare("UPDATE admin_password_resets SET delivery_status = ?, delivery_error = ? WHERE id = ?")
                   ->execute([$delivStatus, $delivErr, $resetId]);

                // Audit log (never includes temporary password or secrets)
                logAdminActivity($adminId, 'temporary_password_generated', 'user', $targetId, [
                    'email'      => $targetUser['email'],
                    'prefix'     => $prefix,
                    'expires_at' => $expiresAt,
                    'delivery'   => $delivStatus,
                    'ip'         => $ip
                ], $db);

                // Return one-time display payload with plaintext temporary password
                sendJson([
                    'success'            => true,
                    'message'            => 'Temporary password generated successfully. It expires in 24 hours.',
                    'temporary_password' => $tempPassword,
                    'expires_at'         => $expiresAt,
                    'prefix'             => $prefix,
                    'target_user'        => [
                        'id'    => $targetUser['id'],
                        'name'  => $targetUser['name'],
                        'email' => $targetUser['email']
                    ],
                    'delivery_status'    => $delivStatus
                ]);
            } catch (Exception $e) {
                if ($db->inTransaction()) $db->rollBack();
                sendJson(['success' => false, 'message' => 'Failed to generate temporary password: ' . $e->getMessage()], 500);
            }
        }

        // 9c. Revoke Temporary Password (Phase 6)
        if (preg_match('#^/admin/users/(\d+)/revoke-temporary-password$#', $apiPath, $matches) && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }

            $targetId = (int)$matches[1];
            $upd = $db->prepare("
                UPDATE admin_password_resets 
                SET status = 'revoked', revoked_at = NOW(), updated_at = NOW() 
                WHERE user_id = ? AND status IN ('pending', 'verified')
            ");
            $upd->execute([$targetId]);
            $revokedCount = $upd->rowCount();

            if ($revokedCount > 0) {
                logAdminActivity($adminId, 'temporary_password_revoked', 'user', $targetId, [
                    'target_user_id' => $targetId,
                    'ip'             => getClientIp()
                ], $db);

                sendJson(['success' => true, 'message' => 'Active temporary recovery credentials revoked successfully.']);
            } else {
                sendJson(['success' => false, 'message' => 'No active temporary recovery found to revoke.'], 422);
            }
        }

        // 9d. Get Recovery Status for User (Phase 6)
        if (preg_match('#^/admin/users/(\d+)/recovery-status$#', $apiPath, $matches) && $method === 'GET') {
            $targetId = (int)$matches[1];
            $stmt = $db->prepare("
                SELECT id, user_id, initiated_by, temporary_password_prefix, status, delivery_status, delivery_error,
                       issued_at, expires_at, (expires_at < NOW()) AS is_expired, consumed_at, revoked_at, created_at
                FROM admin_password_resets 
                WHERE user_id = ? 
                ORDER BY id DESC LIMIT 1
            ");
            $stmt->execute([$targetId]);
            $recovery = $stmt->fetch(PDO::FETCH_ASSOC);

            sendJson(['success' => true, 'recovery' => $recovery]);
        }

        // 10. Audit Activity Logs List
        if ($apiPath === '/admin/logs' && $method === 'GET') {
            $search = trim($_GET['search'] ?? '');
            $action = trim($_GET['action'] ?? '');
            $page   = max(1, (int)($_GET['page'] ?? 1));
            $limit  = max(1, min(100, (int)($_GET['limit'] ?? 15)));
            $offset = ($page - 1) * $limit;

            $where = "WHERE 1=1";
            $params = [];

            if ($action !== '') {
                $where .= " AND l.action = ?";
                $params[] = $action;
            }

            if ($search !== '') {
                $where .= " AND (l.action LIKE ? OR l.details LIKE ? OR u.name LIKE ?)";
                $s = "%$search%";
                $params[] = $s;
                $params[] = $s;
                $params[] = $s;
            }

            $countStmt = $db->prepare("SELECT COUNT(*) FROM admin_activity_logs l LEFT JOIN users u ON l.admin_user_id = u.id $where");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "
                SELECT l.*, u.name as admin_name, u.email as admin_email
                FROM admin_activity_logs l
                LEFT JOIN users u ON l.admin_user_id = u.id
                $where
                ORDER BY l.id DESC
                LIMIT $limit OFFSET $offset
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $logs = $stmt->fetchAll();

            sendJson([
                'success' => true,
                'data' => $logs,
                'pagination' => [
                    'total' => $total,
                    'page'  => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]);
        }

        // 12. Super Admin SMTP Settings Endpoints (Complete SMTP Management)
        if ($apiPath === '/admin/smtp' && $method === 'GET') {
            $stmt = $db->query("
                SELECT s.*, u.name AS updater_name, u.email AS updater_email 
                FROM smtp_settings s 
                LEFT JOIN users u ON s.updated_by = u.id 
                ORDER BY s.id ASC LIMIT 1
            ");
            $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;

            if (!$row) {
                sendJson([
                    'success'    => true,
                    'configured' => false,
                    'data'       => [
                        'smtp_enabled'           => false,
                        'smtp_host'              => '',
                        'smtp_port'              => 587,
                        'smtp_username'          => '',
                        'is_password_configured' => false,
                        'encryption_type'        => 'tls',
                        'sender_email'           => '',
                        'sender_name'            => 'Apex Inventory',
                        'reply_to_email'         => '',
                        'last_test_status'       => 'never_tested',
                        'last_test_message'      => null,
                        'last_tested_at'         => null,
                        'updated_at'             => null,
                        'updater_name'           => null
                    ]
                ]);
            }

            sendJson([
                'success'    => true,
                'configured' => true,
                'data'       => [
                    'id'                     => (int)$row['id'],
                    'smtp_enabled'           => (bool)$row['smtp_enabled'],
                    'smtp_host'              => (string)($row['smtp_host'] ?? ''),
                    'smtp_port'              => (int)($row['smtp_port'] ?? 587),
                    'smtp_username'          => (string)($row['smtp_username'] ?? ''),
                    'is_password_configured' => !empty($row['smtp_password_encrypted']),
                    'encryption_type'        => (string)($row['encryption_type'] ?? 'tls'),
                    'sender_email'           => (string)($row['sender_email'] ?? ''),
                    'sender_name'            => (string)($row['sender_name'] ?? 'Apex Inventory'),
                    'reply_to_email'         => (string)($row['reply_to_email'] ?? ''),
                    'last_test_status'       => (string)($row['last_test_status'] ?? 'never_tested'),
                    'last_test_message'      => $row['last_test_message'] ?? null,
                    'last_tested_at'         => $row['last_tested_at'] ?? null,
                    'updated_at'             => $row['updated_at'] ?? null,
                    'updated_by'             => $row['updated_by'] ? (int)$row['updated_by'] : null,
                    'updater_name'           => $row['updater_name'] ?? 'System'
                ]
            ]);
        }

        if ($apiPath === '/admin/smtp' && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }
            $input = getJsonInput();

            $host = trim($input['smtp_host'] ?? '');
            $port = (int)($input['smtp_port'] ?? 587);
            $username = trim($input['smtp_username'] ?? '');
            $password = $input['smtp_password'] ?? null;
            $clearPassword = !empty($input['clear_password']);
            $encryption = strtolower(trim($input['encryption_type'] ?? 'tls'));
            $senderEmail = trim($input['sender_email'] ?? '');
            $senderName = trim($input['sender_name'] ?? 'Apex Inventory');
            $replyToEmail = trim($input['reply_to_email'] ?? '');
            $enabled = isset($input['smtp_enabled']) ? (int)(bool)$input['smtp_enabled'] : 1;

            // Form Validation
            if (empty($host)) {
                sendJson(['success' => false, 'message' => 'SMTP Host is required.'], 422);
            }
            $allowedPorts = [25, 465, 587, 2525, 1025];
            if (!in_array($port, $allowedPorts, true)) {
                sendJson(['success' => false, 'message' => "Port {$port} is not supported for SMTP. Approved ports: " . implode(', ', $allowedPorts) . "."], 422);
            }
            if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
                sendJson(['success' => false, 'message' => 'Encryption type must be TLS, SSL/TLS, or none.'], 422);
            }
            if (empty($senderEmail) || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
                sendJson(['success' => false, 'message' => 'A valid Sender Email address is required.'], 422);
            }
            if (!empty($replyToEmail) && !filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
                sendJson(['success' => false, 'message' => 'Reply-To Email must be a valid email address.'], 422);
            }

            // SSRF Host Validation
            $lowHost = strtolower($host);
            if ($lowHost === '169.254.169.254' || strpos($lowHost, 'metadata.google.internal') !== false || strpos($lowHost, '::ffff:169.254.169.254') !== false) {
                sendJson(['success' => false, 'message' => 'Restricted network destination cannot be targeted.'], 422);
            }

            // Fetch existing record
            $existing = $db->query("SELECT * FROM smtp_settings ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

            $encryptedPassword = $existing ? $existing['smtp_password_encrypted'] : null;
            $passwordChanged = false;

            if ($clearPassword) {
                $encryptedPassword = null;
                $passwordChanged = true;
            } elseif ($password !== null && $password !== '') {
                $encryptedPassword = encryptSmtpCredential($password);
                $passwordChanged = true;
            }

            // Test 26: Changing SMTP credentials or destination invalidates previous test status
            $credentialsChanged = $passwordChanged ||
                ($existing && (
                    $existing['smtp_host'] !== $host ||
                    (int)$existing['smtp_port'] !== $port ||
                    $existing['smtp_username'] !== $username ||
                    $existing['encryption_type'] !== $encryption
                ));

            $lastTestStatus = $credentialsChanged ? 'never_tested' : ($existing['last_test_status'] ?? 'never_tested');
            $lastTestMessage = $credentialsChanged ? null : ($existing['last_test_message'] ?? null);
            $lastTestedAt = $credentialsChanged ? null : ($existing['last_tested_at'] ?? null);

            if ($existing) {
                $stmt = $db->prepare("
                    UPDATE smtp_settings SET
                        smtp_enabled = ?,
                        smtp_host = ?,
                        smtp_port = ?,
                        smtp_username = ?,
                        smtp_password_encrypted = ?,
                        encryption_type = ?,
                        sender_email = ?,
                        sender_name = ?,
                        reply_to_email = ?,
                        last_test_status = ?,
                        last_test_message = ?,
                        last_tested_at = ?,
                        updated_by = ?,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
                    $enabled,
                    $host,
                    $port,
                    $username,
                    $encryptedPassword,
                    $encryption,
                    $senderEmail,
                    $senderName,
                    !empty($replyToEmail) ? $replyToEmail : null,
                    $lastTestStatus,
                    $lastTestMessage,
                    $lastTestedAt,
                    $adminId,
                    $existing['id']
                ]);
                $smtpId = (int)$existing['id'];
                $action = $passwordChanged ? 'smtp_password_replaced' : 'smtp_config_updated';
            } else {
                $stmt = $db->prepare("
                    INSERT INTO smtp_settings (
                        smtp_enabled, smtp_host, smtp_port, smtp_username, smtp_password_encrypted,
                        encryption_type, sender_email, sender_name, reply_to_email,
                        last_test_status, last_test_message, last_tested_at, updated_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $enabled,
                    $host,
                    $port,
                    $username,
                    $encryptedPassword,
                    $encryption,
                    $senderEmail,
                    $senderName,
                    !empty($replyToEmail) ? $replyToEmail : null,
                    $lastTestStatus,
                    $lastTestMessage,
                    $lastTestedAt,
                    $adminId
                ]);
                $smtpId = (int)$db->lastInsertId();
                $action = 'smtp_config_created';
            }

            // Audit log without sensitive passwords or secrets
            logAdminActivity($adminId, $action, 'smtp_settings', $smtpId, [
                'host'         => $host,
                'port'         => $port,
                'username'     => !empty($username) ? $username : '(none)',
                'encryption'   => $encryption,
                'enabled'      => (bool)$enabled,
                'has_password' => !empty($encryptedPassword)
            ], $db);

            sendJson([
                'success' => true,
                'message' => 'SMTP settings saved successfully.',
                'data' => [
                    'id'                     => $smtpId,
                    'smtp_enabled'           => (bool)$enabled,
                    'smtp_host'              => $host,
                    'smtp_port'              => $port,
                    'smtp_username'          => $username,
                    'is_password_configured' => !empty($encryptedPassword),
                    'encryption_type'        => $encryption,
                    'sender_email'           => $senderEmail,
                    'sender_name'            => $senderName,
                    'reply_to_email'         => $replyToEmail,
                    'last_test_status'       => $lastTestStatus,
                    'last_test_message'      => $lastTestMessage,
                    'last_tested_at'         => $lastTestedAt
                ]
            ]);
        }

        if ($apiPath === '/admin/smtp/test-connection' && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }
            $input = getJsonInput();

            $existing = $db->query("SELECT * FROM smtp_settings ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

            $host = trim($input['smtp_host'] ?? ($existing['smtp_host'] ?? ''));
            $port = (int)($input['smtp_port'] ?? ($existing['smtp_port'] ?? 587));
            $username = trim($input['smtp_username'] ?? ($existing['smtp_username'] ?? ''));
            $encryption = strtolower(trim($input['encryption_type'] ?? ($existing['encryption_type'] ?? 'tls')));

            // Password priority: input password > saved decrypted password
            $password = null;
            if (isset($input['smtp_password']) && $input['smtp_password'] !== '') {
                $password = $input['smtp_password'];
            } elseif ($existing && !empty($existing['smtp_password_encrypted'])) {
                $password = decryptSmtpCredential($existing['smtp_password_encrypted']);
            }

            if (empty($host)) {
                sendJson(['success' => false, 'message' => 'SMTP Host is required for connection testing.'], 422);
            }

            $res = testSmtpConnection([
                'host'       => $host,
                'port'       => $port,
                'username'   => $username,
                'password'   => $password,
                'encryption' => $encryption,
                'timeout'    => 8
            ]);

            // Persist test result into smtp_settings
            if ($existing) {
                $newStatus = $res['success'] ? 'success' : 'failed';
                $newMsg = $res['message'];
                $upStmt = $db->prepare("
                    UPDATE smtp_settings 
                    SET last_test_status = ?, last_test_message = ?, last_tested_at = NOW() 
                    WHERE id = ?
                ");
                $upStmt->execute([$newStatus, $newMsg, $existing['id']]);
            }

            logAdminActivity($adminId, 'smtp_connection_tested', 'smtp_settings', $existing['id'] ?? 0, [
                'host'    => $host,
                'port'    => $port,
                'success' => $res['success'],
                'result'  => $res['message']
            ], $db);

            if ($res['success']) {
                sendJson([
                    'success' => true,
                    'message' => 'SMTP connection and authentication successful.',
                    'last_tested_at' => date('Y-m-d H:i:s')
                ]);
            } else {
                sendJson([
                    'success' => false,
                    'message' => 'SMTP connection failed: ' . $res['message'],
                    'last_tested_at' => date('Y-m-d H:i:s')
                ], 400);
            }
        }

        if ($apiPath === '/admin/smtp/send-test' && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }
            $input = getJsonInput();
            $recipient = trim($input['recipient_email'] ?? '');

            if (empty($recipient) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                sendJson(['success' => false, 'message' => 'Please enter a valid recipient email address.'], 422);
            }

            $res = sendTestEmail($recipient);

            $action = $res['success'] ? 'smtp_test_email_sent' : 'smtp_test_email_failed';
            logAdminActivity($adminId, $action, 'smtp_settings', 1, [
                'recipient' => $recipient,
                'success'   => $res['success'],
                'result'    => $res['message']
            ], $db);

            if ($res['success']) {
                sendJson([
                    'success' => true,
                    'message' => $res['message']
                ]);
            } else {
                sendJson([
                    'success' => false,
                    'message' => $res['message']
                ], 400);
            }
        }

        if ($apiPath === '/admin/smtp/toggle' && $method === 'POST') {
            $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
            if (!validateCsrfToken($csrfToken)) {
                sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
            }
            $input = getJsonInput();
            $enabled = !empty($input['enabled']);

            $existing = $db->query("SELECT id FROM smtp_settings ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                $stmt = $db->prepare("UPDATE smtp_settings SET smtp_enabled = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$enabled ? 1 : 0, $adminId, $existing['id']]);
                $smtpId = (int)$existing['id'];
            } else {
                $stmt = $db->prepare("INSERT INTO smtp_settings (smtp_enabled, updated_by) VALUES (?, ?)");
                $stmt->execute([$enabled ? 1 : 0, $adminId]);
                $smtpId = (int)$db->lastInsertId();
            }

            $action = $enabled ? 'smtp_service_enabled' : 'smtp_service_disabled';
            logAdminActivity($adminId, $action, 'smtp_settings', $smtpId, [
                'enabled' => $enabled
            ], $db);

            sendJson([
                'success'      => true,
                'smtp_enabled' => $enabled,
                'message'      => $enabled ? 'Email service enabled.' : 'Email service disabled.'
            ]);
        }

        sendJson(['error' => 'Admin API route not found', 'path' => $apiPath], 404);
    }

    // =============================================================
    // BUSINESS ONBOARDING WIZARD ENDPOINTS (Phase 4)
    // =============================================================
    if ($apiPath === '/onboarding/data' && $method === 'GET') {
        $curUser = getAuthenticatedUser();
        $busId = getActiveBusinessId($db);
        if (!$busId) {
            sendJson(['success' => false, 'message' => 'No active business found for onboarding.'], 403);
        }
        $busStmt = $db->prepare("SELECT * FROM businesses WHERE id = ? LIMIT 1");
        $busStmt->execute([$busId]);
        $bus = $busStmt->fetch();
        if (!$bus) {
            sendJson(['success' => false, 'message' => 'Business not found.'], 404);
        }
        sendJson([
            'success'  => true,
            'business' => $bus,
            'user'     => $curUser
        ]);
    }

    if ($apiPath === '/onboarding/save' && $method === 'POST') {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
        if (!validateCsrfToken($csrfToken)) {
            sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
        }

        $curUser = getAuthenticatedUser();
        $busId = getActiveBusinessId($db);
        if (!$busId) {
            sendJson(['success' => false, 'message' => 'No active business session found.'], 403);
        }

        $bStmt = $db->prepare("SELECT * FROM businesses WHERE id = ? LIMIT 1");
        $bStmt->execute([$busId]);
        $bus = $bStmt->fetch();
        if (!$bus) {
            sendJson(['success' => false, 'message' => 'Business not found.'], 404);
        }

        if ($bus['status'] === 'suspended') {
            sendJson(['success' => false, 'message' => 'Business account is suspended.'], 403);
        }

        $input = getJsonInput();
        $phone         = trim($input['business_phone'] ?? $bus['business_phone'] ?? '');
        $address       = trim($input['business_address'] ?? $bus['business_address'] ?? '');
        $currency      = trim($input['currency'] ?? $bus['currency'] ?? '$');
        $timezone      = trim($input['timezone'] ?? $bus['timezone'] ?? 'UTC');
        $dateFormat    = trim($input['date_format'] ?? $bus['date_format'] ?? 'YYYY-MM-DD');
        $invoicePrefix = trim($input['invoice_prefix'] ?? $bus['invoice_prefix'] ?? 'INV-');

        if (empty($currency)) $currency = '$';
        if (empty($timezone)) $timezone = 'UTC';

        try {
            $db->beginTransaction();

            $upd = $db->prepare("
                UPDATE businesses 
                SET business_phone = ?, 
                    business_address = ?, 
                    currency = ?, 
                    timezone = ?, 
                    date_format = ?, 
                    invoice_prefix = ?,
                    onboarding_status = 'completed',
                    status = 'active'
                WHERE id = ?
            ");
            $upd->execute([$phone, $address, $currency, $timezone, $dateFormat, $invoicePrefix, $busId]);

            // Seed default settings into legacy settings table if compatible
            try {
                $settingKeys = [
                    'currency'       => $currency,
                    'timezone'       => $timezone,
                    'date_format'    => $dateFormat,
                    'invoice_prefix' => $invoicePrefix,
                    'company_name'   => $bus['business_name']
                ];
                foreach ($settingKeys as $sk => $sv) {
                    $chkS = $db->prepare("SELECT id FROM settings WHERE business_id = ? AND `key` = ? LIMIT 1");
                    $chkS->execute([$busId, $sk]);
                    if (!$chkS->fetch()) {
                        $insS = $db->prepare("INSERT INTO settings (business_id, `key`, `value`, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
                        $insS->execute([$busId, $sk, $sv]);
                    } else {
                        $updS = $db->prepare("UPDATE settings SET `value` = ?, updated_at = NOW() WHERE business_id = ? AND `key` = ?");
                        $updS->execute([$sv, $busId, $sk]);
                    }
                }
            } catch (Exception $e) {
                // Ignore key collision on legacy settings table
            }

            logAdminActivity((int)$curUser['id'], 'business_onboarding_completed', 'business', $busId, "Completed business setup and activated business: {$bus['business_name']}", $db);

            $db->commit();

            sendJson([
                'success'  => true,
                'message'  => 'Business setup completed successfully! Your inventory dashboard is now active.',
                'redirect' => 'dashboard.php'
            ]);
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            sendJson(['success' => false, 'message' => 'Failed to save setup: ' . $e->getMessage()], 500);
        }
    }

    // Change Password Endpoint (Protected)
    if ($apiPath === '/change-password' && $method === 'POST') {
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $input = getJsonInput();
        if (!validateCsrfToken($csrfToken) && !validateCsrfToken($input['csrf_token'] ?? '')) {
            sendJson(['success' => false, 'message' => 'CSRF security token invalid.'], 403);
        }

        $currentPass = trim($input['current_password'] ?? '');
        $newPass = trim($input['new_password'] ?? '');
        $currUser = getAuthenticatedUser();
        if (!$currUser || empty($currUser['email'])) {
            sendJson(['success' => false, 'message' => 'Authentication required.'], 401);
        }
        $userEmail = $currUser['email'];

        if (empty($currentPass) || empty($newPass)) {
            sendJson(['success' => false, 'message' => 'Please provide both current and new password.'], 422);
        }

        if (strlen($newPass) < 8) {
            sendJson(['success' => false, 'message' => 'New password must be at least 8 characters long.'], 422);
        }

        if ($currentPass === $newPass) {
            sendJson(['success' => false, 'message' => 'New password cannot be the same as your current password.'], 422);
        }

        $stmt = $db->prepare("SELECT id, name, email, role, session_version, password FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$userEmail]);
        $user = $stmt->fetch();

        if ($user && password_verify($currentPass, $user['password'])) {
            $hashed = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
            $newSessionVersion = ((int)($user['session_version'] ?? 1)) + 1;

            $updateStmt = $db->prepare("UPDATE users SET password = ?, session_version = ?, updated_at = NOW() WHERE id = ?");
            $updateStmt->execute([$hashed, $newSessionVersion, $user['id']]);

            // Keep current session authenticated with the updated version
            if (isset($_SESSION['user'])) {
                $_SESSION['user']['session_version'] = $newSessionVersion;
            }
            if (isset($_SESSION['apex_user'])) {
                $_SESSION['apex_user']['session_version'] = $newSessionVersion;
            }

            // Log security event
            logAdminActivity((int)$user['id'], 'password_changed', 'user', (int)$user['id'], [
                'email'            => $user['email'],
                'sessions_revoked' => true,
                'ip'               => getClientIp()
            ], $db);

            // Security notification email
            sendPasswordChangedAlert($user['email']);

            sendJson(['success' => true, 'message' => 'Password updated successfully! Other active sessions have been revoked.']);
        } else {
            sendJson(['success' => false, 'message' => 'Current password is incorrect.'], 422);
        }
    }

    // ---------------- BUSINESS CONTEXT ----------------
    // Get authorized businesses for authenticated user
    if ($apiPath === '/businesses' && $method === 'GET') {
        $user = getAuthenticatedUser();
        $businesses = getUserBusinesses((int)$user['id'], $db);
        sendJson($businesses);
    }

    // Switch active business context
    if ($apiPath === '/businesses/switch' && $method === 'POST') {
        $user = getAuthenticatedUser();
        $input = getJsonInput();
        $targetBusId = (int)($input['business_id'] ?? 0);
        if ($targetBusId <= 0) {
            sendJson(['success' => false, 'message' => 'Invalid business ID.'], 400);
        }
        if (switchActiveBusiness((int)$user['id'], $targetBusId, $db)) {
            sendJson([
                'success'         => true,
                'message'         => 'Active business switched successfully.',
                'active_business' => getCurrentBusiness($db)
            ]);
        } else {
            sendJson(['success' => false, 'message' => 'Unauthorized or suspended business.'], 403);
        }
    }

    // ---------------- SETTINGS ----------------
    if ($apiPath === '/settings') {
        $busId = requireBusinessAccess($db);
        if ($method === 'GET') {
            $stmt = $db->prepare("SELECT `key`, `value` FROM settings WHERE business_id = ?");
            $stmt->execute([$busId]);
            $rows = $stmt->fetchAll();
            $settings = [];
            foreach ($rows as $r) {
                $settings[$r['key']] = $r['value'];
            }
            sendJson($settings);
        } elseif ($method === 'POST' || $method === 'PUT') {
            $input = getJsonInput();
            $stmt = $db->prepare("INSERT INTO settings (business_id, `key`, `value`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
            foreach ($input as $k => $v) {
                $stmt->execute([$busId, $k, (string)$v]);
            }
            $stmt = $db->prepare("SELECT `key`, `value` FROM settings WHERE business_id = ?");
            $stmt->execute([$busId]);
            $rows = $stmt->fetchAll();
            $settings = [];
            foreach ($rows as $r) {
                $settings[$r['key']] = $r['value'];
            }
            sendJson([
                'success' => true,
                'message' => 'Settings updated successfully.',
                'settings' => $settings
            ]);
        }
    }

    // Database Backup (.sql) — Restricted to Super Admin
    if ($apiPath === '/settings/backup' && $method === 'GET') {
        requireUserRole('super_admin');

        $tables = ['businesses', 'users', 'business_users', 'vendors', 'customers', 'products', 'transactions', 'notifications', 'settings'];
        $sqlDump = "-- Apex Inventory Management System Backup\n";
        $sqlDump .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
        $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $tbl) {
            $create = $db->query("SHOW CREATE TABLE `{$tbl}`")->fetch();
            $sqlDump .= "DROP TABLE IF EXISTS `{$tbl}`;\n";
            $sqlDump .= $create['Create Table'] . ";\n\n";

            $rows = $db->query("SELECT * FROM `{$tbl}`")->fetchAll();
            if (!empty($rows)) {
                $sqlDump .= "INSERT INTO `{$tbl}` VALUES \n";
                $inserts = [];
                foreach ($rows as $row) {
                    $vals = [];
                    foreach ($row as $val) {
                        $vals[] = is_null($val) ? 'NULL' : $db->quote($val);
                    }
                    $inserts[] = "(" . implode(", ", $vals) . ")";
                }
                $sqlDump .= implode(",\n", $inserts) . ";\n\n";
            }
        }
        $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $sqlDump;
        exit;
    }

    // Database Restore (.sql) — Restricted to Super Admin with CSRF Protection
    if ($apiPath === '/settings/restore' && $method === 'POST') {
        requireUserRole('super_admin');

        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
        if (!validateCsrfToken($csrfToken)) {
            sendJson(['success' => false, 'message' => 'CSRF security verification failed.'], 403);
        }

        $content = '';
        if (isset($_FILES['sql_file'])) {
            $content = file_get_contents($_FILES['sql_file']['tmp_name']);
        } else {
            $content = file_get_contents('php://input');
        }

        if (empty($content)) {
            sendJson(['success' => false, 'message' => 'No SQL content provided.'], 400);
        }

        try {
            $db->exec("SET FOREIGN_KEY_CHECKS=0;");
            $queries = explode(";\n", $content);
            foreach ($queries as $q) {
                $trimmed = trim($q);
                if (!empty($trimmed) && strpos($trimmed, '--') !== 0) {
                    $db->exec($trimmed . ';');
                }
            }
            $db->exec("SET FOREIGN_KEY_CHECKS=1;");
            sendJson(['success' => true, 'message' => 'Database restored successfully.']);
        } catch (Exception $e) {
            $db->exec("SET FOREIGN_KEY_CHECKS=1;");
            sendJson(['success' => false, 'message' => 'Restore failed: ' . $e->getMessage()], 500);
        }
    }

    // ---------------- PRODUCTS ----------------
    if ($apiPath === '/products') {
        $busId = requireBusinessAccess($db);
        if ($method === 'GET') {
            $search = $_GET['search'] ?? '';
            $category = $_GET['category'] ?? '';

            $sql = "SELECT p.*, v.company_name as vendor_name, v.contact_person, v.phone as vendor_phone, v.email as vendor_email 
                    FROM products p 
                    LEFT JOIN vendors v ON p.vendor_id = v.id AND v.business_id = ?
                    WHERE p.business_id = ?";
            $params = [$busId, $busId];

            if ($search !== '') {
                $sql .= " AND (p.name LIKE ? OR p.category LIKE ?)";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }
            if ($category !== '') {
                $sql .= " AND p.category = ?";
                $params[] = $category;
            }

            $sql .= " ORDER BY p.name ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();

            foreach ($products as &$p) {
                $p['id'] = (int)$p['id'];
                $p['business_id'] = (int)$p['business_id'];
                $p['quantity'] = (int)$p['quantity'];
                $p['purchase_price'] = (float)$p['purchase_price'];
                $p['sale_price'] = (float)$p['sale_price'];
                $p['profit'] = (float)$p['profit'];
                $p['units_per_outer'] = (int)$p['units_per_outer'];
                $p['vendor'] = [
                    'id' => (int)$p['vendor_id'],
                    'company_name' => $p['vendor_name'] ?? '',
                    'contact_person' => $p['contact_person'] ?? '',
                    'phone' => $p['vendor_phone'] ?? '',
                    'email' => $p['vendor_email'] ?? ''
                ];
            }
            sendJson($products);
        } elseif ($method === 'POST') {
            $input = getJsonInput();
            $vendorId = (int)($input['vendor_id'] ?? 0);

            // Cross-business validation: ensure vendor belongs to this business
            if ($vendorId > 0) {
                $vCheck = $db->prepare("SELECT id FROM vendors WHERE id = ? AND business_id = ?");
                $vCheck->execute([$vendorId, $busId]);
                if (!$vCheck->fetch()) {
                    sendJson(['success' => false, 'message' => 'Invalid vendor selected for this business.'], 422);
                }
            } else {
                sendJson(['success' => false, 'message' => 'A valid vendor is required.'], 422);
            }

            $purchasePrice = (float)($input['purchase_price'] ?? 0);
            $salePrice = (float)($input['sale_price'] ?? 0);
            $profit = $salePrice - $purchasePrice;

            $stmt = $db->prepare("INSERT INTO products (business_id, name, category, quantity, unit_type, packing_type, outer_pack, units_per_outer, purchase_price, sale_price, profit, vendor_id, description) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $busId,
                $input['name'] ?? '',
                $input['category'] ?? '',
                (int)($input['quantity'] ?? 0),
                $input['unit_type'] ?? 'Pcs',
                $input['packing_type'] ?? 'Single',
                $input['outer_pack'] ?? 'None',
                (int)($input['units_per_outer'] ?? 1),
                $purchasePrice,
                $salePrice,
                $profit,
                $vendorId > 0 ? $vendorId : null,
                $input['description'] ?? null
            ]);
            $newId = (int)$db->lastInsertId();

            // Check reorder level notification
            $reorderLevel = 5;
            $setStmt = $db->prepare("SELECT `value` FROM settings WHERE business_id = ? AND `key` = 'reorder_level'");
            $setStmt->execute([$busId]);
            if ($row = $setStmt->fetch()) $reorderLevel = (int)$row['value'];

            $qty = (int)($input['quantity'] ?? 0);
            if ($qty <= $reorderLevel) {
                $isOut = ($qty === 0);
                $title = $isOut ? 'Out of Stock Alert' : 'Low Stock Alert';
                $type = $isOut ? 'out_of_stock' : 'low_stock';
                $notifStmt = $db->prepare("INSERT INTO notifications (business_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 0)");
                $notifStmt->execute([$busId, $title, "Product \"{$input['name']}\" current quantity: {$qty}. Reorder suggested.", $type]);
            }

            $prodStmt = $db->prepare("SELECT p.*, v.company_name as vendor_name FROM products p LEFT JOIN vendors v ON p.vendor_id = v.id WHERE p.id = ? AND p.business_id = ?");
            $prodStmt->execute([$newId, $busId]);
            $prod = $prodStmt->fetch();

            sendJson([
                'success' => true,
                'message' => 'Product added successfully.',
                'product' => $prod
            ], 201);
        }
    }

    if (preg_match('#^/products/(\d+)$#', $apiPath, $matches)) {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        if ($method === 'GET') {
            $stmt = $db->prepare("SELECT p.*, v.company_name as vendor_name FROM products p LEFT JOIN vendors v ON p.vendor_id = v.id WHERE p.id = ? AND p.business_id = ?");
            $stmt->execute([$id, $busId]);
            $p = $stmt->fetch();
            if (!$p) sendJson(['error' => 'Product not found'], 404);
            sendJson($p);
        } elseif ($method === 'PUT') {
            $input = getJsonInput();
            $vendorId = (int)($input['vendor_id'] ?? 0);

            // Cross-business validation: ensure product belongs to this business
            $chkProd = $db->prepare("SELECT id FROM products WHERE id = ? AND business_id = ?");
            $chkProd->execute([$id, $busId]);
            if (!$chkProd->fetch()) {
                sendJson(['error' => 'Product not found'], 404);
            }

            // Cross-business validation: ensure vendor belongs to this business
            if ($vendorId > 0) {
                $vCheck = $db->prepare("SELECT id FROM vendors WHERE id = ? AND business_id = ?");
                $vCheck->execute([$vendorId, $busId]);
                if (!$vCheck->fetch()) {
                    sendJson(['success' => false, 'message' => 'Invalid vendor selected for this business.'], 422);
                }
            }

            $purchasePrice = (float)($input['purchase_price'] ?? 0);
            $salePrice = (float)($input['sale_price'] ?? 0);
            $profit = $salePrice - $purchasePrice;

            $stmt = $db->prepare("UPDATE products SET name = ?, category = ?, quantity = ?, unit_type = ?, packing_type = ?, outer_pack = ?, units_per_outer = ?, purchase_price = ?, sale_price = ?, profit = ?, vendor_id = ?, description = ? WHERE id = ? AND business_id = ?");
            $stmt->execute([
                $input['name'] ?? '',
                $input['category'] ?? '',
                (int)($input['quantity'] ?? 0),
                $input['unit_type'] ?? 'Pcs',
                $input['packing_type'] ?? 'Single',
                $input['outer_pack'] ?? 'None',
                (int)($input['units_per_outer'] ?? 1),
                $purchasePrice,
                $salePrice,
                $profit,
                $vendorId > 0 ? $vendorId : null,
                $input['description'] ?? null,
                $id,
                $busId
            ]);

            // Reorder check
            $reorderLevel = 5;
            $setStmt = $db->prepare("SELECT `value` FROM settings WHERE business_id = ? AND `key` = 'reorder_level'");
            $setStmt->execute([$busId]);
            if ($row = $setStmt->fetch()) $reorderLevel = (int)$row['value'];

            $qty = (int)($input['quantity'] ?? 0);
            if ($qty <= $reorderLevel) {
                $isOut = ($qty === 0);
                $title = $isOut ? 'Out of Stock Alert' : 'Low Stock Alert';
                $type = $isOut ? 'out_of_stock' : 'low_stock';
                $notifStmt = $db->prepare("INSERT INTO notifications (business_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 0)");
                $notifStmt->execute([$busId, $title, "Product \"{$input['name']}\" current quantity: {$qty}. Reorder suggested.", $type]);
            }

            $stmt = $db->prepare("SELECT p.*, v.company_name as vendor_name FROM products p LEFT JOIN vendors v ON p.vendor_id = v.id WHERE p.id = ? AND p.business_id = ?");
            $stmt->execute([$id, $busId]);
            $prod = $stmt->fetch();

            sendJson([
                'success' => true,
                'message' => 'Product updated successfully.',
                'product' => $prod
            ]);
        } elseif ($method === 'DELETE') {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ? AND business_id = ?");
            $stmt->execute([$id, $busId]);
            if ($stmt->rowCount() === 0) {
                sendJson(['error' => 'Product not found'], 404);
            }
            sendJson(['success' => true, 'message' => 'Product deleted successfully.']);
        }
    }

    // ---------------- CUSTOMERS ----------------
    if ($apiPath === '/customers') {
        $busId = requireBusinessAccess($db);
        if ($method === 'GET') {
            $search = $_GET['search'] ?? '';
            $sql = "SELECT * FROM customers WHERE business_id = ?";
            $params = [$busId];
            if ($search !== '') {
                $sql .= " AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }
            $sql .= " ORDER BY name ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $custs = $stmt->fetchAll();
            foreach ($custs as &$c) {
                $c['id'] = (int)$c['id'];
                $c['business_id'] = (int)$c['business_id'];
                $c['total_orders'] = (int)$c['total_orders'];
                $c['total_amount'] = (float)$c['total_amount'];
            }
            sendJson($custs);
        } elseif ($method === 'POST') {
            $input = getJsonInput();
            $stmt = $db->prepare("INSERT INTO customers (business_id, name, phone, email, address, total_orders, total_amount) VALUES (?, ?, ?, ?, ?, 0, 0.00)");
            $stmt->execute([
                $busId,
                $input['name'] ?? '',
                $input['phone'] ?? '',
                $input['email'] ?? '',
                $input['address'] ?? null
            ]);
            $newId = (int)$db->lastInsertId();
            $stmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND business_id = ?");
            $stmt->execute([$newId, $busId]);
            $cust = $stmt->fetch();
            sendJson([
                'success' => true,
                'message' => 'Customer created successfully.',
                'customer' => $cust
            ], 201);
        }
    }

    if (preg_match('#^/customers/(\d+)$#', $apiPath, $matches)) {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        if ($method === 'GET') {
            $stmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND business_id = ?");
            $stmt->execute([$id, $busId]);
            $c = $stmt->fetch();
            if (!$c) sendJson(['error' => 'Customer not found'], 404);
            sendJson($c);
        } elseif ($method === 'PUT') {
            $input = getJsonInput();
            $stmt = $db->prepare("UPDATE customers SET name = ?, phone = ?, email = ?, address = ? WHERE id = ? AND business_id = ?");
            $stmt->execute([
                $input['name'] ?? '',
                $input['phone'] ?? '',
                $input['email'] ?? '',
                $input['address'] ?? null,
                $id,
                $busId
            ]);
            if ($stmt->rowCount() === 0) {
                $chk = $db->prepare("SELECT id FROM customers WHERE id = ? AND business_id = ?");
                $chk->execute([$id, $busId]);
                if (!$chk->fetch()) {
                    sendJson(['error' => 'Customer not found'], 404);
                }
            }
            $stmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND business_id = ?");
            $stmt->execute([$id, $busId]);
            $cust = $stmt->fetch();
            sendJson([
                'success' => true,
                'message' => 'Customer updated successfully.',
                'customer' => $cust
            ]);
        } elseif ($method === 'DELETE') {
            $chk = $db->prepare("SELECT id FROM customers WHERE id = ? AND business_id = ?");
            $chk->execute([$id, $busId]);
            if (!$chk->fetch()) {
                sendJson(['error' => 'Customer not found'], 404);
            }
            // Nullify customer_id in transactions to preserve ledger
            $db->prepare("UPDATE transactions SET customer_id = NULL WHERE customer_id = ? AND business_id = ?")->execute([$id, $busId]);
            $db->prepare("DELETE FROM customers WHERE id = ? AND business_id = ?")->execute([$id, $busId]);
            sendJson(['success' => true, 'message' => 'Customer deleted successfully.']);
        }
    }

    if (preg_match('#^/customers/(\d+)/history$#', $apiPath, $matches) && $method === 'GET') {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        $stmt = $db->prepare("SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id WHERE t.customer_id = ? AND t.business_id = ? AND t.status = 'sale' ORDER BY t.transaction_date DESC");
        $stmt->execute([$id, $busId]);
        $history = $stmt->fetchAll();
        foreach ($history as &$h) {
            $h['product'] = ['name' => $h['product_name'] ?? ''];
        }
        sendJson($history);
    }

    // ---------------- VENDORS ----------------
    if ($apiPath === '/vendors') {
        $busId = requireBusinessAccess($db);
        if ($method === 'GET') {
            $search = $_GET['search'] ?? '';
            $sql = "SELECT * FROM vendors WHERE business_id = ?";
            $params = [$busId];
            if ($search !== '') {
                $sql .= " AND (company_name LIKE ? OR contact_person LIKE ? OR phone LIKE ? OR email LIKE ?)";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }
            $sql .= " ORDER BY company_name ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $vends = $stmt->fetchAll();
            foreach ($vends as &$v) {
                $v['id'] = (int)$v['id'];
                $v['business_id'] = (int)$v['business_id'];
                $v['total_purchases'] = (float)$v['total_purchases'];
            }
            sendJson($vends);
        } elseif ($method === 'POST') {
            $input = getJsonInput();
            $stmt = $db->prepare("INSERT INTO vendors (business_id, company_name, contact_person, phone, email, address, total_purchases) VALUES (?, ?, ?, ?, ?, ?, 0.00)");
            $stmt->execute([
                $busId,
                $input['company_name'] ?? '',
                $input['contact_person'] ?? null,
                $input['phone'] ?? '',
                $input['email'] ?? '',
                $input['address'] ?? null
            ]);
            $newId = (int)$db->lastInsertId();
            $stmt = $db->prepare("SELECT * FROM vendors WHERE id = ? AND business_id = ?");
            $stmt->execute([$newId, $busId]);
            $vendor = $stmt->fetch();
            sendJson([
                'success' => true,
                'message' => 'Vendor created successfully.',
                'vendor' => $vendor
            ], 201);
        }
    }

    if (preg_match('#^/vendors/(\d+)$#', $apiPath, $matches)) {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        if ($method === 'GET') {
            $stmt = $db->prepare("SELECT * FROM vendors WHERE id = ? AND business_id = ?");
            $stmt->execute([$id, $busId]);
            $v = $stmt->fetch();
            if (!$v) sendJson(['error' => 'Vendor not found'], 404);
            sendJson($v);
        } elseif ($method === 'PUT') {
            $input = getJsonInput();
            $stmt = $db->prepare("UPDATE vendors SET company_name = ?, contact_person = ?, phone = ?, email = ?, address = ? WHERE id = ? AND business_id = ?");
            $stmt->execute([
                $input['company_name'] ?? '',
                $input['contact_person'] ?? null,
                $input['phone'] ?? '',
                $input['email'] ?? '',
                $input['address'] ?? null,
                $id,
                $busId
            ]);
            if ($stmt->rowCount() === 0) {
                $chk = $db->prepare("SELECT id FROM vendors WHERE id = ? AND business_id = ?");
                $chk->execute([$id, $busId]);
                if (!$chk->fetch()) {
                    sendJson(['error' => 'Vendor not found'], 404);
                }
            }
            $stmt = $db->prepare("SELECT * FROM vendors WHERE id = ? AND business_id = ?");
            $stmt->execute([$id, $busId]);
            $vendor = $stmt->fetch();
            sendJson([
                'success' => true,
                'message' => 'Vendor updated successfully.',
                'vendor' => $vendor
            ]);
        } elseif ($method === 'DELETE') {
            $chk = $db->prepare("SELECT id FROM vendors WHERE id = ? AND business_id = ?");
            $chk->execute([$id, $busId]);
            if (!$chk->fetch()) {
                sendJson(['error' => 'Vendor not found'], 404);
            }
            $db->prepare("UPDATE transactions SET vendor_id = NULL WHERE vendor_id = ? AND business_id = ?")->execute([$id, $busId]);
            $db->prepare("DELETE FROM vendors WHERE id = ? AND business_id = ?")->execute([$id, $busId]);
            sendJson(['success' => true, 'message' => 'Vendor deleted successfully.']);
        }
    }

    if (preg_match('#^/vendors/(\d+)/products$#', $apiPath, $matches) && $method === 'GET') {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        $stmt = $db->prepare("SELECT * FROM products WHERE vendor_id = ? AND business_id = ? ORDER BY name ASC");
        $stmt->execute([$id, $busId]);
        sendJson($stmt->fetchAll());
    }

    if (preg_match('#^/vendors/(\d+)/history$#', $apiPath, $matches) && $method === 'GET') {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        $stmt = $db->prepare("SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id WHERE t.vendor_id = ? AND t.business_id = ? AND t.status = 'purchase' ORDER BY t.transaction_date DESC");
        $stmt->execute([$id, $busId]);
        $history = $stmt->fetchAll();
        foreach ($history as &$h) {
            $h['product'] = ['name' => $h['product_name'] ?? ''];
        }
        sendJson($history);
    }

    // ---------------- TRANSACTIONS ----------------
    if ($apiPath === '/transactions') {
        $busId = requireBusinessAccess($db);
        if ($method === 'GET') {
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $startDate = $_GET['start_date'] ?? '';
            $endDate = $_GET['end_date'] ?? '';

            $sql = "SELECT t.*, 
                           p.name as product_name, p.category as product_category,
                           v.company_name as vendor_name,
                           c.name as customer_name 
                    FROM transactions t 
                    LEFT JOIN products p ON t.product_id = p.id 
                    LEFT JOIN vendors v ON t.vendor_id = v.id 
                    LEFT JOIN customers c ON t.customer_id = c.id 
                    WHERE t.business_id = ?";
            $params = [$busId];

            if ($status !== '') {
                $sql .= " AND t.status = ?";
                $params[] = $status;
            }
            if ($startDate !== '') {
                $sql .= " AND t.transaction_date >= ?";
                $params[] = $startDate;
            }
            if ($endDate !== '') {
                $sql .= " AND t.transaction_date <= ?";
                $params[] = $endDate;
            }
            if ($search !== '') {
                $sql .= " AND p.name LIKE ?";
                $params[] = "%{$search}%";
            }

            $sql .= " ORDER BY t.transaction_date DESC, t.id DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $trans = $stmt->fetchAll();

            foreach ($trans as &$t) {
                $t['id'] = (int)$t['id'];
                $t['business_id'] = (int)$t['business_id'];
                $t['product_id'] = (int)$t['product_id'];
                $t['vendor_id'] = $t['vendor_id'] ? (int)$t['vendor_id'] : null;
                $t['customer_id'] = $t['customer_id'] ? (int)$t['customer_id'] : null;
                $t['quantity'] = (int)$t['quantity'];
                $t['purchase_price'] = (float)$t['purchase_price'];
                $t['sale_price'] = (float)$t['sale_price'];
                $t['profit'] = (float)$t['profit'];
                $t['product'] = [
                    'id' => $t['product_id'],
                    'name' => $t['product_name'] ?? '',
                    'category' => $t['product_category'] ?? ''
                ];
                $t['vendor'] = $t['vendor_id'] ? ['id' => $t['vendor_id'], 'company_name' => $t['vendor_name'] ?? ''] : null;
                $t['customer'] = $t['customer_id'] ? ['id' => $t['customer_id'], 'name' => $t['customer_name'] ?? ''] : null;
            }
            sendJson($trans);
        }
    }

    if ($apiPath === '/transactions/purchase' && $method === 'POST') {
        $busId = requireBusinessAccess($db);
        $input = getJsonInput();
        $productId = (int)($input['product_id'] ?? 0);
        $vendorId = (int)($input['vendor_id'] ?? 0);
        $qty = (int)($input['quantity'] ?? 0);
        $purchasePrice = (float)($input['purchase_price'] ?? 0);
        $salePrice = (float)($input['sale_price'] ?? 0);
        $date = $input['transaction_date'] ?? date('Y-m-d');

        if ($productId <= 0 || $vendorId <= 0 || $qty <= 0) {
            sendJson(['success' => false, 'message' => 'Invalid purchase transaction input.'], 422);
        }

        try {
            $db->beginTransaction();

            // CRITICAL VALIDATION: Both product and vendor must belong to current business
            $pStmt = $db->prepare("SELECT * FROM products WHERE id = ? AND business_id = ? FOR UPDATE");
            $pStmt->execute([$productId, $busId]);
            $prod = $pStmt->fetch();

            $vStmt = $db->prepare("SELECT * FROM vendors WHERE id = ? AND business_id = ? FOR UPDATE");
            $vStmt->execute([$vendorId, $busId]);
            $vend = $vStmt->fetch();

            if (!$prod || !$vend) {
                $db->rollBack();
                sendJson(['success' => false, 'message' => 'Product or Vendor not found for this business.'], 404);
            }

            // Update product stock and prices
            $newQty = $prod['quantity'] + $qty;
            $profit = $salePrice - $purchasePrice;
            $updProd = $db->prepare("UPDATE products SET quantity = ?, purchase_price = ?, sale_price = ?, profit = ? WHERE id = ? AND business_id = ?");
            $updProd->execute([$newQty, $purchasePrice, $salePrice, $profit, $productId, $busId]);

            // Update vendor total purchases
            $totalCost = $purchasePrice * $qty;
            $updVend = $db->prepare("UPDATE vendors SET total_purchases = total_purchases + ? WHERE id = ? AND business_id = ?");
            $updVend->execute([$totalCost, $vendorId, $busId]);

            // Create transaction record
            $tStmt = $db->prepare("INSERT INTO transactions (business_id, product_id, vendor_id, customer_id, purchase_price, sale_price, profit, quantity, transaction_date, status) VALUES (?, ?, ?, NULL, ?, ?, 0.00, ?, ?, 'purchase')");
            $tStmt->execute([$busId, $productId, $vendorId, $purchasePrice, $salePrice, $qty, $date]);
            $transId = (int)$db->lastInsertId();

            // Create notification
            $notifMsg = "Purchased {$qty} units of \"{$prod['name']}\" from vendor \"{$vend['company_name']}\".";
            $notif = $db->prepare("INSERT INTO notifications (business_id, title, message, type, transaction_id, is_read) VALUES (?, 'New Purchase Alert', ?, 'new_purchase', ?, 0)");
            $notif->execute([$busId, $notifMsg, $transId]);

            $db->commit();

            sendJson([
                'success' => true,
                'message' => 'Inventory purchase recorded successfully.',
                'transaction' => [
                    'id' => $transId,
                    'business_id' => $busId,
                    'product_id' => $productId,
                    'vendor_id' => $vendorId,
                    'quantity' => $qty,
                    'purchase_price' => $purchasePrice,
                    'sale_price' => $salePrice,
                    'transaction_date' => $date,
                    'status' => 'purchase'
                ]
            ], 201);
        } catch (Exception $e) {
            $db->rollBack();
            sendJson(['success' => false, 'message' => 'Failed to record purchase: ' . $e->getMessage()], 500);
        }
    }

    if ($apiPath === '/transactions/sell' && $method === 'POST') {
        $busId = requireBusinessAccess($db);
        $input = getJsonInput();
        $productId = (int)($input['product_id'] ?? 0);
        $customerId = (int)($input['customer_id'] ?? 0);
        $qty = (int)($input['quantity'] ?? 0);
        $salePrice = (float)($input['sale_price'] ?? 0);
        $date = $input['transaction_date'] ?? date('Y-m-d');

        if ($productId <= 0 || $customerId <= 0 || $qty <= 0) {
            sendJson(['success' => false, 'message' => 'Invalid sale transaction input.'], 422);
        }

        try {
            $db->beginTransaction();

            // CRITICAL VALIDATION: Both product and customer must belong to current business
            $pStmt = $db->prepare("SELECT * FROM products WHERE id = ? AND business_id = ? FOR UPDATE");
            $pStmt->execute([$productId, $busId]);
            $prod = $pStmt->fetch();

            $cStmt = $db->prepare("SELECT * FROM customers WHERE id = ? AND business_id = ? FOR UPDATE");
            $cStmt->execute([$customerId, $busId]);
            $cust = $cStmt->fetch();

            if (!$prod || !$cust) {
                $db->rollBack();
                sendJson(['success' => false, 'message' => 'Product or Customer not found for this business.'], 404);
            }

            // Check stock
            if ($prod['quantity'] < $qty) {
                $db->rollBack();
                sendJson([
                    'success' => false,
                    'message' => "Insufficient stock. Only {$prod['quantity']} units of \"{$prod['name']}\" available."
                ], 422);
            }

            // Decrement stock
            $newQty = $prod['quantity'] - $qty;
            $db->prepare("UPDATE products SET quantity = ? WHERE id = ? AND business_id = ?")->execute([$newQty, $productId, $busId]);

            // Update customer totals
            $totalSaleVal = $salePrice * $qty;
            $db->prepare("UPDATE customers SET total_orders = total_orders + 1, total_amount = total_amount + ?, last_purchase_date = ? WHERE id = ? AND business_id = ?")
               ->execute([$totalSaleVal, $date, $customerId, $busId]);

            // Profit calculation
            $profitPerItem = $salePrice - $prod['purchase_price'];
            $totalProfit = $profitPerItem * $qty;

            // Record transaction
            $tStmt = $db->prepare("INSERT INTO transactions (business_id, product_id, vendor_id, customer_id, purchase_price, sale_price, profit, quantity, transaction_date, status) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, 'sale')");
            $tStmt->execute([$busId, $productId, $customerId, $prod['purchase_price'], $salePrice, $totalProfit, $qty, $date]);
            $transId = (int)$db->lastInsertId();

            // Trigger sale notification
            $saleMsg = "Sold {$qty} units of \"{$prod['name']}\" to customer \"{$cust['name']}\". Total: \${$totalSaleVal}.";
            $db->prepare("INSERT INTO notifications (business_id, title, message, type, transaction_id, is_read) VALUES (?, 'New Sale Alert', ?, 'new_sale', ?, 0)")
               ->execute([$busId, $saleMsg, $transId]);

            // Check low stock
            $reorderLevel = 5;
            $setStmt = $db->prepare("SELECT `value` FROM settings WHERE business_id = ? AND `key` = 'reorder_level'");
            $setStmt->execute([$busId]);
            if ($row = $setStmt->fetch()) $reorderLevel = (int)$row['value'];

            if ($newQty <= $reorderLevel) {
                $isOut = ($newQty === 0);
                $title = $isOut ? 'Out of Stock Alert' : 'Low Stock Alert';
                $type = $isOut ? 'out_of_stock' : 'low_stock';
                $db->prepare("INSERT INTO notifications (business_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 0)")
                   ->execute([$busId, $title, "Product \"{$prod['name']}\" is low in stock. Current quantity: {$newQty}. Reorder suggested.", $type]);
            }

            $db->commit();

            sendJson([
                'success' => true,
                'message' => 'Product sold successfully.',
                'transaction' => [
                    'id' => $transId,
                    'business_id' => $busId,
                    'product_id' => $productId,
                    'customer_id' => $customerId,
                    'quantity' => $qty,
                    'purchase_price' => (float)$prod['purchase_price'],
                    'sale_price' => $salePrice,
                    'profit' => $totalProfit,
                    'transaction_date' => $date,
                    'status' => 'sale'
                ]
            ], 201);
        } catch (Exception $e) {
            $db->rollBack();
            sendJson(['success' => false, 'message' => 'Failed to record sale: ' . $e->getMessage()], 500);
        }
    }

    if ($apiPath === '/transactions/summary' && $method === 'GET') {
        $busId = requireBusinessAccess($db);
        $startDate = $_GET['start_date'] ?? null;
        $endDate = $_GET['end_date'] ?? null;

        $sql = "SELECT * FROM transactions WHERE business_id = ?";
        $params = [$busId];
        if ($startDate) {
            $sql .= " AND transaction_date >= ?";
            $params[] = $startDate;
        }
        if ($endDate) {
            $sql .= " AND transaction_date <= ?";
            $params[] = $endDate;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $trans = $stmt->fetchAll();

        $totalSales = 0.0;
        $totalPurchases = 0.0;
        $totalProfit = 0.0;

        foreach ($trans as $t) {
            $qty = (int)$t['quantity'];
            if ($t['status'] === 'sale') {
                $totalSales += ((float)$t['sale_price'] * $qty);
                $totalProfit += (float)$t['profit'];
            } elseif ($t['status'] === 'purchase') {
                $totalPurchases += ((float)$t['purchase_price'] * $qty);
            }
        }

        sendJson([
            'total_sales' => $totalSales,
            'total_purchases' => $totalPurchases,
            'total_profit' => $totalProfit,
            'transaction_count' => count($trans)
        ]);
    }

    // ---------------- NOTIFICATIONS ----------------
    if ($apiPath === '/notifications') {
        $busId = requireBusinessAccess($db);
        if ($method === 'GET') {
            $stmt = $db->prepare("SELECT * FROM notifications WHERE business_id = ? ORDER BY created_at DESC");
            $stmt->execute([$busId]);
            $notifs = $stmt->fetchAll();
            foreach ($notifs as &$n) {
                $n['id'] = (int)$n['id'];
                $n['business_id'] = (int)$n['business_id'];
                $n['is_read'] = (bool)$n['is_read'];
            }
            sendJson($notifs);
        }
    }

    if ($apiPath === '/notifications/unread-count' && $method === 'GET') {
        $busId = requireBusinessAccess($db);
        $stmt = $db->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE business_id = ? AND is_read = 0");
        $stmt->execute([$busId]);
        $count = (int)$stmt->fetch()['unread_count'];
        sendJson(['unread_count' => $count]);
    }

    if (preg_match('#^/notifications/(\d+)/read$#', $apiPath, $matches) && $method === 'PUT') {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND business_id = ?")->execute([$id, $busId]);
        sendJson(['success' => true, 'message' => 'Notification marked as read.']);
    }

    if ($apiPath === '/notifications/read-all' && $method === 'PUT') {
        $busId = requireBusinessAccess($db);
        $db->prepare("UPDATE notifications SET is_read = 1 WHERE business_id = ? AND is_read = 0")->execute([$busId]);
        sendJson(['success' => true, 'message' => 'All notifications marked as read.']);
    }

    if (preg_match('#^/notifications/(\d+)$#', $apiPath, $matches) && $method === 'DELETE') {
        $busId = requireBusinessAccess($db);
        $id = (int)$matches[1];
        $db->prepare("DELETE FROM notifications WHERE id = ? AND business_id = ?")->execute([$id, $busId]);
        sendJson(['success' => true, 'message' => 'Notification deleted.']);
    }

    if ($apiPath === '/notifications/clear-all' && $method === 'DELETE') {
        $busId = requireBusinessAccess($db);
        $db->prepare("DELETE FROM notifications WHERE business_id = ?")->execute([$busId]);
        sendJson(['success' => true, 'message' => 'All notifications cleared.']);
    }

    // Fallback 404 for unhandled API route
    sendJson(['error' => 'API route not found', 'path' => $apiPath], 404);
}

// Fallback: If no route matched, serve public/index.html
header("Content-Type: text/html; charset=UTF-8");
readfile($publicDir . '/index.html');
