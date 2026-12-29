/**
 * Super Admin Management Panel JavaScript
 * Apex Inventory Management System — Phase 3
 */

const adminState = {
    csrfToken: '',
    currentBusPage: 1,
    currentUsersPage: 1,
    currentLogsPage: 1,
    busFilterStatus: '',
    userFilterRole: '',
    userFilterStatus: ''
};

document.addEventListener('DOMContentLoaded', () => {
    // Read CSRF Token from meta tag or window
    const metaCsrf = document.querySelector('meta[name="csrf-token"]');
    if (metaCsrf) {
        adminState.csrfToken = metaCsrf.getAttribute('content');
    }

    initAdminSidebar();
    initAdminModals();

    // Check which page is loaded
    if (document.getElementById('admin-stats-container')) {
        loadDashboardStats();
    }
    if (document.getElementById('table-admin-businesses')) {
        loadBusinesses();
        initBusinessListeners();
    }
    if (document.getElementById('table-admin-users')) {
        loadUsers();
        initUserListeners();
    }
    if (document.getElementById('table-admin-logs')) {
        loadLogs();
        initLogListeners();
    }
});

/* -------------------------------------------------------------
 * SIDEBAR & HEADER TOGGLES
 * ------------------------------------------------------------- */
function initAdminSidebar() {
    // Menu toggles
    document.querySelectorAll('.menu-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const group = btn.closest('.menu-group');
            if (group) {
                const isOpen = group.classList.contains('open');
                // Close other groups
                document.querySelectorAll('.menu-group').forEach(g => {
                    if (g !== group) {
                        g.classList.remove('open');
                        const toggle = g.querySelector('.menu-toggle');
                        if (toggle) toggle.setAttribute('aria-expanded', 'false');
                    }
                });
                group.classList.toggle('open');
                btn.setAttribute('aria-expanded', !isOpen);
            }
        });
    });

    // Profile dropdown toggle
    const profileBtn = document.getElementById('btn-header-profile');
    const profileDropdown = document.getElementById('header-profile-dropdown');
    if (profileBtn && profileDropdown) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('hide');
        });

        document.addEventListener('click', (e) => {
            if (!profileBtn.contains(e.target) && !profileDropdown.contains(e.target)) {
                profileDropdown.classList.add('hide');
            }
        });
    }

    // Mobile More sheet toggle
    const mobileMoreBtn = document.getElementById('btn-admin-mobile-more');
    const mobileMoreSheet = document.getElementById('admin-more-sheet');
    const mobileMoreOverlay = document.getElementById('admin-more-overlay');
    const closeSheetBtn = document.getElementById('btn-close-admin-sheet');

    function openMobileSheet() {
        if (mobileMoreSheet && mobileMoreOverlay) {
            mobileMoreSheet.classList.remove('hide');
            mobileMoreOverlay.classList.remove('hide');
        }
    }

    function closeMobileSheet() {
        if (mobileMoreSheet && mobileMoreOverlay) {
            mobileMoreSheet.classList.add('hide');
            mobileMoreOverlay.classList.add('hide');
        }
    }

    if (mobileMoreBtn) mobileMoreBtn.addEventListener('click', openMobileSheet);
    if (closeSheetBtn) closeSheetBtn.addEventListener('click', closeMobileSheet);
    if (mobileMoreOverlay) mobileMoreOverlay.addEventListener('click', closeMobileSheet);

    const sheetAddBus = document.getElementById('btn-mobile-sheet-add-business');
    if (sheetAddBus) {
        sheetAddBus.addEventListener('click', () => {
            closeMobileSheet();
            openModal('modal-add-business');
        });
    }

    const sideAddBus = document.getElementById('btn-sidebar-add-business');
    if (sideAddBus) {
        sideAddBus.addEventListener('click', () => {
            openModal('modal-add-business');
        });
    }
}

/* -------------------------------------------------------------
 * DASHBOARD STATS
 * ------------------------------------------------------------- */
async function loadDashboardStats() {
    try {
        const resp = await fetch('api/admin/stats');
        if (!resp.ok) return;
        const res = await resp.json();
        if (res.success && res.stats) {
            document.getElementById('stat-total-businesses').textContent = res.stats.total_businesses || 0;
            document.getElementById('stat-active-businesses').textContent = res.stats.active_businesses || 0;
            document.getElementById('stat-pending-businesses').textContent = res.stats.pending_businesses || 0;
            document.getElementById('stat-suspended-businesses').textContent = res.stats.suspended_businesses || 0;
            document.getElementById('stat-total-users').textContent = res.stats.total_users || 0;
            document.getElementById('stat-business-owners').textContent = res.stats.total_business_owners || 0;

            renderRecentBusinesses(res.recent_businesses || []);
            renderRecentLogs(res.recent_logs || []);
        }
    } catch (e) {
        console.error('Failed to load admin stats:', e);
    }
}

