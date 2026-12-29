<?php
/**
 * Super Admin Fixed Mobile Bottom Navigation Partial
 * Apex Inventory Management System — Phase 3
 */
$currentPage = $currentPage ?? 'admin_dashboard';

$isAdminDash = ($currentPage === 'admin_dashboard');
$isAdminBus  = ($currentPage === 'admin_businesses');
$isAdminUsers = ($currentPage === 'admin_users');
$isAdminLogs  = ($currentPage === 'admin_logs');
?>
<!-- Fixed Mobile Bottom Navigation for Super Admin (Mobile Only) -->
<nav class="mobile-bottom-nav mobile-only" aria-label="Super Admin Mobile Navigation">
    <a href="admin_dashboard.php" class="bottom-nav-item <?= $isAdminDash ? 'active' : '' ?>" id="abnav-dashboard" aria-label="Admin Dashboard">
        <div class="nav-icon-wrapper">
            <i data-lucide="layout-dashboard"></i>
        </div>
        <span class="nav-label">Dashboard</span>
    </a>
    <a href="admin_businesses.php" class="bottom-nav-item <?= $isAdminBus ? 'active' : '' ?>" id="abnav-businesses" aria-label="Businesses">
        <div class="nav-icon-wrapper">
            <i data-lucide="building-2"></i>
        </div>
        <span class="nav-label">Businesses</span>
    </a>
    <a href="admin_users.php" class="bottom-nav-item <?= $isAdminUsers ? 'active' : '' ?>" id="abnav-users" aria-label="Users">
        <div class="nav-icon-wrapper">
            <i data-lucide="users"></i>
        </div>
        <span class="nav-label">Users</span>
    </a>
    <a href="admin_logs.php" class="bottom-nav-item <?= $isAdminLogs ? 'active' : '' ?>" id="abnav-logs" aria-label="Activity Logs">
        <div class="nav-icon-wrapper">
            <i data-lucide="activity"></i>
        </div>
        <span class="nav-label">Activity</span>
    </a>
    <button type="button" class="bottom-nav-item btn-more-options" id="btn-admin-mobile-more" aria-expanded="false" aria-controls="admin-more-sheet" aria-label="More Admin Options">
        <div class="nav-icon-wrapper">
            <i data-lucide="more-horizontal"></i>
        </div>
        <span class="nav-label">More</span>
    </button>
</nav>

<!-- Super Admin More Options Bottom Sheet & Backdrop (Mobile Only) -->
<div id="admin-more-overlay" class="bottom-sheet-overlay hide mobile-only"></div>
<div id="admin-more-sheet" class="bottom-sheet-container hide mobile-only" role="dialog" aria-modal="true" aria-labelledby="admin-sheet-title">
    <div class="bottom-sheet-handle-bar">
        <div class="sheet-drag-handle"></div>
    </div>
    <div class="bottom-sheet-header">
        <h3 id="admin-sheet-title">Super Admin Options</h3>
        <button type="button" class="btn-close-sheet" id="btn-close-admin-sheet" aria-label="Close Options">
            <i data-lucide="x"></i>
        </button>
    </div>
    <div class="bottom-sheet-content">
        <div class="bottom-sheet-menu-list">
            <button type="button" class="bottom-sheet-item" id="btn-mobile-sheet-add-business">
                <div class="sheet-item-left">
                    <div class="sheet-icon-circle icon-green">
                        <i data-lucide="plus-circle"></i>
                    </div>
                    <span class="sheet-item-text">Add New Business</span>
                </div>
                <i data-lucide="chevron-right" class="sheet-arrow"></i>
            </button>
            <a href="admin_businesses.php?status=pending" class="bottom-sheet-item">
                <div class="sheet-item-left">
                    <div class="sheet-icon-circle icon-yellow">
                        <i data-lucide="clock"></i>
                    </div>
                    <span class="sheet-item-text">Pending Businesses</span>
                </div>
                <i data-lucide="chevron-right" class="sheet-arrow"></i>
            </a>
            <a href="admin_businesses.php?status=suspended" class="bottom-sheet-item">
                <div class="sheet-item-left">
                    <div class="sheet-icon-circle icon-red">
                        <i data-lucide="ban"></i>
                    </div>
                    <span class="sheet-item-text">Suspended Businesses</span>
                </div>
                <i data-lucide="chevron-right" class="sheet-arrow"></i>
            </a>
            <a href="dashboard.php" class="bottom-sheet-item">
                <div class="sheet-item-left">
                    <div class="sheet-icon-circle icon-blue">
                        <i data-lucide="store"></i>
                    </div>
                    <span class="sheet-item-text">Tenant Inventory Portal</span>
                </div>
                <i data-lucide="chevron-right" class="sheet-arrow"></i>
            </a>
            <a href="logout.php" class="bottom-sheet-item text-danger">
                <div class="sheet-item-left">
                    <div class="sheet-icon-circle icon-red">
                        <i data-lucide="log-out"></i>
                    </div>
                    <span class="sheet-item-text">Logout</span>
                </div>
            </a>
        </div>
    </div>
</div>
