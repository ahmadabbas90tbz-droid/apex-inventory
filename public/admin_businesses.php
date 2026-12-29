<?php
/**
 * Super Admin Business Management Page
 * Apex Inventory Management System — Phase 3
 */

require_once __DIR__ . '/includes/admin_auth_check.php';

$pageTitle = 'Business Management - Super Admin';
$pageHeading = 'Business Management';
$currentPage = 'admin_businesses';
$currentSubPage = $_GET['status'] ?? '';
$headerBadge = '<div class="badge badge-primary">Organizations Directory</div>';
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
                <h2 style="font-size:1.35rem;font-weight:700;color:#1e293b;margin:0;">Registered Businesses</h2>
                <p style="color:#64748b;font-size:0.85rem;margin:2px 0 0;">View, search, filter, edit, and control operating states for all platform businesses.</p>
            </div>
            <div>
                <button type="button" class="btn btn-primary" id="btn-open-add-business">
                    <i data-lucide="plus-circle"></i> Register Business
                </button>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="card" style="padding:16px;border-radius:12px;background:#fff;margin-bottom:20px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                <!-- Search Box -->
                <div style="flex:1;min-width:260px;position:relative;">
                    <i data-lucide="search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:#94a3b8;"></i>
                    <input type="text" id="search-business" class="form-control" placeholder="Search by business name or owner email..." style="width:100%;padding:10px 12px 10px 36px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <!-- Status Filter -->
                <div style="min-width:180px;">
                    <select id="filter-business-status" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                        <option value="" <?= empty($currentSubPage) ? 'selected' : '' ?>>All Statuses</option>
                        <option value="active" <?= $currentSubPage === 'active' ? 'selected' : '' ?>>Active Only</option>
                        <option value="pending" <?= $currentSubPage === 'pending' ? 'selected' : '' ?>>Pending Only</option>
                        <option value="suspended" <?= $currentSubPage === 'suspended' ? 'selected' : '' ?>>Suspended Only</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Businesses Table Card -->
        <div class="card" style="padding:20px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <div class="table-responsive">
                <table class="data-table" id="table-admin-businesses">
                    <thead>
                        <tr>
                            <th>Business Name</th>
                            <th>Designated Owner</th>
                            <th>Onboarding</th>
                            <th>Invitation</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-admin-businesses">
                        <tr><td colspan="6" class="text-center" style="padding:32px;color:#94a3b8;">Loading registered businesses...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Container -->
            <div id="business-pagination"></div>
        </div>
    </section>
</div>

<!-- Modal 1: Add New Business -->
<div id="modal-add-business" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:520px;background:#fff;border-radius:12px;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;">
            <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin:0;">Register New Business</h3>
            <button type="button" class="btn-close-modal" style="background:none;border:none;cursor:pointer;color:#94a3b8;"><i data-lucide="x"></i></button>
        </div>
        <form id="form-add-business">
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Business Name <span style="color:#ef4444;">*</span></label>
                <input type="text" id="add-business-name" class="form-control" required placeholder="e.g. ABC Electronics" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Intended Owner Email <span style="color:#ef4444;">*</span></label>
                <input type="email" id="add-business-owner-email" class="form-control" required placeholder="e.g. owner@abcelectronics.com" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                <small style="color:#64748b;font-size:0.75rem;">Recorded for Phase 4 invitation and first-time owner onboarding.</small>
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
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btn-submit-add-business">Create Business</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: View Business Details -->
<div id="modal-view-business" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:640px;background:#fff;border-radius:12px;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;">
            <div>
                <h3 id="v-bus-name" style="font-size:1.25rem;font-weight:700;color:#1e293b;margin:0;">Business Details</h3>
                <span id="v-bus-status" style="margin-top:4px;display:inline-block;"></span>
            </div>
            <button type="button" class="btn-close-modal" style="background:none;border:none;cursor:pointer;color:#94a3b8;"><i data-lucide="x"></i></button>
        </div>

        <!-- 2-Column Info Grid -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;background:#f8fafc;padding:16px;border-radius:8px;margin-bottom:16px;font-size:0.85rem;">
            <div><span style="color:#64748b;">Registered Email:</span> <br><strong id="v-bus-email" style="color:#1e293b;"></strong></div>
            <div><span style="color:#64748b;">Phone:</span> <br><strong id="v-bus-phone" style="color:#1e293b;"></strong></div>
            <div><span style="color:#64748b;">Currency & Timezone:</span> <br><strong id="v-bus-currency" style="color:#1e293b;"></strong> (<span id="v-bus-timezone"></span>)</div>
            <div><span style="color:#64748b;">Registration Date:</span> <br><strong id="v-bus-created" style="color:#1e293b;"></strong></div>
            <div style="grid-column:1 / -1;"><span style="color:#64748b;">Address:</span> <br><strong id="v-bus-address" style="color:#1e293b;"></strong></div>
        </div>

        <!-- Owner Card -->
        <div style="background:#eef2ff;padding:12px 16px;border-radius:8px;margin-bottom:16px;">
            <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;color:#4338ca;margin-bottom:4px;">Designated Owner Info</div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <strong id="v-bus-owner-name" style="color:#1e293b;"></strong>
                    <div id="v-bus-owner-email" style="font-size:0.8rem;color:#64748b;"></div>
                </div>
            </div>
        </div>

        <!-- Operational Counts (Non-confidential) -->
        <div style="display:grid;grid-template-columns:repeat(4, 1fr);gap:8px;text-align:center;margin-bottom:16px;">
            <div style="background:#f1f5f9;padding:10px;border-radius:8px;">
                <div style="font-size:0.75rem;color:#64748b;">Products</div>
                <strong id="v-bus-count-prods" style="font-size:1.1rem;color:#1e293b;">0</strong>
            </div>
            <div style="background:#f1f5f9;padding:10px;border-radius:8px;">
                <div style="font-size:0.75rem;color:#64748b;">Customers</div>
                <strong id="v-bus-count-custs" style="font-size:1.1rem;color:#1e293b;">0</strong>
            </div>
            <div style="background:#f1f5f9;padding:10px;border-radius:8px;">
                <div style="font-size:0.75rem;color:#64748b;">Vendors</div>
                <strong id="v-bus-count-vends" style="font-size:1.1rem;color:#1e293b;">0</strong>
            </div>
            <div style="background:#f1f5f9;padding:10px;border-radius:8px;">
                <div style="font-size:0.75rem;color:#64748b;">Transactions</div>
                <strong id="v-bus-count-tx" style="font-size:1.1rem;color:#1e293b;">0</strong>
            </div>
        </div>

        <!-- Associated Members List -->
        <div style="margin-bottom:16px;">
            <div style="font-size:0.85rem;font-weight:600;color:#1e293b;margin-bottom:8px;">Associated Members</div>
            <div id="v-bus-members-list" style="max-height:120px;overflow-y:auto;"></div>
        </div>

        <!-- Invitations & Onboarding History (Phase 4) -->
        <div style="margin-bottom:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <div style="font-size:0.85rem;font-weight:600;color:#1e293b;">Invitations &amp; Onboarding</div>
                <button type="button" class="btn-sm btn-primary" id="v-btn-send-invitation" style="padding:4px 10px;font-size:0.75rem;">
                    <i data-lucide="send" style="width:12px;height:12px;"></i> Send Invite
                </button>
            </div>
            <div id="v-bus-invitations-list" style="max-height:140px;overflow-y:auto;"></div>
        </div>

        <div style="display:flex;justify-content:flex-end;">
            <button type="button" class="btn btn-secondary-outline btn-close-modal">Close</button>
        </div>
    </div>
