/**
 * Apex Inventory Management Software — Shared Common Script
 */

function getApiBaseUrl() {
    const path = window.location.pathname;
    const publicIdx = path.indexOf('/public');
    if (publicIdx !== -1) {
        return path.substring(0, publicIdx) + '/api';
    }
    const segments = path.split('/').filter(Boolean);
    if (segments.length === 0 || segments[0] === 'api' || segments[0].includes('.')) {
        return '/api';
    }
    return '/' + segments[0] + '/api';
}

// Global State
const state = {
    isOnline: false,
    apiUrl: getApiBaseUrl(),
    currentUser: null,
    settings: {
        company_name: 'Apex Inventory',
        currency: '$',
        reorder_level: 5,
        pdf_header: 'Apex Inventory Management Systems',
        pdf_footer: 'Generated automatically by Apex Software. Page {page_number}',
        dark_mode: 'false',
        company_logo: ''
    },
    db: {
        users: [],
        products: [],
        customers: [],
        vendors: [],
        transactions: [],
        notifications: []
    },
    billingCart: [],
    activeInvoiceReceipt: null
};

// Common Initialization
document.addEventListener('DOMContentLoaded', async () => {
    // 1. Check if we are on the login page (index.html or index.php)
    const isLoginPage = window.location.pathname.endsWith('index.html') || window.location.pathname.endsWith('index.php') || window.location.pathname === '/' || window.location.pathname.endsWith('/');

    // 2. Connectivity check
    await checkConnectivity();

    // 3. Load DB
    if (state.isOnline) {
        await syncDatabaseFromServer();
    } else {
        loadOfflineDatabase();
    }

    // 4. Sync Settings
    await syncSettings();

    // 5. Check Authentication & Redirect
    checkAuthentication(isLoginPage);

    if (!isLoginPage) {
        // Init Shared UI Controls
        initCommonUI();
        // Update Notifications
        updateNotificationCountBadge();
    }

    // Refresh Icons
    if (window.lucide) {
        lucide.createIcons();
    }

    // 6. Signal all module scripts that state.db is ready
    document.dispatchEvent(new CustomEvent('apexReady'));
});

async function checkConnectivity() {
    const badge = document.getElementById('connection-badge');
    if (!badge) return;
    try {
        const response = await fetch(`${state.apiUrl}/status`, { method: 'GET', headers: { 'Accept': 'application/json' } });
        if (response.ok) {
            const data = await response.json();
            if (data.status === 'online') {
                state.isOnline = true;
                badge.textContent = 'Laravel API Connected';
                badge.className = 'badge badge-success';
            }
        }
    } catch (e) {
        state.isOnline = false;
        badge.textContent = 'Offline Mode (Local Storage)';
        badge.className = 'badge badge-warning';
    }
}

