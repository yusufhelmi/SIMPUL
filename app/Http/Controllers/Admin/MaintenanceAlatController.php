<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceAlat;
use App\Models\Peralatan;
use App\Models\UnitPeralatan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaintenanceAlatController extends Controller
{
    /**
     * Tampilkan halaman Kelola Data Maintenance Alat.
     */
    public function index(Request $request): View
    {
        $validStatuses = ['rusak', 'sedang_diperbaiki', 'selesai_diperbaiki'];
        $totalSemua = MaintenanceAlat::count();

        $maintenances = MaintenanceAlat::with(['peralatan.kategori', 'unitPeralatan', 'user', 'peminjamanInternal'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('kode_maintenance', 'like', "%{$search}%")
                        ->orWhere('deskripsi_kerusakan', 'like', "%{$search}%")
                        ->orWhereHas('unitPeralatan', function ($uq) use ($search) {
                            $uq->where('kode_unit', 'like', "%{$search}%");
                        })
                        ->orWhereHas('peralatan', function ($pq) use ($search) {
                            $pq->where('nama_alat', 'like', "%{$search}%")
                                ->orWhere('kode_alat', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $request->filled('status') && in_array($request->input('status'), $validStatuses, true),
                function ($query) use ($request) {
                    $query->where('status_kondisi', $request->input('status'));
                }
            )
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Daftar alat yang memiliki unit 'rusak' atau 'tersedia' (atau stok legacy > 0 tanpa unit)
        $allPeralatans = Peralatan::with('kategori')
            ->withCount('units')
            ->orderBy('nama_alat')
            ->get();

        $selectableUnits = UnitPeralatan::whereIn('status', ['rusak', 'tersedia'])
            ->orderByRaw("CASE WHEN status = 'rusak' THEN 0 ELSE 1 END")
            ->orderBy('kode_unit')
            ->get()
            ->groupBy('peralatan_id');

        $unitsByPeralatan = [];
        $peralatans = collect();

        foreach ($allPeralatans as $alat) {
            $hasUnits = (int) $alat->units_count > 0;
            $unitList = $selectableUnits->get($alat->id, collect());

            if ($hasUnits) {
                if ($unitList->isEmpty()) {
                    continue;
                }
                $unitsByPeralatan[$alat->id] = $unitList->map(function (UnitPeralatan $u) {
                    return [
                        'id' => (int) $u->id,
                        'kode_unit' => (string) $u->kode_unit,
                        'status' => (string) $u->status,
                        'kondisi' => (string) $u->kondisi,
                    ];
                })->values()->all();
                $alat->setAttribute('has_units', true);
                $alat->setAttribute('selectable_unit_count', $unitList->count());
                $peralatans->push($alat);
            } elseif ($alat->stok_tersedia > 0) {
                $alat->setAttribute('has_units', false);
                $alat->setAttribute('selectable_unit_count', (int) $alat->stok_tersedia);
                $peralatans->push($alat);
            }
        }

        // Tentukan baris awal untuk panel Ubah Status Perawatan (?edit=ID atau old('edit_id'))
        $selectedMaintenance = null;
        $editId = old('edit_id', $request->query('edit'));
        if ($editId) {
            $selectedMaintenance = MaintenanceAlat::with(['peralatan', 'unitPeralatan'])->find((int) $editId);
        }

        $context = $this->resolveContext();

        return view('admin.maintenance.index', [
            'maintenances' => $maintenances,
            'peralatans' => $peralatans,
            'unitsByPeralatan' => $unitsByPeralatan,
            'totalSemua' => $totalSemua,
            'selectedMaintenance' => $selectedMaintenance,
            'layout' => $context['layout'],
            'routePrefix' => $context['routePrefix'],
        ]);
    }

    /**
     * Tambah data alat rusak manual dan kurangi stok katalog publik secara atomik.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'peralatan_id' => ['required', 'integer', 'exists:peralatans,id'],
            'unit_peralatan_id' => ['nullable', 'integer', 'exists:unit_peralatans,id'],
            'jumlah' => ['nullable', 'integer', 'min:1'],
            'tanggal_mulai' => ['required', 'date'],
            'status_kondisi' => ['required', 'in:rusak,sedang_diperbaiki'],
            'biaya_perawatan' => ['nullable', 'integer', 'min:0'],
            'deskripsi_kerusakan' => ['required', 'string'],
        ], [
            'peralatan_id.required' => 'Pilih peralatan terlebih dahulu.',
            'peralatan_id.exists' => 'Peralatan tidak ditemukan.',
            'unit_peralatan_id.exists' => 'ID unit fisik tidak ditemukan.',
            'jumlah.integer' => 'Jumlah unit harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah unit minimal 1.',
            'tanggal_mulai.required' => 'Tanggal mulai perawatan wajib diisi.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'status_kondisi.required' => 'Pilih status awal perawatan.',
            'status_kondisi.in' => 'Status awal hanya boleh Rusak atau Sedang Diperbaiki.',
            'biaya_perawatan.integer' => 'Biaya perawatan harus berupa angka bulat.',
            'biaya_perawatan.min' => 'Biaya perawatan tidak boleh negatif.',
            'deskripsi_kerusakan.required' => 'Deskripsi kerusakan wajib diisi.',
        ]);

        $maintenance = DB::transaction(function () use ($validated) {
            $peralatan = Peralatan::where('id', $validated['peralatan_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $hasUnits = UnitPeralatan::where('peralatan_id', $peralatan->id)->exists();

            if ($hasUnits) {
                $unitId = (int) ($validated['unit_peralatan_id'] ?? 0);
                if ($unitId <= 0) {
                    throw ValidationException::withMessages([
                        'unit_peralatan_id' => 'Pilih ID unit spesifik yang akan masuk maintenance.',
                    ]);
                }

                $unit = UnitPeralatan::where('id', $unitId)
                    ->where('peralatan_id', $peralatan->id)
                    ->lockForUpdate()
                    ->first();

                if (! $unit) {
                    throw ValidationException::withMessages([
                        'unit_peralatan_id' => 'ID unit tidak sesuai dengan jenis peralatan yang dipilih.',
                    ]);
                }

                if (! in_array($unit->status, ['rusak', 'tersedia'], true)) {
                    throw ValidationException::withMessages([
                        'unit_peralatan_id' => "Unit {$unit->kode_unit} tidak dapat masuk maintenance karena sedang berstatus {$unit->status}.",
                    ]);
                }

                $maintenance = MaintenanceAlat::create([
                    'kode_maintenance' => $this->generateKodeMaintenance(),
                    'peralatan_id' => $peralatan->id,
                    'unit_peralatan_id' => $unit->id,
                    'user_id' => Auth::id(),
                    'peminjaman_internal_id' => null,
                    'jumlah' => 1,
                    'tanggal_mulai' => $validated['tanggal_mulai'],
                    'tanggal_selesai' => null,
                    'deskripsi_kerusakan' => trim($validated['deskripsi_kerusakan']),
                    'biaya_perawatan' => (int) ($validated['biaya_perawatan'] ?? 0),
                    'status_kondisi' => $validated['status_kondisi'],
                ]);

                $unit->update([
                    'status' => 'maintenance',
                    'kondisi' => $validated['status_kondisi'] === 'rusak' ? 'rusak' : 'perlu_perawatan',
                ]);

                $peralatan->syncStokFromUnits();

                return $maintenance;
            }

            // Fallback peralatan lama tanpa unit fisik
            $qty = (int) ($validated['jumlah'] ?? 1);
            if ($qty < 1) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah unit minimal 1.',
                ]);
            }

            if ($qty > $peralatan->stok_tersedia) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$peralatan->nama_alat} tidak mencukupi (tersedia {$peralatan->stok_tersedia} unit, diminta {$qty} unit).",
                ]);
            }

            $maintenance = MaintenanceAlat::create([
                'kode_maintenance' => $this->generateKodeMaintenance(),
                'peralatan_id' => $peralatan->id,
                'unit_peralatan_id' => null,
                'user_id' => Auth::id(),
                'peminjaman_internal_id' => null,
                'jumlah' => $qty,
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => null,
                'deskripsi_kerusakan' => trim($validated['deskripsi_kerusakan']),
                'biaya_perawatan' => (int) ($validated['biaya_perawatan'] ?? 0),
                'status_kondisi' => $validated['status_kondisi'],
            ]);

            $peralatan->decrement('stok_tersedia', $qty);

            return $maintenance;
        });

        return redirect()
            ->route($this->resolveContext()['routePrefix'].'.index')
            ->with('success', "Data maintenance {$maintenance->kode_maintenance} berhasil ditambahkan dan stok katalog publik telah dikurangi.");
    }

    /**
     * Perbarui status/catatan/biaya/tanggal selesai perawatan & sinkronkan stok atomik.
     */
    public function update(Request $request, MaintenanceAlat $maintenanceAlat): RedirectResponse
    {
        $validated = $request->validate([
            'status_kondisi' => ['required', 'in:rusak,sedang_diperbaiki,selesai_diperbaiki'],
            'hasil_akhir' => ['nullable', 'in:baik,rusak_permanen'],
            'deskripsi_kerusakan' => ['required', 'string'],
            'biaya_perawatan' => ['nullable', 'integer', 'min:0'],
            'tanggal_selesai' => ['nullable', 'date'],
        ], [
            'status_kondisi.required' => 'Status maintenance wajib dipilih.',
            'status_kondisi.in' => 'Status maintenance tidak valid.',
            'hasil_akhir.in' => 'Pilihan hasil akhir unit tidak valid.',
            'deskripsi_kerusakan.required' => 'Catatan perawatan wajib diisi.',
            'biaya_perawatan.integer' => 'Biaya perawatan harus berupa angka bulat.',
            'biaya_perawatan.min' => 'Biaya perawatan tidak boleh negatif.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
        ]);

        $stockInfo = DB::transaction(function () use ($validated, $maintenanceAlat) {
            $maintenance = MaintenanceAlat::where('id', $maintenanceAlat->id)
                ->lockForUpdate()
                ->firstOrFail();

            $peralatan = Peralatan::withTrashed()
                ->where('id', $maintenance->peralatan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $maintenance->status_kondisi;
            $newStatus = $validated['status_kondisi'];
            $hasilAkhir = (string) ($validated['hasil_akhir'] ?? 'baik');
            $qty = (int) $maintenance->jumlah;
            $tglMulai = Carbon::parse($maintenance->tanggal_mulai)->startOfDay();
            $tglSelesaiInput = ! empty($validated['tanggal_selesai'])
                ? Carbon::parse($validated['tanggal_selesai'])->startOfDay()
                : null;

            if ($tglSelesaiInput && $tglSelesaiInput->lt($tglMulai)) {
                throw ValidationException::withMessages([
                    'tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai ('.$tglMulai->format('d-m-Y').').',
                ]);
            }

            $stockChange = 'none';
            $tglSelesaiFinal = $tglSelesaiInput?->toDateString();

            $wasActive = in_array($oldStatus, ['rusak', 'sedang_diperbaiki'], true);
            $willBeActive = in_array($newStatus, ['rusak', 'sedang_diperbaiki'], true);

            $unit = $maintenance->unit_peralatan_id
                ? UnitPeralatan::withTrashed()->where('id', $maintenance->unit_peralatan_id)->lockForUpdate()->first()
                : null;

            if ($unit) {
                if ($wasActive && $newStatus === 'selesai_diperbaiki') {
                    if ($hasilAkhir === 'rusak_permanen') {
                        $unit->update(['status' => 'rusak', 'kondisi' => 'rusak']);
                        $stockChange = 'rusak_permanen';
                    } else {
                        $unit->update(['status' => 'tersedia', 'kondisi' => 'baik']);
                        $stockChange = 'increment';
                    }
                    $peralatan->syncStokFromUnits();
                    $tglSelesaiFinal = $tglSelesaiFinal ?? now()->toDateString();
                } elseif ($oldStatus === 'selesai_diperbaiki' && $willBeActive) {
                    if (! in_array($unit->status, ['tersedia', 'rusak'], true)) {
                        throw ValidationException::withMessages([
                            'status_kondisi' => "Tidak dapat membuka ulang maintenance karena unit {$unit->kode_unit} sedang berstatus {$unit->status}.",
                        ]);
                    }
                    $unit->update([
                        'status' => 'maintenance',
                        'kondisi' => $newStatus === 'rusak' ? 'rusak' : 'perlu_perawatan',
                    ]);
                    $peralatan->syncStokFromUnits();
                    $tglSelesaiFinal = null;
                    $stockChange = 'decrement';
                } elseif ($willBeActive) {
                    $unit->update([
                        'status' => 'maintenance',
                        'kondisi' => $newStatus === 'rusak' ? 'rusak' : 'perlu_perawatan',
                    ]);
                    $peralatan->syncStokFromUnits();
                }
            } else {
                // Fallback riwayat maintenance lama tanpa unit_peralatan_id
                if ($wasActive && $newStatus === 'selesai_diperbaiki') {
                    $peralatan->increment('stok_tersedia', $qty);
                    $tglSelesaiFinal = $tglSelesaiFinal ?? now()->toDateString();
                    $stockChange = 'increment';
                } elseif ($oldStatus === 'selesai_diperbaiki' && $willBeActive) {
                    if ($peralatan->stok_tersedia < $qty) {
                        throw ValidationException::withMessages([
                            'status_kondisi' => "Tidak dapat membuka ulang maintenance karena stok {$peralatan->nama_alat} tidak mencukupi (tersedia {$peralatan->stok_tersedia} unit, dibutuhkan {$qty} unit).",
                        ]);
                    }
                    $peralatan->decrement('stok_tersedia', $qty);
                    $tglSelesaiFinal = null;
                    $stockChange = 'decrement';
                }
            }

            $maintenance->update([
                'status_kondisi' => $newStatus,
                'deskripsi_kerusakan' => trim($validated['deskripsi_kerusakan']),
                'biaya_perawatan' => (int) ($validated['biaya_perawatan'] ?? 0),
                'tanggal_selesai' => $tglSelesaiFinal,
            ]);

            return [
                'kode' => $maintenance->kode_maintenance,
                'kode_unit' => $unit?->kode_unit,
                'qty' => $qty,
                'change' => $stockChange,
            ];
        });

        $message = "Data maintenance {$stockInfo['kode']} berhasil diperbarui.";
        if ($stockInfo['change'] === 'increment') {
            $message .= $stockInfo['kode_unit']
                ? " Unit {$stockInfo['kode_unit']} kembali tersedia dan stok tersinkron."
                : " Stok katalog publik otomatis bertambah {$stockInfo['qty']} unit.";
        } elseif ($stockInfo['change'] === 'rusak_permanen') {
            $message .= " Unit {$stockInfo['kode_unit']} ditandai rusak permanen.";
        } elseif ($stockInfo['change'] === 'decrement') {
            $message .= $stockInfo['kode_unit']
                ? " Perawatan unit {$stockInfo['kode_unit']} dibuka ulang."
                : " Perawatan dibuka ulang dan stok berkurang {$stockInfo['qty']} unit.";
        }

        return redirect()
            ->route($this->resolveContext()['routePrefix'].'.index')
            ->with('success', $message);
    }

    /**
     * Hapus data maintenance; kembalikan stok jika status masih aktif (rusak/sedang diperbaiki).
     */
    public function destroy(MaintenanceAlat $maintenanceAlat): RedirectResponse
    {
        $info = DB::transaction(function () use ($maintenanceAlat) {
            $maintenance = MaintenanceAlat::where('id', $maintenanceAlat->id)
                ->lockForUpdate()
                ->firstOrFail();

            $peralatan = Peralatan::withTrashed()
                ->where('id', $maintenance->peralatan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $kode = $maintenance->kode_maintenance;
            $qty = (int) $maintenance->jumlah;
            $restored = false;
            $kodeUnit = null;

            if (in_array($maintenance->status_kondisi, ['rusak', 'sedang_diperbaiki'], true)) {
                if ($maintenance->unit_peralatan_id) {
                    $unit = UnitPeralatan::withTrashed()
                        ->where('id', $maintenance->unit_peralatan_id)
                        ->lockForUpdate()
                        ->first();
                    if ($unit && $unit->status === 'maintenance') {
                        $unit->update(['status' => 'tersedia', 'kondisi' => 'baik']);
                        $peralatan->syncStokFromUnits();
                        $kodeUnit = $unit->kode_unit;
                        $restored = true;
                    }
                } else {
                    $peralatan->increment('stok_tersedia', $qty);
                    $restored = true;
                }
            }

            $maintenance->delete();

            return [
                'kode' => $kode,
                'kode_unit' => $kodeUnit,
                'qty' => $qty,
                'restored' => $restored,
            ];
        });

        $message = "Data maintenance {$info['kode']} berhasil dihapus.";
        if ($info['restored']) {
            $message .= $info['kode_unit']
                ? " Unit {$info['kode_unit']} telah dikembalikan ke status tersedia."
                : " Stok katalog publik telah dikembalikan sebanyak {$info['qty']} unit.";
        }

        return redirect()
            ->route($this->resolveContext()['routePrefix'].'.index')
            ->with('success', $message);
    }

    /**
     * Tentukan layout dan prefix route berdasarkan panel pengakses (Admin vs Super Admin).
     *
     * @return array{layout: string, routePrefix: string}
     */
    private function resolveContext(): array
    {
        if (request()->routeIs('super_admin.*')) {
            return [
                'layout' => 'layouts.super_admin',
                'routePrefix' => 'super_admin.maintenance',
            ];
        }

        return [
            'layout' => 'layouts.admin',
            'routePrefix' => 'admin.maintenance',
        ];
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
