<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SettingController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/me', [AuthController::class, 'me']);
Route::post('/change-password', [AuthController::class, 'changePassword']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);

// Public status check (helps frontend auto-detect Laravel server presence)
Route::get('/status', function () {
    return response()->json([
        'status' => 'online',
        'app_name' => 'Apex Inventory Laravel API',
        'version' => '1.0.0'
    ]);
});

// Protect all other routes with session or token auth (configured for local sessions)
Route::middleware('auth:sanctum')->group(function () {
    
    // Products
    Route::apiResource('products', ProductController::class);

    // Customers
    Route::apiResource('customers', CustomerController::class);
    Route::get('customers/{customer}/history', [CustomerController::class, 'history']);

    // Vendors
    Route::apiResource('vendors', VendorController::class);
    Route::get('vendors/{vendor}/products', [VendorController::class, 'products']);
    Route::get('vendors/{vendor}/history', [VendorController::class, 'history']);

    // Transactions
    Route::get('transactions', [TransactionController::class, 'index']);
    Route::post('transactions/purchase', [TransactionController::class, 'purchase']);
    Route::post('transactions/sell', [TransactionController::class, 'sell']);
    Route::get('transactions/summary', [TransactionController::class, 'summary']);

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('notifications/{id}', [NotificationController::class, 'destroy']);
    Route::delete('notifications/clear-all', [NotificationController::class, 'clearAll']);

    // Settings
    Route::get('settings', [SettingController::class, 'index']);
    Route::post('settings', [SettingController::class, 'update']);
    Route::get('settings/backup', [SettingController::class, 'backup']);
    Route::post('settings/restore', [SettingController::class, 'restore']);
});
