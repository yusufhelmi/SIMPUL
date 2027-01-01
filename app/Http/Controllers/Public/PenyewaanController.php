<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DetailPenyewaan;
use App\Models\Keranjang;
use App\Models\Peralatan;
use App\Models\Penyewaan;
use App\Models\UnitPeralatan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class PenyewaanController extends Controller
{
    /**
     * Tampilkan halaman formulir pengajuan sewa (checkout) dari item keranjang yang dipilih.
     */
    public function checkout(Request $request): View|RedirectResponse
    {
        $hasItemsParam = $request->has('items');
        $selectedIds = collect((array) $request->input('items', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $totalKeranjang = Keranjang::where('user_id', Auth::id())->count();

        if ($totalKeranjang === 0) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', 'Keranjang penyewaan Anda masih kosong.');
        }

        if ($hasItemsParam && empty($selectedIds)) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', 'Pilih minimal 1 alat dari keranjang untuk diajukan penyewaannya.');
        }

        $keranjangs = Keranjang::with('peralatan.kategori')
            ->where('user_id', Auth::id())
            ->when($hasItemsParam, fn ($query) => $query->whereIn('id', $selectedIds))
            ->get();

        if ($keranjangs->isEmpty()) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', 'Pilih minimal 1 alat dari keranjang untuk diajukan penyewaannya.');
        }

        $adaItemTidakValid = $keranjangs->contains(function (Keranjang $item) {
            if (! $item->peralatan || $item->peralatan->peruntukan !== 'publik') {
                return true;
            }

            return $item->peralatan->tarif_harian === null || (float) $item->peralatan->tarif_harian <= 0;
        });

        if ($adaItemTidakValid) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', 'Terdapat alat bukan sewa publik atau tarif sewa belum ditentukan. Hubungi admin untuk informasi penyewaan.');
        }

        $adaStokBermasalah = $keranjangs->contains(function (Keranjang $item) {
            if (! $item->peralatan) {
                return true;
            }

            $stokTersedia = $item->peralatan->units()->exists()
                ? $item->peralatan->units()->where('status', 'tersedia')->count()
                : (int) $item->peralatan->stok_tersedia;

            return $item->peralatan->kondisi === 'rusak'
                || $stokTersedia <= 0
                || $item->jumlah > $stokTersedia;
        });

        if ($adaStokBermasalah) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', 'Stok Alat Tidak Mencukupi');
        }

        $totalHarian = $keranjangs->sum(function (Keranjang $item) {
            return $item->jumlah * ($item->peralatan->tarif_harian ?? 0);
        });

        $user = Auth::user();
        $selectedIds = $keranjangs->pluck('id')->all();

        return view('public.penyewaan.checkout', compact('keranjangs', 'totalHarian', 'user', 'selectedIds'));
    }

    /**
     * Simpan pengajuan penyewaan baru secara atomik dan hapus item yang diajukan dari keranjang.
     */
    public function store(Request $request): RedirectResponse
    {
        // Dukung format dd/mm/yyyy maupun Y-m-d bila dikirim langsung
        foreach (['tanggal_mulai', 'tanggal_selesai'] as $field) {
            $raw = trim((string) $request->input($field));
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $raw)) {
                try {
                    $request->merge([
                        $field => Carbon::createFromFormat('d/m/Y', $raw)->format('Y-m-d'),
                    ]);
                } catch (\Throwable) {
                    // Biarkan validator menangani format yang tidak valid
                }
            }
        }

        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*' => ['integer'],
            'no_telp' => ['required', 'string', 'max:15'],
            'alamat' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'tujuan_kegiatan' => ['required', 'string', 'max:255'],
            'catatan_penyewa' => ['nullable', 'string'],
            'skema_pembayaran' => ['required', 'in:dp,lunas'],
            'jenis_jaminan' => ['required', 'in:KTP,SIM,KTM,Lainnya'],
            'jaminan_lainnya' => ['required_if:jenis_jaminan,Lainnya', 'nullable', 'string', 'max:100'],
        ], [
            'no_telp.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'no_telp.max' => 'Nomor HP / WhatsApp maksimal 15 karakter.',
            'alamat.required' => 'Alamat / Asal Instansi / Gudep wajib diisi.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'tanggal_mulai.required' => 'Tanggal penyewaan tidak valid',
            'tanggal_mulai.date' => 'Tanggal penyewaan tidak valid',
            'tanggal_mulai.after_or_equal' => 'Tanggal penyewaan tidak valid',
            'tanggal_selesai.required' => 'Tanggal penyewaan tidak valid',
            'tanggal_selesai.date' => 'Tanggal penyewaan tidak valid',
            'tanggal_selesai.after_or_equal' => 'Tanggal penyewaan tidak valid',
            'tujuan_kegiatan.required' => 'Tujuan kegiatan wajib diisi.',
            'tujuan_kegiatan.max' => 'Tujuan kegiatan maksimal 255 karakter.',
            'skema_pembayaran.required' => 'Pilihan skema pembayaran wajib dipilih.',
            'skema_pembayaran.in' => 'Pilihan skema pembayaran tidak valid.',
            'jenis_jaminan.required' => 'Jenis jaminan wajib dipilih.',
            'jenis_jaminan.in' => 'Jenis jaminan tidak valid.',
            'jaminan_lainnya.required_if' => 'Sebutkan jenis jaminan apabila memilih Lainnya.',
            'jaminan_lainnya.max' => 'Keterangan jaminan lainnya maksimal 100 karakter.',
        ]);

        $user = Auth::user();
        $hasItemsParam = $request->has('items');
        $selectedIds = collect((array) $request->input('items', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $tanggalMulai = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $tanggalSelesai = Carbon::parse($validated['tanggal_selesai'])->startOfDay();
        $durasiHari = $tanggalMulai->diffInDays($tanggalSelesai) + 1;

        try {
            $penyewaan = DB::transaction(function () use ($user, $validated, $hasItemsParam, $selectedIds, $tanggalMulai, $tanggalSelesai, $durasiHari) {
                $keranjangs = Keranjang::where('user_id', $user->id)
                    ->when($hasItemsParam, fn ($query) => $query->whereIn('id', $selectedIds))
                    ->lockForUpdate()
                    ->get();

                if ($keranjangs->isEmpty()) {
                    throw new RuntimeException('Keranjang penyewaan Anda masih kosong.');
                }

                $peralatans = Peralatan::whereIn('id', $keranjangs->pluck('peralatan_id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $totalBiaya = 0;

                foreach ($keranjangs as $item) {
                    $peralatan = $peralatans->get($item->peralatan_id);

                    if (! $peralatan || $peralatan->peruntukan !== 'publik') {
                        throw new RuntimeException('Terdapat alat yang tidak tersedia untuk penyewaan publik.');
                    }

                    if ($peralatan->tarif_harian === null || (float) $peralatan->tarif_harian <= 0) {
                        throw new RuntimeException('Tarif sewa belum ditentukan, hubungi admin untuk informasi penyewaan.');
                    }

                    $hasUnits = UnitPeralatan::where('peralatan_id', $peralatan->id)->exists();
                    $stokTersedia = $hasUnits
                        ? UnitPeralatan::where('peralatan_id', $peralatan->id)
                            ->where('status', 'tersedia')
                            ->lockForUpdate()
                            ->count()
                        : (int) $peralatan->stok_tersedia;

                    if ($peralatan->kondisi === 'rusak' || $stokTersedia < $item->jumlah) {
                        $namaAlat = $peralatan->nama_alat ?? 'Peralatan';

                        throw new RuntimeException("Stok Alat Tidak Mencukupi: {$namaAlat} (tersedia {$stokTersedia} unit).");
                    }

                    $totalBiaya += $item->jumlah * $peralatan->tarif_harian * $durasiHari;
                }

                $user->update([
                    'no_telp' => $validated['no_telp'],
                    'alamat' => $validated['alamat'],
                ]);

                $skemaPembayaran = $validated['skema_pembayaran'];
                $nominalDp = $skemaPembayaran === 'dp'
                    ? (int) ceil($totalBiaya / 2)
                    : (float) $totalBiaya;

                $jenisJaminan = $validated['jenis_jaminan'];
                $jaminanLainnya = $jenisJaminan === 'Lainnya'
                    ? trim((string) ($validated['jaminan_lainnya'] ?? ''))
                    : null;

                $penyewaan = Penyewaan::create([
                    'kode_transaksi' => Penyewaan::generateKodeTransaksi(),
                    'user_id' => $user->id,
                    'tanggal_mulai' => $tanggalMulai->toDateString(),
                    'tanggal_selesai' => $tanggalSelesai->toDateString(),
                    'durasi_hari' => $durasiHari,
                    'tujuan_kegiatan' => $validated['tujuan_kegiatan'],
                    'catatan_penyewa' => $validated['catatan_penyewa'] ?? null,
                    'jenis_jaminan' => $jenisJaminan,
                    'jaminan_lainnya' => $jaminanLainnya !== '' ? $jaminanLainnya : null,
                    'status_jaminan' => 'Belum Diserahkan',
                    'skema_pembayaran' => $skemaPembayaran,
                    'status_pembayaran' => 'belum_bayar',
                    'nominal_dp' => $nominalDp,
                    'jumlah_dibayar' => 0,
                    'total_biaya' => $totalBiaya,
                    'denda' => 0,
                    'status' => 'menunggu_verifikasi',
                ]);

                foreach ($keranjangs as $item) {
                    $peralatan = $peralatans->get($item->peralatan_id);
                    $tarifSatuan = $peralatan->tarif_harian;

                    DetailPenyewaan::create([
                        'penyewaan_id' => $penyewaan->id,
                        'peralatan_id' => $item->peralatan_id,
                        'jumlah' => $item->jumlah,
                        'tarif_harian_satuan' => $tarifSatuan,
                        'subtotal' => $item->jumlah * $tarifSatuan * $durasiHari,
                    ]);
                }

                Keranjang::where('user_id', $user->id)
                    ->whereIn('id', $keranjangs->pluck('id'))
                    ->delete();

                return $penyewaan;
            });
        } catch (RuntimeException $e) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('public.riwayat.show', $penyewaan->kode_transaksi)
            ->with('success', 'Pengajuan penyewaan berhasil dikirim dan sedang menunggu verifikasi admin.');
    }
}
