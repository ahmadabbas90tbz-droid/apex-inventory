<?php
/**
 * Centralized Business Context & Tenant Isolation Helper
 * Apex Inventory Management System — Phase 2
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';

/**
 * Retrieve all businesses that a user has active membership in.
 *
 * @param int $userId
 * @param PDO|null $pdo
 * @return array
 */
function getUserBusinesses(int $userId, ?PDO $pdo = null): array {
    if (!$pdo) $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT b.id, b.business_name, b.business_email, b.currency, b.timezone, b.status as business_status, b.onboarding_status,
               bu.role as user_role, bu.status as membership_status
        FROM business_users bu
        JOIN businesses b ON b.id = bu.business_id
        WHERE bu.user_id = ? 
          AND bu.status = 'active'
          AND (b.status = 'active' OR (b.status = 'pending' AND b.onboarding_status IN ('invitation_accepted', 'setup_incomplete')))
        ORDER BY b.id ASC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Verify whether a user has active membership in a specific business.
 *
 * @param int $userId
 * @param int $businessId
 * @param PDO|null $pdo
 * @return array|null Membership details or null if unauthorized/inactive/suspended
 */
function verifyBusinessMembership(int $userId, int $businessId, ?PDO $pdo = null): ?array {
    if (!$pdo) $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT bu.id as membership_id, bu.business_id, bu.user_id, bu.role, bu.status as membership_status,
               b.business_name, b.currency, b.status as business_status, b.onboarding_status
        FROM business_users bu
        JOIN businesses b ON b.id = bu.business_id
        WHERE bu.user_id = ? 
          AND bu.business_id = ?
          AND bu.status = 'active'
          AND (b.status = 'active' OR (b.status = 'pending' AND b.onboarding_status IN ('invitation_accepted', 'setup_incomplete')))
        LIMIT 1
    ");
    $stmt->execute([$userId, $businessId]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    return $res ?: null;
}

/**
 * Retrieve the active verified business ID for the current authenticated session.
 * Re-validates server-side against database to ensure business is not suspended and membership remains active.
 *
 * @param PDO|null $pdo
 * @return int|null Validated business ID, or null if no active authorized business
 */
function getActiveBusinessId(?PDO $pdo = null): ?int {
    $user = getAuthenticatedUser();
    if (!$user || empty($user['id'])) {
        return null;
    }
    $userId = (int)$user['id'];

    if (!$pdo) $pdo = getDB();

    // Check if session has an active_business_id
    $sessBusId = isset($_SESSION['active_business_id']) ? (int)$_SESSION['active_business_id'] : 0;

    if ($sessBusId > 0) {
        // Validate that this business is still active and user is still an active member
        $mem = verifyBusinessMembership($userId, $sessBusId, $pdo);
        if ($mem) {
            return $sessBusId;
        }
        // Membership revoked or business suspended/inactive
        unset($_SESSION['active_business_id']);
    }

    // Auto-select first active business membership for user
    $businesses = getUserBusinesses($userId, $pdo);
    if (!empty($businesses)) {
        $firstId = (int)$businesses[0]['id'];
        $_SESSION['active_business_id'] = $firstId;
        return $firstId;
    }

    return null;
}

/**
 * Retrieve current active business record.
 *
 * @param PDO|null $pdo
 * @return array|null
 */
function getCurrentBusiness(?PDO $pdo = null): ?array {
    $busId = getActiveBusinessId($pdo);
    if (!$busId) return null;

    if (!$pdo) $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM businesses WHERE id = ? AND (status = 'active' OR (status = 'pending' AND onboarding_status IN ('invitation_accepted', 'setup_incomplete'))) LIMIT 1");
    $stmt->execute([$busId]);
    $bus = $stmt->fetch(PDO::FETCH_ASSOC);
    return $bus ?: null;
}

/**
 * Switch active business for the current session after validating membership.
 *
 * @param int $userId
 * @param int $targetBusinessId
 * @param PDO|null $pdo
 * @return bool
 */
function switchActiveBusiness(int $userId, int $targetBusinessId, ?PDO $pdo = null): bool {
    $mem = verifyBusinessMembership($userId, $targetBusinessId, $pdo);
    if ($mem) {
        $_SESSION['active_business_id'] = $targetBusinessId;
        return true;
    }
    return false;
}

/**
 * Enforce that the current user has verified access to an active business.
 * For APIs: sends HTTP 403 JSON if denied.
 * For Web pages: renders access denied or redirects.
 *
 * @param PDO|null $pdo
 * @return int Active business ID
 */
function requireBusinessAccess(?PDO $pdo = null): int {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $isApi = (strpos($uri, '/api') !== false) || 
             (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    // Phase 6: Block any temporary password recovery session from accessing business operations
    if (function_exists('isTemporaryRecoverySession') && isTemporaryRecoverySession()) {
        if ($isApi) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'code'    => 'TEMPORARY_RECOVERY_RESTRICTED',
                'error'   => 'Forbidden',
                'message' => 'Temporary password recovery session restricted. You must complete mandatory password reset before accessing business operations.'
            ]);
            exit;
        } else {
            if (!defined('APEX_MANDATORY_PASSWORD_CHANGE_PAGE')) {
                header("Location: mandatory_change_password.php");
                exit;
            }
        }
    }

    $busId = getActiveBusinessId($pdo);

    if (!$busId) {
        if ($isApi) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'error'   => 'Business access denied or business suspended.',
                'code'    => 'BUSINESS_ACCESS_DENIED'
            ]);
            exit;
        } else {
            http_response_code(403);
            echo '<!DOCTYPE html><html><head><title>Access Denied - Apex Inventory</title><link rel="stylesheet" href="css/style.css"></head><body style="display:flex;align-items:center;justify-content:center;height:100vh;font-family:sans-serif;background:#f8fafc;"><div style="background:#fff;padding:40px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.05);text-align:center;max-width:480px;"><h2 style="color:#ef4444;margin-bottom:12px;">Business Access Required</h2><p style="color:#64748b;margin-bottom:24px;">Your account is not currently assigned to an active business or your business account is suspended. Please contact your system administrator.</p><a href="logout.php" style="display:inline-block;padding:10px 20px;background:#6366f1;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">Sign Out</a></div></body></html>';
            exit;
        }
    }

    // Phase 4: Enforce business onboarding completion for normal operations
    $isOnboarding = (strpos($uri, 'onboarding') !== false) || (strpos($uri, '/businesses') !== false) || (strpos($uri, '/me') !== false);
    if (!$isOnboarding) {
        $user = getAuthenticatedUser();
        if ($user && ($user['role'] ?? '') !== 'super_admin') {
            $bus = getCurrentBusiness($pdo);
            if ($bus && isset($bus['onboarding_status']) && $bus['onboarding_status'] !== 'completed') {
                if ($isApi) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode([
                        'success' => false,
                        'error'   => 'Business onboarding must be completed before accessing inventory operations.',
                        'code'    => 'ONBOARDING_INCOMPLETE'
                    ]);
                    exit;
                } else {
                    header('Location: onboarding.php');
                    exit;
                }
            }
        }
    }

    return $busId;
}
