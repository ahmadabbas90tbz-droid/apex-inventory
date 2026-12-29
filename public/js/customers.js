/**
 * Apex Inventory Management — Customers Page Module
 */

const AVATAR_COLORS = [
    'linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%)',
    'linear-gradient(135deg, #0284c7 0%, #2563eb 100%)',
    'linear-gradient(135deg, #059669 0%, #10b981 100%)',
    'linear-gradient(135deg, #d97706 0%, #f59e0b 100%)',
    'linear-gradient(135deg, #dc2626 0%, #ef4444 100%)',
    'linear-gradient(135deg, #7c3aed 0%, #c026d3 100%)'
];

function getCustomerInitials(name) {
    if (!name) return 'CU';
    const parts = name.trim().split(/\s+/);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return name.substring(0, 2).toUpperCase();
}

function getAvatarColor(id) {
    const num = parseInt(id) || 0;
    return AVATAR_COLORS[num % AVATAR_COLORS.length];
}

document.addEventListener('apexReady', () => {
    if (document.getElementById('customers-tbody')) {
        loadCustomersData();
        initCustomersListeners();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('customers-tbody')) {
        initCustomersListeners();
        if (state.db && state.db.customers && state.db.customers.length > 0) {
            loadCustomersData();
        }
    }
});

function initCustomersListeners() {
    const searchInput = document.getElementById('customer-search');
    if (searchInput && !searchInput.dataset.initialized) {
        searchInput.dataset.initialized = 'true';
        searchInput.addEventListener('input', loadCustomersData);
    }

    const form = document.getElementById('customer-form');
    if (form && !form.dataset.initialized) {
        form.dataset.initialized = 'true';
        form.addEventListener('submit', handleCustomerSubmit);
    }

    const btnAdd = document.getElementById('btn-add-customer');
    if (btnAdd && !btnAdd.dataset.initialized) {
        btnAdd.dataset.initialized = 'true';
        btnAdd.addEventListener('click', () => {
            document.getElementById('customer-form').reset();
            document.getElementById('customer-id').value = '';
            document.getElementById('customer-modal-title').textContent = 'Add Customer';
            openModal('modal-customer');
        });
    }

    const confirmDeleteBtn = document.getElementById('btn-confirm-delete');
    if (confirmDeleteBtn && !confirmDeleteBtn.dataset.initialized) {
        confirmDeleteBtn.dataset.initialized = 'true';
        confirmDeleteBtn.addEventListener('click', handleRecordDelete);
    }
}

function updateCustomerSummaryStats(sourceList) {
    const totalEl = document.getElementById('cust-stat-total');
    const ordersEl = document.getElementById('cust-stat-orders');
    const revEl = document.getElementById('cust-stat-revenue');
    if (!totalEl) return;

    const allCustomers = (state.db && state.db.customers && state.db.customers.length > 0) 
        ? state.db.customers 
        : sourceList;
    const cur = (state.settings && state.settings.currency) || '$';

    const totalCusts = allCustomers.length;
    const totalOrders = allCustomers.reduce((acc, c) => acc + (parseInt(c.total_orders) || 0), 0);
    const totalRevenue = allCustomers.reduce((acc, c) => acc + (parseFloat(c.total_amount) || 0), 0);

    totalEl.textContent = totalCusts;
    ordersEl.textContent = totalOrders;
    revEl.textContent = `${cur}${totalRevenue.toFixed(2)}`;
}

