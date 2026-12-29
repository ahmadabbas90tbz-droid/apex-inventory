<?php
/**
 * Super Admin Desktop Sidebar Partial
 * Apex Inventory Management System — Phase 3
 */
$currentPage = $currentPage ?? 'admin_dashboard';
$currentSubPage = $currentSubPage ?? '';
$userInitial = $userInitial ?? 'A';
$userName = $userName ?? 'Administrator';
$userRole = 'Super Admin';
?>
<!-- Super Admin Sidebar Navigation -->
<aside class="sidebar">
    <div class="sidebar-header">
        <img id="sidebar-logo" src="images/logo.png" alt="Apex Logo" class="brand-logo">
        <div class="brand-meta" style="display:flex;flex-direction:column;">
            <span class="brand-name" id="sidebar-name">Apex Inventory</span>
            <span class="badge badge-primary" style="font-size:0.68rem;padding:2px 6px;margin-top:2px;align-self:flex-start;">Super Admin</span>
        </div>
    </div>
    
    <nav class="sidebar-menu">
        <!-- 1. Dashboard -->
        <a href="admin_dashboard.php" class="menu-item <?= $currentPage === 'admin_dashboard' ? 'active' : '' ?>" id="admin-nav-dashboard">
            <i data-lucide="layout-dashboard"></i>
            <span class="menu-title">Dashboard</span>
        </a>

        <!-- 2. Business Management -->
        <div class="menu-group <?= $currentPage === 'admin_businesses' ? 'open' : '' ?>" id="group-admin-businesses">
            <button type="button" class="menu-item menu-toggle" id="toggle-admin-businesses" aria-expanded="<?= $currentPage === 'admin_businesses' ? 'true' : 'false' ?>">
                <i data-lucide="building-2"></i>
                <span class="menu-title">Business Management</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="admin_businesses.php" class="submenu-item <?= ($currentPage === 'admin_businesses' && empty($currentSubPage)) ? 'active' : '' ?>" id="admin-sub-all-businesses">
                        <i data-lucide="list"></i>
                        <span>All Businesses</span>
                    </a>
                    <button type="button" class="submenu-item" id="btn-sidebar-add-business">
                        <i data-lucide="plus-circle"></i>
                        <span>Add Business</span>
                    </button>
                    <a href="admin_businesses.php?status=active" class="submenu-item <?= ($currentPage === 'admin_businesses' && $currentSubPage === 'active') ? 'active' : '' ?>" id="admin-sub-active-businesses">
                        <i data-lucide="check-circle-2"></i>
                        <span>Active Businesses</span>
                    </a>
                    <a href="admin_businesses.php?status=pending" class="submenu-item <?= ($currentPage === 'admin_businesses' && $currentSubPage === 'pending') ? 'active' : '' ?>" id="admin-sub-pending-businesses">
                        <i data-lucide="clock"></i>
                        <span>Pending Businesses</span>
                    </a>
                    <a href="admin_businesses.php?status=suspended" class="submenu-item <?= ($currentPage === 'admin_businesses' && $currentSubPage === 'suspended') ? 'active' : '' ?>" id="admin-sub-suspended-businesses">
                        <i data-lucide="ban"></i>
                        <span>Suspended Businesses</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 3. User Management -->
        <div class="menu-group <?= $currentPage === 'admin_users' ? 'open' : '' ?>" id="group-admin-users">
            <button type="button" class="menu-item menu-toggle" id="toggle-admin-users" aria-expanded="<?= $currentPage === 'admin_users' ? 'true' : 'false' ?>">
                <i data-lucide="users"></i>
                <span class="menu-title">User Management</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="admin_users.php?role=owner" class="submenu-item <?= ($currentPage === 'admin_users' && $currentSubPage === 'owners') ? 'active' : '' ?>" id="admin-sub-owners">
                        <i data-lucide="user-check"></i>
                        <span>All Business Owners</span>
                    </a>
                    <a href="admin_users.php" class="submenu-item <?= ($currentPage === 'admin_users' && empty($currentSubPage)) ? 'active' : '' ?>" id="admin-sub-all-users">
                        <i data-lucide="users-round"></i>
                        <span>User Accounts</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 4. Administrative Activity -->
        <a href="admin_logs.php" class="menu-item <?= $currentPage === 'admin_logs' ? 'active' : '' ?>" id="admin-nav-logs">
            <i data-lucide="activity"></i>
            <span class="menu-title">Activity Logs</span>
        </a>

        <!-- 5. Email / SMTP Settings -->
        <a href="admin_smtp.php" class="menu-item <?= $currentPage === 'admin_smtp' ? 'active' : '' ?>" id="admin-nav-smtp">
            <i data-lucide="mail"></i>
            <span class="menu-title">Email / SMTP Settings</span>
        </a>

        <!-- 6. Switch to Business / Tenant Portal -->
        <a href="dashboard.php" class="menu-item" id="admin-nav-tenant-portal" title="Open Business Inventory Portal">
            <i data-lucide="store"></i>
            <span class="menu-title">Inventory Portal</span>
        </a>
    </nav>
    
    <!-- Super Admin Footer Profile Card -->
    <div class="sidebar-footer">
        <div class="user-profile">
            <div class="avatar" id="sidebar-user-avatar"><?= $userInitial ?></div>
            <div class="user-info">
                <span class="user-name" id="sidebar-user-name"><?= $userName ?></span>
                <span class="user-role badge badge-primary" style="font-size:0.7rem;">Super Admin</span>
            </div>
            <a href="logout.php" class="btn-icon" title="Logout" aria-label="Logout" style="margin-left:auto;color:#64748b;">
                <i data-lucide="log-out"></i>
            </a>
        </div>
    </div>
</aside>
<main class="main-content">
