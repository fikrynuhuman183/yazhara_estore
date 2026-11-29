<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuthenticityController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\SavedItemsController;
use App\Http\Middleware\RequireStorefrontSession;
use Illuminate\Support\Facades\Route;

// Store API for the storefront (read-only, no auth).
Route::get('/catalog', [CatalogController::class, 'index']);
Route::get('/products/{slug}', [CatalogController::class, 'product']);

// Product serial number checks. Limited so codes cannot be guessed by trying many.
Route::post('/authenticity', [AuthenticityController::class, 'check'])->middleware('throttle:10,1')->name('authenticity.check');

// Customer accounts. SMS codes have their own, stricter limits (App\Support\OneTimeCode).
Route::prefix('auth')->name('auth.')->middleware(['throttle:60,1', RequireStorefrontSession::class])->group(function () {
    Route::get('/session', [AuthController::class, 'session'])->name('session');
    Route::post('/register/code', [AuthController::class, 'sendRegisterCode'])->name('register.code');
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/password/code', [AuthController::class, 'sendPasswordCode'])->name('password.code');
    Route::post('/password/reset', [AuthController::class, 'resetPassword'])->name('password.reset');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    // Cart and favourites, kept on the account.
    Route::get('/account/saved', [SavedItemsController::class, 'show'])->name('account.saved');
    Route::put('/account/cart', [SavedItemsController::class, 'updateCart'])->name('account.cart');
    Route::put('/account/wishlist', [SavedItemsController::class, 'updateWishlist'])->name('account.wishlist');

    // Each order texts the customer, so orders are limited per minute.
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1')->name('orders.store');
});
