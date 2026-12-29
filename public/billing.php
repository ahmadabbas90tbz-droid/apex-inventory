<?php
/**
 * Point of Sale (POS) Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Point of Sale - Apex Inventory Management';
$pageHeading = 'Point of Sale (POS)';
$currentPage = 'billing';
$currentSubPage = 'pos';
$extraHead = '<!-- jsPDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>';
$pageScripts = ['js/billing.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-billing" class="app-page">
                    <div class="billing-grid">
                        
                        <!-- Left Panel: Billing Desk -->
                        <div class="card billing-desk-card">
                            <div class="card-header justify-between">
                                <h2>Billing Counter</h2>
                                <span class="badge badge-info">New Invoice</span>
                            </div>
                            <div class="card-body">
                                <div class="billing-controls">
                                    <div class="row">
                                        <div class="col-8">
                                            <div class="form-group">
                                                <label for="billing-customer-select">Select Customer</label>
                                                <select id="billing-customer-select" class="form-control">
                                                    <!-- Options populated by JS -->
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-4 flex-end mb-3">
                                            <button id="btn-billing-add-customer" class="btn btn-secondary-outline btn-block btn-sm" type="button" style="height: 38px; margin-top: 24px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                                                <i data-lucide="plus"></i> New Customer
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <hr class="settings-divider">
                                    
                                    <div class="row mt-2">
                                        <div class="col-5">
                                            <div class="form-group">
                                                <label for="billing-product-select">Product Item</label>
                                                <select id="billing-product-select" class="form-control">
                                                    <option value="">Select product...</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-3">
                                            <div class="form-group">
                                                <label for="billing-pack-type">Sales Pack Unit</label>
                                                <select id="billing-pack-type" class="form-control">
                                                    <option value="single">Single Unit</option>
                                                    <option value="outer">Full Carton/Outer</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-2">
                                            <div class="form-group">
                                                <label for="billing-item-qty">Qty</label>
                                                <input type="number" id="billing-item-qty" min="1" value="1" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-2">
                                            <div class="form-group">
                                                <label for="billing-item-price">Unit Price</label>
                                                <input type="number" id="billing-item-price" min="0" step="0.01" class="form-control" placeholder="0.00">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-1 justify-between align-center" style="display: flex; align-items: center; margin-top: 10px;">
                                        <div class="col-6 text-muted-small" style="font-size: 13px; color: var(--text-muted);">
                                            Stock Available: <strong id="billing-stock-avail">0 units</strong>
                                        </div>
                                        <div class="col-6 text-right" style="text-align: right;">
                                            <button id="btn-add-billing-item" type="button" class="btn btn-primary btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
                                                <i data-lucide="plus-circle"></i> Add to Bill
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Cart Items Table -->
                                <div class="table-responsive mt-4" style="max-height: 280px; overflow-y: auto; margin-top: 20px;">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Product</th>
                                                <th>Unit Price</th>
                                                <th>Qty</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="billing-cart-tbody">
                                            <tr>
                                                <td colspan="5" class="empty-list">No items added to the bill yet.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Right Panel: Invoice Summary & Checkout -->
                        <div class="card billing-summary-card">
                            <div class="card-header">
                                <h2>Payment Summary</h2>
                            </div>
                            <div class="card-body justify-between flex-column" style="height: 100%; display: flex; flex-direction: column;">
                                <div class="billing-summary-details">
                                    <div class="summary-row" style="display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 15px;">
                                        <span>Subtotal</span>
                                        <span id="billing-subtotal">$0.00</span>
                                    </div>
                                    <div class="summary-row form-inline" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                        <span>Discount (%)</span>
                                        <input type="number" id="billing-discount" min="0" max="100" value="0" class="form-control-sm" style="width: 80px; text-align: right;">
                                    </div>
                                    <div class="summary-row form-inline" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                        <span>Tax / VAT (%)</span>
                                        <input type="number" id="billing-tax" min="0" max="100" value="0" class="form-control-sm" style="width: 80px; text-align: right;">
                                    </div>
                                    <hr class="settings-divider">
                                    <div class="summary-row grand-total" style="display: flex; justify-content: space-between; font-weight: 700; font-size: 18px; color: var(--primary); margin-top: 12px;">
                                        <span>Grand Total</span>
                                        <span id="billing-grand-total">$0.00</span>
                                    </div>
                                </div>
                                
                                <div class="billing-checkout-actions mt-4" style="margin-top: auto; padding-top: 20px;">
                                    <div class="form-group">
                                        <label for="billing-payment-method">Payment Method</label>
                                        <select id="billing-payment-method" class="form-control">
                                            <option value="Cash">Cash Payment</option>
                                            <option value="Card">Credit/Debit Card</option>
                                            <option value="Bank Transfer">Bank Transfer</option>
                                            <option value="Mobile Account">Mobile Payment</option>
                                        </select>
                                    </div>
                                    <button id="btn-checkout-bill" type="button" class="btn btn-success btn-block btn-lg mt-3" style="width: 100%; padding: 12px; font-size: 16px; margin-top: 15px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                        <i data-lucide="receipt"></i> Complete & Print Bill
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- Modals -->
    <!-- Add Customer Modal -->
    <div id="modal-customer" class="modal-overlay hide">
        <div class="modal-card">
            <div class="modal-header">
                <h3 id="customer-modal-title">Add Customer Profile</h3>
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
                                <input type="email" id="customer-email" placeholder="e.g. john@example.com">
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
                    <button type="submit" class="btn btn-primary">Save Profile</button>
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