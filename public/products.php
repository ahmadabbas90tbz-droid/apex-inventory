<?php
/**
 * Product Inventory Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'Product Inventory - Apex Inventory Management';
$pageHeading = 'Product Inventory';
$currentPage = 'products';
$currentSubPage = 'all';
$extraHead = '';
$pageScripts = ['js/products.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-products" class="app-page">
                    <div class="table-actions-bar">
                        <div class="search-filter-wrapper">
                            <div class="search-input-container">
                                <i data-lucide="search"></i>
                                <input type="text" id="product-search" placeholder="Search products...">
                            </div>
                            <select id="product-category-filter">
                                <option value="">All Categories</option>
                            </select>
                        </div>
                        <button id="btn-add-product" class="btn btn-primary">
                            <i data-lucide="plus"></i> Add Product
                        </button>
                    </div>
                    
                    <div class="card table-card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Product Name</th>
                                            <th>Category</th>
                                            <th>Stock Quantity</th>
                                            <th>Purchase Price</th>
                                            <th>Sale Price</th>
                                            <th>Unit Profit</th>
                                            <th>Vendor</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="products-tbody">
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
    <!-- Add/Edit Product Modal -->
    <div id="modal-product" class="modal-overlay hide">
        <div class="modal-card">
            <div class="modal-header">
                <h3 id="product-modal-title">Add Product</h3>
                <button class="btn-close-modal"><i data-lucide="x"></i></button>
            </div>
            <form id="product-form">
                <input type="hidden" id="product-id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="product-name">Product Name</label>
                        <input type="text" id="product-name" required placeholder="e.g. Dell Latitude Laptop">
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-category">Category (Optional)</label>
                                <input type="text" id="product-category" placeholder="e.g. Electronics" list="category-suggestions">
                                <datalist id="category-suggestions">
                                    <option value="Electronics">
                                    <option value="Furniture">
                                    <option value="Accessories">
                                    <option value="Office Supplies">
                                    <option value="Appliances">
                                </datalist>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-quantity">Initial Stock Quantity</label>
                                <input type="number" id="product-quantity" required min="0" value="0">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-uom">Unit of Measure (UOM)</label>
                                <select id="product-uom" required>
                                    <option value="Pcs">Pieces (Pcs)</option>
                                    <option value="Kg">Kilograms (Kg)</option>
                                    <option value="Ltr">Liters (Ltr)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-packing-type">Packaging Unit Type</label>
                                <select id="product-packing-type" required>
                                    <option value="Single">Single Unit</option>
                                    <option value="Packet">Packet</option>
                                    <option value="Bottle">Bottle</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-outer-pack">Outer Packaging Type</label>
                                <select id="product-outer-pack">
                                    <option value="None">None</option>
                                    <option value="Carton">Carton</option>
                                    <option value="Bucket">Bucket</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-units-per-outer">Units per Outer Pack</label>
                                <input type="number" id="product-units-per-outer" min="1" value="1">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-purchase-price">Purchase Price (Per Unit)</label>
                                <input type="number" id="product-purchase-price" required min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="product-sale-price">Sale Price (Per Unit)</label>
                                <input type="number" id="product-sale-price" required min="0" step="0.01" placeholder="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="product-vendor">Supplier / Vendor</label>
                        <select id="product-vendor" required>
                            <option value="">Select Vendor</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="product-description">Description</label>
                        <textarea id="product-description" rows="3" placeholder="Enter product description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Product</button>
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

    <!-- Toast Notifications Container -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>