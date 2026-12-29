<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Setting;
use App\Models\Vendor;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\Notification;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create default admin user
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('admin123'),
            ]
        );

        // 2. Create default settings
        $settings = [
            'company_name' => 'Apex Inventory',
            'currency' => '$',
            'reorder_level' => '5',
            'pdf_header' => 'Apex Inventory Management Systems',
            'pdf_footer' => 'Generated automatically by Apex Software. Page {page_number}',
            'dark_mode' => 'false',
        ];

        foreach ($settings as $key => $value) {
            Setting::setValue($key, $value);
        }

        // 3. Create mock Vendors
        $vendor1 = Vendor::create([
            'company_name' => 'Global Tech Distributors',
            'contact_person' => 'John Doe',
            'phone' => '+1-555-0199',
            'email' => 'sales@globaltech.com',
            'address' => '100 Silicon Blvd, California, USA',
            'total_purchases' => 12000.00
        ]);

        $vendor2 = Vendor::create([
            'company_name' => 'Nexus Office Supplies',
            'contact_person' => 'Sarah Connor',
            'phone' => '+1-555-0144',
            'email' => 'info@nexusoffice.com',
            'address' => '250 Stationery St, New York, USA',
            'total_purchases' => 1500.00
        ]);

        // 4. Create mock Customers
        $customer1 = Customer::create([
            'name' => 'Alex Rivera',
            'phone' => '+1-555-0188',
            'email' => 'alex.rivera@gmail.com',
            'address' => '789 Maple Ave, Brooklyn, NY',
            'total_orders' => 3,
            'total_amount' => 4500.00,
            'last_purchase_date' => '2026-05-18'
        ]);

        $customer2 = Customer::create([
            'name' => 'Emily Watson',
            'phone' => '+1-555-0155',
            'email' => 'emily.w@yahoo.com',
            'address' => '456 Pine Road, Seattle, WA',
            'total_orders' => 1,
            'total_amount' => 800.00,
            'last_purchase_date' => '2026-05-19'
        ]);

        // 5. Create mock Products
        $product1 = Product::create([
            'name' => 'Latitude 5420 Laptop',
            'category' => 'Electronics',
            'quantity' => 12,
            'purchase_price' => 800.00,
            'sale_price' => 1200.00,
            'profit' => 400.00,
            'vendor_id' => $vendor1->id,
            'description' => 'Dell Latitude 14-inch professional laptop.'
        ]);

        $product2 = Product::create([
            'name' => 'Ergonomic Office Chair',
            'category' => 'Furniture',
            'quantity' => 4, // low stock alert trigger!
            'purchase_price' => 150.00,
            'sale_price' => 250.00,
            'profit' => 100.00,
            'vendor_id' => $vendor2->id,
            'description' => 'High back breathable mesh office chair.'
        ]);

        $product3 = Product::create([
            'name' => 'Logitech MX Master 3S',
            'category' => 'Accessories',
            'quantity' => 25,
            'purchase_price' => 60.00,
            'sale_price' => 100.00,
            'profit' => 40.00,
            'vendor_id' => $vendor1->id,
            'description' => 'Performance wireless ergonomic mouse.'
        ]);

        // 6. Create some transactions
        // Purchase Transaction 1
        $t1 = Transaction::create([
            'product_id' => $product1->id,
            'vendor_id' => $vendor1->id,
            'customer_id' => null,
            'purchase_price' => 800.00,
            'sale_price' => 1200.00,
            'profit' => 400.00,
            'quantity' => 15,
            'transaction_date' => '2026-05-10',
            'status' => 'purchase',
        ]);

        // Sale Transaction 1
        $t2 = Transaction::create([
            'product_id' => $product1->id,
            'vendor_id' => null,
            'customer_id' => $customer1->id,
            'purchase_price' => 800.00,
            'sale_price' => 1200.00,
            'profit' => 400.00,
            'quantity' => 3,
            'transaction_date' => '2026-05-18',
            'status' => 'sale',
        ]);

        // Create low stock notification for product2
        Notification::create([
            'title' => 'Low Stock Alert',
            'message' => 'Product "Ergonomic Office Chair" is low in stock. Current quantity: 4. Reorder suggested.',
            'type' => 'low_stock',
            'transaction_id' => null,
            'is_read' => false
        ]);
    }
}
