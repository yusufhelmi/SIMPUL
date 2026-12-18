<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPeminjaman;
use App\Models\PeminjamanInternal;
use Illuminate\View\View;

class PeminjamanInternalController extends Controller
{
    /**
     * Tampilkan halaman utama Keluar Masuk Alat Internal untuk Admin.
     */
    public function index(): View
    {
        $sedangDipinjam = PeminjamanInternal::where('status', 'dipinjam')->count();

        $totalUnitKeluar = (int) DetailPeminjaman::whereHas('peminjamanInternal', function ($query) {
            $query->where('status', 'dipinjam');
        })->sum('jumlah');

        $dikembalikanBulanIni = PeminjamanInternal::where('status', 'dikembalikan')
            ->whereMonth('tanggal_kembali', now()->month)
            ->whereYear('tanggal_kembali', now()->year)
            ->count();

        $peminjamans = PeminjamanInternal::with(['detailPeminjamans.peralatan', 'user'])
            ->latest('tanggal_pinjam')
            ->latest('id')
            ->paginate(10);

        return view('admin.peminjaman.index', compact(
            'sedangDipinjam',
            'totalUnitKeluar',
            'dikembalikanBulanIni',
            'peminjamans'
        ));
    }
}
