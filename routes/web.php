<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\Owner\ActivityLogController;
use App\Http\Controllers\Owner\BarangController;
use App\Http\Controllers\Owner\BarangKeluarController;
use App\Http\Controllers\Owner\BarangMasukController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\HutangSupplierController;
use App\Http\Controllers\Owner\KategoriController;
use App\Http\Controllers\Owner\LaporanController;
use App\Http\Controllers\Owner\PaketController;
use App\Http\Controllers\Owner\PelangganController;
use App\Http\Controllers\Owner\PembatalanController;
use App\Http\Controllers\Owner\StokMenipisController;
use App\Http\Controllers\Owner\SupplierController;
use App\Http\Controllers\Owner\UserController;
use App\Http\Controllers\PelangganLookupController;
use App\Http\Controllers\PelunasanController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/media/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');
});

Route::middleware(['auth', 'active_user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', HomeController::class)->name('home');

    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
    Route::get('/katalog/data', [KatalogController::class, 'data'])->name('katalog.data');

    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
    Route::get('/transaksi/{transaksi}/nota', [NotaController::class, 'show'])->name('nota.show');
    Route::get('/transaksi/{transaksi}/nota/unduh', [NotaController::class, 'download'])->name('nota.download');

    Route::middleware('role:Kasir')->group(function () {
        Route::get('/kasir/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/kasir/pos/preview', [PosController::class, 'preview'])->name('pos.preview');
        Route::post('/kasir/pos', [PosController::class, 'store'])->name('pos.store');
        Route::post('/kasir/pelanggan', [PelangganLookupController::class, 'store'])->name('pelanggan.quick-store');
        Route::patch('/transaksi/{transaksi}/status-barang', [TransaksiController::class, 'updateStatusBarang'])
            ->name('transaksi.status-barang');
        Route::post('/transaksi/{transaksi}/pelunasan', [PelunasanController::class, 'store'])
            ->name('transaksi.pelunasan');
    });

    Route::prefix('owner')
        ->name('owner.')
        ->middleware('role:Owner')
        ->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');

            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::patch('/users/{user}/aktivasi', [UserController::class, 'toggleAktif'])
                ->name('users.toggle-aktif');
            Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
                ->name('users.reset-password');

            Route::resource('kategori', KategoriController::class)->except(['show']);
            Route::resource('barang', BarangController::class)->except(['show']);
            Route::resource('paket', PaketController::class)->except(['show']);
            Route::patch('/paket/{paket}/aktivasi', [PaketController::class, 'toggleAktif'])
                ->name('paket.toggle-aktif');
            Route::resource('supplier', SupplierController::class)->except(['show']);
            Route::resource('pelanggan', PelangganController::class)->except(['show']);
            // Modul Inventori & Hutang Supplier (Alvis - Phase 3)
            Route::get('/barang-masuk', [BarangMasukController::class, 'index'])
                ->name('barang-masuk.index');
            Route::get('/barang-masuk/create', [BarangMasukController::class, 'create'])
                ->name('barang-masuk.create');
            Route::post('/barang-masuk', [BarangMasukController::class, 'store'])
                ->name('barang-masuk.store');
            Route::get('/barang-masuk/{masuk}', [BarangMasukController::class, 'show'])
                ->name('barang-masuk.show');
            Route::post('/barang-masuk/{masuk}/pelunasan', [BarangMasukController::class, 'lunasi'])
                ->name('barang-masuk.pelunasan');

            Route::get('/hutang-supplier', [HutangSupplierController::class, 'index'])
                ->name('hutang-supplier.index');

            Route::get('/barang-keluar', [BarangKeluarController::class, 'index'])
                ->name('barang-keluar.index');
            Route::get('/barang-keluar/create', [BarangKeluarController::class, 'create'])
                ->name('barang-keluar.create');
            Route::post('/barang-keluar', [BarangKeluarController::class, 'store'])
                ->name('barang-keluar.store');

            Route::get('/stok-menipis', [StokMenipisController::class, 'index'])
                ->name('stok-menipis.index');

            Route::get('/activity-logs', [ActivityLogController::class, 'index'])
                ->name('activity-logs.index');

            Route::post('/transaksi/{transaksi}/batalkan', [PembatalanController::class, 'store'])
                ->name('transaksi.batalkan');

            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('/laporan/piutang', [LaporanController::class, 'piutang'])->name('laporan.piutang');
            Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('laporan.ekspor');
        });
});