async function checkAuthentication(isLoginPage) {
    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/me`);
            if (resp.ok) {
                const data = await resp.json();
                if (data.authenticated && data.user) {
                    state.currentUser = data.user;
                    sessionStorage.setItem('apex_user', JSON.stringify(data.user));
                    if (data.csrf_token) {
                        sessionStorage.setItem('apex_csrf_token', data.csrf_token);
                    }
                    updateHeaderUserElements();
                    if (data.user && data.user.is_temporary_recovery) {
                        if (!window.location.pathname.endsWith('mandatory_change_password.php')) {
                            window.location.href = 'mandatory_change_password.php';
                        }
                        return;
                    }
                    if (isLoginPage) {
                        window.location.href = 'dashboard.php';
                    }
                    return;
                }
            }
        } catch (e) {
            console.warn('Authentication status check failed:', e);
        }
    }

    const sessionUser = sessionStorage.getItem('apex_user');
    if (sessionUser) {
        try {
            state.currentUser = JSON.parse(sessionUser);
            updateHeaderUserElements();
            if (isLoginPage) {
                window.location.href = 'dashboard.php';
            }
        } catch (e) {}
    } else {
        if (!isLoginPage) {
            window.location.href = 'index.php';
        }
    }
}

function updateHeaderUserElements() {
    if (!state.currentUser) return;
    const nameEl = document.getElementById('user-display-name');
    const avatarEl = document.getElementById('user-avatar');
    if (nameEl) nameEl.textContent = state.currentUser.name;
    if (avatarEl) avatarEl.textContent = state.currentUser.name.charAt(0);

    const headerAvatar = document.getElementById('header-user-avatar');
    const pAvatar = document.getElementById('profile-dropdown-avatar');
    const pName = document.getElementById('profile-dropdown-name');
    const pRole = document.getElementById('profile-dropdown-role');
    if (headerAvatar) headerAvatar.textContent = state.currentUser.name.charAt(0);
    if (pAvatar) pAvatar.textContent = state.currentUser.name.charAt(0);
    if (pName) pName.textContent = state.currentUser.name;
    if (pRole) pRole.textContent = state.currentUser.role || 'Super Admin';
}

function loadOfflineDatabase() {
    const productsKey = 'apex_db_products';
    const customersKey = 'apex_db_customers';
    const vendorsKey = 'apex_db_vendors';
    const transactionsKey = 'apex_db_transactions';
    const notificationsKey = 'apex_db_notifications';

    // Load from local storage or set to empty array
    state.db.products = JSON.parse(localStorage.getItem(productsKey)) || [];
    state.db.customers = JSON.parse(localStorage.getItem(customersKey)) || [];
    state.db.vendors = JSON.parse(localStorage.getItem(vendorsKey)) || [];
    state.db.transactions = JSON.parse(localStorage.getItem(transactionsKey)) || [];
    state.db.notifications = JSON.parse(localStorage.getItem(notificationsKey)) || [];

    let needsSave = false;

    // Seed default records if empty
    if (state.db.vendors.length === 0) {
        state.db.vendors = [
            { id: 1, company_name: 'Global Tech Distributors', contact_person: 'John Doe', phone: '+1-555-0199', email: 'sales@globaltech.com', address: '100 Silicon Blvd, California, USA', total_purchases: 12000.00, created_at: new Date().toISOString() },
            { id: 2, company_name: 'Nexus Office Supplies', contact_person: 'Sarah Connor', phone: '+1-555-0144', email: 'info@nexusoffice.com', address: '250 Stationery St, New York, USA', total_purchases: 1500.00, created_at: new Date().toISOString() }
        ];
        needsSave = true;
    }

    if (state.db.customers.length === 0) {
        state.db.customers = [
            { id: 1, name: 'Alex Rivera', phone: '+1-555-0188', email: 'alex.rivera@gmail.com', address: '789 Maple Ave, Brooklyn, NY', total_orders: 3, total_amount: 4500.00, last_purchase_date: '2026-05-18', created_at: new Date().toISOString() },
            { id: 2, name: 'Emily Watson', phone: '+1-555-0155', email: 'emily.w@yahoo.com', address: '456 Pine Road, Seattle, WA', total_orders: 1, total_amount: 800.00, last_purchase_date: '2026-05-19', created_at: new Date().toISOString() }
        ];
        needsSave = true;
    }

    if (state.db.products.length === 0) {
        state.db.products = [
            { id: 1, name: 'Latitude 5420 Laptop', category: 'Electronics', quantity: 12, purchase_price: 800.00, sale_price: 1200.00, profit: 400.00, vendor_id: 1, description: 'Dell Latitude 14-inch professional laptop.', created_at: new Date().toISOString() },
            { id: 2, name: 'Ergonomic Office Chair', category: 'Furniture', quantity: 4, purchase_price: 150.00, sale_price: 250.00, profit: 100.00, vendor_id: 2, description: 'High back breathable mesh office chair.', created_at: new Date().toISOString() },
            { id: 3, name: 'Logitech MX Master 3S', category: 'Accessories', quantity: 25, purchase_price: 60.00, sale_price: 100.00, profit: 40.00, vendor_id: 1, description: 'Performance wireless ergonomic mouse.', created_at: new Date().toISOString() }
        ];
        needsSave = true;
    }

    if (state.db.transactions.length === 0) {
        state.db.transactions = [
            { id: 1, product_id: 1, vendor_id: 1, customer_id: null, purchase_price: 800.00, sale_price: 1200.00, profit: 0, quantity: 15, transaction_date: '2026-05-10', status: 'purchase', created_at: new Date().toISOString() },
            { id: 2, product_id: 1, vendor_id: null, customer_id: 1, purchase_price: 800.00, sale_price: 1200.00, profit: 1200.00, quantity: 3, transaction_date: '2026-05-18', status: 'sale', created_at: new Date().toISOString() }
        ];
        needsSave = true;
    }

    if (state.db.notifications.length === 0) {
        state.db.notifications = [
            { id: 1, title: 'Low Stock Alert', message: 'Product "Ergonomic Office Chair" is low in stock. Current quantity: 4. Reorder suggested.', type: 'low_stock', transaction_id: null, is_read: false, created_at: new Date().toISOString() }
        ];
        needsSave = true;
    }

    if (needsSave) {
        saveOfflineDatabase();
    }
}

function saveOfflineDatabase() {
    localStorage.setItem('apex_db_products', JSON.stringify(state.db.products));
    localStorage.setItem('apex_db_customers', JSON.stringify(state.db.customers));
    localStorage.setItem('apex_db_vendors', JSON.stringify(state.db.vendors));
    localStorage.setItem('apex_db_transactions', JSON.stringify(state.db.transactions));
    localStorage.setItem('apex_db_notifications', JSON.stringify(state.db.notifications));
}

async function syncDatabaseFromServer() {
    try {
        const [pRes, cRes, vRes, tRes, nRes] = await Promise.all([
            fetch(`${state.apiUrl}/products`),
            fetch(`${state.apiUrl}/customers`),
            fetch(`${state.apiUrl}/vendors`),
            fetch(`${state.apiUrl}/transactions`),
            fetch(`${state.apiUrl}/notifications`)
        ]);

        if (pRes.ok) state.db.products = await pRes.json();
        if (cRes.ok) state.db.customers = await cRes.json();
        if (vRes.ok) state.db.vendors = await vRes.json();
        if (tRes.ok) state.db.transactions = await tRes.json();
        if (nRes.ok) state.db.notifications = await nRes.json();

        saveOfflineDatabase();
    } catch (e) {
        console.error('Failed to sync from database server, falling back to offline cache', e);
        loadOfflineDatabase();
    }
}

async function syncSettings() {
    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/settings`);
            const data = await resp.json();
            state.settings = data;
        } catch (e) {
            console.error('Failed to sync settings from server', e);
        }
    } else {
        const savedSettings = localStorage.getItem('apex_settings');
        if (savedSettings) {
            state.settings = JSON.parse(savedSettings);
        } else {
            localStorage.setItem('apex_settings', JSON.stringify(state.settings));
        }
    }
    
    // Set company details on layouts
    const logoImg = document.getElementById('sidebar-logo');
    const nameText = document.getElementById('sidebar-name');
    if (logoImg && state.settings.company_logo) {
        logoImg.src = state.settings.company_logo;
    }
    if (nameText) {
        nameText.textContent = state.settings.company_name;
    }
    
    applyTheme();
}