function renderRecentBusinesses(list) {
    const tbody = document.getElementById('tbody-recent-businesses');
    if (!tbody) return;
    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="padding:24px;color:#94a3b8;">No registered businesses yet.</td></tr>';
        return;
    }

    tbody.innerHTML = list.map(b => `
        <tr>
            <td>
                <strong>${escapeHtml(b.business_name)}</strong>
                <div style="font-size:0.75rem;color:#64748b;">${escapeHtml(b.business_email || b.owner_email || 'No email')}</div>
            </td>
            <td>${escapeHtml(b.owner_name || 'Pending Onboarding')}</td>
            <td>${escapeHtml(b.currency || '$')}</td>
            <td>${getStatusBadge(b.status)}</td>
            <td>
                <a href="admin_businesses.php?id=${b.id}" class="btn-sm btn-outline">View</a>
            </td>
        </tr>
    `).join('');
    if (window.lucide) lucide.createIcons();
}

function renderRecentLogs(list) {
    const container = document.getElementById('recent-logs-list');
    if (!container) return;
    if (list.length === 0) {
        container.innerHTML = '<div style="padding:24px;text-align:center;color:#94a3b8;">No administrative activity logged yet.</div>';
        return;
    }

    container.innerHTML = list.map(l => `
        <div class="log-item" style="padding:12px 16px;border-bottom:1px solid #f1f5f9;display:flex;align-items:flex-start;gap:12px;">
            <div style="background:#e0e7ff;color:#4338ca;padding:6px;border-radius:8px;font-size:0.8rem;margin-top:2px;">
                <i data-lucide="shield-alert" style="width:16px;height:16px;"></i>
            </div>
            <div style="flex:1;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-weight:600;font-size:0.88rem;color:#1e293b;">${formatAction(l.action)}</span>
                    <span style="font-size:0.75rem;color:#94a3b8;">${escapeHtml(l.created_at)}</span>
                </div>
                <p style="margin:4px 0 0;font-size:0.82rem;color:#64748b;">${escapeHtml(l.details || '')}</p>
                <div style="font-size:0.72rem;color:#94a3b8;margin-top:2px;">By ${escapeHtml(l.admin_name || 'Admin')} &bull; IP: ${escapeHtml(l.ip_address || 'Unknown')}</div>
            </div>
        </div>
    `).join('');
    if (window.lucide) lucide.createIcons();
}

/* -------------------------------------------------------------
 * BUSINESS MANAGEMENT
 * ------------------------------------------------------------- */
function initBusinessListeners() {
    const searchInput = document.getElementById('search-business');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                adminState.currentBusPage = 1;
                loadBusinesses();
            }, 300);
        });
    }

    const filterStatus = document.getElementById('filter-business-status');
    if (filterStatus) {
        filterStatus.addEventListener('change', () => {
            adminState.busFilterStatus = filterStatus.value;
            adminState.currentBusPage = 1;
            loadBusinesses();
        });
    }

    const btnOpenAdd = document.getElementById('btn-open-add-business');
    if (btnOpenAdd) {
        btnOpenAdd.addEventListener('click', () => openModal('modal-add-business'));
    }

    const formAddBus = document.getElementById('form-add-business');
    if (formAddBus) {
        formAddBus.addEventListener('submit', handleAddBusinessSubmit);
    }

    const formEditBus = document.getElementById('form-edit-business');
    if (formEditBus) {
        formEditBus.addEventListener('submit', handleEditBusinessSubmit);
    }

    const formStatusBus = document.getElementById('form-status-business');
    if (formStatusBus) {
        formStatusBus.addEventListener('submit', handleStatusChangeSubmit);
    }

    const formInviteBus = document.getElementById('form-invite-business');
    if (formInviteBus) {
        formInviteBus.addEventListener('submit', handleInviteSubmit);
    }
}

