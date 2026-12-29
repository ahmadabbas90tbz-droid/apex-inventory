<?php
/**
 * Business Invitation Acceptance Page
 * Apex Inventory Management System — Phase 4
 */

require_once dirname(__DIR__) . '/config/security.php';
sendSecurityHeaders();
initSecureSession();

$token = trim($_GET['token'] ?? '');
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accept Business Invitation - Apex Inventory</title>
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
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .invitation-container {
            width: 100%;
            max-width: 500px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .invitation-header {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            padding: 32px 28px;
            text-align: center;
            color: #ffffff;
        }
        .invitation-header h1 {
            font-size: 24px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .invitation-header p {
            margin: 8px 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .invitation-body {
            padding: 32px 28px;
        }
        .business-badge {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 24px;
            text-align: center;
        }
        .business-badge .label {
            font-size: 12px;
            text-transform: uppercase;
            font-weight: 600;
            color: #64748b;
            letter-spacing: 0.5px;
        }
        .business-badge .val {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 4px;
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
            align-items: center;
        }
        .pwd-hint {
            font-size: 12px;
            color: #64748b;
            margin-top: 6px;
        }
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
            transition: opacity 0.2s, transform 0.1s;
        }
        .btn-submit:hover {
            opacity: 0.95;
        }
        .btn-submit:active {
            transform: scale(0.99);
        }
        .alert-box {
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 20px;
            display: none;
        }
        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
        }
        .alert-warning {
            background: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
        }
    </style>
</head>
<body>

<div class="invitation-container" id="card-container">
    <div class="invitation-header">
        <h1>Apex Inventory</h1>
        <p>Complete Your Business Onboarding</p>
    </div>

    <div class="invitation-body">
        <div id="loading-state" style="text-align:center;padding:40px 0;">
            <div class="spinner" style="border:3px solid #e2e8f0;border-top:3px solid #6366f1;border-radius:50%;width:36px;height:36px;animation:spin 1s linear infinite;margin:0 auto 16px;"></div>
            <p style="color:#64748b;font-size:14px;">Validating your invitation token...</p>
        </div>

        <div id="error-state" style="display:none;text-align:center;padding:20px 0;">
            <div style="width:54px;height:54px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;color:#ef4444;">
                <i data-lucide="alert-triangle" style="width:28px;height:28px;"></i>
            </div>
            <h3 style="color:#0f172a;margin:0 0 8px;font-size:18px;" id="error-title">Invalid Invitation</h3>
            <p style="color:#64748b;font-size:14px;margin:0 0 24px;" id="error-desc">This invitation link is not valid or has expired.</p>
            <a href="index.php" style="display:inline-block;padding:12px 24px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">Return to Sign In</a>
        </div>

        <div id="form-state" style="display:none;">
            <div class="business-badge">
                <div class="label">Invited to Manage</div>
                <div class="val" id="disp-business-name">Business Name</div>
            </div>

            <div id="alert-msg" class="alert-box"></div>

            <form id="accept-form">
                <input type="hidden" name="token" id="input-token" value="<?php echo htmlspecialchars($token); ?>">
                <input type="hidden" name="csrf_token" id="input-csrf" value="<?php echo htmlspecialchars($csrfToken); ?>">

                <div class="form-group">
                    <label>Registered Email</label>
                    <input type="email" class="form-control" id="disp-email" readonly style="background:#f8fafc;color:#64748b;cursor:not-allowed;">
                </div>

                <div id="new-user-fields">
                    <div class="form-group">
                        <label>Your Full Name</label>
                        <input type="text" class="form-control" id="input-name" placeholder="Enter your full name">
                    </div>

                    <div class="form-group">
                        <label>Create Private Password</label>
                        <div class="form-control-wrapper">
                            <input type="password" class="form-control" id="input-password" placeholder="Minimum 12 characters" autocomplete="new-password">
                            <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('input-password', this)">
                                <i data-lucide="eye" style="width:18px;height:18px;"></i>
                            </button>
                        </div>
                        <div class="pwd-hint">Use at least 12 characters with letters, numbers, and symbols.</div>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password</label>
                        <div class="form-control-wrapper">
                            <input type="password" class="form-control" id="input-password-confirm" placeholder="Re-enter your password" autocomplete="new-password">
                            <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('input-password-confirm', this)">
                                <i data-lucide="eye" style="width:18px;height:18px;"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="existing-user-fields" style="display:none;">
                    <div class="alert-box alert-warning" style="display:block;margin-bottom:16px;">
                        <strong>Account Detected:</strong> You already have an account with this email. Enter your current password to link this business to your existing account.
                    </div>
                    <div class="form-group">
                        <label>Current Account Password</label>
                        <div class="form-control-wrapper">
                            <input type="password" class="form-control" id="input-existing-password" placeholder="Enter your password">
                            <button type="button" class="toggle-pwd" onclick="togglePasswordVisibility('input-existing-password', this)">
                                <i data-lucide="eye" style="width:18px;height:18px;"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-submit" id="btn-submit-action">Accept Invitation & Setup Business</button>
            </form>
        </div>
    </div>
</div>

<style>
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>

<script>
let isExistingUser = false;

function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<i data-lucide="eye-off" style="width:18px;height:18px;"></i>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<i data-lucide="eye" style="width:18px;height:18px;"></i>';
    }
    lucide.createIcons();
}

