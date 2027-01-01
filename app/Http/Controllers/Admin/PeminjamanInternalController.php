<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPeminjaman;
use App\Models\Instruktur;
use App\Models\KeranjangInternal;
use App\Models\MaintenanceAlat;
use App\Models\PeminjamanInternal;
use App\Models\Peralatan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeminjamanInternalController extends Controller
{
    /**
     * Tampilkan halaman utama Keluar Masuk Alat Internal untuk Admin dengan filter riwayat.
     */
    public function index(Request $request): View
    {
        // Angka 3 kartu ringkasan selalu dari keseluruhan database (bukan hasil filter)
        $sedangDipinjam = PeminjamanInternal::where('status', 'dipinjam')->count();

        $totalUnitKeluar = (int) DetailPeminjaman::whereHas('peminjamanInternal', function ($query) {
            $query->where('status', 'dipinjam');
        })
            ->whereColumn('jumlah', '>', 'jumlah_dikembalikan')
            ->selectRaw('COALESCE(SUM(jumlah - jumlah_dikembalikan), 0) as total_sisa')
            ->value('total_sisa');

        $dikembalikanBulanIni = PeminjamanInternal::where('status', 'dikembalikan')
            ->whereMonth('tanggal_kembali', now()->month)
            ->whereYear('tanggal_kembali', now()->year)
            ->count();

        $totalSemuaRiwayat = PeminjamanInternal::count();

        $peminjamans = PeminjamanInternal::with(['user', 'detailPeminjamans.peralatan'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('kode_peminjaman', 'like', "%{$search}%")
                        ->orWhere('nama_kegiatan', 'like', "%{$search}%")
                        ->orWhereHas('detailPeminjamans.peralatan', function ($pq) use ($search) {
                            $pq->where('nama_alat', 'like', "%{$search}%")
                                ->orWhere('kode_alat', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('tanggal'), function ($query) use ($request) {
                $tanggal = $request->input('tanggal');
                $query->where(function ($q) use ($tanggal) {
                    $q->whereDate('tanggal_pinjam', $tanggal)
                        ->orWhereDate('tanggal_kembali', $tanggal);
                });
            })
            ->when(in_array($request->input('status'), ['dipinjam', 'dikembalikan'], true), function ($query) use ($request) {
                $query->where('status', $request->input('status'));
            })
            ->orderByDesc('tanggal_pinjam')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $context = $this->resolveContext();

        return view('admin.peminjaman.index', array_merge(compact(
            'sedangDipinjam',
            'totalUnitKeluar',
            'dikembalikanBulanIni',
            'totalSemuaRiwayat',
            'peminjamans'
        ), $context));
    }

    /**
     * Tampilkan halaman Detail Riwayat Peminjaman Internal.
     */
    public function show(PeminjamanInternal $peminjamanInternal): View
    {
        $peminjamanInternal->load([
            'user',
            'detailPeminjamans.peralatan.kategori',
            'maintenanceAlats.peralatan',
        ]);

        $context = $this->resolveContext();

        return view('admin.peminjaman.show', array_merge([
            'peminjaman' => $peminjamanInternal,
        ], $context));
    }

    /**
     * Tampilkan formulir Catat Peminjaman Barang (mode single atau multi-alat dari keranjang).
     */
    public function create(Request $request): View|RedirectResponse
    {
        $mode = 'single';
        $cartItems = collect();
        $peralatans = collect();
        $selectedPeralatanId = old('peralatan_id', $request->query('peralatan_id'));
        $selectedJumlah = max(1, (int) old('jumlah', $request->query('jumlah', 1)));

        $context = $this->resolveContext();

        if ($request->has('items')) {
            $selectedIds = collect((array) $request->input('items', []))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values()
                ->all();

            if (empty($selectedIds)) {
                return redirect()
                    ->route($context['keranjangRoute'])
                    ->with('error', 'Pilih minimal 1 alat dari keranjang untuk dicatat peminjamannya.');
            }

            $cartItems = KeranjangInternal::with('peralatan.kategori')
                ->where('user_id', Auth::id())
                ->whereIn('id', $selectedIds)
                ->get();

            if ($cartItems->isEmpty()) {
                return redirect()
                    ->route($context['keranjangRoute'])
                    ->with('error', 'Item keranjang tidak ditemukan. Silakan pilih ulang alat.');
            }

            $mode = 'multi';
        } else {
            $peralatans = Peralatan::with('kategori')
                ->internal()
                ->where('stok_tersedia', '>', 0)
                ->where('kondisi', '!=', 'rusak')
                ->orderBy('nama_alat')
                ->get();
        }

        $instrukturs = Instruktur::aktif()->orderBy('nama')->get();

        return view('admin.peminjaman.create', array_merge(compact(
            'mode',
            'cartItems',
            'peralatans',
            'selectedPeralatanId',
            'selectedJumlah',
            'instrukturs'
        ), $context));
    }

    /**
     * Simpan peminjaman internal secara atomik dan kurangi stok katalog publik.
     */
    public function store(Request $request): RedirectResponse
    {
        $mode = $request->input('mode') === 'multi' ? 'multi' : 'single';

        $rules = [
            'mode' => ['required', 'in:single,multi'],
            'instruktur_id' => [
                'required',
                'integer',
                Rule::exists('instrukturs', 'id')
                    ->whereNull('deleted_at')
                    ->where('aktif', true),
            ],
            'keperluan_peminjaman' => ['required', 'string'],
            'tanggal_pinjam' => ['required', 'date'],
            'tanggal_kembali_rencana' => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
        ];

        $messages = [
            'instruktur_id.required' => 'Pilih penanggung jawab (instruktur) yang terdaftar.',
            'instruktur_id.integer' => 'Penanggung jawab (instruktur) tidak valid.',
            'instruktur_id.exists' => 'Instruktur tidak ditemukan atau sedang nonaktif.',
            'keperluan_peminjaman.required' => 'Keperluan peminjaman wajib diisi.',
            'tanggal_pinjam.required' => 'Tanggal pinjam wajib diisi.',
            'tanggal_pinjam.date' => 'Format tanggal pinjam tidak valid.',
            'tanggal_kembali_rencana.required' => 'Tanggal rencana kembali wajib diisi.',
            'tanggal_kembali_rencana.date' => 'Format tanggal kembali tidak valid.',
            'tanggal_kembali_rencana.after_or_equal' => 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.',
            'peralatan_id.required' => 'Pilih alat yang akan dipinjam.',
            'peralatan_id.exists' => 'Alat yang dipilih tidak ditemukan.',
            'jumlah.required' => 'Jumlah dipinjam wajib diisi.',
            'jumlah.integer' => 'Jumlah dipinjam harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah dipinjam minimal 1 unit.',
            'items.required' => 'Daftar alat yang dipinjam tidak boleh kosong.',
            'items.*.jumlah.required' => 'Jumlah dipinjam wajib diisi.',
            'items.*.jumlah.integer' => 'Jumlah dipinjam harus berupa angka bulat.',
            'items.*.jumlah.min' => 'Jumlah dipinjam minimal 1 unit.',
        ];

        if ($mode === 'multi') {
            $rules['items'] = ['required', 'array', 'min:1'];
            $rules['items.*.keranjang_id'] = ['required', 'integer'];
            $rules['items.*.peralatan_id'] = ['required', 'integer', 'exists:peralatans,id'];
            $rules['items.*.jumlah'] = ['required', 'integer', 'min:1'];
        } else {
            $rules['peralatan_id'] = ['required', 'integer', 'exists:peralatans,id'];
            $rules['jumlah'] = ['required', 'integer', 'min:1'];
        }

        $validated = $request->validate($rules, $messages);

        $keperluanRaw = trim($validated['keperluan_peminjaman']);
        $namaKegiatan = Str::limit($keperluanRaw, 150, '');
        $keterangan = mb_strlen($keperluanRaw) > 150 ? $keperluanRaw : null;

        $peminjaman = DB::transaction(function () use ($mode, $validated, $namaKegiatan, $keterangan) {
            $requestedQtyByPeralatan = [];
            $selectedCartIds = [];

            if ($mode === 'multi') {
                foreach ($validated['items'] as $row) {
                    $pid = (int) $row['peralatan_id'];
                    $qty = (int) $row['jumlah'];
                    $selectedCartIds[] = (int) $row['keranjang_id'];
                    $requestedQtyByPeralatan[$pid] = ($requestedQtyByPeralatan[$pid] ?? 0) + $qty;
                }
            } else {
                $pid = (int) $validated['peralatan_id'];
                $requestedQtyByPeralatan[$pid] = (int) $validated['jumlah'];
            }

            // Urutkan ID sebelum lockForUpdate untuk mencegah deadlock
            $sortedIds = array_keys($requestedQtyByPeralatan);
            sort($sortedIds);

            $peralatans = Peralatan::whereIn('id', $sortedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            foreach ($requestedQtyByPeralatan as $pid => $qty) {
                $alat = $peralatans->get($pid);

                if (! $alat || $alat->peruntukan !== 'internal') {
                    $nama = $alat?->nama_alat ?? "ID #{$pid}";
                    $errors['stok_'.$pid] = "{$nama} bukan peralatan untuk peminjaman internal.";

                    continue;
                }

                if ($alat->kondisi === 'rusak') {
                    $nama = $alat?->nama_alat ?? "ID #{$pid}";
                    $errors['stok_'.$pid] = "{$nama} sedang rusak atau tidak tersedia untuk dipinjam.";

                    continue;
                }

                if ($qty < 1 || $qty > $alat->stok_tersedia) {
                    $errors['stok_'.$pid] = "Stok {$alat->nama_alat} tidak mencukupi (tersedia {$alat->stok_tersedia} unit, diminta {$qty} unit).";
                }
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            $instruktur = Instruktur::aktif()->findOrFail((int) $validated['instruktur_id']);

            $peminjaman = PeminjamanInternal::create([
                'kode_peminjaman' => $this->generateKodePeminjaman(),
                'user_id' => Auth::id(),
                'instruktur_id' => $instruktur->id,
                'penanggung_jawab_nama' => $instruktur->nama,
                'penanggung_jawab_kode' => $instruktur->id_instruktur,
                'nama_kegiatan' => $namaKegiatan,
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_kembali_rencana' => $validated['tanggal_kembali_rencana'],
                'tanggal_kembali' => null,
                'status' => 'dipinjam',
                'keterangan' => $keterangan,
            ]);

            foreach ($sortedIds as $pid) {
                $qty = $requestedQtyByPeralatan[$pid];
                $alat = $peralatans->get($pid);

                DetailPeminjaman::create([
                    'peminjaman_internal_id' => $peminjaman->id,
                    'peralatan_id' => $pid,
                    'jumlah' => $qty,
                    'jumlah_dikembalikan' => 0,
                ]);

                $alat->decrement('stok_tersedia', $qty);
            }

            if ($mode === 'multi' && ! empty($selectedCartIds)) {
                KeranjangInternal::where('user_id', Auth::id())
                    ->whereIn('id', array_unique($selectedCartIds))
                    ->delete();
            }

            return $peminjaman;
        });

        return redirect()
            ->route($this->resolveContext()['routePrefix'].'.index')
            ->with('success', "Peminjaman internal {$peminjaman->kode_peminjaman} berhasil dicatat dan stok katalog publik telah diperbarui.");
    }

    /**
     * Tampilkan formulir Pengembalian & Update Kondisi Barang.
     */
    public function returnForm(Request $request): View
    {
        $activeDetails = DetailPeminjaman::with(['peminjamanInternal', 'peralatan.kategori'])
            ->whereColumn('jumlah', '>', 'jumlah_dikembalikan')
            ->whereHas('peminjamanInternal', function ($query) {
                $query->where('status', 'dipinjam');
            })
            ->orderByDesc('id')
            ->get();

        $selectedDetailId = old('detail_id');

        if (! $selectedDetailId && $request->filled('detail_id')) {
            $selectedDetailId = (int) $request->query('detail_id');
        } elseif (! $selectedDetailId && $request->filled('peminjaman_id')) {
            $matched = $activeDetails->firstWhere('peminjaman_internal_id', (int) $request->query('peminjaman_id'));
            $selectedDetailId = $matched?->id;
        } elseif (! $selectedDetailId && $request->filled('peralatan_id')) {
            $matched = $activeDetails->firstWhere('peralatan_id', (int) $request->query('peralatan_id'));
            $selectedDetailId = $matched?->id;
        }

        if (! $selectedDetailId || ! $activeDetails->contains('id', (int) $selectedDetailId)) {
            $selectedDetailId = $activeDetails->first()?->id;
        }

        return view('admin.peminjaman.return', array_merge(compact('activeDetails', 'selectedDetailId'), $this->resolveContext()));
    }

    /**
     * Simpan pengembalian barang secara atomik dan sinkronkan ke stok atau Maintenance Alat.
     */
    public function storeReturn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'detail_id' => ['required', 'integer', 'exists:detail_peminjamans,id'],
            'jumlah_dikembalikan' => ['required', 'integer', 'min:1'],
            'tanggal_kembali_aktual' => ['required', 'date'],
            'kondisi_kembali' => ['required', 'in:baik,rusak'],
            'catatan_kondisi' => ['required_if:kondisi_kembali,rusak', 'nullable', 'string'],
        ], [
            'detail_id.required' => 'Pilih data peminjaman aktif yang akan dikembalikan.',
            'detail_id.exists' => 'Data peminjaman aktif tidak ditemukan.',
            'jumlah_dikembalikan.required' => 'Jumlah dikembalikan wajib diisi.',
            'jumlah_dikembalikan.integer' => 'Jumlah dikembalikan harus berupa angka bulat.',
            'jumlah_dikembalikan.min' => 'Jumlah dikembalikan minimal 1 unit.',
            'tanggal_kembali_aktual.required' => 'Tanggal kembali aktual wajib diisi.',
            'tanggal_kembali_aktual.date' => 'Format tanggal kembali aktual tidak valid.',
            'kondisi_kembali.required' => 'Pilih kondisi barang saat dikembalikan.',
            'kondisi_kembali.in' => 'Kondisi barang tidak valid.',
            'catatan_kondisi.required_if' => 'Catatan kerusakan wajib diisi apabila kondisi barang Rusak.',
        ]);

        $result = DB::transaction(function () use ($validated) {
            $detail = DetailPeminjaman::where('id', $validated['detail_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $peminjaman = PeminjamanInternal::where('id', $detail->peminjaman_internal_id)
                ->lockForUpdate()
                ->firstOrFail();

            $peralatan = Peralatan::where('id', $detail->peralatan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $sisa = $detail->jumlah - $detail->jumlah_dikembalikan;
            $qtyKembali = (int) $validated['jumlah_dikembalikan'];

            if ($peminjaman->status !== 'dipinjam' || $sisa <= 0) {
                throw ValidationException::withMessages([
                    'detail_id' => 'Seluruh unit pada peminjaman ini sudah dikembalikan sebelumnya.',
                ]);
            }

            if ($qtyKembali > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah_dikembalikan' => "Jumlah dikembalikan melebihi sisa unit yang belum kembali ({$sisa} unit).",
                ]);
            }

            $tglKembali = Carbon::parse($validated['tanggal_kembali_aktual'])->startOfDay();
            $tglPinjam = Carbon::parse($peminjaman->tanggal_pinjam)->startOfDay();

            if ($tglKembali->lt($tglPinjam)) {
                throw ValidationException::withMessages([
                    'tanggal_kembali_aktual' => 'Tanggal kembali aktual tidak boleh lebih awal dari tanggal pinjam ('.$tglPinjam->format('d-m-Y').').',
                ]);
            }

            $kondisi = $validated['kondisi_kembali'];
            $catatanInput = trim((string) ($validated['catatan_kondisi'] ?? ''));
            $labelKondisi = $kondisi === 'rusak' ? 'Rusak' : 'Baik';
            $entryCatatan = "[{$tglKembali->format('d-m-Y')} | {$qtyKembali} unit | {$labelKondisi}]"
                .($catatanInput !== '' ? " {$catatanInput}" : '');

            $catatanGabungan = trim(($detail->catatan_kondisi ? $detail->catatan_kondisi."\n" : '').$entryCatatan);

            $detail->update([
                'jumlah_dikembalikan' => $detail->jumlah_dikembalikan + $qtyKembali,
                'tanggal_kembali' => $tglKembali->toDateString(),
                'kondisi_kembali' => $kondisi,
                'catatan_kondisi' => $catatanGabungan,
            ]);

            $kodeMaintenance = null;

            if ($kondisi === 'baik') {
                $peralatan->increment('stok_tersedia', $qtyKembali);
            } else {
                $kodeMaintenance = $this->generateKodeMaintenance();

                MaintenanceAlat::create([
                    'kode_maintenance' => $kodeMaintenance,
                    'peralatan_id' => $peralatan->id,
                    'user_id' => Auth::id(),
                    'peminjaman_internal_id' => $peminjaman->id,
                    'jumlah' => $qtyKembali,
                    'tanggal_mulai' => $tglKembali->toDateString(),
                    'tanggal_selesai' => null,
                    'deskripsi_kerusakan' => $catatanInput,
                    'biaya_perawatan' => 0,
                    'status_kondisi' => 'rusak',
                ]);
            }

            $masihAdaSisa = DetailPeminjaman::where('peminjaman_internal_id', $peminjaman->id)
                ->whereColumn('jumlah_dikembalikan', '<', 'jumlah')
                ->exists();

            if (! $masihAdaSisa) {
                $peminjaman->update([
                    'status' => 'dikembalikan',
                    'tanggal_kembali' => $tglKembali->toDateString(),
                ]);
            }

            return [
                'kode_peminjaman' => $peminjaman->kode_peminjaman,
                'nama_alat' => $peralatan->nama_alat,
                'qty' => $qtyKembali,
                'kondisi' => $kondisi,
                'kode_maintenance' => $kodeMaintenance,
                'selesai' => ! $masihAdaSisa,
            ];
        });

        $message = "Pengembalian {$result['qty']} unit {$result['nama_alat']} ({$result['kode_peminjaman']}) berhasil dicatat.";
        if ($result['kondisi'] === 'baik') {
            $message .= ' Stok katalog publik telah bertambah otomatis.';
        } else {
            $message .= " Alat diteruskan ke daftar Maintenance dengan kode {$result['kode_maintenance']}.";
        }

        return redirect()
            ->route($this->resolveContext()['routePrefix'].'.index')
            ->with('success', $message);
    }

    /**
     * Proses pengembalian checklist 1 transaksi secara atomik (Opsi B).
     */
    public function kembalikanBatch(Request $request, PeminjamanInternal $peminjamanInternal): RedirectResponse
    {
        $rawItems = $request->input('items', []);
        $selectedItems = [];

        if (is_array($rawItems)) {
            foreach ($rawItems as $detailId => $row) {
                if (is_array($row) && ! empty($row['selected'])) {
                    $selectedItems[(int) $detailId] = $row;
                }
            }
        }

        if (empty($selectedItems)) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Pilih minimal satu alat yang akan dikembalikan.']);
        }

        $validated = $request->validate([
            'tanggal_kembali_aktual' => ['required', 'date'],
            'catatan_umum' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array'],
        ], [
            'tanggal_kembali_aktual.required' => 'Tanggal kembali wajib diisi.',
            'tanggal_kembali_aktual.date' => 'Format tanggal kembali tidak valid.',
            'catatan_umum.max' => 'Catatan umum maksimal 500 karakter.',
            'items.required' => 'Pilih minimal satu alat yang akan dikembalikan.',
        ]);

        // Validasi per baris item yang tercentang saja
        $itemErrors = [];
        $parsedItems = [];

        foreach ($selectedItems as $detailId => $row) {
            if ($detailId <= 0) {
                $itemErrors['items'] = 'Data alat yang dipilih tidak valid.';

                continue;
            }

            $qtyRaw = $row['jumlah_dikembalikan'] ?? null;
            $kondisi = (string) ($row['kondisi_kembali'] ?? '');
            $catatanItem = trim((string) ($row['catatan_kondisi'] ?? ''));

            if ($qtyRaw === null || $qtyRaw === '' || ! is_numeric($qtyRaw) || (int) $qtyRaw != $qtyRaw || (int) $qtyRaw < 1) {
                $itemErrors["items.{$detailId}.jumlah_dikembalikan"] = 'Jumlah dikembalikan harus berupa bilangan bulat minimal 1 unit.';
            }

            if (! in_array($kondisi, ['baik', 'rusak'], true)) {
                $itemErrors["items.{$detailId}.kondisi_kembali"] = 'Kondisi kembali tidak valid.';
            }

            if (mb_strlen($catatanItem) > 500) {
                $itemErrors["items.{$detailId}.catatan_kondisi"] = 'Catatan item maksimal 500 karakter.';
            }

            $parsedItems[$detailId] = [
                'jumlah_dikembalikan' => (int) $qtyRaw,
                'kondisi_kembali' => $kondisi,
                'catatan_kondisi' => $catatanItem,
            ];
        }

        if (! empty($itemErrors)) {
            throw ValidationException::withMessages($itemErrors);
        }

        $catatanUmum = trim((string) ($validated['catatan_umum'] ?? ''));

        $result = DB::transaction(function () use ($peminjamanInternal, $validated, $parsedItems, $catatanUmum) {
            $peminjaman = PeminjamanInternal::whereKey($peminjamanInternal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($peminjaman->status !== 'dipinjam') {
                throw ValidationException::withMessages([
                    'items' => 'Transaksi ini sudah dikembalikan penuh dan tidak dapat diproses lagi.',
                ]);
            }

            $tglKembali = Carbon::parse($validated['tanggal_kembali_aktual'])->startOfDay();
            $tglPinjam = Carbon::parse($peminjaman->tanggal_pinjam)->startOfDay();

            if ($tglKembali->lt($tglPinjam)) {
                throw ValidationException::withMessages([
                    'tanggal_kembali_aktual' => 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam ('.$tglPinjam->format('d-m-Y').').',
                ]);
            }

            // Urutkan ID baris detail sebelum lockForUpdate agar bebas deadlock
            $sortedDetailIds = array_keys($parsedItems);
            sort($sortedDetailIds);

            $details = DetailPeminjaman::whereIn('id', $sortedDetailIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            $peralatanIds = [];

            foreach ($sortedDetailIds as $detailId) {
                $detail = $details->get($detailId);

                if (! $detail || (int) $detail->peminjaman_internal_id !== (int) $peminjaman->id) {
                    $errors['items'] = 'Terdapat item alat yang bukan bagian dari transaksi ini.';

                    continue;
                }

                $sisa = (int) $detail->jumlah - (int) $detail->jumlah_dikembalikan;
                $qtyKembali = $parsedItems[$detailId]['jumlah_dikembalikan'];

                if ($sisa <= 0) {
                    $errors["items.{$detailId}.jumlah_dikembalikan"] = 'Baris alat ini sudah dikembalikan penuh sebelumnya.';

                    continue;
                }

                if ($qtyKembali > $sisa) {
                    $errors["items.{$detailId}.jumlah_dikembalikan"] = "Jumlah dikembalikan melebihi sisa unit yang belum kembali ({$sisa} unit).";

                    continue;
                }

                $peralatanIds[] = (int) $detail->peralatan_id;
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            // Urutkan ID peralatan sebelum lockForUpdate agar bebas deadlock
            $peralatanIds = array_values(array_unique($peralatanIds));
            sort($peralatanIds);

            $peralatans = Peralatan::withTrashed()
                ->whereIn('id', $peralatanIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validasi catatan kerusakan wajib jika kondisi rusak (sesuai konvensi asli storeReturn)
            foreach ($sortedDetailIds as $detailId) {
                $detail = $details->get($detailId);
                $alat = $peralatans->get($detail->peralatan_id);
                $row = $parsedItems[$detailId];

                if ($row['kondisi_kembali'] === 'rusak' && $row['catatan_kondisi'] === '' && $catatanUmum === '') {
                    $namaAlat = $alat?->nama_alat ?? "ID #{$detail->peralatan_id}";
                    $errors["items.{$detailId}.catatan_kondisi"] = "Catatan kerusakan wajib diisi untuk {$namaAlat} apabila kondisi barang Rusak.";
                }
            }

            if (! empty($errors)) {
                throw ValidationException::withMessages($errors);
            }

            $totalUnitDiproses = 0;
            $kodeMaintenances = [];

            foreach ($sortedDetailIds as $detailId) {
                $detail = $details->get($detailId);
                $alat = $peralatans->get($detail->peralatan_id);
                $row = $parsedItems[$detailId];

                $qtyKembali = $row['jumlah_dikembalikan'];
                $kondisi = $row['kondisi_kembali'];
                $catatanGabungInput = $row['catatan_kondisi'] !== ''
                    ? ($catatanUmum !== '' ? $row['catatan_kondisi'].' | '.$catatanUmum : $row['catatan_kondisi'])
                    : $catatanUmum;

                $labelKondisi = $kondisi === 'rusak' ? 'Rusak' : 'Baik';
                $entryCatatan = "[{$tglKembali->format('d-m-Y')} | {$qtyKembali} unit | {$labelKondisi}]"
                    .($catatanGabungInput !== '' ? " {$catatanGabungInput}" : '');

                $catatanAkhir = trim(($detail->catatan_kondisi ? $detail->catatan_kondisi."\n" : '').$entryCatatan);

                $detail->update([
                    'jumlah_dikembalikan' => (int) $detail->jumlah_dikembalikan + $qtyKembali,
                    'tanggal_kembali' => $tglKembali->toDateString(),
                    'kondisi_kembali' => $kondisi,
                    'catatan_kondisi' => $catatanAkhir,
                ]);

                if ($kondisi === 'baik') {
                    if ($alat) {
                        $alat->increment('stok_tersedia', $qtyKembali);
                    }
                } else {
                    $kodeMaintenance = $this->generateKodeMaintenance();
                    $kodeMaintenances[] = $kodeMaintenance;

                    MaintenanceAlat::create([
                        'kode_maintenance' => $kodeMaintenance,
                        'peralatan_id' => $detail->peralatan_id,
                        'user_id' => Auth::id(),
                        'peminjaman_internal_id' => $peminjaman->id,
                        'jumlah' => $qtyKembali,
                        'tanggal_mulai' => $tglKembali->toDateString(),
                        'tanggal_selesai' => null,
                        'deskripsi_kerusakan' => $catatanGabungInput,
                        'biaya_perawatan' => 0,
                        'status_kondisi' => 'rusak',
                    ]);
                }

                $totalUnitDiproses += $qtyKembali;
            }

            // Cek ulang apakah seluruh baris pada transaksi sudah kembali penuh
            $masihAdaSisa = DetailPeminjaman::where('peminjaman_internal_id', $peminjaman->id)
                ->whereColumn('jumlah_dikembalikan', '<', 'jumlah')
                ->exists();

            if (! $masihAdaSisa) {
                $peminjaman->update([
                    'status' => 'dikembalikan',
                    'tanggal_kembali' => $tglKembali->toDateString(),
                ]);
            }

            return [
                'jumlah_baris' => count($sortedDetailIds),
                'total_unit' => $totalUnitDiproses,
                'kode_maintenances' => $kodeMaintenances,
                'selesai_penuh' => ! $masihAdaSisa,
            ];
        });

        $message = "Pengembalian {$result['jumlah_baris']} jenis barang ({$result['total_unit']} unit) berhasil disimpan.";
        if ($result['selesai_penuh']) {
            $message .= ' Seluruh barang telah kembali sehingga status transaksi menjadi Dikembalikan.';
        } else {
            $message .= ' Status transaksi tetap Dipinjam (Sebagian).';
        }
        if (! empty($result['kode_maintenances'])) {
            $message .= ' Barang rusak diteruskan ke Maintenance: '.implode(', ', $result['kode_maintenances']).'.';
        }

        return redirect()
            ->route($this->resolveContext()['routePrefix'].'.show', $peminjamanInternal)
            ->with('success', $message);
    }

    /**
     * Tentukan layout dan prefix route berdasarkan panel pengakses (Admin vs Super Admin).
     *
     * @return array{layout: string, routePrefix: string, maintenancePrefix: string, katalogRoute: string, keranjangRoute: string}
     */
    private function resolveContext(): array
    {
        if (request()->routeIs('super_admin.*')) {
            return [
                'layout' => 'layouts.super_admin',
                'routePrefix' => 'super_admin.peminjaman',
                'maintenancePrefix' => 'super_admin.maintenance',
                'katalogRoute' => 'admin.katalog.index',
                'keranjangRoute' => 'admin.keranjang.index',
            ];
        }

        return [
            'layout' => 'layouts.admin',
            'routePrefix' => 'admin.peminjaman',
            'maintenancePrefix' => 'admin.maintenance',
            'katalogRoute' => 'admin.katalog.index',
            'keranjangRoute' => 'admin.keranjang.index',
        ];
    }

    /**
     * Buat kode peminjaman internal unik berformat INT-YYYYMMDD-0001.
     */
    private function generateKodePeminjaman(): string
    {
        $prefix = 'INT-'.now()->format('Ymd').'-';

        $latest = PeminjamanInternal::where('kode_peminjaman', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('kode_peminjaman')
            ->value('kode_peminjaman');

        $nextNumber = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Buat kode maintenance unik berformat MNT-YYYYMMDD-0001.
     */
    private function generateKodeMaintenance(): string
    {
        $prefix = 'MNT-'.now()->format('Ymd').'-';

        $latest = MaintenanceAlat::where('kode_maintenance', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('kode_maintenance')
            ->value('kode_maintenance');

        $nextNumber = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