async function loadBusinesses() {
    const tbody = document.getElementById('tbody-admin-businesses');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="padding:32px;color:#94a3b8;">Loading registered businesses...</td></tr>';

    const search = document.getElementById('search-business')?.value || '';
    const status = adminState.busFilterStatus || document.getElementById('filter-business-status')?.value || '';
    const page = adminState.currentBusPage || 1;

    try {
        const url = `api/admin/businesses?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}&page=${page}&limit=10`;
        const resp = await fetch(url);
        const res = await resp.json();

        if (res.success && Array.isArray(res.data)) {
            if (res.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="padding:32px;color:#94a3b8;">No matching businesses found.</td></tr>';
                renderPagination('business-pagination', res.pagination, (p) => {
                    adminState.currentBusPage = p;
                    loadBusinesses();
                });
                return;
            }

            tbody.innerHTML = res.data.map(b => {
                const ownerDisplay = b.assigned_owner_name 
                    ? `<strong>${escapeHtml(b.assigned_owner_name)}</strong><br><small style="color:#64748b;">${escapeHtml(b.assigned_owner_email)}</small>`
                    : `<span class="badge badge-warning">Pending Onboarding</span><br><small style="color:#64748b;">${escapeHtml(b.owner_email || 'No email')}</small>`;

                const inviteBtn = b.latest_invitation_status === 'pending'
                    ? `<button type="button" class="btn-sm btn-outline" onclick="openInviteModal(${b.id}, '${escapeHtml(b.business_name)}', '${escapeHtml(b.owner_email || '')}', '${escapeHtml(b.owner_name || '')}', 'resend')" title="Resend Invitation"><i data-lucide="rotate-cw"></i></button>`
                    : `<button type="button" class="btn-sm btn-outline" onclick="openInviteModal(${b.id}, '${escapeHtml(b.business_name)}', '${escapeHtml(b.owner_email || '')}', '${escapeHtml(b.owner_name || '')}', 'invite')" title="Send Invitation"><i data-lucide="mail"></i></button>`;

                return `
                    <tr>
                        <td>
                            <strong>${escapeHtml(b.business_name)}</strong>
                            <div style="font-size:0.75rem;color:#64748b;">${escapeHtml(b.business_email || b.owner_email || '')}</div>
                        </td>
                        <td>${ownerDisplay}</td>
                        <td>${getOnboardingBadge(b.onboarding_status)}</td>
                        <td>${getInvitationBadge(b.latest_invitation_status, b.latest_delivery_status)}</td>
                        <td>${getStatusBadge(b.status)}</td>
                        <td>
                            <div class="action-buttons-group">
                                <button type="button" class="btn-sm btn-outline" onclick="viewBusinessDetails(${b.id})" title="View Details">
                                    <i data-lucide="eye"></i>
                                </button>
                                <button type="button" class="btn-sm btn-outline" onclick="openEditBusiness(${b.id})" title="Edit Information">
                                    <i data-lucide="edit-3"></i>
                                </button>
                                ${inviteBtn}
                                ${b.status === 'suspended' ? `
                                    <button type="button" class="btn-sm btn-success" onclick="openStatusModal(${b.id}, 'reactivate', '${escapeHtml(b.business_name)}')" title="Reactivate Business">
                                        <i data-lucide="check"></i>
                                    </button>
                                ` : `
                                    <button type="button" class="btn-sm btn-danger" onclick="openStatusModal(${b.id}, 'suspend', '${escapeHtml(b.business_name)}')" title="Suspend Business">
                                        <i data-lucide="ban"></i>
                                    </button>
                                `}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            renderPagination('business-pagination', res.pagination, (p) => {
                adminState.currentBusPage = p;
                loadBusinesses();
            });

            if (window.lucide) lucide.createIcons();
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger" style="padding:24px;">Failed to load businesses. Please retry.</td></tr>';
    }
}

async function handleAddBusinessSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-submit-add-business');
    if (btn) btn.disabled = true;

    const sendInviteBox = document.getElementById('add-business-send-invite');
    const payload = {
        business_name: document.getElementById('add-business-name').value.trim(),
        owner_name: document.getElementById('add-business-owner-name').value.trim(),
        owner_email: document.getElementById('add-business-owner-email').value.trim(),
        business_phone: document.getElementById('add-business-phone').value.trim(),
        business_address: document.getElementById('add-business-address').value.trim(),
        currency: document.getElementById('add-business-currency').value.trim() || '$',
        timezone: document.getElementById('add-business-timezone').value.trim() || 'UTC',
        send_invitation: sendInviteBox ? sendInviteBox.checked : true
    };

    try {
        const resp = await fetch('api/admin/businesses', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();

        if (res.success) {
            closeModal('modal-add-business');
            document.getElementById('form-add-business').reset();
            showAdminToast(res.message || 'Business registered successfully!', 'success');
            loadBusinesses();
        } else {
            showAdminToast(res.message || 'Failed to add business.', 'danger');
        }
    } catch (err) {
        showAdminToast('Network communication error.', 'danger');
    } finally {
        if (btn) btn.disabled = false;
    }
}

async function viewBusinessDetails(id) {
    try {
        const resp = await fetch(`api/admin/businesses/${id}`);
        const res = await resp.json();
        if (!res.success) {
            showAdminToast('Business not found.', 'danger');
            return;
        }

        const b = res.business;
        const counts = res.counts || {};
        const members = res.members || [];

        document.getElementById('v-bus-name').textContent = b.business_name;
        document.getElementById('v-bus-status').innerHTML = getStatusBadge(b.status);
        document.getElementById('v-bus-email').textContent = b.business_email || b.owner_email || 'Not specified';
        document.getElementById('v-bus-phone').textContent = b.business_phone || 'None';
        document.getElementById('v-bus-address').textContent = b.business_address || 'None';
        document.getElementById('v-bus-currency').textContent = b.currency || '$';
        document.getElementById('v-bus-timezone').textContent = b.timezone || 'UTC';
        document.getElementById('v-bus-created').textContent = b.created_at || 'N/A';

        document.getElementById('v-bus-owner-name').textContent = b.assigned_owner_name || b.owner_name || 'Pending Onboarding';
        document.getElementById('v-bus-owner-email').textContent = b.assigned_owner_email || b.owner_email || 'None';

        document.getElementById('v-bus-count-prods').textContent = counts.products || 0;
        document.getElementById('v-bus-count-custs').textContent = counts.customers || 0;
        document.getElementById('v-bus-count-vends').textContent = counts.vendors || 0;
        document.getElementById('v-bus-count-tx').textContent = counts.transactions || 0;

        const mList = document.getElementById('v-bus-members-list');
        if (mList) {
            if (members.length === 0) {
                mList.innerHTML = '<div style="color:#94a3b8;font-size:0.85rem;padding:8px 0;">No active members yet. Awaiting Phase 4 onboarding.</div>';
            } else {
                mList.innerHTML = members.map(m => `
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                        <div>
                            <strong>${escapeHtml(m.name)}</strong> <small style="color:#64748b;">(${escapeHtml(m.email)})</small>
                        </div>
                        <div>
                            <span class="badge badge-primary">${escapeHtml(m.role)}</span>
                            <span class="badge ${m.membership_status === 'active' ? 'badge-success' : 'badge-danger'}">${escapeHtml(m.membership_status)}</span>
                        </div>
                    </div>
                `).join('');
            }
        }

        // Render Invitations & Onboarding History (Phase 4)
        const invList = document.getElementById('v-bus-invitations-list');
        const sendBtn = document.getElementById('v-btn-send-invitation');
        if (sendBtn) {
            sendBtn.onclick = () => {
                closeModal('modal-view-business');
                openInviteModal(b.id, b.business_name, b.owner_email || '', b.owner_name || '', 'invite');
            };
        }

        const invitations = res.invitations || [];
        if (invList) {
            if (invitations.length === 0) {
                invList.innerHTML = '<div style="color:#94a3b8;font-size:0.85rem;padding:8px 0;">No invitations sent yet. Click "Send Invite" above.</div>';
            } else {
                invList.innerHTML = invitations.map(inv => `
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f1f5f9;font-size:0.82rem;">
                        <div>
                            <strong>${escapeHtml(inv.invited_email)}</strong>
                            <div style="color:#64748b;font-size:0.75rem;">Sent: ${escapeHtml(inv.created_at || 'N/A')} &bull; Expires: ${escapeHtml(inv.expires_at || 'N/A')}</div>
                            ${inv.delivery_error ? `<div style="color:#ef4444;font-size:0.72rem;">Delivery error: ${escapeHtml(inv.delivery_error)}</div>` : ''}
                        </div>
                        <div style="display:flex;align-items:center;gap:6px;">
                            ${getInvitationBadge(inv.status, inv.delivery_status)}
                            ${inv.status === 'pending' ? `
                                <button type="button" class="btn-sm btn-outline text-danger" onclick="revokeInvitationAction(${b.id})" title="Revoke Invitation" style="padding:2px 6px;">
                                    <i data-lucide="x-circle" style="width:14px;height:14px;"></i>
                                </button>
                            ` : ''}
                        </div>
                    </div>
                `).join('');
            }
        }

        openModal('modal-view-business');
        if (window.lucide) lucide.createIcons();
    } catch (e) {
        showAdminToast('Failed to load business details.', 'danger');
    }
}

async function openEditBusiness(id) {
    try {
        const resp = await fetch(`api/admin/businesses/${id}`);
        const res = await resp.json();
        if (!res.success) return;

        const b = res.business;
        document.getElementById('edit-bus-id').value = b.id;
        document.getElementById('edit-bus-name').value = b.business_name;
        document.getElementById('edit-bus-phone').value = b.business_phone || '';
        document.getElementById('edit-bus-address').value = b.business_address || '';
        document.getElementById('edit-bus-currency').value = b.currency || '$';
        document.getElementById('edit-bus-timezone').value = b.timezone || 'UTC';

        openModal('modal-edit-business');
    } catch (e) {
        showAdminToast('Could not load edit form.', 'danger');
    }
}

async function handleEditBusinessSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('edit-bus-id').value;
    const payload = {
        business_name: document.getElementById('edit-bus-name').value.trim(),
        business_phone: document.getElementById('edit-bus-phone').value.trim(),
        business_address: document.getElementById('edit-bus-address').value.trim(),
        currency: document.getElementById('edit-bus-currency').value.trim(),
        timezone: document.getElementById('edit-bus-timezone').value.trim()
    };

    try {
        const resp = await fetch(`api/admin/businesses/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();
        if (res.success) {
            closeModal('modal-edit-business');
            showAdminToast(res.message || 'Business updated.', 'success');
            loadBusinesses();
        } else {
            showAdminToast(res.message || 'Update failed.', 'danger');
        }
    } catch (e) {
        showAdminToast('Communication error.', 'danger');
    }
}

function openStatusModal(id, action, name) {
    document.getElementById('status-bus-id').value = id;
    document.getElementById('status-bus-action').value = action;
    document.getElementById('status-bus-target-name').textContent = name;
    document.getElementById('status-action-name').textContent = (action === 'suspend') ? 'Suspend' : 'Reactivate';
    
    const reasonContainer = document.getElementById('status-reason-group');
    if (reasonContainer) {
        reasonContainer.style.display = (action === 'suspend') ? 'block' : 'none';
    }

    openModal('modal-status-business');
}

async function handleStatusChangeSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('status-bus-id').value;
    const action = document.getElementById('status-bus-action').value;
    const reason = document.getElementById('status-bus-reason')?.value || '';

    try {
        const resp = await fetch(`api/admin/businesses/${id}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            },
            body: JSON.stringify({ action, reason })
        });
        const res = await resp.json();
        if (res.success) {
            closeModal('modal-status-business');
            showAdminToast(res.message || 'Status updated.', 'success');
            loadBusinesses();
        } else {
            showAdminToast(res.message || 'Failed to update status.', 'danger');
        }
    } catch (e) {
        showAdminToast('Network error.', 'danger');
    }
}

/* -------------------------------------------------------------
 * USER & OWNER MANAGEMENT
 * ------------------------------------------------------------- */
function initUserListeners() {
    const searchInput = document.getElementById('search-user');
    if (searchInput) {
        let timer;
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                adminState.currentUsersPage = 1;
                loadUsers();
            }, 300);
        });
    }

    const filterRole = document.getElementById('filter-user-role');
    if (filterRole) {
        filterRole.addEventListener('change', () => {
            adminState.userFilterRole = filterRole.value;
            adminState.currentUsersPage = 1;
            loadUsers();
        });
    }

    const filterStatus = document.getElementById('filter-user-status');
    if (filterStatus) {
        filterStatus.addEventListener('change', () => {
            adminState.userFilterStatus = filterStatus.value;
            adminState.currentUsersPage = 1;
            loadUsers();
        });
    }

    const formUserStatus = document.getElementById('form-user-status');
    if (formUserStatus) {
        formUserStatus.addEventListener('submit', handleUserStatusSubmit);
    }

    const formGenTemp = document.getElementById('form-gen-temp-password');
    if (formGenTemp) {
        formGenTemp.addEventListener('submit', handleGenTempPasswordSubmit);
    }

    const btnCopyPw = document.getElementById('btn-copy-temp-pw');
    if (btnCopyPw) {
        btnCopyPw.addEventListener('click', copyTempPasswordToClipboard);
    }
}

function getTempRecoveryBadge(status, expiresAt) {
    if (status === 'pending') {
        return `<span class="badge badge-warning" title="Expires: ${escapeHtml(expiresAt || '')}">Active (24h)</span>`;
    }
    if (status === 'verified') {
        return `<span class="badge badge-info" title="OTP Verified">Verified (OTP)</span>`;
    }
    return `<span class="badge badge-secondary" style="opacity:0.5;">None</span>`;
}

async function loadUsers() {
    const tbody = document.getElementById('tbody-admin-users');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="padding:32px;color:#94a3b8;">Loading users and business owners...</td></tr>';

    const search = document.getElementById('search-user')?.value || '';
    const role   = adminState.userFilterRole || document.getElementById('filter-user-role')?.value || '';
    const status = adminState.userFilterStatus || document.getElementById('filter-user-status')?.value || '';
    const page   = adminState.currentUsersPage || 1;

    try {
        const url = `api/admin/users?search=${encodeURIComponent(search)}&role=${encodeURIComponent(role)}&status=${encodeURIComponent(status)}&page=${page}&limit=10`;
        const resp = await fetch(url);
        const res = await resp.json();

        if (res.success && Array.isArray(res.data)) {
            if (res.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="padding:32px;color:#94a3b8;">No matching users found.</td></tr>';
                renderPagination('user-pagination', res.pagination, (p) => {
                    adminState.currentUsersPage = p;
                    loadUsers();
                });
                return;
            }

            tbody.innerHTML = res.data.map(u => `
                <tr>
                    <td>
                        <strong>${escapeHtml(u.name)}</strong>
                        <div style="font-size:0.75rem;color:#64748b;">${escapeHtml(u.email)}</div>
                    </td>
                    <td>
                        <span class="badge ${u.platform_role === 'super_admin' ? 'badge-primary' : 'badge-secondary'}">
                            ${escapeHtml(u.platform_role)}
                        </span>
                    </td>
                    <td>${escapeHtml(u.businesses_summary || 'No Active Membership')}</td>
                    <td>${getStatusBadge(u.account_status || 'active')}</td>
                    <td>${getTempRecoveryBadge(u.active_temp_status, u.active_temp_expires_at)}</td>
                    <td>${escapeHtml(u.created_at ? u.created_at.split(' ')[0] : 'N/A')}</td>
                    <td>
                        <div class="action-buttons-group">
                            <button type="button" class="btn-sm btn-outline" onclick="viewUserDetails(${u.id})" title="View Profile Details">
                                <i data-lucide="eye"></i>
                            </button>
                            <button type="button" class="btn-sm btn-outline" onclick="openUserStatusModal(${u.id}, '${escapeHtml(u.name)}', '${u.account_status || 'active'}')" title="Change Account Status">
                                <i data-lucide="shield-alert"></i>
                            </button>
                            ${u.platform_role !== 'super_admin' ? `
                                <button type="button" class="btn-sm btn-outline text-primary" onclick="openGenTempPasswordModal(${u.id}, '${escapeHtml(u.name)}', '${escapeHtml(u.email)}')" title="Generate 24h Temporary Password">
                                    <i data-lucide="key-round"></i>
                                </button>
                            ` : ''}
                            ${u.active_temp_status ? `
                                <button type="button" class="btn-sm btn-outline text-danger" onclick="revokeTempPassword(${u.id}, '${escapeHtml(u.name)}')" title="Revoke Active Temporary Password">
                                    <i data-lucide="x-circle"></i>
                                </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');

            renderPagination('user-pagination', res.pagination, (p) => {
                adminState.currentUsersPage = p;
                loadUsers();
            });

            if (window.lucide) lucide.createIcons();
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger" style="padding:24px;">Failed to load user records.</td></tr>';
    }
}

async function viewUserDetails(id) {
    try {
        const resp = await fetch(`api/admin/users/${id}`);
        const res = await resp.json();
        if (!res.success) {
            showAdminToast('User not found.', 'danger');
            return;
        }

        const u = res.user;
        const memberships = res.memberships || [];

        document.getElementById('vu-name').textContent = u.name;
        document.getElementById('vu-email').textContent = u.email;
        document.getElementById('vu-role').innerHTML = `<span class="badge badge-primary">${escapeHtml(u.platform_role)}</span>`;
        document.getElementById('vu-status').innerHTML = getStatusBadge(u.account_status || 'active');
        document.getElementById('vu-created').textContent = u.created_at || 'N/A';
        document.getElementById('vu-updated').textContent = u.updated_at || 'N/A';

        const mList = document.getElementById('vu-memberships-list');
        if (mList) {
            if (memberships.length === 0) {
                mList.innerHTML = '<div style="color:#94a3b8;font-size:0.85rem;padding:8px 0;">No business memberships assigned.</div>';
            } else {
                mList.innerHTML = memberships.map(m => `
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9;">
                        <div>
                            <strong>${escapeHtml(m.business_name)}</strong>
                            <div style="font-size:0.75rem;color:#64748b;">Business Status: ${escapeHtml(m.business_status)}</div>
                        </div>
                        <div>
                            <span class="badge badge-primary">${escapeHtml(m.membership_role)}</span>
                            <span class="badge ${m.membership_status === 'active' ? 'badge-success' : 'badge-danger'}">${escapeHtml(m.membership_status)}</span>
                        </div>
                    </div>
                `).join('');
            }
        }

        openModal('modal-view-user');
    } catch (e) {
        showAdminToast('Failed to load user details.', 'danger');
    }
}

function openUserStatusModal(id, name, currentStatus) {
    document.getElementById('ustatus-user-id').value = id;
    document.getElementById('ustatus-target-name').textContent = name;
    document.getElementById('ustatus-select').value = currentStatus;
    openModal('modal-user-status');
}

async function handleUserStatusSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('ustatus-user-id').value;
    const status = document.getElementById('ustatus-select').value;

    try {
        const resp = await fetch(`api/admin/users/${id}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            },
            body: JSON.stringify({ status })
        });
        const res = await resp.json();
        if (res.success) {
            closeModal('modal-user-status');
            showAdminToast(res.message || 'User status updated.', 'success');
            loadUsers();
        } else {
            showAdminToast(res.message || 'Failed to update user status.', 'danger');
        }
    } catch (e) {
        showAdminToast('Communication error.', 'danger');
    }
}

/* -------------------------------------------------------------
 * 24-HOUR TEMPORARY PASSWORD RECOVERY (Phase 6)
 * ------------------------------------------------------------- */
function openGenTempPasswordModal(id, name, email) {
    document.getElementById('gtp-user-id').value = id;
    document.getElementById('gtp-target-name').textContent = name;
    document.getElementById('gtp-target-email').textContent = email;
    document.getElementById('gtp-admin-password').value = '';
    openModal('modal-gen-temp-password');
}

async function handleGenTempPasswordSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('gtp-user-id').value;
    const adminPassword = document.getElementById('gtp-admin-password').value;
    const btn = document.getElementById('btn-submit-gen-temp');

    if (!adminPassword) {
        showAdminToast('Administrator password is required for step-up verification.', 'danger');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = 'Generating...';

    try {
        const resp = await fetch(`api/admin/users/${id}/temporary-password`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            },
            body: JSON.stringify({ admin_password: adminPassword })
        });
        const res = await resp.json();

        if (res.success) {
            closeModal('modal-gen-temp-password');
            document.getElementById('form-gen-temp-password').reset();

            // Populate one-time display modal
            document.getElementById('stp-user-name').textContent = res.target_user?.name || 'User';
            document.getElementById('stp-user-email').textContent = res.target_user?.email || '';
            document.getElementById('stp-password-val').textContent = res.temporary_password;
            document.getElementById('stp-expires-at').textContent = res.expires_at || 'In 24 hours';

            openModal('modal-show-temp-password');
            showAdminToast(res.message || 'Temporary password generated.', 'success');
            loadUsers();
        } else {
            showAdminToast(res.message || 'Failed to generate temporary password.', 'danger');
        }
    } catch (err) {
        showAdminToast('Network communication error.', 'danger');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i data-lucide="key" style="width:16px;height:16px;vertical-align:middle;margin-right:4px;"></i> Generate Credential';
        if (window.lucide) lucide.createIcons();
    }
}

