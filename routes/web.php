<?php

use App\Http\Controllers\Admin\AddStockController;
use App\Http\Controllers\Admin\CategoriesProductController;
use App\Http\Controllers\Admin\DashboardPartnerController;
use App\Http\Controllers\Admin\LocationMarketController;
use App\Http\Controllers\Admin\PartnerAuthController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVoucherController;
use App\Http\Controllers\Admin\SalesTransactionController;
use App\Http\Controllers\Admin\ShippingMethodController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\CartItemController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewProductController;
use App\Http\Controllers\UserAddressController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductCatalogController::class, 'index'])->name('welcome');
Route::get('/products/{product}', [ProductCatalogController::class, 'show'])->name('products.show');

Route::get('/beranda', [ProductCatalogController::class, 'beranda'])
    ->middleware(['auth', 'verified'])
    ->name('beranda');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::resource('addresses', UserAddressController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->names('addresses');

    Route::resource('cart', CartItemController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['cart' => 'cart_item'])
        ->names('cart');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout/addresses', [CheckoutController::class, 'storeAddress'])->name('checkout.addresses.store');
    Route::post('/checkout/snap-token', [CheckoutController::class, 'createSnapToken'])->name('checkout.snap-token');
    Route::post('/checkout/complete', [CheckoutController::class, 'complete'])->name('checkout.complete');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('/orders/{order}/finish', [OrderController::class, 'finish'])->name('orders.finish');
    Route::post('/orders/{order}/buy-again', [OrderController::class, 'buyAgain'])->name('orders.buy-again');
    Route::get('/orders/{order}/review', [ReviewProductController::class, 'create'])->name('orders.reviews.create');
    Route::post('/orders/{order}/review', [ReviewProductController::class, 'store'])->name('orders.reviews.store');
});

// Admin / Partner Authentication & Dashboard
Route::get('/loginPartner', [PartnerAuthController::class, 'create'])->name('partner.login');
Route::post('/loginPartner', [PartnerAuthController::class, 'store'])->name('partner.login.store');
Route::post('/logoutPartner', [PartnerAuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('partner.logout');

Route::middleware('admin')->group(function () {
    Route::get('/DashboardPartner', [DashboardPartnerController::class, 'index'])
        ->name('partner.dashboard');

    Route::resource('admin/categories', CategoriesProductController::class)
        ->only(['index', 'store', 'edit', 'update', 'destroy'])
        ->parameters(['categories' => 'category'])
        ->names('partner.categories');

    Route::resource('admin/products', ProductController::class)
        ->except(['show'])
        ->names('partner.products');

    Route::resource('admin/shipping', ShippingMethodController::class)
        ->only(['index', 'store', 'edit', 'update', 'destroy'])
        ->parameters(['shipping' => 'shipping'])
        ->names('partner.shipping');

    Route::resource('admin/location_market', LocationMarketController::class)
        ->only(['index', 'store', 'edit', 'update', 'destroy'])
        ->parameters(['location_market' => 'location_market'])
        ->names('partner.location-market');

    Route::resource('admin/vouchers', VoucherController::class)
        ->except(['show'])
        ->names('partner.vouchers');

    Route::resource('admin/add-stock', AddStockController::class)
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->parameters(['add-stock' => 'add_stock'])
        ->names('partner.add-stock');

    Route::resource('admin/product-vouchers', ProductVoucherController::class)
        ->except(['show'])
        ->parameters(['product-vouchers' => 'product_voucher'])
        ->names('partner.product-vouchers');

    Route::resource('admin/sales-transactions', SalesTransactionController::class)
        ->only(['index', 'show', 'update'])
        ->parameters(['sales-transactions' => 'order'])
        ->names('partner.sales-transactions');
    Route::get('admin/sales-transactions/{order}/invoice', [SalesTransactionController::class, 'invoice'])
        ->name('partner.sales-transactions.invoice');
});

require __DIR__.'/auth.php';
