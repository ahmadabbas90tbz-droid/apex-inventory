document.addEventListener('DOMContentLoaded', () => {
    // Only run if page elements exist
    if (document.getElementById('stat-products')) {
        loadDashboardData();
        initDashboardListeners();
    }
});

// Re-sync and re-render whenever app state is ready
document.addEventListener('apexReady', () => {
    if (document.getElementById('stat-products')) {
        loadDashboardData();
    }
});

function initDashboardListeners() {
    // Quick Actions
    const btnPurchase = document.getElementById('btn-quick-purchase');
    const btnSale = document.getElementById('btn-quick-sale');
    
    if (btnPurchase) {
        btnPurchase.addEventListener('click', () => {
            populatePurchaseModalOptions();
            document.getElementById('purchase-date').value = new Date().toISOString().split('T')[0];
            openModal('modal-purchase');
        });
    }

    if (btnSale) {
        btnSale.addEventListener('click', () => {
            populateSaleModalOptions();
            document.getElementById('sale-date').value = new Date().toISOString().split('T')[0];
            openModal('modal-sale');
        });
    }

    // Forms
    const purchaseForm = document.getElementById('purchase-transaction-form');
    if (purchaseForm) {
        purchaseForm.addEventListener('submit', handlePurchaseSubmit);
    }

    const saleForm = document.getElementById('sale-transaction-form');
    if (saleForm) {
        saleForm.addEventListener('submit', handleSaleSubmit);
    }

    // Invoice Receipt actions
    const btnCloseReceipt = document.getElementById('btn-close-receipt');
    if (btnCloseReceipt) {
        btnCloseReceipt.addEventListener('click', () => {
            closeModal('modal-invoice-receipt');
        });
    }

    const btnDownloadPdf = document.getElementById('btn-download-receipt-pdf');
    if (btnDownloadPdf) {
        btnDownloadPdf.addEventListener('click', downloadInvoicePDF);
    }

    const btnPrintReceipt = document.getElementById('btn-print-receipt');
    if (btnPrintReceipt) {
        btnPrintReceipt.addEventListener('click', () => {
            document.body.classList.add('printing-invoice');
            window.print();
        });
    }

    window.addEventListener('afterprint', () => {
        document.body.classList.remove('printing-invoice');
    });

function formatDashboardProductStock(p) {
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

    // Dynamic Select Product trigger in Sale modal (displays available quantity and price)
    const saleProdSelect = document.getElementById('sale-product');
    const salePackSelect = document.getElementById('sale-pack-type');
    const salePriceInput = document.getElementById('sale-unit-price');

    if (saleProdSelect && salePackSelect) {
        saleProdSelect.addEventListener('change', (e) => {
            const prodId = parseInt(e.target.value);
            if (!prodId) {
                document.getElementById('sale-stock-available').textContent = '0 units';
                salePriceInput.value = '';
                salePackSelect.innerHTML = '<option value="single">Single Unit</option>';
                return;
            }
            const prod = state.db.products.find(p => p.id === prodId);
            if (prod) {
                const stockText = formatDashboardProductStock(prod);
                document.getElementById('sale-stock-available').textContent = stockText;

                // Populate Sales Pack Unit options
                const uom = prod.unit_type || 'Pcs';
                const pack = prod.packing_type || 'Single';
                const outer = prod.outer_pack || 'None';
                const ratio = parseInt(prod.units_per_outer) || 1;

                const unitName = pack === 'Single' ? (uom === 'Kg' ? 'Kg' : (uom === 'Ltr' ? 'Ltr' : 'Piece')) : pack;

                let optionsHtml = `<option value="single" data-ratio="1" data-price="${prod.sale_price}">Single Unit (${unitName}) - ${state.settings.currency}${parseFloat(prod.sale_price).toFixed(2)}</option>`;

                if (outer !== 'None' && ratio > 1) {
                    const outerPrice = prod.sale_price * ratio;
                    optionsHtml += `<option value="outer" data-ratio="${ratio}" data-price="${outerPrice}">Full ${outer} (${ratio} ${unitName}s) - ${state.settings.currency}${outerPrice.toFixed(2)}</option>`;
                }

                salePackSelect.innerHTML = optionsHtml;
                salePackSelect.value = 'single';
                salePriceInput.value = parseFloat(prod.sale_price).toFixed(2);
            }
        });

        salePackSelect.addEventListener('change', (e) => {
            const selectedOption = e.target.options[e.target.selectedIndex];
            if (selectedOption) {
                const price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
                salePriceInput.value = price.toFixed(2);
            }
        });
    }

    // Dynamic Select Product trigger in Purchase modal (displays purchase/sale prices)
    const purchaseProdSelect = document.getElementById('purchase-product');
    const purchasePackSelect = document.getElementById('purchase-pack-type');
    const purchaseCostInput = document.getElementById('purchase-unit-cost');
    const purchaseSaleInput = document.getElementById('purchase-unit-sale');

    if (purchaseProdSelect && purchasePackSelect) {
        purchaseProdSelect.addEventListener('change', (e) => {
            const prodId = parseInt(e.target.value);
            if (!prodId) {
                purchaseCostInput.value = '';
                purchaseSaleInput.value = '';
                purchasePackSelect.innerHTML = '<option value="single">Single Unit</option>';
                return;
            }
            const prod = state.db.products.find(p => p.id === prodId);
            if (prod) {
                // Populate Purchase Pack Unit options
                const uom = prod.unit_type || 'Pcs';
                const pack = prod.packing_type || 'Single';
                const outer = prod.outer_pack || 'None';
                const ratio = parseInt(prod.units_per_outer) || 1;

                const unitName = pack === 'Single' ? (uom === 'Kg' ? 'Kg' : (uom === 'Ltr' ? 'Ltr' : 'Piece')) : pack;

                let optionsHtml = `<option value="single" data-ratio="1" data-cost="${prod.purchase_price}" data-sale="${prod.sale_price}">Single Unit (${unitName})</option>`;

                if (outer !== 'None' && ratio > 1) {
                    const outerCost = prod.purchase_price * ratio;
                    const outerSale = prod.sale_price * ratio;
                    optionsHtml += `<option value="outer" data-ratio="${ratio}" data-cost="${outerCost}" data-sale="${outerSale}">Full ${outer} (${ratio} ${unitName}s)</option>`;
                }

                purchasePackSelect.innerHTML = optionsHtml;
                purchasePackSelect.value = 'single';
                purchaseCostInput.value = parseFloat(prod.purchase_price).toFixed(2);
                purchaseSaleInput.value = parseFloat(prod.sale_price).toFixed(2);
            }
        });

        purchasePackSelect.addEventListener('change', (e) => {
            const selectedOption = e.target.options[e.target.selectedIndex];
            if (selectedOption) {
                const cost = parseFloat(selectedOption.getAttribute('data-cost')) || 0;
                const sale = parseFloat(selectedOption.getAttribute('data-sale')) || 0;
                purchaseCostInput.value = cost.toFixed(2);
                purchaseSaleInput.value = sale.toFixed(2);
            }
        });
    }
}

async function loadDashboardData() {
    let summary = { total_sales: 0, total_purchases: 0, total_profit: 0, products_count: 0, customers_count: 0, vendors_count: 0 };
    
    if (state.isOnline) {
        try {
            const respSummary = await fetch(`${state.apiUrl}/transactions/summary`);
            const dataSummary = await respSummary.json();
            
            const respProds = await fetch(`${state.apiUrl}/products`);
            const dataProds = await respProds.json();
            
            const respCusts = await fetch(`${state.apiUrl}/customers`);
            const dataCusts = await respCusts.json();
            
            const respVends = await fetch(`${state.apiUrl}/vendors`);
            const dataVends = await respVends.json();

            summary = {
                total_sales: dataSummary.total_sales,
                total_purchases: dataSummary.total_purchases,
                total_profit: dataSummary.total_profit,
                products_count: dataProds.length,
                customers_count: dataCusts.length,
                vendors_count: dataVends.length
            };
        } catch (e) {
            console.error('Failed to load dashboard data from server', e);
        }
    } else {
        // Offline calculation
        summary.products_count = state.db.products.length;
        summary.customers_count = state.db.customers.length;
        summary.vendors_count = state.db.vendors.length;
        
        state.db.transactions.forEach(t => {
            if (t.status === 'sale') {
                summary.total_sales += (t.sale_price * t.quantity);
                summary.total_profit += t.profit;
            } else if (t.status === 'purchase') {
                summary.total_purchases += (t.purchase_price * t.quantity);
            }
        });
    }

    // Bind stats to UI
    const cur = state.settings.currency;
    document.getElementById('stat-products').textContent = summary.products_count;
    document.getElementById('stat-customers').textContent = summary.customers_count;
    document.getElementById('stat-vendors').textContent = summary.vendors_count;
    document.getElementById('stat-sales').textContent = `${cur}${summary.total_sales.toFixed(2)}`;
    document.getElementById('stat-purchases').textContent = `${cur}${summary.total_purchases.toFixed(2)}`;
    
    const profitEl = document.getElementById('stat-profit');
    if (profitEl) {
        if (summary.total_profit < 0) {
            profitEl.textContent = `-${cur}${Math.abs(summary.total_profit).toFixed(2)}`;
            profitEl.style.color = 'var(--danger)';
        } else if (summary.total_profit > 0) {
            profitEl.textContent = `${cur}${summary.total_profit.toFixed(2)}`;
            profitEl.style.color = 'var(--success)';
        } else {
            profitEl.textContent = `${cur}0.00`;
            profitEl.style.color = 'inherit';
        }
    }

    // Build Recent Transactions
    const recentTbody = document.getElementById('recent-transactions-tbody');
    recentTbody.innerHTML = '';
    
    let list = [];
    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/transactions`);
            list = await resp.json();
        } catch (e) {
            list = [...state.db.transactions];
        }
    } else {
        list = [...state.db.transactions];
    }
    
    // Sort transactions by date descending
    list.sort((a,b) => new Date(b.transaction_date) - new Date(a.transaction_date));
    const recent = list.slice(0, 5);
    
    if (recent.length === 0) {
        recentTbody.innerHTML = '<tr><td colspan="8" class="empty-list">No transactions yet.</td></tr>';
    } else {
        recent.forEach(t => {
            const product = state.isOnline ? t.product : state.db.products.find(p => p.id === t.product_id);
            const prodName = product ? product.name : 'Unknown Product';
            let partyName = '-';
            
            if (t.status === 'sale') {
                const customer = state.isOnline ? t.customer : state.db.customers.find(c => c.id === t.customer_id);
                partyName = customer ? customer.name : 'Unknown Customer';
            } else {
                const vendor = state.isOnline ? t.vendor : state.db.vendors.find(v => v.id === t.vendor_id);
                partyName = vendor ? vendor.company_name : 'Unknown Vendor';
            }
            
            const total = t.status === 'sale' ? (t.sale_price * t.quantity) : (t.purchase_price * t.quantity);
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${t.transaction_date}</td>
                <td><strong>${prodName}</strong></td>
                <td class="text-center"><span class="badge ${t.status === 'sale' ? 'badge-success' : 'badge-info'}">${t.status.toUpperCase()}</span></td>
                <td>${partyName}</td>
                <td class="text-right">${t.quantity}</td>
                <td class="text-right">${cur}${t.status === 'sale' ? t.sale_price.toFixed(2) : t.purchase_price.toFixed(2)}</td>
                <td class="text-right"><strong>${cur}${total.toFixed(2)}</strong></td>
                <td class="text-right">${t.status === 'sale' ? `<span class="${t.profit >= 0 ? 'badge badge-success' : 'badge badge-danger'}">${cur}${t.profit.toFixed(2)}</span>` : '<span class="badge badge-info">N/A</span>'}</td>
            `;
            recentTbody.appendChild(row);
        });
    }

    // Build Low Stock warning card
    const alertList = document.getElementById('low-stock-list');
    alertList.innerHTML = '';
    
    let lowStockCount = 0;
    const reorderLevel = parseInt(state.settings.reorder_level);
    
    state.db.products.forEach(p => {
        if (p.quantity <= reorderLevel) {
            lowStockCount++;
            const itemDiv = document.createElement('div');
            itemDiv.className = 'low-stock-item';
            const stockText = formatDashboardProductStock(p);
            itemDiv.innerHTML = `
                <span class="low-stock-name">${p.name}</span>
                <span class="low-stock-qty">${stockText} left</span>
            `;
            alertList.appendChild(itemDiv);
        }
    });

    document.getElementById('low-stock-badge').textContent = `${lowStockCount} Alert${lowStockCount !== 1 ? 's' : ''}`;
    if (lowStockCount === 0) {
        alertList.innerHTML = '<div class="empty-list">No low stock items. Everything looking good!</div>';
    }

    // Render Chart.js
    renderDashboardChart();
}

