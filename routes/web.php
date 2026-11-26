<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\StockInController;
use Illuminate\Support\Facades\Route;

// Halaman untuk pengguna yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.proses');
});

// Halaman untuk pengguna yang sudah login
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Transaksi stok masuk untuk admin dan petugas
    Route::middleware('role:admin,petugas')->group(function () {

        Route::get('/stock-ins', [StockInController::class, 'index'])
            ->name('stock-ins.index');

        Route::get('/stock-ins/create', [StockInController::class, 'create'])
            ->name('stock-ins.create');

        Route::post('/stock-ins', [StockInController::class, 'store'])
            ->name('stock-ins.store');
    });

    // Data master khusus admin
    Route::middleware('role:admin')->group(function () {

        Route::resource('categories', CategoryController::class)
            ->except('show');

        Route::resource('units', UnitController::class)
            ->except('show');

        Route::resource('suppliers', SupplierController::class)
            ->except('show');

        Route::resource('items', ItemController::class)
            ->except('show');

        Route::resource('locations', LocationController::class)
            ->except('show');
    });
});
