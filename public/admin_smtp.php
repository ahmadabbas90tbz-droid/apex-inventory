<?php
/**
 * Super Admin — Email / SMTP Settings Management
 * Apex Inventory Management System
 */

require_once __DIR__ . '/includes/admin_auth_check.php';

$pageTitle = 'Email / SMTP Settings - Apex Inventory';
$pageHeading = 'Email / SMTP Settings';
$currentPage = 'admin_smtp';
$currentSubPage = '';
$headerBadge = '<div class="badge badge-primary">Super Admin Portal</div>';
$extraHead = '<meta name="csrf-token" content="' . $csrfToken . '">';
$pageScripts = ['js/admin_smtp.js?v=' . time()];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/admin_sidebar.php';
require_once __DIR__ . '/includes/admin_header.php';
?>

<!-- Page Container -->
<div class="page-container" id="admin-smtp-container">
    <section class="app-page">
        <!-- Top Breadcrumb & Header Banner -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
            <div>
                <div style="font-size:0.82rem;color:#64748b;margin-bottom:4px;">
                    <a href="admin_dashboard.php" style="color:#64748b;text-decoration:none;">Dashboard</a> &rsaquo; 
                    <span>Settings</span> &rsaquo; 
                    <span style="color:#1e293b;font-weight:600;">Email / SMTP Settings</span>
                </div>
                <h2 style="font-size:1.4rem;font-weight:700;color:#1e293b;margin:0;">Email / SMTP Settings</h2>
                <p style="color:#64748b;font-size:0.88rem;margin:4px 0 0;">Manage platform-level email delivery for invitations, OTPs, password recovery, and security alerts.</p>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <button type="button" class="btn btn-secondary-outline" id="btn-refresh-smtp" title="Refresh Settings">
                    <i data-lucide="rotate-cw"></i> Refresh
                </button>
            </div>
        </div>

        <!-- 4-Card Status Overview Panel -->
        <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); margin-bottom: 24px;">
            <!-- 1. Service Status -->
            <div class="stat-card" style="display:flex;align-items:center;justify-content:space-between;padding:18px 20px;">
                <div>
                    <span class="stat-label">Email Service</span>
                    <h3 id="status-smtp-enabled-text" style="font-size:1.15rem;margin:4px 0 0;color:#15803d;">Enabled</h3>
                    <small id="status-smtp-enabled-sub" style="color:#64748b;font-size:0.75rem;">Platform emails active</small>
                </div>
                <div>
                    <button type="button" id="btn-toggle-smtp" class="btn btn-sm" style="background:#e0e7ff;color:#4338ca;border:none;border-radius:20px;padding:6px 14px;font-weight:600;font-size:0.75rem;cursor:pointer;">
                        Toggle State
                    </button>
                </div>
            </div>

            <!-- 2. Configuration Status -->
            <div class="stat-card" style="padding:18px 20px;">
                <span class="stat-label">Configuration</span>
                <h3 id="status-config-text" style="font-size:1.15rem;margin:4px 0 0;color:#1e293b;">Checking...</h3>
                <small id="status-config-sub" style="color:#64748b;font-size:0.75rem;">Host, Port &amp; Credentials</small>
            </div>

            <!-- 3. Connection Test Result -->
            <div class="stat-card" style="padding:18px 20px;">
                <span class="stat-label">Last Connection Test</span>
                <h3 id="status-last-test-text" style="font-size:1.15rem;margin:4px 0 0;color:#64748b;">Never Tested</h3>
                <small id="status-last-test-date" style="color:#64748b;font-size:0.75rem;">No test recorded</small>
            </div>

            <!-- 4. Last Updated -->
            <div class="stat-card" style="padding:18px 20px;">
                <span class="stat-label">Last Updated</span>
                <h3 id="status-last-updated-date" style="font-size:0.95rem;margin:6px 0 0;color:#1e293b;">—</h3>
                <small id="status-last-updated-by" style="color:#64748b;font-size:0.75rem;">By Administrator</small>
            </div>
        </div>

        <!-- Main Form Grid: Settings on Left, Test Actions on Right -->
        <div style="display:grid;grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));gap:24px;">
            
            <!-- Left Column: Primary SMTP Configuration Form -->
            <div class="card" style="padding:24px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                
                <!-- Provider Presets -->
                <div style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;">
                    <label style="display:block;font-size:0.85rem;font-weight:600;color:#334155;margin-bottom:8px;">
                        Quick Provider Presets
                    </label>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-sm btn-secondary-outline btn-preset" data-preset="gmail">
                            <i data-lucide="mail"></i> Gmail SMTP
                        </button>
                        <button type="button" class="btn btn-sm btn-secondary-outline btn-preset" data-preset="m365">
                            <i data-lucide="cloud"></i> Microsoft 365
                        </button>
                        <button type="button" class="btn btn-sm btn-secondary-outline btn-preset" data-preset="custom">
                            <i data-lucide="sliders"></i> Custom SMTP
                        </button>
                    </div>
                    <p style="margin:8px 0 0;font-size:0.78rem;color:#64748b;">
                        <em>Note: Google &amp; Microsoft require generating an <strong>App Password</strong> rather than using regular account login passwords.</em>
                    </p>
                </div>

                <form id="smtp-settings-form">
                    <!-- Enable/Disable Master Checkbox -->
                    <div style="margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;background:#f8fafc;padding:12px 14px;border-radius:8px;border:1px solid #e2e8f0;">
                        <div>
                            <strong style="font-size:0.88rem;color:#1e293b;display:block;">Enable Email Delivery</strong>
                            <span style="font-size:0.78rem;color:#64748b;">Allow system to dispatch invitations, OTPs, and alerts</span>
                        </div>
                        <label class="switch" style="position:relative;display:inline-block;width:44px;height:24px;margin:0;">
                            <input type="checkbox" id="smtp-enabled" checked style="opacity:0;width:0;height:0;">
                            <span class="slider" style="position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background-color:#cbd5e1;transition:.3s;border-radius:24px;"></span>
                        </label>
                    </div>

                    <!-- Row 1: Host and Port -->
                    <div style="display:grid;grid-template-columns: 2fr 1fr;gap:12px;margin-bottom:16px;">
                        <div>
                            <label for="smtp-host" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                                SMTP Host <span style="color:#ef4444;">*</span>
                            </label>
                            <input type="text" id="smtp-host" class="form-control" placeholder="smtp.gmail.com" required style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                        </div>
                        <div>
                            <label for="smtp-port" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                                Port <span style="color:#ef4444;">*</span>
                            </label>
                            <input type="number" id="smtp-port" class="form-control" placeholder="587" min="1" max="65535" required style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                        </div>
                    </div>

                    <!-- Row 2: Encryption and Username -->
                    <div style="display:grid;grid-template-columns: 1fr 1fr;gap:12px;margin-bottom:16px;">
                        <div>
                            <label for="smtp-encryption" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                                Encryption Type <span style="color:#ef4444;">*</span>
                            </label>
                            <select id="smtp-encryption" class="form-control" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;background:#fff;">
                                <option value="tls">STARTTLS (Port 587 recommended)</option>
                                <option value="ssl">SSL / TLS (Port 465)</option>
                                <option value="none">None (Plaintext - Insecure)</option>
                            </select>
                        </div>
                        <div>
                            <label for="smtp-username" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                                SMTP Username
                            </label>
                            <input type="text" id="smtp-username" class="form-control" placeholder="admin@example.com" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                        </div>
                    </div>

                    <!-- Row 3: Secure Password -->
                    <div style="margin-bottom:16px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <label for="smtp-password" style="font-size:0.82rem;font-weight:600;color:#475569;margin:0;">
                                SMTP Password
                            </label>
                            <span id="smtp-pass-indicator" style="font-size:0.75rem;font-weight:600;color:#64748b;">
                                Checking...
                            </span>
                        </div>
                        <div style="position:relative;display:flex;align-items:center;">
                            <input type="password" id="smtp-password" class="form-control" placeholder="Enter new password to change" autocomplete="new-password" style="width:100%;padding:9px 40px 9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                            <button type="button" id="btn-toggle-password" style="position:absolute;right:8px;background:none;border:none;cursor:pointer;color:#64748b;padding:4px;display:flex;align-items:center;" title="Show Password">
                                <svg id="icon-eye-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg id="icon-eye-hide" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                            </button>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:4px;">
                            <small style="color:#64748b;font-size:0.75rem;">Leave empty to keep current password. Passwords are encrypted at rest with AES-256-GCM.</small>
                            <button type="button" id="btn-clear-password" style="background:none;border:none;color:#ef4444;font-size:0.75rem;cursor:pointer;padding:0;text-decoration:underline;">
                                Clear Saved Password
                            </button>
                        </div>
                    </div>

                    <!-- Row 4: Sender Info -->
                    <div style="display:grid;grid-template-columns: 1fr 1fr;gap:12px;margin-bottom:16px;">
                        <div>
                            <label for="smtp-sender-email" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                                Sender Email Address <span style="color:#ef4444;">*</span>
                            </label>
                            <input type="email" id="smtp-sender-email" class="form-control" placeholder="noreply@apexinventory.com" required style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                        </div>
                        <div>
                            <label for="smtp-sender-name" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                                Sender Display Name <span style="color:#ef4444;">*</span>
                            </label>
                            <input type="text" id="smtp-sender-name" class="form-control" placeholder="Apex Inventory" required style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                        </div>
                    </div>

                    <!-- Row 5: Reply-To -->
                    <div style="margin-bottom:20px;">
                        <label for="smtp-reply-to" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                            Reply-To Email Address (Optional)
                        </label>
                        <input type="email" id="smtp-reply-to" class="form-control" placeholder="support@apexinventory.com" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                    </div>

                    <!-- Form Action Buttons -->
                    <div style="display:flex;gap:10px;justify-content:flex-end;align-items:center;">
                        <button type="button" class="btn btn-secondary-outline" id="btn-test-connection">
                            <i data-lucide="activity"></i> Test Connection
                        </button>
                        <button type="submit" class="btn btn-primary" id="btn-save-smtp">
                            <i data-lucide="save"></i> Save SMTP Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right Column: Live Testing & Diagnostic Card -->
            <div style="display:flex;flex-direction:column;gap:24px;">
                
                <!-- Send Test Email Card -->
                <div class="card" style="padding:24px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">
                        <div style="background:#e0e7ff;color:#4338ca;padding:8px;border-radius:8px;display:flex;align-items:center;">
                            <i data-lucide="send"></i>
                        </div>
                        <div>
                            <h3 style="font-size:1.05rem;font-weight:600;color:#1e293b;margin:0;">Send Test Email</h3>
                            <small style="color:#64748b;">Verify actual message submission through configured SMTP</small>
                        </div>
                    </div>

                    <form id="form-send-test-email">
                        <div class="form-group" style="margin-bottom:14px;">
                            <label for="test-recipient-email" style="display:block;font-size:0.82rem;font-weight:600;color:#475569;margin-bottom:4px;">
                                Recipient Email Address <span style="color:#ef4444;">*</span>
                            </label>
                            <input type="email" id="test-recipient-email" class="form-control" placeholder="your-email@example.com" required style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:0.88rem;">
                        </div>
                        <div style="background:#f8fafc;padding:12px;border-radius:8px;border:1px solid #e2e8f0;font-size:0.78rem;color:#475569;margin-bottom:16px;">
                            <i data-lucide="info" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"></i>
                            <strong>Note:</strong> A successful test indicates that the SMTP server accepted the message. Final inbox arrival depends on the recipient's mail provider filters and SPF/DKIM policies.
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" id="btn-submit-test-email" style="width:100%;">
                            <i data-lucide="mail"></i> Send Test Message
                        </button>
                    </form>
                </div>

                <!-- Diagnostic & Security Information Card -->
                <div class="card" style="padding:20px;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                    <h4 style="font-size:0.9rem;font-weight:700;color:#1e293b;margin:0 0 12px;">Security &amp; Encryption Standards</h4>
                    <ul style="margin:0;padding-left:18px;font-size:0.8rem;color:#64748b;line-height:1.6;">
                        <li>Credentials stored with <strong>AES-256-GCM</strong> authenticated encryption.</li>
                        <li>Encryption keys protected in server-side configuration; never exposed to browsers.</li>
                        <li>TLS certificate verification enforced on all outbound mail connections.</li>
                        <li>Administrative audit logging tracks configuration changes without logging secrets.</li>
                        <li>Platform-level SMTP: All business invitations, OTPs, and recovery notifications use these settings.</li>
                    </ul>
                </div>

            </div>

        </div>

    </section>
</div>

<!-- Switch Styling for Toggle -->
<style>
.switch input:checked + .slider {
    background-color: #4f46e5 !important;
}
.switch input:focus + .slider {
    box-shadow: 0 0 1px #4f46e5;
}
.switch input:checked + .slider:before {
    transform: translateX(20px);
}
.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
}
</style>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
