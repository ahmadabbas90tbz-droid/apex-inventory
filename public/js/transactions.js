document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('transactions-tbody')) {
        loadTransactionsData();
        initTransactionsListeners();
    }
});

function initTransactionsListeners() {
    document.getElementById('transaction-search').addEventListener('input', loadTransactionsData);
    document.getElementById('transaction-status-filter').addEventListener('change', loadTransactionsData);
    document.getElementById('transaction-start-date').addEventListener('change', loadTransactionsData);
    document.getElementById('transaction-end-date').addEventListener('change', loadTransactionsData);
}

async function loadTransactionsData() {
    const tbody = document.getElementById('transactions-tbody');
    tbody.innerHTML = '';

    let list = [];
    const searchVal = document.getElementById('transaction-search').value.toLowerCase();
    const statusVal = document.getElementById('transaction-status-filter').value;
    const startVal = document.getElementById('transaction-start-date').value;
    const endVal = document.getElementById('transaction-end-date').value;

    if (state.isOnline) {
        try {
            let url = `${state.apiUrl}/transactions?search=${searchVal}&status=${statusVal}&start_date=${startVal}&end_date=${endVal}`;
            const resp = await fetch(url);
            list = await resp.json();
        } catch (e) {
            console.error('Failed to get transactions from server, falling back.');
        }
    } else {
        list = state.db.transactions.filter(t => {
            const product = state.db.products.find(p => p.id == t.product_id);
            const prodName = product ? product.name.toLowerCase() : '';
            const matchesSearch = prodName.includes(searchVal);
            
            const matchesStatus = statusVal === '' || t.status === statusVal;
            const matchesStart = startVal === '' || t.transaction_date >= startVal;
            const matchesEnd = endVal === '' || t.transaction_date <= endVal;
            
            return matchesSearch && matchesStatus && matchesStart && matchesEnd;
        });
    }

    // Sort descending by date
    list.sort((a,b) => new Date(b.transaction_date) - new Date(a.transaction_date));

    const cur = state.settings.currency;
    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="empty-list">No transactions found.</td></tr>';
    } else {
        list.forEach(t => {
            const product = state.db.products.find(p => p.id == t.product_id);
            const prodName = product ? product.name : 'Unknown Product';
            let partyName = '-';
            
            if (t.status === 'sale') {
                const customer = state.db.customers.find(c => c.id == t.customer_id);
                partyName = customer ? customer.name : 'Unknown Customer';
            } else {
                const vendor = state.db.vendors.find(v => v.id == t.vendor_id);
                partyName = vendor ? vendor.company_name : 'Unknown Vendor';
            }
            
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${t.transaction_date}</td>
                <td><strong>${prodName}</strong></td>
                <td><span class="badge ${t.status === 'sale' ? 'badge-success' : 'badge-info'}">${t.status.toUpperCase()}</span></td>
                <td>${partyName}</td>
                <td>${t.quantity}</td>
                <td>${cur}${parseFloat(t.purchase_price).toFixed(2)}</td>
                <td>${cur}${parseFloat(t.sale_price).toFixed(2)}</td>
                <td>${t.status === 'sale' ? `<span class="${parseFloat(t.profit) >= 0 ? 'badge badge-success' : 'badge badge-danger'}">${cur}${parseFloat(t.profit).toFixed(2)}</span>` : '<span class="badge badge-info">N/A</span>'}</td>
            `;
            tbody.appendChild(tr);
        });
    }
}
window.loadTransactionsData = loadTransactionsData;
