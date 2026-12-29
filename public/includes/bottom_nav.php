<?php
/**
 * Fixed Mobile Bottom Navigation & More Options Bottom Sheet
 * Apex Inventory Management System
 */
$currentPage = $currentPage ?? 'dashboard';

// Determine active state for bottom navigation
$isDashboardActive = ($currentPage === 'dashboard');
$isPosActive = ($currentPage === 'billing');
$isProductsActive = ($currentPage === 'products');
$isTxActive = ($currentPage === 'transactions');
$isMoreActive = in_array($currentPage, ['customers', 'vendors', 'reports']);
?>
<!-- Fixed Mobile Bottom Navigation (Mobile Only) -->
<nav class="mobile-bottom-nav mobile-only" aria-label="Mobile Navigation">
    <a href="dashboard.php" class="bottom-nav-item <?= $isDashboardActive ? 'active' : '' ?>" id="bnav-dashboard" aria-label="Dashboard">
        <div class="nav-icon-wrapper">
            <i data-lucide="layout-dashboard"></i>
        </div>
        <span class="nav-label">Dashboard</span>
    </a>
    <a href="billing.php" class="bottom-nav-item <?= $isPosActive ? 'active' : '' ?>" id="bnav-pos" aria-label="Point of Sale">
        <div class="nav-icon-wrapper">
            <i data-lucide="shopping-cart"></i>
        </div>
        <span class="nav-label">POS</span>
    </a>
    <a href="products.php" class="bottom-nav-item <?= $isProductsActive ? 'active' : '' ?>" id="bnav-products" aria-label="Products">
        <div class="nav-icon-wrapper">
            <i data-lucide="package"></i>
        </div>
        <span class="nav-label">Products</span>
    </a>
    <a href="transactions.php" class="bottom-nav-item <?= $isTxActive ? 'active' : '' ?>" id="bnav-transactions" aria-label="Transactions">
        <div class="nav-icon-wrapper">
            <i data-lucide="arrow-left-right"></i>
        </div>
        <span class="nav-label">Transactions</span>
    </a>
    <button type="button" class="bottom-nav-item btn-more-options <?= $isMoreActive ? 'active' : '' ?>" id="btn-mobile-more" aria-expanded="false" aria-controls="mobile-more-sheet" aria-label="More Options">
        <div class="nav-icon-wrapper">
            <i data-lucide="more-horizontal"></i>
        </div>
        <span class="nav-label">More</span>
    </button>
</nav>

<!-- More Options Bottom Sheet & Backdrop (Mobile Only) -->
<div id="mobile-more-overlay" class="bottom-sheet-overlay hide mobile-only"></div>
<div id="mobile-more-sheet" class="bottom-sheet-container hide mobile-only" role="dialog" aria-modal="true" aria-labelledby="bottom-sheet-title">
    <div class="bottom-sheet-handle-bar">
        <div class="sheet-drag-handle"></div>
    </div>
    <div class="bottom-sheet-header">
        <h3 id="bottom-sheet-title">More Options</h3>
        <button type="button" class="btn-close-sheet" id="btn-close-more-sheet" aria-label="Close Options">
            <i data-lucide="x"></i>
        </button>
    </div>
    <div class="bottom-sheet-menu">
        <a href="customers.php" class="sheet-menu-item <?= $currentPage === 'customers' ? 'active' : '' ?>" id="sheet-nav-customers">
            <div class="sheet-item-left">
                <div class="sheet-icon-box icon-customers">
                    <i data-lucide="users"></i>
                </div>
                <span class="sheet-item-label">Customers</span>
            </div>
            <i data-lucide="chevron-right" class="sheet-chevron"></i>
        </a>
        <a href="vendors.php" class="sheet-menu-item <?= $currentPage === 'vendors' ? 'active' : '' ?>" id="sheet-nav-vendors">
            <div class="sheet-item-left">
                <div class="sheet-icon-box icon-vendors">
                    <i data-lucide="truck"></i>
                </div>
                <span class="sheet-item-label">Vendors</span>
            </div>
            <i data-lucide="chevron-right" class="sheet-chevron"></i>
        </a>
        <a href="reports.php" class="sheet-menu-item <?= $currentPage === 'reports' ? 'active' : '' ?>" id="sheet-nav-reports">
            <div class="sheet-item-left">
                <div class="sheet-icon-box icon-reports">
                    <i data-lucide="file-bar-chart"></i>
                </div>
                <span class="sheet-item-label">Reports</span>
            </div>
            <i data-lucide="chevron-right" class="sheet-chevron"></i>
        </a>
    </div>
</div>
