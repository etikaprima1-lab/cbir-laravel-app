<?php

use App\Http\Controllers\ImageController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('images.index');
});

Route::get('/images/search', [\App\Http\Controllers\ImageController::class, 'searchForm'])->name('images.search.form');
Route::post('/images/search', [\App\Http\Controllers\ImageController::class, 'search'])->name('images.search');
Route::post('/images/reindex', [\App\Http\Controllers\ImageController::class, 'reindex'])->name('images.reindex');
Route::resource('images', ImageController::class);
Route::resource('products', ProductController::class)->except('show');