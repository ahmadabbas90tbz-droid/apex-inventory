<?php
/**
 * Customers Directory Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Customers Directory - Apex Inventory Management';
$pageHeading = 'Customers Directory';
$currentPage = 'customers';
$currentSubPage = 'all';
$extraHead = '';
$pageScripts = ['js/customers.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-customers" class="app-page">
                    <!-- Customer Summary Metrics -->
                    <div class="customer-stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon icon-customers"><i data-lucide="users"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Customers</span>
                                <h3 id="cust-stat-total">0</h3>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon icon-sales"><i data-lucide="shopping-bag"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Orders Placed</span>
                                <h3 id="cust-stat-orders">0</h3>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon icon-profit"><i data-lucide="dollar-sign"></i></div>
                            <div class="stat-details">
                                <span class="stat-label">Total Revenue</span>
                                <h3 id="cust-stat-revenue">$0.00</h3>
                            </div>
                        </div>
                    </div>

                    <div class="table-actions-bar">
                        <div class="search-filter-wrapper">
                            <div class="search-input-container">
                                <i data-lucide="search"></i>
                                <input type="text" id="customer-search" placeholder="Search by name, phone or email...">
                            </div>
                        </div>
                        <button id="btn-add-customer" class="btn btn-primary">
                            <i data-lucide="user-plus"></i> Add Customer
                        </button>
                    </div>

                    <div class="card table-card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th style="min-width: 180px;">Customer</th>
                                            <th class="nowrap">Phone</th>
                                            <th style="min-width: 160px;">Address</th>
                                            <th class="text-center nowrap">Orders</th>
                                            <th class="text-right nowrap">Total Spent</th>
                                            <th class="nowrap">Last Purchase</th>
                                            <th class="text-center nowrap">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="customers-tbody">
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
    <!-- Add/Edit Customer Modal -->
    <div id="modal-customer" class="modal-overlay hide">
        <div class="modal-card">
            <div class="modal-header">
                <h3 id="customer-modal-title">Add Customer</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <form id="customer-form">
                <input type="hidden" id="customer-id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="customer-name">Customer Name</label>
                        <input type="text" id="customer-name" required placeholder="e.g. Johnathan Smith">
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="customer-phone">Phone Number</label>
                                <input type="text" id="customer-phone" required placeholder="e.g. +1 555-0123">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="customer-email">Email Address</label>
                                <input type="email" id="customer-email" required placeholder="e.g. john@example.com">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="customer-address">Address</label>
                        <textarea id="customer-address" rows="2" placeholder="e.g. 123 Maple Street, New York, NY"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Customer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="modal-delete" class="modal-overlay hide">
        <div class="modal-card modal-confirm">
            <div class="modal-header">
                <h3>Delete Confirmation</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <div class="modal-body py-4">
                <i data-lucide="alert-triangle" class="icon-danger-large"></i>
                <p>Are you sure you want to delete this record? This action is permanent and cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="button" id="btn-confirm-delete" class="btn btn-danger">Yes, Delete</button>
            </div>
        </div>
    </div>

    <!-- History View Modal -->
    <div id="modal-history" class="modal-overlay hide">
        <div class="modal-card modal-lg">
            <div class="modal-header">
                <h3 id="history-modal-title">Transaction History</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <div class="modal-body table-responsive max-h-400">
                <div id="history-summary-banner" class="history-summary-banner hide">
                    <div class="history-summary-item">
                        <span class="history-summary-label">Total Orders</span>
                        <span class="history-summary-value" id="history-sum-orders">0</span>
                    </div>
                    <div class="history-summary-item">
                        <span class="history-summary-label">Total Spend</span>
                        <span class="history-summary-value" id="history-sum-spend">$0.00</span>
                    </div>
                    <div class="history-summary-item">
                        <span class="history-summary-label">Total Profit</span>
                        <span class="history-summary-value" id="history-sum-profit">$0.00</span>
                    </div>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th class="text-right">Quantity</th>
                            <th class="text-right">Unit Price</th>
                            <th class="text-right">Total Price</th>
                            <th class="text-right">Profit</th>
                        </tr>
                    </thead>
                    <tbody id="history-tbody">
                        <!-- Populated dynamically -->
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Close</button>
            </div>
        </div>
    </div>

    <!-- Toast Notifications Container -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>