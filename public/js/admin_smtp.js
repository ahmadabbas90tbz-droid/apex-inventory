/**
 * Apex Inventory Management System
 * Super Admin SMTP Settings Management Frontend Logic
 */

document.addEventListener('DOMContentLoaded', () => {
    initSmtpManagement();
});

let originalFormData = {};
let isDirty = false;

async function initSmtpManagement() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    
    // Elements
    const form = document.getElementById('smtp-settings-form');
    const btnRefresh = document.getElementById('btn-refresh-smtp');
    const btnToggle = document.getElementById('btn-toggle-smtp');
    const btnTestConn = document.getElementById('btn-test-connection');
    const btnClearPass = document.getElementById('btn-clear-password');
    const formTestEmail = document.getElementById('form-send-test-email');
    const togglePassBtn = document.getElementById('btn-toggle-password');
    const passInput = document.getElementById('smtp-password');

    // 1. Load initial SMTP settings
    await loadSmtpSettings();

    // 2. Form submission (Save)
    if (form) {
        form.addEventListener('submit', handleSaveSmtpSettings);
        form.addEventListener('input', () => { isDirty = true; });
    }

    // 3. Provider Presets
    document.querySelectorAll('.btn-preset').forEach(btn => {
        btn.addEventListener('click', () => applyProviderPreset(btn.dataset.preset));
    });

    // 4. Refresh button
    if (btnRefresh) {
        btnRefresh.addEventListener('click', async () => {
            await loadSmtpSettings();
            showAdminToast('SMTP settings refreshed.', 'info');
        });
    }

    // 5. Toggle SMTP button
    if (btnToggle) {
        btnToggle.addEventListener('click', toggleSmtpService);
    }

    // 6. Test Connection button
    if (btnTestConn) {
        btnTestConn.addEventListener('click', handleTestConnection);
    }

    // 7. Clear Password button
    if (btnClearPass) {
        btnClearPass.addEventListener('click', handleClearPassword);
    }

    // 8. Send Test Email form
    if (formTestEmail) {
        formTestEmail.addEventListener('submit', handleSendTestEmail);
    }

    // 9. View Password toggle
    if (togglePassBtn && passInput) {
        togglePassBtn.addEventListener('click', () => {
            const isPass = passInput.type === 'password';
            passInput.type = isPass ? 'text' : 'password';
            document.getElementById('icon-eye-show').style.display = isPass ? 'none' : 'block';
            document.getElementById('icon-eye-hide').style.display = isPass ? 'block' : 'none';
        });
    }

    // 10. Unsaved changes warning
    window.addEventListener('beforeunload', (e) => {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

async function loadSmtpSettings() {
    try {
        const resp = await fetch('api/admin/smtp', {
            headers: { 'Accept': 'application/json' }
        });
        const json = await resp.json();

        if (resp.ok && json.success) {
            const d = json.data;
            populateSmtpForm(d);
            updateStatusCards(d);
            isDirty = false;
        } else {
            showAdminToast(json.message || 'Failed to load SMTP settings.', 'danger');
        }
    } catch (err) {
        console.error('Error fetching SMTP settings:', err);
        showAdminToast('Network error while loading SMTP settings.', 'danger');
    }
}

function populateSmtpForm(d) {
    document.getElementById('smtp-enabled').checked = !!d.smtp_enabled;
    document.getElementById('smtp-host').value = d.smtp_host || '';
    document.getElementById('smtp-port').value = d.smtp_port || 587;
    document.getElementById('smtp-encryption').value = d.encryption_type || 'tls';
    document.getElementById('smtp-username').value = d.smtp_username || '';
    document.getElementById('smtp-password').value = ''; // Never filled with real pass
    document.getElementById('smtp-sender-email').value = d.sender_email || '';
    document.getElementById('smtp-sender-name').value = d.sender_name || 'Apex Inventory';
    document.getElementById('smtp-reply-to').value = d.reply_to_email || '';

    // Password indicator
    const passIndicator = document.getElementById('smtp-pass-indicator');
    if (passIndicator) {
        if (d.is_password_configured) {
            passIndicator.textContent = '✓ Password currently configured';
            passIndicator.style.color = '#15803d';
        } else {
            passIndicator.textContent = '⚠ No password configured';
            passIndicator.style.color = '#b45309';
        }
    }

    // Save snapshot of current data
    originalFormData = {
        smtp_enabled: !!d.smtp_enabled,
        smtp_host: d.smtp_host || '',
        smtp_port: d.smtp_port || 587,
        smtp_encryption: d.encryption_type || 'tls',
        smtp_username: d.smtp_username || '',
        smtp_sender_email: d.sender_email || '',
        smtp_sender_name: d.sender_name || 'Apex Inventory',
        smtp_reply_to: d.reply_to_email || ''
    };
}

function updateStatusCards(d) {
    // 1. Service Status
    const statusText = document.getElementById('status-smtp-enabled-text');
    const statusSub = document.getElementById('status-smtp-enabled-sub');
    const btnToggle = document.getElementById('btn-toggle-smtp');

    if (d.smtp_enabled) {
        if (statusText) { statusText.textContent = 'Enabled'; statusText.style.color = '#15803d'; }
        if (statusSub) statusSub.textContent = 'Platform email dispatch active';
        if (btnToggle) { btnToggle.textContent = 'Disable Service'; btnToggle.style.background = '#fee2e2'; btnToggle.style.color = '#b91c1c'; }
    } else {
        if (statusText) { statusText.textContent = 'Disabled'; statusText.style.color = '#b91c1c'; }
        if (statusSub) statusSub.textContent = 'Outgoing emails currently halted';
        if (btnToggle) { btnToggle.textContent = 'Enable Service'; btnToggle.style.background = '#dcfce7'; btnToggle.style.color = '#15803d'; }
    }

    // 2. Configuration Status
    const configText = document.getElementById('status-config-text');
    const configSub = document.getElementById('status-config-sub');
    const isComplete = d.smtp_host && d.sender_email;

    if (configText) {
        configText.textContent = isComplete ? 'Complete' : 'Incomplete';
        configText.style.color = isComplete ? '#15803d' : '#b45309';
    }
    if (configSub) {
        configSub.textContent = isComplete 
            ? `${d.smtp_host}:${d.smtp_port} (${d.encryption_type.toUpperCase()})` 
            : 'Host or sender missing';
    }

    // 3. Last Connection Test
    const testText = document.getElementById('status-last-test-text');
    const testDate = document.getElementById('status-last-test-date');

    if (testText) {
        if (d.last_test_status === 'success') {
            testText.textContent = 'Successful';
            testText.style.color = '#15803d';
        } else if (d.last_test_status === 'failed') {
            testText.textContent = 'Failed';
            testText.style.color = '#b91c1c';
        } else {
            testText.textContent = 'Never Tested';
            testText.style.color = '#64748b';
        }
    }
    if (testDate) {
        testDate.textContent = d.last_tested_at ? `Tested: ${d.last_tested_at}` : 'No test recorded';
    }

    // 4. Last Updated
    const updatedDate = document.getElementById('status-last-updated-date');
    const updatedBy = document.getElementById('status-last-updated-by');

    if (updatedDate) {
        updatedDate.textContent = d.updated_at ? d.updated_at.substring(0, 16) : 'Initial setup';
    }
    if (updatedBy) {
        updatedBy.textContent = d.updater_name ? `By ${d.updater_name}` : 'By System';
    }
}

function applyProviderPreset(preset) {
    const hostInput = document.getElementById('smtp-host');
    const portInput = document.getElementById('smtp-port');
    const encInput = document.getElementById('smtp-encryption');

    if (preset === 'gmail') {
        hostInput.value = 'smtp.gmail.com';
        portInput.value = 587;
        encInput.value = 'tls';
        showAdminToast('Gmail preset applied (Port 587 STARTTLS). Use an App Password.', 'info');
    } else if (preset === 'm365') {
        hostInput.value = 'smtp.office365.com';
        portInput.value = 587;
        encInput.value = 'tls';
        showAdminToast('Microsoft 365 preset applied (Port 587 STARTTLS).', 'info');
    } else if (preset === 'custom') {
        hostInput.value = '127.0.0.1';
        portInput.value = 1025;
        encInput.value = 'none';
        showAdminToast('Custom preset applied.', 'info');
    }
    isDirty = true;
}

async function handleSaveSmtpSettings(e) {
    e.preventDefault();
    const btnSave = document.getElementById('btn-save-smtp');
    if (btnSave) {
        btnSave.disabled = true;
        btnSave.innerHTML = '<i data-lucide="loader-2"></i> Saving...';
    }

    const payload = {
        smtp_enabled: document.getElementById('smtp-enabled').checked ? 1 : 0,
        smtp_host: document.getElementById('smtp-host').value.trim(),
        smtp_port: parseInt(document.getElementById('smtp-port').value, 10),
        encryption_type: document.getElementById('smtp-encryption').value,
        smtp_username: document.getElementById('smtp-username').value.trim(),
        sender_email: document.getElementById('smtp-sender-email').value.trim(),
        sender_name: document.getElementById('smtp-sender-name').value.trim(),
        reply_to_email: document.getElementById('smtp-reply-to').value.trim()
    };

    const newPass = document.getElementById('smtp-password').value;
    if (newPass !== '') {
        payload.smtp_password = newPass;
    }

    try {
        const resp = await fetch('api/admin/smtp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify(payload)
        });

        const json = await resp.json();
        if (resp.ok && json.success) {
            showAdminToast(json.message || 'SMTP settings saved successfully.', 'success');
            document.getElementById('smtp-password').value = '';
            populateSmtpForm(json.data);
            updateStatusCards(json.data);
            isDirty = false;
        } else {
            showAdminToast(json.message || 'Failed to save SMTP settings.', 'danger');
        }
    } catch (err) {
        console.error('Error saving SMTP settings:', err);
        showAdminToast('Network error while saving settings.', 'danger');
    } finally {
        if (btnSave) {
            btnSave.disabled = false;
            btnSave.innerHTML = '<i data-lucide="save"></i> Save SMTP Settings';
            if (window.lucide) lucide.createIcons();
        }
    }
}

async function toggleSmtpService() {
    const curEnabled = document.getElementById('smtp-enabled').checked;
    const targetState = !curEnabled;

    try {
        const resp = await fetch('api/admin/smtp/toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify({ enabled: targetState })
        });
        const json = await resp.json();
        if (resp.ok && json.success) {
            document.getElementById('smtp-enabled').checked = targetState;
            showAdminToast(json.message, targetState ? 'success' : 'warning');
            await loadSmtpSettings();
        } else {
            showAdminToast(json.message || 'Failed to toggle service.', 'danger');
        }
    } catch (err) {
        showAdminToast('Network error toggling SMTP state.', 'danger');
    }
}

