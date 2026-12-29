<?php
/**
 * Mandatory Password Change Interface (Phase 6)
 * Apex Inventory Management System
 */

define('APEX_MANDATORY_PASSWORD_CHANGE_PAGE', true);

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/security.php';

sendSecurityHeaders();
initSecureSession();

if (!isUserAuthenticated()) {
    header("Location: index.php");
    exit;
}

if (!isTemporaryRecoverySession()) {
    header("Location: dashboard.php");
    exit;
}

$user = getAuthenticatedUser();
$csrfToken = getCsrfToken();
$alreadyVerified = !empty($_SESSION['admin_recovery_auth_token']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <title>Change Your Temporary Password - Apex Inventory</title>
    <!-- Stylesheets -->
    <link rel="stylesheet" href="css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: 'Outfit', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            box-sizing: border-box;
        }
        .recovery-card {
            width: 100%;
            max-width: 500px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .recovery-header {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            padding: 32px 28px;
            text-align: center;
            color: #ffffff;
        }
        .brand-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 56px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            margin-bottom: 12px;
            backdrop-filter: blur(4px);
        }
        .brand-logo-wrap img {
            width: 32px;
            height: 32px;
            object-fit: contain;
        }
        .recovery-header h1 {
            font-size: 22px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .recovery-header p {
            margin: 8px 0 0;
            font-size: 13px;
            opacity: 0.9;
            line-height: 1.5;
        }
        .recovery-body {
            padding: 32px 28px;
        }
        .step-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 20px;
            background: #eff6ff;
            color: #2563eb;
            margin-bottom: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-control-wrapper {
            position: relative;
        }
        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            color: #0f172a;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }
        .toggle-pwd {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0;
            display: flex;
        }
        .toggle-pwd:hover {
            color: #4f46e5;
        }
        .btn-submit {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.1s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.3);
        }
        .btn-submit:hover:not(:disabled) {
            opacity: 0.95;
            transform: translateY(-1px);
        }
        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .btn-cancel {
            width: 100%;
            padding: 11px;
            background: transparent;
            color: #64748b;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 12px;
            transition: background 0.2s, color 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-cancel:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .alert-box {
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.4;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .alert-info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }
        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .otp-inputs {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: 16px 0;
        }
        .otp-digit {
            width: 48px;
            height: 54px;
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            color: #1e293b;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .otp-digit:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
        }
        .req-list {
            list-style: none;
            padding: 0;
            margin: 8px 0 16px;
            font-size: 12px;
            color: #64748b;
        }
        .req-list li {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 4px;
        }
        .req-list li.valid {
            color: #16a34a;
        }
        .req-list li.invalid {
            color: #94a3b8;
        }
        .resend-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 14px;
            font-size: 13px;
        }
        .resend-btn {
            background: none;
            border: none;
            color: #4f46e5;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }
        .resend-btn:disabled {
            color: #94a3b8;
            cursor: not-allowed;
        }
        .hide {
            display: none !important;
        }
    </style>
</head>
<body>

<div class="recovery-card">
    <div class="recovery-header">
        <div class="brand-logo-wrap">
            <img src="images/logo.png" alt="Apex Logo">
        </div>
        <h1>Change Your Temporary Password</h1>
        <p>For your security, you must create a new permanent password before accessing your business account.</p>
    </div>

    <div class="recovery-body">
        <div id="status-message" class="alert-box hide"></div>

        <!-- STEP 1: Independent Owner Verification -->
        <div id="step-otp-container" class="<?= $alreadyVerified ? 'hide' : '' ?>">
            <div class="step-badge">
                <i data-lucide="shield-check" style="width:14px;height:14px;"></i>
                Step 1 of 2: Confirm Account Ownership
            </div>

            <div class="alert-box alert-info">
                <i data-lucide="mail" style="width:18px;height:18px;flex-shrink:0;margin-top:2px;"></i>
                <div>
                    A 6-digit verification code has been dispatched to your registered email: <strong><?= htmlspecialchars($user['email']) ?></strong>.
                    Enter it below to confirm that you own this account.
                </div>
            </div>

            <form id="form-verify-otp">
                <div class="form-group" style="text-align: center;">
                    <label>Enter 6-Digit Verification Code</label>
                    <div class="otp-inputs">
                        <input type="text" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric" autofocus>
                        <input type="text" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-digit" pattern="[0-9]" inputmode="numeric">
                    </div>
                </div>

                <button type="submit" id="btn-verify-otp" class="btn-submit">
                    <i data-lucide="check" style="width:18px;height:18px;"></i>
                    Verify Code & Continue
                </button>
            </form>

            <div class="resend-row">
                <span style="color:#64748b;">Didn't receive the code?</span>
                <button type="button" id="btn-resend-otp" class="resend-btn">Resend Code</button>
            </div>
        </div>

        <!-- STEP 2: Create Permanent Password -->
        <div id="step-password-container" class="<?= $alreadyVerified ? '' : 'hide' ?>">
            <div class="step-badge">
                <i data-lucide="key-round" style="width:14px;height:14px;"></i>
                Step 2 of 2: Create Permanent Password
            </div>

            <p style="font-size:13px;color:#64748b;margin:0 0 16px;">
                Choose a strong private password. The Super Admin will not be able to view or access this password.
            </p>

            <form id="form-new-password">
                <div class="form-group">
                    <label for="new-password">New Permanent Password</label>
                    <div class="form-control-wrapper">
                        <input type="password" id="new-password" class="form-control" placeholder="••••••••••••" required autocomplete="new-password">
                        <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('new-password', this)">
                            <i data-lucide="eye" style="width:16px;height:16px;"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm-password">Confirm Permanent Password</label>
                    <div class="form-control-wrapper">
                        <input type="password" id="confirm-password" class="form-control" placeholder="••••••••••••" required autocomplete="new-password">
                        <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('confirm-password', this)">
                            <i data-lucide="eye" style="width:16px;height:16px;"></i>
                        </button>
                    </div>
                </div>

                <ul class="req-list">
                    <li id="req-len" class="invalid">
                        <i data-lucide="circle" style="width:14px;height:14px;"></i>
                        At least 12 characters long
                    </li>
                    <li id="req-match" class="invalid">
                        <i data-lucide="circle" style="width:14px;height:14px;"></i>
                        Passwords match
                    </li>
                </ul>

                <button type="submit" id="btn-save-password" class="btn-submit">
                    <i data-lucide="lock" style="width:18px;height:18px;"></i>
                    Save New Password
                </button>
            </form>
        </div>

        <!-- Cancel Recovery Option -->
        <button type="button" id="btn-cancel-recovery" class="btn-cancel">
            <i data-lucide="log-out" style="width:16px;height:16px;"></i>
            Cancel Recovery & Sign Out
        </button>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const statusMsg = document.getElementById('status-message');

    function showStatus(text, type = 'info') {
        statusMsg.className = `alert-box alert-${type}`;
        let iconName = 'info';
        if (type === 'danger') iconName = 'alert-triangle';
        if (type === 'success') iconName = 'check-circle';
        statusMsg.innerHTML = `<i data-lucide="${iconName}" style="width:18px;height:18px;flex-shrink:0;margin-top:2px;"></i><div>${text}</div>`;
        statusMsg.classList.remove('hide');
        if (window.lucide) lucide.createIcons();
    }

    function hideStatus() {
        statusMsg.classList.add('hide');
    }

    // OTP Input auto-advancing
    const otpDigits = document.querySelectorAll('.otp-digit');
    otpDigits.forEach((digit, idx) => {
        digit.addEventListener('input', (e) => {
            const val = e.target.value.replace(/[^0-9]/g, '');
            e.target.value = val;
            if (val && idx < otpDigits.length - 1) {
                otpDigits[idx + 1].focus();
            }
        });

        digit.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !e.target.value && idx > 0) {
                otpDigits[idx - 1].focus();
            }
        });

        digit.addEventListener('paste', (e) => {
            e.preventDefault();
            const pasteData = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
            if (pasteData) {
                for (let i = 0; i < otpDigits.length; i++) {
                    otpDigits[i].value = pasteData[i] || '';
                }
                const focusIdx = Math.min(pasteData.length, otpDigits.length - 1);
                otpDigits[focusIdx].focus();
            }
        });
    });

    function getFullOtp() {
        return Array.from(otpDigits).map(d => d.value).join('');
    }

    // Verify OTP Form
    const formOtp = document.getElementById('form-verify-otp');
    if (formOtp) {
        formOtp.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideStatus();
            const otp = getFullOtp();
            if (otp.length !== 6) {
                showStatus('Please enter the full 6-digit verification code.', 'danger');
                return;
            }

            const btn = document.getElementById('btn-verify-otp');
            btn.disabled = true;
            btn.innerHTML = 'Verifying...';

            try {
                const resp = await fetch('api/admin-recovery/verify-otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ otp })
                });
                const res = await resp.json();

                if (res.success) {
                    showStatus('Identity verified successfully! Please create your new permanent password.', 'success');
                    document.getElementById('step-otp-container').classList.add('hide');
                    document.getElementById('step-password-container').classList.remove('hide');
                    document.getElementById('new-password').focus();
                } else {
                    let errMsg = res.message || 'Invalid verification code.';
                    if (res.attempts_remaining !== undefined) {
                        errMsg += ` (${res.attempts_remaining} attempt(s) remaining)`;
                    }
                    showStatus(errMsg, 'danger');
                }
            } catch (err) {
                showStatus('Network communication error. Please try again.', 'danger');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-lucide="check" style="width:18px;height:18px;"></i> Verify Code & Continue';
                if (window.lucide) lucide.createIcons();
            }
        });
    }

    // Resend OTP with 60s cooldown
    const btnResend = document.getElementById('btn-resend-otp');
    if (btnResend) {
        btnResend.addEventListener('click', async () => {
            hideStatus();
            btnResend.disabled = true;

            try {
                const resp = await fetch('api/admin-recovery/resend-otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
                const res = await resp.json();

                if (res.success) {
                    showStatus('A fresh verification code has been dispatched to your email.', 'success');
                    startCooldown(res.cooldown_seconds || 60);
                } else {
                    showStatus(res.message || 'Failed to resend verification code.', 'danger');
                    startCooldown(res.remaining || 60);
                }
            } catch (e) {
                showStatus('Network error while resending verification code.', 'danger');
                btnResend.disabled = false;
            }
        });
    }

    function startCooldown(seconds) {
        let remaining = seconds;
        btnResend.disabled = true;
        btnResend.textContent = `Resend in ${remaining}s`;

        const interval = setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                clearInterval(interval);
                btnResend.disabled = false;
                btnResend.textContent = 'Resend Code';
            } else {
                btnResend.textContent = `Resend in ${remaining}s`;
            }
        }, 1000);
    }

    // Password requirements validation
    const pwdInput = document.getElementById('new-password');
    const pwdConfirm = document.getElementById('confirm-password');

    function checkPasswordRequirements() {
        const p1 = pwdInput.value;
        const p2 = pwdConfirm.value;

        const reqLen = document.getElementById('req-len');
        const reqMatch = document.getElementById('req-match');

        if (p1.length >= 12) {
            reqLen.className = 'valid';
            reqLen.querySelector('i').setAttribute('data-lucide', 'check-circle');
        } else {
            reqLen.className = 'invalid';
            reqLen.querySelector('i').setAttribute('data-lucide', 'circle');
        }

        if (p2.length > 0 && p1 === p2) {
            reqMatch.className = 'valid';
            reqMatch.querySelector('i').setAttribute('data-lucide', 'check-circle');
        } else {
            reqMatch.className = 'invalid';
            reqMatch.querySelector('i').setAttribute('data-lucide', 'circle');
        }

        if (window.lucide) lucide.createIcons();
    }

    if (pwdInput && pwdConfirm) {
        pwdInput.addEventListener('input', checkPasswordRequirements);
        pwdConfirm.addEventListener('input', checkPasswordRequirements);
    }

    // Save New Permanent Password Form
    const formPwd = document.getElementById('form-new-password');
    if (formPwd) {
        formPwd.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideStatus();

            const p1 = pwdInput.value;
            const p2 = pwdConfirm.value;

            if (p1.length < 12) {
                showStatus('Password must be at least 12 characters long.', 'danger');
                return;
            }

            if (p1 !== p2) {
                showStatus('Passwords do not match.', 'danger');
                return;
            }

            const btn = document.getElementById('btn-save-password');
            btn.disabled = true;
            btn.innerHTML = 'Saving Password...';

            try {
                const resp = await fetch('api/admin-recovery/complete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        new_password: p1,
                        confirm_password: p2
                    })
                });
                const res = await resp.json();

                if (res.success) {
                    showStatus('Permanent password saved successfully! Redirecting to login...', 'success');
                    setTimeout(() => {
                        window.location.href = res.redirect || 'index.php?recovery=success';
                    }, 1200);
                } else {
                    showStatus(res.message || 'Failed to save password.', 'danger');
                    btn.disabled = false;
                    btn.innerHTML = '<i data-lucide="lock" style="width:18px;height:18px;"></i> Save New Password';
                    if (window.lucide) lucide.createIcons();
                }
            } catch (err) {
                showStatus('Network error while saving password.', 'danger');
                btn.disabled = false;
                btn.innerHTML = '<i data-lucide="lock" style="width:18px;height:18px;"></i> Save New Password';
                if (window.lucide) lucide.createIcons();
            }
        });
    }

    // Cancel Recovery Button
    const btnCancel = document.getElementById('btn-cancel-recovery');
    if (btnCancel) {
        btnCancel.addEventListener('click', async () => {
            if (confirm('Are you sure you want to cancel account recovery? You will be signed out.')) {
                try {
                    await fetch('api/admin-recovery/cancel', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                } catch (e) {}
                window.location.href = 'index.php';
            }
        });
    }

    function togglePasswordVisibility(inputId, btn) {
        const inp = document.getElementById(inputId);
        if (!inp) return;
        const isPassword = inp.type === 'password';
        inp.type = isPassword ? 'text' : 'password';
        btn.innerHTML = isPassword ? '<i data-lucide="eye-off" style="width:16px;height:16px;"></i>' : '<i data-lucide="eye" style="width:16px;height:16px;"></i>';
        if (window.lucide) lucide.createIcons();
    }

    if (window.lucide) lucide.createIcons();
</script>
</body>
</html>
