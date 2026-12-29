<?php
/**
 * First-Time Business Setup Wizard
 * Apex Inventory Management System — Phase 4
 */

define('APEX_ONBOARDING_PAGE', true);
require_once dirname(__DIR__) . '/config/security.php';
sendSecurityHeaders();
initSecureSession();

requireUserAuth();
$currentUser = getAuthenticatedUser();
$busId = getActiveBusinessId();

if (!$busId) {
    header('Location: index.php');
    exit;
}

$currentBusiness = getCurrentBusiness();
if (!$currentBusiness) {
    header('Location: logout.php');
    exit;
}

// If already completed, redirect to normal dashboard
if (isset($currentBusiness['onboarding_status']) && $currentBusiness['onboarding_status'] === 'completed') {
    header('Location: dashboard.php');
    exit;
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business Setup Wizard - Apex Inventory</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            background: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 20px;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .wizard-container {
            width: 100%;
            max-width: 680px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .wizard-header {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            padding: 32px;
            color: #ffffff;
            text-align: center;
        }
        .wizard-header h1 {
            font-size: 24px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .wizard-header p {
            margin: 8px 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .step-progress {
            display: flex;
            justify-content: space-between;
            padding: 24px 40px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            position: relative;
        }
        .step-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        .step-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }
        .step-item.active .step-circle {
            background: #4f46e5;
            color: #ffffff;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.2);
        }
        .step-item.completed .step-circle {
            background: #10b981;
            color: #ffffff;
        }
        .step-label {
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            text-align: center;
        }
        .step-item.active .step-label {
            color: #4f46e5;
        }
        .wizard-body {
            padding: 36px 40px;
        }
        .wizard-step {
            display: none;
        }
        .wizard-step.active {
            display: block;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        @media (max-width: 600px) {
            .form-row { grid-template-columns: 1fr; }
            .wizard-body { padding: 24px 20px; }
            .step-progress { padding: 16px 20px; }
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
        .wizard-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #f1f5f9;
        }
        .btn-prev {
            padding: 12px 24px;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
        }
        .btn-next, .btn-finish {
            padding: 12px 28px;
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
        }
        .review-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }
        .review-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
        }
        .review-row:last-child {
            border-bottom: none;
        }
        .review-lbl {
            color: #64748b;
            font-weight: 500;
        }
        .review-val {
            color: #0f172a;
            font-weight: 600;
            text-align: right;
        }
        .alert-box {
            padding: 14px 16px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 20px;
            display: none;
        }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
    </style>
</head>
<body>

<div class="wizard-container">
    <div class="wizard-header">
        <h1>Welcome to Apex Inventory</h1>
        <p>Complete your initial business setup to activate your dashboard</p>
    </div>

    <div class="step-progress">
        <div class="step-item active" id="step-node-1">
            <div class="step-circle">1</div>
            <div class="step-label">Business Info</div>
        </div>
        <div class="step-item" id="step-node-2">
            <div class="step-circle">2</div>
            <div class="step-label">Preferences</div>
        </div>
        <div class="step-item" id="step-node-3">
            <div class="step-circle">3</div>
            <div class="step-label">Review & Finish</div>
        </div>
    </div>

    <div class="wizard-body">
        <div id="wizard-alert" class="alert-box"></div>

        <form id="onboarding-form">
            <input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

            <!-- STEP 1: Business Information -->
            <div class="wizard-step active" id="step-pane-1">
                <h3 style="margin-top:0;margin-bottom:20px;font-size:18px;color:#0f172a;">Step 1: Business Profile</h3>

                <div class="form-group">
                    <label>Business Name</label>
                    <input type="text" class="form-control" id="business_name" value="<?php echo htmlspecialchars($currentBusiness['business_name'] ?? ''); ?>" readonly style="background:#f8fafc;color:#475569;cursor:not-allowed;">
                    <div style="font-size:12px;color:#94a3b8;margin-top:4px;">Business identity verified by system administrator.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Verified Business Email</label>
                        <input type="email" class="form-control" id="business_email" value="<?php echo htmlspecialchars($currentBusiness['business_email'] ?? $currentBusiness['owner_email'] ?? ''); ?>" readonly style="background:#f8fafc;color:#475569;cursor:not-allowed;">
                    </div>

                    <div class="form-group">
                        <label>Business Phone Number</label>
                        <input type="text" class="form-control" id="business_phone" value="<?php echo htmlspecialchars($currentBusiness['business_phone'] ?? ''); ?>" placeholder="+1-555-0199">
                    </div>
                </div>

                <div class="form-group">
                    <label>Physical / Operating Address</label>
                    <textarea class="form-control" id="business_address" rows="3" placeholder="Enter physical street address, city, state, country"><?php echo htmlspecialchars($currentBusiness['business_address'] ?? ''); ?></textarea>
                </div>

                <div class="wizard-footer">
                    <div></div>
                    <button type="button" class="btn-next" onclick="goToStep(2)">Continue to Preferences &rarr;</button>
                </div>
            </div>

            <!-- STEP 2: Preferences -->
            <div class="wizard-step" id="step-pane-2">
                <h3 style="margin-top:0;margin-bottom:20px;font-size:18px;color:#0f172a;">Step 2: Business & Financial Preferences</h3>

                <div class="form-row">
                    <div class="form-group">
                        <label>Currency Symbol / Code</label>
                        <select class="form-control" id="currency">
                            <option value="$" <?php echo ($currentBusiness['currency'] ?? '') === '$' ? 'selected' : ''; ?>>$ (USD / AUD / CAD)</option>
                            <option value="€" <?php echo ($currentBusiness['currency'] ?? '') === '€' ? 'selected' : ''; ?>>€ (EUR - Euro)</option>
                            <option value="£" <?php echo ($currentBusiness['currency'] ?? '') === '£' ? 'selected' : ''; ?>>£ (GBP - British Pound)</option>
                            <option value="₹" <?php echo ($currentBusiness['currency'] ?? '') === '₹' ? 'selected' : ''; ?>>₹ (INR - Indian Rupee)</option>
                            <option value="¥" <?php echo ($currentBusiness['currency'] ?? '') === '¥' ? 'selected' : ''; ?>>¥ (JPY / CNY)</option>
                            <option value="AED" <?php echo ($currentBusiness['currency'] ?? '') === 'AED' ? 'selected' : ''; ?>>AED (UAE Dirham)</option>
                            <option value="SAR" <?php echo ($currentBusiness['currency'] ?? '') === 'SAR' ? 'selected' : ''; ?>>SAR (Saudi Riyal)</option>
                            <option value="Rs" <?php echo ($currentBusiness['currency'] ?? '') === 'Rs' ? 'selected' : ''; ?>>Rs (PKR / NPR)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Business Timezone</label>
                        <select class="form-control" id="timezone">
                            <option value="UTC" <?php echo ($currentBusiness['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC (Coordinated Universal Time)</option>
                            <option value="America/New_York" <?php echo ($currentBusiness['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>America/New_York (EST)</option>
                            <option value="America/Chicago" <?php echo ($currentBusiness['timezone'] ?? '') === 'America/Chicago' ? 'selected' : ''; ?>>America/Chicago (CST)</option>
                            <option value="America/Los_Angeles" <?php echo ($currentBusiness['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : ''; ?>>America/Los_Angeles (PST)</option>
                            <option value="Europe/London" <?php echo ($currentBusiness['timezone'] ?? '') === 'Europe/London' ? 'selected' : ''; ?>>Europe/London (GMT/BST)</option>
                            <option value="Europe/Paris" <?php echo ($currentBusiness['timezone'] ?? '') === 'Europe/Paris' ? 'selected' : ''; ?>>Europe/Paris (CET)</option>
                            <option value="Asia/Dubai" <?php echo ($currentBusiness['timezone'] ?? '') === 'Asia/Dubai' ? 'selected' : ''; ?>>Asia/Dubai (GST)</option>
                            <option value="Asia/Karachi" <?php echo ($currentBusiness['timezone'] ?? '') === 'Asia/Karachi' ? 'selected' : ''; ?>>Asia/Karachi (PKT)</option>
                            <option value="Asia/Kolkata" <?php echo ($currentBusiness['timezone'] ?? '') === 'Asia/Kolkata' ? 'selected' : ''; ?>>Asia/Kolkata (IST)</option>
                            <option value="Asia/Singapore" <?php echo ($currentBusiness['timezone'] ?? '') === 'Asia/Singapore' ? 'selected' : ''; ?>>Asia/Singapore (SGT)</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Date Format</label>
                        <select class="form-control" id="date_format">
                            <option value="YYYY-MM-DD" selected>YYYY-MM-DD (2026-11-21)</option>
                            <option value="DD/MM/YYYY">DD/MM/YYYY (21/11/2026)</option>
                            <option value="MM/DD/YYYY">MM/DD/YYYY (11/21/2026)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Invoice Prefix</label>
                        <input type="text" class="form-control" id="invoice_prefix" value="<?php echo htmlspecialchars($currentBusiness['invoice_prefix'] ?? 'INV-'); ?>" placeholder="INV-">
                    </div>
                </div>

                <div class="wizard-footer">
                    <button type="button" class="btn-prev" onclick="goToStep(1)">&larr; Back</button>
                    <button type="button" class="btn-next" onclick="prepareReview(); goToStep(3);">Review &amp; Confirm &rarr;</button>
                </div>
            </div>

            <!-- STEP 3: Review & Finish -->
            <div class="wizard-step" id="step-pane-3">
                <h3 style="margin-top:0;margin-bottom:20px;font-size:18px;color:#0f172a;">Step 3: Review Setup &amp; Activate Dashboard</h3>

                <div class="review-card">
                    <div class="review-row">
                        <div class="review-lbl">Business Name:</div>
                        <div class="review-val" id="rev-name">-</div>
                    </div>
                    <div class="review-row">
                        <div class="review-lbl">Registered Email:</div>
                        <div class="review-val" id="rev-email">-</div>
                    </div>
                    <div class="review-row">
                        <div class="review-lbl">Phone Number:</div>
                        <div class="review-val" id="rev-phone">-</div>
                    </div>
                    <div class="review-row">
                        <div class="review-lbl">Operating Address:</div>
                        <div class="review-val" id="rev-address">-</div>
                    </div>
                    <div class="review-row">
                        <div class="review-lbl">Currency Symbol:</div>
                        <div class="review-val" id="rev-currency">-</div>
                    </div>
                    <div class="review-row">
                        <div class="review-lbl">System Timezone:</div>
                        <div class="review-val" id="rev-timezone">-</div>
                    </div>
                    <div class="review-row">
                        <div class="review-lbl">Date Format:</div>
                        <div class="review-val" id="rev-dateformat">-</div>
                    </div>
                    <div class="review-row">
                        <div class="review-lbl">Invoice Prefix:</div>
                        <div class="review-val" id="rev-prefix">-</div>
                    </div>
                </div>

                <div class="wizard-footer">
                    <button type="button" class="btn-prev" onclick="goToStep(2)">&larr; Back</button>
                    <button type="button" class="btn-finish" id="btn-complete-setup" onclick="submitOnboarding()">Complete Business Setup</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
let currentStep = 1;

function showAlert(text, type = 'error') {
    const alert = document.getElementById('wizard-alert');
    alert.className = 'alert-box ' + (type === 'success' ? 'alert-success' : 'alert-error');
    alert.innerHTML = text;
    alert.style.display = 'block';
}

function clearAlert() {
    document.getElementById('wizard-alert').style.display = 'none';
}

function goToStep(step) {
    clearAlert();
    currentStep = step;

    // Update Panes
    document.querySelectorAll('.wizard-step').forEach(p => p.classList.remove('active'));
    document.getElementById('step-pane-' + step).classList.add('active');

    // Update Nodes
    for (let i = 1; i <= 3; i++) {
        const node = document.getElementById('step-node-' + i);
        node.classList.remove('active', 'completed');
        if (i < step) {
            node.classList.add('completed');
        } else if (i === step) {
            node.classList.add('active');
        }
    }
}

function prepareReview() {
    document.getElementById('rev-name').textContent = document.getElementById('business_name').value || '-';
    document.getElementById('rev-email').textContent = document.getElementById('business_email').value || '-';
    document.getElementById('rev-phone').textContent = document.getElementById('business_phone').value || 'Not provided';
    document.getElementById('rev-address').textContent = document.getElementById('business_address').value || 'Not provided';
    document.getElementById('rev-currency').textContent = document.getElementById('currency').value || '$';
    document.getElementById('rev-timezone').textContent = document.getElementById('timezone').value || 'UTC';
    document.getElementById('rev-dateformat').textContent = document.getElementById('date_format').value || 'YYYY-MM-DD';
    document.getElementById('rev-prefix').textContent = document.getElementById('invoice_prefix').value || 'INV-';
}

async function submitOnboarding() {
    const btn = document.getElementById('btn-complete-setup');
    const csrf = document.getElementById('csrf_token').value;

    const payload = {
        business_phone: document.getElementById('business_phone').value.trim(),
        business_address: document.getElementById('business_address').value.trim(),
        currency: document.getElementById('currency').value,
        timezone: document.getElementById('timezone').value,
        date_format: document.getElementById('date_format').value,
        invoice_prefix: document.getElementById('invoice_prefix').value.trim() || 'INV-'
    };

    btn.disabled = true;
    btn.textContent = 'Activating Business...';

    try {
        const resp = await fetch('api_router.php/onboarding/save', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(payload)
        });

        const res = await resp.json();

        if (res.success) {
            showAlert('Setup completed! Loading your inventory dashboard...', 'success');
            setTimeout(() => {
                window.location.href = res.redirect || 'dashboard.php';
            }, 1200);
        } else {
            showAlert(res.message || 'Failed to complete setup. Please check fields.');
            btn.disabled = false;
            btn.textContent = 'Complete Business Setup';
        }
    } catch (err) {
        showAlert('Network error while saving setup. Please try again.');
        btn.disabled = false;
        btn.textContent = 'Complete Business Setup';
    }
}
</script>
</body>
</html>
