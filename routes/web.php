<?php

use App\Http\Controllers\Ai\ChatbotController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\GuestbookController;
use App\Http\Controllers\Storefront\OrderController;
use App\Http\Controllers\System\HealthController;
use App\Http\Controllers\System\LocaleController;
use App\Http\Controllers\System\SessionHeartbeatController;
use Illuminate\Support\Facades\Route;

// Health probe for Render and uptime monitoring
Route::get('/health', HealthController::class)->name('health');

// Language switcher (ID / EN)
Route::get('/locale/{locale}', [LocaleController::class, 'switch'])
    ->whereIn('locale', ['id', 'en'])
    ->name('locale.switch');

// Public multi-vendor storefront
Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/products/{productCode}', [CatalogController::class, 'show'])->name('catalog.show');

// Unified Guest Book (Visitors) & Feedback (Buyers)
Route::get('/guestbook', [GuestbookController::class, 'index'])->name('guestbook.index');
Route::post('/guestbook', [GuestbookController::class, 'store'])->name('guestbook.store');

// Role-aware read-only AI Text-to-SQL Chatbot (CSRF-protected web endpoint)
Route::post('/internal/ai/chat', ChatbotController::class)->name('internal.ai.chat');

// Unified Login & Guest Registration (Buyer 10-field + Vendor pending application)
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/login/demo', [LoginController::class, 'storeDemo'])
    ->middleware('throttle:20,1')
    ->name('login.demo');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/register', [RegisterController::class, 'show'])->name('register');
Route::post('/register/buyer', [RegisterController::class, 'storeBuyer'])
    ->middleware('throttle:10,1')
    ->name('register.buyer');
Route::post('/register/vendor', [RegisterController::class, 'storeVendor'])
    ->middleware('throttle:10,1')
    ->name('register.vendor');

// Allow Buy form submission to smoothly redirect unauthenticated Visitors to /login
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');

// Authenticated shared routes (Account profile, PDF report download, Session heartbeat)
Route::middleware('auth')->group(function (): void {
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::patch('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');

    Route::get('/orders/{order:order_number}/report.pdf', [OrderController::class, 'downloadReport'])->name('orders.report.download');
    Route::post('/orders/{order:order_number}/report/resend', [OrderController::class, 'resendReport'])->name('orders.report.resend');

    Route::post('/internal/session/heartbeat', SessionHeartbeatController::class)->name('internal.session.heartbeat');
});

// Buyer-only shopping routes
Route::middleware(['auth', 'role:buyer'])->group(function (): void {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->name('cart.items.update');
    Route::patch('/cart/shops/{shopId}/select', [CartController::class, 'toggleShop'])->name('cart.shops.select');
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->name('cart.items.destroy');

    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success/{groupCode}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::post('/internal/checkout/cod-check', [CheckoutController::class, 'checkCodEligibility'])->name('internal.checkout.cod_check');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order:order_number}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});
