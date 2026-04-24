<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('products.index');
});

Route::resource('products', ProductController::class);

Route::get('/kasir', [SaleController::class, 'index'])->name('kasir.index');
Route::post('/checkout', [SaleController::class, 'checkout'])->name('checkout');