function applyTheme() {
    const isDark = state.settings.dark_mode === 'true';
    const body = document.body;
    const btnToggle = document.getElementById('btn-theme-toggle');

    if (isDark) {
        body.classList.add('dark-theme');
        body.classList.remove('light-theme');
        if (btnToggle) btnToggle.innerHTML = '<i data-lucide="moon"></i>';
    } else {
        body.classList.add('light-theme');
        body.classList.remove('dark-theme');
        if (btnToggle) btnToggle.innerHTML = '<i data-lucide="sun"></i>';
    }
    if (window.lucide && btnToggle) lucide.createIcons();
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    let iconName = 'check-circle';
    if (type === 'danger') iconName = 'alert-triangle';
    if (type === 'warning') iconName = 'alert-circle';
    if (type === 'info') iconName = 'info';

    toast.innerHTML = `
        <i data-lucide="${iconName}"></i>
        <div class="toast-content">
            <p>${message}</p>
        </div>
    `;
    container.appendChild(toast);
    lucide.createIcons();

    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s forwards';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('hide');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('hide');
    }
}

function initCommonUI() {
    // 1. Theme toggle button handler
    const btnTheme = document.getElementById('btn-theme-toggle');
    if (btnTheme) {
        btnTheme.addEventListener('click', async () => {
            state.settings.dark_mode = state.settings.dark_mode === 'true' ? 'false' : 'true';
            if (state.isOnline) {
                try {
                    await fetch(`${state.apiUrl}/settings`, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(state.settings)
                    });
                } catch (e) {
                    console.error('Failed to update server theme settings', e);
                }
            }
            localStorage.setItem('apex_settings', JSON.stringify(state.settings));
            applyTheme();
            showToast(`Theme updated.`);
        });
    }

    // 2. Logout handler
    const btnLogout = document.getElementById('btn-logout');
    if (btnLogout) {
        btnLogout.addEventListener('click', async () => {
            if (state.isOnline) {
                await fetch(`${state.apiUrl}/logout`, { method: 'POST' });
            }
            sessionStorage.removeItem('apex_user');
            window.location.href = 'logout.php';
        });
    }

    // 3. Notifications Dropdown toggler
    const bellBtn = document.getElementById('btn-notifications');
    const notifDropdown = document.getElementById('notifications-dropdown');
    if (bellBtn && notifDropdown) {
        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notifDropdown.classList.toggle('hide');
            loadNotificationsList();
        });
        document.addEventListener('click', () => {
            notifDropdown.classList.add('hide');
        });
        notifDropdown.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    }

    // 4. Modal Close triggers
    document.querySelectorAll('.btn-close-modal').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const modal = btn.closest('.modal-overlay');
            if (modal) modal.classList.add('hide');
        });
    });

    // 5. Mark notifications read
    const btnMarkAll = document.getElementById('btn-mark-all-read');
    if (btnMarkAll) {
        btnMarkAll.addEventListener('click', handleMarkAllNotificationsRead);
    }

    // 6. Sidebar Dropdown Navigation
    initSidebarDropdowns();

    // 7. Header Right Profile Dropdown
    initHeaderProfileDropdown();

    // 8. Mobile Bottom Navigation & More Options Sheet
    initMobileNavigation();
}

