<?php
/**
 * Super Admin Top Header Partial
 * Apex Inventory Management System — Phase 3
 */
$pageHeading = $pageHeading ?? 'Super Admin';
$headerBadge = $headerBadge ?? '<div class="badge badge-primary">Platform Administrator</div>';
$userInitial = $userInitial ?? 'A';
$userName = $userName ?? 'Administrator';
$userRole = 'Super Admin';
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
        <span class="brand-name-mobile">Apex Admin</span>
    </div>

    <!-- Header Right: Profile Dropdown -->
    <div class="header-right">
        <!-- User Profile Dropdown in Header Right -->
        <div class="header-profile-container" id="header-profile-container">
            <button id="btn-header-profile" class="header-profile-btn" aria-expanded="false" title="Account Menu" aria-label="Account Menu">
                <div class="avatar header-avatar" id="header-user-avatar"><?= $userInitial ?></div>
                <i data-lucide="chevron-down" class="profile-chevron-icon desktop-only"></i>
            </button>
            <div id="header-profile-dropdown" class="header-profile-dropdown hide">
                <div class="profile-dropdown-header">
                    <div class="avatar profile-dropdown-avatar"><?= $userInitial ?></div>
                    <div class="profile-dropdown-info">
                        <span class="profile-dropdown-name"><?= $userName ?></span>
                        <span class="profile-dropdown-role badge badge-primary"><?= $userRole ?></span>
                    </div>
                </div>
                <div class="profile-dropdown-divider"></div>
                <div class="profile-dropdown-menu">
                    <a href="admin_dashboard.php" class="profile-dropdown-item">
                        <i data-lucide="shield-check"></i>
                        <span>Admin Overview</span>
                    </a>
                    <a href="settings.php" class="profile-dropdown-item">
                        <i data-lucide="settings"></i>
                        <span>Admin Account</span>
                    </a>
                    <a href="dashboard.php" class="profile-dropdown-item">
                        <i data-lucide="store"></i>
                        <span>Tenant Portal</span>
                    </a>
                    <div class="profile-dropdown-divider"></div>
                    <a href="logout.php" class="profile-dropdown-item text-danger" id="btn-profile-logout">
                        <i data-lucide="log-out"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