async function loadCustomersData() {
    const tbody = document.getElementById('customers-tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    let list = [];
    const searchInput = document.getElementById('customer-search');
    const searchVal = searchInput ? searchInput.value.toLowerCase().trim() : '';

    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/customers?search=${encodeURIComponent(searchVal)}`);
            list = await resp.json();
        } catch (e) {
            console.error('Failed to query online customers.', e);
            list = state.db.customers || [];
        }
    } else {
        list = (state.db.customers || []).filter(c => {
            const name = (c.name || '').toLowerCase();
            const phone = (c.phone || '');
            const email = (c.email || '').toLowerCase();
            return name.includes(searchVal) || 
                   phone.includes(searchVal) || 
                   email.includes(searchVal);
        });
    }

    updateCustomerSummaryStats(list);

    const cur = (state.settings && state.settings.currency) || '$';
    if (list.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="empty-list" style="padding: 45px 20px; text-align: center;">
                    <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                        <i data-lucide="users" style="width: 40px; height: 40px; color: var(--text-muted); opacity: 0.5;"></i>
                        <span style="font-weight: 600; font-size: 1rem; color: var(--text-main);">No customers found</span>
                        <span style="font-size: 0.85rem; color: var(--text-muted);">Try searching with another name or add a new customer.</span>
                    </div>
                </td>
            </tr>
        `;
    } else {
        list.forEach(c => {
            const initials = getCustomerInitials(c.name);
            const avatarBg = getAvatarColor(c.id);
            const addressText = c.address ? c.address : '<span style="color: var(--text-muted);">-</span>';

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <div class="customer-profile-cell">
                        <div class="customer-avatar" style="background: ${avatarBg};">${initials}</div>
                        <div class="customer-info">
                            <span class="customer-name">${c.name}</span>
                            <span class="customer-subtext">${c.email}</span>
                        </div>
                    </div>
                </td>
                <td class="nowrap">
                    <a href="tel:${c.phone}" class="customer-contact-link">
                        <i data-lucide="phone"></i> ${c.phone}
                    </a>
                </td>
                <td>
                    <div class="customer-address-cell">
                        <i data-lucide="map-pin"></i> <span>${addressText}</span>
                    </div>
                </td>
                <td class="text-center nowrap">
                    <span class="badge badge-info">${c.total_orders || 0} orders</span>
                </td>
                <td class="text-right nowrap">
                    <strong>${cur}${parseFloat(c.total_amount || 0).toFixed(2)}</strong>
                </td>
                <td class="nowrap">${c.last_purchase_date || '<span style="color: var(--text-muted);">No purchases yet</span>'}</td>
                <td class="text-center nowrap">
                    <div class="table-actions" style="justify-content: center;">
                        <button class="btn-table-action view" onclick="viewCustomerHistory(${c.id})" title="Purchase History"><i data-lucide="eye"></i></button>
                        <button class="btn-table-action" onclick="editCustomer(${c.id})" title="Edit Details"><i data-lucide="edit-3"></i></button>
                        <button class="btn-table-action delete" onclick="confirmDeleteRecord('customer', ${c.id})" title="Delete"><i data-lucide="trash-2"></i></button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    if (window.lucide) {
        lucide.createIcons();
    }
}

async function handleCustomerSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('customer-id').value;
    const customerData = {
        name: document.getElementById('customer-name').value.trim(),
        phone: document.getElementById('customer-phone').value.trim(),
        email: document.getElementById('customer-email').value.trim(),
        address: document.getElementById('customer-address').value.trim(),
    };

    if (state.isOnline) {
        try {
            const method = id ? 'PUT' : 'POST';
            const url = id ? `${state.apiUrl}/customers/${id}` : `${state.apiUrl}/customers`;
            const resp = await fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(customerData)
            });
            const result = await resp.json();
            if (result.success) {
                closeModal('modal-customer');
                showToast(result.message || 'Customer saved successfully.');
                await syncDatabaseFromServer();
                loadCustomersData();
            } else {
                showToast(result.message || 'Error saving customer.', 'danger');
            }
        } catch (e) {
            showToast('Failed to save customer', 'danger');
        }
    } else {
        if (id) {
            const idx = state.db.customers.findIndex(c => c.id == id);
            if (idx !== -1) {
                Object.assign(state.db.customers[idx], customerData);
                showToast('Customer details updated.');
            }
        } else {
            customerData.id = state.db.customers.length > 0 ? Math.max(...state.db.customers.map(c => c.id)) + 1 : 1;
            customerData.total_orders = 0;
            customerData.total_amount = 0.00;
            customerData.last_purchase_date = null;
            customerData.created_at = new Date().toISOString();
            state.db.customers.push(customerData);
            showToast('Customer added successfully.');
        }
        saveOfflineDatabase();
        closeModal('modal-customer');
        loadCustomersData();
    }
}

function editCustomer(id) {
    const c = (state.db.customers || []).find(cust => cust.id == id);
    if (!c) return;

    document.getElementById('customer-id').value = c.id;
    document.getElementById('customer-name').value = c.name;
    document.getElementById('customer-phone').value = c.phone;
    document.getElementById('customer-email').value = c.email;
    document.getElementById('customer-address').value = c.address || '';

    document.getElementById('customer-modal-title').textContent = 'Edit Customer';
    openModal('modal-customer');
}

function viewCustomerHistory(id) {
    const c = (state.db.customers || []).find(cust => cust.id == id);
    if (!c) return;

    document.getElementById('history-modal-title').textContent = `${c.name} — Order History`;
    const tbody = document.getElementById('history-tbody');
    tbody.innerHTML = '';

    const history = (state.db.transactions || []).filter(t => t.customer_id == id && t.status === 'sale');
    const cur = (state.settings && state.settings.currency) || '$';

    const banner = document.getElementById('history-summary-banner');
    if (banner) {
        banner.classList.remove('hide');
        const totalSpend = history.reduce((acc, h) => acc + (parseFloat(h.sale_price) * parseInt(h.quantity)), 0);
        const totalProfit = history.reduce((acc, h) => acc + parseFloat(h.profit || 0), 0);
        
        document.getElementById('history-sum-orders').textContent = `${history.length} Orders`;
        document.getElementById('history-sum-spend').textContent = `${cur}${totalSpend.toFixed(2)}`;
        document.getElementById('history-sum-profit').textContent = `${cur}${totalProfit.toFixed(2)}`;
    }

    if (history.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-list">No orders recorded for this customer yet.</td></tr>';
    } else {
        history.forEach(h => {
            const prod = (state.db.products || []).find(p => p.id === h.product_id);
            const prodName = prod ? prod.name : 'Unknown Product';
            const catName = prod ? prod.category : '-';
            const total = h.sale_price * h.quantity;
            
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${h.transaction_date}</td>
                <td><strong>${prodName}</strong></td>
                <td><span class="badge badge-info">${catName}</span></td>
                <td class="text-right">${h.quantity}</td>
                <td class="text-right">${cur}${parseFloat(h.sale_price).toFixed(2)}</td>
                <td class="text-right"><strong>${cur}${total.toFixed(2)}</strong></td>
                <td class="text-right"><span class="${h.profit >= 0 ? 'badge badge-success' : 'badge badge-danger'}">${cur}${parseFloat(h.profit).toFixed(2)}</span></td>
            `;
            tbody.appendChild(tr);
        });
    }

    if (window.lucide) {
        lucide.createIcons();
    }
    openModal('modal-history');
}

window.loadCustomersData = loadCustomersData;
window.editCustomer = editCustomer;
window.viewCustomerHistory = viewCustomerHistory;
