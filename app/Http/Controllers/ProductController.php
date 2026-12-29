<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Vendor;
use App\Models\Notification;
use App\Models\Setting;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('vendor');

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->has('category') && $request->category != '') {
            $query->where('category', $request->category);
        }

        return response()->json($query->orderBy('name', 'asc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'quantity' => 'required|integer|min:0',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'vendor_id' => 'required|exists:vendors,id',
            'description' => 'nullable|string',
        ]);

        $validated['profit'] = $validated['sale_price'] - $validated['purchase_price'];

        $product = Product::create($validated);

        // Check if quantity is low
        $reorderLevel = (int) Setting::getValue('reorder_level', 5);
        if ($product->quantity <= $reorderLevel) {
            $type = $product->quantity == 0 ? 'out_of_stock' : 'low_stock';
            $title = $product->quantity == 0 ? 'Out of Stock Alert' : 'Low Stock Alert';
            Notification::create([
                'title' => $title,
                'message' => "Product \"{$product->name}\" current quantity: {$product->quantity}. Reorder suggested.",
                'type' => $type,
                'is_read' => false
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product added successfully.',
            'product' => $product->load('vendor')
        ], 201);
    }

    public function show(Product $product)
    {
        return response()->json($product->load('vendor'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'quantity' => 'required|integer|min:0',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'vendor_id' => 'required|exists:vendors,id',
            'description' => 'nullable|string',
        ]);

        $validated['profit'] = $validated['sale_price'] - $validated['purchase_price'];

        $product->update($validated);

        // Check if quantity is low
        $reorderLevel = (int) Setting::getValue('reorder_level', 5);
        if ($product->quantity <= $reorderLevel) {
            $type = $product->quantity == 0 ? 'out_of_stock' : 'low_stock';
            $title = $product->quantity == 0 ? 'Out of Stock Alert' : 'Low Stock Alert';
            Notification::create([
                'title' => $title,
                'message' => "Product \"{$product->name}\" current quantity: {$product->quantity}. Reorder suggested.",
                'type' => $type,
                'is_read' => false
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully.',
            'product' => $product->load('vendor')
        ]);
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.'
        ]);
    }
}
