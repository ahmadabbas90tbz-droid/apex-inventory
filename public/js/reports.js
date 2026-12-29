let activeGeneratedReportData = null;

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('report-type')) {
        loadReportsData();
        initReportsListeners();
    }
});

function initReportsListeners() {
    document.getElementById('report-form').addEventListener('submit', handleReportSubmit);
    document.getElementById('btn-print-report').addEventListener('click', () => {
        window.print();
    });
    document.getElementById('btn-download-pdf').addEventListener('click', generatePDFFile);
}

function loadReportsData() {
    // Populate dropdowns selectors
    const prodSel = document.getElementById('report-product-select');
    prodSel.innerHTML = '';
    state.db.products.forEach(p => {
        prodSel.innerHTML += `<option value="${p.id}">${p.name}</option>`;
    });

    const custSel = document.getElementById('report-customer-select');
    custSel.innerHTML = '';
    state.db.customers.forEach(c => {
        custSel.innerHTML += `<option value="${c.id}">${c.name}</option>`;
    });

    const vendSel = document.getElementById('report-vendor-select');
    vendSel.innerHTML = '';
    state.db.vendors.forEach(v => {
        vendSel.innerHTML += `<option value="${v.id}">${v.company_name}</option>`;
    });

    // Handle conditional dropdown displays based on selected report type
    const reportType = document.getElementById('report-type');
    
    const updateConditionalFields = () => {
        const type = reportType.value;
        
        document.getElementById('report-product-select-group').classList.add('hide');
        document.getElementById('report-customer-select-group').classList.add('hide');
        document.getElementById('report-vendor-select-group').classList.add('hide');

        if (type.startsWith('product_')) {
            document.getElementById('report-product-select-group').classList.remove('hide');
        } else if (type === 'customer_history') {
            document.getElementById('report-customer-select-group').classList.remove('hide');
        } else if (type === 'vendor_history') {
            document.getElementById('report-vendor-select-group').classList.remove('hide');
        }
    };

    reportType.addEventListener('change', updateConditionalFields);
    updateConditionalFields();
}

