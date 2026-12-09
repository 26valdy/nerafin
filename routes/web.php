<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AssessorController;
use App\Http\Controllers\AssessorSavingController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CashBookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\FundAllocationController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Tamu (Belum Login)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
});

/*
|--------------------------------------------------------------------------
| Rute Pengguna Terautentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Arahkan halaman utama (/) ke dashboard sesuai role pengguna
    Route::get('/', function () {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user && $user->isKetua()) {
            return redirect()->route('ketua.dashboard');
        }
        return redirect()->route('dashboard');
    })->name('home');

    // Rute bersama yang dapat diakses oleh Bendahara maupun Ketua
    Route::get('/cash-book', [CashBookController::class, 'index'])->name('cash-book.index');
    Route::get('/cash-book/export', [CashBookController::class, 'export'])->name('cash-book.export');

    Route::get('/financial-reports', [FinancialReportController::class, 'index'])->name('financial-reports.index');
    Route::get('/financial-reports/export-excel', [FinancialReportController::class, 'exportExcel'])->name('financial-reports.export-excel');
    Route::get('/financial-reports/export-pdf', [FinancialReportController::class, 'exportPdf'])->name('financial-reports.export-pdf');
    Route::get('/transactions/{transaction}/proof', [TransactionController::class, 'proof'])
        ->middleware('role:Bendahara,Ketua')
        ->name('transactions.proof');

    /*
    |--------------------------------------------------------------------------
    | Rute Khusus Bendahara
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:Bendahara')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Master Data Kategori
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categories/{category}/toggle', [CategoryController::class, 'toggleStatus'])->name('categories.toggle');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Master Data Asesor
        Route::get('/assessors', [AssessorController::class, 'index'])->name('assessors.index');
        Route::post('/assessors', [AssessorController::class, 'store'])->name('assessors.store');
        Route::put('/assessors/{assessor}', [AssessorController::class, 'update'])->name('assessors.update');
        Route::patch('/assessors/{assessor}/toggle', [AssessorController::class, 'toggleStatus'])->name('assessors.toggle');
        Route::get('/assessors-export', [AssessorController::class, 'export'])->name('assessors.export');

        // Master Data Alokasi Dana & Saldo Awal
        Route::get('/fund-allocations', [FundAllocationController::class, 'index'])->name('fund-allocations.index');
        Route::post('/fund-allocations', [FundAllocationController::class, 'store'])->name('fund-allocations.store');
        Route::put('/fund-allocations/{fundAllocation}', [FundAllocationController::class, 'update'])->name('fund-allocations.update');
        Route::post('/opening-balance', [FundAllocationController::class, 'updateOpeningBalance'])->name('opening-balance.update');

        // Tabungan Asesor
        Route::get('/assessor-savings', [AssessorSavingController::class, 'index'])->name('assessor-savings.index');
        Route::post('/assessor-savings', [AssessorSavingController::class, 'store'])->name('assessor-savings.store');
        Route::get('/assessor-savings-export', [AssessorSavingController::class, 'export'])->name('assessor-savings.export');

        // Transaksi
        Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
        Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
        Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::get('/transactions-export', [TransactionController::class, 'export'])->name('transactions.export');
    });

    /*
    |--------------------------------------------------------------------------
    | Rute Khusus Ketua
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:Ketua')->group(function () {
        Route::get('/ketua/dashboard', [DashboardController::class, 'ketuaIndex'])->name('ketua.dashboard');

        // Persetujuan Transaksi
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/approvals/{transaction}', [ApprovalController::class, 'show'])->name('approvals.show');
        Route::post('/approvals/{transaction}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{transaction}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
    });
});
