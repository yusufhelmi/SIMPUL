<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceAlat;
use App\Models\Peralatan;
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

        $maintenances = MaintenanceAlat::with(['peralatan.kategori', 'user', 'peminjamanInternal'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('kode_maintenance', 'like', "%{$search}%")
                        ->orWhere('deskripsi_kerusakan', 'like', "%{$search}%")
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

        $peralatans = Peralatan::with('kategori')
            ->where('stok_tersedia', '>', 0)
            ->orderBy('nama_alat')
            ->get();

        // Tentukan baris awal untuk panel Ubah Status Perawatan (?edit=ID atau old('edit_id'))
        $selectedMaintenance = null;
        $editId = old('edit_id', $request->query('edit'));
        if ($editId) {
            $selectedMaintenance = MaintenanceAlat::with('peralatan')->find((int) $editId);
        }

        $context = $this->resolveContext();

        return view('admin.maintenance.index', [
            'maintenances' => $maintenances,
            'peralatans' => $peralatans,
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
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal_mulai' => ['required', 'date'],
            'status_kondisi' => ['required', 'in:rusak,sedang_diperbaiki'],
            'biaya_perawatan' => ['nullable', 'integer', 'min:0'],
            'deskripsi_kerusakan' => ['required', 'string'],
        ], [
            'peralatan_id.required' => 'Pilih peralatan terlebih dahulu.',
            'peralatan_id.exists' => 'Peralatan tidak ditemukan.',
            'jumlah.required' => 'Jumlah unit wajib diisi.',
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

            $qty = (int) $validated['jumlah'];

            if ($qty > $peralatan->stok_tersedia) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$peralatan->nama_alat} tidak mencukupi (tersedia {$peralatan->stok_tersedia} unit, diminta {$qty} unit).",
                ]);
            }

            $maintenance = MaintenanceAlat::create([
                'kode_maintenance' => $this->generateKodeMaintenance(),
                'peralatan_id' => $peralatan->id,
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
            'deskripsi_kerusakan' => ['required', 'string'],
            'biaya_perawatan' => ['nullable', 'integer', 'min:0'],
            'tanggal_selesai' => ['nullable', 'date'],
        ], [
            'status_kondisi.required' => 'Status maintenance wajib dipilih.',
            'status_kondisi.in' => 'Status maintenance tidak valid.',
            'deskripsi_kerusakan.required' => 'Catatan perawatan wajib diisi.',
            'biaya_perawatan.integer' => 'Biaya perawatan harus berupa angka bulat.',
            'biaya_perawatan.min' => 'Biaya perawatan tidak boleh negatif.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
        ]);

        $stockInfo = DB::transaction(function () use ($validated, $maintenanceAlat) {
            $maintenance = MaintenanceAlat::where('id', $maintenanceAlat->id)
                ->lockForUpdate()
                ->firstOrFail();

            $peralatan = Peralatan::where('id', $maintenance->peralatan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $maintenance->status_kondisi;
            $newStatus = $validated['status_kondisi'];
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

            if ($wasActive && $newStatus === 'selesai_diperbaiki') {
                // Aktif -> Selesai: tambah stok kembali
                $peralatan->increment('stok_tersedia', $qty);
                $tglSelesaiFinal = $tglSelesaiFinal ?? now()->toDateString();
                $stockChange = 'increment';
            } elseif ($oldStatus === 'selesai_diperbaiki' && $willBeActive) {
                // Selesai -> Buka ulang: kurangi stok jika mencukupi
                if ($peralatan->stok_tersedia < $qty) {
                    throw ValidationException::withMessages([
                        'status_kondisi' => "Tidak dapat membuka ulang maintenance karena stok {$peralatan->nama_alat} tidak mencukupi (tersedia {$peralatan->stok_tersedia} unit, dibutuhkan {$qty} unit).",
                    ]);
                }
                $peralatan->decrement('stok_tersedia', $qty);
                $tglSelesaiFinal = null;
                $stockChange = 'decrement';
            }

            $maintenance->update([
                'status_kondisi' => $newStatus,
                'deskripsi_kerusakan' => trim($validated['deskripsi_kerusakan']),
                'biaya_perawatan' => (int) ($validated['biaya_perawatan'] ?? 0),
                'tanggal_selesai' => $tglSelesaiFinal,
            ]);

            return [
                'kode' => $maintenance->kode_maintenance,
                'qty' => $qty,
                'change' => $stockChange,
            ];
        });

        $message = "Data maintenance {$stockInfo['kode']} berhasil diperbarui.";
        if ($stockInfo['change'] === 'increment') {
            $message .= " Stok katalog publik otomatis bertambah {$stockInfo['qty']} unit.";
        } elseif ($stockInfo['change'] === 'decrement') {
            $message .= " Perawatan dibuka ulang dan stok berkurang {$stockInfo['qty']} unit.";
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

            $peralatan = Peralatan::where('id', $maintenance->peralatan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $kode = $maintenance->kode_maintenance;
            $qty = (int) $maintenance->jumlah;
            $restored = false;

            if (in_array($maintenance->status_kondisi, ['rusak', 'sedang_diperbaiki'], true)) {
                $peralatan->increment('stok_tersedia', $qty);
                $restored = true;
            }

            $maintenance->delete();

            return [
                'kode' => $kode,
                'qty' => $qty,
                'restored' => $restored,
            ];
        });

        $message = "Data maintenance {$info['kode']} berhasil dihapus.";
        if ($info['restored']) {
            $message .= " Stok katalog publik telah dikembalikan sebanyak {$info['qty']} unit.";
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
