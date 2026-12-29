document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('settings-form')) {
        loadSettingsData();
        initSettingsListeners();
    }
});

function initSettingsListeners() {
    document.getElementById('settings-form').addEventListener('submit', handleSettingsSubmit);
    document.getElementById('setting-company-logo-file').addEventListener('change', handleLogoUpload);
    document.getElementById('btn-export-backup').addEventListener('click', handleDatabaseBackup);
    document.getElementById('btn-import-backup').addEventListener('click', handleDatabaseRestore);
}

function loadSettingsData() {
    document.getElementById('setting-company-name').value = state.settings.company_name;
    document.getElementById('setting-currency').value = state.settings.currency;
    document.getElementById('setting-reorder-level').value = state.settings.reorder_level;
    document.getElementById('setting-pdf-header').value = state.settings.pdf_header;
    document.getElementById('setting-pdf-footer').value = state.settings.pdf_footer;
    document.getElementById('setting-dark-mode').checked = state.settings.dark_mode === 'true';

    if (state.settings.company_logo) {
        document.getElementById('setting-logo-preview').src = state.settings.company_logo;
    }
}

async function handleSettingsSubmit(e) {
    e.preventDefault();
    state.settings.company_name = document.getElementById('setting-company-name').value;
    state.settings.currency = document.getElementById('setting-currency').value;
    state.settings.reorder_level = parseInt(document.getElementById('setting-reorder-level').value);
    state.settings.pdf_header = document.getElementById('setting-pdf-header').value;
    state.settings.pdf_footer = document.getElementById('setting-pdf-footer').value;

    const darkCheck = document.getElementById('setting-dark-mode').checked;
    state.settings.dark_mode = darkCheck ? 'true' : 'false';

    if (state.isOnline) {
        await updateServerSettings();
    } else {
        localStorage.setItem('apex_settings', JSON.stringify(state.settings));
    }
    
    // Apply Settings changes
    const nameText = document.getElementById('sidebar-name');
    if (nameText) nameText.textContent = state.settings.company_name;
    const logoImg = document.getElementById('sidebar-logo');
    if (logoImg) logoImg.src = state.settings.company_logo || 'images/logo.png';
    
    applyTheme();
    showToast('Settings saved successfully.');
}

async function updateServerSettings() {
    try {
        await fetch(`${state.apiUrl}/settings`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(state.settings)
        });
    } catch (e) {
        console.error('Failed to save settings on Laravel server', e);
    }
}

function handleLogoUpload(e) {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = async function(event) {
        const base64 = event.target.result;
        state.settings.company_logo = base64;
        document.getElementById('setting-logo-preview').src = base64;
        
        const sideLogo = document.getElementById('sidebar-logo');
        if (sideLogo) sideLogo.src = base64;
        
        if (state.isOnline) {
            await updateServerSettings();
        } else {
            localStorage.setItem('apex_settings', JSON.stringify(state.settings));
        }
        showToast('Company logo updated successfully.');
    };
    reader.readAsDataURL(file);
}