function renderDashboardChart() {
    const canvas = document.getElementById('analytics-chart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    
    const monthlyData = {};
    for (let i = 29; i >= 0; i--) {
        const d = new Date();
        d.setDate(d.getDate() - i);
        const dateStr = d.toISOString().split('T')[0];
        monthlyData[dateStr] = { sales: 0, purchases: 0, profit: 0 };
    }

    state.db.transactions.forEach(t => {
        if (monthlyData[t.transaction_date]) {
            if (t.status === 'sale') {
                monthlyData[t.transaction_date].sales += (t.sale_price * t.quantity);
                monthlyData[t.transaction_date].profit += t.profit;
            } else {
                monthlyData[t.transaction_date].purchases += (t.purchase_price * t.quantity);
            }
        }
    });

    const labels = Object.keys(monthlyData).map(dateStr => {
        const parts = dateStr.split('-');
        return `${parts[1]}/${parts[2]}`; // mm/dd format
    });
    const salesArr = Object.values(monthlyData).map(m => m.sales);
    const purchasesArr = Object.values(monthlyData).map(m => m.purchases);
    const profitsArr = Object.values(monthlyData).map(m => m.profit);

    if (window.dashboardChartInstance) {
        window.dashboardChartInstance.destroy();
    }

    const isDark = state.settings.dark_mode === 'true';
    const gridColor = isDark ? '#374151' : '#e2e8f0';
    const labelColor = isDark ? '#9ca3af' : '#64748b';

    window.dashboardChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Sales ($)',
                    data: salesArr,
                    backgroundColor: '#10b981',
                    borderColor: '#10b981',
                    borderRadius: 4
                },
                {
                    label: 'Purchases ($)',
                    data: purchasesArr,
                    backgroundColor: '#ef4444',
                    borderColor: '#ef4444',
                    borderRadius: 4
                },
                {
                    label: 'Net Profit ($)',
                    data: profitsArr,
                    type: 'line',
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79, 70, 229, 0.1)',
                    tension: 0.3,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: labelColor }
                }
            },
            scales: {
                x: {
                    grid: { color: gridColor },
                    ticks: { color: labelColor }
                },
                y: {
                    grid: { color: gridColor },
                    ticks: { color: labelColor }
                }
            }
        }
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

