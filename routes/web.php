<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchPriceController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'branch.active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/branch/switch', [BranchController::class, 'switch'])->name('branch.switch');

    // Master data
    Route::resource('service-categories', ServiceCategoryController::class)->except(['show']);
    Route::resource('services', ServiceController::class)->except(['show']);
    Route::resource('branch-prices', BranchPriceController::class)->except(['show']);
    Route::resource('payment-methods', PaymentMethodController::class)->except(['show']);

    // Pelanggan
    Route::resource('customers', CustomerController::class)->except(['show']);

    // Order / Kasir
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/print', [OrderController::class, 'print'])->name('orders.print');

    // Produksi
    Route::get('/production', [ProductionController::class, 'index'])->name('production.index');
    Route::get('/production/orders/{order}', [ProductionController::class, 'show'])->name('production.show');
    Route::post('/production/orders/{order}/items/{item}/advance', [ProductionController::class, 'advance'])->name('production.advance');
    Route::post('/production/orders/{order}/items/{item}/regress', [ProductionController::class, 'regress'])->name('production.regress');
    Route::post('/production/orders/{order}/handover', [ProductionController::class, 'handover'])->name('production.handover');

    // Pembayaran
    Route::get('/orders/{order}/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/orders/{order}/payments', [PaymentController::class, 'store'])->name('payments.store');

    // Sesi kas
    Route::get('/cash-sessions', [CashSessionController::class, 'index'])->name('cash-sessions.index');
    Route::post('/cash-sessions', [CashSessionController::class, 'store'])->name('cash-sessions.store');
    Route::get('/cash-sessions/{session}/close', [CashSessionController::class, 'closeForm'])->name('cash-sessions.close-form');
    Route::post('/cash-sessions/{session}/close', [CashSessionController::class, 'close'])->name('cash-sessions.close');

    // Laporan
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/by-service', [ReportController::class, 'byService'])->name('reports.by-service');
    Route::get('/reports/by-payment-method', [ReportController::class, 'byPaymentMethod'])->name('reports.by-payment-method');
    Route::get('/reports/by-branch', [ReportController::class, 'byBranch'])->name('reports.by-branch');
    Route::get('/reports/receivables', [ReportController::class, 'receivables'])->name('reports.receivables');
    Route::get('/reports/sales/export', [ReportController::class, 'salesExport'])->name('reports.sales.export');

});

require __DIR__.'/auth.php';