function ensureAuthModals() {
    const modal = document.getElementById('modal-change-password');
    if (modal) {
        modal.querySelectorAll('.btn-close-modal').forEach(btn => {
            btn.addEventListener('click', () => modal.classList.add('hide'));
        });

        // Initialize password visibility toggles inside the modal
        modal.querySelectorAll('.toggle-password-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const targetId = btn.getAttribute('data-target');
                const inp = document.getElementById(targetId);
                if (!inp) return;
                const isPassword = inp.getAttribute('type') === 'password';
                inp.setAttribute('type', isPassword ? 'text' : 'password');
                btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
                btn.setAttribute('title', isPassword ? 'Hide password' : 'Show password');

                const eye = btn.querySelector('.eye-icon');
                const eyeOff = btn.querySelector('.eye-off-icon');
                if (eye && eyeOff) {
                    eye.style.display = isPassword ? 'none' : 'block';
                    eyeOff.style.display = isPassword ? 'block' : 'none';
                }
                inp.focus();
            });
        });

        const cpForm = document.getElementById('form-change-password');
        if (cpForm && !cpForm.dataset.listenerAttached) {
            cpForm.dataset.listenerAttached = 'true';
            cpForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const curPass = document.getElementById('cp-current-password').value;
                const newPass = document.getElementById('cp-new-password').value;
                const confPass = document.getElementById('cp-confirm-password').value;
                const err = document.getElementById('cp-error');
                const submitBtn = document.getElementById('btn-submit-change-password') || cpForm.querySelector('button[type="submit"]');

                if (err) err.classList.add('hide');

                if (!curPass || !newPass || !confPass) {
                    if (err) {
                        err.textContent = 'Please fill in all password fields.';
                        err.classList.remove('hide');
                    }
                    return;
                }

                if (newPass.length < 8) {
                    if (err) {
                        err.textContent = 'New password must be at least 8 characters long.';
                        err.classList.remove('hide');
                    }
                    return;
                }

                if (newPass !== confPass) {
                    if (err) {
                        err.textContent = 'New passwords do not match.';
                        err.classList.remove('hide');
                    }
                    return;
                }

                if (curPass === newPass) {
                    if (err) {
                        err.textContent = 'New password cannot be the same as your current password.';
                        err.classList.remove('hide');
                    }
                    return;
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Updating...';
                }

                const csrfToken = document.getElementById('cp-csrf-token')?.value || sessionStorage.getItem('apex_csrf_token') || '';

                if (state.isOnline) {
                    try {
                        const resp = await fetch(`${state.apiUrl}/change-password`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({ current_password: curPass, new_password: newPass, csrf_token: csrfToken })
                        });
                        const data = await resp.json();
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Update Password';
                        }
                        if (data.success) {
                            modal.classList.add('hide');
                            cpForm.reset();
                            showToast(data.message || 'Password changed successfully!');
                        } else {
                            if (err) {
                                err.textContent = data.message || 'Failed to update password.';
                                err.classList.remove('hide');
                            }
                        }
                    } catch (e) {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Update Password';
                        }
                        if (err) {
                            err.textContent = 'Server connection error.';
                            err.classList.remove('hide');
                        }
                    }
                } else {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Update Password';
                    }
                    modal.classList.add('hide');
                    cpForm.reset();
                    showToast('Password updated (Offline Cache mode).');
                }
            });
        }
    }

    if (!document.getElementById('modal-forgot-password')) {
        const div = document.createElement('div');
        div.id = 'modal-forgot-password';
        div.className = 'modal-overlay hide';
        div.innerHTML = `
            <div class="modal-card">
                <div class="modal-header">
                    <h3>Forgot Password</h3>
                    <button type="button" class="btn-close-modal"><i data-lucide="x"></i></button>
                </div>
                <form id="form-forgot-password">
                    <div class="modal-body">
                        <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.25rem;">
                            Enter your administrator email address below to receive password reset assistance.
                        </p>
                        <div class="form-group">
                            <label for="fp-email">Administrator Email</label>
                            <input type="email" id="fp-email" required placeholder="admin@example.com" value="admin@example.com">
                        </div>
                        <div id="fp-message" class="badge badge-success hide" style="width: 100%; padding: 8px; font-size: 0.85rem; margin-top: 5px;"></div>
                        <div id="fp-error" class="error-alert hide"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary-outline btn-close-modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Reset Link</button>
                    </div>
                </form>
            </div>
        `;
        document.body.appendChild(div);

        div.querySelector('.btn-close-modal').addEventListener('click', () => div.classList.add('hide'));
        div.querySelector('button[type="button"].btn-close-modal').addEventListener('click', () => div.classList.add('hide'));

        const fpForm = document.getElementById('form-forgot-password');
        fpForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = document.getElementById('fp-email').value;
            const msg = document.getElementById('fp-message');
            const err = document.getElementById('fp-error');
            msg.classList.add('hide');
            err.classList.add('hide');

            if (state.isOnline) {
                try {
                    const resp = await fetch(`${state.apiUrl}/forgot-password`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ email })
                    });
                    const data = await resp.json();
                    if (data.success) {
                        msg.textContent = data.message;
                        msg.classList.remove('hide');
                        showToast('Password reset link sent to ' + email);
                        setTimeout(() => div.classList.add('hide'), 2000);
                    } else {
                        err.textContent = data.message || 'Error requesting reset.';
                        err.classList.remove('hide');
                    }
                } catch (e) {
                    err.textContent = 'Server connection error.';
                    err.classList.remove('hide');
                }
            } else {
                msg.textContent = 'Password reset instructions recorded (Offline Mode).';
                msg.classList.remove('hide');
                showToast('Reset email sent');
                setTimeout(() => div.classList.add('hide'), 2000);
            }
        });
    }

    if (window.lucide) {
        lucide.createIcons();
    }
}

