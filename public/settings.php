<?php
/**
 * System Settings Page
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/auth_check.php';

$pageTitle = 'System Settings - Apex Inventory Management';
$pageHeading = 'System Settings';
$currentPage = 'settings';
$currentSubPage = 'gen';
$extraHead = '';
$pageScripts = ['js/settings.js'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Container -->
            <div class="page-container">
                
                <section id="page-settings" class="app-page">
                    <div class="settings-grid">
                        
                        <!-- Company Profile Settings -->
                        <div class="card">
                            <div class="card-header">
                                <h2>Company Details & System Config</h2>
                            </div>
                            <div class="card-body">
                                <form id="settings-form">
                                    <div class="form-group">
                                        <label for="setting-company-name">Company Name</label>
                                        <input type="text" id="setting-company-name" required value="Apex Inventory" class="form-control">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="setting-currency">Currency Settings</label>
                                        <select id="setting-currency" required class="form-control">
                                            <option value="$">US Dollar ($)</option>
                                            <option value="â‚¬">Euro (â‚¬)</option>
                                            <option value="Â£">British Pound (Â£)</option>
                                            <option value="Rs">Rupees (Rs)</option>
                                            <option value="Â¥">Yen (Â¥)</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="setting-reorder-level">Low Stock Alert Threshold (Reorder Qty)</label>
                                        <input type="number" id="setting-reorder-level" required min="0" value="5" class="form-control">
                                    </div>

                                    <div class="form-group">
                                        <label for="setting-pdf-header">PDF Header Text</label>
                                        <input type="text" id="setting-pdf-header" value="Apex Inventory Management Systems" class="form-control">
                                    </div>

                                    <div class="form-group">
                                        <label for="setting-pdf-footer">PDF Footer Text</label>
                                        <input type="text" id="setting-pdf-footer" value="Generated automatically by Apex Software. Page {page_number}" class="form-control">
                                    </div>

                                    <div class="form-group">
                                        <label>Company Logo</label>
                                        <div class="logo-uploader-container">
                                            <div class="logo-preview-wrapper">
                                                <img id="setting-logo-preview" src="images/logo.png" alt="Company Logo">
                                            </div>
                                            <div class="upload-controls">
                                                <label for="setting-company-logo-file" class="btn btn-secondary-outline btn-sm cursor-pointer" style="margin-bottom: 5px; display: inline-block;">
                                                    Choose Image
                                                </label>
                                                <input type="file" id="setting-company-logo-file" accept="image/*" class="hide">
                                                <span class="upload-note">PNG, JPG recommended. Max 200KB</span>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary" style="margin-top: 15px;">Save Settings</button>
                                </form>
                            </div>
                        </div>

                        <!-- Theme & Backup Settings -->
                        <div class="card justify-between flex-column" style="display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div class="card-header border-none">
                                    <h2>Style & Accessibility</h2>
                                </div>
                                <div class="card-body">
                                    <div class="settings-toggle-group" style="display: flex; justify-content: space-between; align-items: center;">
                                        <div class="toggle-details">
                                            <span class="toggle-title" style="font-weight: 600; display: block;">Dark Mode Theme</span>
                                            <span class="toggle-desc" style="font-size: 12px; color: var(--text-muted);">Switch interface to dark colors</span>
                                        </div>
                                        <label class="switch">
                                            <input type="checkbox" id="setting-dark-mode">
                                            <span class="slider round"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="margin-top: 20px;">
                                <div class="card-header border-none mt-2">
                                    <h2>Local Database Backup System</h2>
                                </div>
                                <div class="card-body">
                                    <p class="settings-help-text" style="font-size: 13px; color: var(--text-muted); margin-bottom: 15px;">Export database state as a <strong>.sql</strong> file, or restore tables from a previous backup.</p>
                                    <div class="backup-actions">
                                        <button id="btn-export-backup" class="btn btn-secondary-outline btn-block" style="width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                            <i data-lucide="download"></i> Backup Database (Export .sql)
                                        </button>
                                        
                                        <hr class="settings-divider" style="margin: 20px 0;">
                                        
                                        <div class="form-group mt-3">
                                            <label for="restore-sql-file">Restore Database (.sql)</label>
                                            <div class="restore-wrapper" style="display: flex; gap: 10px; align-items: center; margin-top: 5px;">
                                                <input type="file" id="restore-sql-file" accept=".sql" class="form-control" style="flex: 1;">
                                                <button id="btn-import-backup" class="btn btn-danger" style="display: flex; align-items: center; gap: 6px;">
                                                    <i data-lucide="upload"></i> Restore
                                                </button>
                                            </div>
                                        </div>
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