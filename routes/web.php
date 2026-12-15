<?php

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

    Route::get('/admin/dashboard', function () {
        return view('dashboard.admin');
    })->middleware('role:admin')->name('admin.dashboard');

    Route::get('/super-admin/dashboard', function () {
        return view('dashboard.super_admin');
    })->middleware('role:super_admin')->name('super_admin.dashboard');
});

use Illuminate\Support\Facades\Artisan;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/setup-simpul-db', function () {
    abort_unless(request('token') === 'simpul2026', 403);

    try {
        Artisan::call('migrate', ['--seed' => true, '--force' => true]);
        $output = Artisan::output();

        try {
            Artisan::call('storage:link');
            $output .= "\n" . Artisan::output();
        } catch (\Throwable $e) {
            $output .= "\nStorage link: " . $e->getMessage();
        }

        Artisan::call('optimize:clear');

        return '<pre>' . e($output) . "\nSelesai!" . '</pre>';
    } catch (\Throwable $e) {
        return response('<pre>ERROR: ' . e($e->getMessage()) . '</pre>', 500);
    }
})->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class]);