function populatePurchaseModalOptions() {
    populateVendorSelect('purchase-vendor');
    const select = document.getElementById('purchase-product');
    if (!select) return;
    select.innerHTML = '<option value="">Choose Product...</option>';
    state.db.products.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = p.name;
        select.appendChild(opt);
    });
}

function populateSaleModalOptions() {
    const custSelect = document.getElementById('sale-customer');
    if (custSelect) {
        custSelect.innerHTML = '<option value="0">Walk-in Customer (Guest)</option>';
        state.db.customers.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = c.name;
            custSelect.appendChild(opt);
        });
    }

    const prodSelect = document.getElementById('sale-product');
    if (prodSelect) {
        prodSelect.innerHTML = '<option value="">Choose Product...</option>';
        state.db.products.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = p.name;
            prodSelect.appendChild(opt);
        });
    }
}

async function handlePurchaseSubmit(e) {
    e.preventDefault();
    const packType = document.getElementById('purchase-pack-type').value;
    const purchaseData = {
        product_id: parseInt(document.getElementById('purchase-product').value),
        vendor_id: parseInt(document.getElementById('purchase-vendor').value),
        quantity: parseInt(document.getElementById('purchase-quantity').value),
        purchase_price: parseFloat(document.getElementById('purchase-unit-cost').value),
        sale_price: parseFloat(document.getElementById('purchase-unit-sale').value),
        transaction_date: document.getElementById('purchase-date').value
    };

    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/transactions/purchase`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(purchaseData)
            });
            const res = await resp.json();
            if (res.success) {
                closeModal('modal-purchase');
                showToast(res.message);
                loadDashboardData();
            }
        } catch (e) {
            showToast('API transaction failed.', 'danger');
        }
    } else {
        const product = state.db.products.find(p => p.id == purchaseData.product_id);
        const vendor = state.db.vendors.find(v => v.id == purchaseData.vendor_id);

        if (product && vendor) {
            const ratio = packType === 'outer' ? (parseInt(product.units_per_outer) || 1) : 1;
            const actualQty = purchaseData.quantity * ratio;
            const actualUnitCost = purchaseData.purchase_price / ratio;
            const actualUnitSale = purchaseData.sale_price / ratio;

            product.quantity += actualQty;
            product.purchase_price = actualUnitCost;
            product.sale_price = actualUnitSale;
            product.profit = actualUnitSale - actualUnitCost;

            vendor.total_purchases += (purchaseData.purchase_price * purchaseData.quantity);

            const transactionId = state.db.transactions.length > 0 ? Math.max(...state.db.transactions.map(t => t.id)) + 1 : 1;
            const newT = {
                id: transactionId,
                product_id: product.id,
                vendor_id: vendor.id,
                customer_id: null,
                purchase_price: actualUnitCost,
                sale_price: actualUnitSale,
                profit: 0,
                quantity: actualQty,
                transaction_date: purchaseData.transaction_date,
                status: 'purchase',
                created_at: new Date().toISOString()
            };
            state.db.transactions.push(newT);

            const displayUnit = packType === 'outer' ? (product.outer_pack || 'outer') : 'unit';
            state.db.notifications.unshift({
                id: state.db.notifications.length > 0 ? Math.max(...state.db.notifications.map(n => n.id)) + 1 : 1,
                title: 'New Purchase Alert',
                message: `Purchased ${purchaseData.quantity} ${displayUnit}(s) of "${product.name}" from supplier "${vendor.company_name}".`,
                type: 'new_purchase',
                transaction_id: transactionId,
                is_read: false,
                created_at: new Date().toISOString()
            });

            saveOfflineDatabase();
            closeModal('modal-purchase');
            showToast('Purchase recorded successfully.');
            loadDashboardData();
        }
    }
}

async function handleSaleSubmit(e) {
    e.preventDefault();
    const packType = document.getElementById('sale-pack-type').value;
    const saleData = {
        product_id: parseInt(document.getElementById('sale-product').value),
        customer_id: parseInt(document.getElementById('sale-customer').value),
        quantity: parseInt(document.getElementById('sale-quantity').value),
        sale_price: parseFloat(document.getElementById('sale-unit-price').value),
        transaction_date: document.getElementById('sale-date').value
    };

    const product = state.db.products.find(p => p.id == saleData.product_id);
    if (!product) return;

    const ratio = packType === 'outer' ? (parseInt(product.units_per_outer) || 1) : 1;
    const actualQty = saleData.quantity * ratio;

    if (product.quantity < actualQty) {
        const errorAlert = document.getElementById('sale-validation-error');
        errorAlert.classList.remove('hide');
        setTimeout(() => errorAlert.classList.add('hide'), 3000);
        return;
    }

    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/transactions/sell`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(saleData)
            });
            const res = await resp.json();
            if (res.success) {
                closeModal('modal-sale');
                showToast(res.message);
                loadDashboardData();
            } else {
                showToast(res.message, 'danger');
            }
        } catch (e) {
            showToast('API transaction failed.', 'danger');
        }
    } else {
        const customer = state.db.customers.find(c => c.id == saleData.customer_id) || null;

        if (product) {
            product.quantity -= actualQty;

            const totalSaleValue = saleData.sale_price * saleData.quantity;
            if (customer) {
                customer.total_orders += 1;
                customer.total_amount += totalSaleValue;
                customer.last_purchase_date = saleData.transaction_date;
            }

            const totalProfit = totalSaleValue - (product.purchase_price * actualQty);

            const transactionId = state.db.transactions.length > 0 ? Math.max(...state.db.transactions.map(t => t.id)) + 1 : 1;
            const newT = {
                id: transactionId,
                product_id: product.id,
                vendor_id: null,
                customer_id: customer ? customer.id : null,
                purchase_price: product.purchase_price,
                sale_price: saleData.sale_price / ratio,
                profit: totalProfit,
                quantity: actualQty,
                transaction_date: saleData.transaction_date,
                status: 'sale',
                created_at: new Date().toISOString()
            };
            state.db.transactions.push(newT);

            const customerName = customer ? customer.name : 'Walk-in Customer';
            const displayUnit = packType === 'outer' ? (product.outer_pack || 'outer') : 'unit';

            state.db.notifications.unshift({
                id: state.db.notifications.length > 0 ? Math.max(...state.db.notifications.map(n => n.id)) + 1 : 1,
                title: 'New Sale Alert',
                message: `Sold ${saleData.quantity} ${displayUnit}(s) of "${product.name}" to "${customerName}". Total: ${state.settings.currency}${totalSaleValue.toFixed(2)}.`,
                type: 'new_sale',
                transaction_id: transactionId,
                is_read: false,
                created_at: new Date().toISOString()
            });

            if (product.quantity <= state.settings.reorder_level) {
                triggerLowStockNotification(product);
            }

            const billInvoiceId = `INV-${Date.now().toString().slice(-6)}`;
            saveOfflineDatabase();

            const uom = product.unit_type || 'Pcs';
            const pack = product.packing_type || 'Single';
            const outerName = product.outer_pack || 'Outer';
            const unitName = pack === 'Single' ? (uom === 'Kg' ? 'Kg' : (uom === 'Ltr' ? 'Ltr' : 'pcs')) : pack;
            const displayName = packType === 'outer' ? `${product.name} (${outerName} of ${ratio} ${unitName}s)` : `${product.name} (Single ${unitName})`;

            state.activeInvoiceReceipt = {
                invoice_id: billInvoiceId,
                customer_name: customerName,
                customer_phone: customer ? (customer.phone || 'N/A') : 'N/A',
                customer_email: customer ? (customer.email || 'N/A') : 'N/A',
                customer_address: customer ? (customer.address || 'N/A') : 'N/A',
                date: saleData.transaction_date,
                items: [{
                    product_id: product.id,
                    name: displayName,
                    quantity: saleData.quantity,
                    price: saleData.sale_price,
                    total: totalSaleValue
                }],
                subtotal: totalSaleValue,
                discountPct: 0,
                discountAmount: 0,
                taxPct: 0,
                taxAmount: 0,
                grandTotal: totalSaleValue,
                paymentMethod: 'Cash'
            };

            renderInvoiceReceipt(state.activeInvoiceReceipt);
            closeModal('modal-sale');
            openModal('modal-invoice-receipt');

            showToast('Product sale recorded successfully.');
            loadDashboardData();
        }
    }
}

