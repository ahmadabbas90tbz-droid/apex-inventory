function formatBillingProductStock(p) {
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

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('billing-product-select')) {
        loadBillingPageData();
        initBillingListeners();
    }
});

function initBillingListeners() {
    const packSelect = document.getElementById('billing-pack-type');
    const priceInput = document.getElementById('billing-item-price');

    // Dynamic Select Product trigger
    document.getElementById('billing-product-select').addEventListener('change', (e) => {
        const prodId = parseInt(e.target.value);
        if (!prodId) {
            document.getElementById('billing-stock-avail').textContent = '0 units';
            priceInput.value = '';
            packSelect.innerHTML = '<option value="single">Single Unit</option>';
            return;
        }
        const prod = state.db.products.find(p => p.id === prodId);
        if (prod) {
            document.getElementById('billing-stock-avail').textContent = formatBillingProductStock(prod);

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

            packSelect.innerHTML = optionsHtml;
            packSelect.value = 'single';
            priceInput.value = parseFloat(prod.sale_price).toFixed(2);
        }
    });

    // When pack unit type is changed, update the price
    packSelect.addEventListener('change', (e) => {
        const selectedOption = e.target.options[e.target.selectedIndex];
        if (selectedOption) {
            const price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
            priceInput.value = price.toFixed(2);
        }
    });

    // Add Item button
    document.getElementById('btn-add-billing-item').addEventListener('click', addBillingItemToCart);

    // Live calculation listeners for Tax/Discount inputs
    document.getElementById('billing-discount').addEventListener('input', updateBillingSummary);
    document.getElementById('billing-tax').addEventListener('input', updateBillingSummary);

    // Checkout button
    document.getElementById('btn-checkout-bill').addEventListener('click', checkoutBillingCart);

    // Close Receipt button
    document.getElementById('btn-close-receipt').addEventListener('click', () => {
        closeModal('modal-invoice-receipt');
    });

    // PDF receipt download trigger
    document.getElementById('btn-download-receipt-pdf').addEventListener('click', downloadInvoicePDF);

    // Print receipt trigger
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

    // Add Customer quick modal trigger
    const quickAddCust = document.getElementById('btn-billing-add-customer');
    if (quickAddCust) {
        quickAddCust.addEventListener('click', () => {
            const form = document.getElementById('customer-form');
            if (form) form.reset();
            const idInput = document.getElementById('customer-id');
            if (idInput) idInput.value = '';
            const modalTitle = document.getElementById('customer-modal-title');
            if (modalTitle) modalTitle.textContent = 'Add Customer Profile';
            openModal('modal-customer');
        });
    }

    // Modal Customer Submit listener on billing page
    const custForm = document.getElementById('customer-form');
    if (custForm) {
        custForm.addEventListener('submit', handleBillingCustomerSubmit);
    }
}

function loadBillingPageData() {
    // Populate Customers list selector
    const custSelect = document.getElementById('billing-customer-select');
    if (custSelect) {
        const currentSelectedVal = custSelect.value;
        custSelect.innerHTML = '<option value="0">Walk-in Customer (Guest)</option>';
        state.db.customers.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id;
            opt.textContent = `${c.name} (${c.phone})`;
            if (c.id == currentSelectedVal) opt.selected = true;
            custSelect.appendChild(opt);
        });
    }

    // Populate Product Selector
    const prodSelect = document.getElementById('billing-product-select');
    prodSelect.innerHTML = '<option value="">Select product to add...</option>';
    state.db.products.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.id;
        opt.textContent = `${p.name} (Stock: ${p.quantity})`;
        prodSelect.appendChild(opt);
    });

    // Reset stock text and input price
    document.getElementById('billing-stock-avail').textContent = '0 units';
    document.getElementById('billing-item-price').value = '';
    document.getElementById('billing-item-qty').value = 1;

    renderBillingCartTable();
    updateBillingSummary();
}