function initHeaderProfileDropdown() {
    ensureAuthModals();

    const btn = document.getElementById('btn-header-profile');
    const dropdown = document.getElementById('header-profile-dropdown');
    const container = document.getElementById('header-profile-container');
    const notifDropdown = document.getElementById('notifications-dropdown');

    if (btn && dropdown) {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = dropdown.classList.contains('hide');
            if (notifDropdown) notifDropdown.classList.add('hide');

            if (isHidden) {
                dropdown.classList.remove('hide');
                if (container) container.classList.add('open');
            } else {
                dropdown.classList.add('hide');
                if (container) container.classList.remove('open');
            }
        });

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target) && !btn.contains(e.target)) {
                dropdown.classList.add('hide');
                if (container) container.classList.remove('open');
            }
        });
    }

    // Action items inside the profile dropdown
    const btnChangePass = document.getElementById('btn-profile-change-password');
    if (btnChangePass) {
        btnChangePass.addEventListener('click', () => {
            if (dropdown) dropdown.classList.add('hide');
            if (container) container.classList.remove('open');
            const modal = document.getElementById('modal-change-password');
            if (modal) {
                const form = document.getElementById('form-change-password');
                if (form) form.reset();
                const err = document.getElementById('cp-error');
                if (err) err.classList.add('hide');
                modal.classList.remove('hide');
            }
        });
    }

    const btnForgotPass = document.getElementById('btn-profile-forgot-password');
    if (btnForgotPass) {
        btnForgotPass.addEventListener('click', () => {
            if (dropdown) dropdown.classList.add('hide');
            if (container) container.classList.remove('open');
            window.location.href = 'forgot_password.php';
        });
    }

    const btnLogout = document.getElementById('btn-profile-logout');
    if (btnLogout) {
        btnLogout.addEventListener('click', async () => {
            if (state.isOnline) {
                try { await fetch(`${state.apiUrl}/logout`, { method: 'POST' }); } catch (e) {}
            }
            sessionStorage.removeItem('apex_user');
            window.location.href = 'logout.php';
        });
    }
}

