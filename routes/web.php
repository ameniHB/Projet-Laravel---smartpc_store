<?php
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\HomeController;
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

Route::prefix('admin')->name('admin.')->group(function () {
    Route::resource('categories', CategoryController::class)->names('category');
    Route::resource('products', AdminProductController::class)->names('product');
});

Route::get('/', [HomeController::class, 'ProductList'])->name('product.index');
Route::get('products/{product}', [HomeController::class, 'ProductDetail'])->name('product.show');
Route::get('/catalogue', [ProductController::class, 'index'])->name('catalogue.index');
Route::get('/catalogue/{product}', [ProductController::class, 'show'])->name('catalogue.show');
Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
Route::post('/chatbot/message', [ChatbotController::class, 'send'])->name('chatbot.send');