function renderBillingCartTable() {
    const tbody = document.getElementById('billing-cart-tbody');
    tbody.innerHTML = '';
    const cur = state.settings.currency;

    if (state.billingCart.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="empty-list">No items added to the bill yet.</td></tr>';
        return;
    }

    state.billingCart.forEach((item, index) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${item.name}</strong></td>
            <td>${cur}${parseFloat(item.price).toFixed(2)}</td>
            <td>
                <input type="number" min="1" value="${item.quantity}" class="form-control form-control-sm d-inline-block" style="width: 70px;" onchange="updateCartItemQty(${index}, this.value)">
            </td>
            <td><strong>${cur}${parseFloat(item.total).toFixed(2)}</strong></td>
            <td>
                <button class="btn-table-action delete" onclick="removeBillingCartItem(${index})" title="Remove item"><i data-lucide="trash-2"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    });
    lucide.createIcons();
}
function addBillingItemToCart() {
    const prodSelect = document.getElementById('billing-product-select');
    const prodId = parseInt(prodSelect.value);
    const qtyInput = document.getElementById('billing-item-qty');
    const qty = parseInt(qtyInput.value);
    const priceInput = document.getElementById('billing-item-price');
    const price = parseFloat(priceInput.value);
    const packSelect = document.getElementById('billing-pack-type');
    const packType = packSelect.value;

    if (!prodId || isNaN(qty) || qty <= 0 || isNaN(price) || price < 0) {
        showToast('Please select a valid product, quantity, and unit price.', 'warning');
        return;
    }

    const prod = state.db.products.find(p => p.id === prodId);
    if (!prod) return;

    // Get ratio
    const ratio = packType === 'outer' ? (parseInt(prod.units_per_outer) || 1) : 1;
    const requestedSingles = qty * ratio;

    // Check available stock by summing actual_qty of same product in cart
    const existingActualQty = state.billingCart
        .filter(item => item.product_id === prodId)
        .reduce((sum, item) => sum + (item.actual_qty || item.quantity), 0);

    const totalRequestedSingles = existingActualQty + requestedSingles;

    if (totalRequestedSingles > prod.quantity) {
        showToast(`Insufficient stock. Available: ${prod.quantity} units. Requested total: ${totalRequestedSingles} units.`, 'danger');
        return;
    }

    const uom = prod.unit_type || 'Pcs';
    const pack = prod.packing_type || 'Single';
    const outerName = prod.outer_pack || 'Outer';
    const unitName = pack === 'Single' ? (uom === 'Kg' ? 'Kg' : (uom === 'Ltr' ? 'Ltr' : 'pcs')) : pack;
    const displayName = packType === 'outer' ? `${prod.name} (${outerName} of ${ratio} ${unitName}s)` : `${prod.name} (Single ${unitName})`;

    // Check if exact same product and pack type already exists in cart, if so update quantity
    const existingInCart = state.billingCart.find(item => item.product_id === prodId && item.pack_type === packType);

    if (existingInCart) {
        existingInCart.quantity += qty;
        existingInCart.actual_qty = existingInCart.quantity * ratio;
        existingInCart.total = existingInCart.quantity * price;
    } else {
        state.billingCart.push({
            product_id: prodId,
            name: displayName,
            quantity: qty,
            pack_type: packType,
            ratio: ratio,
            actual_qty: requestedSingles,
            price: price,
            total: qty * price
        });
    }

    // Reset selectors
    prodSelect.value = '';
    qtyInput.value = 1;
    document.getElementById('billing-stock-avail').textContent = '0 units';
    priceInput.value = '';
    packSelect.innerHTML = '<option value="single">Single Unit</option>';

    renderBillingCartTable();
    updateBillingSummary();
    showToast('Product added to bill.');
}