function handleDatabaseBackup() {
    let sql = `-- Apex Inventory Management System Backup\n`;
    sql += `-- Generated on: ${new Date().toISOString()}\n\n`;
    sql += `SET FOREIGN_KEY_CHECKS=0;\n\n`;
    
    const schemas = {
        vendors: ['id', 'company_name', 'contact_person', 'phone', 'email', 'address', 'total_purchases', 'created_at'],
        customers: ['id', 'name', 'phone', 'email', 'address', 'total_orders', 'total_amount', 'last_purchase_date', 'created_at'],
        products: ['id', 'name', 'category', 'quantity', 'unit_type', 'packing_type', 'outer_pack', 'units_per_outer', 'purchase_price', 'sale_price', 'profit', 'vendor_id', 'description', 'created_at'],
        transactions: ['id', 'product_id', 'vendor_id', 'customer_id', 'purchase_price', 'sale_price', 'profit', 'quantity', 'transaction_date', 'status', 'created_at'],
        notifications: ['id', 'title', 'message', 'type', 'transaction_id', 'is_read', 'created_at']
    };
    
    const dumpTable = (name, rows) => {
        sql += `DROP TABLE IF EXISTS \`${name}\`;\n`;
        if (rows.length > 0) {
            sql += `INSERT INTO \`${name}\` VALUES \n`;
            const keys = schemas[name];
            const valueRows = rows.map(r => {
                const vals = keys.map(k => {
                    const v = r[k] !== undefined ? r[k] : null;
                    if (v === null) return 'NULL';
                    if (typeof v === 'number') return v;
                    if (typeof v === 'boolean') return v ? 1 : 0;
                    return `'${v.toString().replace(/'/g, "\\'")}'`;
                });
                return `(${vals.join(', ')})`;
            });
            sql += valueRows.join(',\n') + ';\n\n';
        }
    };

    dumpTable('vendors', state.db.vendors);
    dumpTable('customers', state.db.customers);
    dumpTable('products', state.db.products);
    dumpTable('transactions', state.db.transactions);
    dumpTable('notifications', state.db.notifications);
    sql += `SET FOREIGN_KEY_CHECKS=1;\n`;

    const blob = new Blob([sql], { type: 'text/sql' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `backup_${new Date().toISOString().slice(0, 10)}.sql`;
    link.click();
    showToast('Database exported successfully.');
}

function handleDatabaseRestore() {
    const fileInput = document.getElementById('restore-sql-file');
    const file = fileInput.files[0];
    if (!file) {
        showToast('Please select a .sql file to import.', 'warning');
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        const text = e.target.result;
        
        try {
            const tables = ['vendors', 'customers', 'products', 'transactions', 'notifications'];
            const newDb = { vendors: [], customers: [], products: [], transactions: [], notifications: [] };
            
            tables.forEach(table => {
                const regex = new RegExp(`INSERT INTO \\\`${table}\\\` VALUES[\\s\\S]*?;`, 'g');
                const match = text.match(regex);
                if (match) {
                    const valuesBlock = match[0].substring(match[0].indexOf('VALUES') + 6, match[0].lastIndexOf(';')).trim();
                    const rows = valuesBlock.split(/,\r?\n/);
                    rows.forEach(row => {
                        const cleanRow = row.trim().replace(/^\(|\)$/g, '');
                        const parsedVals = cleanRow.match(/('([^']|\\')*'|\d+(\.\d+)?|NULL)/g);
                        if (parsedVals) {
                            const valArray = parsedVals.map(val => {
                                if (val === 'NULL') return null;
                                if (val.startsWith("'") && val.endsWith("'")) {
                                    return val.substring(1, val.length - 1).replace(/\\'/g, "'");
                                }
                                return parseFloat(val);
                            });

                            if (table === 'vendors') {
                                newDb.vendors.push({
                                    id: parseInt(valArray[0]),
                                    company_name: valArray[1],
                                    contact_person: valArray[2],
                                    phone: valArray[3],
                                    email: valArray[4],
                                    address: valArray[5],
                                    total_purchases: parseFloat(valArray[6]) || 0.0,
                                    created_at: valArray[7]
                                });
                            } else if (table === 'customers') {
                                newDb.customers.push({
                                    id: parseInt(valArray[0]),
                                    name: valArray[1],
                                    phone: valArray[2],
                                    email: valArray[3],
                                    address: valArray[4],
                                    total_orders: parseInt(valArray[5]) || 0,
                                    total_amount: parseFloat(valArray[6]) || 0.0,
                                    last_purchase_date: valArray[7] === 'NULL' || !valArray[7] ? null : valArray[7],
                                    created_at: valArray[8]
                                });
                            } else if (table === 'products') {
                                newDb.products.push({
                                    id: parseInt(valArray[0]),
                                    name: valArray[1],
                                    category: valArray[2],
                                    quantity: parseInt(valArray[3]) || 0,
                                    unit_type: valArray[4] || 'Pcs',
                                    packing_type: valArray[5] || 'Single',
                                    outer_pack: valArray[6] || 'None',
                                    units_per_outer: parseInt(valArray[7]) || 1,
                                    purchase_price: parseFloat(valArray[8]) || 0.0,
                                    sale_price: parseFloat(valArray[9]) || 0.0,
                                    profit: parseFloat(valArray[10]) || 0.0,
                                    vendor_id: isNaN(parseInt(valArray[11])) ? null : parseInt(valArray[11]),
                                    description: valArray[12] === 'NULL' || !valArray[12] ? '' : valArray[12],
                                    created_at: valArray[13]
                                });
                            } else if (table === 'transactions') {
                                newDb.transactions.push({
                                    id: parseInt(valArray[0]),
                                    product_id: parseInt(valArray[1]),
                                    vendor_id: isNaN(parseInt(valArray[2])) ? null : parseInt(valArray[2]),
                                    customer_id: isNaN(parseInt(valArray[3])) ? null : parseInt(valArray[3]),
                                    purchase_price: parseFloat(valArray[4]) || 0.0,
                                    sale_price: parseFloat(valArray[5]) || 0.0,
                                    profit: parseFloat(valArray[6]) || 0.0,
                                    quantity: parseInt(valArray[7]) || 0,
                                    transaction_date: valArray[8],
                                    status: valArray[9],
                                    created_at: valArray[10]
                                });
                            } else if (table === 'notifications') {
                                newDb.notifications.push({
                                    id: parseInt(valArray[0]),
                                    title: valArray[1],
                                    message: valArray[2],
                                    type: valArray[3],
                                    transaction_id: isNaN(parseInt(valArray[4])) ? null : parseInt(valArray[4]),
                                    is_read: valArray[5] == 1 || valArray[5] == 'true',
                                    created_at: valArray[6]
                                });
                            }
                        }
                    });
                }
            });

            Object.assign(state.db, newDb);
            saveOfflineDatabase();
            showToast('Local database restored successfully!');
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        } catch (err) {
            showToast('Failed to parse SQL file. Please check format.', 'danger');
            console.error(err);
        }
    };
    reader.readAsText(file);
}
