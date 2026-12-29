<?php
/**
 * Super Admin Authentication & Authorization Guard
 * Apex Inventory Management System — Phase 3
 * 
 * Included at the top of all Super Admin pages.
 * Rejects unauthenticated requests (HTTP 302 / 401) and non-super-admin users (HTTP 403).
 */

require_once dirname(dirname(__DIR__)) . '/config/security.php';

sendSecurityHeaders();
initSecureSession();

// 1. Enforce authenticated session
requireUserAuth();

// 2. Enforce platform-level Super Admin role
requireUserRole('super_admin');

$currentUser = getAuthenticatedUser();

$userInitial = !empty($currentUser['name']) ? strtoupper(substr($currentUser['name'], 0, 1)) : 'A';
$userName = htmlspecialchars($currentUser['name'] ?? 'Administrator');
$userRole = 'Super Admin';
$userEmail = htmlspecialchars($currentUser['email'] ?? 'admin@example.com');
$csrfToken = getCsrfToken();
