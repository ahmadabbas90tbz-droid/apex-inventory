document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('products-tbody')) {
        loadProductsData();
        initProductsListeners();
    }
});

function initProductsListeners() {
    // Search & filter
    document.getElementById('product-search').addEventListener('input', loadProductsData);
    document.getElementById('product-category-filter').addEventListener('change', loadProductsData);

    // Form
    document.getElementById('product-form').addEventListener('submit', handleProductSubmit);

    // Delete confirm button
    const confirmDeleteBtn = document.getElementById('btn-confirm-delete');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', handleRecordDelete);
    }

    // Modal adding button hooks
    document.getElementById('btn-add-product').addEventListener('click', () => {
        document.getElementById('product-form').reset();
        document.getElementById('product-id').value = '';
        document.getElementById('product-modal-title').textContent = 'Add Product';
        populateVendorSelect('product-vendor');
        openModal('modal-product');
    });
}

function populateVendorSelect(selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;
    select.innerHTML = '<option value="">Select Vendor</option>';
    state.db.vendors.forEach(v => {
        const opt = document.createElement('option');
        opt.value = v.id;
        opt.textContent = v.company_name;
        select.appendChild(opt);
    });
}

function formatProductStock(p) {
    const qty = p.quantity || 0;
    const uom = p.unit_type || 'Pcs';
    const pack = p.packing_type || 'Single';
    const outer = p.outer_pack || 'None';
    const ratio = parseInt(p.units_per_outer) || 1;

    const unitName = pack === 'Single' ? (uom === 'Kg' ? 'Kg' : (uom === 'Ltr' ? 'Ltr' : 'pcs')) : pack;

    if (outer === 'None' || ratio <= 1) {
        return `${qty} ${unitName}`;
    }

    const outers = Math.floor(qty / ratio);
    const singles = qty % ratio;

    if (outers > 0) {
        let outText = `${outers} ${outer}${outers > 1 ? 's' : ''}`;
        if (singles > 0) {
            outText += ` + ${singles} ${unitName}`;
        }
        return `${qty} ${unitName} (${outText})`;
    }

    return `${qty} ${unitName}`;
}

