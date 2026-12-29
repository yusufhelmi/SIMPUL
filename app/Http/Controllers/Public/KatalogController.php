<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Peralatan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    /**
     * Tampilkan halaman utama katalog versi publik/belum login (landing page).
     */
    public function landing(Request $request): View
    {
        $peralatans = $this->buildCatalogQuery($request)
            ->paginate(12)
            ->withQueryString();

        $kategoris = Kategori::publik()->orderBy('nama_kategori')->get();

        return view('katalog.landing', compact('peralatans', 'kategoris'));
    }

    /**
     * Tampilkan detail peralatan untuk pengunjung/belum login.
     */
    public function landingShow(string $slug): View
    {
        $peralatan = Peralatan::with('kategori')
            ->publik()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.katalog.show', compact('peralatan'));
    }

    /**
     * Tampilkan daftar katalog peralatan untuk penyewa publik yang sudah login.
     */
    public function index(Request $request): View
    {
        $peralatans = $this->buildCatalogQuery($request)
            ->paginate(12)
            ->withQueryString();

        $kategoris = Kategori::publik()->orderBy('nama_kategori')->get();

        return view('public.katalog.index', compact('peralatans', 'kategoris'));
    }

    /**
     * Tampilkan detail peralatan berdasarkan slug.
     */
    public function show(string $slug): View
    {
        $peralatan = Peralatan::with('kategori')
            ->publik()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.katalog.show', compact('peralatan'));
    }

    /**
     * Bangun query dasar katalog peralatan dengan filter pencarian, kategori, ketersediaan, dan urutan.
     */
    private function buildCatalogQuery(Request $request): Builder
    {
        return Peralatan::with('kategori')
            ->publik()
            ->where('kondisi', '!=', 'rusak')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('nama_alat', 'like', "%{$search}%")
                        ->orWhere('kode_alat', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('kategori'), function ($query) use ($request) {
                $kategoriSlug = $request->input('kategori');
                $query->whereHas('kategori', function ($q) use ($kategoriSlug) {
                    $q->where('slug', $kategoriSlug)->where('peruntukan', 'publik');
                });
            })
            ->when($request->input('tersedia') == '1', function ($query) {
                $query->where('stok_tersedia', '>', 0);
            })
            ->when($request->input('sort') === 'termurah', fn ($query) => $query->orderBy('tarif_harian', 'asc'))
            ->when($request->input('sort') === 'termahal', fn ($query) => $query->orderBy('tarif_harian', 'desc'))
            ->when(! in_array($request->input('sort'), ['termurah', 'termahal'], true), fn ($query) => $query->latest());
    }
}
