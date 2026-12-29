<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\KeranjangInternal;
use App\Models\Peralatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KatalogAdminController extends Controller
{
    /**
     * Tampilkan daftar katalog peralatan untuk Admin/Instruktur.
     */
    public function index(Request $request): View
    {
        $peralatans = Peralatan::with('kategori')
            ->internal()
            ->withExists([
                'detailPeminjamans as sedang_dipinjam_internal' => function ($query) {
                    $query->whereColumn('jumlah_dikembalikan', '<', 'jumlah')
                        ->whereHas('peminjamanInternal', fn ($q) => $q->where('status', 'dipinjam'));
                },
                'maintenanceAlats as sedang_maintenance' => function ($query) {
                    $query->whereIn('status_kondisi', ['rusak', 'sedang_diperbaiki']);
                },
            ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('nama_alat', 'like', "%{$search}%")
                        ->orWhere('kode_alat', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('kategori'), function ($query) use ($request) {
                $slug = $request->input('kategori');
                $query->whereHas('kategori', fn ($q) => $q->where('slug', $slug)->where('peruntukan', 'internal'));
            })
            ->orderBy('kode_alat')
            ->paginate(12)
            ->withQueryString();

        $kategoris = Kategori::internal()->orderBy('nama_kategori')->get();
        $cartCount = KeranjangInternal::where('user_id', Auth::id())->count();

        return view('admin.katalog.index', compact('peralatans', 'kategoris', 'cartCount'));
    }

    /**
     * Tampilkan detail peralatan untuk Admin/Instruktur.
     */
    public function show(Peralatan $peralatan): View
    {
        abort_if($peralatan->peruntukan !== 'internal', 404);

        $peralatan->load('kategori');
        $peralatan->loadExists(['detailPeminjamans as sedang_dipinjam_internal' => function ($query) {
            $query->whereColumn('jumlah_dikembalikan', '<', 'jumlah')
                ->whereHas('peminjamanInternal', fn ($q) => $q->where('status', 'dipinjam'));
        }]);

        $cartCount = KeranjangInternal::where('user_id', Auth::id())->count();

        return view('admin.katalog.show', compact('peralatan', 'cartCount'));
    }
}