async function loadProductsData() {
    const tbody = document.getElementById('products-tbody');
    tbody.innerHTML = '';

    let list = [];
    const searchVal = document.getElementById('product-search').value.toLowerCase();
    const catVal = document.getElementById('product-category-filter').value;

    if (state.isOnline) {
        try {
            let url = `${state.apiUrl}/products?search=${searchVal}`;
            if (catVal) url += `&category=${catVal}`;
            const resp = await fetch(url);
            list = await resp.json();
        } catch (e) {
            console.error('Failed to get products from server, falling back.');
        }
    } else {
        list = state.db.products.filter(p => {
            const categoryVal = p.category || '';
            const matchesSearch = p.name.toLowerCase().includes(searchVal) || categoryVal.toLowerCase().includes(searchVal);
            const matchesCategory = catVal === '' || categoryVal === catVal;
            return matchesSearch && matchesCategory;
        });
    }

    // Populate category dropdown options based on categories present
    const categories = [...new Set(state.db.products.map(p => p.category || '').filter(c => c !== ''))];
    const catFilter = document.getElementById('product-category-filter');
    const activeFilter = catFilter.value;
    catFilter.innerHTML = '<option value="">All Categories</option>';
    categories.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c;
        opt.textContent = c;
        if (c === activeFilter) opt.selected = true;
        catFilter.appendChild(opt);
    });

    const cur = state.settings.currency;
    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty-list">No products found.</td></tr>';
    } else {
        list.forEach(p => {
            const vendor = state.db.vendors.find(v => v.id == p.vendor_id);
            const vendorName = vendor ? vendor.company_name : 'No Supplier';
            const displayCategory = p.category ? `<span class="badge badge-info">${p.category}</span>` : '<span style="color:var(--text-muted); font-size:11px;">N/A</span>';
            const stockText = formatProductStock(p);
            
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><strong>${p.name}</strong><br><span style="font-size: 11px; color: var(--text-muted);">${p.description || ''}</span></td>
                <td>${displayCategory}</td>
                <td><span class="badge ${p.quantity <= state.settings.reorder_level ? 'badge-danger' : 'badge-success'}">${stockText}</span></td>
                <td>${cur}${parseFloat(p.purchase_price).toFixed(2)}</td>
                <td>${cur}${parseFloat(p.sale_price).toFixed(2)}</td>
                <td>${cur}${parseFloat(p.profit).toFixed(2)}</td>
                <td>${vendorName}</td>
                <td>
                    <div class="table-actions">
                        <button class="btn-table-action" onclick="editProduct(${p.id})"><i data-lucide="edit-3"></i></button>
                        <button class="btn-table-action delete" onclick="confirmDeleteRecord('product', ${p.id})"><i data-lucide="trash-2"></i></button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
        lucide.createIcons();
    }
}

async function handleProductSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('product-id').value;
    const productData = {
        name: document.getElementById('product-name').value,
        category: document.getElementById('product-category').value,
        quantity: parseInt(document.getElementById('product-quantity').value),
        unit_type: document.getElementById('product-uom').value,
        packing_type: document.getElementById('product-packing-type').value,
        outer_pack: document.getElementById('product-outer-pack').value,
        units_per_outer: parseInt(document.getElementById('product-units-per-outer').value) || 1,
        purchase_price: parseFloat(document.getElementById('product-purchase-price').value),
        sale_price: parseFloat(document.getElementById('product-sale-price').value),
        vendor_id: document.getElementById('product-vendor').value ? parseInt(document.getElementById('product-vendor').value) : null,
        description: document.getElementById('product-description').value,
    };

    productData.profit = productData.sale_price - productData.purchase_price;

    if (state.isOnline) {
        try {
            const method = id ? 'PUT' : 'POST';
            const url = id ? `${state.apiUrl}/products/${id}` : `${state.apiUrl}/products`;
            const resp = await fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(productData)
            });
            const result = await resp.json();
            if (result.success) {
                closeModal('modal-product');
                showToast(result.message);
                loadProductsData();
            }
        } catch (e) {
            showToast('Failed to save to server', 'danger');
        }
    } else {
        if (id) {
            const index = state.db.products.findIndex(p => p.id == id);
            if (index !== -1) {
                productData.id = parseInt(id);
                productData.created_at = state.db.products[index].created_at;
                state.db.products[index] = productData;
                showToast('Product updated successfully!');
            }
        } else {
            productData.id = state.db.products.length > 0 ? Math.max(...state.db.products.map(p => p.id)) + 1 : 1;
            productData.created_at = new Date().toISOString();
            state.db.products.push(productData);
            
            if (productData.quantity <= state.settings.reorder_level) {
                triggerLowStockNotification(productData);
            }
            showToast('Product added successfully!');
        }
        saveOfflineDatabase();
        closeModal('modal-product');
        loadProductsData();
    }
}

function editProduct(id) {
    const p = state.db.products.find(prod => prod.id == id);
    if (!p) return;
    
    document.getElementById('product-id').value = p.id;
    document.getElementById('product-name').value = p.name;
    document.getElementById('product-category').value = p.category || '';
    document.getElementById('product-quantity').value = p.quantity;
    document.getElementById('product-uom').value = p.unit_type || 'Pcs';
    document.getElementById('product-packing-type').value = p.packing_type || 'Single';
    document.getElementById('product-outer-pack').value = p.outer_pack || 'None';
    document.getElementById('product-units-per-outer').value = p.units_per_outer || 1;
    document.getElementById('product-purchase-price').value = p.purchase_price;
    document.getElementById('product-sale-price').value = p.sale_price;
    
    populateVendorSelect('product-vendor');
    document.getElementById('product-vendor').value = p.vendor_id;
    document.getElementById('product-description').value = p.description || '';
    
    document.getElementById('product-modal-title').textContent = 'Edit Product';
    openModal('modal-product');
}

// Attach globally
window.loadProductsData = loadProductsData;
window.editProduct = editProduct;
