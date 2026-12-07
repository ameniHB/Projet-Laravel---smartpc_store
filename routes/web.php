<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// })->name('welcome');

// Route::get('home',function(){
//     return view('home');
// })->name('home');

Route::get('home', [HomeController::class, 'index'])->name('home');
Route::get('category/{id?}', [HomeController::class, 'category'])
    ->where('id', '[A-Za-z ]+')
    ->name('category');

Route::get('user/{id}', [HomeController::class, 'user'])->name('user');
Route::get('article/{title}/comment/{comment}', [HomeController::class, 'article'])->name('article');

// Activite 2
// Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('about', [HomeController::class, 'about'])->name('about');
// Route::get('product', [HomeController::class, 'product'])->name('product');

Route::get('contact', [HomeController::class, 'create'])->name('contact.create');
Route::post('contact', [HomeController::class, 'store'])->name('contact.store');

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::resource('categories', CategoryController::class)->names('category')->middleware('permission:category.manage');
    Route::resource('products', AdminProductController::class)->names('product')->middleware('permission:product.manage');
    Route::resource('orders', AdminOrderController::class)->only(['index', 'show'])->names('order')->middleware('permission:order.view');
    Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('order.update-status')->middleware('permission:order.manage');
});

Route::get('/', [HomeController::class, 'ProductList'])->name('product.index');
Route::get('products/{product}', [HomeController::class, 'ProductDetail'])->name('product.show');
Route::get('/catalogue', [ProductController::class, 'index'])->name('catalogue.index');
Route::get('/catalogue/{product}', [ProductController::class, 'show'])->name('catalogue.show');
Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
Route::post('/chatbot/message', [ChatbotController::class, 'send'])->middleware('throttle:20,1')->name('chatbot.send');

Route::middleware('auth')->group(function () {
    Route::get('account', [AccountController::class, 'show'])->name('account.show');
    Route::get('account/confirm-password', [AccountController::class, 'confirmPassword'])->name('account.confirm-password');

    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});

Route::get('cart', [CartController::class, 'index'])->name('cart.index');
Route::post('cart/{product}', [CartController::class, 'add'])->name('cart.add');
Route::delete('cart/{product}', [CartController::class, 'remove'])->name('cart.remove');
Route::delete('cart', [CartController::class, 'clear'])->name('cart.clear');
