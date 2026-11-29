<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Halaman untuk pengguna yang belum login
Route::middleware('guest')->group(function () {

    // Login
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.proses');

    // Register / Sign Up
    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.proses');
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

    // Transaksi stok dan laporan untuk admin dan petugas
    Route::middleware('role:admin,petugas')->group(function () {

        // Stok masuk
        Route::get('/stock-ins', [StockInController::class, 'index'])
            ->name('stock-ins.index');

        Route::get('/stock-ins/create', [StockInController::class, 'create'])
            ->name('stock-ins.create');

        Route::post('/stock-ins', [StockInController::class, 'store'])
            ->name('stock-ins.store');

        // Stok keluar
        Route::get('/stock-outs', [StockOutController::class, 'index'])
            ->name('stock-outs.index');

        Route::get('/stock-outs/create', [StockOutController::class, 'create'])
            ->name('stock-outs.create');

        Route::post('/stock-outs', [StockOutController::class, 'store'])
            ->name('stock-outs.store');

        // Pindah barang
        Route::get('/stock-transfers', [StockTransferController::class, 'index'])
            ->name('stock-transfers.index');

        Route::get('/stock-transfers/create', [StockTransferController::class, 'create'])
            ->name('stock-transfers.create');

        Route::post('/stock-transfers', [StockTransferController::class, 'store'])
            ->name('stock-transfers.store');

        // Stok opname (input hasil hitung fisik)
        Route::get('/stock-opnames', [StockOpnameController::class, 'index'])
            ->name('stock-opnames.index');

        Route::get('/stock-opnames/create', [StockOpnameController::class, 'create'])
            ->name('stock-opnames.create');

        Route::post('/stock-opnames', [StockOpnameController::class, 'store'])
            ->name('stock-opnames.store');

        // Laporan
        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/print', [ReportController::class, 'printPage'])
            ->name('reports.print');

        Route::get('/reports/export', [ReportController::class, 'export'])
            ->name('reports.export');
    });

    // Data master dan pengaturan khusus admin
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

        // Persetujuan stok opname
        Route::post('/stock-opnames/{stockOpname}/approve', [StockOpnameController::class, 'approve'])
            ->name('stock-opnames.approve');

        Route::post('/stock-opnames/{stockOpname}/reject', [StockOpnameController::class, 'reject'])
            ->name('stock-opnames.reject');

        // Manajemen pengguna
        Route::resource('users', UserController::class)
            ->except('show');

        // Log aktivitas
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');
    });
});
