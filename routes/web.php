<?php

use App\Http\Controllers\Admin\AddStockController;
use App\Http\Controllers\Admin\CategoriesProductController;
use App\Http\Controllers\Admin\DashboardPartnerController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\PartnerAuthController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVoucherController;
use App\Http\Controllers\Admin\ShippingMethodController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\ProfileController;
use App\Models\CategoriesProduct;
use App\Models\Product;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

Route::get('/', function () {
    $categories = Schema::hasTable('categories')
        ? CategoriesProduct::query()->orderBy('name')->get(['id', 'name'])
        : collect();

    $products = Schema::hasTable('products')
        ? Product::query()
            ->with('category:id,name')
            ->orderByDesc('id')
            ->get(['id', 'category_id', 'name', 'price', 'sales_price', 'stock'])
        : collect();

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'categories' => $categories,
        'products' => $products,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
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

    Route::resource('admin/locations', LocationController::class)
        ->except(['show'])
        ->names('partner.locations');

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
});

require __DIR__.'/auth.php';
