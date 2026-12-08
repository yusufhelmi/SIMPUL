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

        $estimasiTotalHarian = $items->sum(function (Keranjang $item) {
            return $item->jumlah * ($item->peralatan->tarif_harian ?? 0);
        });

        $totalJenisAlat = $items->count();
        $totalUnitDisewa = $items->sum('jumlah');

        return view('public.keranjang.index', compact(
            'items',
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

        if ($peralatan->stok_tersedia <= 0) {
            return back()->with('error', "Stok {$peralatan->nama_alat} sedang habis.");
        }

        $keranjang = Keranjang::where('user_id', Auth::id())
            ->where('peralatan_id', $peralatan->id)
            ->first();

        $jumlahBaru = ($keranjang?->jumlah ?? 0) + $validated['jumlah'];

        if ($jumlahBaru > $peralatan->stok_tersedia) {
            return back()->with('error', "Jumlah {$peralatan->nama_alat} melebihi stok tersedia ({$peralatan->stok_tersedia} unit).");
        }

        Keranjang::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'peralatan_id' => $peralatan->id,
            ],
            [
                'jumlah' => $jumlahBaru,
            ]
        );

        return back()->with('success', "{$peralatan->nama_alat} berhasil ditambahkan ke keranjang sewa.");
    }

    /**
     * Perbarui kuantitas item keranjang.
     */
    public function update(Request $request, Keranjang $keranjang): RedirectResponse
    {
        if ($keranjang->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke item keranjang ini.');
        }

        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah minimal adalah 1 unit.',
        ]);

        $keranjang->load('peralatan');

        if ($validated['jumlah'] > $keranjang->peralatan->stok_tersedia) {
            return back()->with('error', "Stok tersedia {$keranjang->peralatan->nama_alat} hanya {$keranjang->peralatan->stok_tersedia} unit.");
        }

        $keranjang->update([
            'jumlah' => $validated['jumlah'],
        ]);

        return back()->with('success', "Jumlah {$keranjang->peralatan->nama_alat} berhasil diperbarui.");
    }

    /**
     * Hapus item dari keranjang sewa.
     */
    public function destroy(Keranjang $keranjang): RedirectResponse
    {
        if ($keranjang->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke item keranjang ini.');
        }

        $keranjang->delete();

        return back()->with('success', 'Peralatan berhasil dihapus dari keranjang sewa.');
    }
}
