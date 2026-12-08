<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DetailPenyewaan;
use App\Models\Keranjang;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PenyewaanController extends Controller
{
    /**
     * Tampilkan halaman formulir pengajuan sewa (checkout) dari isi keranjang.
     */
    public function checkout(): View|RedirectResponse
    {
        $keranjangs = Keranjang::with('peralatan.kategori')
            ->where('user_id', Auth::id())
            ->get();

        if ($keranjangs->isEmpty()) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', 'Keranjang penyewaan Anda masih kosong.');
        }

        $totalHarian = $keranjangs->sum(function (Keranjang $item) {
            return $item->jumlah * ($item->peralatan->tarif_harian ?? 0);
        });

        $user = Auth::user();

        return view('public.penyewaan.checkout', compact('keranjangs', 'totalHarian', 'user'));
    }

    /**
     * Simpan pengajuan penyewaan baru dan kosongkan keranjang pengguna.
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
            'no_telp' => ['required', 'string', 'max:15'],
            'alamat' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'tujuan_kegiatan' => ['required', 'string', 'max:255'],
            'catatan_penyewa' => ['nullable', 'string'],
        ], [
            'no_telp.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'no_telp.max' => 'Nomor HP / WhatsApp maksimal 15 karakter.',
            'alamat.required' => 'Alamat / Asal Instansi / Gudep wajib diisi.',
            'alamat.max' => 'Alamat maksimal 255 karakter.',
            'tanggal_mulai.required' => 'Tanggal mulai sewa wajib diisi.',
            'tanggal_mulai.date' => 'Format tanggal mulai sewa tidak valid.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai sewa tidak boleh di masa lalu.',
            'tanggal_selesai.required' => 'Tanggal selesai sewa wajib diisi.',
            'tanggal_selesai.date' => 'Format tanggal selesai sewa tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai sewa tidak boleh sebelum tanggal mulai.',
            'tujuan_kegiatan.required' => 'Tujuan kegiatan wajib diisi.',
            'tujuan_kegiatan.max' => 'Tujuan kegiatan maksimal 255 karakter.',
        ]);

        $user = Auth::user();
        $keranjangs = Keranjang::with('peralatan')
            ->where('user_id', $user->id)
            ->get();

        if ($keranjangs->isEmpty()) {
            return redirect()
                ->route('public.keranjang.index')
                ->with('error', 'Keranjang penyewaan Anda masih kosong.');
        }

        foreach ($keranjangs as $item) {
            if (! $item->peralatan || $item->jumlah > $item->peralatan->stok_tersedia) {
                $namaAlat = $item->peralatan->nama_alat ?? 'Peralatan';
                $stok = $item->peralatan->stok_tersedia ?? 0;

                return redirect()
                    ->route('public.keranjang.index')
                    ->with('error', "Stok {$namaAlat} tidak mencukupi (tersedia {$stok} unit).");
            }
        }

        $tanggalMulai = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $tanggalSelesai = Carbon::parse($validated['tanggal_selesai'])->startOfDay();
        $durasiHari = $tanggalMulai->diffInDays($tanggalSelesai) + 1;

        $totalBiaya = $keranjangs->sum(function (Keranjang $item) use ($durasiHari) {
            return $item->jumlah * $item->peralatan->tarif_harian * $durasiHari;
        });

        $penyewaan = DB::transaction(function () use ($user, $validated, $keranjangs, $tanggalMulai, $tanggalSelesai, $durasiHari, $totalBiaya) {
            $user->update([
                'no_telp' => $validated['no_telp'],
                'alamat' => $validated['alamat'],
            ]);

            $penyewaan = Penyewaan::create([
                'kode_transaksi' => Penyewaan::generateKodeTransaksi(),
                'user_id' => $user->id,
                'tanggal_mulai' => $tanggalMulai->toDateString(),
                'tanggal_selesai' => $tanggalSelesai->toDateString(),
                'durasi_hari' => $durasiHari,
                'tujuan_kegiatan' => $validated['tujuan_kegiatan'],
                'catatan_penyewa' => $validated['catatan_penyewa'] ?? null,
                'total_biaya' => $totalBiaya,
                'denda' => 0,
                'status' => 'menunggu_verifikasi',
            ]);

            foreach ($keranjangs as $item) {
                $tarifSatuan = $item->peralatan->tarif_harian;

                DetailPenyewaan::create([
                    'penyewaan_id' => $penyewaan->id,
                    'peralatan_id' => $item->peralatan_id,
                    'jumlah' => $item->jumlah,
                    'tarif_harian_satuan' => $tarifSatuan,
                    'subtotal' => $item->jumlah * $tarifSatuan * $durasiHari,
                ]);
            }

            Keranjang::where('user_id', $user->id)->delete();

            return $penyewaan;
        });

        return redirect()
            ->route('public.keranjang.index')
            ->with('success', "Pengajuan sewa {$penyewaan->kode_transaksi} berhasil dikirim dan menunggu verifikasi pengurus.");
    }
}
