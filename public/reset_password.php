<?php
/**
 * Create New Password Page
 * Apex Inventory Management System — Phase 5
 */

require_once dirname(__DIR__) . '/config/security.php';
sendSecurityHeaders();
initSecureSession();

$token = trim($_GET['token'] ?? ($_SESSION['password_reset_auth_token'] ?? ''));
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Password - Apex Inventory</title>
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
        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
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

<div class="recovery-card">
    <div class="recovery-header">
        <div class="brand-logo-wrap">
            <img src="images/logo.png" alt="Apex Logo">
        </div>
        <h1 id="page-title">Create New Password</h1>
        <p id="page-subtitle">Choose a secure new password for your account.</p>
    </div>

    <div class="recovery-body">
        <div id="reset-alert" class="alert hide"></div>

        <!-- Invalid / Missing Token View -->
        <div id="view-invalid-token" class="<?= !empty($token) ? 'hide' : '' ?>">
            <p style="font-size:14px; color:#64748b; line-height:1.6; text-align:center;">
                No active password reset authorization was found. Please request a verification code through the recovery process.
            </p>
            <a href="forgot_password.php" class="btn-submit" style="text-decoration:none; margin-top:20px;">
                <span>Start Password Recovery</span>
                <i data-lucide="arrow-right"></i>
            </a>
            <a href="index.php" class="btn-back-login">Back to Login</a>
        </div>

        <!-- Create Password Form -->
        <div id="view-reset-form" class="<?= empty($token) ? 'hide' : '' ?>">
            <form id="form-reset-password">
                <input type="hidden" id="reset-token" value="<?= htmlspecialchars($token) ?>">
                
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
            <a href="index.php" class="btn-back-login">Back to Login</a>
        </div>

        <!-- Success View -->
        <div id="view-success" class="hide" style="text-align:center;">
            <div class="success-icon-wrap">
                <i data-lucide="check" style="width:36px; height:36px;"></i>
            </div>
            <h3 style="font-size:18px; color:#0f172a; margin:0 0 10px;">Password Updated Successfully</h3>
            <p style="font-size:14px; color:#64748b; line-height:1.5; margin:0 0 24px;">
                Your password has been reset successfully. You can now sign in with your new password.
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
    const formReset = document.getElementById('form-reset-password');
    const inputNew = document.getElementById('new-password');
    const inputConf = document.getElementById('confirm-password');
    const resetAlert = document.getElementById('reset-alert');
    const btnSubmit = document.getElementById('btn-submit-reset');

    const viewForm = document.getElementById('view-reset-form');
    const viewInvalid = document.getElementById('view-invalid-token');
    const viewSuccess = document.getElementById('view-success');

    // Visibility toggle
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

    // Rule validation
    function validateLive() {
        const p1 = inputNew.value;
        const p2 = inputConf.value;
        const rLen = document.getElementById('rule-len');
        const rMatch = document.getElementById('rule-match');

        if (p1.length >= 12) {
            rLen.className = 'pwd-rule-item valid';
            rLen.querySelector('i').setAttribute('data-lucide', 'check-circle-2');
        } else {
            rLen.className = 'pwd-rule-item';
            rLen.querySelector('i').setAttribute('data-lucide', 'circle');
        }

        if (p1 && p2 && p1 === p2) {
            rMatch.className = 'pwd-rule-item valid';
            rMatch.querySelector('i').setAttribute('data-lucide', 'check-circle-2');
        } else {
            rMatch.className = 'pwd-rule-item';
            rMatch.querySelector('i').setAttribute('data-lucide', 'circle');
        }
        if (window.lucide) lucide.createIcons();
    }

    if (inputNew) inputNew.addEventListener('input', validateLive);
    if (inputConf) inputConf.addEventListener('input', validateLive);

    // Validate token on load if present
    const rawToken = document.getElementById('reset-token').value;
    if (rawToken) {
        fetch(`api/forgot-password/validate-token?token=${encodeURIComponent(rawToken)}`)
            .then(r => r.json())
            .then(d => {
                if (!d.valid) {
                    viewForm.classList.add('hide');
                    viewInvalid.classList.remove('hide');
                    resetAlert.className = 'alert alert-error';
                    resetAlert.innerHTML = `<div>${d.message || 'Password reset authorization has expired or is invalid.'}</div>`;
                    resetAlert.classList.remove('hide');
                }
            })
            .catch(() => {});
    }

    if (formReset) {
        formReset.addEventListener('submit', async (e) => {
            e.preventDefault();
            resetAlert.classList.add('hide');

            const p1 = inputNew.value;
            const p2 = inputConf.value;

            if (p1.length < 12) {
                resetAlert.className = 'alert alert-error';
                resetAlert.innerHTML = '<div>Password must be at least 12 characters long.</div>';
                resetAlert.classList.remove('hide');
                return;
            }
            if (p1 !== p2) {
                resetAlert.className = 'alert alert-error';
                resetAlert.innerHTML = '<div>Passwords do not match.</div>';
                resetAlert.classList.remove('hide');
                return;
            }

            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span>Updating...</span>';

            try {
                const resp = await fetch('api/forgot-password/reset-password', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        reset_token: rawToken,
                        new_password: p1,
                        confirm_password: p2
                    })
                });
                const data = await resp.json();

                if (resp.ok && data.success) {
                    viewForm.classList.add('hide');
                    viewSuccess.classList.remove('hide');
                } else {
                    resetAlert.className = 'alert alert-error';
                    resetAlert.innerHTML = `<div>${data.message || 'Failed to update password.'}</div>`;
                    resetAlert.classList.remove('hide');
                }
            } catch (err) {
                resetAlert.className = 'alert alert-error';
                resetAlert.innerHTML = '<div>Network error. Please try again.</div>';
                resetAlert.classList.remove('hide');
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<span>Update Password</span> <i data-lucide="shield-check"></i>';
                if (window.lucide) lucide.createIcons();
            }
        });
    }
});
</script>

</body>
</html>
