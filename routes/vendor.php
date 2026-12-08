<?php

use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Controllers\Vendor\OrderController;
use App\Http\Controllers\Vendor\ProductController;
use App\Http\Controllers\Vendor\ReportController;
use App\Http\Controllers\Vendor\ShopProfileController;
use Illuminate\Support\Facades\Route;

// Pending / rejected / suspended vendors can always inspect application status
Route::get('/status', [DashboardController::class, 'status'])->name('status');

// Full vendor portal (requires approved shop)
Route::middleware('vendor.approved')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('products', ProductController::class)->except(['show']);

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order:order_number}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export.csv', [ReportController::class, 'exportCsv'])->name('reports.csv');

    Route::get('/profile', [ShopProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ShopProfileController::class, 'update'])->name('profile.update');
});