async function handleTestConnection() {
    const btn = document.getElementById('btn-test-connection');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2"></i> Connecting...';
    }

    const payload = {
        smtp_host: document.getElementById('smtp-host').value.trim(),
        smtp_port: parseInt(document.getElementById('smtp-port').value, 10),
        encryption_type: document.getElementById('smtp-encryption').value,
        smtp_username: document.getElementById('smtp-username').value.trim()
    };

    const newPass = document.getElementById('smtp-password').value;
    if (newPass !== '') {
        payload.smtp_password = newPass;
    }

    try {
        const resp = await fetch('api/admin/smtp/test-connection', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify(payload)
        });

        const json = await resp.json();
        if (resp.ok && json.success) {
            showAdminToast(json.message, 'success');
        } else {
            showAdminToast(json.message || 'SMTP connection failed.', 'danger');
        }
        await loadSmtpSettings();
    } catch (err) {
        console.error('Test connection error:', err);
        showAdminToast('Connection test error occurred.', 'danger');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i data-lucide="activity"></i> Test Connection';
            if (window.lucide) lucide.createIcons();
        }
    }
}

async function handleClearPassword() {
    if (!confirm('Are you sure you want to clear the saved SMTP password?')) {
        return;
    }

    try {
        const resp = await fetch('api/admin/smtp', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify({
                clear_password: true,
                smtp_host: document.getElementById('smtp-host').value.trim(),
                smtp_port: parseInt(document.getElementById('smtp-port').value, 10),
                encryption_type: document.getElementById('smtp-encryption').value,
                smtp_username: document.getElementById('smtp-username').value.trim(),
                sender_email: document.getElementById('smtp-sender-email').value.trim(),
                sender_name: document.getElementById('smtp-sender-name').value.trim(),
                reply_to_email: document.getElementById('smtp-reply-to').value.trim(),
                smtp_enabled: document.getElementById('smtp-enabled').checked ? 1 : 0
            })
        });

        const json = await resp.json();
        if (resp.ok && json.success) {
            showAdminToast('SMTP password cleared successfully.', 'info');
            await loadSmtpSettings();
        } else {
            showAdminToast(json.message || 'Failed to clear password.', 'danger');
        }
    } catch (err) {
        showAdminToast('Error clearing password.', 'danger');
    }
}

