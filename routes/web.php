<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['web', 'auth', 'active'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/kasir/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:kasir')
        ->name('kasir.dashboard');

    Route::middleware('role:pelanggan')->group(function () {
        Route::get('/pelanggan/dashboard', [CustomerPortalController::class, 'index'])->name('pelanggan.dashboard');
        Route::post('/pelanggan/cart/items', [CustomerPortalController::class, 'addToCart'])->name('pelanggan.cart.add');
        Route::patch('/pelanggan/cart/items/{item}', [CustomerPortalController::class, 'updateCart'])->name('pelanggan.cart.update');
        Route::delete('/pelanggan/cart/items/{item}', [CustomerPortalController::class, 'removeFromCart'])->name('pelanggan.cart.remove');
        Route::delete('/pelanggan/cart', [CustomerPortalController::class, 'clearCart'])->name('pelanggan.cart.clear');
        Route::post('/pelanggan/cart/redeem-points', [CustomerPortalController::class, 'redeemPoints'])->name('pelanggan.cart.redeem');
        Route::post('/pelanggan/checkout', [CustomerPortalController::class, 'checkout'])->name('pelanggan.checkout');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin|kasir')
        ->name('dashboard');

    // Master Data
    Route::middleware('role:admin')->group(function () {
        Route::get('/master/supplier', [SupplierController::class, 'index'])->name('master.supplier.index');
        Route::get('/master/supplier/create', [SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('/master/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/master/supplier/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('/master/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('/master/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
    });

    Route::get('/master/customer', [CustomerController::class, 'index'])
        ->middleware('role:admin|kasir')
        ->name('master.customer.index');
    Route::middleware('role:admin')->group(function () {
        Route::get('/master/customer/create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/master/customer', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/master/customer/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/master/customer/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/master/customer/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    Route::get('/barang', [ItemController::class, 'index'])
        ->middleware('role:admin|kasir')
        ->name('barang.index');
    Route::middleware('role:admin')->group(function () {
        Route::get('/barang/create', [ItemController::class, 'create'])->name('items.create');
        Route::post('/barang', [ItemController::class, 'store'])->name('items.store');
        Route::get('/barang/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
        Route::put('/barang/{item}', [ItemController::class, 'update'])->name('items.update');
        Route::delete('/barang/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
    });

    // Transaksi
    Route::middleware('role:admin')->group(function () {
        Route::get('/transaksi/pembelian', [PembelianController::class, 'index'])->name('transactions.pembelian.index');
        Route::get('/transaksi/pembelian/create', [PembelianController::class, 'create'])->name('purchases.create');
        Route::get('/transaksi/pembelian/{purchase}', [PembelianController::class, 'show'])->name('purchases.show');
        Route::post('/transaksi/pembelian', [PembelianController::class, 'store'])->name('purchases.store');
        Route::put('/transaksi/pembelian/status', [PembelianController::class, 'updateStatus'])->name('purchases.status.update');
    });

    Route::get('/transaksi/penjualan', [PenjualanController::class, 'index'])
        ->middleware('role:admin|kasir')
        ->name('transactions.penjualan.index');
    Route::post('/transaksi/penjualan', [PenjualanController::class, 'checkout'])
        ->middleware('role:admin|kasir')
        ->name('transactions.penjualan.checkout');

    Route::get('/kasir/transaksi/penjualan', [PenjualanController::class, 'index'])
        ->middleware('role:kasir')
        ->name('kasir.penjualan');
    Route::post('/kasir/transaksi/penjualan', [PenjualanController::class, 'checkout'])
        ->middleware('role:kasir')
        ->name('kasir.penjualan.checkout');

    // Reports
    Route::get('/laporan/pembelian', [ReportController::class, 'pembelian'])
        ->middleware('role:admin')
        ->name('reports.pembelian');
    Route::get('/laporan/penjualan', [ReportController::class, 'penjualan'])
        ->middleware('role:admin|kasir')
        ->name('reports.penjualan');
    Route::get('/laporan/stok', [ReportController::class, 'stok'])
        ->middleware('role:admin|kasir')
        ->name('reports.stok');

    Route::middleware('role:admin')->group(function () {
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    });
});
