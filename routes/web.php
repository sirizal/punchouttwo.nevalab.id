<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\Coupa\CxmlOrderController;
use App\Http\Controllers\Coupa\PunchOutController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('/products', [ShopController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [ShopController::class, 'show'])->name('products.show');
Route::get('/categories/{category:slug}', [ShopController::class, 'category'])->name('categories.show');
Route::get('/search', [ShopController::class, 'search'])->name('search');

// Storefront cart.
Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('add', [CartController::class, 'add'])->name('add');
    Route::post('update', [CartController::class, 'update'])->name('update');
    Route::post('remove', [CartController::class, 'remove'])->name('remove');
    Route::post('clear', [CartController::class, 'clear'])->name('clear');
});

// Coupa PunchOut catalog (cXML over HTTP).
Route::prefix('punchout')->name('punchout.')->middleware('throttle:60,1')->group(function () {
    Route::post('setup', [PunchOutController::class, 'setup'])->name('setup');
    Route::get('start/{token}', [PunchOutController::class, 'start'])->name('start');
    Route::post('return', [PunchOutController::class, 'send'])->name('return');
});

// Coupa cXML purchase orders.
Route::prefix('cxml')->name('cxml.')->middleware('throttle:120,1')->group(function () {
    Route::post('order', [CxmlOrderController::class, 'store'])->name('order');
});
