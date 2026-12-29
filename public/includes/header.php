<?php
/**
 * Top Header Partial with Profile Dropdown & Notifications
 * Apex Inventory Management System
 */
$pageHeading = $pageHeading ?? 'Dashboard';
$headerBadge = $headerBadge ?? '<div id="connection-badge" class="badge badge-success">Offline Mode</div>';
$userInitial = $userInitial ?? 'A';
$userName = $userName ?? 'Administrator';
$userRole = $userRole ?? 'Super Admin';
?>
<!-- Top Header -->
<header class="top-header">
    <!-- Desktop Header Left: Title & Badge -->
    <div class="header-left desktop-only">
        <h1><?= htmlspecialchars($pageHeading) ?></h1>
        <?= $headerBadge ?>
    </div>

    <!-- Mobile Header Left: Brand Logo & Company Name -->
    <div class="header-mobile-brand mobile-only">
        <img src="images/logo.png" alt="Apex Logo" class="brand-logo-mobile">
        <span class="brand-name-mobile">Apex Inventory</span>
    </div>

    <!-- Header Right: Notifications & Profile Dropdown -->
    <div class="header-right">
        <!-- Notifications Dropdown -->
        <div class="notification-bell-container">
            <button id="btn-notifications" class="btn-icon" title="Notifications" aria-label="Notifications">
                <i data-lucide="bell"></i>
                <span id="notification-count" class="badge badge-danger notification-badge hide">0</span>
            </button>
            <div id="notifications-dropdown" class="notifications-dropdown hide">
                <div class="dropdown-header">
                    <h3>Notifications</h3>
                    <button id="btn-mark-all-read" class="btn-link">Mark all read</button>
                </div>
                <div id="notifications-list" class="dropdown-list">
                    <div class="empty-list">No new notifications</div>
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown in Header Right -->
        <div class="header-profile-container" id="header-profile-container">
            <button id="btn-header-profile" class="header-profile-btn" aria-expanded="false" title="Account Menu" aria-label="Account Menu">
                <div class="avatar header-avatar" id="header-user-avatar"><?= $userInitial ?></div>
                <i data-lucide="chevron-down" class="profile-chevron-icon desktop-only"></i>
            </button>
            <div id="header-profile-dropdown" class="header-profile-dropdown hide">
                <div class="profile-dropdown-header">
                    <div class="avatar profile-dropdown-avatar" id="profile-dropdown-avatar"><?= $userInitial ?></div>
                    <div class="profile-dropdown-info">
                        <span class="profile-dropdown-name" id="profile-dropdown-name"><?= $userName ?></span>
                        <span class="profile-dropdown-role badge badge-primary" id="profile-dropdown-role"><?= $userRole ?></span>
                    </div>
                </div>
                <div class="profile-dropdown-divider"></div>
                <div class="profile-dropdown-menu">
                    <?php if (($currentUser['role'] ?? '') === 'super_admin' || ($userRole ?? '') === 'Super Admin'): ?>
                    <a href="admin_dashboard.php" class="profile-dropdown-item" style="color:#6366f1;font-weight:600;">
                        <i data-lucide="shield-check"></i>
                        <span>Super Admin Panel</span>
                    </a>
                    <?php endif; ?>
                    <a href="settings.php" class="profile-dropdown-item">
                        <i data-lucide="settings"></i>
                        <span>Settings</span>
                    </a>
                    <button type="button" class="profile-dropdown-item" id="btn-profile-change-password">
                        <i data-lucide="key"></i>
                        <span>Change Password</span>
                    </button>
                    <button type="button" class="profile-dropdown-item" id="btn-profile-forgot-password">
                        <i data-lucide="help-circle"></i>
                        <span>Forgot Password</span>
                    </button>
                    <div class="profile-dropdown-divider"></div>
                    <button type="button" class="profile-dropdown-item item-logout" id="btn-profile-logout">
                        <i data-lucide="log-out"></i>
                        <span>Logout</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Mobile Page Title Bar (Displayed beneath top header on mobile) -->
<div class="mobile-page-header mobile-only">
    <div class="mobile-title-row">
        <h1 class="mobile-page-title"><?= htmlspecialchars($pageHeading) ?></h1>
        <div class="mobile-badge-wrapper"><?= $headerBadge ?></div>
    </div>
</div>