function initSidebarDropdowns() {
    const menuGroups = document.querySelectorAll('.sidebar-menu .menu-group');
    if (!menuGroups || menuGroups.length === 0) return;

    const currentPath = window.location.pathname;
    const currentSearch = window.location.search;
    const currentHash = window.location.hash;
    const searchParams = new URLSearchParams(currentSearch);
    const actionParam = searchParams.get('action');
    const typeParam = searchParams.get('type');

    let activeItem = null;
    const allSubmenuLinks = document.querySelectorAll('.sidebar-menu .submenu-item');
    const allDirectLinks = document.querySelectorAll('.sidebar-menu > a.menu-item');

    // Remove any previously set active classes
    allDirectLinks.forEach(l => l.classList.remove('active'));
    allSubmenuLinks.forEach(l => l.classList.remove('active'));

    // Match submenu link with parameters/hashes first
    allSubmenuLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (!href) return;

        const [urlPart, hashPart] = href.split('#');
        const [filePart, queryPart] = urlPart.split('?');

        const fileMatches = currentPath.endsWith(filePart) || 
            (filePart.endsWith('.html') && currentPath.endsWith(filePart.replace('.html', '.php'))) ||
            (filePart.endsWith('.php') && currentPath.endsWith(filePart.replace('.php', '.html'))) ||
            ((filePart === 'index.html' || filePart === 'index.php') && (currentPath.endsWith('/') || currentPath.endsWith('index.html') || currentPath.endsWith('index.php')));

        if (fileMatches) {
            if (queryPart && currentSearch) {
                const linkParams = new URLSearchParams(queryPart);
                let paramsMatch = true;
                for (const [key, val] of linkParams.entries()) {
                    if (searchParams.get(key) !== val) {
                        paramsMatch = false;
                        break;
                    }
                }
                if (paramsMatch && !activeItem) {
                    activeItem = link;
                }
            } else if (hashPart && currentHash === '#' + hashPart) {
                if (!activeItem) activeItem = link;
            } else if (!queryPart && !hashPart && !currentSearch && !currentHash) {
                if (!activeItem) activeItem = link;
            }
        }
    });

    // Fallback: match by page file name in submenu
    if (!activeItem) {
        allSubmenuLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (!href) return;
            const baseFile = href.split('?')[0].split('#')[0];
            if (currentPath.endsWith(baseFile) && !activeItem) {
                activeItem = link;
            }
        });
    }

    // Check direct top-level links (like dashboard.html)
    if (!activeItem) {
        allDirectLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (href && (currentPath.endsWith(href) || 
                (href.endsWith('.html') && currentPath.endsWith(href.replace('.html', '.php'))) ||
                (href.endsWith('.php') && currentPath.endsWith(href.replace('.php', '.html'))) ||
                ((href === 'dashboard.html' || href === 'dashboard.php') && (currentPath.endsWith('/') || currentPath.endsWith('dashboard.html') || currentPath.endsWith('dashboard.php'))))) {
                activeItem = link;
            }
        });
    }

    // Apply active class and automatically expand parent group
    if (activeItem) {
        activeItem.classList.add('active');
        const parentGroup = activeItem.closest('.menu-group');
        if (parentGroup) {
            parentGroup.classList.add('open');
            const toggle = parentGroup.querySelector('.menu-toggle');
            if (toggle) toggle.setAttribute('aria-expanded', 'true');
        }
    }

    // Accordion Dropdown Interaction (Only one open at a time)
    menuGroups.forEach(group => {
        const toggle = group.querySelector('.menu-toggle');
        if (!toggle) return;

        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = group.classList.contains('open');

            // Collapse all other groups
            menuGroups.forEach(otherGroup => {
                otherGroup.classList.remove('open');
                const otherToggle = otherGroup.querySelector('.menu-toggle');
                if (otherToggle) otherToggle.setAttribute('aria-expanded', 'false');
            });

            // Toggle selected group
            if (!isOpen) {
                group.classList.add('open');
                toggle.setAttribute('aria-expanded', 'true');
            }
        });
    });

    // Contextual quick actions (e.g. ?action=add)
    if (actionParam === 'add') {
        if (currentPath.endsWith('products.html') || currentPath.endsWith('products.php')) {
            const btn = document.getElementById('btn-add-product');
            if (btn) setTimeout(() => btn.click(), 150);
        } else if (currentPath.endsWith('customers.html') || currentPath.endsWith('customers.php')) {
            const btn = document.getElementById('btn-add-customer');
            if (btn) setTimeout(() => btn.click(), 150);
        } else if (currentPath.endsWith('vendors.html') || currentPath.endsWith('vendors.php')) {
            const btn = document.getElementById('btn-add-vendor');
            if (btn) setTimeout(() => btn.click(), 150);
        }
    } else if (typeParam) {
        const filter = document.getElementById('transaction-status-filter');
        if (filter && (typeParam === 'sale' || typeParam === 'purchase')) {
            filter.value = typeParam;
            filter.dispatchEvent(new Event('change'));
        }
        const repType = document.getElementById('report-type');
        if (repType) {
            if (typeParam === 'sales') repType.value = 'sales_report';
            else if (typeParam === 'purchases') repType.value = 'purchases_report';
            else if (typeParam === 'stock') repType.value = 'product_only';
            else if (typeParam === 'profit') repType.value = 'profit_report';
            repType.dispatchEvent(new Event('change'));
        }
    }

    // Refresh Lucide icons
    if (window.lucide) {
        lucide.createIcons();
    }
}

