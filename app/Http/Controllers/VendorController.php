<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\Transaction;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $query = Vendor::query();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json($query->orderBy('company_name', 'asc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'address' => 'nullable|string',
        ]);

        $vendor = Vendor::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Vendor created successfully.',
            'vendor' => $vendor
        ], 201);
    }

    public function show(Vendor $vendor)
    {
        return response()->json($vendor);
    }

    public function update(Request $request, Vendor $vendor)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'address' => 'nullable|string',
        ]);

        $vendor->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Vendor updated successfully.',
            'vendor' => $vendor
        ]);
    }

    public function destroy(Vendor $vendor)
    {
        $vendor->delete();
        return response()->json([
            'success' => true,
            'message' => 'Vendor deleted successfully.'
        ]);
    }

    /**
     * Get products supplied by the vendor.
     */
    public function products(Vendor $vendor)
    {
        return response()->json($vendor->products()->orderBy('name', 'asc')->get());
    }

    /**
     * Get purchase transactions from the vendor.
     */
    public function history(Vendor $vendor)
    {
        $history = Transaction::with('product')
            ->where('vendor_id', $vendor->id)
            ->where('status', 'purchase')
            ->orderBy('transaction_date', 'desc')
            ->get();

        return response()->json($history);
    }
}