async function revokeTempPassword(id, name) {
    if (!confirm(`Are you sure you want to revoke the active temporary password for ${name}? The credential will be immediately invalidated.`)) {
        return;
    }

    try {
        const resp = await fetch(`api/admin/users/${id}/revoke-temporary-password`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            }
        });
        const res = await resp.json();

        if (res.success) {
            showAdminToast(res.message || 'Temporary recovery credentials revoked.', 'success');
            loadUsers();
        } else {
            showAdminToast(res.message || 'Failed to revoke temporary credentials.', 'danger');
        }
    } catch (err) {
        showAdminToast('Communication error while revoking credentials.', 'danger');
    }
}

function copyTempPasswordToClipboard() {
    const pw = document.getElementById('stp-password-val')?.textContent || '';
    if (!pw) return;

    navigator.clipboard.writeText(pw).then(() => {
        const copyText = document.getElementById('copy-btn-text');
        if (copyText) {
            copyText.textContent = 'Copied!';
            setTimeout(() => { copyText.textContent = 'Copy'; }, 2000);
        }
        showAdminToast('Temporary password copied to clipboard!', 'info');
    }).catch(() => {
        showAdminToast('Could not copy automatically. Please select and copy manually.', 'warning');
    });
}

/* -------------------------------------------------------------
 * AUDIT ACTIVITY LOGS
 * ------------------------------------------------------------- */
