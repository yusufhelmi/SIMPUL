<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KeranjangInternal;
use App\Models\Peralatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KeranjangInternalController extends Controller
{
    /**
     * Tampilkan halaman keranjang peminjaman internal Admin.
     */
    public function index(): View
    {
        $items = KeranjangInternal::with('peralatan.kategori')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('admin.keranjang.index', compact('items'));
    }

    /**
     * Tambahkan peralatan ke keranjang internal Admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'peralatan_id' => ['required', 'integer', 'exists:peralatans,id'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'peralatan_id.required' => 'Peralatan tidak valid.',
            'peralatan_id.exists' => 'Peralatan tidak ditemukan.',
            'jumlah.required' => 'Jumlah pinjam wajib diisi.',
            'jumlah.integer' => 'Jumlah pinjam harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah pinjam minimal 1 unit.',
        ]);

        $peralatan = Peralatan::findOrFail($validated['peralatan_id']);

        if ($peralatan->peruntukan !== 'internal') {
            return back()->with('error', 'Alat ini bukan peralatan peminjaman internal.');
        }

        if ($peralatan->stok_tersedia <= 0) {
            return back()->with('error', "Stok {$peralatan->nama_alat} sedang kosong.");
        }

        $existing = KeranjangInternal::where('user_id', Auth::id())
            ->where('peralatan_id', $peralatan->id)
            ->first();

        $totalDiminta = ($existing?->jumlah ?? 0) + $validated['jumlah'];

        if ($totalDiminta > $peralatan->stok_tersedia) {
            return back()->with('error', "Jumlah {$peralatan->nama_alat} melebihi stok tersedia ({$peralatan->stok_tersedia} unit).");
        }

        KeranjangInternal::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'peralatan_id' => $peralatan->id,
            ],
            [
                'jumlah' => $totalDiminta,
            ]
        );

        return back()->with('success', "{$peralatan->nama_alat} berhasil ditambahkan ke keranjang peminjaman internal.");
    }

    /**
     * Ubah jumlah unit pada item keranjang internal.
     */
    public function update(Request $request, KeranjangInternal $keranjangInternal): RedirectResponse
    {
        abort_if($keranjangInternal->user_id !== Auth::id(), 403);

        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
        ], [
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah minimal adalah 1 unit.',
        ]);

        $keranjangInternal->load('peralatan');

        if (! $keranjangInternal->peralatan || $keranjangInternal->peralatan->peruntukan !== 'internal') {
            return back()->with('error', 'Alat ini bukan peralatan peminjaman internal.');
        }

        if ($validated['jumlah'] > $keranjangInternal->peralatan->stok_tersedia) {
            return back()->with('error', "Jumlah {$keranjangInternal->peralatan->nama_alat} melebihi stok tersedia ({$keranjangInternal->peralatan->stok_tersedia} unit).");
        }

        $keranjangInternal->update([
            'jumlah' => $validated['jumlah'],
        ]);

        return back()->with('success', "Jumlah {$keranjangInternal->peralatan->nama_alat} berhasil diperbarui.");
    }

    /**
     * Hapus satu item dari keranjang internal.
     */
    public function destroy(KeranjangInternal $keranjangInternal): RedirectResponse
    {
        abort_if($keranjangInternal->user_id !== Auth::id(), 403);

        $keranjangInternal->delete();

        return back()->with('success', 'Alat berhasil dihapus dari keranjang peminjaman internal.');
    }
}
