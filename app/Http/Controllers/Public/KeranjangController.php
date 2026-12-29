<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use App\Models\Peralatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    /**
     * Tampilkan daftar item di keranjang sewa pengguna.
     */
    public function index(): View
    {
        $items = Keranjang::with('peralatan.kategori')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $adaStokBermasalah = $items->contains(function (Keranjang $item) {
            if (! $item->peralatan) {
                return true;
            }

            return $item->peralatan->peruntukan !== 'publik'
                || $item->peralatan->tarif_harian === null
                || (float) $item->peralatan->tarif_harian <= 0
                || $item->peralatan->kondisi === 'rusak'
                || $item->peralatan->stok_tersedia <= 0
                || $item->jumlah > $item->peralatan->stok_tersedia;
        });

        $estimasiTotalHarian = $items->sum(function (Keranjang $item) {
            return $item->jumlah * ($item->peralatan->tarif_harian ?? 0);
        });

        $totalJenisAlat = $items->count();
        $totalUnitDisewa = $items->sum('jumlah');

        return view('public.keranjang.index', compact(
            'items',
            'adaStokBermasalah',
            'estimasiTotalHarian',
            'totalJenisAlat',
            'totalUnitDisewa'
        ));
    }

    /**
     * Simpan atau tambahkan kuantitas peralatan ke keranjang.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'peralatan_id' => ['required', 'integer', 'exists:peralatans,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'peralatan_id.required' => 'Peralatan tidak valid.',
            'peralatan_id.exists' => 'Peralatan tidak ditemukan.',
            'jumlah.required' => 'Jumlah sewa wajib diisi.',
            'jumlah.integer' => 'Jumlah sewa harus berupa angka.',
            'jumlah.min' => 'Jumlah sewa minimal 1 unit.',
        ]);

        $peralatan = Peralatan::findOrFail($validated['peralatan_id']);

        if ($peralatan->peruntukan !== 'publik') {
            return back()->with('error', 'Alat ini tidak tersedia untuk penyewaan publik.');
        }

        if ($peralatan->tarif_harian === null || (float) $peralatan->tarif_harian <= 0) {
            return back()->with('error', 'Tarif sewa belum ditentukan, hubungi admin untuk informasi penyewaan.');
        }

        if ($peralatan->kondisi === 'rusak' || $peralatan->stok_tersedia <= 0) {
            return back()->with('error', 'Jumlah unit melebihi stok yang tersedia');
        }

        $itemAda = Keranjang::where('user_id', Auth::id())
            ->where('peralatan_id', $peralatan->id)
            ->first();

        $totalDiminta = ($itemAda ? $itemAda->jumlah : 0) + $validated['jumlah'];

        if ($totalDiminta > $peralatan->stok_tersedia) {
            return back()->with('error', 'Jumlah unit melebihi stok yang tersedia');
        }

        Keranjang::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'peralatan_id' => $peralatan->id,
            ],
            [
                'jumlah' => $totalDiminta,
            ]
        );

        return back()->with('success', 'Barang berhasil ditambahkan ke keranjang');
    }

    /**
     * Perbarui kuantitas item keranjang.
     */
    public function update(Request $request, Keranjang $keranjang): RedirectResponse
    {
        abort_if($keranjang->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'jumlah' => ['required', 'integer'],
        ], [
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka bulat.',
        ]);

        if ($validated['jumlah'] <= 0) {
            $keranjang->delete();

            return back()->with('success', 'Barang berhasil dihapus dari keranjang');
        }

        $keranjang->load('peralatan');

        if (! $keranjang->peralatan || $keranjang->peralatan->peruntukan !== 'publik') {
            return back()->with('error', 'Alat ini tidak tersedia untuk penyewaan publik.');
        }

        if ($keranjang->peralatan->tarif_harian === null || (float) $keranjang->peralatan->tarif_harian <= 0) {
            return back()->with('error', 'Tarif sewa belum ditentukan, hubungi admin untuk informasi penyewaan.');
        }

        if ($keranjang->peralatan->kondisi === 'rusak' || $validated['jumlah'] > $keranjang->peralatan->stok_tersedia) {
            return back()->with('error', 'Jumlah unit melebihi stok yang tersedia');
        }

        $keranjang->update([
            'jumlah' => $validated['jumlah'],
        ]);

        return back()->with('success', 'Jumlah barang di keranjang berhasil diperbarui');
    }

    /**
     * Hapus item dari keranjang sewa.
     */
    public function destroy(Keranjang $keranjang): RedirectResponse
    {
        abort_if($keranjang->user_id !== Auth::id(), 403);

        $keranjang->delete();

        return back()->with('success', 'Barang berhasil dihapus dari keranjang');
    }
}
