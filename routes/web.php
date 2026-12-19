<?php

use App\Http\Controllers\MiniPos\AuthController;
use App\Http\Controllers\MiniPos\CatalogFileController;
use App\Http\Controllers\MiniPos\CustomerController;
use App\Http\Controllers\MiniPos\DashboardController;
use App\Http\Controllers\MiniPos\OrderController;
use App\Http\Controllers\MiniPos\ProductController;
use App\Http\Controllers\MiniPos\ShopController;
use App\Http\Controllers\MiniPos\StaffReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'form'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::get('register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
});
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('shops', [ShopController::class, 'index'])->name('shops.index');
    Route::post('shops/select', [ShopController::class, 'select'])->name('shops.select');
    Route::post('shops/join', [ShopController::class, 'join'])->middleware('throttle:10,1')->name('shops.join');
    Route::post('shops', [ShopController::class, 'create'])->middleware('throttle:5,1')->name('shops.create');

    Route::middleware('minipos.shop')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('reports/staff', StaffReportController::class)->name('reports.staff');
        Route::get('settings', [ShopController::class, 'team'])->name('team');
        Route::post('settings', [ShopController::class, 'settings'])->name('settings');
        Route::post('settings/invite', [ShopController::class, 'invite'])->middleware('throttle:15,1')->name('invite');
        Route::post('settings/revoke/{invite}', [ShopController::class, 'revoke'])->whereNumber('invite')->name('revoke');
        Route::post('settings/access/{member}', [ShopController::class, 'access'])->whereNumber('member')->name('access');
        Route::get('catalog/csv', [CatalogFileController::class, 'download'])->name('catalog.csv');
        Route::post('catalog/preview', [CatalogFileController::class, 'preview'])->middleware('throttle:15,1')->name('catalog.preview');
        Route::post('catalog/commit', [CatalogFileController::class, 'commit'])->name('catalog.commit');
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('inventory', [ProductController::class, 'index'])->name('inventory');
        Route::get('inventory/{product}', [ProductController::class, 'card'])->whereNumber('product')->name('card');
        Route::post('products/{product?}', [ProductController::class, 'save'])->whereNumber('product')->name('products.store');
        Route::post('products/{product}/restock', [ProductController::class, 'restock'])->whereNumber('product')->name('products.restock');
        Route::get('customers', [CustomerController::class, 'index'])->name('customers');
        Route::post('customers/{id?}', [CustomerController::class, 'save'])->whereNumber('id')->name('customers.save');
        Route::get('pos', [OrderController::class, 'pos'])->name('pos');
        Route::get('orders/{queue?}', [OrderController::class, 'index'])->whereIn('queue', ['a', 'b'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        foreach (['confirm', 'cancel', 'dispatch', 'collect', 'settle', 'return', 'void'] as $action) {
            Route::post('orders/{order}/'.$action, [OrderController::class, 'change'])->whereNumber('order')->defaults('action', $action)->name('orders.'.$action);
        }
    });
});