function renderInvoiceReceipt(bill) {
    const container = document.getElementById('invoice-a4-printout');
    const cur = state.settings.currency;
    
    let logoHtml = '';
    if (state.settings.company_logo) {
        logoHtml = `<img src="${state.settings.company_logo}" alt="Logo" style="max-height: 50px; margin-bottom: 10px;">`;
    }
    
    let itemsRows = '';
    bill.items.forEach((item, index) => {
        itemsRows += `
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid var(--border-color);">${index + 1}</td>
                <td style="padding: 8px 0; border-bottom: 1px solid var(--border-color);"><strong>${item.name}</strong></td>
                <td style="padding: 8px 0; border-bottom: 1px solid var(--border-color); text-align: center;">${item.quantity}</td>
                <td style="padding: 8px 0; border-bottom: 1px solid var(--border-color); text-align: right;">${cur}${parseFloat(item.price).toFixed(2)}</td>
                <td style="padding: 8px 0; border-bottom: 1px solid var(--border-color); text-align: right;"><strong>${cur}${parseFloat(item.total).toFixed(2)}</strong></td>
            </tr>
        `;
    });

    container.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid var(--primary); padding-bottom: 15px;">
            <div>
                ${logoHtml}
                <h1 style="font-size: 20px; font-weight: 700; color: var(--text-main); margin: 0;">${state.settings.company_name}</h1>
                <p style="font-size: 11px; color: var(--text-muted); margin: 4px 0 0 0;">${state.settings.pdf_header}</p>
            </div>
            <div style="text-align: right;">
                <h2 style="font-size: 16px; color: var(--primary); font-weight: 700; margin: 0;">SALES INVOICE</h2>
                <p style="font-size: 11px; margin: 4px 0 0 0;"><strong>Invoice ID:</strong> ${bill.invoice_id}</p>
                <p style="font-size: 11px; margin: 2px 0 0 0;"><strong>Date:</strong> ${bill.date}</p>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px; font-size: 11px;">
            <div>
                <h4 style="font-weight: 700; color: var(--text-muted); margin-bottom: 5px; text-transform: uppercase;">Billed To:</h4>
                <p style="margin: 0; font-size: 13px; font-weight: 600;"><strong>${bill.customer_name}</strong></p>
                <p style="margin: 3px 0 0 0;"><strong>Phone:</strong> ${bill.customer_phone}</p>
                <p style="margin: 2px 0 0 0;"><strong>Email:</strong> ${bill.customer_email}</p>
                <p style="margin: 2px 0 0 0;"><strong>Address:</strong> ${bill.customer_address}</p>
            </div>
            <div style="text-align: right;">
                <h4 style="font-weight: 700; color: var(--text-muted); margin-bottom: 5px; text-transform: uppercase;">Payment Details:</h4>
                <p style="margin: 0;"><strong>Payment Method:</strong> ${bill.paymentMethod}</p>
                <p style="margin: 2px 0 0 0;"><strong>Status:</strong> Paid / Completed</p>
            </div>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-top: 25px; font-size: 11px; text-align: left;">
            <thead>
                <tr style="border-bottom: 2px solid var(--text-main); font-weight: 700;">
                    <th style="padding: 6px 0; width: 40px;">#</th>
                    <th style="padding: 6px 0;">Item Details</th>
                    <th style="padding: 6px 0; text-align: center; width: 60px;">Qty</th>
                    <th style="padding: 6px 0; text-align: right; width: 100px;">Rate</th>
                    <th style="padding: 6px 0; text-align: right; width: 100px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                ${itemsRows}
            </tbody>
        </table>

        <div style="display: flex; justify-content: flex-end; margin-top: 25px; font-size: 11px;">
            <table style="width: 250px; border-collapse: collapse;">
                <tr>
                    <td style="padding: 4px 0; color: var(--text-muted);">Subtotal</td>
                    <td style="padding: 4px 0; text-align: right; font-weight: 600;">${cur}${bill.subtotal.toFixed(2)}</td>
                </tr>
                <tr>
                    <td style="padding: 4px 0; color: var(--text-muted);">Discount (${bill.discountPct}%)</td>
                    <td style="padding: 4px 0; text-align: right; font-weight: 600;">-${cur}${bill.discountAmount.toFixed(2)}</td>
                </tr>
                <tr>
                    <td style="padding: 4px 0; color: var(--text-muted);">Tax / VAT (${bill.taxPct}%)</td>
                    <td style="padding: 4px 0; text-align: right; font-weight: 600;">+${cur}${bill.taxAmount.toFixed(2)}</td>
                </tr>
                <tr style="border-top: 2px solid var(--text-main); font-size: 13px; font-weight: 700; color: var(--primary);">
                    <td style="padding: 8px 0;">Grand Total</td>
                    <td style="padding: 8px 0; text-align: right;">${cur}${bill.grandTotal.toFixed(2)}</td>
                </tr>
            </table>
        </div>

        <div style="border-top: 1px solid var(--border-color); margin-top: 40px; padding-top: 10px; display: flex; justify-content: space-between; align-items: center; font-size: 8px; color: var(--text-muted);">
            <span>${state.settings.pdf_footer.replace('{page_number}', '1')}</span>
            <span>Thank you for your business!</span>
        </div>
    `;
}

function downloadInvoicePDF() {
    const bill = state.activeInvoiceReceipt;
    if (!bill) {
        showToast('No active invoice receipt loaded.', 'danger');
        return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4'
    });

    const cur = state.settings.currency;

    doc.setFillColor(79, 70, 229);
    doc.rect(0, 0, 210, 20, 'F');

    doc.setTextColor(255, 255, 255);
    doc.setFont('Helvetica', 'bold');
    doc.setFontSize(16);
    doc.text(state.settings.company_name.toUpperCase(), 15, 13);
    
    doc.setFontSize(8);
    doc.setFont('Helvetica', 'normal');
    doc.text(state.settings.pdf_header, 15, 17);

    doc.setTextColor(30, 41, 59);
    doc.setFontSize(22);
    doc.setFont('Helvetica', 'bold');
    doc.text('SALES INVOICE', 125, 40);

    doc.setFontSize(9);
    doc.setFont('Helvetica', 'bold');
    doc.text('Invoice Ref ID:', 125, 48);
    doc.setFont('Helvetica', 'normal');
    doc.text(bill.invoice_id, 155, 48);

    doc.setFont('Helvetica', 'bold');
    doc.text('Invoice Date:', 125, 53);
    doc.setFont('Helvetica', 'normal');
    doc.text(bill.date, 155, 53);

    doc.setFont('Helvetica', 'bold');
    doc.text('Payment Method:', 125, 58);
    doc.setFont('Helvetica', 'normal');
    doc.text(bill.paymentMethod, 155, 58);

    doc.setFontSize(10);
    doc.setFont('Helvetica', 'bold');
    doc.setTextColor(71, 85, 105);
    doc.text('CUSTOMER INFO:', 15, 40);

    doc.setFontSize(12);
    doc.setFont('Helvetica', 'bold');
    doc.setTextColor(30, 41, 59);
    doc.text(bill.customer_name, 15, 47);

    doc.setFontSize(9);
    doc.setFont('Helvetica', 'normal');
    doc.setTextColor(100, 116, 139);
    doc.text(`Phone: ${bill.customer_phone}`, 15, 53);
    doc.text(`Email: ${bill.customer_email}`, 15, 58);
    doc.text(`Address: ${bill.customer_address}`, 15, 63);

    let currentY = 75;
    doc.setFillColor(241, 245, 249);
    doc.rect(15, currentY, 180, 8, 'F');
    doc.setDrawColor(203, 213, 225);
    doc.line(15, currentY, 195, currentY);
    doc.line(15, currentY + 8, 195, currentY + 8);

    doc.setTextColor(71, 85, 105);
    doc.setFont('Helvetica', 'bold');
    doc.setFontSize(9);
    doc.text('#', 18, currentY + 5);
    doc.text('ITEM DETAILS', 28, currentY + 5);
    doc.text('QTY', 110, currentY + 5);
    doc.text('RATE', 135, currentY + 5);
    doc.text('AMOUNT', 165, currentY + 5);

    doc.setFont('Helvetica', 'normal');
    doc.setTextColor(30, 41, 59);
    currentY += 8;

    bill.items.forEach((item, index) => {
        doc.text((index + 1).toString(), 18, currentY + 5);
        doc.setFont('Helvetica', 'bold');
        doc.text(item.name, 28, currentY + 5);
        doc.setFont('Helvetica', 'normal');
        doc.text(item.quantity.toString(), 110, currentY + 5);
        doc.text(`${cur}${parseFloat(item.price).toFixed(2)}`, 135, currentY + 5);
        doc.text(`${cur}${parseFloat(item.total).toFixed(2)}`, 165, currentY + 5);

        doc.setDrawColor(226, 232, 240);
        doc.line(15, currentY + 8, 195, currentY + 8);
        currentY += 8;
    });

    currentY += 5;
    doc.setFont('Helvetica', 'normal');
    doc.setTextColor(100, 116, 139);
    
    doc.text('Subtotal:', 125, currentY);
    doc.text(`${cur}${bill.subtotal.toFixed(2)}`, 165, currentY);
    currentY += 5;

    doc.text(`Discount (${bill.discountPct}%):`, 125, currentY);
    doc.text(`-${cur}${bill.discountAmount.toFixed(2)}`, 165, currentY);
    currentY += 5;

    doc.text(`Tax (${bill.taxPct}%):`, 125, currentY);
    doc.text(`+${cur}${bill.taxAmount.toFixed(2)}`, 165, currentY);
    currentY += 5;

    doc.setDrawColor(30, 41, 59);
    doc.line(125, currentY, 195, currentY);
    currentY += 5;

    doc.setFont('Helvetica', 'bold');
    doc.setTextColor(79, 70, 229);
    doc.setFontSize(11);
    doc.text('GRAND TOTAL:', 125, currentY);
    doc.text(`${cur}${bill.grandTotal.toFixed(2)}`, 165, currentY);

    const footerText = state.settings.pdf_footer.replace('{page_number}', '1');
    doc.setFont('Helvetica', 'normal');
    doc.setFontSize(8);
    doc.setTextColor(148, 163, 184);
    doc.line(15, 275, 195, 275);
    doc.text(footerText, 15, 281);
    doc.text('Thank you for shopping with us!', 145, 281);

    doc.save(`invoice_${bill.invoice_id}.pdf`);
    showToast('Invoice PDF downloaded successfully.');
}
