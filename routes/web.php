<?php

use App\Http\Controllers\Admin\CategoriesProductController;
use App\Http\Controllers\Admin\DashboardPartnerController;
use App\Http\Controllers\Admin\PartnerAuthController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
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
});

require __DIR__.'/auth.php';