function showAlert(text, type = 'error') {
    const alert = document.getElementById('alert-msg');
    alert.className = 'alert-box ' + (type === 'success' ? 'alert-success' : (type === 'warning' ? 'alert-warning' : 'alert-error'));
    alert.innerHTML = text;
    alert.style.display = 'block';
}

document.addEventListener('DOMContentLoaded', async () => {
    lucide.createIcons();
    const token = document.getElementById('input-token').value.trim();

    if (!token) {
        showError('Missing Invitation Token', 'Please use the exact activation link sent to your email.');
        return;
    }

    try {
        const resp = await fetch('api_router.php/invitations/validate?token=' + encodeURIComponent(token));
        const data = await resp.json();

        if (!data.success || !data.valid) {
            showError('Invitation Unavailable', data.message || 'This invitation link is invalid, expired, or revoked.');
            return;
        }

        // Token is valid!
        document.getElementById('loading-state').style.display = 'none';
        document.getElementById('form-state').style.display = 'block';
        document.getElementById('disp-business-name').textContent = data.business_name || 'Apex Business';
        document.getElementById('disp-email').value = data.invited_email || '';

        if (data.owner_name) {
            document.getElementById('input-name').value = data.owner_name;
        }

        if (data.csrf_token) {
            document.getElementById('input-csrf').value = data.csrf_token;
        }

        if (data.user_exists) {
            isExistingUser = true;
            document.getElementById('new-user-fields').style.display = 'none';
            document.getElementById('existing-user-fields').style.display = 'block';
            document.getElementById('btn-submit-action').textContent = 'Confirm & Link Business';
        }

        lucide.createIcons();
    } catch (err) {
        showError('Network Error', 'Could not validate invitation. Please check your connection.');
    }
});

function showError(title, desc) {
    document.getElementById('loading-state').style.display = 'none';
    document.getElementById('form-state').style.display = 'none';
    document.getElementById('error-title').textContent = title;
    document.getElementById('error-desc').textContent = desc;
    document.getElementById('error-state').style.display = 'block';
    lucide.createIcons();
}

document.getElementById('accept-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('btn-submit-action');
    const token = document.getElementById('input-token').value.trim();
    const csrf = document.getElementById('input-csrf').value;

    let payload = { token, csrf_token: csrf };

    if (isExistingUser) {
        const pwd = document.getElementById('input-existing-password').value;
        if (!pwd) {
            showAlert('Please enter your existing account password to confirm.');
            return;
        }
        payload.password = pwd;
    } else {
        const name = document.getElementById('input-name').value.trim();
        const pwd = document.getElementById('input-password').value;
        const pwdConfirm = document.getElementById('input-password-confirm').value;

        if (pwd.length < 12) {
            showAlert('Password must be at least 12 characters long.');
            return;
        }
        if (pwd !== pwdConfirm) {
            showAlert('Passwords do not match. Please verify both fields.');
            return;
        }

        payload.name = name;
        payload.password = pwd;
        payload.password_confirm = pwdConfirm;
    }

    btn.disabled = true;
    btn.textContent = 'Verifying Account...';

    try {
        const resp = await fetch('api_router.php/invitations/accept', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(payload)
        });

        const res = await resp.json();

        if (res.success) {
            showAlert('Account verified! Redirecting to business setup...', 'success');
            setTimeout(() => {
                window.location.href = res.redirect || 'onboarding.php';
            }, 1000);
        } else {
            showAlert(res.message || 'Failed to accept invitation.');
            btn.disabled = false;
            btn.textContent = isExistingUser ? 'Confirm & Link Business' : 'Accept Invitation & Setup Business';
        }
    } catch (err) {
        showAlert('An error occurred during verification. Please try again.');
        btn.disabled = false;
        btn.textContent = isExistingUser ? 'Confirm & Link Business' : 'Accept Invitation & Setup Business';
    }
});
</script>
</body>
</html>