async function handleSendTestEmail(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-submit-test-email');
    const recipientInput = document.getElementById('test-recipient-email');
    const recipient = recipientInput.value.trim();

    if (!recipient) {
        showAdminToast('Please enter a recipient email address.', 'warning');
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader-2"></i> Submitting...';
    }

    try {
        const resp = await fetch('api/admin/smtp/send-test', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify({ recipient_email: recipient })
        });

        const json = await resp.json();
        if (resp.ok && json.success) {
            showAdminToast(json.message, 'success');
        } else {
            showAdminToast(json.message || 'Failed to send test email.', 'danger');
        }
    } catch (err) {
        console.error('Send test email error:', err);
        showAdminToast('Failed to dispatch test email request.', 'danger');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i data-lucide="mail"></i> Send Test Message';
            if (window.lucide) lucide.createIcons();
        }
    }
}

function showAdminToast(msg, type = 'info') {
    const container = document.getElementById('admin-toast-container');
    if (!container) {
        alert(msg);
        return;
    }

    const toast = document.createElement('div');
    const bgMap = {
        success: '#15803d',
        danger:  '#b91c1c',
        warning: '#b45309',
        info:    '#4338ca'
    };

    toast.style.cssText = `
        background: ${bgMap[type] || '#334155'};
        color: #ffffff;
        padding: 12px 18px;
        border-radius: 8px;
        font-size: 0.85rem;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 10px;
        animation: fadeIn 0.2s ease;
        max-width: 400px;
        word-break: break-word;
    `;
    toast.textContent = msg;

    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 4500);
}
