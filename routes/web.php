<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PerencanaanController;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/produk', [ProdukController::class, 'index'])->name('produk.index');
    Route::post('/produk', [ProdukController::class, 'store'])->name('produk.store');
    Route::put('/produk/{id}', [ProdukController::class, 'update'])->name('produk.update');

    Route::get('/bahan-baku', [BahanBakuController::class, 'index'])->name('bahan.index');
    Route::post('/bahan-baku', [BahanBakuController::class, 'store'])->name('bahan.store');
    Route::put('/bahan-baku/{id}', [BahanBakuController::class, 'update'])->name('bahan.update');
    Route::post('/bahan-baku/{id}/mutasi', [BahanBakuController::class, 'mutasi'])->name('bahan.mutasi');

    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
    Route::post('/pesanan/whatsapp', [PesananController::class, 'storeWhatsApp'])->name('pesanan.whatsapp');
    Route::patch('/pesanan/{id}/status', [PesananController::class, 'updateStatus'])->name('pesanan.status');
    Route::post('/pesanan/tuka-tuku/import', [PesananController::class, 'importTukaTuku'])->name('pesanan.import');

    Route::get('/perencanaan', [PerencanaanController::class, 'index'])->name('perencanaan.index');
    Route::post('/perencanaan', [PerencanaanController::class, 'store'])->name('perencanaan.store');
    Route::get('/perencanaan/{id}', [PerencanaanController::class, 'show'])->name('perencanaan.show');
    Route::post('/perencanaan/{id}/arsip', [PerencanaanController::class, 'archive'])->name('perencanaan.archive');
});