function initLogListeners() {
    const searchInput = document.getElementById('search-log');
    if (searchInput) {
        let timer;
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                adminState.currentLogsPage = 1;
                loadLogs();
            }, 300);
        });
    }

    const filterAction = document.getElementById('filter-log-action');
    if (filterAction) {
        filterAction.addEventListener('change', () => {
            adminState.currentLogsPage = 1;
            loadLogs();
        });
    }
}

async function loadLogs() {
    const tbody = document.getElementById('tbody-admin-logs');
    if (!tbody) return;

    tbody.innerHTML = '<tr><td colspan="6" class="text-center" style="padding:32px;color:#94a3b8;">Loading administrative activity logs...</td></tr>';

    const search = document.getElementById('search-log')?.value || '';
    const action = document.getElementById('filter-log-action')?.value || '';
    const page   = adminState.currentLogsPage || 1;

    try {
        const url = `api/admin/logs?search=${encodeURIComponent(search)}&action=${encodeURIComponent(action)}&page=${page}&limit=15`;
        const resp = await fetch(url);
        const res = await resp.json();

        if (res.success && Array.isArray(res.data)) {
            if (res.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center" style="padding:32px;color:#94a3b8;">No matching audit logs recorded.</td></tr>';
                renderPagination('log-pagination', res.pagination, (p) => {
                    adminState.currentLogsPage = p;
                    loadLogs();
                });
                return;
            }

            tbody.innerHTML = res.data.map(l => `
                <tr>
                    <td style="font-size:0.8rem;color:#64748b;white-space:nowrap;">${escapeHtml(l.created_at)}</td>
                    <td>
                        <strong>${escapeHtml(l.admin_name || 'Administrator')}</strong>
                    </td>
                    <td>
                        <span class="badge ${getActionBadgeClass(l.action)}">${formatAction(l.action)}</span>
                    </td>
                    <td>
                        <span class="badge badge-secondary">${escapeHtml(l.target_type)} #${escapeHtml(l.target_id || '')}</span>
                    </td>
                    <td style="font-size:0.85rem;max-width:320px;">${escapeHtml(l.details || '')}</td>
                    <td style="font-size:0.8rem;color:#64748b;">${escapeHtml(l.ip_address || '127.0.0.1')}</td>
                </tr>
            `).join('');

            renderPagination('log-pagination', res.pagination, (p) => {
                adminState.currentLogsPage = p;
                loadLogs();
            });

            if (window.lucide) lucide.createIcons();
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger" style="padding:24px;">Failed to load audit logs.</td></tr>';
    }
}

/* -------------------------------------------------------------
 * MODALS & HELPERS
 * ------------------------------------------------------------- */
function initAdminModals() {
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                overlay.classList.add('hide');
            }
        });
    });

    document.querySelectorAll('.btn-close-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('.modal-overlay');
            if (modal) modal.classList.add('hide');
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay:not(.hide)').forEach(m => m.classList.add('hide'));
        }
    });
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.classList.remove('hide');
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.classList.add('hide');
}

