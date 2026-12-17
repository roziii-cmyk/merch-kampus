<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ShopController::class, 'index'])->name('shop.index');
// {product:slug} = route model binding memakai kolom slug, bukan id.
Route::get('/products/{product:slug}', [ShopController::class, 'show'])->name('shop.show');
Route::view('/styleguide', 'styleguide')->name('styleguide');
Route::get('/pesan', [PesananController::class, 'create'])->name('pesan.create');
Route::get('/pesan/kota/{id}', [PesananController::class, 'kota'])->whereNumber('id')->name('pesan.kota');

/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
*/
Route::get('/login', [LoginController::class, 'create'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'store'])->middleware('guest');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Panel admin (wajib login)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'catat'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('products', AdminProductController::class)->except(['show', 'destroy']);
    Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])
        ->name('products.destroy')
        ->middleware('admin');
});
