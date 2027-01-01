<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPeminjaman;
use App\Models\DetailPeminjamanUnit;
use App\Models\Instruktur;
use App\Models\KeranjangInternal;
use App\Models\MaintenanceAlat;
use App\Models\PeminjamanInternal;
use App\Models\Peralatan;
use App\Models\UnitPeralatan;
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
            'detailPeminjamans.detailUnits.unitPeralatan',
            'maintenanceAlats.peralatan',
            'maintenanceAlats.unitPeralatan',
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

        // Siapkan daftar unit fisik tersedia per peralatan untuk opsi collapsible "Pilih / ubah ID unit"
        $targetIds = $mode === 'multi'
            ? $cartItems->pluck('peralatan_id')->unique()->filter()->values()->all()
            : $peralatans->pluck('id')->unique()->filter()->values()->all();

        $availableUnitsByAlat = [];
        $hasUnitsByAlat = [];

        if (! empty($targetIds)) {
            $existingUnitPids = UnitPeralatan::whereIn('peralatan_id', $targetIds)
                ->select('peralatan_id')
                ->distinct()
                ->pluck('peralatan_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $groupedUnits = UnitPeralatan::whereIn('peralatan_id', $targetIds)
                ->where('status', 'tersedia')
                ->orderBy('kode_unit')
                ->get()
                ->groupBy('peralatan_id');

            foreach ($targetIds as $pid) {
                $pid = (int) $pid;
                $hasUnitsByAlat[$pid] = in_array($pid, $existingUnitPids, true);
                $availableUnitsByAlat[$pid] = $groupedUnits->get($pid, collect())
                    ->map(fn (UnitPeralatan $u) => [
                        'id' => (int) $u->id,
                        'kode_unit' => (string) $u->kode_unit,
                    ])
                    ->values()
                    ->all();
            }
        }

        $instrukturs = Instruktur::aktif()->orderBy('nama')->get();

        return view('admin.peminjaman.create', array_merge(compact(
            'mode',
            'cartItems',
            'peralatans',
            'selectedPeralatanId',
            'selectedJumlah',
            'instrukturs',
            'availableUnitsByAlat',
            'hasUnitsByAlat',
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
            $rules['items.*.unit_ids'] = ['nullable', 'array'];
            $rules['items.*.unit_ids.*'] = ['integer'];
        } else {
            $rules['peralatan_id'] = ['required', 'integer', 'exists:peralatans,id'];
            $rules['jumlah'] = ['required', 'integer', 'min:1'];
            $rules['unit_ids'] = ['nullable', 'array'];
            $rules['unit_ids.*'] = ['integer'];
        }

        $validated = $request->validate($rules, $messages);

        $keperluanRaw = trim($validated['keperluan_peminjaman']);
        $namaKegiatan = Str::limit($keperluanRaw, 150, '');
        $keterangan = mb_strlen($keperluanRaw) > 150 ? $keperluanRaw : null;

        $peminjaman = DB::transaction(function () use ($mode, $validated, $namaKegiatan, $keterangan) {
            $requestedQtyByPeralatan = [];
            $manualUnitsByPeralatan = [];
            $selectedCartIds = [];

            if ($mode === 'multi') {
                foreach ($validated['items'] as $row) {
                    $pid = (int) $row['peralatan_id'];
                    $qty = (int) $row['jumlah'];
                    $selectedCartIds[] = (int) $row['keranjang_id'];
                    $requestedQtyByPeralatan[$pid] = ($requestedQtyByPeralatan[$pid] ?? 0) + $qty;

                    $rawUnitIds = array_values(array_filter(array_map('intval', (array) ($row['unit_ids'] ?? [])), fn ($id) => $id > 0));
                    if (! empty($rawUnitIds)) {
                        $manualUnitsByPeralatan[$pid] = array_values(array_unique(array_merge(
                            $manualUnitsByPeralatan[$pid] ?? [],
                            $rawUnitIds
                        )));
                    }
                }
            } else {
                $pid = (int) $validated['peralatan_id'];
                $requestedQtyByPeralatan[$pid] = (int) $validated['jumlah'];

                $rawUnitIds = array_values(array_filter(array_map('intval', (array) ($validated['unit_ids'] ?? [])), fn ($id) => $id > 0));
                if (! empty($rawUnitIds)) {
                    $manualUnitsByPeralatan[$pid] = array_values(array_unique($rawUnitIds));
                }
            }

            // Urutkan ID sebelum lockForUpdate untuk mencegah deadlock
            $sortedIds = array_keys($requestedQtyByPeralatan);
            sort($sortedIds);

            $peralatans = Peralatan::whereIn('id', $sortedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $existingUnitPids = UnitPeralatan::whereIn('peralatan_id', $sortedIds)
                ->select('peralatan_id')
                ->distinct()
                ->pluck('peralatan_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $errors = [];
            $chosenUnitsByPeralatan = [];

            foreach ($sortedIds as $pid) {
                $qty = $requestedQtyByPeralatan[$pid];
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

                $hasUnits = in_array($pid, $existingUnitPids, true);

                if ($hasUnits) {
                    $manualIds = $manualUnitsByPeralatan[$pid] ?? [];

                    if (! empty($manualIds)) {
                        if (count($manualIds) !== $qty) {
                            $errors['units_'.$pid] = "Jumlah ID unit dipilih manual untuk {$alat->nama_alat} harus tepat {$qty} unit (dipilih ".count($manualIds).' unit). Kosongkan pilihan bila ingin dipilih otomatis.';

                            continue;
                        }

                        sort($manualIds);
                        $lockedUnits = UnitPeralatan::whereIn('id', $manualIds)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        if ($lockedUnits->count() !== $qty) {
                            $errors['units_'.$pid] = "Sebagian ID unit untuk {$alat->nama_alat} tidak ditemukan.";

                            continue;
                        }

                        $invalidUnit = $lockedUnits->first(fn (UnitPeralatan $u) => (int) $u->peralatan_id !== $pid || $u->status !== 'tersedia');
                        if ($invalidUnit) {
                            $errors['units_'.$pid] = "Unit {$invalidUnit->kode_unit} ({$alat->nama_alat}) tidak tersedia atau bukan milik peralatan ini.";

                            continue;
                        }

                        $chosenUnitsByPeralatan[$pid] = $lockedUnits;
                    } else {
                        // Otomatis ambil N unit pertama yang berstatus 'tersedia' (terurut kode_unit)
                        $autoUnits = UnitPeralatan::where('peralatan_id', $pid)
                            ->where('status', 'tersedia')
                            ->orderBy('kode_unit')
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->limit($qty)
                            ->get();

                        if ($autoUnits->count() < $qty) {
                            $errors['stok_'.$pid] = "Stok {$alat->nama_alat} tidak mencukupi (tersedia {$autoUnits->count()} unit, diminta {$qty} unit).";

                            continue;
                        }

                        $chosenUnitsByPeralatan[$pid] = $autoUnits;
                    }
                } elseif ($qty < 1 || $qty > $alat->stok_tersedia) {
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

                $detail = DetailPeminjaman::create([
                    'peminjaman_internal_id' => $peminjaman->id,
                    'peralatan_id' => $pid,
                    'jumlah' => $qty,
                    'jumlah_dikembalikan' => 0,
                ]);

                if (isset($chosenUnitsByPeralatan[$pid])) {
                    foreach ($chosenUnitsByPeralatan[$pid] as $unit) {
                        $unit->update(['status' => 'dipinjam']);
                        DetailPeminjamanUnit::create([
                            'detail_peminjaman_id' => $detail->id,
                            'unit_peralatan_id' => $unit->id,
                            'status_kembali' => 'belum',
                            'tanggal_kembali' => null,
                            'kondisi_kembali' => null,
                            'catatan_kembali' => null,
                        ]);
                    }
                    $alat->syncStokFromUnits();
                } else {
                    $alat->decrement('stok_tersedia', $qty);
                }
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
        $rawUnitReturns = $request->input('unit_returns', []);
        $selectedUnitReturns = [];

        if (is_array($rawUnitReturns)) {
            foreach ($rawUnitReturns as $detailUnitId => $row) {
                if (is_array($row) && ! empty($row['selected'])) {
                    $selectedUnitReturns[(int) $detailUnitId] = $row;
                }
            }
        }

        $rawItems = $request->input('items', []);
        $selectedItems = [];

        if (is_array($rawItems)) {
            foreach ($rawItems as $detailId => $row) {
                if (is_array($row) && ! empty($row['selected'])) {
                    $selectedItems[(int) $detailId] = $row;
                }
            }
        }

        if (empty($selectedUnitReturns) && empty($selectedItems)) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Pilih minimal satu alat yang akan dikembalikan.']);
        }

        $validated = $request->validate([
            'tanggal_kembali_aktual' => ['required', 'date'],
            'catatan_umum' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal_kembali_aktual.required' => 'Tanggal kembali wajib diisi.',
            'tanggal_kembali_aktual.date' => 'Format tanggal kembali tidak valid.',
            'catatan_umum.max' => 'Catatan umum maksimal 500 karakter.',
        ]);

        // Validasi per unit fisik terpilih
        $itemErrors = [];
        $parsedUnitReturns = [];

        foreach ($selectedUnitReturns as $duId => $row) {
            if ($duId <= 0) {
                $itemErrors['items'] = 'Data unit fisik yang dipilih tidak valid.';

                continue;
            }

            $kondisi = (string) ($row['kondisi_kembali'] ?? 'baik');
            $catatanItem = trim((string) ($row['catatan_kembali'] ?? ''));

            if (! in_array($kondisi, ['baik', 'rusak', 'hilang'], true)) {
                $itemErrors["unit_returns.{$duId}.kondisi_kembali"] = 'Kondisi kembali unit tidak valid.';
            }

            if (mb_strlen($catatanItem) > 255) {
                $itemErrors["unit_returns.{$duId}.catatan_kembali"] = 'Catatan unit maksimal 255 karakter.';
            }

            $parsedUnitReturns[$duId] = [
                'kondisi_kembali' => $kondisi,
                'catatan_kembali' => $catatanItem,
            ];
        }

        // Validasi per baris item legacy (tanpa detail_peminjaman_units)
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

        $result = DB::transaction(function () use ($peminjamanInternal, $validated, $parsedUnitReturns, $parsedItems, $catatanUmum) {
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

            $totalUnitDiproses = 0;
            $touchedDetailIds = [];
            $kodeMaintenances = [];

            // --- Bagian 1: Pengembalian per ID unit fisik (4D) ---
            if (! empty($parsedUnitReturns)) {
                $sortedDuIds = array_keys($parsedUnitReturns);
                sort($sortedDuIds);

                $detailUnits = DetailPeminjamanUnit::whereIn('id', $sortedDuIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $duDetailIds = $detailUnits->pluck('detail_peminjaman_id')->unique()->sort()->values()->all();
                $duDetails = DetailPeminjaman::whereIn('id', $duDetailIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $unitIds = $detailUnits->pluck('unit_peralatan_id')->unique()->sort()->values()->all();
                $lockedUnits = UnitPeralatan::withTrashed()
                    ->whereIn('id', $unitIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $pidList = $duDetails->pluck('peralatan_id')->unique()->sort()->values()->all();
                $lockedPeralatans = Peralatan::withTrashed()
                    ->whereIn('id', $pidList)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Validasi kepemilikan & belum dikembalikan
                foreach ($sortedDuIds as $duId) {
                    $du = $detailUnits->get($duId);
                    $parentDetail = $du ? $duDetails->get($du->detail_peminjaman_id) : null;

                    if (! $du || ! $parentDetail || (int) $parentDetail->peminjaman_internal_id !== (int) $peminjaman->id) {
                        throw ValidationException::withMessages([
                            'items' => 'Terdapat unit fisik yang bukan bagian dari transaksi ini.',
                        ]);
                    }

                    if ($du->status_kembali === 'dikembalikan') {
                        throw ValidationException::withMessages([
                            'items' => 'Sebagian unit yang dipilih sudah dikembalikan sebelumnya.',
                        ]);
                    }
                }

                $countByDetail = [];
                $noteByDetail = [];
                $hasRusakByDetail = [];
                $touchedUnitPeralatanIds = [];

                foreach ($sortedDuIds as $duId) {
                    $du = $detailUnits->get($duId);
                    $parentDetail = $duDetails->get($du->detail_peminjaman_id);
                    $unit = $lockedUnits->get($du->unit_peralatan_id);
                    $row = $parsedUnitReturns[$duId];

                    $kondisi = $row['kondisi_kembali'];
                    $catatanGabung = $row['catatan_kembali'] !== ''
                        ? ($catatanUmum !== '' ? $row['catatan_kembali'].' | '.$catatanUmum : $row['catatan_kembali'])
                        : $catatanUmum;

                    $du->update([
                        'status_kembali' => 'dikembalikan',
                        'tanggal_kembali' => $tglKembali->toDateString(),
                        'kondisi_kembali' => $kondisi,
                        'catatan_kembali' => $catatanGabung !== '' ? $catatanGabung : null,
                    ]);

                    if ($unit) {
                        if ($kondisi === 'rusak') {
                            $unit->update(['status' => 'rusak', 'kondisi' => 'rusak']);
                            $kodeMaintenance = $this->generateKodeMaintenance();
                            $kodeMaintenances[] = $kodeMaintenance;

                            MaintenanceAlat::create([
                                'kode_maintenance' => $kodeMaintenance,
                                'peralatan_id' => $parentDetail->peralatan_id,
                                'unit_peralatan_id' => $unit->id,
                                'user_id' => Auth::id(),
                                'peminjaman_internal_id' => $peminjaman->id,
                                'jumlah' => 1,
                                'tanggal_mulai' => $tglKembali->toDateString(),
                                'tanggal_selesai' => null,
                                'deskripsi_kerusakan' => $catatanGabung !== '' ? $catatanGabung : "Dilaporkan rusak saat pengembalian internal unit {$unit->kode_unit}.",
                                'biaya_perawatan' => 0,
                                'status_kondisi' => 'rusak',
                            ]);
                            $hasRusakByDetail[$parentDetail->id] = true;
                        } elseif ($kondisi === 'hilang') {
                            $unit->update(['status' => 'hilang', 'kondisi' => 'hilang']);
                            $hasRusakByDetail[$parentDetail->id] = true;
                        } else {
                            $unit->update(['status' => 'tersedia', 'kondisi' => 'baik']);
                        }

                        $noteByDetail[$parentDetail->id][] = $unit->kode_unit.': '.ucfirst($kondisi).($catatanGabung !== '' ? " ({$catatanGabung})" : '');
                    }

                    $countByDetail[$parentDetail->id] = ($countByDetail[$parentDetail->id] ?? 0) + 1;
                    $touchedUnitPeralatanIds[(int) $parentDetail->peralatan_id] = true;
                    $touchedDetailIds[$parentDetail->id] = true;
                    $totalUnitDiproses++;
                }

                foreach ($countByDetail as $detailId => $cnt) {
                    $parentDetail = $duDetails->get($detailId);
                    $entryCatatan = "[{$tglKembali->format('d-m-Y')} | {$cnt} unit] ".implode(', ', $noteByDetail[$detailId] ?? []);
                    $catatanAkhir = trim(($parentDetail->catatan_kondisi ? $parentDetail->catatan_kondisi."\n" : '').$entryCatatan);

                    $parentDetail->update([
                        'jumlah_dikembalikan' => min((int) $parentDetail->jumlah, (int) $parentDetail->jumlah_dikembalikan + $cnt),
                        'tanggal_kembali' => $tglKembali->toDateString(),
                        'kondisi_kembali' => ! empty($hasRusakByDetail[$detailId]) ? 'rusak' : 'baik',
                        'catatan_kondisi' => $catatanAkhir,
                    ]);
                }

                foreach (array_keys($touchedUnitPeralatanIds) as $pid) {
                    $lockedPeralatans->get($pid)?->syncStokFromUnits();
                }
            }

            // --- Bagian 2: Fallback pengembalian legacy (baris tanpa detail_peminjaman_units) ---
            if (! empty($parsedItems)) {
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

                $peralatanIds = array_values(array_unique($peralatanIds));
                sort($peralatanIds);

                $peralatans = Peralatan::withTrashed()
                    ->whereIn('id', $peralatanIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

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

                    $touchedDetailIds[$detailId] = true;
                    $totalUnitDiproses += $qtyKembali;
                }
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
                'jumlah_baris' => count($touchedDetailIds),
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
