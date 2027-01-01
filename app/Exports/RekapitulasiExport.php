<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class RekapitulasiExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize
{
    /**
     * @param  Collection<int, mixed>  $rows
     * @param  array<string, mixed>  $summary
     */
    public function __construct(
        private readonly string $jenisLaporan,
        private readonly Collection $rows,
        private readonly array $summary = [],
    ) {}

    /**
     * @return Collection<int, array<int, mixed>>
     */
    public function collection(): Collection
    {
        if ($this->jenisLaporan === 'inventaris') {
            return $this->rows->values()->map(function ($alat, int $index) {
                $hasUnits = (int) ($alat->units_total_count ?? 0) > 0;
                $stokTotal = $hasUnits ? (int) $alat->units_total_count : (int) $alat->stok_total;
                $stokTersedia = $hasUnits ? (int) $alat->units_tersedia_count : (int) $alat->stok_tersedia;
                $terpakai = max(0, $stokTotal - $stokTersedia);
                $isInternal = ($alat->peruntukan ?? 'publik') === 'internal';
                $tarifCell = $isInternal
                    ? '-'
                    : (($alat->tarif_harian !== null && (float) $alat->tarif_harian > 0) ? (float) $alat->tarif_harian : 'Belum ditentukan');

                return [
                    $index + 1,
                    $this->sanitizeCell($alat->kode_alat),
                    $this->sanitizeCell($alat->nama_alat),
                    $isInternal ? 'Internal' : 'Publik',
                    $this->sanitizeCell($alat->kategori?->nama_kategori ?? '-'),
                    $this->sanitizeCell(ucfirst(str_replace('_', ' ', (string) $alat->kondisi))),
                    $tarifCell,
                    $stokTotal,
                    $stokTersedia,
                    (int) ($alat->units_disewa_count ?? 0),
                    (int) ($alat->units_dipinjam_count ?? 0),
                    (int) ($alat->units_maintenance_count ?? 0),
                    (int) ($alat->units_rusak_count ?? 0),
                    (int) ($alat->units_hilang_count ?? 0),
                    $terpakai,
                    $this->sanitizeCell($alat->satuan ?: 'unit'),
                ];
            });
        }

        if ($this->jenisLaporan === 'peminjaman') {
            return $this->rows->values()->map(function ($pinjam, int $index) {
                $items = $pinjam->detailPeminjamans
                    ->map(fn ($d) => ($d->peralatan?->nama_alat ?? 'Alat').' ('.$d->jumlah.')')
                    ->implode(', ');

                $unitCodes = $pinjam->detailPeminjamans
                    ->flatMap(fn ($d) => $d->detailUnits->map(fn ($du) => $du->unitPeralatan?->kode_unit)->filter())
                    ->values();
                $unitSummary = $this->formatUnitCodes($unitCodes, 10);

                $totalUnit = (int) $pinjam->detailPeminjamans->sum('jumlah');
                $pjText = ! empty($pinjam->penanggung_jawab_nama)
                    ? $pinjam->penanggung_jawab_nama.(! empty($pinjam->penanggung_jawab_kode) ? ' ('.$pinjam->penanggung_jawab_kode.')' : '')
                    : '-';

                return [
                    $index + 1,
                    $this->sanitizeCell($pinjam->kode_peminjaman),
                    $this->sanitizeCell($pinjam->nama_kegiatan),
                    $this->sanitizeCell($pjText),
                    $this->sanitizeCell($pinjam->user?->name ?? '-'),
                    $this->sanitizeCell($pinjam->tanggal_pinjam?->format('Y-m-d') ?? '-'),
                    $this->sanitizeCell($pinjam->tanggal_kembali?->format('Y-m-d') ?? ($pinjam->tanggal_kembali_rencana?->format('Y-m-d') ?? '-')),
                    $this->sanitizeCell($items !== '' ? $items : '-'),
                    $this->sanitizeCell($unitSummary),
                    $totalUnit,
                    $this->sanitizeCell(ucfirst((string) $pinjam->status)),
                ];
            });
        }

        // penyewaan publik
        $statusPemasukanSah = $this->summary['status_pemasukan_sah'] ?? ['disetujui', 'berjalan', 'selesai'];

        return $this->rows->values()->map(function ($sewa, int $index) use ($statusPemasukanSah) {
            $items = $sewa->detailPenyewaans
                ->map(fn ($d) => ($d->peralatan?->nama_alat ?? 'Alat').' ('.$d->jumlah.')')
                ->implode(', ');

            $unitCodes = $sewa->detailPenyewaans
                ->flatMap(fn ($d) => $d->detailUnits->map(fn ($du) => $du->unitPeralatan?->kode_unit)->filter())
                ->values();
            $unitSummary = $this->formatUnitCodes($unitCodes, 10);

            $isPemasukanSah = in_array((string) $sewa->status, $statusPemasukanSah, true);
            $nominalPengajuan = (float) ($sewa->total_biaya ?? 0);

            if (! $isPemasukanSah) {
                $pembayaranLabel = '-';
                $diterima = 0.0;
                $sisa = 0.0;
                $dendaEfektif = 0.0;
            } elseif ($sewa->status === 'selesai' || $sewa->status_pembayaran === 'lunas') {
                $pembayaranLabel = 'Lunas';
                $diterima = $nominalPengajuan;
                $sisa = 0.0;
                $dendaEfektif = (float) ($sewa->denda ?? 0);
            } elseif ($sewa->status_pembayaran === 'dp') {
                $pembayaranLabel = 'DP 50%';
                $diterima = min($nominalPengajuan, (float) ($sewa->jumlah_dibayar ?? 0));
                $sisa = max(0.0, $nominalPengajuan - $diterima);
                $dendaEfektif = (float) ($sewa->denda ?? 0);
            } else {
                $pembayaranLabel = 'Belum Bayar';
                $diterima = 0.0;
                $sisa = $nominalPengajuan;
                $dendaEfektif = (float) ($sewa->denda ?? 0);
            }

            $totalUangMasuk = $diterima + $dendaEfektif;

            return [
                $index + 1,
                $this->sanitizeCell($sewa->kode_transaksi),
                $this->sanitizeCell($sewa->user?->name ?? '-'),
                $this->sanitizeCell($items !== '' ? $items : '-'),
                $this->sanitizeCell($unitSummary),
                $this->sanitizeCell($sewa->tanggal_mulai?->format('Y-m-d') ?? '-'),
                $this->sanitizeCell($sewa->tanggal_selesai?->format('Y-m-d') ?? '-'),
                (int) ($sewa->durasi_hari ?? 0),
                $this->sanitizeCell(ucfirst(str_replace('_', ' ', (string) $sewa->status))),
                $pembayaranLabel,
                $isPemasukanSah ? $nominalPengajuan : 0.0,
                $diterima,
                $sisa,
                $dendaEfektif,
                $this->sanitizeCell($isPemasukanSah ? ($sewa->catatan_denda ?? '-') : '-'),
                $totalUangMasuk,
            ];
        });
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        if ($this->jenisLaporan === 'inventaris') {
            return [
                'No',
                'Kode Alat',
                'Nama Alat',
                'Peruntukan',
                'Kategori / Paket',
                'Kondisi',
                'Tarif Harian (Rp)',
                'Stok Total',
                'Tersedia',
                'Disewa',
                'Dipinjam',
                'Maintenance',
                'Rusak',
                'Hilang',
                'Total Keluar / Non-Tersedia',
                'Satuan',
            ];
        }

        if ($this->jenisLaporan === 'peminjaman') {
            return [
                'No',
                'Kode Peminjaman',
                'Nama Kegiatan',
                'Penanggung Jawab',
                'Petugas',
                'Tanggal Pinjam',
                'Tanggal Kembali',
                'Detail Alat',
                'Kode Unit',
                'Total Unit',
                'Status',
            ];
        }

        return [
            'No',
            'Kode Transaksi',
            'Penyewa',
            'Detail Alat',
            'Kode Unit',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Durasi (Hari)',
            'Status',
            'Pembayaran',
            'Total Sewa (Rp)',
            'Sewa Diterima (Rp)',
            'Sisa Belum Lunas (Rp)',
            'Denda (Rp)',
            'Catatan Denda',
            'Total Uang Masuk (Rp)',
        ];
    }

    public function title(): string
    {
        return match ($this->jenisLaporan) {
            'inventaris' => 'Inventaris Stok Akhir',
            'peminjaman' => 'Peminjaman Internal',
            default => 'Penyewaan Publik',
        };
    }

    /**
     * Mencegah Excel formula injection untuk sel bertipe string.
     */
    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Ringkas daftar kode unit fisik agar rapi di kolom Excel.
     *
     * @param  Collection<int, mixed>  $unitCodes
     */
    private function formatUnitCodes(Collection $unitCodes, int $limit = 10): string
    {
        if ($unitCodes->isEmpty()) {
            return '-';
        }

        $shown = $unitCodes->take($limit)->implode(', ');
        $extra = $unitCodes->count() - $limit;

        return $extra > 0 ? $shown." (+{$extra} lainnya)" : $shown;
    }
}
