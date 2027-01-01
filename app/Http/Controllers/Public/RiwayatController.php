<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Penyewaan;
use Illuminate\Http\RedirectResponse;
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
        $validStatuses = [
            'menunggu_verifikasi',
            'disetujui',
            'berjalan',
            'selesai',
            'ditolak',
            'dibatalkan',
        ];

        $totalSemuaTransaksi = Penyewaan::where('user_id', Auth::id())->count();

        $penyewaans = Penyewaan::select([
                'id',
                'kode_transaksi',
                'user_id',
                'tanggal_mulai',
                'tanggal_selesai',
                'durasi_hari',
                'tujuan_kegiatan',
                'skema_pembayaran',
                'status_pembayaran',
                'nominal_dp',
                'jumlah_dibayar',
                'total_biaya',
                'denda',
                'status',
                'created_at',
            ])
            ->with(['detailPenyewaans.peralatan'])
            ->where('user_id', Auth::id())
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('tujuan_kegiatan', 'like', "%{$search}%");
                });
            })
            ->when(
                $request->filled('status') && in_array($request->input('status'), $validStatuses, true),
                function ($query) use ($request) {
                    $query->where('status', $request->input('status'));
                }
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('public.riwayat.index', compact('penyewaans', 'totalSemuaTransaksi'));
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

    /**
     * Batalkan pengajuan penyewaan selama masih berstatus menunggu_verifikasi.
     */
    public function cancel(Request $request, string $kode_transaksi): RedirectResponse
    {
        $penyewaan = Penyewaan::where('user_id', Auth::id())
            ->where('kode_transaksi', $kode_transaksi)
            ->firstOrFail();

        if ($penyewaan->status !== 'menunggu_verifikasi') {
            return back()->with('error', 'Pengajuan yang sudah diproses tidak dapat dibatalkan.');
        }

        $penyewaan->update([
            'status' => 'dibatalkan',
            'status_pembayaran' => 'belum_bayar',
            'jumlah_dibayar' => 0,
        ]);

        return back()->with('success', 'Pengajuan penyewaan berhasil dibatalkan.');
    }
}
