<?php
/**
 * Forgot Password & Email OTP Recovery Interface
 * Apex Inventory Management System — Phase 5
 */

require_once dirname(__DIR__) . '/config/security.php';
sendSecurityHeaders();
initSecureSession();

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Apex Inventory</title>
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
            max-width: 480px;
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
        .btn-back-login {
            display: block;
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            transition: color 0.2s;
        }
        .btn-back-login:hover {
            color: #4f46e5;
        }
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.5;
        }
        .alert-info {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .alert-warning {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
        }
        /* OTP Input Styling */
        .otp-boxes {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin: 20px 0;
        }
        .otp-digit {
            width: 100%;
            height: 52px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            color: #4f46e5;
            outline: none;
            transition: all 0.2s;
        }
        .otp-digit:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }
        .timer-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            color: #64748b;
            margin-bottom: 20px;
        }
        .btn-resend {
            background: none;
            border: none;
            color: #4f46e5;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            padding: 0;
            text-decoration: underline;
        }
        .btn-resend:disabled {
            color: #94a3b8;
            cursor: not-allowed;
            text-decoration: none;
        }
        /* Password Guidelines */
        .pwd-rules {
            font-size: 12px;
            color: #64748b;
            margin-top: 10px;
            line-height: 1.6;
        }
        .pwd-rule-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .pwd-rule-item.valid {
            color: #16a34a;
        }
        .success-icon-wrap {
            width: 72px;
            height: 72px;
            background: #ecfdf5;
            color: #10b981;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .hide {
            display: none !important;
        }
    </style>
</head>
<body>

