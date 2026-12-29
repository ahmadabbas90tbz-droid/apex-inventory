<?php
/**
 * Super Admin Dashboard Page
 * Apex Inventory Management System — Phase 3
 */

require_once __DIR__ . '/includes/admin_auth_check.php';

$pageTitle = 'Super Admin Dashboard - Apex Inventory';
$pageHeading = 'Platform Administration';
$currentPage = 'admin_dashboard';
$currentSubPage = '';
$headerBadge = '<div class="badge badge-primary">Super Admin Portal</div>';
$extraHead = '<meta name="csrf-token" content="' . $csrfToken . '">';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/admin_sidebar.php';
require_once __DIR__ . '/includes/admin_header.php';
?>

<!-- Page Container -->
<div class="page-container" id="admin-stats-container">
    <section class="app-page">
        <!-- Top Action Banner -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:1.4rem;font-weight:700;color:#1e293b;margin:0;">Multi-Business Overview</h2>
                <p style="color:#64748b;font-size:0.88rem;margin:4px 0 0;">Manage platform organizations, onboarding states, and administrative logs.</p>
            </div>
            <div>
                <button type="button" class="btn btn-primary" id="btn-open-add-business">
                    <i data-lucide="plus-circle"></i> Add Business
                </button>
            </div>
        </div>

        <!-- 6 Platform Statistics Cards -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
            <div class="stat-card">
                <div class="stat-icon icon-products" style="background:#e0e7ff;color:#4338ca;">
                    <i data-lucide="building-2"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-label">Total Businesses</span>
                    <h3 id="stat-total-businesses">0</h3>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-sales" style="background:#dcfce7;color:#15803d;">
                    <i data-lucide="check-circle-2"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-label">Active Businesses</span>
                    <h3 id="stat-active-businesses">0</h3>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-vendors" style="background:#fef9c3;color:#a16207;">
                    <i data-lucide="clock"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-label">Pending Businesses</span>
                    <h3 id="stat-pending-businesses">0</h3>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-purchases" style="background:#fee2e2;color:#b91c1c;">
                    <i data-lucide="ban"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-label">Suspended</span>
                    <h3 id="stat-suspended-businesses">0</h3>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-customers" style="background:#ede9fe;color:#6d28d9;">
                    <i data-lucide="users"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-label">Total Users</span>
                    <h3 id="stat-total-users">0</h3>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon icon-profit" style="background:#ccfbf1;color:#0f766e;">
                    <i data-lucide="user-check"></i>
                </div>
                <div class="stat-details">
                    <span class="stat-label">Business Owners</span>
                    <h3 id="stat-business-owners">0</h3>
                </div>
            </div>
        </div>

        <!-- 2-Column Section: Recently Registered Businesses & Administrative Activity -->
        <div style="display:grid;grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));gap:24px;margin-top:24px;">
            <!-- Column 1: Recently Registered Businesses -->
            <div class="card" style="padding:20px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h3 style="font-size:1.05rem;font-weight:600;color:#1e293b;margin:0;">Recent Businesses</h3>
                    <a href="admin_businesses.php" class="btn-link" style="font-size:0.82rem;">View All &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Business Name</th>
                                <th>Owner</th>
                                <th>Currency</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-recent-businesses">
                            <tr><td colspan="5" class="text-center" style="padding:24px;color:#94a3b8;">Loading recent businesses...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Column 2: Recent Administrative Activity Logs -->
            <div class="card" style="padding:20px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h3 style="font-size:1.05rem;font-weight:600;color:#1e293b;margin:0;">Recent Activity Logs</h3>
                    <a href="admin_logs.php" class="btn-link" style="font-size:0.82rem;">View Full Log &rarr;</a>
                </div>
                <div id="recent-logs-list" style="display:flex;flex-direction:column;">
                    <div style="padding:24px;text-align:center;color:#94a3b8;">Loading activity records...</div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal: Add New Business (Pending Registration) -->
<div id="modal-add-business" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:520px;background:#fff;border-radius:12px;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;">
            <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin:0;">Register New Business</h3>
            <button type="button" class="btn-close-modal" style="background:none;border:none;cursor:pointer;color:#94a3b8;"><i data-lucide="x"></i></button>
        </div>
        <form id="form-add-business">
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Business Name <span style="color:#ef4444;">*</span></label>
                <input type="text" id="add-business-name" class="form-control" required placeholder="e.g. Royal Traders" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Intended Owner Email <span style="color:#ef4444;">*</span></label>
                <input type="email" id="add-business-owner-email" class="form-control" required placeholder="e.g. owner@royaltraders.com" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                <small style="color:#64748b;font-size:0.75rem;">This email will be designated for the Phase 4 onboarding and account activation.</small>
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Owner Contact Person (Optional)</label>
                <input type="text" id="add-business-owner-name" class="form-control" placeholder="e.g. John Doe" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div class="form-group">
                    <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Phone (Optional)</label>
                    <input type="text" id="add-business-phone" class="form-control" placeholder="+1-555-0100" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <div class="form-group">
                    <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Currency</label>
                    <select id="add-business-currency" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                        <option value="$" selected>USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                        <option value="PKR">PKR (Rs)</option>
                        <option value="INR">INR (₹)</option>
                    </select>
                </div>
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Address (Optional)</label>
                <input type="text" id="add-business-address" class="form-control" placeholder="123 Commercial Ave" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:flex;align-items:center;gap:8px;font-size:0.82rem;font-weight:600;color:#334155;cursor:pointer;">
                    <input type="checkbox" id="add-business-send-invite" checked style="width:16px;height:16px;accent-color:#4f46e5;">
                    <span>Send email invitation immediately to owner</span>
                </label>
            </div>
            <input type="hidden" id="add-business-timezone" value="UTC">
            <div style="background:#fef9c3;color:#854d0e;padding:10px 12px;border-radius:8px;font-size:0.78rem;margin-bottom:16px;">
                <i data-lucide="info" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"></i>
                Newly registered businesses start in <strong>Pending</strong> status until verified via Phase 4 onboarding.
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btn-submit-add-business">Create Business Registration</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