function renderPagination(containerId, pagination, onPageClick) {
    const container = document.getElementById(containerId);
    if (!container) return;
    if (!pagination || pagination.pages <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = '<div class="pagination" style="display:flex;gap:6px;justify-content:flex-end;margin-top:16px;">';
    for (let p = 1; p <= pagination.pages; p++) {
        const isActive = (p === pagination.page) ? 'btn-primary' : 'btn-outline';
        html += `<button type="button" class="btn-sm ${isActive}" onclick="(${onPageClick.toString()})(${p})">${p}</button>`;
    }
    html += '</div>';
    container.innerHTML = html;
}

function getStatusBadge(status) {
    const s = String(status).toLowerCase();
    if (s === 'active') return '<span class="badge badge-success">Active</span>';
    if (s === 'pending') return '<span class="badge badge-warning">Pending</span>';
    if (s === 'suspended') return '<span class="badge badge-danger">Suspended</span>';
    return `<span class="badge badge-secondary">${escapeHtml(status)}</span>`;
}

function getActionBadgeClass(action) {
    if (action.includes('created')) return 'badge-success';
    if (action.includes('suspended')) return 'badge-danger';
    if (action.includes('reactivated') || action.includes('activated')) return 'badge-success';
    return 'badge-primary';
}

function formatAction(action) {
    return String(action)
        .replace(/_/g, ' ')
        .replace(/\b\w/g, l => l.toUpperCase());
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function showAdminToast(message, type = 'success') {
    let container = document.getElementById('admin-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'admin-toast-container';
        container.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    const bg = (type === 'success') ? '#10b981' : (type === 'danger') ? '#ef4444' : '#6366f1';
    toast.style.cssText = `background:${bg};color:#fff;padding:12px 20px;border-radius:8px;font-size:0.88rem;box-shadow:0 8px 20px rgba(0,0,0,0.15);animation:fadeIn 0.25s ease-out;`;
    toast.textContent = message;

    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

/* -------------------------------------------------------------
 * INVITATION & ONBOARDING HELPERS (Phase 4)
 * ------------------------------------------------------------- */
function getOnboardingBadge(status) {
    switch (status) {
        case 'completed':
            return '<span class="badge badge-success">Completed</span>';
        case 'invitation_accepted':
        case 'setup_incomplete':
            return '<span class="badge badge-warning">Setup Pending</span>';
        case 'invitation_pending':
            return '<span class="badge badge-info">Invite Sent</span>';
        default:
            return '<span class="badge badge-secondary">Not Started</span>';
    }
}

function getInvitationBadge(invStatus, deliveryStatus) {
    if (!invStatus) return '<span class="badge badge-secondary">None</span>';
    let badgeClass = 'badge-secondary';
    if (invStatus === 'accepted') badgeClass = 'badge-success';
    else if (invStatus === 'pending') badgeClass = 'badge-info';
    else if (invStatus === 'expired') badgeClass = 'badge-warning';
    else if (invStatus === 'revoked') badgeClass = 'badge-danger';

    let deliveryNote = '';
    if (deliveryStatus === 'failed') {
        deliveryNote = ' <span title="Email delivery failed" style="color:#ef4444;font-size:0.75rem;">&bull; Failed</span>';
    }

    return `<span class="badge ${badgeClass}">${capitalize(invStatus)}</span>${deliveryNote}`;
}

function capitalize(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function openInviteModal(id, name, email, ownerName, actionType = 'invite') {
    document.getElementById('invite-bus-id').value = id;
    document.getElementById('invite-action-type').value = actionType;
    document.getElementById('invite-bus-name').value = name;
    document.getElementById('invite-bus-email').value = email || '';
    document.getElementById('invite-bus-owner-name').value = ownerName || '';
    document.getElementById('invite-modal-title').textContent = (actionType === 'resend') ? 'Resend' : 'Send';
    document.getElementById('btn-submit-invitation').textContent = (actionType === 'resend') ? 'Resend Invitation Email' : 'Send Invitation Email';
    openModal('modal-invite-business');
}

async function handleInviteSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-submit-invitation');
    btn.disabled = true;

    const id = document.getElementById('invite-bus-id').value;
    const actionType = document.getElementById('invite-action-type').value;
    const endpoint = (actionType === 'resend') ? `api/admin/businesses/${id}/resend-invite` : `api/admin/businesses/${id}/invite`;

    const payload = {
        owner_email: document.getElementById('invite-bus-email').value.trim(),
        owner_name: document.getElementById('invite-bus-owner-name').value.trim()
    };

    try {
        const resp = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();
        if (res.success) {
            closeModal('modal-invite-business');
            showAdminToast(res.message, res.delivery_status === 'sent' ? 'success' : 'warning');
            loadBusinesses();
        } else {
            showAdminToast(res.message || 'Failed to send invitation.', 'danger');
        }
    } catch (err) {
        showAdminToast('Network communication error.', 'danger');
    } finally {
        btn.disabled = false;
    }
}

async function revokeInvitationAction(id) {
    if (!confirm('Are you sure you want to revoke this active pending invitation? The recipient will not be able to activate using the previous link.')) return;

    try {
        const resp = await fetch(`api/admin/businesses/${id}/revoke-invite`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': adminState.csrfToken
            }
        });
        const res = await resp.json();
        if (res.success) {
            showAdminToast(res.message, 'success');
            loadBusinesses();
            const viewModal = document.getElementById('modal-view-business');
            if (viewModal && !viewModal.classList.contains('hide')) {
                viewBusinessDetails(id);
            }
        } else {
            showAdminToast(res.message || 'Failed to revoke invitation.', 'danger');
        }
    } catch (e) {
        showAdminToast('Network communication error.', 'danger');
    }
}
