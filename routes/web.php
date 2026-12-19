<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MaterialUsageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockBatchController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));
Route::get('/home', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth'])->group(function () {
    // Dashboard Multi-Role
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifikasi (Semua role sesuai kewenangan)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/sync', [NotificationController::class, 'sync'])
        ->middleware('role:owner,admin,purchasing,barista')
        ->name('notifications.sync');

    // Data Master Bahan Baku
    Route::get('/bahan', [MaterialController::class, 'index'])->name('materials.index');
    Route::middleware('role:owner,admin')->group(function () {
        Route::get('/bahan/tambah', [MaterialController::class, 'create'])->name('materials.create');
        Route::post('/bahan', [MaterialController::class, 'store'])->name('materials.store');
        Route::get('/bahan/{material}/edit', [MaterialController::class, 'edit'])->name('materials.edit');
        Route::put('/bahan/{material}', [MaterialController::class, 'update'])->name('materials.update');
        Route::delete('/bahan/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');
    });
    Route::get('/bahan/{material}', [MaterialController::class, 'show'])->name('materials.show');

    // Pemakaian Bahan Baku (FEFO) - Hanya Barista, Admin, Owner (DPPL: Purchasing tidak ada akses)
    Route::middleware('role:owner,admin,barista')->group(function () {
        Route::get('/pemakaian', [MaterialUsageController::class, 'index'])->name('usages.index');
        Route::get('/pemakaian/fefo-preview/{material}', [MaterialUsageController::class, 'fefoPreview'])->name('usages.fefo-preview');
        Route::post('/pemakaian', [MaterialUsageController::class, 'store'])->name('usages.store');
    });

    // Barang Masuk per Batch - Owner, Admin, Purchasing (lihat ketersediaan); Barista tidak ada akses per DPPL
    Route::get('/barang-masuk', [StockBatchController::class, 'index'])
        ->middleware('role:owner,admin,purchasing')
        ->name('batches.index');
    Route::post('/barang-masuk', [StockBatchController::class, 'store'])
        ->middleware('role:owner,admin')
        ->name('batches.store');

    // Supplier & Katalog Barang Supplier
    Route::middleware('role:owner,admin,purchasing')->group(function () {
        Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/katalog-supplier', [SupplierController::class, 'catalog'])->name('suppliers.catalog');
        Route::get('/pembelian', [PurchasingController::class, 'index'])->name('purchasing.index');
        Route::post('/pembelian/{material}/toggle-order', [PurchasingController::class, 'toggleOrderStatus'])->name('purchasing.toggle-order');
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/export', [ReportController::class, 'exportCsv'])->name('reports.export');
    });

    Route::middleware('role:owner,admin')->group(function () {
        Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

        // Stock Opname & Waste
        Route::get('/stok-opname', [StockOpnameController::class, 'index'])->name('opnames.index');
        Route::post('/stok-opname', [StockOpnameController::class, 'store'])->name('opnames.store');
        Route::post('/stok-opname/buang-kedaluwarsa/{batch}', [StockOpnameController::class, 'disposeExpired'])->name('opnames.dispose');

        // Pengaturan Parameter ROP & Safety Stock
        Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    });

    // Manajemen Pengguna (Owner only)
    Route::middleware('role:owner')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
