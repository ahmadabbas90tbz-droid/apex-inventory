<?php
/**
 * Super Admin Users & Business Owners Management Page
 * Apex Inventory Management System — Phase 3
 */

require_once __DIR__ . '/includes/admin_auth_check.php';

$pageTitle = 'User Management - Super Admin';
$pageHeading = 'User & Owner Management';
$currentPage = 'admin_users';
$currentSubPage = $_GET['role'] ?? '';
$headerBadge = '<div class="badge badge-primary">Platform Accounts</div>';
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
                <h2 style="font-size:1.35rem;font-weight:700;color:#1e293b;margin:0;">User & Owner Directory</h2>
                <p style="color:#64748b;font-size:0.85rem;margin:2px 0 0;">Inspect platform identities, authorized business owners, and active tenant memberships.</p>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="card" style="padding:16px;border-radius:12px;background:#fff;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                <!-- Search Box -->
                <div style="flex:1;min-width:260px;position:relative;">
                    <i data-lucide="search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:#94a3b8;"></i>
                    <input type="text" id="search-user" class="form-control" placeholder="Search by name, email, or business..." style="width:100%;padding:10px 12px 10px 36px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <!-- Role Filter -->
                <div style="min-width:180px;">
                    <select id="filter-user-role" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                        <option value="" <?= empty($currentSubPage) ? 'selected' : '' ?>>All Roles</option>
                        <option value="owner" <?= $currentSubPage === 'owner' ? 'selected' : '' ?>>Business Owners Only</option>
                        <option value="super_admin" <?= $currentSubPage === 'super_admin' ? 'selected' : '' ?>>Super Admins</option>
                        <option value="manager" <?= $currentSubPage === 'manager' ? 'selected' : '' ?>>Managers</option>
                        <option value="staff" <?= $currentSubPage === 'staff' ? 'selected' : '' ?>>Staff</option>
                    </select>
                </div>
                <!-- Status Filter -->
                <div style="min-width:160px;">
                    <select id="filter-user-status" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                        <option value="">All Statuses</option>
                        <option value="active">Active Only</option>
                        <option value="inactive">Inactive Only</option>
                        <option value="suspended">Suspended Only</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Users Table Card -->
        <div class="card" style="padding:20px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <div class="table-responsive">
                <table class="data-table" id="table-admin-users">
                    <thead>
                        <tr>
                            <th>User Identity</th>
                            <th>Platform Role</th>
                            <th>Associated Businesses</th>
                            <th>Status</th>
                            <th>24h Recovery</th>
                            <th>Joined Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-admin-users">
                        <tr><td colspan="7" class="text-center" style="padding:32px;color:#94a3b8;">Loading user records...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Container -->
            <div id="user-pagination"></div>
        </div>
    </section>
</div>

<!-- Modal: View User Details -->
<div id="modal-view-user" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:540px;background:#fff;border-radius:12px;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;">
            <div>
                <h3 id="vu-name" style="font-size:1.25rem;font-weight:700;color:#1e293b;margin:0;">User Details</h3>
                <div id="vu-email" style="font-size:0.85rem;color:#64748b;margin-top:2px;"></div>
            </div>
            <button type="button" class="btn-close-modal" style="background:none;border:none;cursor:pointer;color:#94a3b8;"><i data-lucide="x"></i></button>
        </div>

        <!-- Account Info Block -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;background:#f8fafc;padding:16px;border-radius:8px;margin-bottom:16px;font-size:0.85rem;">
            <div><span style="color:#64748b;">Platform Role:</span> <br><strong id="vu-role"></strong></div>
            <div><span style="color:#64748b;">Account Status:</span> <br><strong id="vu-status"></strong></div>
            <div><span style="color:#64748b;">Account Created:</span> <br><strong id="vu-created" style="color:#1e293b;"></strong></div>
            <div><span style="color:#64748b;">Last Updated:</span> <br><strong id="vu-updated" style="color:#1e293b;"></strong></div>
        </div>

        <!-- Associated Memberships Block -->
        <div style="margin-bottom:18px;">
            <div style="font-size:0.85rem;font-weight:700;color:#1e293b;margin-bottom:8px;text-transform:uppercase;">Authorized Business Memberships</div>
            <div id="vu-memberships-list" style="max-height:160px;overflow-y:auto;background:#fff;border:1px solid #f1f5f9;border-radius:8px;padding:8px 12px;"></div>
        </div>

        <div style="display:flex;justify-content:flex-end;">
            <button type="button" class="btn btn-secondary-outline btn-close-modal">Close</button>
        </div>
    </div>
</div>

