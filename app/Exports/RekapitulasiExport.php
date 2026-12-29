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
                $terpakai = max(0, (int) $alat->stok_total - (int) $alat->stok_tersedia);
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
                    (int) $alat->stok_total,
                    (int) $alat->stok_tersedia,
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

                $totalUnit = (int) $pinjam->detailPeminjamans->sum('jumlah');

                return [
                    $index + 1,
                    $this->sanitizeCell($pinjam->kode_peminjaman),
                    $this->sanitizeCell($pinjam->nama_kegiatan),
                    $this->sanitizeCell($pinjam->user?->name ?? '-'),
                    $this->sanitizeCell($pinjam->tanggal_pinjam?->format('Y-m-d') ?? '-'),
                    $this->sanitizeCell($pinjam->tanggal_kembali?->format('Y-m-d') ?? ($pinjam->tanggal_kembali_rencana?->format('Y-m-d') ?? '-')),
                    $this->sanitizeCell($items !== '' ? $items : '-'),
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

            $isPemasukanSah = in_array((string) $sewa->status, $statusPemasukanSah, true);
            $nominalPengajuan = (float) ($sewa->total_biaya ?? 0);
            $nominalEfektif = $isPemasukanSah ? $nominalPengajuan : 0.0;
            $dendaEfektif = $isPemasukanSah ? (float) ($sewa->denda ?? 0) : 0.0;
            $totalKeseluruhan = $nominalEfektif + $dendaEfektif;

            return [
                $index + 1,
                $this->sanitizeCell($sewa->kode_transaksi),
                $this->sanitizeCell($sewa->user?->name ?? '-'),
                $this->sanitizeCell($items !== '' ? $items : '-'),
                $this->sanitizeCell($sewa->tanggal_mulai?->format('Y-m-d') ?? '-'),
                $this->sanitizeCell($sewa->tanggal_selesai?->format('Y-m-d') ?? '-'),
                (int) ($sewa->durasi_hari ?? 0),
                $this->sanitizeCell(ucfirst(str_replace('_', ' ', (string) $sewa->status))),
                $nominalPengajuan,
                $nominalEfektif,
                $dendaEfektif,
                $this->sanitizeCell($isPemasukanSah ? ($sewa->catatan_denda ?? '-') : '-'),
                $totalKeseluruhan,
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
                'Stok Tersedia',
                'Unit Keluar / Terpakai',
                'Satuan',
            ];
        }

        if ($this->jenisLaporan === 'peminjaman') {
            return [
                'No',
                'Kode Peminjaman',
                'Nama Kegiatan',
                'Petugas / Peminjam',
                'Tanggal Pinjam',
                'Tanggal Kembali',
                'Detail Alat',
                'Total Unit',
                'Status',
            ];
        }

        return [
            'No',
            'Kode Transaksi',
            'Penyewa',
            'Detail Alat',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Durasi (Hari)',
            'Status',
            'Nominal Pengajuan (Rp)',
            'Total Biaya Efektif (Rp)',
            'Denda (Rp)',
            'Catatan Denda',
            'Total Keseluruhan (Rp)',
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
}
