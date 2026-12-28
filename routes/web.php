<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MonthlyDueController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware(['auth', 'role'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/{transaksi}/bukti', [TransaksiController::class, 'bukti'])->name('transaksi.bukti')->whereNumber('transaksi');

    Route::get('/iuran', [MonthlyDueController::class, 'index'])->name('iuran.index');
    Route::post('/iuran/{due}/submit-proof', [MonthlyDueController::class, 'submitProof'])->name('iuran.submit-proof');
    Route::get('/iuran/{due}/bukti', [MonthlyDueController::class, 'bukti'])->name('iuran.bukti');

    Route::middleware('role:admin,bendahara')->group(function (): void {
        Route::get('/transaksi/create', [TransaksiController::class, 'create'])->name('transaksi.create');
        Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
        Route::get('/transaksi/{transaksi}/edit', [TransaksiController::class, 'edit'])->name('transaksi.edit');
        Route::put('/transaksi/{transaksi}', [TransaksiController::class, 'update'])->name('transaksi.update');
        Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])->name('transaksi.destroy');
        Route::post('/transaksi/{transaksi}/verify', [TransaksiController::class, 'verify'])->name('transaksi.verify');
        Route::post('/transaksi/{transaksi}/reject', [TransaksiController::class, 'reject'])->name('transaksi.reject');

        Route::post('/iuran/generate', [MonthlyDueController::class, 'generate'])->name('iuran.generate');
        Route::post('/iuran/{due}/pay-direct', [MonthlyDueController::class, 'payDirect'])->name('iuran.pay-direct');
        Route::post('/iuran/{due}/verify', [MonthlyDueController::class, 'verify'])->name('iuran.verify');
        Route::post('/iuran/{due}/reject', [MonthlyDueController::class, 'reject'])->name('iuran.reject');

        Route::resource('anggota', AnggotaController::class)->parameters(['anggota' => 'anggota']);

        Route::get('/kategori', [CategoryController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('kategori.destroy');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/print', [LaporanController::class, 'print'])->name('laporan.print');
        Route::get('/laporan/export-csv', [LaporanController::class, 'exportCsv'])->name('laporan.export-csv');
    });

    Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show')->whereNumber('transaksi');

    Route::middleware('role:admin')->group(function (): void {
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
});
