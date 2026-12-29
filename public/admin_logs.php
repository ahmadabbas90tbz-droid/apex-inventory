<?php
/**
 * Super Admin Activity & Audit Logs Page
 * Apex Inventory Management System — Phase 3
 */

require_once __DIR__ . '/includes/admin_auth_check.php';

$pageTitle = 'Activity Logs - Super Admin';
$pageHeading = 'Administrative Audit Logs';
$currentPage = 'admin_logs';
$currentSubPage = '';
$headerBadge = '<div class="badge badge-primary">System Audit Trail</div>';
$extraHead = '<meta name="csrf-token" content="' . $csrfToken . '">';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/admin_sidebar.php';
require_once __DIR__ . '/includes/admin_header.php';
?>

<!-- Page Container -->
<div class="page-container">
    <section class="app-page">
        <!-- Action Row -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 style="font-size:1.35rem;font-weight:700;color:#1e293b;margin:0;">Administrative Audit Trail</h2>
                <p style="color:#64748b;font-size:0.85rem;margin:2px 0 0;">Immutable record of platform-level creations, modifications, suspensions, and security events.</p>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="card" style="padding:16px;border-radius:12px;background:#fff;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                <!-- Search Box -->
                <div style="flex:1;min-width:260px;position:relative;">
                    <i data-lucide="search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:#94a3b8;"></i>
                    <input type="text" id="search-log" class="form-control" placeholder="Search by details, action, or administrator..." style="width:100%;padding:10px 12px 10px 36px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <!-- Action Filter -->
                <div style="min-width:200px;">
                    <select id="filter-log-action" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                        <option value="">All Actions</option>
                        <option value="business_created">Business Created</option>
                        <option value="business_updated">Business Updated</option>
                        <option value="business_suspended">Business Suspended</option>
                        <option value="business_reactivated">Business Reactivated</option>
                        <option value="business_activated">Business Activated</option>
                        <option value="user_status_updated">User Status Updated</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Logs Table Card -->
        <div class="card" style="padding:20px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <div class="table-responsive">
                <table class="data-table" id="table-admin-logs">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Administrator</th>
                            <th>Action</th>
                            <th>Target</th>
                            <th>Audit Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-admin-logs">
                        <tr><td colspan="6" class="text-center" style="padding:32px;color:#94a3b8;">Loading audit trail records...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Container -->
            <div id="log-pagination"></div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
