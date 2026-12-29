<?php
/**
 * Dashboard Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Dashboard - Apex Inventory Management';
$pageHeading = 'Dashboard';
$currentPage = 'dashboard';
$currentSubPage = '';
$extraHead = '<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- jsPDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>';
$pageScripts = ['js/dashboard.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-dashboard" class="app-page">
                    <!-- Dashboard Action Buttons (Side by Side) -->
                    <div class="dashboard-actions-row">
                        <button id="btn-quick-purchase" class="btn btn-secondary-outline btn-action-stock">
                            <i data-lucide="plus"></i> Purchase Stock
                        </button>
                        <button id="btn-quick-sale" class="btn btn-primary btn-action-sale">
                            <i data-lucide="shopping-cart"></i> Sell Product
                        </button>
                    </div>

                    <!-- Stats Cards -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon icon-products"><i data-lucide="package"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Products</span>
                                <h3 id="stat-products">0</h3>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon icon-customers"><i data-lucide="users"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Customers</span>
                                <h3 id="stat-customers">0</h3>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon icon-vendors"><i data-lucide="truck"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Vendors</span>
                                <h3 id="stat-vendors">0</h3>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon icon-sales"><i data-lucide="trending-up"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Sales</span>
                                <h3 id="stat-sales">$0.00</h3>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon icon-purchases"><i data-lucide="trending-down"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Purchases</span>
                                <h3 id="stat-purchases">$0.00</h3>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon icon-profit"><i data-lucide="dollar-sign"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Net Profit</span>
                                <h3 id="stat-profit">$0.00</h3>
                            </div>
                        </div>
                    </div>

                    <!-- Dashboard Content Split -->
                    <div class="dashboard-split">
                        <!-- Chart Card -->
                        <div class="card chart-card">
                            <div class="card-header">
                                <h2>Analytics Overview</h2>
                                <span class="card-subtitle">Monthly transaction values</span>
                            </div>
                            <div class="card-body chart-body">
                                <canvas id="analytics-chart"></canvas>
                            </div>
                        </div>

                        <!-- Low Stock Card -->
                        <div class="card alert-card">
                            <div class="card-header">
                                <h2>Low Stock Alerts</h2>
                                <span class="badge badge-warning" id="low-stock-badge">0 Warning</span>
                            </div>
                            <div class="card-body">
                                <div id="low-stock-list" class="low-stock-list">
                                    <div class="empty-list">No low stock items. Everything looking good!</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Transactions -->
                    <div class="card table-card mt-4">
                        <div class="card-header justify-between">
                            <h2>Recent Transactions</h2>
                            <a href="transactions.php" class="btn btn-secondary-outline btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Product</th>
                                            <th class="text-center">Type</th>
                                            <th>Vendor / Customer</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Unit Price</th>
                                            <th class="text-right">Total</th>
                                            <th class="text-right">Profit</th>
                                        </tr>
                                    </thead>
                                    <tbody id="recent-transactions-tbody">
                                        <!-- Rows dynamically generated by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- Modals -->
    <!-- Purchase Stock Modal -->
    <div id="modal-purchase" class="modal-overlay hide">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Record Purchase (Vendor to Inventory)</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <form id="purchase-transaction-form">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="purchase-vendor">Select Vendor</label>
                        <select id="purchase-vendor" required>
                            <option value="">Choose Supplier...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="purchase-product">Select Product</label>
                        <select id="purchase-product" required>
                            <option value="">Choose Product...</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="purchase-pack-type">Purchase Pack Unit</label>
                                <select id="purchase-pack-type" class="form-control">
                                    <option value="single">Single Unit</option>
                                    <option value="outer">Full Carton/Outer</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="purchase-quantity">Quantity Purchased</label>
                                <input type="number" id="purchase-quantity" required min="1" value="1">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label for="purchase-date">Purchase Date</label>
                                <input type="date" id="purchase-date" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="purchase-unit-cost">Purchase Unit Cost</label>
                                <input type="number" id="purchase-unit-cost" required min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="purchase-unit-sale">Suggested Unit Sale Price</label>
                                <input type="number" id="purchase-unit-sale" required min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Record Purchase</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Sell Product Modal -->
    <div id="modal-sale" class="modal-overlay hide">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Record Sale (Inventory to Customer)</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <form id="sale-transaction-form">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="sale-customer">Select Customer</label>
                        <select id="sale-customer" required>
                            <option value="">Choose Customer...</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sale-product">Select Product</label>
                        <select id="sale-product" required>
                            <option value="">Choose Product...</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="sale-pack-type">Sales Pack Unit</label>
                                <select id="sale-pack-type" class="form-control">
                                    <option value="single">Single Unit</option>
                                    <option value="outer">Full Carton/Outer</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="sale-quantity">Quantity Sold</label>
                                <input type="number" id="sale-quantity" required min="1" value="1">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label for="sale-date">Sale Date</label>
                                <input type="date" id="sale-date" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="sale-unit-price">Unit Sale Price</label>
                                <input type="number" id="sale-unit-price" required min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label>Stock Available</label>
                                <div class="form-static-value" id="sale-stock-available">0 units</div>
                            </div>
                        </div>
                    </div>
                    <div id="sale-validation-error" class="error-alert hide">
                        Insufficient stock available.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Record Sale</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Invoice Receipt Modal -->
    <div id="modal-invoice-receipt" class="modal-overlay hide">
        <div class="modal-card modal-lg">
            <div class="modal-header">
                <h3>Invoice Receipt</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <div class="modal-body bg-light-gray flex-center" style="background-color: var(--border-color); padding: 20px;">
                <div id="invoice-a4-printout" class="a4-sheet invoice-print-sheet" style="background: white; padding: 40px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-radius: 4px; max-width: 800px; width: 100%; box-sizing: border-box; font-family: 'Outfit', sans-serif;">
                    <!-- Rendered dynamically -->
                </div>
            </div>
            <div class="modal-footer justify-between" style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Close</button>
                <div class="modal-footer-actions" style="display: flex; gap: 10px;">
                    <button id="btn-close-receipt" class="btn btn-secondary-outline">Done</button>
                    <button id="btn-print-receipt" class="btn btn-secondary-outline" style="display: inline-flex; align-items: center; gap: 6px;">
                        <i data-lucide="printer"></i> Print Invoice
                    </button>
                    <button id="btn-download-receipt-pdf" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px;">
                        <i data-lucide="download"></i> Download PDF Receipt
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notifications Container -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>