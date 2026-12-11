<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [HomeController::class, 'products'])->name('products');

Route::middleware('auth')->prefix('documents')->name('documents.')->group(function () {
    Route::get('{invoice}/pdf', [DocumentController::class, 'pdf'])->name('pdf');
    Route::get('{invoice}/dgi', [DocumentController::class, 'dgi'])->name('dgi');
    Route::get('releves/{statement}/pdf', [DocumentController::class, 'statement'])->name('statement');
});
