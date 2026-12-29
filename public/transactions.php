<?php
/**
 * Transactions History Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Transactions History - Apex Inventory Management';
$pageHeading = 'Transactions History';
$currentPage = 'transactions';
$currentSubPage = 'sales';
$extraHead = '';
$pageScripts = ['js/dashboard.js', 'js/transactions.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-transactions" class="app-page">
                    <div class="table-actions-bar">
                        <div class="search-filter-wrapper">
                            <div class="search-input-container">
                                <i data-lucide="search"></i>
                                <input type="text" id="transaction-search" placeholder="Search product transaction...">
                            </div>
                            <select id="transaction-status-filter">
                                <option value="">All Transactions</option>
                                <option value="purchase">Purchases</option>
                                <option value="sale">Sales</option>
                            </select>
                            <div class="date-filter-container">
                                <input type="date" id="transaction-start-date" class="form-control-sm">
                                <span>to</span>
                                <input type="date" id="transaction-end-date" class="form-control-sm">
                            </div>
                        </div>
                    </div>

                    <div class="card table-card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Transaction Date</th>
                                            <th>Product</th>
                                            <th>Type</th>
                                            <th>Vendor / Customer</th>
                                            <th>Quantity</th>
                                            <th>Purchase Price</th>
                                            <th>Sale Price</th>
                                            <th>Net Profit</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transactions-tbody">
                                        <!-- Populated dynamically -->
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
                                <select id="purchase-pack-type">
                                    <option value="single">Single Unit</option>
                                    <option value="outer">Full Carton / Outer</option>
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
                        <div class="col-6">
                            <div class="form-group">
                                <label for="purchase-date">Purchase Date</label>
                                <input type="date" id="purchase-date" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="purchase-unit-cost">Purchase Unit Cost</label>
                                <input type="number" id="purchase-unit-cost" required min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="purchase-unit-sale">Suggested Unit Sale Price</label>
                        <input type="number" id="purchase-unit-sale" required min="0" step="0.01" placeholder="0.00">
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
                            <option value="0">Walk-in Customer (Guest)</option>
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
                                <select id="sale-pack-type">
                                    <option value="single">Single Unit</option>
                                    <option value="outer">Full Carton / Outer</option>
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
                        <div class="col-6">
                            <div class="form-group">
                                <label for="sale-date">Sale Date</label>
                                <input type="date" id="sale-date" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="sale-unit-price">Unit Sale Price</label>
                                <input type="number" id="sale-unit-price" required min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Stock Available</label>
                        <div class="form-static-value" id="sale-stock-available">0 units</div>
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

    <!-- Toast Notifications Container -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>