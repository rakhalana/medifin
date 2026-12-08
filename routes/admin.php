<?php

use App\Http\Controllers\Admin\AuditAndBackupController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VendorController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Monthly Reports
Route::get('/reports/monthly', [ReportController::class, 'index'])->name('reports.monthly');
Route::get('/reports/monthly/export.csv', [ReportController::class, 'exportCsv'])->name('reports.csv');
Route::get('/reports/monthly/export.pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');

// 1. Users & Roles
Route::resource('users', UserController::class)->except(['show']);
Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle');

// 2. Vendors / Shops (approval workflow)
Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
Route::get('/vendors/{shop}', [VendorController::class, 'show'])->name('vendors.show');
Route::patch('/vendors/{shop}/approve', [VendorController::class, 'approve'])->name('vendors.approve');
Route::patch('/vendors/{shop}/reject', [VendorController::class, 'reject'])->name('vendors.reject');
Route::patch('/vendors/{shop}/suspend', [VendorController::class, 'suspend'])->name('vendors.suspend');
Route::patch('/vendors/{shop}/activate', [VendorController::class, 'activate'])->name('vendors.activate');

// 3. Categories
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

// 4. Brands (Merek)
Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
Route::patch('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');

// 5. Units (Satuan Alat)
Route::get('/units', [UnitController::class, 'index'])->name('units.index');
Route::post('/units', [UnitController::class, 'store'])->name('units.store');
Route::patch('/units/{unit}', [UnitController::class, 'update'])->name('units.update');
Route::delete('/units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');

// 6. Products (Cross-Vendor)
Route::resource('products', ProductController::class)->except(['show']);
Route::patch('/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])->name('products.toggle');

// 7. Provinces & Cities
Route::get('/regions', [RegionController::class, 'index'])->name('regions.index');
Route::post('/regions/provinces', [RegionController::class, 'storeProvince'])->name('regions.provinces.store');
Route::patch('/regions/provinces/{province}', [RegionController::class, 'updateProvince'])->name('regions.provinces.update');
Route::delete('/regions/provinces/{province}', [RegionController::class, 'destroyProvince'])->name('regions.provinces.destroy');
Route::post('/regions/cities', [RegionController::class, 'storeCity'])->name('regions.cities.store');
Route::patch('/regions/cities/{city}', [RegionController::class, 'updateCity'])->name('regions.cities.update');
Route::delete('/regions/cities/{city}', [RegionController::class, 'destroyCity'])->name('regions.cities.destroy');

// 8. Orders & Shipping
Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
Route::patch('/orders/{order:order_number}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

// 9. Payment Methods & Banks
Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment_methods.index');
Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment_methods.store');
Route::patch('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment_methods.update');
Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment_methods.destroy');

// 10. Guest Book & Feedback
Route::get('/feedback', [FeedbackController::class, 'index'])->name('feedback.index');
Route::delete('/feedback/{feedbackEntry}', [FeedbackController::class, 'destroy'])->name('feedback.destroy');

// 11. Tax & Store Settings
Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
Route::patch('/settings', [SettingController::class, 'update'])->name('settings.update');

// 12. Audit Logs, AI Logs & Backup Exports
Route::get('/audit-logs', [AuditAndBackupController::class, 'auditLogs'])->name('audit_logs.index');
Route::get('/backups', [AuditAndBackupController::class, 'backups'])->name('backups.index');
Route::post('/backups/export.json', [AuditAndBackupController::class, 'exportJson'])->name('backups.json');
Route::post('/backups/table/{table}.csv', [AuditAndBackupController::class, 'exportTableCsv'])->name('backups.csv');