function updateCartItemQty(index, newQty) {
    const qty = parseInt(newQty);
    if (isNaN(qty) || qty <= 0) {
        renderBillingCartTable();
        return;
    }

    const item = state.billingCart[index];
    const prod = state.db.products.find(p => p.id === item.product_id);
    if (!prod) return;

    const ratio = item.ratio || 1;
    const requestedSingles = qty * ratio;

    // Check stock against other cart items
    const otherCartActualQty = state.billingCart
        .filter((it, idx) => it.product_id === item.product_id && idx !== index)
        .reduce((sum, it) => sum + (it.actual_qty || it.quantity), 0);

    const totalRequestedSingles = otherCartActualQty + requestedSingles;

    if (totalRequestedSingles > prod.quantity) {
        showToast(`Cannot set quantity to ${qty}. Available stock: ${prod.quantity} units.`, 'danger');
        renderBillingCartTable();
        return;
    }

    item.quantity = qty;
    item.actual_qty = requestedSingles;
    item.total = qty * item.price;

    renderBillingCartTable();
    updateBillingSummary();
}
function removeBillingCartItem(index) {
    state.billingCart.splice(index, 1);
    renderBillingCartTable();
    updateBillingSummary();
    showToast('Item removed from bill.', 'info');
}

function updateBillingSummary() {
    let subtotal = 0;
    state.billingCart.forEach(item => {
        subtotal += item.total;
    });

    const discountPct = parseFloat(document.getElementById('billing-discount').value) || 0;
    const taxPct = parseFloat(document.getElementById('billing-tax').value) || 0;

    const discountAmount = subtotal * (discountPct / 100);
    const taxAmount = (subtotal - discountAmount) * (taxPct / 100);
    const grandTotal = subtotal - discountAmount + taxAmount;

    const cur = state.settings.currency;
    document.getElementById('billing-subtotal').textContent = `${cur}${subtotal.toFixed(2)}`;
    document.getElementById('billing-grand-total').textContent = `${cur}${grandTotal.toFixed(2)}`;
}

async function checkoutBillingCart() {
    if (state.billingCart.length === 0) {
        showToast('Your billing cart is empty. Please add items to checkout.', 'warning');
        return;
    }

    const custId = parseInt(document.getElementById('billing-customer-select').value);
    let customerName = 'Walk-in Customer';
    let customerObj = null;

    if (custId > 0) {
        customerObj = state.db.customers.find(c => c.id === custId);
        if (customerObj) {
            customerName = customerObj.name;
        }
    }

    const discountPct = parseFloat(document.getElementById('billing-discount').value) || 0;
    const taxPct = parseFloat(document.getElementById('billing-tax').value) || 0;
    const paymentMethod = document.getElementById('billing-payment-method').value;

    let subtotal = 0;
    state.billingCart.forEach(item => {
        subtotal += item.total;
    });

    const discountAmount = subtotal * (discountPct / 100);
    const taxAmount = (subtotal - discountAmount) * (taxPct / 100);
    const grandTotal = subtotal - discountAmount + taxAmount;

    const dateStr = new Date().toISOString().split('T')[0];
    
    state.billingCart.forEach(item => {
        const prod = state.db.products.find(p => p.id === item.product_id);
        if (prod) {
            const actualQty = item.actual_qty || item.quantity;
            const ratio = item.ratio || 1;
            prod.quantity -= actualQty;
            const itemProfit = item.total - (prod.purchase_price * actualQty);

            const transactionId = state.db.transactions.length > 0 ? Math.max(...state.db.transactions.map(t => t.id)) + 1 : 1;
            const newT = {
                id: transactionId,
                product_id: prod.id,
                vendor_id: null,
                customer_id: custId > 0 ? custId : null,
                purchase_price: prod.purchase_price,
                sale_price: item.price / ratio,
                profit: itemProfit,
                quantity: actualQty,
                transaction_date: dateStr,
                status: 'sale',
                created_at: new Date().toISOString()
            };
            state.db.transactions.push(newT);

            if (prod.quantity <= state.settings.reorder_level) {
                triggerLowStockNotification(prod);
            }
        }
    });

    if (customerObj) {
        customerObj.total_orders += 1;
        customerObj.total_amount += grandTotal;
        customerObj.last_purchase_date = dateStr;
    }

    if (state.isOnline) {
        (async () => {
            for (const item of state.billingCart) {
                const actualQty = item.actual_qty || item.quantity;
                const ratio = item.ratio || 1;
                const itemSalePrice = item.price / ratio;
                try {
                    await fetch(`${state.apiUrl}/transactions/sell`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            product_id: item.product_id,
                            customer_id: custId > 0 ? custId : 1,
                            quantity: actualQty,
                            sale_price: itemSalePrice,
                            transaction_date: dateStr
                        })
                    });
                } catch (err) {
                    console.error('API checkout failed for item', item, err);
                }
            }
            if (typeof syncDatabaseFromServer === 'function') {
                await syncDatabaseFromServer();
            }
        })();
    }

    const billInvoiceId = `INV-${Date.now().toString().slice(-6)}`;
    saveOfflineDatabase();

    state.activeInvoiceReceipt = {
        invoice_id: billInvoiceId,
        customer_name: customerName,
        customer_phone: customerObj ? customerObj.phone : 'N/A',
        customer_email: customerObj ? customerObj.email : 'N/A',
        customer_address: customerObj ? customerObj.address : 'N/A',
        date: dateStr,
        items: [...state.billingCart],
        subtotal: subtotal,
        discountPct: discountPct,
        discountAmount: discountAmount,
        taxPct: taxPct,
        taxAmount: taxAmount,
        grandTotal: grandTotal,
        paymentMethod: paymentMethod
    };

    renderInvoiceReceipt(state.activeInvoiceReceipt);
    openModal('modal-invoice-receipt');

    state.db.notifications.unshift({
        id: state.db.notifications.length > 0 ? Math.max(...state.db.notifications.map(n => n.id)) + 1 : 1,
        title: 'New POS Invoice Completed',
        message: `Invoice ${billInvoiceId} generated for ${customerName}. Total: ${state.settings.currency}${grandTotal.toFixed(2)}.`,
        type: 'new_sale',
        transaction_id: null,
        is_read: false,
        created_at: new Date().toISOString()
    });
    saveOfflineDatabase();
    
    state.billingCart = [];
    document.getElementById('billing-discount').value = 0;
    document.getElementById('billing-tax').value = 0;
    document.getElementById('billing-payment-method').selectedIndex = 0;
    
    loadBillingPageData();
    showToast(`Invoice ${billInvoiceId} checked out successfully.`);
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

