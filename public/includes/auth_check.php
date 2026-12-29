<?php
/**
 * Authentication and Session Verification Guard
 * Apex Inventory Management System
 * 
 * Included by all protected PHP pages.
 * Rejects unauthenticated access and ensures server-side identity verification.
 */

require_once dirname(dirname(__DIR__)) . '/config/security.php';

// Enforce authentication on all protected pages
requireUserAuth();

// Enforce active business membership
$activeBusinessId = requireBusinessAccess();
$currentBusiness = getCurrentBusiness();
$businessName = htmlspecialchars($currentBusiness['business_name'] ?? 'Apex Inventory');
$businessCurrency = htmlspecialchars($currentBusiness['currency'] ?? '$');

$currentUser = getAuthenticatedUser();

// Phase 4: Enforce business onboarding completion for non-super_admin users
if (!defined('APEX_ONBOARDING_PAGE') && ($currentUser['role'] ?? '') !== 'super_admin') {
    if (isset($currentBusiness['onboarding_status']) && $currentBusiness['onboarding_status'] !== 'completed') {
        header('Location: onboarding.php');
        exit;
    }
}

$userInitial = !empty($currentUser['name']) ? strtoupper(substr($currentUser['name'], 0, 1)) : 'A';
$userName = htmlspecialchars($currentUser['name'] ?? 'Administrator');
$userRole = htmlspecialchars($currentUser['role'] ?? 'Super Admin');
$userEmail = htmlspecialchars($currentUser['email'] ?? 'admin@example.com');
$csrfToken = getCsrfToken();