function handleReportSubmit(e) {
    e.preventDefault();
    const type = document.getElementById('report-type').value;
    const start = document.getElementById('report-start-date').value;
    const end = document.getElementById('report-end-date').value;
    
    const prodId = document.getElementById('report-product-select').value;
    const custId = document.getElementById('report-customer-select').value;
    const vendId = document.getElementById('report-vendor-select').value;

    const previewDiv = document.getElementById('report-a4-preview');
    previewDiv.innerHTML = '';

    // Build standard A4 Structure
    const report = compileReportDetails(type, { start, end, prodId, custId, vendId });
    activeGeneratedReportData = report;

    const cur = state.settings.currency;

    const headerHtml = `
        <div class="a4-header">
            <div class="a4-header-top">
                <img class="a4-logo" src="${state.settings.company_logo || 'images/logo.png'}" alt="Logo">
                <div class="a4-title-section">
                    <h1>${state.settings.pdf_header}</h1>
                    <p>Generated on: ${new Date().toLocaleDateString()}</p>
                </div>
            </div>
            <div class="a4-meta-grid">
                <div class="a4-meta-block">
                    <h5>Statement For:</h5>
                    <p>${report.title}</p>
                </div>
                <div class="a4-meta-block">
                    <h5>Date Range:</h5>
                    <p>${start ? start : 'Beginning'} to ${end ? end : 'Present'}</p>
                </div>
                <div class="a4-meta-block" style="text-align: right;">
                    <h5>Status:</h5>
                    <p>Official Record</p>
                </div>
            </div>
        </div>
    `;

    let bodyHtml = '';
    
    if (type.startsWith('product_')) {
        bodyHtml = `
            <div style="font-size: 12px; margin-bottom: 20px;">
                <p style="margin-bottom: 8px;"><strong>Product Name:</strong> ${report.product ? report.product.name : 'N/A'}</p>
                <p style="margin-bottom: 8px;"><strong>Category:</strong> ${report.product ? report.product.category : 'N/A'}</p>
                <p style="margin-bottom: 8px;"><strong>Current Quantity In Stock:</strong> ${report.product ? report.product.quantity : 0} pcs</p>
                <p style="margin-bottom: 8px;"><strong>Purchase Unit Price:</strong> ${cur}${report.product ? report.product.purchase_price.toFixed(2) : '0.00'}</p>
                <p style="margin-bottom: 8px;"><strong>Sale Unit Price:</strong> ${cur}${report.product ? report.product.sale_price.toFixed(2) : '0.00'}</p>
                <p style="margin-bottom: 8px;"><strong>Net Profit per item:</strong> ${cur}${report.product ? report.product.profit.toFixed(2) : '0.00'}</p>
            </div>
        `;

        if (type === 'product_customer' && report.transactions.length > 0) {
            bodyHtml += `
                <h3>Linked Customer Sales Transactions</h3>
                <table class="a4-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Customer Name</th>
                            <th>Qty</th>
                            <th>Sale Unit Price</th>
                            <th>Total Sold</th>
                            <th>Total Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${report.transactions.map(t => {
                            const totalVal = t.sale_price * t.quantity;
                            return `
                                <tr>
                                    <td>${t.transaction_date}</td>
                                    <td><strong>${t.customer_name}</strong></td>
                                    <td>${t.quantity}</td>
                                    <td>${cur}${t.sale_price.toFixed(2)}</td>
                                    <td><strong>${cur}${totalVal.toFixed(2)}</strong></td>
                                    <td>${cur}${t.profit.toFixed(2)}</td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            `;
        } else if (type === 'product_vendor' && report.product) {
            const vendor = state.db.vendors.find(v => v.id == report.product.vendor_id);
            const supName = vendor ? vendor.company_name : 'No Primary Supplier';
            const contact = vendor ? vendor.contact_person : '-';
            const phone = vendor ? vendor.phone : '-';
            const email = vendor ? vendor.email : '-';

            bodyHtml += `
                <div style="margin-top: 15px; border-top: 1px solid #cbd5e1; padding-top: 15px;">
                    <h3 style="margin-bottom: 10px;">Primary Supplier Details</h3>
                    <p style="margin-bottom: 6px;"><strong>Company Name:</strong> ${supName}</p>
                    <p style="margin-bottom: 6px;"><strong>Contact Person:</strong> ${contact}</p>
                    <p style="margin-bottom: 6px;"><strong>Phone:</strong> ${phone}</p>
                    <p style="margin-bottom: 6px;"><strong>Email:</strong> ${email}</p>
                </div>
            `;
        }
    } else if (type === 'customer_history' || type === 'vendor_history') {
        bodyHtml = `
            <table class="a4-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product Details</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    ${report.transactions.map(t => {
                        const price = type === 'customer_history' ? t.sale_price : t.purchase_price;
                        const total = price * t.quantity;
                        return `
                            <tr>
                                <td>${t.transaction_date}</td>
                                <td><strong>${t.product_name}</strong></td>
                                <td>${t.quantity}</td>
                                <td>${cur}${price.toFixed(2)}</td>
                                <td><strong>${cur}${total.toFixed(2)}</strong></td>
                            </tr>
                        `;
                    }).join('')}
                    ${report.transactions.length === 0 ? '<tr><td colspan="5" style="text-align: center; color: #64748b;">No transactions recorded.</td></tr>' : ''}
                </tbody>
            </table>
        `;
    } else if (type === 'sales_report' || type === 'purchases_report' || type === 'profit_report') {
        bodyHtml = `
            <table class="a4-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product Details</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total Amount</th>
                        <th>Profit Generated</th>
                    </tr>
                </thead>
                <tbody>
                    ${report.transactions.map(t => {
                        const price = t.status === 'sale' ? t.sale_price : t.purchase_price;
                        const total = price * t.quantity;
                        return `
                            <tr>
                                <td>${t.transaction_date}</td>
                                <td><strong>${t.product_name}</strong></td>
                                <td><span style="font-size: 8px; font-weight:700; padding: 2px 6px; border-radius: 4px; background-color: ${t.status === 'sale' ? '#d1fae5' : '#e0f2fe'}">${t.status.toUpperCase()}</span></td>
                                <td>${t.quantity}</td>
                                <td>${cur}${price.toFixed(2)}</td>
                                <td><strong>${cur}${total.toFixed(2)}</strong></td>
                                <td>${t.status === 'sale' ? cur + t.profit.toFixed(2) : '-'}</td>
                            </tr>
                        `;
                    }).join('')}
                    ${report.transactions.length === 0 ? '<tr><td colspan="7" style="text-align: center; color: #64748b;">No records found.</td></tr>' : ''}
                </tbody>
            </table>
        `;
    }

    const summaryHtml = `
        <div class="a4-summary">
            <table class="a4-summary-table">
                <tr>
                    <td>Total Quantity:</td>
                    <td style="text-align: right; font-weight:600;">${report.summary.totalQty}</td>
                </tr>
                <tr>
                    <td>Total Financial Value:</td>
                    <td style="text-align: right; font-weight:600;">${cur}${report.summary.totalAmount.toFixed(2)}</td>
                </tr>
                ${report.summary.totalProfit !== undefined ? `
                <tr class="total">
                    <td>Net Profit:</td>
                    <td style="text-align: right;">${cur}${report.summary.totalProfit.toFixed(2)}</td>
                </tr>` : ''}
            </table>
        </div>
    `;

    const footerText = state.settings.pdf_footer.replace('{page_number}', '1');
    const footerHtml = `
        <div class="a4-footer">
            <span>${footerText}</span>
            <span>Apex Systems Inc. © 2026</span>
        </div>
    `;

    previewDiv.innerHTML = `
        ${headerHtml}
        ${bodyHtml}
        ${summaryHtml}
        ${footerHtml}
    `;
    
    // Render pdf/print action container visible
    document.getElementById('report-action-buttons').classList.remove('hide');
}

function compileReportDetails(type, params) {
    const { start, end, prodId, custId, vendId } = params;
    const report = {
        title: '',
        transactions: [],
        summary: { totalQty: 0, totalAmount: 0 }
    };

    let transactions = state.db.transactions.filter(t => {
        const matchesStart = start === '' || t.transaction_date >= start;
        const matchesEnd = end === '' || t.transaction_date <= end;
        return matchesStart && matchesEnd;
    });

    if (type.startsWith('product_')) {
        const product = state.db.products.find(p => p.id == prodId);
        report.product = product;
        report.title = `Product Statement: ${product ? product.name : 'Unknown Product'}`;
        
        if (type === 'product_customer') {
            const productSales = transactions.filter(t => t.product_id == prodId && t.status === 'sale');
            report.transactions = productSales.map(t => {
                const cust = state.db.customers.find(c => c.id == t.customer_id);
                return {
                    ...t,
                    customer_name: cust ? cust.name : 'Unknown Customer'
                };
            });
            report.summary.totalQty = report.transactions.reduce((acc, t) => acc + t.quantity, 0);
            report.summary.totalAmount = report.transactions.reduce((acc, t) => acc + (t.sale_price * t.quantity), 0);
            report.summary.totalProfit = report.transactions.reduce((acc, t) => acc + t.profit, 0);
        } else {
            report.summary.totalQty = product ? product.quantity : 0;
            report.summary.totalAmount = product ? (product.quantity * product.sale_price) : 0;
        }
    } else if (type === 'customer_history') {
        const cust = state.db.customers.find(c => c.id == custId);
        report.title = `Customer Sales History: ${cust ? cust.name : 'Unknown Customer'}`;
        
        report.transactions = transactions.filter(t => t.customer_id == custId && t.status === 'sale').map(t => {
            const prod = state.db.products.find(p => p.id == t.product_id);
            return {
                ...t,
                product_name: prod ? prod.name : 'Unknown Product'
            };
        });
        report.summary.totalQty = report.transactions.reduce((acc, t) => acc + t.quantity, 0);
        report.summary.totalAmount = report.transactions.reduce((acc, t) => acc + (t.sale_price * t.quantity), 0);
        report.summary.totalProfit = report.transactions.reduce((acc, t) => acc + t.profit, 0);
    } else if (type === 'vendor_history') {
        const vend = state.db.vendors.find(v => v.id == vendId);
        report.title = `Vendor Purchases Statement: ${vend ? vend.company_name : 'Unknown Vendor'}`;

        report.transactions = transactions.filter(t => t.vendor_id == vendId && t.status === 'purchase').map(t => {
            const prod = state.db.products.find(p => p.id == t.product_id);
            return {
                ...t,
                product_name: prod ? prod.name : 'Unknown Product'
            };
        });
        report.summary.totalQty = report.transactions.reduce((acc, t) => acc + t.quantity, 0);
        report.summary.totalAmount = report.transactions.reduce((acc, t) => acc + (t.purchase_price * t.quantity), 0);
    } else if (type === 'sales_report') {
        report.title = `General Sales Audit Report`;
        report.transactions = transactions.filter(t => t.status === 'sale').map(t => {
            const prod = state.db.products.find(p => p.id == t.product_id);
            return {
                ...t,
                product_name: prod ? prod.name : 'Unknown Product'
            };
        });
        report.summary.totalQty = report.transactions.reduce((acc, t) => acc + t.quantity, 0);
        report.summary.totalAmount = report.transactions.reduce((acc, t) => acc + (t.sale_price * t.quantity), 0);
        report.summary.totalProfit = report.transactions.reduce((acc, t) => acc + t.profit, 0);
    } else if (type === 'purchases_report') {
        report.title = `General Inventory Purchases Report`;
        report.transactions = transactions.filter(t => t.status === 'purchase').map(t => {
            const prod = state.db.products.find(p => p.id == t.product_id);
            return {
                ...t,
                product_name: prod ? prod.name : 'Unknown Product'
            };
        });
        report.summary.totalQty = report.transactions.reduce((acc, t) => acc + t.quantity, 0);
        report.summary.totalAmount = report.transactions.reduce((acc, t) => acc + (t.purchase_price * t.quantity), 0);
    } else if (type === 'profit_report') {
        report.title = `General Profitability Statements Audits`;
        report.transactions = transactions.filter(t => t.status === 'sale').map(t => {
            const prod = state.db.products.find(p => p.id == t.product_id);
            return {
                ...t,
                product_name: prod ? prod.name : 'Unknown Product'
            };
        });
        report.summary.totalQty = report.transactions.reduce((acc, t) => acc + t.quantity, 0);
        report.summary.totalAmount = report.transactions.reduce((acc, t) => acc + (t.sale_price * t.quantity), 0);
        report.summary.totalProfit = report.transactions.reduce((acc, t) => acc + t.profit, 0);
    }

    return report;
}

function generatePDFFile() {
    if (!activeGeneratedReportData) {
        showToast('Generate a report preview first.', 'warning');
        return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('p', 'mm', 'a4');
    const cur = state.settings.currency;
    const report = activeGeneratedReportData;

    doc.setFillColor(79, 70, 229); // Indigo
    doc.rect(0, 0, 210, 42, 'F');

    doc.setTextColor(255, 255, 255);
    doc.setFont('Helvetica', 'bold');
    doc.setFontSize(22);
    doc.text(state.settings.company_name.toUpperCase(), 20, 22);

    doc.setFont('Helvetica', 'normal');
    doc.setFontSize(10);
    doc.text(state.settings.pdf_header, 20, 30);

    doc.setFillColor(248, 250, 252);
    doc.rect(20, 50, 170, 28, 'F');
    doc.setDrawColor(226, 232, 240);
    doc.rect(20, 50, 170, 28, 'S');

    doc.setTextColor(30, 41, 59);
    doc.setFont('Helvetica', 'bold');
    doc.text('STATEMENT FOR:', 25, 58);
    doc.setFont('Helvetica', 'normal');
    doc.text(report.title, 25, 64);

    doc.setFont('Helvetica', 'bold');
    doc.text('DATE GENERATED:', 130, 58);
    doc.setFont('Helvetica', 'normal');
    doc.text(new Date().toLocaleDateString(), 130, 64);

    doc.setFont('Helvetica', 'bold');
    doc.text('AUDIT TYPE:', 25, 72);
    doc.setFont('Helvetica', 'normal');
    doc.text(report.product ? 'Product Statement' : 'General Ledger', 58, 72);

    let currentY = 90;

    if (report.product) {
        doc.setFont('Helvetica', 'bold');
        doc.setFontSize(13);
        doc.text('Product Specifications', 20, currentY);
        currentY += 8;

        doc.setFont('Helvetica', 'normal');
        doc.setFontSize(10);
        
        const details = [
            `Name: ${report.product.name}`,
            `Category: ${report.product.category}`,
            `Stock quantity: ${report.product.quantity} units`,
            `Cost price: ${cur}${report.product.purchase_price.toFixed(2)}`,
            `Sale price: ${cur}${report.product.sale_price.toFixed(2)}`,
            `Net Profit unit: ${cur}${report.product.profit.toFixed(2)}`,
        ];

        details.forEach(det => {
            doc.text(det, 25, currentY);
            currentY += 6;
        });
        currentY += 10;
    }

    if (report.transactions.length > 0) {
        doc.setFillColor(241, 245, 249);
        doc.rect(20, currentY, 170, 8, 'F');
        doc.setTextColor(71, 85, 105);
        doc.setFont('Helvetica', 'bold');
        doc.setFontSize(9);

        doc.text('DATE', 22, currentY + 6);
        doc.text('DETAILS', 50, currentY + 6);
        doc.text('QTY', 110, currentY + 6);
        doc.text('UNIT PRICE', 130, currentY + 6);
        doc.text('TOTAL', 165, currentY + 6);
        currentY += 8;

        doc.setFont('Helvetica', 'normal');
        doc.setTextColor(30, 41, 59);

        report.transactions.forEach(t => {
            if (currentY > 260) {
                doc.addPage();
                currentY = 20;
            }

            const label = t.product_name || t.customer_name || 'Stock item';
            const price = t.status === 'sale' ? t.sale_price : t.purchase_price;
            const total = price * t.quantity;

            doc.text(t.transaction_date, 22, currentY + 6);
            doc.text(label.substring(0, 30), 50, currentY + 6);
            doc.text(t.quantity.toString(), 110, currentY + 6);
            doc.text(`${cur}${price.toFixed(2)}`, 130, currentY + 6);
            doc.text(`${cur}${total.toFixed(2)}`, 165, currentY + 6);

            doc.setDrawColor(241, 245, 249);
            doc.line(20, currentY + 8, 190, currentY + 8);

            currentY += 9;
        });
    }

    if (currentY > 240) {
        doc.addPage();
        currentY = 20;
    }
    currentY += 10;
    doc.setDrawColor(79, 70, 229);
    doc.line(120, currentY, 190, currentY);
    currentY += 6;

    doc.setFont('Helvetica', 'bold');
    doc.text('TOTAL QUANTITY:', 120, currentY);
    doc.setFont('Helvetica', 'normal');
    doc.text(report.summary.totalQty.toString(), 165, currentY);
    currentY += 6;

    doc.setFont('Helvetica', 'bold');
    doc.text('TOTAL VALUE:', 120, currentY);
    doc.setFont('Helvetica', 'normal');
    doc.text(`${cur}${report.summary.totalAmount.toFixed(2)}`, 165, currentY);
    
    if (report.summary.totalProfit !== undefined) {
        currentY += 6;
        doc.setFont('Helvetica', 'bold');
        doc.setTextColor(16, 185, 129); // green success
        doc.text('NET PROFIT:', 120, currentY);
        doc.setFont('Helvetica', 'normal');
        doc.text(`${cur}${report.summary.totalProfit.toFixed(2)}`, 165, currentY);
    }

    doc.save(`statement_${report.title.toLowerCase().replace(/\s+/g, '_')}.pdf`);
    showToast('PDF Document downloaded successfully!');
}