function updateNotificationCountBadge() {
    const badge = document.getElementById('notification-count');
    if (!badge) return;
    const unread = state.db.notifications.filter(n => !n.is_read).length;
    if (unread > 0) {
        badge.textContent = unread;
        badge.classList.remove('hide');
    } else {
        badge.classList.add('hide');
    }
}

function loadNotificationsList() {
    const list = document.getElementById('notifications-list');
    if (!list) return;
    list.innerHTML = '';

    if (state.db.notifications.length === 0) {
        list.innerHTML = '<div style="padding:1.5rem; text-align:center; color:var(--text-muted); font-size:0.8rem;">No notifications.</div>';
        return;
    }

    state.db.notifications.forEach(n => {
        const item = document.createElement('div');
        item.className = `notification-item ${n.is_read ? '' : 'unread'}`;
        item.onclick = () => handleNotificationClick(n.id);

        let iconName = 'bell';
        if (n.type === 'low_stock' || n.type === 'out_of_stock') iconName = 'alert-triangle';
        if (n.type === 'new_sale') iconName = 'shopping-cart';
        if (n.type === 'new_purchase') iconName = 'package';

        item.innerHTML = `
            <div class="notification-item-icon ${n.type}">
                <i data-lucide="${iconName}"></i>
            </div>
            <div class="notification-item-content">
                <div class="notification-item-title">${n.title}</div>
                <div class="notification-item-msg">${n.message}</div>
                <div class="notification-item-time">${new Date(n.created_at).toLocaleTimeString()}</div>
            </div>
            <button class="btn-delete-notification" onclick="event.stopPropagation(); deleteNotification(${n.id});">
                <i data-lucide="x" style="width:12px; height:12px;"></i>
            </button>
        `;
        list.appendChild(item);
    });
    lucide.createIcons();
}

function handleNotificationClick(id) {
    const notif = state.db.notifications.find(n => n.id === id);
    if (notif) {
        notif.is_read = true;
        saveOfflineDatabase();
        updateNotificationCountBadge();
        loadNotificationsList();
    }
}

function handleMarkAllNotificationsRead() {
    state.db.notifications.forEach(n => n.is_read = true);
    saveOfflineDatabase();
    updateNotificationCountBadge();
    loadNotificationsList();
    showToast('All notifications marked read.');
}

function deleteNotification(id) {
    const idx = state.db.notifications.findIndex(n => n.id === id);
    if (idx !== -1) {
        state.db.notifications.splice(idx, 1);
        saveOfflineDatabase();
        updateNotificationCountBadge();
        loadNotificationsList();
        showToast('Notification deleted.');
    }
}

function triggerLowStockNotification(prod) {
    const id = state.db.notifications.length > 0 ? Math.max(...state.db.notifications.map(n => n.id)) + 1 : 1;
    const isOut = prod.quantity === 0;
    state.db.notifications.unshift({
        id: id,
        title: isOut ? 'Out of Stock Warning' : 'Low Stock Warning',
        message: `Product "${prod.name}" has ${prod.quantity} items left. Reorder immediately.`,
        type: isOut ? 'out_of_stock' : 'low_stock',
        transaction_id: null,
        is_read: false,
        created_at: new Date().toISOString()
    });
}

