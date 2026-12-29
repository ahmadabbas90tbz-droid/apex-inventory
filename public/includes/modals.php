<?php
/**
 * Global Authentication & Utility Modals
 * Apex Inventory Management System
 */
$csrfToken = $csrfToken ?? (function_exists('getCsrfToken') ? getCsrfToken() : '');
?>
<!-- Change Password Modal -->
<div id="modal-change-password" class="modal-overlay hide" role="dialog" aria-modal="true" aria-labelledby="cp-modal-title">
    <div class="modal-card">
        <div class="modal-header">
            <h3 id="cp-modal-title">Change Password</h3>
            <button type="button" class="btn-close-modal" aria-label="Close dialog"><i data-lucide="x"></i></button>
        </div>
        <form id="form-change-password">
            <input type="hidden" name="csrf_token" id="cp-csrf-token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label for="cp-current-password">Current Password</label>
                    <div class="input-wrapper password-wrapper">
                        <i data-lucide="lock" class="input-icon-left"></i>
                        <input type="password" id="cp-current-password" required placeholder="Enter current password" autocomplete="current-password">
                        <button type="button" class="toggle-password-btn" data-target="cp-current-password" aria-label="Show password" title="Show password" tabindex="0">
                            <i data-lucide="eye" class="eye-icon"></i>
                            <i data-lucide="eye-off" class="eye-off-icon" style="display: none;"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="cp-new-password">New Password</label>
                    <div class="input-wrapper password-wrapper">
                        <i data-lucide="key" class="input-icon-left"></i>
                        <input type="password" id="cp-new-password" required minlength="8" placeholder="At least 8 characters" autocomplete="new-password">
                        <button type="button" class="toggle-password-btn" data-target="cp-new-password" aria-label="Show password" title="Show password" tabindex="0">
                            <i data-lucide="eye" class="eye-icon"></i>
                            <i data-lucide="eye-off" class="eye-off-icon" style="display: none;"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="cp-confirm-password">Confirm New Password</label>
                    <div class="input-wrapper password-wrapper">
                        <i data-lucide="check-circle" class="input-icon-left"></i>
                        <input type="password" id="cp-confirm-password" required minlength="8" placeholder="Re-enter new password" autocomplete="new-password">
                        <button type="button" class="toggle-password-btn" data-target="cp-confirm-password" aria-label="Show password" title="Show password" tabindex="0">
                            <i data-lucide="eye" class="eye-icon"></i>
                            <i data-lucide="eye-off" class="eye-off-icon" style="display: none;"></i>
                        </button>
                    </div>
                </div>
                <div id="cp-error" class="error-alert hide"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" id="btn-submit-change-password" class="btn btn-primary">Update Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Forgot Password Modal -->
<div id="modal-forgot-password" class="modal-overlay hide">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Reset Password</h3>
            <button type="button" class="btn-close-modal"><i data-lucide="x"></i></button>
        </div>
        <form id="form-forgot-password">
            <div class="modal-body">
                <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 1rem;">
                    Enter your account email to receive instructions to reset your password.
                </p>
                <div class="form-group">
                    <label for="fp-email">Account Email</label>
                    <input type="email" id="fp-email" required placeholder="admin@example.com" value="<?= htmlspecialchars($userEmail ?? 'admin@example.com') ?>">
                </div>
                <div id="fp-message" class="error-alert hide"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Send Reset Link</button>
            </div>
        </form>
    </div>
</div>