<!-- Modal: Change User Account Status -->
<div id="modal-user-status" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:440px;background:#fff;border-radius:12px;padding:24px;text-align:center;">
        <div style="margin:0 auto 16px;width:48px;height:48px;border-radius:50%;background:#e0e7ff;color:#4338ca;display:flex;align-items:center;justify-content:center;">
            <i data-lucide="shield-alert" style="width:24px;height:24px;"></i>
        </div>
        <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin:0 0 8px;">Modify User Status</h3>
        <p style="color:#64748b;font-size:0.85rem;margin:0 0 16px;">
            Set operating status for <strong id="ustatus-target-name" style="color:#1e293b;"></strong>:
        </p>
        <form id="form-user-status">
            <input type="hidden" id="ustatus-user-id">
            <div class="form-group" style="margin-bottom:16px;text-align:left;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Account Status</label>
                <select id="ustatus-select" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                    <option value="active">Active (Full operational access)</option>
                    <option value="inactive">Inactive (Disabled temporarily)</option>
                    <option value="suspended">Suspended (Access blocked)</option>
                </select>
            </div>
            <div style="display:flex;justify-content:center;gap:12px;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Generate 24-Hour Temporary Password (Phase 6) -->
<div id="modal-gen-temp-password" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:480px;background:#fff;border-radius:12px;padding:24px;">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
            <div style="width:42px;height:42px;border-radius:10px;background:#eef2ff;color:#4f46e5;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i data-lucide="key-round" style="width:22px;height:22px;"></i>
            </div>
            <div>
                <h3 style="font-size:1.1rem;font-weight:700;color:#1e293b;margin:0;">Generate Temporary Password</h3>
                <p style="color:#64748b;font-size:0.8rem;margin:2px 0 0;">24-Hour Administrative Account Recovery</p>
            </div>
        </div>

        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:16px;font-size:0.85rem;">
            <div><span style="color:#64748b;">Target User:</span> <strong id="gtp-target-name" style="color:#1e293b;"></strong></div>
            <div><span style="color:#64748b;">Registered Email:</span> <span id="gtp-target-email" style="color:#1e293b;font-weight:600;"></span></div>
        </div>

        <div class="alert alert-info" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;padding:10px 12px;border-radius:8px;font-size:0.8rem;margin-bottom:16px;">
            <i data-lucide="info" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"></i>
            A high-entropy 24-hour credential will be generated. The owner will be required to verify their identity via email OTP and create a permanent password upon login.
        </div>

        <form id="form-gen-temp-password">
            <input type="hidden" id="gtp-user-id">
            <div class="form-group" style="margin-bottom:16px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                    Confirm Administrator Password (Step-up Verification)
                </label>
                <input type="password" id="gtp-admin-password" class="form-control" required placeholder="Enter your current password" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;" autocomplete="current-password">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:12px;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" id="btn-submit-gen-temp" class="btn btn-primary" style="background:linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);">
                    <i data-lucide="key" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"></i>
                    Generate Credential
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Display Generated Temporary Password (One-Time Display) -->
<div id="modal-show-temp-password" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:500px;background:#fff;border-radius:12px;padding:24px;text-align:center;">
        <div style="margin:0 auto 12px;width:48px;height:48px;border-radius:50%;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;">
            <i data-lucide="check-circle" style="width:26px;height:26px;"></i>
        </div>

        <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin:0 0 6px;">Temporary Password Generated</h3>
        <p style="color:#64748b;font-size:0.82rem;margin:0 0 16px;">
            Deliver this temporary password to <strong id="stp-user-name"></strong> (<span id="stp-user-email"></span>).
        </p>

        <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:10px 12px;border-radius:8px;font-size:0.8rem;margin-bottom:16px;text-align:left;">
            <i data-lucide="alert-triangle" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"></i>
            <strong>Important:</strong> This password is shown <strong>ONLY ONCE</strong> and cannot be retrieved later. Copy it immediately.
        </div>

        <div style="background:#0f172a;color:#38bdf8;padding:16px;border-radius:10px;font-family:monospace;font-size:1.25rem;font-weight:700;letter-spacing:1px;margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;">
            <span id="stp-password-val" style="user-select:all;">Apex-XXXX-XXXX-XXXXX</span>
            <button type="button" id="btn-copy-temp-pw" style="background:#1e293b;border:1px solid #334155;color:#fff;border-radius:6px;padding:6px 10px;cursor:pointer;font-size:0.75rem;display:flex;align-items:center;gap:4px;" title="Copy to clipboard">
                <i data-lucide="copy" style="width:14px;height:14px;"></i>
                <span id="copy-btn-text">Copy</span>
            </button>
        </div>

        <div style="font-size:0.78rem;color:#64748b;margin-bottom:20px;text-align:left;">
            <div>&bull; <strong>Validity:</strong> Strictly 24 hours (Expires: <span id="stp-expires-at" style="color:#1e293b;font-weight:600;"></span>)</div>
            <div>&bull; <strong>Access Restriction:</strong> Cannot access inventory, sales, or business records.</div>
            <div>&bull; <strong>Mandatory Change:</strong> Owner must confirm email OTP and set their permanent password.</div>
        </div>

        <div style="display:flex;justify-content:center;">
            <button type="button" class="btn btn-primary btn-close-modal" style="min-width:140px;">Done & Close</button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