</div>

<!-- Modal 3: Edit Business Details -->
<div id="modal-edit-business" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:500px;background:#fff;border-radius:12px;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;">
            <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin:0;">Edit Business Metadata</h3>
            <button type="button" class="btn-close-modal" style="background:none;border:none;cursor:pointer;color:#94a3b8;"><i data-lucide="x"></i></button>
        </div>
        <form id="form-edit-business">
            <input type="hidden" id="edit-bus-id">
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Business Name <span style="color:#ef4444;">*</span></label>
                <input type="text" id="edit-bus-name" class="form-control" required style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                <div class="form-group">
                    <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Phone</label>
                    <input type="text" id="edit-bus-phone" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <div class="form-group">
                    <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Currency</label>
                    <input type="text" id="edit-bus-currency" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Address</label>
                <input type="text" id="edit-bus-address" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <input type="hidden" id="edit-bus-timezone" value="UTC">
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 4: Status Change Confirmation (Suspend / Reactivate) -->
<div id="modal-status-business" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:440px;background:#fff;border-radius:12px;padding:24px;text-align:center;">
        <div style="margin:0 auto 16px;width:48px;height:48px;border-radius:50%;background:#fee2e2;color:#ef4444;display:flex;align-items:center;justify-content:center;">
            <i data-lucide="alert-triangle" style="width:24px;height:24px;"></i>
        </div>
        <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin:0 0 8px;">Confirm <span id="status-action-name">Status Action</span></h3>
        <p style="color:#64748b;font-size:0.85rem;margin:0 0 16px;">
            Are you sure you want to change the status of <strong id="status-bus-target-name" style="color:#1e293b;"></strong>?
        </p>
        <form id="form-status-business">
            <input type="hidden" id="status-bus-id">
            <input type="hidden" id="status-bus-action">
            <div id="status-reason-group" style="margin-bottom:16px;text-align:left;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Reason for Action (Optional)</label>
                <textarea id="status-bus-reason" class="form-control" rows="2" placeholder="e.g. Terms violation or requested hold" style="width:100%;padding:8px 12px;border:1px solid #cbd5e1;border-radius:8px;"></textarea>
            </div>
            <div style="display:flex;justify-content:center;gap:12px;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" class="btn btn-danger" id="btn-confirm-status">Confirm Action</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 5: Send / Resend Invitation (Phase 4) -->
<div id="modal-invite-business" class="modal-overlay hide" role="dialog" aria-modal="true">
    <div class="modal-box" style="max-width:480px;background:#fff;border-radius:12px;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;">
            <h3 style="font-size:1.15rem;font-weight:700;color:#1e293b;margin:0;"><span id="invite-modal-title">Send</span> Business Invitation</h3>
            <button type="button" class="btn-close-modal" style="background:none;border:none;cursor:pointer;color:#94a3b8;"><i data-lucide="x"></i></button>
        </div>
        <p style="color:#64748b;font-size:0.85rem;margin:0 0 16px;">
            An activation link valid for <strong>48 hours</strong> will be emailed to the business owner to set their private password and finish setup.
        </p>
        <form id="form-invite-business">
            <input type="hidden" id="invite-bus-id">
            <input type="hidden" id="invite-action-type" value="invite">
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Business Name</label>
                <input type="text" id="invite-bus-name" class="form-control" readonly style="background:#f8fafc;color:#64748b;cursor:not-allowed;width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div class="form-group" style="margin-bottom:14px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Owner Email Address <span style="color:#ef4444;">*</span></label>
                <input type="email" id="invite-bus-email" class="form-control" required style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div class="form-group" style="margin-bottom:16px;">
                <label style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">Owner Name (Optional)</label>
                <input type="text" id="invite-bus-owner-name" class="form-control" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;">
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btn-submit-invitation">Send Invitation Email</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
