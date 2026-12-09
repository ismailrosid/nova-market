<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\InventoryController as AdminInventoryController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\StorefrontSettingController as AdminStorefrontSettingController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StorefrontController;
use Illuminate\Support\Facades\Route;

// Public Storefront & Catalog
Route::get('/storefront/home', [StorefrontController::class, 'home']);
Route::get('/categories', [StorefrontController::class, 'categories']);
Route::get('/brands', [StorefrontController::class, 'brands']);
Route::get('/shipping-methods', [StorefrontController::class, 'shippingMethods']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);

// Shopping Cart (supports guest X-Cart-Token or authenticated Sanctum user)
Route::prefix('cart')->group(function () {
    Route::get('/', [CartController::class, 'show']);
    Route::post('/items', [CartController::class, 'addItem']);
    Route::patch('/items/{itemId}', [CartController::class, 'updateItem']);
    Route::delete('/items/{itemId}', [CartController::class, 'removeItem']);
    Route::delete('/', [CartController::class, 'clear']);
});

// Checkout & Payment Simulation
Route::post('/checkout', [CheckoutController::class, 'placeOrder']);
Route::post('/orders/{orderNumber}/simulate-payment', [CheckoutController::class, 'simulatePayment']);
Route::get('/orders/{orderNumber}/confirmation', [CheckoutController::class, 'showOrderByNumber']);

// Authentication
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
    });
});

// Authenticated Customer Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/products/{product}/reviews', [ProductController::class, 'storeReview']);
    Route::apiResource('addresses', AddressController::class)->except(['show']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{orderNumber}', [OrderController::class, 'show']);
});

// Admin Protected Routes
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'overview']);

    Route::post('/products/upload-image', [AdminProductController::class, 'uploadImage']);
    Route::apiResource('products', AdminProductController::class);

    Route::apiResource('categories', AdminCategoryController::class)->except(['show']);

    Route::get('/inventory', [AdminInventoryController::class, 'index']);
    Route::patch('/inventory/{product}', [AdminInventoryController::class, 'update']);

    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus']);

    Route::get('/customers', [AdminCustomerController::class, 'index']);
    Route::get('/customers/{customer}', [AdminCustomerController::class, 'show']);

    Route::get('/storefront-settings', [AdminStorefrontSettingController::class, 'show']);
    Route::put('/storefront-settings', [AdminStorefrontSettingController::class, 'update']);
});
