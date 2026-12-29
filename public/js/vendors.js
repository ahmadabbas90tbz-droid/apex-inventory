document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('vendors-tbody')) {
        loadVendorsData();
        initVendorsListeners();
    }
});

function initVendorsListeners() {
    document.getElementById('vendor-search').addEventListener('input', loadVendorsData);
    document.getElementById('vendor-form').addEventListener('submit', handleVendorSubmit);

    // Modal adding button hooks
    document.getElementById('btn-add-vendor').addEventListener('click', () => {
        document.getElementById('vendor-form').reset();
        document.getElementById('vendor-id').value = '';
        document.getElementById('vendor-modal-title').textContent = 'Add Vendor';
        openModal('modal-vendor');
    });

    const confirmDeleteBtn = document.getElementById('btn-confirm-delete');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', handleRecordDelete);
    }
}

async function loadVendorsData() {
    const tbody = document.getElementById('vendors-tbody');
    tbody.innerHTML = '';

    let list = [];
    const searchVal = document.getElementById('vendor-search').value.toLowerCase();

    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/vendors?search=${searchVal}`);
            list = await resp.json();
        } catch (e) {
            console.error('Failed to get vendors from server.');
        }
    } else {
        list = state.db.vendors.filter(v => {
            const companyName = (v.company_name || '').toLowerCase();
            const contactPerson = (v.contact_person || '').toLowerCase();
            const phone = (v.phone || '');
            const email = (v.email || '').toLowerCase();
            return companyName.includes(searchVal) ||
                   contactPerson.includes(searchVal) ||
                   phone.includes(searchVal) ||
                   email.includes(searchVal);
        });
    }

    const cur = state.settings.currency;
    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty-list">No vendors found.</td></tr>';
    } else {
        list.forEach(v => {
            const suppliedCount = state.db.products.filter(p => p.vendor_id == v.id).length;
            
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><strong>${v.company_name}</strong></td>
                <td>${v.contact_person || '-'}</td>
                <td>${v.phone}</td>
                <td>${v.email}</td>
                <td>${v.address || '-'}</td>
                <td><span class="badge badge-info">${suppliedCount} items</span></td>
                <td><strong>${cur}${parseFloat(v.total_purchases).toFixed(2)}</strong></td>
                <td>
                    <div class="table-actions">
                        <button class="btn-table-action view" onclick="viewVendorHistory(${v.id})" title="Supply History"><i data-lucide="eye"></i></button>
                        <button class="btn-table-action" onclick="editVendor(${v.id})"><i data-lucide="edit-3"></i></button>
                        <button class="btn-table-action delete" onclick="confirmDeleteRecord('vendor', ${v.id})"><i data-lucide="trash-2"></i></button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
        lucide.createIcons();
    }
}

async function handleVendorSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('vendor-id').value;
    const vendorData = {
        company_name: document.getElementById('vendor-company-name').value,
        contact_person: document.getElementById('vendor-contact-person').value,
        phone: document.getElementById('vendor-phone').value,
        email: document.getElementById('vendor-email').value,
        address: document.getElementById('vendor-address').value,
    };

    if (state.isOnline) {
        try {
            const method = id ? 'PUT' : 'POST';
            const url = id ? `${state.apiUrl}/vendors/${id}` : `${state.apiUrl}/vendors`;
            const resp = await fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(vendorData)
            });
            const result = await resp.json();
            if (result.success) {
                closeModal('modal-vendor');
                showToast(result.message);
                loadVendorsData();
            }
        } catch (e) {
            showToast('Failed to save vendor', 'danger');
        }
    } else {
        if (id) {
            const idx = state.db.vendors.findIndex(v => v.id == id);
            if (idx !== -1) {
                Object.assign(state.db.vendors[idx], vendorData);
                showToast('Vendor details updated.');
            }
        } else {
            vendorData.id = state.db.vendors.length > 0 ? Math.max(...state.db.vendors.map(v => v.id)) + 1 : 1;
            vendorData.total_purchases = 0.00;
            vendorData.created_at = new Date().toISOString();
            state.db.vendors.push(vendorData);
            showToast('Vendor added successfully.');
        }
        saveOfflineDatabase();
        closeModal('modal-vendor');
        loadVendorsData();
    }
}

function editVendor(id) {
    const v = state.db.vendors.find(vend => vend.id == id);
    if (!v) return;

    document.getElementById('vendor-id').value = v.id;
    document.getElementById('vendor-company-name').value = v.company_name;
    document.getElementById('vendor-contact-person').value = v.contact_person || '';
    document.getElementById('vendor-phone').value = v.phone;
    document.getElementById('vendor-email').value = v.email;
    document.getElementById('vendor-address').value = v.address || '';

    document.getElementById('vendor-modal-title').textContent = 'Edit Vendor';
    openModal('modal-vendor');
}

function viewVendorHistory(id) {
    const v = state.db.vendors.find(vend => vend.id == id);
    if (!v) return;

    document.getElementById('history-modal-title').textContent = `${v.company_name} — Supply History`;
    const tbody = document.getElementById('history-tbody');
    tbody.innerHTML = '';

    const history = state.db.transactions.filter(t => t.vendor_id == id && t.status === 'purchase');
    const cur = state.settings.currency;

    if (history.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-list">No supply purchases recorded from this vendor.</td></tr>';
    } else {
        history.forEach(h => {
            const prod = state.db.products.find(p => p.id === h.product_id);
            const prodName = prod ? prod.name : 'Unknown Product';
            const catName = prod ? prod.category : '-';
            const total = h.purchase_price * h.quantity;
            
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${h.transaction_date}</td>
                <td><strong>${prodName}</strong></td>
                <td>${catName}</td>
                <td>${h.quantity}</td>
                <td>${cur}${parseFloat(h.purchase_price).toFixed(2)}</td>
                <td><strong>${cur}${total.toFixed(2)}</strong></td>
                <td>-</td>
            `;
            tbody.appendChild(tr);
        });
    }
    openModal('modal-history');
}

window.loadVendorsData = loadVendorsData;
window.editVendor = editVendor;
window.viewVendorHistory = viewVendorHistory;
