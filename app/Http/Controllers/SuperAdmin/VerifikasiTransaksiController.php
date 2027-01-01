<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\DetailPenyewaanUnit;
use App\Models\Penyewaan;
use App\Models\Peralatan;
use App\Models\UnitPeralatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerifikasiTransaksiController extends Controller
{
    /**
     * Daftar MIME type kwitansi yang diizinkan untuk disajikan ke browser.
     *
     * @var list<string>
     */
    private const ALLOWED_KWITANSI_MIMES = [
        'image/jpeg',
        'image/png',
        'application/pdf',
    ];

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

        $query = Penyewaan::select([
                'id',
                'kode_transaksi',
                'user_id',
                'tanggal_mulai',
                'tanggal_selesai',
                'durasi_hari',
                'tujuan_kegiatan',
                'jenis_jaminan',
                'jaminan_lainnya',
                'status_jaminan',
                'skema_pembayaran',
                'status_pembayaran',
                'nominal_dp',
                'jumlah_dibayar',
                'total_biaya',
                'denda',
                'status',
                'kwitansi_nama',
                'kwitansi_uploaded_at',
                'created_at',
            ])
            ->with(['user', 'detailPenyewaans.peralatan'])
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
            'detailPenyewaans.detailUnits.unitPeralatan',
        ]);

        // Siapkan unit tersedia per jenis alat untuk modal Setujui (pre-selected otomatis)
        $availableUnitsByPeralatan = [];
        $hasUnitsByPeralatan = [];

        $peralatanIds = $penyewaan->detailPenyewaans
            ->pluck('peralatan_id')
            ->unique()
            ->filter()
            ->values()
            ->all();

        if (! empty($peralatanIds)) {
            $existingUnitPids = UnitPeralatan::whereIn('peralatan_id', $peralatanIds)
                ->select('peralatan_id')
                ->distinct()
                ->pluck('peralatan_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($peralatanIds as $pid) {
                $pid = (int) $pid;
                $hasUnitsByPeralatan[$pid] = in_array($pid, $existingUnitPids, true);
                $availableUnitsByPeralatan[$pid] = collect();
            }

            if ($penyewaan->status === 'menunggu_verifikasi') {
                $grouped = UnitPeralatan::whereIn('peralatan_id', $peralatanIds)
                    ->where('status', 'tersedia')
                    ->orderBy('kode_unit')
                    ->get()
                    ->groupBy('peralatan_id');

                foreach ($grouped as $pid => $units) {
                    $availableUnitsByPeralatan[(int) $pid] = $units;
                }
            }
        }

        return view('super_admin.verifikasi.show', compact(
            'penyewaan',
            'availableUnitsByPeralatan',
            'hasUnitsByPeralatan',
        ));
    }

    /**
     * Menyetujui pengajuan penyewaan secara atomik + konfirmasi pembayaran awal (DP 50% / Lunas) + jaminan + kwitansi opsional.
     */
    public function approve(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $validated = $request->validate([
            'tipe_bayar_awal' => ['required', Rule::in(['dp', 'lunas'])],
            'pembayaran_diterima' => ['accepted'],
            'jaminan_diterima' => ['nullable', 'boolean'],
            'kwitansi' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'units' => ['nullable', 'array'],
            'units.*' => ['array'],
            'units.*.*' => ['integer'],
        ], [
            'tipe_bayar_awal.required' => 'Pilih konfirmasi pembayaran awal (DP 50% atau Lunas 100%).',
            'tipe_bayar_awal.in' => 'Pilihan pembayaran awal tidak valid.',
            'pembayaran_diterima.accepted' => 'Centang konfirmasi bahwa pembayaran awal (minimal DP 50%) sudah diterima.',
            'kwitansi.file' => 'File kwitansi tidak valid.',
            'kwitansi.mimes' => 'Format kwitansi harus JPG, JPEG, PNG, atau PDF.',
            'kwitansi.max' => 'Ukuran file kwitansi maksimal 2 MB.',
            'units.array' => 'Format pilihan unit fisik tidak valid.',
            'units.*.*.integer' => 'ID unit fisik tidak valid.',
        ]);

        $kwitansiPayload = $request->hasFile('kwitansi')
            ? $this->buildKwitansiPayload($request->file('kwitansi'))
            : null;

        $unitsInput = (array) ($validated['units'] ?? []);

        $result = DB::transaction(function () use ($penyewaan, $validated, $request, $kwitansiPayload, $unitsInput) {
            $lockedPenyewaan = Penyewaan::whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPenyewaan->status !== 'menunggu_verifikasi') {
                return ['code' => 'already_processed'];
            }

            $details = $lockedPenyewaan->detailPenyewaans()->orderBy('id')->get();
            if ($details->isEmpty()) {
                return ['code' => 'empty_details'];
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

            // Deteksi peralatan mana saja yang sudah memakai sistem unit fisik (unit_peralatans)
            $existingUnitPids = UnitPeralatan::whereIn('peralatan_id', $sortedIds)
                ->select('peralatan_id')
                ->distinct()
                ->pluck('peralatan_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $hasUnitsMap = [];
            foreach ($sortedIds as $pid) {
                $hasUnitsMap[$pid] = in_array($pid, $existingUnitPids, true);
            }

            // Validasi jumlah & keunikan ID unit yang dipilih untuk setiap detail yang memakai unit fisik
            $selectedByDetail = [];
            $allSelectedUnitIds = [];
            $usedUnitIds = [];

            foreach ($details as $detail) {
                $pid = (int) $detail->peralatan_id;
                $qty = (int) $detail->jumlah;
                $alat = $peralatans->get($pid);

                if (! $alat) {
                    return ['code' => 'insufficient_stock'];
                }

                if (! $hasUnitsMap[$pid]) {
                    continue;
                }

                $rawIds = (array) ($unitsInput[$detail->id] ?? []);
                $cleanIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn ($id) => $id > 0)));

                if (count($cleanIds) !== $qty) {
                    return [
                        'code' => 'invalid_unit_selection',
                        'message' => "Jumlah ID unit dipilih untuk {$alat->nama_alat} harus tepat {$qty} unit (saat ini dipilih ".count($cleanIds).' unit).',
                    ];
                }

                foreach ($cleanIds as $uid) {
                    if (isset($usedUnitIds[$uid])) {
                        return [
                            'code' => 'invalid_unit_selection',
                            'message' => "Terdapat ID unit ganda pada pilihan untuk {$alat->nama_alat}. Pastikan setiap unit hanya dipilih satu kali.",
                        ];
                    }
                    $usedUnitIds[$uid] = true;
                    $allSelectedUnitIds[] = $uid;
                }

                $selectedByDetail[$detail->id] = $cleanIds;
            }

            // Kunci seluruh baris unit fisik terpilih secara terurut untuk mencegah double booking & deadlock
            $lockedUnits = collect();
            if (! empty($allSelectedUnitIds)) {
                sort($allSelectedUnitIds);
                $lockedUnits = UnitPeralatan::whereIn('id', $allSelectedUnitIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($details as $detail) {
                    if (! isset($selectedByDetail[$detail->id])) {
                        continue;
                    }

                    $pid = (int) $detail->peralatan_id;
                    $alat = $peralatans->get($pid);

                    foreach ($selectedByDetail[$detail->id] as $uid) {
                        $unit = $lockedUnits->get($uid);
                        if (! $unit || (int) $unit->peralatan_id !== $pid) {
                            return [
                                'code' => 'invalid_unit_selection',
                                'message' => "ID unit yang dipilih tidak cocok dengan peralatan {$alat->nama_alat}.",
                            ];
                        }
                        if ($unit->status !== 'tersedia') {
                            return [
                                'code' => 'unit_unavailable',
                                'message' => "Unit {$unit->kode_unit} ({$alat->nama_alat}) sudah tidak tersedia (status: {$unit->status}). Silakan pilih unit lain.",
                            ];
                        }
                    }
                }
            }

            // Validasi fallback stok untuk peralatan lama yang belum memiliki baris di unit_peralatans
            foreach ($sortedIds as $pid) {
                if ($hasUnitsMap[$pid]) {
                    continue;
                }
                $alat = $peralatans->get($pid);
                if (! $alat || $alat->stok_tersedia < $qtyByPeralatan[$pid]) {
                    return ['code' => 'insufficient_stock'];
                }
            }

            // Terapkan perubahan unit fisik & sinkronisasi stok
            $touchedPeralatanIds = [];
            foreach ($details as $detail) {
                $pid = (int) $detail->peralatan_id;
                if (! isset($selectedByDetail[$detail->id])) {
                    continue;
                }

                foreach ($selectedByDetail[$detail->id] as $uid) {
                    $unit = $lockedUnits->get($uid);
                    $unit->update(['status' => 'disewa']);

                    DetailPenyewaanUnit::create([
                        'detail_penyewaan_id' => $detail->id,
                        'unit_peralatan_id' => $unit->id,
                        'status_kembali' => 'belum',
                        'kondisi_kembali' => null,
                        'catatan_kembali' => null,
                    ]);
                }

                $touchedPeralatanIds[$pid] = true;
            }

            foreach (array_keys($touchedPeralatanIds) as $pid) {
                $peralatans->get($pid)?->syncStokFromUnits();
            }

            // Fallback pengurangan stok lama untuk peralatan tanpa unit fisik
            foreach ($sortedIds as $pid) {
                if (! $hasUnitsMap[$pid]) {
                    $peralatans->get($pid)->decrement('stok_tersedia', $qtyByPeralatan[$pid]);
                }
            }

            $totalBiaya = (float) ($lockedPenyewaan->total_biaya ?? 0);
            $nominalDp50 = (float) ceil($totalBiaya / 2);
            $tipeBayar = $validated['tipe_bayar_awal'];

            $updateData = [
                'status' => 'disetujui',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'nominal_dp' => $tipeBayar === 'dp' ? $nominalDp50 : $totalBiaya,
                'status_pembayaran' => $tipeBayar,
                'jumlah_dibayar' => $tipeBayar === 'dp' ? $nominalDp50 : $totalBiaya,
            ];

            if ($tipeBayar === 'dp') {
                $updateData['tanggal_dp'] = now();
            } else {
                $updateData['tanggal_lunas'] = now();
            }

            if ($request->boolean('jaminan_diterima')) {
                $updateData['status_jaminan'] = 'Ditahan';
            }

            if ($kwitansiPayload !== null) {
                $updateData = array_merge($updateData, $kwitansiPayload);
            }

            $lockedPenyewaan->update($updateData);

            return ['code' => 'approved'];
        });

        $code = $result['code'];

        if ($code === 'already_processed') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Transaksi ini sudah diproses sebelumnya dan tidak dapat disetujui lagi.');
        }

        if ($code === 'empty_details') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Transaksi tidak memiliki detail peralatan untuk disetujui.');
        }

        if ($code === 'invalid_unit_selection' || $code === 'unit_unavailable') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->withInput()
                ->with('error', $result['message']);
        }

        if ($code === 'insufficient_stock') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->withInput()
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
                'status_pembayaran' => 'belum_bayar',
                'jumlah_dibayar' => 0,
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
     * Konfirmasi pelunasan sisa tagihan DP pada transaksi yang sudah Disetujui.
     */
    public function konfirmasiPelunasan(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $request->validate([
            'pelunasan_diterima' => ['accepted'],
        ], [
            'pelunasan_diterima.accepted' => 'Centang konfirmasi bahwa sisa pembayaran sewa telah diterima.',
        ]);

        $result = DB::transaction(function () use ($penyewaan) {
            $lockedPenyewaan = Penyewaan::whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedPenyewaan->status, ['disetujui', 'berjalan'], true)) {
                return 'invalid_status';
            }

            if ($lockedPenyewaan->status_pembayaran === 'lunas') {
                return 'already_paid';
            }

            $lockedPenyewaan->update([
                'status_pembayaran' => 'lunas',
                'jumlah_dibayar' => (float) ($lockedPenyewaan->total_biaya ?? 0),
                'tanggal_lunas' => now(),
            ]);

            return 'paid';
        });

        if ($result === 'invalid_status') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Pelunasan hanya dapat dikonfirmasi pada transaksi yang berstatus Disetujui.');
        }

        if ($result === 'already_paid') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('status', 'Transaksi ini sudah berstatus Lunas.');
        }

        return redirect()
            ->route('super_admin.verifikasi.show', $penyewaan)
            ->with('success', 'Pelunasan sisa tagihan sewa berhasil dikonfirmasi.');
    }

    /**
     * Menyelesaikan transaksi penyewaan aktif, memastikan pelunasan DP, mengembalikan stok, dan menyimpan denda manual.
     */
    public function complete(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $denda = $this->validateDenda($request);
        $request->validate([
            'unit_returns' => ['nullable', 'array'],
            'unit_returns.*.kondisi' => ['nullable', Rule::in(['baik', 'rusak', 'hilang'])],
            'unit_returns.*.catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'unit_returns.*.kondisi.in' => 'Kondisi pengembalian unit tidak valid.',
            'unit_returns.*.catatan.max' => 'Catatan pengembalian unit maksimal 255 karakter.',
        ]);

        $unitReturns = (array) $request->input('unit_returns', []);
        $pelunasanDikonfirmasi = $request->boolean('pelunasan_diterima');
        $jaminanDikembalikan = $request->boolean('jaminan_dikembalikan');

        $result = DB::transaction(function () use ($penyewaan, $denda, $unitReturns, $pelunasanDikonfirmasi, $jaminanDikembalikan) {
            $lockedPenyewaan = Penyewaan::whereKey($penyewaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedPenyewaan->status, ['disetujui', 'berjalan'], true)) {
                return 'invalid_status';
            }

            // Pengunci pelunasan DP 50% sebelum pengembalian selesai
            if ($lockedPenyewaan->status_pembayaran === 'dp' && ! $pelunasanDikonfirmasi) {
                return 'dp_unpaid';
            }

            $details = $lockedPenyewaan->detailPenyewaans()->with('detailUnits')->get();

            // Kumpulkan seluruh peralatan_id untuk penguncian bebas deadlock
            $allPeralatanIds = $details->pluck('peralatan_id')->unique()->map(fn ($id) => (int) $id)->sort()->values()->all();
            $peralatans = ! empty($allPeralatanIds)
                ? Peralatan::withTrashed()
                    ->whereIn('id', $allPeralatanIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id')
                : collect();

            // Kumpulkan seluruh unit_peralatan_id yang terhubung pada transaksi ini
            $allUnitIds = [];
            foreach ($details as $detail) {
                foreach ($detail->detailUnits as $du) {
                    $allUnitIds[] = (int) $du->unit_peralatan_id;
                }
            }
            $allUnitIds = array_values(array_unique($allUnitIds));
            sort($allUnitIds);

            $lockedUnits = ! empty($allUnitIds)
                ? UnitPeralatan::withTrashed()
                    ->whereIn('id', $allUnitIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id')
                : collect();

            $touchedUnitPeralatanIds = [];
            $legacyQtyByPeralatan = [];

            foreach ($details as $detail) {
                $pid = (int) $detail->peralatan_id;

                if ($detail->detailUnits->isEmpty()) {
                    // Fallback transaksi lama (sebelum Tahap 4D)
                    $legacyQtyByPeralatan[$pid] = ($legacyQtyByPeralatan[$pid] ?? 0) + (int) $detail->jumlah;
                    continue;
                }

                $countRusak = 0;
                $countHilang = 0;
                $catatanRingkas = [];

                foreach ($detail->detailUnits as $du) {
                    $inputUnit = (array) ($unitReturns[$du->id] ?? []);
                    $kondisiKembali = (string) ($inputUnit['kondisi'] ?? 'baik');
                    if (! in_array($kondisiKembali, ['baik', 'rusak', 'hilang'], true)) {
                        $kondisiKembali = 'baik';
                    }
                    $catatanItem = trim((string) ($inputUnit['catatan'] ?? ''));
                    $catatanItem = $catatanItem !== '' ? $catatanItem : null;

                    $unit = $lockedUnits->get((int) $du->unit_peralatan_id);
                    if ($unit) {
                        if ($kondisiKembali === 'rusak') {
                            $unit->update(['status' => 'rusak', 'kondisi' => 'rusak']);
                            $countRusak++;
                        } elseif ($kondisiKembali === 'hilang') {
                            $unit->update(['status' => 'hilang', 'kondisi' => 'hilang']);
                            $countHilang++;
                        } else {
                            $unit->update(['status' => 'tersedia', 'kondisi' => 'baik']);
                        }

                        if ($catatanItem !== null) {
                            $catatanRingkas[] = $unit->kode_unit.': '.$catatanItem;
                        }
                    }

                    $du->update([
                        'status_kembali' => 'dikembalikan',
                        'kondisi_kembali' => $kondisiKembali,
                        'catatan_kembali' => $catatanItem,
                    ]);
                }

                $summaryKondisi = 'baik';
                if ($countHilang > 0 && $countRusak > 0) {
                    $summaryKondisi = 'rusak_dan_hilang';
                } elseif ($countHilang > 0) {
                    $summaryKondisi = 'hilang';
                } elseif ($countRusak > 0) {
                    $summaryKondisi = 'rusak';
                }

                $detail->update([
                    'kondisi_kembali' => $summaryKondisi,
                    'catatan_kembali' => ! empty($catatanRingkas) ? implode('; ', $catatanRingkas) : null,
                ]);

                $touchedUnitPeralatanIds[$pid] = true;
            }

            foreach (array_keys($touchedUnitPeralatanIds) as $pid) {
                $peralatans->get($pid)?->syncStokFromUnits();
            }

            foreach ($legacyQtyByPeralatan as $pid => $qty) {
                $alat = $peralatans->get($pid);
                if ($alat) {
                    $alat->increment('stok_tersedia', $qty);
                }
            }

            $updateData = [
                'status' => 'selesai',
                'tanggal_kembali_aktual' => now()->toDateString(),
                'status_pembayaran' => 'lunas',
                'jumlah_dibayar' => (float) ($lockedPenyewaan->total_biaya ?? 0),
                'tanggal_lunas' => $lockedPenyewaan->tanggal_lunas ?? now(),
                'denda_keterlambatan' => $denda['denda_keterlambatan'],
                'denda_kerusakan' => $denda['denda_kerusakan'],
                'denda' => $denda['total_denda'],
                'catatan_denda' => $denda['catatan_denda'],
            ];

            if ($jaminanDikembalikan) {
                $updateData['status_jaminan'] = 'Dikembalikan';
            }

            $lockedPenyewaan->update($updateData);

            return 'completed';
        });

        if ($result === 'invalid_status') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->with('error', 'Transaksi ini tidak dalam status disetujui atau sudah diselesaikan sebelumnya.');
        }

        if ($result === 'dp_unpaid') {
            return redirect()
                ->route('super_admin.verifikasi.show', $penyewaan)
                ->withInput()
                ->with('error', 'Transaksi masih berstatus DP 50%. Konfirmasi pelunasan sisa pembayaran terlebih dahulu sebelum menyelesaikan pengembalian.');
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
     * Upload / ganti kwitansi ke MySQL kapan saja selama transaksi ada di riwayat.
     */
    public function uploadKwitansi(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $request->validate([
            'kwitansi' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'kwitansi.required' => 'Pilih file kwitansi yang akan diunggah.',
            'kwitansi.file' => 'File kwitansi tidak valid.',
            'kwitansi.mimes' => 'Format kwitansi harus JPG, JPEG, PNG, atau PDF.',
            'kwitansi.max' => 'Ukuran file kwitansi maksimal 2 MB.',
        ]);

        $payload = $this->buildKwitansiPayload($request->file('kwitansi'));
        $penyewaan->update($payload);

        return redirect()
            ->route('super_admin.verifikasi.show', $penyewaan)
            ->with('success', 'Kwitansi pembayaran berhasil disimpan.');
    }

    /**
     * Tampilkan kwitansi inline di browser dengan otorisasi ketat.
     */
    public function showKwitansi(Penyewaan $penyewaan): Response
    {
        return $this->serveKwitansiResponse($penyewaan, 'inline');
    }

    /**
     * Unduh kwitansi sebagai attachment dengan otorisasi ketat.
     */
    public function downloadKwitansi(Penyewaan $penyewaan): Response
    {
        return $this->serveKwitansiResponse($penyewaan, 'attachment');
    }

    /**
     * Helper respons binary kwitansi dengan whitelist MIME & header keamanan.
     */
    private function serveKwitansiResponse(Penyewaan $penyewaan, string $disposition): Response
    {
        $user = Auth::user();
        $isManager = $user && in_array($user->role, ['super_admin', 'admin'], true);
        $isOwner = $user && (int) $penyewaan->user_id === (int) $user->id;

        if (! $isManager && ! $isOwner) {
            abort(403, 'Anda tidak memiliki akses untuk melihat kwitansi ini.');
        }

        if (empty($penyewaan->kwitansi_data)) {
            abort(404, 'Kwitansi belum tersedia untuk transaksi ini.');
        }

        $binary = base64_decode($penyewaan->kwitansi_data, true);
        if ($binary === false) {
            abort(404, 'Data kwitansi tidak dapat dibaca.');
        }

        $mime = in_array($penyewaan->kwitansi_mime, self::ALLOWED_KWITANSI_MIMES, true)
            ? $penyewaan->kwitansi_mime
            : 'application/octet-stream';

        $safeName = $this->sanitizeDownloadName($penyewaan->kwitansi_nama ?: ('kwitansi-'.$penyewaan->kode_transaksi));

        return response($binary, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Bangun array kolom kwitansi dari file upload (encoding base64 mengikuti pola gambar_data).
     *
     * @return array<string, mixed>
     */
    private function buildKwitansiPayload($file): array
    {
        $rawName = basename((string) $file->getClientOriginalName());
        $cleanName = preg_replace('/[^A-Za-z0-9._-]/', '_', $rawName) ?: ('kwitansi_'.now()->format('YmdHis'));

        return [
            'kwitansi_nama' => substr($cleanName, 0, 255),
            'kwitansi_mime' => $file->getMimeType() ?: 'application/octet-stream',
            'kwitansi_size' => (int) $file->getSize(),
            'kwitansi_data' => base64_encode((string) file_get_contents($file->getRealPath())),
            'kwitansi_uploaded_at' => now(),
            'kwitansi_uploaded_by' => Auth::id(),
        ];
    }

    /**
     * Bersihkan nama file untuk header Content-Disposition.
     */
    private function sanitizeDownloadName(string $name): string
    {
        $base = basename($name);
        $clean = preg_replace('/[^A-Za-z0-9._-]/', '_', $base);

        return $clean !== '' && $clean !== null ? $clean : 'kwitansi';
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
