<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Penyewaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    /**
     * Tampilkan daftar riwayat transaksi penyewaan milik pengguna yang sedang login.
     */
    public function index(Request $request): View
    {
        $penyewaans = Penyewaan::with(['detailPenyewaans.peralatan'])
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('public.riwayat.index', compact('penyewaans'));
    }

    /**
     * Tampilkan detail transaksi penyewaan berdasarkan kode_transaksi.
     */
    public function show(string $kode_transaksi): View
    {
        $penyewaan = Penyewaan::with(['detailPenyewaans.peralatan.kategori', 'verifikator'])
            ->where('user_id', Auth::id())
            ->where('kode_transaksi', $kode_transaksi)
            ->firstOrFail();

        return view('public.riwayat.show', compact('penyewaan'));
    }
}
