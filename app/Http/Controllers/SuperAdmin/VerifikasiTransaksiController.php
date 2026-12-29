<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Penyewaan;
use App\Models\Peralatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiTransaksiController extends Controller
{
    /**
     * Menampilkan daftar pengajuan dan transaksi penyewaan publik untuk verifikasi Super Admin.
     */
    public function index(Request $request): View
    {
        $allowedStatuses = [
            'menunggu_verifikasi',
            'disetujui',
            'selesai',
            'ditolak',
            'semua',
        ];

        $status = (string) $request->query('status', 'menunggu_verifikasi');
        if (! in_array($status, $allowedStatuses, true)) {
            $status = 'menunggu_verifikasi';
        }

        $search = trim((string) $request->query('q', ''));

        // Statistik ringkasan & jumlah tab dari keseluruhan data transaksi
        $countMenunggu = Penyewaan::where('status', 'menunggu_verifikasi')->count();
        $countDisetujui = Penyewaan::whereIn('status', ['disetujui', 'berjalan'])->count();
        $countSelesaiTotal = Penyewaan::where('status', 'selesai')->count();
        $countDitolak = Penyewaan::where('status', 'ditolak')->count();
        $countSelesaiBulanIni = Penyewaan::where('status', 'selesai')
            ->whereMonth('updated_at', now()->month)
            ->whereYear('updated_at', now()->year)
            ->count();

        $query = Penyewaan::with(['user', 'detailPenyewaans.peralatan'])
            ->orderByDesc('created_at');

        if ($status !== 'semua') {
            if ($status === 'disetujui') {
                $query->whereIn('status', ['disetujui', 'berjalan']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('kode_transaksi', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%'.$search.'%');
                    });
            });
        }

        $penyewaans = $query->paginate(10)->withQueryString();

        return view('super_admin.verifikasi.index', compact(
            'penyewaans',
            'status',
            'search',
            'countMenunggu',
            'countDisetujui',
            'countSelesaiTotal',
            'countDitolak',
            'countSelesaiBulanIni',
        ));
    }

    /**
     * Menampilkan rincian transaksi penyewaan untuk ditinjau dan diproses.
     */
    public function show(Penyewaan $penyewaan): View
    {
        $penyewaan->load([
            'user',
            'verifikator',
            'detailPenyewaans.peralatan.kategori',
        ]);

        return view('super_admin.verifikasi.show', compact('penyewaan'));
    }

    /**
     * Menyetujui pengajuan penyewaan secara atomik dengan penguncian stok real-time.
     */
    public function approve(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $result = DB::transaction(function () use ($penyewaan) {
            $lockedPenyewaan = Penyewaan::whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'menunggu_verifikasi') {
                return 'already_processed';
            }

            $details = $lockedPenyewaan->detailPenyewaans()->get();
            if ($details->isEmpty()) {
                return 'empty_details';
            }

            // Gabungkan kuantitas jika peralatan yang sama muncul lebih dari sekali
            $qtyByPeralatan = [];
            foreach ($details as $detail) {
                $pid = (int) $detail->peralatan_id;
                $qtyByPeralatan[$pid] = ($qtyByPeralatan[$pid] ?? 0) + (int) $detail->jumlah;
            }

            // Urutkan ID peralatan agar penguncian baris bebas deadlock
            ksort($qtyByPeralatan);
            $sortedIds = array_keys($qtyByPeralatan);

            $peralatans = Peralatan::whereIn('id', $sortedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($sortedIds as $pid) {
                $alat = $peralatans->get($pid);
                $qtyDiminta = $qtyByPeralatan[$pid];

                if (! $alat || $alat->stok_tersedia < $qtyDiminta) {
                    return 'insufficient_stock';
                }
            }

            foreach ($sortedIds as $pid) {
                $peralatans->get($pid)->decrement('stok_tersedia', $qtyByPeralatan[$pid]);
            }

            $lockedPenyewaan->update([
                'status' => 'disetujui',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            return 'approved';
        });

        if ($result === 'already_processed') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Transaksi ini sudah diproses sebelumnya dan tidak dapat disetujui lagi.');
        }

        if ($result === 'empty_details') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Transaksi tidak memiliki detail peralatan untuk disetujui.');
        }

        if ($result === 'insufficient_stock') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Stok Alat Tidak Mencukupi untuk menyetujui pengajuan ini');
        }

        return redirect()
            ->route('super_admin.verifikasi.show', $penyewaan)
            ->with('success', 'Pengajuan penyewaan berhasil disetujui');
    }

    /**
     * Menolak pengajuan penyewaan beserta alasan penolakan tanpa mengubah stok.
     */
    public function reject(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:500'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.string' => 'Alasan penolakan harus berupa teks.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $result = DB::transaction(function () use ($penyewaan, $validated) {
            $lockedPenyewaan = Penyewaan::whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'menunggu_verifikasi') {
                return 'already_processed';
            }

            $lockedPenyewaan->update([
                'status' => 'ditolak',
                'alasan_penolakan' => trim($validated['alasan_penolakan']),
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            return 'rejected';
        });

        if ($result === 'already_processed') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Transaksi ini sudah diproses sebelumnya dan tidak dapat ditolak lagi.');
        }

        return redirect()
            ->route('super_admin.verifikasi.show', $penyewaan)
            ->with('success', 'Pengajuan penyewaan telah ditolak');
    }

    /**
     * Menyelesaikan transaksi penyewaan aktif, mengembalikan stok secara atomik, dan menyimpan denda manual opsional.
     */
    public function complete(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $denda = $this->validateDenda($request);

        $result = DB::transaction(function () use ($penyewaan, $denda) {
            $lockedPenyewaan = Penyewaan::whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedPenyewaan->status, ['disetujui', 'berjalan'], true)) {
                return 'invalid_status';
            }

            $details = $lockedPenyewaan->detailPenyewaans()->get();

            // Gabungkan kuantitas jika peralatan yang sama muncul lebih dari sekali
            $qtyByPeralatan = [];
            foreach ($details as $detail) {
                $pid = (int) $detail->peralatan_id;
                $qtyByPeralatan[$pid] = ($qtyByPeralatan[$pid] ?? 0) + (int) $detail->jumlah;
            }

            // Urutkan ID peralatan agar penguncian baris bebas deadlock
            ksort($qtyByPeralatan);
            $sortedIds = array_keys($qtyByPeralatan);

            if (! empty($sortedIds)) {
                $peralatans = Peralatan::withTrashed()
                    ->whereIn('id', $sortedIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($sortedIds as $pid) {
                    $alat = $peralatans->get($pid);
                    if ($alat) {
                        $alat->increment('stok_tersedia', $qtyByPeralatan[$pid]);
                    }
                }
            }

            $lockedPenyewaan->update([
                'status' => 'selesai',
                'tanggal_kembali_aktual' => now()->toDateString(),
                'denda_keterlambatan' => $denda['denda_keterlambatan'],
                'denda_kerusakan' => $denda['denda_kerusakan'],
                'denda' => $denda['total_denda'],
                'catatan_denda' => $denda['catatan_denda'],
            ]);

            return 'completed';
        });

        if ($result === 'invalid_status') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Transaksi ini tidak dalam status disetujui atau sudah diselesaikan sebelumnya.');
        }

        $message = 'Transaksi penyewaan telah selesai dan stok diperbarui';
        if ($denda['total_denda'] > 0 && $denda['catatan_denda'] === null) {
            $message .= '. Disarankan mengisi catatan denda agar penyewa memahami dasar nominal tersebut.';
        }

        return redirect()
            ->route('super_admin.verifikasi.show', $penyewaan)
            ->with('success', $message);
    }

    /**
     * Atur / ubah denda manual pada transaksi yang sudah berstatus Selesai.
     */
    public function updateDenda(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $denda = $this->validateDenda($request);

        $result = DB::transaction(function () use ($penyewaan, $denda) {
            $lockedPenyewaan = Penyewaan::whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'selesai') {
                return 'invalid_status';
            }

            $lockedPenyewaan->update([
                'denda_keterlambatan' => $denda['denda_keterlambatan'],
                'denda_kerusakan' => $denda['denda_kerusakan'],
                'denda' => $denda['total_denda'],
                'catatan_denda' => $denda['catatan_denda'],
            ]);

            return 'updated';
        });

        if ($result === 'invalid_status') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Denda hanya dapat diatur pada transaksi yang sudah berstatus Selesai.');
        }

        $message = 'Data denda transaksi berhasil diperbarui.';
        if ($denda['total_denda'] > 0 && $denda['catatan_denda'] === null) {
            $message .= ' Disarankan mengisi catatan denda agar penyewa memahami dasar nominal tersebut.';
        }

        return redirect()
            ->route('super_admin.verifikasi.show', $penyewaan)
            ->with('success', $message);
    }

    /**
     * Validasi dan normalisasi input denda manual sewa publik.
     *
     * @return array{denda_keterlambatan: float, denda_kerusakan: float, total_denda: float, catatan_denda: ?string}
     */
    private function validateDenda(Request $request): array
    {
        $validated = $request->validate([
            'denda_keterlambatan' => ['nullable', 'numeric', 'min:0'],
            'denda_kerusakan' => ['nullable', 'numeric', 'min:0'],
            'catatan_denda' => ['nullable', 'string', 'max:500'],
        ], [
            'denda_keterlambatan.numeric' => 'Denda keterlambatan harus berupa angka.',
            'denda_keterlambatan.min' => 'Denda keterlambatan tidak boleh kurang dari 0.',
            'denda_kerusakan.numeric' => 'Denda kerusakan / hilang harus berupa angka.',
            'denda_kerusakan.min' => 'Denda kerusakan / hilang tidak boleh kurang dari 0.',
            'catatan_denda.string' => 'Catatan denda harus berupa teks.',
            'catatan_denda.max' => 'Catatan denda maksimal 500 karakter.',
        ]);

        $terlambat = (float) ($validated['denda_keterlambatan'] ?? 0);
        $kerusakan = (float) ($validated['denda_kerusakan'] ?? 0);
        $catatanRaw = trim((string) ($validated['catatan_denda'] ?? ''));

        return [
            'denda_keterlambatan' => $terlambat,
            'denda_kerusakan' => $kerusakan,
            'total_denda' => $terlambat + $kerusakan,
            'catatan_denda' => $catatanRaw !== '' ? $catatanRaw : null,
        ];
    }
}