function confirmDeleteRecord(type, id) {
    state.activeDeleteTarget = { type, id };
    openModal('modal-delete');
}

async function handleRecordDelete() {
    if (!state.activeDeleteTarget) return;
    const { type, id } = state.activeDeleteTarget;

    if (state.isOnline) {
        try {
            await fetch(`${state.apiUrl}/${type}s/${id}`, { method: 'DELETE' });
        } catch (e) {
            console.error('Failed to delete on server', e);
        }
    }

    if (type === 'product') {
        state.db.products = state.db.products.filter(p => p.id != id);
        // Remove transactions and notifications referencing this product
        state.db.transactions = state.db.transactions.filter(t => t.product_id != id);
        state.db.notifications = state.db.notifications.filter(n => {
            if (!n.transaction_id) return true;
            return state.db.transactions.some(t => t.id === n.transaction_id);
        });
        saveOfflineDatabase();
        closeModal('modal-delete');
        updateNotificationCountBadge();
        if (window.loadProductsData) loadProductsData();
    } else if (type === 'customer') {
        state.db.customers = state.db.customers.filter(c => c.id != id);
        // Nullify customer_id on their transactions (preserve the ledger, just unlink)
        state.db.transactions.forEach(t => { if (t.customer_id == id) t.customer_id = null; });
        saveOfflineDatabase();
        closeModal('modal-delete');
        if (window.loadCustomersData) loadCustomersData();
    } else if (type === 'vendor') {
        state.db.vendors = state.db.vendors.filter(v => v.id != id);
        // Nullify vendor_id on their transactions (preserve the ledger, just unlink)
        state.db.transactions.forEach(t => { if (t.vendor_id == id) t.vendor_id = null; });
        saveOfflineDatabase();
        closeModal('modal-delete');
        if (window.loadVendorsData) loadVendorsData();
    }
    showToast(`${type.charAt(0).toUpperCase() + type.slice(1)} deleted successfully.`);
    state.activeDeleteTarget = null;
}

function initMobileNavigation() {
    const btnMore = document.getElementById('btn-mobile-more');
    const sheet = document.getElementById('mobile-more-sheet');
    const overlay = document.getElementById('mobile-more-overlay');
    const btnClose = document.getElementById('btn-close-more-sheet');

    function openMoreSheet() {
        if (!sheet || !overlay) return;
        sheet.classList.remove('hide');
        overlay.classList.remove('hide');
        void sheet.offsetWidth; // Force reflow
        sheet.classList.add('active');
        overlay.classList.add('active');
        if (btnMore) {
            btnMore.setAttribute('aria-expanded', 'true');
            btnMore.classList.add('active');
        }
        document.body.classList.add('sheet-open');
    }

    function closeMoreSheet() {
        if (!sheet || !overlay) return;
        sheet.classList.remove('active');
        overlay.classList.remove('active');
        if (btnMore) {
            btnMore.setAttribute('aria-expanded', 'false');
            const path = window.location.pathname;
            const isMorePage = path.includes('customers') || path.includes('vendors') || path.includes('reports');
            if (!isMorePage) {
                btnMore.classList.remove('active');
            }
        }
        document.body.classList.remove('sheet-open');
        setTimeout(() => {
            if (!sheet.classList.contains('active')) {
                sheet.classList.add('hide');
                overlay.classList.add('hide');
            }
        }, 300);
    }

    if (btnMore) {
        btnMore.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (sheet && sheet.classList.contains('active')) {
                closeMoreSheet();
            } else {
                openMoreSheet();
            }
        });
    }

    if (btnClose) {
        btnClose.addEventListener('click', (e) => {
            e.preventDefault();
            closeMoreSheet();
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            closeMoreSheet();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (sheet && sheet.classList.contains('active')) {
                closeMoreSheet();
            }
            const profileDropdown = document.getElementById('header-profile-dropdown');
            if (profileDropdown && !profileDropdown.classList.contains('hide')) {
                profileDropdown.classList.add('hide');
                const container = document.getElementById('header-profile-container');
                if (container) container.classList.remove('open');
            }
            const cpModal = document.getElementById('modal-change-password');
            if (cpModal && !cpModal.classList.contains('hide')) {
                cpModal.classList.add('hide');
            }
        }
    });

    if (window.lucide) {
        lucide.createIcons();
    }
}
