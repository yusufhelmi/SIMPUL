<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan {{ $jenisLabel }} — SIMPUL</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 14mm 14mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #231810;
            margin: 0;
            padding: 0;
            line-height: 1.4;
        }

        .header {
            border-bottom: 2px solid #432406;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .brand {
            font-size: 18px;
            font-weight: bold;
            color: #432406;
            margin: 0 0 2px 0;
            letter-spacing: 0.5px;
        }

        .subtitle {
            font-size: 10px;
            color: #6E5D53;
            margin: 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9.5px;
        }

        .meta-table td {
            padding: 3px 0;
            vertical-align: top;
        }

        .meta-label {
            width: 130px;
            color: #6E5D53;
            font-weight: bold;
        }

        .summary-box {
            background-color: #FBF2EB;
            border: 1px solid #E4D9D3;
            padding: 8px 12px;
            margin-bottom: 14px;
            font-size: 9.5px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }

        .data-table th {
            background-color: #432406;
            color: #FFFFFF;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #432406;
            font-weight: bold;
        }

        .data-table td {
            padding: 6px 8px;
            border: 1px solid #E4D9D3;
            vertical-align: top;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #FAF6F0;
        }

        .data-table tfoot td {
            background-color: #FBF2EB;
            font-weight: bold;
            border: 1px solid #E4D9D3;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .footer {
            margin-top: 22px;
            font-size: 8.5px;
            color: #6E5D53;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">SIMPUL</p>
        <p class="subtitle">Sistem Inventaris dan Manajemen Peralatan Untuk Logistik Sanggar</p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Jenis Laporan</td>
            <td>: <strong>{{ $jenisLabel }}</strong>
                @if ($jenisLaporan === 'inventaris' && isset($peruntukan) && $peruntukan !== 'semua')
                    ({{ ucfirst($peruntukan) }})
                @endif
            </td>
        </tr>
        <tr>
            <td class="meta-label">Periode Tanggal</td>
            <td>:
                @if ($tanggalMulai && $tanggalAkhir)
                    {{ $tanggalMulai }} s.d. {{ $tanggalAkhir }}
                @elseif ($tanggalMulai)
                    Mulai {{ $tanggalMulai }}
                @elseif ($tanggalAkhir)
                    Sampai {{ $tanggalAkhir }}
                @else
                    Semua Periode
                @endif
            </td>
        </tr>
        <tr>
            <td class="meta-label">Waktu Cetak</td>
            <td>: {{ $printedAt ?? now()->format('d/m/Y H:i') }} WIB</td>
        </tr>
    </table>

    <div class="summary-box">
        @if ($jenisLaporan === 'inventaris')
            <strong>Ringkasan:</strong>
            Total Jenis Alat: {{ $summary['total_jenis'] ?? 0 }} |
            Total Stok Keseluruhan: {{ $summary['total_stok'] ?? 0 }} unit |
            Total Stok Tersedia: {{ $summary['total_tersedia'] ?? 0 }} unit |
            Unit Keluar / Terpakai: {{ $summary['total_terpakai'] ?? 0 }} unit
        @elseif ($jenisLaporan === 'peminjaman')
            <strong>Ringkasan:</strong>
            Total Transaksi: {{ $summary['total_transaksi'] ?? 0 }} |
            Total Unit Dipinjam: {{ $summary['total_unit'] ?? 0 }} unit |
            Dipinjam: {{ $summary['sedang_dipinjam'] ?? 0 }} |
            Dikembalikan: {{ $summary['dikembalikan'] ?? 0 }}
        @else
            <strong>Ringkasan:</strong>
            Total Transaksi: {{ $summary['total_transaksi'] ?? 0 }} |
            Total Nilai Sewa: Rp {{ number_format((float) ($summary['total_nilai'] ?? 0), 0, ',', '.') }} |
            Total Denda: Rp {{ number_format((float) ($summary['total_denda'] ?? 0), 0, ',', '.') }}
        @endif
    </div>

    <table class="data-table">
        @if ($jenisLaporan === 'inventaris')
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th>Kode</th>
                    <th>Nama Alat</th>
                    <th>Peruntukan</th>
                    <th>Kategori / Paket</th>
                    <th>Kondisi</th>
                    <th class="text-right">Tarif / Hari</th>
                    <th class="text-center">Stok Total</th>
                    <th class="text-center">Tersedia</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $index => $alat)
                    @php
                        $satuanLabel = $alat->satuan ?: 'unit';
                        $isInternal = ($alat->peruntukan ?? 'publik') === 'internal';
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $alat->kode_alat }}</td>
                        <td>{{ $alat->nama_alat }}</td>
                        <td>{{ $isInternal ? 'Internal' : 'Publik' }}</td>
                        <td>{{ $alat->kategori?->nama_kategori ?? '-' }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', (string) $alat->kondisi)) }}</td>
                        <td class="text-right">
                            @if ($isInternal)
                                -
                            @elseif ($alat->tarif_harian === null || (float) $alat->tarif_harian <= 0)
                                Belum ditentukan
                            @else
                                Rp {{ number_format((float) $alat->tarif_harian, 0, ',', '.') }}
                            @endif
                        </td>
                        <td class="text-center">{{ $alat->stok_total }} {{ $satuanLabel }}</td>
                        <td class="text-center">{{ $alat->stok_tersedia }} {{ $satuanLabel }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">Data rekapitulasi tidak ditemukan</td>
                    </tr>
                @endforelse
            </tbody>
        @elseif ($jenisLaporan === 'peminjaman')
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th>Kode Pinjam</th>
                    <th>Kegiatan</th>
                    <th>Petugas</th>
                    <th>Periode Pinjam</th>
                    <th>Item Alat</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $index => $pinjam)
                    @php
                        $itemText = $pinjam->detailPeminjamans
                            ->map(fn ($d) => ($d->peralatan?->nama_alat ?? 'Alat').' ('.$d->jumlah.')')
                            ->implode(', ');
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $pinjam->kode_peminjaman }}</td>
                        <td>{{ $pinjam->nama_kegiatan }}</td>
                        <td>{{ $pinjam->user?->name ?? '-' }}</td>
                        <td>
                            {{ $pinjam->tanggal_pinjam?->format('Y-m-d') }}
                            s.d.
                            {{ $pinjam->tanggal_kembali?->format('Y-m-d') ?? ($pinjam->tanggal_kembali_rencana?->format('Y-m-d') ?? '-') }}
                        </td>
                        <td>{{ $itemText !== '' ? $itemText : '-' }}</td>
                        <td>{{ ucfirst((string) $pinjam->status) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">Data rekapitulasi tidak ditemukan</td>
                    </tr>
                @endforelse
            </tbody>
        @else
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No</th>
                    <th>ID Transaksi</th>
                    <th>Penyewa</th>
                    <th>Periode Sewa</th>
                    <th>Status</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $index => $sewa)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>#{{ $sewa->kode_transaksi }}</td>
                        <td>{{ $sewa->user?->name ?? '-' }}</td>
                        <td>{{ $sewa->tanggal_mulai?->format('Y-m-d') }} s.d. {{ $sewa->tanggal_selesai?->format('Y-m-d') }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', (string) $sewa->status)) }}</td>
                        <td class="text-right">Rp {{ number_format((float) $sewa->total_biaya, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">Data rekapitulasi tidak ditemukan</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="5">Total Nilai Transaksi Periode Ini</td>
                        <td class="text-right">Rp {{ number_format((float) ($summary['total_nilai'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        @endif
    </table>

    <div class="footer">
        Dicetak otomatis oleh sistem SIMPUL pada {{ $printedAt ?? now()->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>
