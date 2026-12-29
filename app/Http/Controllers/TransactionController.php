<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['product', 'vendor', 'customer']);

        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }

        if ($request->has('start_date') && $request->start_date != '') {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date != '') {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->whereHas('product', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        return response()->json($query->orderBy('transaction_date', 'desc')->get());
    }

    /**
     * Record a purchase transaction (Buying inventory from vendor).
     */
    public function purchase(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'vendor_id' => 'required|exists:vendors,id',
            'quantity' => 'required|integer|min:1',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'transaction_date' => 'required|date',
        ]);

        try {
            $result = DB::transaction(function () use ($validated) {
                $product = Product::findOrFail($validated['product_id']);
                $vendor = Vendor::findOrFail($validated['vendor_id']);

                // Increment stock and update prices
                $product->quantity += $validated['quantity'];
                $product->purchase_price = $validated['purchase_price'];
                $product->sale_price = $validated['sale_price'];
                $product->profit = $validated['sale_price'] - $validated['purchase_price'];
                $product->save();

                // Increment vendor's total purchases amount
                $totalPurchaseCost = $validated['purchase_price'] * $validated['quantity'];
                $vendor->total_purchases += $totalPurchaseCost;
                $vendor->save();

                // Record transaction
                $transaction = Transaction::create([
                    'product_id' => $product->id,
                    'vendor_id' => $vendor->id,
                    'customer_id' => null,
                    'purchase_price' => $validated['purchase_price'],
                    'sale_price' => $validated['sale_price'],
                    'profit' => 0,
                    'quantity' => $validated['quantity'],
                    'transaction_date' => $validated['transaction_date'],
                    'status' => 'purchase',
                ]);

                // Create alert notification
                Notification::create([
                    'title' => 'New Purchase Alert',
                    'message' => "Purchased {$validated['quantity']} units of \"{$product->name}\" from vendor \"{$vendor->company_name}\".",
                    'type' => 'new_purchase',
                    'transaction_id' => $transaction->id,
                    'is_read' => false
                ]);

                return $transaction;
            });

            return response()->json([
                'success' => true,
                'message' => 'Inventory purchase recorded successfully.',
                'transaction' => $result
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record purchase: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Record a sale transaction (Selling inventory to customer).
     */
    public function sell(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'customer_id' => 'required|exists:customers,id',
            'quantity' => 'required|integer|min:1',
            'sale_price' => 'required|numeric|min:0',
            'transaction_date' => 'required|date',
        ]);

        try {
            $product = Product::findOrFail($validated['product_id']);

            // Validate stock availability
            if ($product->quantity < $validated['quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient stock. Only {$product->quantity} units of \"{$product->name}\" available."
                ], 422);
            }

            $result = DB::transaction(function () use ($validated, $product) {
                $customer = Customer::findOrFail($validated['customer_id']);

                // Decrement stock
                $product->quantity -= $validated['quantity'];
                $product->save();

                // Update customer history
                $totalSaleValue = $validated['sale_price'] * $validated['quantity'];
                $customer->total_orders += 1;
                $customer->total_amount += $totalSaleValue;
                $customer->last_purchase_date = $validated['transaction_date'];
                $customer->save();

                // Calculate profit based on the item's purchase price when we bought it
                $profitPerItem = $validated['sale_price'] - $product->purchase_price;
                $totalProfit = $profitPerItem * $validated['quantity'];

                // Record transaction
                $transaction = Transaction::create([
                    'product_id' => $product->id,
                    'vendor_id' => null,
                    'customer_id' => $customer->id,
                    'purchase_price' => $product->purchase_price,
                    'sale_price' => $validated['sale_price'],
                    'profit' => $totalProfit,
                    'quantity' => $validated['quantity'],
                    'transaction_date' => $validated['transaction_date'],
                    'status' => 'sale',
                ]);

                // Trigger new sale notification
                Notification::create([
                    'title' => 'New Sale Alert',
                    'message' => "Sold {$validated['quantity']} units of \"{$product->name}\" to customer \"{$customer->name}\". Total: \${$totalSaleValue}.",
                    'type' => 'new_sale',
                    'transaction_id' => $transaction->id,
                    'is_read' => false
                ]);

                // Check low stock warning
                $reorderLevel = (int) Setting::getValue('reorder_level', 5);
                if ($product->quantity <= $reorderLevel) {
                    $type = $product->quantity == 0 ? 'out_of_stock' : 'low_stock';
                    $title = $product->quantity == 0 ? 'Out of Stock Alert' : 'Low Stock Alert';
                    Notification::create([
                        'title' => $title,
                        'message' => "Product \"{$product->name}\" is low in stock. Current quantity: {$product->quantity}. Reorder suggested.",
                        'type' => $type,
                        'is_read' => false
                    ]);
                }

                return $transaction;
            });

            return response()->json([
                'success' => true,
                'message' => 'Product sold successfully.',
                'transaction' => $result
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to record sale: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get financial summary (total sales, purchases, profits).
     */
    public function summary(Request $request)
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = Transaction::query();
        if ($startDate) $query->whereDate('transaction_date', '>=', $startDate);
        if ($endDate) $query->whereDate('transaction_date', '<=', $endDate);

        $transactions = $query->get();

        $totalSales = 0;
        $totalPurchases = 0;
        $totalProfit = 0;

        foreach ($transactions as $t) {
            if ($t->status == 'sale') {
                $totalSales += ($t->sale_price * $t->quantity);
                $totalProfit += $t->profit;
            } else if ($t->status == 'purchase') {
                $totalPurchases += ($t->purchase_price * $t->quantity);
            }
        }

        return response()->json([
            'total_sales' => $totalSales,
            'total_purchases' => $totalPurchases,
            'total_profit' => $totalProfit,
            'transaction_count' => $transactions->count()
        ]);
    }
}
