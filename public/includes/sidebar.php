<?php
/**
 * Modern Dropdown Sidebar Partial
 * Apex Inventory Management System
 */
$currentPage = $currentPage ?? 'dashboard';
$currentSubPage = $currentSubPage ?? '';
$userInitial = $userInitial ?? 'A';
$userName = $userName ?? 'Administrator';
$userRole = $userRole ?? 'Super Admin';
?>
<!-- Sidebar Navigation -->
<aside class="sidebar">
    <div class="sidebar-header">
        <img id="sidebar-logo" src="images/logo.png" alt="Apex Logo" class="brand-logo">
        <span class="brand-name" id="sidebar-name">Apex Inventory</span>
    </div>
    
    <nav class="sidebar-menu">
        <!-- 1. Dashboard -->
        <a href="dashboard.php" class="menu-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>" id="nav-dashboard">
            <i data-lucide="layout-dashboard"></i>
            <span class="menu-title">Dashboard</span>
        </a>

        <!-- 2. Billing / POS -->
        <div class="menu-group <?= $currentPage === 'billing' ? 'open' : '' ?>" id="group-billing">
            <button type="button" class="menu-item menu-toggle" id="toggle-billing" aria-expanded="<?= $currentPage === 'billing' ? 'true' : 'false' ?>">
                <i data-lucide="receipt"></i>
                <span class="menu-title">Billing / POS</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="billing.php" class="submenu-item <?= ($currentPage === 'billing' && ($currentSubPage === 'pos' || empty($currentSubPage))) ? 'active' : '' ?>" id="nav-sub-pos">
                        <i data-lucide="shopping-bag"></i>
                        <span>Point of Sale</span>
                    </a>
                    <a href="transactions.php?type=sale" class="submenu-item <?= ($currentPage === 'billing' && $currentSubPage === 'sales-history') ? 'active' : '' ?>" id="nav-sub-sales-history">
                        <i data-lucide="history"></i>
                        <span>Sales History</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 3. Products -->
        <div class="menu-group <?= $currentPage === 'products' ? 'open' : '' ?>" id="group-products">
            <button type="button" class="menu-item menu-toggle" id="toggle-products" aria-expanded="<?= $currentPage === 'products' ? 'true' : 'false' ?>">
                <i data-lucide="package"></i>
                <span class="menu-title">Products</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="products.php" class="submenu-item <?= ($currentPage === 'products' && ($currentSubPage === 'all' || empty($currentSubPage))) ? 'active' : '' ?>" id="nav-sub-all-products">
                        <i data-lucide="file-text"></i>
                        <span>All Products</span>
                    </a>
                    <a href="products.php?action=add" class="submenu-item <?= ($currentPage === 'products' && $currentSubPage === 'add') ? 'active' : '' ?>" id="nav-sub-add-product">
                        <i data-lucide="plus-square"></i>
                        <span>Add Product</span>
                    </a>
                    <a href="products.php#categories" class="submenu-item <?= ($currentPage === 'products' && $currentSubPage === 'categories') ? 'active' : '' ?>" id="nav-sub-categories">
                        <i data-lucide="tag"></i>
                        <span>Product Categories</span>
                    </a>
                    <a href="products.php#adjust" class="submenu-item <?= ($currentPage === 'products' && $currentSubPage === 'adjust') ? 'active' : '' ?>" id="nav-sub-stock-adjust">
                        <i data-lucide="layers"></i>
                        <span>Stock Adjustment</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 4. Customers -->
        <div class="menu-group <?= $currentPage === 'customers' ? 'open' : '' ?>" id="group-customers">
            <button type="button" class="menu-item menu-toggle" id="toggle-customers" aria-expanded="<?= $currentPage === 'customers' ? 'true' : 'false' ?>">
                <i data-lucide="users"></i>
                <span class="menu-title">Customers</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="customers.php" class="submenu-item <?= ($currentPage === 'customers' && ($currentSubPage === 'all' || empty($currentSubPage))) ? 'active' : '' ?>" id="nav-sub-all-customers">
                        <i data-lucide="users"></i>
                        <span>All Customers</span>
                    </a>
                    <a href="customers.php?action=add" class="submenu-item <?= ($currentPage === 'customers' && $currentSubPage === 'add') ? 'active' : '' ?>" id="nav-sub-add-customer">
                        <i data-lucide="user-plus"></i>
                        <span>Add Customer</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 5. Vendors -->
        <div class="menu-group <?= $currentPage === 'vendors' ? 'open' : '' ?>" id="group-vendors">
            <button type="button" class="menu-item menu-toggle" id="toggle-vendors" aria-expanded="<?= $currentPage === 'vendors' ? 'true' : 'false' ?>">
                <i data-lucide="truck"></i>
                <span class="menu-title">Vendors</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="vendors.php" class="submenu-item <?= ($currentPage === 'vendors' && ($currentSubPage === 'all' || empty($currentSubPage))) ? 'active' : '' ?>" id="nav-sub-all-vendors">
                        <i data-lucide="building"></i>
                        <span>All Vendors</span>
                    </a>
                    <a href="vendors.php?action=add" class="submenu-item <?= ($currentPage === 'vendors' && $currentSubPage === 'add') ? 'active' : '' ?>" id="nav-sub-add-vendor">
                        <i data-lucide="plus-circle"></i>
                        <span>Add Vendor</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 6. Transactions -->
        <div class="menu-group <?= $currentPage === 'transactions' ? 'open' : '' ?>" id="group-transactions">
            <button type="button" class="menu-item menu-toggle" id="toggle-transactions" aria-expanded="<?= $currentPage === 'transactions' ? 'true' : 'false' ?>">
                <i data-lucide="arrow-left-right"></i>
                <span class="menu-title">Transactions</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="transactions.php?type=sale" class="submenu-item <?= ($currentPage === 'transactions' && $currentSubPage === 'sales') ? 'active' : '' ?>" id="nav-sub-tx-sales">
                        <i data-lucide="shopping-cart"></i>
                        <span>Sales</span>
                    </a>
                    <a href="transactions.php?type=purchase" class="submenu-item <?= ($currentPage === 'transactions' && $currentSubPage === 'purchases') ? 'active' : '' ?>" id="nav-sub-tx-purchases">
                        <i data-lucide="archive"></i>
                        <span>Purchases</span>
                    </a>
                    <a href="transactions.php?type=return" class="submenu-item <?= ($currentPage === 'transactions' && $currentSubPage === 'returns') ? 'active' : '' ?>" id="nav-sub-tx-returns">
                        <i data-lucide="rotate-ccw"></i>
                        <span>Returns</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 7. Reports -->
        <div class="menu-group <?= $currentPage === 'reports' ? 'open' : '' ?>" id="group-reports">
            <button type="button" class="menu-item menu-toggle" id="toggle-reports" aria-expanded="<?= $currentPage === 'reports' ? 'true' : 'false' ?>">
                <i data-lucide="file-bar-chart"></i>
                <span class="menu-title">Reports</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="reports.php?type=sales" class="submenu-item <?= ($currentPage === 'reports' && $currentSubPage === 'sales') ? 'active' : '' ?>" id="nav-sub-rep-sales">
                        <i data-lucide="bar-chart-2"></i>
                        <span>Sales Report</span>
                    </a>
                    <a href="reports.php?type=purchases" class="submenu-item <?= ($currentPage === 'reports' && $currentSubPage === 'purchases') ? 'active' : '' ?>" id="nav-sub-rep-purchases">
                        <i data-lucide="file-text"></i>
                        <span>Purchase Report</span>
                    </a>
                    <a href="reports.php?type=stock" class="submenu-item <?= ($currentPage === 'reports' && $currentSubPage === 'stock') ? 'active' : '' ?>" id="nav-sub-rep-stock">
                        <i data-lucide="layers"></i>
                        <span>Stock Report</span>
                    </a>
                    <a href="reports.php?type=profit" class="submenu-item <?= ($currentPage === 'reports' && $currentSubPage === 'profit') ? 'active' : '' ?>" id="nav-sub-rep-profit">
                        <i data-lucide="trending-up"></i>
                        <span>Profit & Loss</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 8. Settings -->
        <div class="menu-group <?= $currentPage === 'settings' ? 'open' : '' ?>" id="group-settings">
            <button type="button" class="menu-item menu-toggle" id="toggle-settings" aria-expanded="<?= $currentPage === 'settings' ? 'true' : 'false' ?>">
                <i data-lucide="settings"></i>
                <span class="menu-title">Settings</span>
                <i data-lucide="chevron-right" class="chevron-icon"></i>
            </button>
            <div class="submenu">
                <div class="submenu-inner">
                    <a href="settings.php" class="submenu-item <?= ($currentPage === 'settings' && ($currentSubPage === 'gen' || empty($currentSubPage))) ? 'active' : '' ?>" id="nav-sub-settings-gen">
                        <i data-lucide="sliders"></i>
                        <span>General Settings</span>
                    </a>
                    <a href="settings.php#users" class="submenu-item <?= ($currentPage === 'settings' && $currentSubPage === 'users') ? 'active' : '' ?>" id="nav-sub-settings-users">
                        <i data-lucide="user-check"></i>
                        <span>User Management</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>
</aside>
<main class="main-content">