<div class="recovery-card" id="recovery-card">

    <!-- STEP 1: REQUEST OTP (EMAIL FORM) -->
    <div id="step-request-otp">
        <div class="recovery-header">
            <div class="brand-logo-wrap">
                <img src="images/logo.png" alt="Apex Logo">
            </div>
            <h1>Forgot Password</h1>
            <p>Enter your registered email address and we'll send you a verification code to reset your password.</p>
        </div>
        <div class="recovery-body">
            <div id="request-alert" class="alert hide"></div>
            <form id="form-request-otp">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div class="form-group">
                    <label for="req-email">Registered Email Address</label>
                    <div class="form-control-wrapper">
                        <input type="email" id="req-email" name="email" class="form-control" placeholder="name@company.com" required autocomplete="email">
                    </div>
                </div>
                <button type="submit" id="btn-request-otp" class="btn-submit">
                    <span>Send Verification Code</span>
                    <i data-lucide="arrow-right"></i>
                </button>
            </form>
            <a href="index.php" class="btn-back-login">
                <i data-lucide="arrow-left" style="width:14px; height:14px; vertical-align:middle; margin-right:4px;"></i>
                Back to Login
            </a>
        </div>
    </div>

    <!-- STEP 2: VERIFY 6-DIGIT OTP -->
    <div id="step-verify-otp" class="hide">
        <div class="recovery-header">
            <div class="brand-logo-wrap">
                <img src="images/logo.png" alt="Apex Logo">
            </div>
            <h1>Verify Your Email</h1>
            <p>Enter the six-digit verification code sent to <strong id="display-user-email">your email</strong>.</p>
        </div>
        <div class="recovery-body">
            <div id="verify-alert" class="alert alert-info">
                <i data-lucide="info" style="width:16px; height:16px; flex-shrink:0; margin-top:2px;"></i>
                <div>If an eligible account exists for this email, a verification code will be sent.</div>
            </div>
            <form id="form-verify-otp">
                <input type="hidden" id="challenge-id" value="">
                <label style="font-size: 13px; font-weight: 600; color: #334155;">6-Digit Verification Code</label>
                <div class="otp-boxes">
                    <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" data-index="0">
                    <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" pattern="[0-9]*" data-index="1">
                    <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" pattern="[0-9]*" data-index="2">
                    <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" pattern="[0-9]*" data-index="3">
                    <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" pattern="[0-9]*" data-index="4">
                    <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" pattern="[0-9]*" data-index="5">
                </div>

                <div class="timer-row">
                    <div>Expires in: <strong id="otp-timer">05:00</strong></div>
                    <div>
                        <button type="button" id="btn-resend-otp" class="btn-resend" disabled>Resend Code</button>
                        <span id="resend-countdown" style="font-size:12px; color:#94a3b8;">(60s)</span>
                    </div>
                </div>

                <button type="submit" id="btn-submit-verify" class="btn-submit">
                    <span>Verify Code</span>
                    <i data-lucide="check"></i>
                </button>
            </form>
            <a href="index.php" class="btn-back-login">
                <i data-lucide="arrow-left" style="width:14px; height:14px; vertical-align:middle; margin-right:4px;"></i>
                Back to Login
            </a>
        </div>
    </div>

    <!-- STEP 3: CREATE NEW PASSWORD -->
    <div id="step-create-password" class="hide">
        <div class="recovery-header">
            <div class="brand-logo-wrap">
                <img src="images/logo.png" alt="Apex Logo">
            </div>
            <h1>Create New Password</h1>
            <p>Your identity has been verified. Choose a strong new password for your account.</p>
        </div>
        <div class="recovery-body">
            <div id="reset-alert" class="alert hide"></div>
            <form id="form-create-password">
                <input type="hidden" id="reset-token" value="">
                <div class="form-group">
                    <label for="new-password">New Password</label>
                    <div class="form-control-wrapper">
                        <input type="password" id="new-password" name="new_password" class="form-control" placeholder="Minimum 12 characters" required autocomplete="new-password">
                        <button type="button" class="toggle-pwd" data-target="new-password" aria-label="Toggle password visibility">
                            <i data-lucide="eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm-password">Confirm New Password</label>
                    <div class="form-control-wrapper">
                        <input type="password" id="confirm-password" name="confirm_password" class="form-control" placeholder="Re-type your new password" required autocomplete="new-password">
                        <button type="button" class="toggle-pwd" data-target="confirm-password" aria-label="Toggle password visibility">
                            <i data-lucide="eye"></i>
                        </button>
                    </div>
                </div>

                <div class="pwd-rules">
                    <div class="pwd-rule-item" id="rule-len">
                        <i data-lucide="circle" style="width:12px; height:12px;"></i>
                        <span>At least 12 characters</span>
                    </div>
                    <div class="pwd-rule-item" id="rule-match">
                        <i data-lucide="circle" style="width:12px; height:12px;"></i>
                        <span>Passwords match</span>
                    </div>
                </div>

                <button type="submit" id="btn-submit-reset" class="btn-submit" style="margin-top:20px;">
                    <span>Update Password</span>
                    <i data-lucide="shield-check"></i>
                </button>
            </form>
            <a href="index.php" class="btn-back-login">
                <i data-lucide="arrow-left" style="width:14px; height:14px; vertical-align:middle; margin-right:4px;"></i>
                Back to Login
            </a>
        </div>
    </div>

    <!-- STEP 4: PASSWORD RESET SUCCESS -->
    <div id="step-reset-success" class="hide">
        <div class="recovery-header">
            <div class="brand-logo-wrap">
                <img src="images/logo.png" alt="Apex Logo">
            </div>
            <h1>Password Updated Successfully</h1>
            <p>Your account security has been restored.</p>
        </div>
        <div class="recovery-body" style="text-align:center;">
            <div class="success-icon-wrap">
                <i data-lucide="check" style="width:36px; height:36px;"></i>
            </div>
            <h3 style="font-size:18px; color:#0f172a; margin:0 0 10px;">All Done!</h3>
            <p style="font-size:14px; color:#64748b; line-height:1.5; margin:0 0 24px;">
                Your password has been reset successfully. All previous active sessions have been signed out. You can now sign in with your new password.
            </p>
            <a href="index.php?reset=success" class="btn-submit" style="text-decoration:none;">
                <span>Back to Login</span>
                <i data-lucide="log-in"></i>
            </a>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) lucide.createIcons();

    const csrfToken = '<?= htmlspecialchars($csrfToken) ?>';
    let userEmail = '';
    let currentChallengeId = '';
    let currentResetToken = '';
    let expiryTimerInterval = null;
    let resendTimerInterval = null;

    // Elements
    const stepRequest = document.getElementById('step-request-otp');
    const stepVerify = document.getElementById('step-verify-otp');
    const stepPassword = document.getElementById('step-create-password');
    const stepSuccess = document.getElementById('step-reset-success');

    const formRequest = document.getElementById('form-request-otp');
    const formVerify = document.getElementById('form-verify-otp');
    const formPassword = document.getElementById('form-create-password');

    const requestAlert = document.getElementById('request-alert');
    const verifyAlert = document.getElementById('verify-alert');
    const resetAlert = document.getElementById('reset-alert');

    const btnRequest = document.getElementById('btn-request-otp');
    const btnVerify = document.getElementById('btn-submit-verify');
    const btnReset = document.getElementById('btn-submit-reset');
    const btnResend = document.getElementById('btn-resend-otp');
    const resendCountdown = document.getElementById('resend-countdown');
    const otpTimerDisplay = document.getElementById('otp-timer');
    const otpInputs = document.querySelectorAll('.otp-digit');

    // Password visibility toggle
    document.querySelectorAll('.toggle-pwd').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (!input) return;
            const isText = input.type === 'text';
            input.type = isText ? 'password' : 'text';
            btn.innerHTML = isText ? '<i data-lucide="eye"></i>' : '<i data-lucide="eye-off"></i>';
            if (window.lucide) lucide.createIcons();
        });
    });

    // Helper: Show Alert
    function showAlert(el, type, msg) {
        el.className = `alert alert-${type}`;
        el.innerHTML = `<div>${msg}</div>`;
        el.classList.remove('hide');
    }

    // Helper: Clear Alert
    function clearAlert(el) {
        el.classList.add('hide');
        el.innerHTML = '';
    }

    // Handle OTP Box Input navigation & paste
    otpInputs.forEach((input, idx) => {
        input.addEventListener('input', (e) => {
            const val = input.value.replace(/[^0-9]/g, '');
            input.value = val;
            if (val && idx < otpInputs.length - 1) {
                otpInputs[idx + 1].focus();
            }
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !input.value && idx > 0) {
                otpInputs[idx - 1].focus();
            }
        });

        input.addEventListener('paste', (e) => {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text').trim().replace(/[^0-9]/g, '');
            if (text.length >= 6) {
                for (let i = 0; i < 6; i++) {
                    otpInputs[i].value = text[i];
                }
                otpInputs[5].focus();
            }
        });
    });

    function getEnteredOtp() {
        let code = '';
        otpInputs.forEach(i => code += i.value);
        return code;
    }

    // Timer: 5-minute OTP countdown
    function startExpiryCountdown(seconds = 300) {
        if (expiryTimerInterval) clearInterval(expiryTimerInterval);
        let rem = seconds;
        function render() {
            const m = Math.floor(rem / 60);
            const s = rem % 60;
            otpTimerDisplay.textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            if (rem <= 0) {
                clearInterval(expiryTimerInterval);
                showAlert(verifyAlert, 'error', 'Verification code has expired. Please request a new code.');
                btnVerify.disabled = true;
            }
            rem--;
        }
        render();
        expiryTimerInterval = setInterval(render, 1000);
    }

    // Timer: 60-second Resend Cooldown
    function startResendCooldown(seconds = 60) {
        btnResend.disabled = true;
        resendCountdown.classList.remove('hide');
        if (resendTimerInterval) clearInterval(resendTimerInterval);
        let rem = seconds;
        function render() {
            resendCountdown.textContent = `(${rem}s)`;
            if (rem <= 0) {
                clearInterval(resendTimerInterval);
                btnResend.disabled = false;
                resendCountdown.classList.add('hide');
            }
            rem--;
        }
        render();
        resendTimerInterval = setInterval(render, 1000);
    }

    // -------------------------------------------------------------
    // 1. Submit Request OTP Form
    // -------------------------------------------------------------
    formRequest.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearAlert(requestAlert);

        const email = document.getElementById('req-email').value.trim();
        if (!email) return;

        btnRequest.disabled = true;
        btnRequest.innerHTML = '<span>Sending code...</span>';

        try {
            const resp = await fetch('api/forgot-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ email })
            });
            const data = await resp.json();

            userEmail = email;
            currentChallengeId = data.challenge_id || '';
            document.getElementById('display-user-email').textContent = email;
            document.getElementById('challenge-id').value = currentChallengeId;

            // Transition to Step 2
            stepRequest.classList.add('hide');
            stepVerify.classList.remove('hide');
            showAlert(verifyAlert, 'info', data.message || 'If an eligible account exists for this email, a verification code will be sent.');

            startExpiryCountdown(data.expires_in || 300);
            startResendCooldown(data.cooldown_seconds || 60);

            setTimeout(() => {
                if (otpInputs[0]) otpInputs[0].focus();
            }, 100);

        } catch (err) {
            showAlert(requestAlert, 'error', 'Network error while requesting verification code. Please try again.');
        } finally {
            btnRequest.disabled = false;
            btnRequest.innerHTML = '<span>Send Verification Code</span> <i data-lucide="arrow-right"></i>';
            if (window.lucide) lucide.createIcons();
        }
    });

    // -------------------------------------------------------------
    // 2. Resend OTP Button
    // -------------------------------------------------------------
    btnResend.addEventListener('click', async () => {
        btnResend.disabled = true;
        try {
            const resp = await fetch('api/forgot-password/resend', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ challenge_id: currentChallengeId })
            });
            const data = await resp.json();
            if (resp.status === 429) {
                showAlert(verifyAlert, 'warning', data.message || 'Please wait before requesting another code.');
                startResendCooldown(data.remaining || 60);
                return;
            }
            if (data.challenge_id) {
                currentChallengeId = data.challenge_id;
                document.getElementById('challenge-id').value = currentChallengeId;
            }
            showAlert(verifyAlert, 'info', data.message || 'A new verification code has been dispatched.');
            startExpiryCountdown(300);
            startResendCooldown(data.cooldown_seconds || 60);
            btnVerify.disabled = false;
            otpInputs.forEach(i => i.value = '');
            otpInputs[0].focus();
        } catch (err) {
            showAlert(verifyAlert, 'error', 'Failed to resend verification code. Please check your network.');
        }
    });

    // -------------------------------------------------------------
    // 3. Verify OTP Form
    // -------------------------------------------------------------
    formVerify.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearAlert(verifyAlert);

        const otp = getEnteredOtp();
        if (otp.length !== 6) {
            showAlert(verifyAlert, 'error', 'Please enter all 6 digits of the verification code.');
            return;
        }

        btnVerify.disabled = true;
        btnVerify.innerHTML = '<span>Verifying...</span>';

        try {
            const resp = await fetch('api/forgot-password/verify-otp', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    challenge_id: currentChallengeId,
                    otp: otp
                })
            });
            const data = await resp.json();

            if (resp.ok && data.success) {
                currentResetToken = data.reset_token;
                document.getElementById('reset-token').value = currentResetToken;

                if (expiryTimerInterval) clearInterval(expiryTimerInterval);
                if (resendTimerInterval) clearInterval(resendTimerInterval);

                // Transition to Step 3 (Create Password)
                stepVerify.classList.add('hide');
                stepPassword.classList.remove('hide');
                document.getElementById('new-password').focus();
            } else {
                let msg = data.message || 'Invalid or expired verification code.';
                if (data.attempts_remaining !== undefined && data.attempts_remaining > 0) {
                    msg += ` (${data.attempts_remaining} attempt(s) remaining)`;
                }
                showAlert(verifyAlert, 'error', msg);

                if (data.code === 'MAX_ATTEMPTS' || data.code === 'EXPIRED') {
                    btnVerify.disabled = true;
                }
            }
        } catch (err) {
            showAlert(verifyAlert, 'error', 'Network error during verification. Please try again.');
        } finally {
            btnVerify.disabled = false;
            btnVerify.innerHTML = '<span>Verify Code</span> <i data-lucide="check"></i>';
            if (window.lucide) lucide.createIcons();
        }
    });

    // Live Password Rules Validation
    const inputNewPwd = document.getElementById('new-password');
    const inputConfPwd = document.getElementById('confirm-password');
    const ruleLen = document.getElementById('rule-len');
    const ruleMatch = document.getElementById('rule-match');

    function checkPasswordLive() {
        const p1 = inputNewPwd.value;
        const p2 = inputConfPwd.value;

        // 12+ chars
        if (p1.length >= 12) {
            ruleLen.className = 'pwd-rule-item valid';
            ruleLen.querySelector('i').setAttribute('data-lucide', 'check-circle-2');
        } else {
            ruleLen.className = 'pwd-rule-item';
            ruleLen.querySelector('i').setAttribute('data-lucide', 'circle');
        }

        // Match
        if (p1 && p2 && p1 === p2) {
            ruleMatch.className = 'pwd-rule-item valid';
            ruleMatch.querySelector('i').setAttribute('data-lucide', 'check-circle-2');
        } else {
            ruleMatch.className = 'pwd-rule-item';
            ruleMatch.querySelector('i').setAttribute('data-lucide', 'circle');
        }
        if (window.lucide) lucide.createIcons();
    }

    inputNewPwd.addEventListener('input', checkPasswordLive);
    inputConfPwd.addEventListener('input', checkPasswordLive);

    // -------------------------------------------------------------
    // 4. Submit New Password Form
    // -------------------------------------------------------------
    formPassword.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearAlert(resetAlert);

        const newPass = inputNewPwd.value;
        const confPass = inputConfPwd.value;

        if (newPass.length < 12) {
            showAlert(resetAlert, 'error', 'Password must be at least 12 characters long.');
            return;
        }

        if (newPass !== confPass) {
            showAlert(resetAlert, 'error', 'Passwords do not match. Please verify both fields.');
            return;
        }

        btnReset.disabled = true;
        btnReset.innerHTML = '<span>Updating password...</span>';

        try {
            const resp = await fetch('api/forgot-password/reset-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    reset_token: currentResetToken,
                    new_password: newPass,
                    confirm_password: confPass
                })
            });
            const data = await resp.json();

            if (resp.ok && data.success) {
                // Transition to Step 4 (Success)
                stepPassword.classList.add('hide');
                stepSuccess.classList.remove('hide');
            } else {
                showAlert(resetAlert, 'error', data.message || 'Password update failed. Please try again.');
            }
        } catch (err) {
            showAlert(resetAlert, 'error', 'Network error updating password. Please try again.');
        } finally {
            btnReset.disabled = false;
            btnReset.innerHTML = '<span>Update Password</span> <i data-lucide="shield-check"></i>';
            if (window.lucide) lucide.createIcons();
        }
    });
});
</script>

</body>
</html>
