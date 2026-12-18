<?php

use App\Http\Controllers\Admin\KatalogAdminController;
use App\Http\Controllers\Admin\KeranjangInternalController;
use App\Http\Controllers\Admin\MaintenanceAlatController;
use App\Http\Controllers\Admin\PeminjamanInternalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Public\KatalogController;
use App\Http\Controllers\Public\KeranjangController;
use App\Http\Controllers\Public\PenyewaanController;
use App\Http\Controllers\Public\RiwayatController;
use Illuminate\Support\Facades\Route;

Route::get('/', [KatalogController::class, 'landing'])->name('home');
Route::get('/katalog/{slug}', [KatalogController::class, 'landingShow'])->name('katalog.guest.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:public')
        ->prefix('public')
        ->name('public.')
        ->group(function () {
            Route::get('/dashboard', function () {
                return view('dashboard.public');
            })->name('dashboard');

            Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
            Route::get('/katalog/{slug}', [KatalogController::class, 'show'])->name('katalog.show');

            Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
            Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
            Route::patch('/keranjang/{keranjang}', [KeranjangController::class, 'update'])->name('keranjang.update');
            Route::delete('/keranjang/{keranjang}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');

            Route::get('/penyewaan/checkout', [PenyewaanController::class, 'checkout'])->name('penyewaan.checkout');
            Route::post('/penyewaan', [PenyewaanController::class, 'store'])->name('penyewaan.store');

            Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
            Route::get('/riwayat/{kode_transaksi}', [RiwayatController::class, 'show'])->name('riwayat.show');
            Route::patch('/riwayat/{kode_transaksi}/batal', [RiwayatController::class, 'cancel'])->name('riwayat.cancel');
        });

    Route::middleware('role:admin,super_admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', function () {
                return redirect()->route('admin.peminjaman.index');
            })->name('dashboard');

            Route::get('/peminjaman', [PeminjamanInternalController::class, 'index'])->name('peminjaman.index');
            Route::get('/peminjaman/create', [PeminjamanInternalController::class, 'create'])->name('peminjaman.create');
            Route::post('/peminjaman', [PeminjamanInternalController::class, 'store'])->name('peminjaman.store');
            Route::get('/peminjaman/pengembalian', [PeminjamanInternalController::class, 'returnForm'])->name('peminjaman.return.form');
            Route::get('/peminjaman/return', [PeminjamanInternalController::class, 'returnForm'])->name('peminjaman.return');
            Route::post('/peminjaman/pengembalian', [PeminjamanInternalController::class, 'storeReturn'])->name('peminjaman.return.store');
            Route::get('/peminjaman/{peminjamanInternal}', [PeminjamanInternalController::class, 'show'])->name('peminjaman.show');

            Route::get('/katalog', [KatalogAdminController::class, 'index'])->name('katalog.index');
            Route::get('/katalog/{peralatan}', [KatalogAdminController::class, 'show'])->name('katalog.show');

            Route::get('/keranjang', [KeranjangInternalController::class, 'index'])->name('keranjang.index');
            Route::post('/keranjang', [KeranjangInternalController::class, 'store'])->name('keranjang.store');
            Route::patch('/keranjang/{keranjangInternal}', [KeranjangInternalController::class, 'update'])->name('keranjang.update');
            Route::delete('/keranjang/{keranjangInternal}', [KeranjangInternalController::class, 'destroy'])->name('keranjang.destroy');

            Route::get('/maintenance', [MaintenanceAlatController::class, 'index'])->name('maintenance.index');
            Route::post('/maintenance', [MaintenanceAlatController::class, 'store'])->name('maintenance.store');
            Route::patch('/maintenance/{maintenanceAlat}', [MaintenanceAlatController::class, 'update'])->name('maintenance.update');
            Route::delete('/maintenance/{maintenanceAlat}', [MaintenanceAlatController::class, 'destroy'])->name('maintenance.destroy');
        });

    Route::get('/super-admin/dashboard', function () {
        return view('dashboard.super_admin');
    })->middleware('role:super_admin')->name('super_admin.dashboard');
});


Route::get('/setup-sprint2-db', function () {
    abort_unless(request('token') === 'simpul-s2-2026', 403);

    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');

        return '<pre>' . e($output) . "\nSelesai!</pre>";
    } catch (\Throwable $e) {
        return response('<pre>ERROR: ' . e($e->getMessage()) . '</pre>', 500);
    }
});