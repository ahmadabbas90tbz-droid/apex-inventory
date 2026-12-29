<?php
/**
 * Analytics & Reports Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Analytics & Reports - Apex Inventory Management';
$pageHeading = 'Analytics & Reports';
$currentPage = 'reports';
$currentSubPage = 'sales';
$extraHead = '<!-- jsPDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>';
$pageScripts = ['js/reports.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-reports" class="app-page">
                    <div class="reports-grid">
                        
                        <!-- Configuration Card -->
                        <div class="card">
                            <div class="card-header">
                                <h2>Report Parameters</h2>
                            </div>
                            <div class="card-body">
                                <form id="report-form">
                                    <div class="form-group">
                                        <label for="report-type">Report / Statement Type</label>
                                        <select id="report-type" required class="form-control">
                                            <option value="product_only">Product Statement (Details Only)</option>
                                            <option value="product_customer">Product Statement (Product + Customer Details)</option>
                                            <option value="product_vendor">Product Statement (Product + Vendor Details)</option>
                                            <option value="customer_history">Customer Statement (Purchase History)</option>
                                            <option value="vendor_history">Vendor Statement (Supply History)</option>
                                            <option value="sales_report">General Sales Report</option>
                                            <option value="purchases_report">General Purchases Report</option>
                                            <option value="profit_report">General Profit/Loss Summary</option>
                                        </select>
                                    </div>

                                    <!-- Contextual inputs populated depending on report type -->
                                    <div class="form-group hide" id="report-product-select-group">
                                        <label for="report-product-select">Select Product</label>
                                        <select id="report-product-select" class="form-control">
                                            <!-- Dynamically filled -->
                                        </select>
                                    </div>
                                    <div class="form-group hide" id="report-customer-select-group">
                                        <label for="report-customer-select">Select Customer</label>
                                        <select id="report-customer-select" class="form-control">
                                            <!-- Dynamically filled -->
                                        </select>
                                    </div>
                                    <div class="form-group hide" id="report-vendor-select-group">
                                        <label for="report-vendor-select">Select Vendor</label>
                                        <select id="report-vendor-select" class="form-control">
                                            <!-- Dynamically filled -->
                                        </select>
                                    </div>

                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="report-start-date">Start Date</label>
                                                <input type="date" id="report-start-date" class="form-control">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label for="report-end-date">End Date</label>
                                                <input type="date" id="report-end-date" class="form-control">
                                            </div>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-block" style="width:100%; margin-top: 15px;">Generate Preview</button>
                                </form>
                            </div>
                        </div>

                        <!-- Preview Card -->
                        <div class="card preview-card">
                            <div class="card-header justify-between">
                                <h2>Statement Preview (A4)</h2>
                                <div class="preview-actions" style="display: flex; gap: 8px;">
                                    <button id="btn-print-report" class="btn btn-secondary-outline btn-sm">
                                        <i data-lucide="printer"></i> Print
                                    </button>
                                    <button id="btn-download-pdf" class="btn btn-primary btn-sm">
                                        <i data-lucide="download"></i> Download A4 PDF
                                    </button>
                                </div>
                            </div>
                            <div class="card-body bg-light-gray flex-center" style="background-color: var(--border-color); padding: 20px;">
                                <div id="report-a4-preview" class="a4-sheet" style="background: white; padding: 40px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border-radius: 4px; max-width: 800px; width: 100%; box-sizing: border-box; font-family: 'Outfit', sans-serif;">
                                    <div class="preview-placeholder" style="text-align: center; color: var(--text-muted); padding: 40px 0;">
                                        <i data-lucide="file-text" style="width: 48px; height: 48px; margin-bottom: 10px;"></i>
                                        <p>Generate a report preview to view details here</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- Toast Notifications Container -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>