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
use App\Http\Controllers\SuperAdmin\AkunInstrukturController;
use App\Http\Controllers\SuperAdmin\InventarisController;
use App\Http\Controllers\SuperAdmin\RekapitulasiController;
use App\Http\Controllers\SuperAdmin\VerifikasiTransaksiController;
use App\Models\Peralatan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', [KatalogController::class, 'landing'])->name('home');
Route::get('/katalog/{slug}', [KatalogController::class, 'landingShow'])->name('katalog.guest.show');

Route::get('/gambar-alat/{id}', function ($id) {
    $peralatan = Peralatan::withTrashed()->find($id);

    if (! $peralatan) {
        abort(404);
    }

    if (! empty($peralatan->gambar_data)) {
        $binary = base64_decode($peralatan->gambar_data, true);

        if ($binary !== false) {
            return response($binary, 200, [
                'Content-Type' => $peralatan->gambar_mime ?: 'image/jpeg',
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }

    if (! empty($peralatan->gambar) && Storage::disk('public')->exists($peralatan->gambar)) {
        return Storage::disk('public')->response($peralatan->gambar, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    abort(404);
})->name('gambar.alat');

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

    Route::get('/kwitansi/{penyewaan}', [VerifikasiTransaksiController::class, 'showKwitansi'])->name('kwitansi.show');
    Route::get('/kwitansi/{penyewaan}/unduh', [VerifikasiTransaksiController::class, 'downloadKwitansi'])->name('kwitansi.download');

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
            Route::post('/peminjaman/{peminjamanInternal}/kembalikan', [PeminjamanInternalController::class, 'kembalikanBatch'])->name('peminjaman.return.batch');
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

    Route::middleware('role:super_admin')
        ->prefix('super-admin')
        ->name('super_admin.')
        ->group(function () {
            Route::get('/dashboard', function () {
                return redirect()->route('super_admin.verifikasi.index');
            })->name('dashboard');

            Route::get('/inventaris', [InventarisController::class, 'index'])->name('inventaris.index');
            Route::post('/inventaris/kategori', [InventarisController::class, 'storeKategori'])->name('inventaris.kategori.store');
            Route::put('/inventaris/kategori/{kategori}', [InventarisController::class, 'updateKategori'])->name('inventaris.kategori.update');
            Route::delete('/inventaris/kategori/{kategori}', [InventarisController::class, 'destroyKategori'])->name('inventaris.kategori.destroy');
            Route::get('/inventaris/create', [InventarisController::class, 'create'])->name('inventaris.create');
            Route::post('/inventaris', [InventarisController::class, 'store'])->name('inventaris.store');
            Route::get('/inventaris/{peralatan}/edit', [InventarisController::class, 'edit'])->name('inventaris.edit');
            Route::put('/inventaris/{peralatan}', [InventarisController::class, 'update'])->name('inventaris.update');
            Route::delete('/inventaris/{peralatan}', [InventarisController::class, 'destroy'])->name('inventaris.destroy');
            Route::get('/inventaris/{peralatan}/units', [InventarisController::class, 'units'])->name('inventaris.units');
            Route::post('/inventaris/{peralatan}/units', [InventarisController::class, 'storeUnits'])->name('inventaris.units.store');
            Route::put('/inventaris/{peralatan}/units/{unit}', [InventarisController::class, 'updateUnit'])->name('inventaris.units.update');
            Route::delete('/inventaris/{peralatan}/units/{unit}', [InventarisController::class, 'destroyUnit'])->name('inventaris.units.destroy');

            Route::get('/verifikasi', [VerifikasiTransaksiController::class, 'index'])->name('verifikasi.index');
            Route::get('/verifikasi/{penyewaan}', [VerifikasiTransaksiController::class, 'show'])->name('verifikasi.show');
            Route::patch('/verifikasi/{penyewaan}/setujui', [VerifikasiTransaksiController::class, 'approve'])->name('verifikasi.approve');
            Route::patch('/verifikasi/{penyewaan}/tolak', [VerifikasiTransaksiController::class, 'reject'])->name('verifikasi.reject');
            Route::patch('/verifikasi/{penyewaan}/selesai', [VerifikasiTransaksiController::class, 'complete'])->name('verifikasi.complete');
            Route::patch('/verifikasi/{penyewaan}/denda', [VerifikasiTransaksiController::class, 'updateDenda'])->name('verifikasi.denda.update');
            Route::patch('/verifikasi/{penyewaan}/pelunasan', [VerifikasiTransaksiController::class, 'konfirmasiPelunasan'])->name('verifikasi.pelunasan');
            Route::post('/verifikasi/{penyewaan}/kwitansi', [VerifikasiTransaksiController::class, 'uploadKwitansi'])->name('verifikasi.kwitansi.store');

            Route::get('/rekapitulasi', [RekapitulasiController::class, 'index'])->name('rekapitulasi.index');
            Route::get('/rekapitulasi/export/pdf', [RekapitulasiController::class, 'exportPdf'])->name('rekapitulasi.export.pdf');
            Route::get('/rekapitulasi/export/excel', [RekapitulasiController::class, 'exportExcel'])->name('rekapitulasi.export.excel');

            Route::get('/maintenance', [MaintenanceAlatController::class, 'index'])->name('maintenance.index');
            Route::post('/maintenance', [MaintenanceAlatController::class, 'store'])->name('maintenance.store');
            Route::patch('/maintenance/{maintenanceAlat}', [MaintenanceAlatController::class, 'update'])->name('maintenance.update');
            Route::delete('/maintenance/{maintenanceAlat}', [MaintenanceAlatController::class, 'destroy'])->name('maintenance.destroy');

            Route::get('/peminjaman', [PeminjamanInternalController::class, 'index'])->name('peminjaman.index');
            Route::get('/peminjaman/create', [PeminjamanInternalController::class, 'create'])->name('peminjaman.create');
            Route::post('/peminjaman', [PeminjamanInternalController::class, 'store'])->name('peminjaman.store');
            Route::get('/peminjaman/pengembalian', [PeminjamanInternalController::class, 'returnForm'])->name('peminjaman.return.form');
            Route::get('/peminjaman/return', [PeminjamanInternalController::class, 'returnForm'])->name('peminjaman.return');
            Route::post('/peminjaman/pengembalian', [PeminjamanInternalController::class, 'storeReturn'])->name('peminjaman.return.store');
            Route::post('/peminjaman/{peminjamanInternal}/kembalikan', [PeminjamanInternalController::class, 'kembalikanBatch'])->name('peminjaman.return.batch');
            Route::get('/peminjaman/{peminjamanInternal}', [PeminjamanInternalController::class, 'show'])->name('peminjaman.show');

            Route::get('/akun-instruktur', [AkunInstrukturController::class, 'index'])->name('akun_instruktur.index');
            Route::post('/akun-instruktur/akun', [AkunInstrukturController::class, 'storeAkun'])->name('akun_instruktur.akun.store');
            Route::put('/akun-instruktur/akun/{user}', [AkunInstrukturController::class, 'updateAkun'])->name('akun_instruktur.akun.update');
            Route::patch('/akun-instruktur/akun/{user}/toggle', [AkunInstrukturController::class, 'toggleAkun'])->name('akun_instruktur.akun.toggle');
            Route::post('/akun-instruktur/instruktur', [AkunInstrukturController::class, 'storeInstruktur'])->name('akun_instruktur.instruktur.store');
            Route::put('/akun-instruktur/instruktur/{instruktur}', [AkunInstrukturController::class, 'updateInstruktur'])->name('akun_instruktur.instruktur.update');
            Route::patch('/akun-instruktur/instruktur/{instruktur}/toggle', [AkunInstrukturController::class, 'toggleInstruktur'])->name('akun_instruktur.instruktur.toggle');
            Route::delete('/akun-instruktur/instruktur/{instruktur}', [AkunInstrukturController::class, 'destroyInstruktur'])->name('akun_instruktur.instruktur.destroy');
        });
});

// Route::get('/setup-migrasi-sementara', function () {
//     try {
//         \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
//         $hasilMigrate = \Illuminate\Support\Facades\Artisan::output();

//         \Illuminate\Support\Facades\Artisan::call('optimize:clear');
//         $hasilClear = \Illuminate\Support\Facades\Artisan::output();

//         return '<pre>' . e(
//             "=== MIGRATE ===\n" . $hasilMigrate .
//             "\n=== CLEAR CACHE ===\n" . $hasilClear
//         ) . '</pre>';
//     } catch (\Throwable $e) {
//         return response('<pre>' . e("ERROR:\n" . $e->getMessage()) . '</pre>', 500);
//     }
// });