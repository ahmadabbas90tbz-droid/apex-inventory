<?php
/**
 * Vendors Directory Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Vendors Directory - Apex Inventory Management';
$pageHeading = 'Vendors Directory';
$currentPage = 'vendors';
$currentSubPage = 'all';
$extraHead = '';
$pageScripts = ['js/vendors.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-vendors" class="app-page">
                    <div class="table-actions-bar">
                        <div class="search-filter-wrapper">
                            <div class="search-input-container">
                                <i data-lucide="search"></i>
                                <input type="text" id="vendor-search" placeholder="Search vendors...">
                            </div>
                        </div>
                        <button id="btn-add-vendor" class="btn btn-primary">
                            <i data-lucide="plus"></i> Add Vendor
                        </button>
                    </div>

                    <div class="card table-card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Company Name</th>
                                            <th>Contact Person</th>
                                            <th>Phone</th>
                                            <th>Email</th>
                                            <th>Address</th>
                                            <th>Products Supplied</th>
                                            <th>Total Purchases</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="vendors-tbody">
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
    <!-- Add/Edit Vendor Modal -->
    <div id="modal-vendor" class="modal-overlay hide">
        <div class="modal-card">
            <div class="modal-header">
                <h3 id="vendor-modal-title">Add Vendor</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <form id="vendor-form">
                <input type="hidden" id="vendor-id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="vendor-company-name">Company Name</label>
                        <input type="text" id="vendor-company-name" required placeholder="e.g. Global Tech Distributors">
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="vendor-contact-person">Contact Person</label>
                                <input type="text" id="vendor-contact-person" placeholder="e.g. Emily Watson">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="vendor-phone">Phone Number</label>
                                <input type="text" id="vendor-phone" required placeholder="e.g. +1 555-0144">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="vendor-email">Email Address</label>
                        <input type="email" id="vendor-email" required placeholder="e.g. order@globaltech.com">
                    </div>
                    <div class="form-group">
                        <label for="vendor-address">Address</label>
                        <textarea id="vendor-address" rows="2" placeholder="e.g. Suite 400, Industrial Zone, CA"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Vendor</button>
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
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Total Price</th>
                            <th>Total Profit</th>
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