<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MiniPos\AuthController;
use App\Http\Controllers\MiniPos\ShopController;
use App\Http\Controllers\MiniPos\ProductController;
use App\Http\Controllers\MiniPos\OrderController;
use App\Http\Controllers\MiniPos\DashboardController;
Route::get('/', fn () => redirect()->route('login'));
Route::middleware('guest')->group(function () {
 Route::get('/login', [AuthController::class, 'form'])->name('login');
 Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
 Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
 Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
});
Route::middleware('auth')->group(function () {
 Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
 Route::get('/shops', [ShopController::class, 'index'])->name('shops.index');
 Route::post('/shops/select', [ShopController::class, 'select'])->name('shops.select');
 Route::middleware('minipos.shop')->group(function () {
  Route::get('/dashboard', DashboardController::class)->name('dashboard');
  Route::get('/products', [ProductController::class,'index'])->name('products.index');
  Route::post('/products', [ProductController::class,'store'])->name('products.store');
  Route::post('/products/{product}/restock', [ProductController::class,'restock'])->name('products.restock');
  Route::get('/orders/{queue}', [OrderController::class,'index'])->whereIn('queue',['a','b'])->name('orders.index');
  Route::post('/orders', [OrderController::class,'store'])->name('orders.store');
  Route::post('/orders/{order}/confirm', [OrderController::class,'confirm'])->name('orders.confirm');
  Route::post('/orders/{order}/cancel', [OrderController::class,'cancel'])->name('orders.cancel');
  Route::post('/orders/{order}/dispatch', [OrderController::class,'dispatch'])->name('orders.dispatch');
 });
});