async function handleBillingCustomerSubmit(e) {
    e.preventDefault();
    const customerData = {
        name: document.getElementById('customer-name').value,
        phone: document.getElementById('customer-phone').value,
        email: document.getElementById('customer-email').value,
        address: document.getElementById('customer-address').value,
    };

    if (state.isOnline) {
        try {
            const resp = await fetch(`${state.apiUrl}/customers`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(customerData)
            });
            const result = await resp.json();
            if (result.success) {
                closeModal('modal-customer');
                showToast(result.message);
                
                // Add to offline cache and select it
                const newId = result.data ? result.data.id : (state.db.customers.length > 0 ? Math.max(...state.db.customers.map(c => c.id)) + 1 : 1);
                customerData.id = newId;
                customerData.total_orders = 0;
                customerData.total_amount = 0;
                customerData.last_purchase_date = null;
                customerData.created_at = new Date().toISOString();
                state.db.customers.push(customerData);
                saveOfflineDatabase();

                loadBillingPageData();
                document.getElementById('billing-customer-select').value = newId;
            }
        } catch (e) {
            showToast('Failed to save customer', 'danger');
        }
    } else {
        const newId = state.db.customers.length > 0 ? Math.max(...state.db.customers.map(c => c.id)) + 1 : 1;
        customerData.id = newId;
        customerData.total_orders = 0;
        customerData.total_amount = 0.00;
        customerData.last_purchase_date = null;
        customerData.created_at = new Date().toISOString();
        state.db.customers.push(customerData);
        
        saveOfflineDatabase();
        closeModal('modal-customer');
        showToast('Customer added successfully.');
        
        loadBillingPageData();
        document.getElementById('billing-customer-select').value = newId;
    }
}

// Bind globally for list events
window.updateCartItemQty = updateCartItemQty;
window.removeBillingCartItem = removeBillingCartItem;
window.loadBillingPageData = loadBillingPageData;
