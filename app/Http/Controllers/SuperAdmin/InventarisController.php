<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\KeranjangInternal;
use App\Models\Peralatan;
use App\Models\UnitPeralatan;
use App\Services\CloudinaryService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class InventarisController extends Controller
{
    /**
     * Menampilkan daftar master data inventaris peralatan.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori_id');
        $peruntukan = (string) $request->query('peruntukan', 'semua');

        if (! in_array($peruntukan, ['semua', 'publik', 'internal'], true)) {
            $peruntukan = 'semua';
        }

        $countSemua = Peralatan::count();
        $countPublik = Peralatan::where('peruntukan', 'publik')->count();
        $countInternal = Peralatan::where('peruntukan', 'internal')->count();

        $query = Peralatan::with('kategori')
            ->withCount([
                'units',
                'units as units_tersedia_count' => fn ($q) => $q->where('status', 'tersedia'),
            ])
            ->orderByDesc('created_at');

        if ($peruntukan !== 'semua') {
            $query->where('peruntukan', $peruntukan);
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('nama_alat', 'like', '%'.$search.'%')
                    ->orWhere('kode_alat', 'like', '%'.$search.'%');
            });
        }

        if ($kategoriId !== null && $kategoriId !== '') {
            $query->where('kategori_id', $kategoriId);
        }

        $peralatans = $query->paginate(10)->withQueryString();
        $kategoris = Kategori::withCount('peralatans')
            ->orderBy('peruntukan')
            ->orderBy('nama_kategori')
            ->get();

        return view('super_admin.inventaris.index', compact(
            'peralatans',
            'kategoris',
            'search',
            'kategoriId',
            'peruntukan',
            'countSemua',
            'countPublik',
            'countInternal',
        ));
    }

    /**
     * Menampilkan form tambah peralatan baru.
     */
    public function create(): View
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('super_admin.inventaris.create', compact('kategoris'));
    }

    /**
     * Menyimpan data peralatan baru.
     */
    public function store(Request $request, CloudinaryService $cloudinary): RedirectResponse
    {
        $validated = $request->validate(
            $this->rules(isUpdate: false),
            $this->messages()
        );

        if (! $cloudinary->isConfigured()) {
            return back()
                ->withInput()
                ->withErrors(['gambar' => 'Konfigurasi Cloudinary belum diatur di environment server.']);
        }

        try {
            $uploadResult = $cloudinary->uploadImage($request->file('gambar'));
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['gambar' => $e->getMessage()]);
        }

        $gambarUrl = $uploadResult['url'];
        $gambarPublicId = $uploadResult['public_id'];

        try {
            DB::transaction(function () use ($validated, $gambarUrl, $gambarPublicId) {
                $stokTersedia = (int) $validated['stok_tersedia'];
                $stokTotalInput = $validated['stok_total'] ?? null;
                $stokTotal = ($stokTotalInput !== null && $stokTotalInput !== '')
                    ? max($stokTersedia, (int) $stokTotalInput)
                    : $stokTersedia;

                $kodeAlat = trim((string) ($validated['kode_alat'] ?? ''));
                if ($kodeAlat === '') {
                    $kodeAlat = $this->generateUniqueKodeAlat();
                }

                $peruntukan = $validated['peruntukan'];
                $satuan = trim((string) ($validated['satuan'] ?? ''));
                if ($satuan === '') {
                    $satuan = 'unit';
                }

                $tarifHarian = null;
                if ($peruntukan === 'publik' && isset($validated['tarif_harian']) && $validated['tarif_harian'] !== '') {
                    $tarifHarian = (float) $validated['tarif_harian'];
                }

                $prefixKode = trim((string) ($validated['prefix_kode'] ?? ''));
                $prefixKode = $prefixKode !== ''
                    ? strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $prefixKode))
                    : null;

                $peralatanBaru = Peralatan::create([
                    'kategori_id' => (int) $validated['kategori_id'],
                    'peruntukan' => $peruntukan,
                    'kode_alat' => $kodeAlat,
                    'prefix_kode' => $prefixKode,
                    'nama_alat' => trim($validated['nama_alat']),
                    'slug' => $this->generateUniqueSlug($validated['nama_alat']),
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'spesifikasi' => $validated['spesifikasi'] ?? null,
                    'stok_total' => $stokTotal,
                    'stok_tersedia' => $stokTersedia,
                    'satuan' => $satuan,
                    'tarif_harian' => $tarifHarian,
                    'kondisi' => $validated['kondisi'],
                    'gambar' => null,
                    'gambar_url' => $gambarUrl,
                    'gambar_public_id' => $gambarPublicId,
                    'gambar_data' => null,
                    'gambar_mime' => null,
                ]);

                $peralatanBaru->generateUnitBaru($stokTersedia, $prefixKode, $validated['kondisi'], 'tersedia');

                $sisaNonTersedia = max(0, $stokTotal - $stokTersedia);
                if ($sisaNonTersedia > 0) {
                    $statusSisa = $validated['kondisi'] === 'rusak' ? 'rusak' : 'maintenance';
                    $peralatanBaru->generateUnitBaru($sisaNonTersedia, $peralatanBaru->prefix_kode, $validated['kondisi'], $statusSisa);
                }
            });
        } catch (Throwable $e) {
            $cloudinary->deleteImage($gambarPublicId);
            throw $e;
        }

        return redirect()
            ->route('super_admin.inventaris.index')
            ->with('success', 'Data inventaris alat berhasil ditambahkan');
    }

    /**
     * Menampilkan form ubah data peralatan.
     */
    public function edit(Peralatan $peralatan): View
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('super_admin.inventaris.edit', compact('peralatan', 'kategoris'));
    }

    /**
     * Memperbarui data peralatan.
     */
    public function update(Request $request, Peralatan $peralatan, CloudinaryService $cloudinary): RedirectResponse
    {
        $validated = $request->validate(
            $this->rules(isUpdate: true, ignoreId: $peralatan->id),
            $this->messages()
        );

        $gambarBaruUrl = null;
        $gambarBaruPublicId = null;
        $oldPublicId = null;
        $gambarLamaPath = null;

        if ($request->hasFile('gambar')) {
            if (! $cloudinary->isConfigured()) {
                return back()
                    ->withInput()
                    ->withErrors(['gambar' => 'Konfigurasi Cloudinary belum diatur di environment server.']);
            }

            try {
                $uploadResult = $cloudinary->uploadImage($request->file('gambar'));
                $gambarBaruUrl = $uploadResult['url'];
                $gambarBaruPublicId = $uploadResult['public_id'];
            } catch (Throwable $e) {
                return back()
                    ->withInput()
                    ->withErrors(['gambar' => $e->getMessage()]);
            }
        }

        try {
            DB::transaction(function () use ($peralatan, $validated, $gambarBaruUrl, $gambarBaruPublicId, &$oldPublicId, &$gambarLamaPath) {
                $lockedAlat = Peralatan::whereKey($peralatan->id)->lockForUpdate()->firstOrFail();

                $peruntukanBaru = $validated['peruntukan'];
                if ($peruntukanBaru !== $lockedAlat->peruntukan) {
                    $hasActivePenyewaan = $lockedAlat->detailPenyewaans()
                        ->whereHas('penyewaan', function ($query) {
                            $query->whereIn('status', ['menunggu_verifikasi', 'disetujui', 'berjalan']);
                        })
                        ->exists();

                    $hasActivePeminjaman = $lockedAlat->detailPeminjamans()
                        ->whereColumn('jumlah_dikembalikan', '<', 'jumlah')
                        ->whereHas('peminjamanInternal', function ($query) {
                            $query->where('status', 'dipinjam');
                        })
                        ->exists();

                    if ($hasActivePenyewaan || $hasActivePeminjaman) {
                        throw ValidationException::withMessages([
                            'peruntukan' => 'Peruntukan alat tidak dapat diubah karena masih memiliki transaksi aktif yang belum selesai.',
                        ]);
                    }
                }

                $stokTersediaBaru = (int) $validated['stok_tersedia'];
                $stokTersediaLama = (int) $lockedAlat->stok_tersedia;
                $stokTotalLama = (int) $lockedAlat->stok_total;

                $stokTotalInput = $validated['stok_total'] ?? null;
                if ($stokTotalInput !== null && $stokTotalInput !== '' && (int) $stokTotalInput !== $stokTotalLama) {
                    $stokTotalBaru = max($stokTersediaBaru, (int) $stokTotalInput);
                } else {
                    $deltaStok = $stokTersediaBaru - $stokTersediaLama;
                    $stokTotalBaru = max($stokTersediaBaru, $stokTotalLama + $deltaStok);
                }

                $namaAlatBaru = trim($validated['nama_alat']);
                $slugBaru = $namaAlatBaru === $lockedAlat->nama_alat
                    ? $lockedAlat->slug
                    : $this->generateUniqueSlug($namaAlatBaru, $lockedAlat->id);

                $kodeAlatInput = trim((string) ($validated['kode_alat'] ?? ''));
                $kodeAlatBaru = $kodeAlatInput !== '' ? $kodeAlatInput : $lockedAlat->kode_alat;

                $peruntukan = $validated['peruntukan'];
                $satuan = trim((string) ($validated['satuan'] ?? ''));
                if ($satuan === '') {
                    $satuan = 'unit';
                }

                $tarifHarian = null;
                if ($peruntukan === 'publik' && isset($validated['tarif_harian']) && $validated['tarif_harian'] !== '') {
                    $tarifHarian = (float) $validated['tarif_harian'];
                }

                $dataUpdate = [
                    'kategori_id' => (int) $validated['kategori_id'],
                    'peruntukan' => $peruntukan,
                    'kode_alat' => $kodeAlatBaru,
                    'nama_alat' => $namaAlatBaru,
                    'slug' => $slugBaru,
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'spesifikasi' => $validated['spesifikasi'] ?? null,
                    'stok_total' => $stokTotalBaru,
                    'stok_tersedia' => $stokTersediaBaru,
                    'satuan' => $satuan,
                    'tarif_harian' => $tarifHarian,
                    'kondisi' => $validated['kondisi'],
                ];

                if ($gambarBaruUrl !== null && $gambarBaruPublicId !== null) {
                    $oldPublicId = $lockedAlat->gambar_public_id;
                    $gambarLamaPath = $lockedAlat->gambar;

                    $dataUpdate['gambar'] = null;
                    $dataUpdate['gambar_url'] = $gambarBaruUrl;
                    $dataUpdate['gambar_public_id'] = $gambarBaruPublicId;
                    $dataUpdate['gambar_data'] = null;
                    $dataUpdate['gambar_mime'] = null;
                }

                $lockedAlat->update($dataUpdate);
            });
        } catch (Throwable $e) {
            if ($gambarBaruPublicId !== null) {
                $cloudinary->deleteImage($gambarBaruPublicId);
            }
            throw $e;
        }

        if ($gambarBaruPublicId !== null) {
            if (! empty($oldPublicId) && $oldPublicId !== $gambarBaruPublicId) {
                $cloudinary->deleteImage($oldPublicId);
            }
            if (! empty($gambarLamaPath) && Storage::disk('public')->exists($gambarLamaPath)) {
                Storage::disk('public')->delete($gambarLamaPath);
            }
        }

        return redirect()
            ->route('super_admin.inventaris.index')
            ->with('success', 'Data inventaris alat berhasil diperbarui');
    }

    /**
     * Menghapus data peralatan:
     * - Tolak jika masih berada di transaksi aktif (menunggu_verifikasi, disetujui, berjalan, dipinjam).
     * - Soft delete jika masih memiliki riwayat transaksi lama atau maintenance (pertahankan file gambar).
     * - Force delete beserta file gambar jika benar-benar tanpa riwayat.
     */
    public function destroy(Peralatan $peralatan, CloudinaryService $cloudinary): RedirectResponse
    {
        $gambarPathToDelete = null;
        $publicIdToDelete = null;
        $statusHapus = null;

        try {
            $statusHapus = DB::transaction(function () use ($peralatan, &$gambarPathToDelete, &$publicIdToDelete) {
                $lockedAlat = Peralatan::whereKey($peralatan->id)->lockForUpdate()->firstOrFail();

                $hasActivePenyewaan = $lockedAlat->detailPenyewaans()
                    ->whereHas('penyewaan', function ($query) {
                        $query->whereIn('status', ['menunggu_verifikasi', 'disetujui', 'berjalan']);
                    })
                    ->exists();

                // Cek peminjaman internal aktif per baris barang (bukan level transaksi induk)
                $hasActivePeminjaman = $lockedAlat->detailPeminjamans()
                    ->whereColumn('jumlah_dikembalikan', '<', 'jumlah')
                    ->whereHas('peminjamanInternal', function ($query) {
                        $query->where('status', 'dipinjam');
                    })
                    ->exists();

                // Cek juga apakah masih ada unit fisik berstatus aktif (disewa/dipinjam/maintenance)
                $hasActiveUnits = $lockedAlat->units()
                    ->whereIn('status', ['disewa', 'dipinjam', 'maintenance'])
                    ->exists();

                if ($hasActivePenyewaan || $hasActivePeminjaman || $hasActiveUnits) {
                    return 'active_transaction';
                }

                // Bersihkan sisa item di keranjang publik & internal agar tidak macet saat checkout
                Keranjang::where('peralatan_id', $lockedAlat->id)->delete();
                KeranjangInternal::where('peralatan_id', $lockedAlat->id)->delete();

                $hasHistory = $lockedAlat->detailPenyewaans()->exists()
                    || $lockedAlat->detailPeminjamans()->exists()
                    || $lockedAlat->maintenanceAlats()->exists();

                if ($hasHistory) {
                    $lockedAlat->units()->delete();
                    $lockedAlat->delete();

                    return 'soft_deleted';
                }

                $gambarPathToDelete = $lockedAlat->gambar;
                $publicIdToDelete = $lockedAlat->gambar_public_id;
                $lockedAlat->units()->withTrashed()->forceDelete();
                $lockedAlat->forceDelete();

                return 'force_deleted';
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return redirect()
                    ->route('super_admin.inventaris.index')
                    ->with('error', 'Alat tidak dapat dihapus karena masih memiliki riwayat transaksi terkait.');
            }

            Log::error('QueryException saat menghapus peralatan inventaris', [
                'peralatan_id' => $peralatan->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('super_admin.inventaris.index')
                ->with('error', 'Terjadi kesalahan database saat menghapus data alat. Silakan coba lagi.');
        } catch (Throwable $e) {
            Log::error('Error tak terduga saat menghapus peralatan inventaris', [
                'peralatan_id' => $peralatan->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('super_admin.inventaris.index')
                ->with('error', 'Gagal menghapus data alat karena terjadi kesalahan sistem. Silakan coba lagi.');
        }

        if ($statusHapus === 'active_transaction') {
            return redirect()
                ->route('super_admin.inventaris.index')
                ->with('error', 'Alat tidak dapat dihapus karena masih dalam transaksi aktif');
        }

        if ($statusHapus === 'force_deleted') {
            if (! empty($publicIdToDelete)) {
                $cloudinary->deleteImage($publicIdToDelete);
            }
            if (! empty($gambarPathToDelete) && Storage::disk('public')->exists($gambarPathToDelete)) {
                Storage::disk('public')->delete($gambarPathToDelete);
            }
        }

        return redirect()
            ->route('super_admin.inventaris.index')
            ->with('success', 'Data inventaris alat berhasil dihapus');
    }

    /**
     * Aturan validasi form tambah/ubah inventaris.
     *
     * @return array<string, array<int, mixed>>
     */
    private function rules(bool $isUpdate, ?int $ignoreId = null): array
    {
        $kodeAlatUnique = Rule::unique('peralatans', 'kode_alat');
        if ($isUpdate && $ignoreId !== null) {
            $kodeAlatUnique->ignore($ignoreId);
        }

        return [
            'nama_alat' => ['required', 'string', 'max:100'],
            'kode_alat' => ['nullable', 'string', 'max:30', $kodeAlatUnique],
            'prefix_kode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'peruntukan' => ['required', Rule::in(['publik', 'internal'])],
            'kategori_id' => [
                'required',
                Rule::exists('kategoris', 'id')
                    ->whereNull('deleted_at')
                    ->where(fn ($query) => $query->where('peruntukan', request()->input('peruntukan'))),
            ],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'spesifikasi' => ['nullable', 'string'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'tarif_harian' => ['nullable', 'numeric', 'min:0'],
            'stok_total' => ['nullable', 'integer', 'min:0'],
            'stok_tersedia' => $isUpdate
                ? ['required', 'integer', 'min:0']
                : ['required', 'integer', 'gt:0'],
            'kondisi' => ['required', Rule::in(['baik', 'perlu_perawatan', 'rusak'])],
            'gambar' => $isUpdate
                ? ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']
                : ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * Pesan validasi kustom berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'nama_alat.required' => 'Mohon lengkapi semua kolom yang wajib diisi',
            'peruntukan.required' => 'Mohon lengkapi semua kolom yang wajib diisi',
            'kategori_id.required' => 'Mohon lengkapi semua kolom yang wajib diisi',
            'stok_tersedia.required' => 'Mohon lengkapi semua kolom yang wajib diisi',
            'kondisi.required' => 'Mohon lengkapi semua kolom yang wajib diisi',
            'gambar.required' => 'Mohon lengkapi semua kolom yang wajib diisi',

            'nama_alat.max' => 'Nama alat maksimal 100 karakter.',
            'kode_alat.max' => 'Kode alat maksimal 30 karakter.',
            'kode_alat.unique' => 'Kode alat sudah digunakan oleh peralatan lain atau data yang pernah diarsipkan.',
            'prefix_kode.max' => 'Prefix kode unit maksimal 20 karakter.',
            'prefix_kode.regex' => 'Prefix kode unit hanya boleh berisi huruf dan angka tanpa spasi.',
            'peruntukan.in' => 'Pilihan peruntukan alat tidak valid.',
            'kategori_id.exists' => 'Kategori / paket yang dipilih tidak sesuai dengan peruntukan alat.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'satuan.max' => 'Satuan maksimal 30 karakter.',
            'tarif_harian.numeric' => 'Harga sewa harus berupa angka.',
            'tarif_harian.min' => 'Harga sewa tidak boleh kurang dari 0.',
            'stok_total.integer' => 'Stok total harus berupa bilangan bulat.',
            'stok_total.min' => 'Stok total tidak boleh kurang dari 0.',
            'stok_tersedia.integer' => 'Stok tersedia harus berupa bilangan bulat.',
            'stok_tersedia.gt' => 'Stok tersedia harus lebih dari 0 saat menambah alat baru.',
            'stok_tersedia.min' => 'Stok tersedia tidak boleh kurang dari 0.',
            'kondisi.in' => 'Pilihan kondisi alat tidak valid.',

            'gambar.uploaded' => 'Format atau ukuran file gambar tidak sesuai',
            'gambar.file' => 'Format atau ukuran file gambar tidak sesuai',
            'gambar.image' => 'Format atau ukuran file gambar tidak sesuai',
            'gambar.mimes' => 'Format atau ukuran file gambar tidak sesuai',
            'gambar.max' => 'Format atau ukuran file gambar tidak sesuai',
        ];
    }

    /**
     * Tambah kategori / paket baru untuk alat publik atau internal.
     */
    public function storeKategori(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
            'peruntukan' => ['required', Rule::in(['publik', 'internal'])],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_kategori.required' => 'Nama kategori / paket wajib diisi.',
            'nama_kategori.max' => 'Nama kategori / paket maksimal 100 karakter.',
            'peruntukan.required' => 'Peruntukan kategori wajib dipilih.',
            'peruntukan.in' => 'Peruntukan kategori tidak valid.',
            'deskripsi.max' => 'Deskripsi kategori maksimal 500 karakter.',
        ]);

        Kategori::create([
            'nama_kategori' => trim($validated['nama_kategori']),
            'slug' => $this->generateUniqueKategoriSlug($validated['nama_kategori']),
            'peruntukan' => $validated['peruntukan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        return back()->with('success', 'Kategori / paket berhasil ditambahkan.');
    }

    /**
     * Perbarui kategori / paket.
     */
    public function updateKategori(Request $request, Kategori $kategori): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
            'peruntukan' => ['required', Rule::in(['publik', 'internal'])],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_kategori.required' => 'Nama kategori / paket wajib diisi.',
            'nama_kategori.max' => 'Nama kategori / paket maksimal 100 karakter.',
            'peruntukan.required' => 'Peruntukan kategori wajib dipilih.',
            'peruntukan.in' => 'Peruntukan kategori tidak valid.',
            'deskripsi.max' => 'Deskripsi kategori maksimal 500 karakter.',
        ]);

        $namaBaru = trim($validated['nama_kategori']);
        if ($validated['peruntukan'] !== $kategori->peruntukan && $kategori->peralatans()->where('peruntukan', '!=', $validated['peruntukan'])->exists()) {
            return back()->with('error', 'Peruntukan kategori tidak dapat diubah karena masih berisi alat dengan peruntukan berbeda.');
        }

        $slugBaru = $namaBaru === $kategori->nama_kategori
            ? $kategori->slug
            : $this->generateUniqueKategoriSlug($namaBaru, $kategori->id);

        $kategori->update([
            'nama_kategori' => $namaBaru,
            'slug' => $slugBaru,
            'peruntukan' => $validated['peruntukan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        return back()->with('success', 'Kategori / paket berhasil diperbarui.');
    }

    /**
     * Hapus kategori / paket (soft delete) jika tidak lagi digunakan oleh peralatan aktif.
     */
    public function destroyKategori(Kategori $kategori): RedirectResponse
    {
        try {
            if ($kategori->peralatans()->exists()) {
                return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh data peralatan aktif.');
            }

            $kategori->delete();

            return back()->with('success', 'Kategori / paket berhasil dihapus.');
        } catch (Throwable $e) {
            Log::error('Gagal menghapus kategori inventaris', [
                'kategori_id' => $kategori->id,
                'message' => $e->getMessage(),
            ]);

            return back()->with('error', 'Terjadi kesalahan saat menghapus kategori / paket. Silakan coba lagi.');
        }
    }

    /**
     * Membuat slug unik untuk kategori (termasuk mengecek data yang pernah di-soft-delete).
     */
    private function generateUniqueKategoriSlug(string $namaKategori, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($namaKategori) ?: 'kategori';
        $slug = $baseSlug;
        $counter = 2;

        while (
            Kategori::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Membuat slug unik dari nama alat untuk kompatibilitas route /katalog/{slug}.
     */
    private function generateUniqueSlug(string $namaAlat, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($namaAlat);
        if ($baseSlug === '') {
            $baseSlug = 'alat';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (
            Peralatan::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Membuat kode alat unik otomatis berformat ALT-XXX (termasuk memeriksa data soft-deleted).
     */
    private function generateUniqueKodeAlat(): string
    {
        $existingCodes = Peralatan::withTrashed()
            ->where('kode_alat', 'like', 'ALT-%')
            ->pluck('kode_alat');
        $maxNumber = 0;

        foreach ($existingCodes as $code) {
            if (preg_match('/^ALT-(\d+)$/', (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;

        do {
            $candidate = 'ALT-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (Peralatan::withTrashed()->where('kode_alat', $candidate)->exists());

        return $candidate;
    }

    /**
     * Menampilkan daftar unit fisik untuk satu jenis peralatan.
     */
    public function units(Peralatan $peralatan): View
    {
        $peralatan->load('kategori');
        $units = $peralatan->units()
            ->orderBy('kode_unit')
            ->get();

        $ringkasanStatus = [
            'total' => $units->count(),
            'tersedia' => $units->where('status', 'tersedia')->count(),
            'disewa' => $units->where('status', 'disewa')->count(),
            'dipinjam' => $units->where('status', 'dipinjam')->count(),
            'maintenance' => $units->where('status', 'maintenance')->count(),
            'rusak' => $units->where('status', 'rusak')->count(),
            'hilang' => $units->where('status', 'hilang')->count(),
        ];

        return view('super_admin.inventaris.units', compact('peralatan', 'units', 'ringkasanStatus'));
    }

    /**
     * Menambahkan satu atau lebih unit fisik baru ke peralatan.
     */
    public function storeUnits(Request $request, Peralatan $peralatan): RedirectResponse
    {
        $validated = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:200'],
            'kondisi' => ['nullable', Rule::in(['baik', 'perlu_perawatan', 'rusak'])],
            'prefix_kode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
        ], [
            'jumlah.required' => 'Jumlah unit baru wajib diisi.',
            'jumlah.integer' => 'Jumlah unit harus berupa bilangan bulat.',
            'jumlah.min' => 'Jumlah unit minimal 1.',
            'jumlah.max' => 'Maksimal 200 unit dalam sekali tambah.',
            'kondisi.in' => 'Pilihan kondisi tidak valid.',
            'prefix_kode.max' => 'Prefix kode unit maksimal 20 karakter.',
            'prefix_kode.regex' => 'Prefix kode unit hanya boleh berisi huruf dan angka tanpa spasi.',
        ]);

        try {
            $jumlah = (int) $validated['jumlah'];
            $kondisi = (string) ($validated['kondisi'] ?? 'baik');
            $prefixOverride = isset($validated['prefix_kode']) && trim($validated['prefix_kode']) !== ''
                ? strtoupper(trim($validated['prefix_kode']))
                : null;

            $created = DB::transaction(function () use ($peralatan, $jumlah, $kondisi, $prefixOverride) {
                $lockedAlat = Peralatan::whereKey($peralatan->id)->lockForUpdate()->firstOrFail();

                return $lockedAlat->generateUnitBaru($jumlah, $prefixOverride, $kondisi, 'tersedia');
            });

            return redirect()
                ->route('super_admin.inventaris.units', $peralatan)
                ->with('success', count($created).' unit fisik baru berhasil ditambahkan.');
        } catch (Throwable $e) {
            Log::error('Gagal menambahkan unit fisik peralatan', [
                'peralatan_id' => $peralatan->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('super_admin.inventaris.units', $peralatan)
                ->with('error', 'Terjadi kesalahan saat menambahkan unit baru. Silakan coba lagi.');
        }
    }

    /**
     * Memperbarui data satu unit fisik (kode, status, kondisi, catatan).
     */
    public function updateUnit(Request $request, Peralatan $peralatan, UnitPeralatan $unit): RedirectResponse
    {
        if ((int) $unit->peralatan_id !== (int) $peralatan->id) {
            abort(404);
        }

        $validated = $request->validate([
            'kode_unit' => [
                'required',
                'string',
                'max:40',
                Rule::unique('unit_peralatans', 'kode_unit')->ignore($unit->id),
            ],
            'status' => ['required', Rule::in(['tersedia', 'disewa', 'dipinjam', 'maintenance', 'rusak', 'hilang'])],
            'kondisi' => ['required', Rule::in(['baik', 'perlu_perawatan', 'rusak'])],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'kode_unit.required' => 'Kode unit wajib diisi.',
            'kode_unit.max' => 'Kode unit maksimal 40 karakter.',
            'kode_unit.unique' => 'Kode unit sudah digunakan oleh unit lain.',
            'status.required' => 'Status unit wajib dipilih.',
            'status.in' => 'Status unit tidak valid.',
            'kondisi.required' => 'Kondisi unit wajib dipilih.',
            'kondisi.in' => 'Kondisi unit tidak valid.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ]);

        try {
            $hasil = DB::transaction(function () use ($peralatan, $unit, $validated) {
                $lockedAlat = Peralatan::whereKey($peralatan->id)->lockForUpdate()->firstOrFail();
                $lockedUnit = UnitPeralatan::whereKey($unit->id)->lockForUpdate()->firstOrFail();

                $statusBaru = (string) $validated['status'];
                if (in_array($lockedUnit->status, ['disewa', 'dipinjam'], true) && $statusBaru !== $lockedUnit->status) {
                    return 'locked_active';
                }

                $lockedUnit->update([
                    'kode_unit' => strtoupper(trim($validated['kode_unit'])),
                    'status' => $statusBaru,
                    'kondisi' => $validated['kondisi'],
                    'catatan' => isset($validated['catatan']) ? trim((string) $validated['catatan']) : null,
                ]);

                $lockedAlat->syncStokFromUnits();

                return 'updated';
            });

            if ($hasil === 'locked_active') {
                return redirect()
                    ->route('super_admin.inventaris.units', $peralatan)
                    ->with('error', 'Status unit sedang disewa / dipinjam dan tidak dapat diubah manual. Selesaikan transaksi terkait terlebih dahulu.');
            }

            return redirect()
                ->route('super_admin.inventaris.units', $peralatan)
                ->with('success', 'Data unit '.$unit->kode_unit.' berhasil diperbarui.');
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui unit fisik peralatan', [
                'peralatan_id' => $peralatan->id,
                'unit_id' => $unit->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('super_admin.inventaris.units', $peralatan)
                ->with('error', 'Terjadi kesalahan saat memperbarui unit. Silakan coba lagi.');
        }
    }

    /**
     * Menghapus (soft delete) satu unit fisik jika tidak sedang aktif.
     */
    public function destroyUnit(Peralatan $peralatan, UnitPeralatan $unit): RedirectResponse
    {
        if ((int) $unit->peralatan_id !== (int) $peralatan->id) {
            abort(404);
        }

        try {
            $hasil = DB::transaction(function () use ($peralatan, $unit) {
                $lockedAlat = Peralatan::whereKey($peralatan->id)->lockForUpdate()->firstOrFail();
                $lockedUnit = UnitPeralatan::whereKey($unit->id)->lockForUpdate()->firstOrFail();

                if (in_array($lockedUnit->status, ['disewa', 'dipinjam', 'maintenance'], true)) {
                    return 'active_unit';
                }

                $kode = $lockedUnit->kode_unit;
                $lockedUnit->delete();
                $lockedAlat->syncStokFromUnits();

                return $kode;
            });

            if ($hasil === 'active_unit') {
                return redirect()
                    ->route('super_admin.inventaris.units', $peralatan)
                    ->with('error', 'Unit tidak dapat dihapus karena sedang berstatus disewa, dipinjam, atau dalam maintenance.');
            }

            return redirect()
                ->route('super_admin.inventaris.units', $peralatan)
                ->with('success', 'Unit '.$hasil.' berhasil dihapus.');
        } catch (Throwable $e) {
            Log::error('Gagal menghapus unit fisik peralatan', [
                'peralatan_id' => $peralatan->id,
                'unit_id' => $unit->id,
                'message' => $e->getMessage(),
            ]);

            return redirect()
                ->route('super_admin.inventaris.units', $peralatan)
                ->with('error', 'Terjadi kesalahan saat menghapus unit. Silakan coba lagi.');
        }
    }
}
