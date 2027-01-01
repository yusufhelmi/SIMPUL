@extends('layouts.super_admin')

@section('title', 'Rekapitulasi & Laporan')

@section('content')
    @php
        $exportParams = array_filter([
            'jenis_laporan' => $jenisLaporan,
            'peruntukan' => ($jenisLaporan === 'inventaris' && ($peruntukan ?? 'semua') !== 'semua') ? $peruntukan : null,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
        ], fn ($value) => $value !== null && $value !== '');

        $statusPenyewaanMap = [
            'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'class' => 'simpul-admin-badge--dipinjam'],
            'disetujui' => ['label' => 'Disetujui', 'class' => 'simpul-admin-badge--dikembalikan'],
            'berjalan' => ['label' => 'Sedang Disewa', 'class' => 'simpul-admin-badge--dikembalikan'],
            'selesai' => ['label' => 'Selesai', 'class' => 'simpul-admin-badge--muted'],
            'ditolak' => ['label' => 'Ditolak', 'class' => 'simpul-admin-badge--rusak'],
            'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'simpul-admin-badge--muted'],
        ];

        $statusPeminjamanMap = [
            'dipinjam' => ['label' => 'Dipinjam', 'class' => 'simpul-admin-badge--dipinjam'],
            'dikembalikan' => ['label' => 'Dikembalikan', 'class' => 'simpul-admin-badge--dikembalikan'],
        ];

        $kondisiMap = [
            'baik' => ['label' => 'Baik', 'class' => 'simpul-admin-badge--dikembalikan'],
            'perlu_perawatan' => ['label' => 'Perlu Perawatan', 'class' => 'simpul-admin-badge--dipinjam'],
            'rusak' => ['label' => 'Rusak', 'class' => 'simpul-admin-badge--rusak'],
        ];
    @endphp

    {{-- Header Halaman & Tombol Cetak / Export (selalu aktif meski data kosong) --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
            <h1 class="simpul-admin-page-title">Rekapitulasi &amp; Laporan</h1>
            <p class="simpul-admin-page-subtitle">
                Lihat ringkasan inventaris stok akhir, penyewaan publik, atau peminjaman internal, lalu ekspor ke PDF atau Excel.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a
                href="{{ route('super_admin.rekapitulasi.export.excel', $exportParams) }}"
                class="btn btn-simpul-outline d-inline-flex align-items-center gap-2 text-nowrap px-3"
            >
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Export Excel</span>
            </a>
            <a
                href="{{ route('super_admin.rekapitulasi.export.pdf', $exportParams) }}"
                class="btn btn-simpul-primary d-inline-flex align-items-center gap-2 text-nowrap px-3"
            >
                <i class="bi bi-file-earmark-pdf"></i>
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    {{-- Card Filter Laporan --}}
    <div class="simpul-admin-table-card p-3 p-md-4 mb-4" style="background-color: var(--simpul-admin-sidebar-bg);">
        <form method="GET" action="{{ route('super_admin.rekapitulasi.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label for="jenis_laporan" class="simpul-form-label">Jenis Rekapitulasi</label>
                <select id="jenis_laporan" name="jenis_laporan" class="form-select simpul-form-control">
                    @foreach ($jenisOptions as $key => $label)
                        <option value="{{ $key }}" @selected($jenisLaporan === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-2 {{ $jenisLaporan !== 'inventaris' ? 'd-none' : '' }}" id="filterPeruntukanWrap">
                <label for="peruntukan" class="simpul-form-label">Peruntukan</label>
                <select id="peruntukan" name="peruntukan" class="form-select simpul-form-control">
                    <option value="semua" @selected(($peruntukan ?? 'semua') === 'semua')>Semua</option>
                    <option value="publik" @selected(($peruntukan ?? 'semua') === 'publik')>Publik</option>
                    <option value="internal" @selected(($peruntukan ?? 'semua') === 'internal')>Internal</option>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label for="tanggal_mulai" class="simpul-form-label">Tanggal Mulai</label>
                <input
                    type="date"
                    id="tanggal_mulai"
                    name="tanggal_mulai"
                    value="{{ $tanggalMulai }}"
                    class="form-control simpul-form-control"
                >
            </div>

            <div class="col-12 col-sm-6 col-md-2">
                <label for="tanggal_akhir" class="simpul-form-label">Tanggal Akhir</label>
                <input
                    type="date"
                    id="tanggal_akhir"
                    name="tanggal_akhir"
                    value="{{ $tanggalAkhir }}"
                    class="form-control simpul-form-control"
                >
            </div>

            <div class="col-12 col-md-2 d-grid">
                <button type="submit" class="btn btn-simpul-primary py-2">
                    Tampilkan
                </button>
            </div>
        </form>
    </div>

    {{-- Kartu Ringkasan Sesuai Jenis Laporan --}}
    @if ($jenisLaporan === 'inventaris' && ($tanggalMulai || $tanggalAkhir))
        <p class="small mb-2" style="color: var(--simpul-text-muted);">
            <i class="bi bi-info-circle me-1"></i>
            Menampilkan peralatan berdasarkan tanggal input data (<code>created_at</code>)
            @if ($tanggalMulai && $tanggalAkhir)
                periode <strong>{{ $tanggalMulai }}</strong> s.d. <strong>{{ $tanggalAkhir }}</strong>.
            @elseif ($tanggalMulai)
                mulai <strong>{{ $tanggalMulai }}</strong>.
            @else
                sampai <strong>{{ $tanggalAkhir }}</strong>.
            @endif
        </p>
    @endif

    <div class="row g-3 mb-4">
        @if ($jenisLaporan === 'inventaris')
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Jenis Alat</p>
                    <p class="simpul-admin-stat-value">{{ $summary['total_jenis'] ?? 0 }}</p>
                    <p class="simpul-admin-stat-caption">Item terdaftar pada filter ini</p>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Stok Keseluruhan</p>
                    <p class="simpul-admin-stat-value">{{ $summary['total_stok'] ?? 0 }}</p>
                    <p class="simpul-admin-stat-caption">Akumulasi stok total</p>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Stok Tersedia</p>
                    <p class="simpul-admin-stat-value simpul-admin-stat-value--green">{{ $summary['total_tersedia'] ?? 0 }}</p>
                    <p class="simpul-admin-stat-caption">Siap disewakan / dipinjam</p>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Unit Keluar / Non-Tersedia</p>
                    <p class="simpul-admin-stat-value">{{ $summary['total_terpakai'] ?? 0 }}</p>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <span class="simpul-admin-badge simpul-admin-badge--dipinjam" style="font-size: 0.65rem; padding: 0.14rem 0.45rem;">Sewa: {{ $summary['total_disewa'] ?? 0 }}</span>
                        <span class="simpul-admin-badge simpul-admin-badge--dipinjam" style="font-size: 0.65rem; padding: 0.14rem 0.45rem;">Pinjam: {{ $summary['total_dipinjam'] ?? 0 }}</span>
                        <span class="simpul-admin-badge simpul-admin-badge--muted" style="font-size: 0.65rem; padding: 0.14rem 0.45rem;">Mnt: {{ $summary['total_maintenance'] ?? 0 }}</span>
                        <span class="simpul-admin-badge simpul-admin-badge--rusak" style="font-size: 0.65rem; padding: 0.14rem 0.45rem;">Rusak: {{ $summary['total_rusak'] ?? 0 }}</span>
                        <span class="simpul-admin-badge simpul-admin-badge--rusak" style="font-size: 0.65rem; padding: 0.14rem 0.45rem;">Hilang: {{ $summary['total_hilang'] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        @elseif ($jenisLaporan === 'peminjaman')
            <div class="col-12 col-md-4">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Transaksi Internal</p>
                    <p class="simpul-admin-stat-value">{{ $summary['total_transaksi'] ?? 0 }}</p>
                    <p class="simpul-admin-stat-caption">Pada periode terpilih</p>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Unit Dipinjam</p>
                    <p class="simpul-admin-stat-value">{{ $summary['total_unit'] ?? 0 }}</p>
                    <p class="simpul-admin-stat-caption">Seluruh unit peralatan keluar</p>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Rincian Status</p>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <span class="simpul-admin-badge simpul-admin-badge--dipinjam">
                            Dipinjam: {{ $summary['sedang_dipinjam'] ?? 0 }}
                        </span>
                        <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">
                            Dikembalikan: {{ $summary['dikembalikan'] ?? 0 }}
                        </span>
                    </div>
                </div>
            </div>
        @else
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Transaksi Sewa</p>
                    <p class="simpul-admin-stat-value">{{ $summary['total_transaksi'] ?? 0 }}</p>
                    @if (! empty($summary['status_counts']))
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            @foreach ($summary['status_counts'] as $stKey => $stCount)
                                @php
                                    $stMeta = $statusPenyewaanMap[$stKey] ?? ['label' => ucfirst(str_replace('_', ' ', $stKey)), 'class' => 'simpul-admin-badge--muted'];
                                @endphp
                                <span class="simpul-admin-badge {{ $stMeta['class'] }}" style="font-size: 0.68rem; padding: 0.2rem 0.55rem;">
                                    {{ $stMeta['label'] }}: {{ $stCount }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <p class="simpul-admin-stat-caption">Pada periode terpilih</p>
                    @endif
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Pemasukan Sewa (Diterima)</p>
                    <p class="simpul-admin-stat-value fs-4">Rp {{ number_format((float) ($summary['total_diterima'] ?? $summary['total_nilai'] ?? 0), 0, ',', '.') }}</p>
                    <p class="simpul-admin-stat-caption">Termasuk DP 50% yang sudah diterima</p>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Sisa Belum Lunas</p>
                    <p class="simpul-admin-stat-value fs-4">Rp {{ number_format((float) ($summary['total_sisa'] ?? 0), 0, ',', '.') }}</p>
                    <p class="simpul-admin-stat-caption">Piutang sisa DP aktif</p>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="simpul-admin-stat-card">
                    <p class="simpul-admin-stat-label">Total Denda</p>
                    <p class="simpul-admin-stat-value fs-4">Rp {{ number_format((float) ($summary['total_denda'] ?? 0), 0, ',', '.') }}</p>
                    <p class="simpul-admin-stat-caption">Dari transaksi pemasukan sah</p>
                </div>
            </div>
        @endif
    </div>

    {{-- Tabel Rekapitulasi --}}
    <div class="simpul-admin-table-card">
        <div class="table-responsive">
            <table class="table simpul-admin-table align-middle">
                @if ($jenisLaporan === 'inventaris')
                    <thead>
                        <tr>
                            <th>Kode Alat</th>
                            <th>Nama Alat</th>
                            <th>Peruntukan</th>
                            <th>Kategori / Paket</th>
                            <th>Kondisi</th>
                            <th class="text-end">Harga Sewa</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">Tersedia</th>
                            <th class="text-center">Rincian Status Unit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $alat)
                            @php
                                $kondisi = $kondisiMap[$alat->kondisi] ?? [
                                    'label' => ucfirst(str_replace('_', ' ', (string) $alat->kondisi)),
                                    'class' => 'simpul-admin-badge--muted',
                                ];
                                $satuanLabel = $alat->satuan ?: 'unit';
                                $isInternal = ($alat->peruntukan ?? 'publik') === 'internal';
                                $hasUnitsRow = (int) ($alat->units_total_count ?? 0) > 0;
                                $rowTotal = $hasUnitsRow ? (int) $alat->units_total_count : (int) $alat->stok_total;
                                $rowTersedia = $hasUnitsRow ? (int) $alat->units_tersedia_count : (int) $alat->stok_tersedia;
                                $rDisewa = (int) ($alat->units_disewa_count ?? 0);
                                $rDipinjam = (int) ($alat->units_dipinjam_count ?? 0);
                                $rMnt = (int) ($alat->units_maintenance_count ?? 0);
                                $rRusak = (int) ($alat->units_rusak_count ?? 0);
                                $rHilang = (int) ($alat->units_hilang_count ?? 0);
                            @endphp
                            <tr>
                                <td><code>{{ $alat->kode_alat }}</code></td>
                                <td class="fw-semibold">{{ $alat->nama_alat }}</td>
                                <td>
                                    @if ($isInternal)
                                        <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Internal</span>
                                    @else
                                        <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Publik</span>
                                    @endif
                                </td>
                                <td>{{ $alat->kategori?->nama_kategori ?? '-' }}</td>
                                <td>
                                    <span class="simpul-admin-badge {{ $kondisi['class'] }}">{{ $kondisi['label'] }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($isInternal)
                                        —
                                    @elseif ($alat->tarif_harian === null || (float) $alat->tarif_harian <= 0)
                                        <span class="small" style="color: var(--simpul-text-muted);">Belum ditentukan</span>
                                    @else
                                        Rp {{ number_format((float) $alat->tarif_harian, 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">{{ $rowTotal }} {{ $satuanLabel }}</td>
                                <td class="text-center fw-bold text-nowrap {{ $rowTersedia <= 0 ? 'text-danger' : '' }}">{{ $rowTersedia }} {{ $satuanLabel }}</td>
                                <td class="text-center">
                                    @if ($rDisewa + $rDipinjam + $rMnt + $rRusak + $rHilang > 0)
                                        <div class="d-flex flex-wrap justify-content-center gap-1" style="font-size: 0.7rem;">
                                            @if ($rDisewa > 0)<span class="simpul-admin-badge simpul-admin-badge--dipinjam">Sewa: {{ $rDisewa }}</span>@endif
                                            @if ($rDipinjam > 0)<span class="simpul-admin-badge simpul-admin-badge--dipinjam">Pinjam: {{ $rDipinjam }}</span>@endif
                                            @if ($rMnt > 0)<span class="simpul-admin-badge simpul-admin-badge--muted">Mnt: {{ $rMnt }}</span>@endif
                                            @if ($rRusak > 0)<span class="simpul-admin-badge simpul-admin-badge--rusak">Rusak: {{ $rRusak }}</span>@endif
                                            @if ($rHilang > 0)<span class="simpul-admin-badge simpul-admin-badge--rusak">Hilang: {{ $rHilang }}</span>@endif
                                        </div>
                                    @else
                                        <span class="small text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="simpul-empty-icon mx-auto"><i class="bi bi-file-earmark-bar-graph"></i></div>
                                    <p class="fw-semibold mb-0" style="color: var(--simpul-text);">Data rekapitulasi tidak ditemukan</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                @elseif ($jenisLaporan === 'peminjaman')
                    <thead>
                        <tr>
                            <th>Kode Pinjam</th>
                            <th>Kegiatan</th>
                            <th>Penanggung Jawab</th>
                            <th>Petugas</th>
                            <th>Periode Pinjam</th>
                            <th>Item Alat</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $pinjam)
                            @php
                                $badge = $statusPeminjamanMap[$pinjam->status] ?? [
                                    'label' => ucfirst((string) $pinjam->status),
                                    'class' => 'simpul-admin-badge--muted',
                                ];
                                $itemText = $pinjam->detailPeminjamans
                                    ->map(fn ($d) => ($d->peralatan?->nama_alat ?? 'Alat').' ('.$d->jumlah.')')
                                    ->implode(', ');
                                $pinjamUnitCodes = $pinjam->detailPeminjamans
                                    ->flatMap(fn ($d) => $d->detailUnits->map(fn ($du) => $du->unitPeralatan?->kode_unit)->filter())
                                    ->values();
                                $pinjamUnitStr = $pinjamUnitCodes->isNotEmpty()
                                    ? $pinjamUnitCodes->take(6)->implode(', ').($pinjamUnitCodes->count() > 6 ? ' (+'.($pinjamUnitCodes->count() - 6).' lainnya)' : '')
                                    : '';
                                $pjText = ! empty($pinjam->penanggung_jawab_nama)
                                    ? $pinjam->penanggung_jawab_nama.(! empty($pinjam->penanggung_jawab_kode) ? ' ('.$pinjam->penanggung_jawab_kode.')' : '')
                                    : '-';
                            @endphp
                            <tr>
                                <td><code>{{ $pinjam->kode_peminjaman }}</code></td>
                                <td class="fw-semibold">{{ $pinjam->nama_kegiatan }}</td>
                                <td class="small">{{ $pjText }}</td>
                                <td>{{ $pinjam->user?->name ?? '-' }}</td>
                                <td class="text-nowrap">
                                    {{ $pinjam->tanggal_pinjam?->format('Y-m-d') }}
                                    s.d.
                                    {{ $pinjam->tanggal_kembali?->format('Y-m-d') ?? ($pinjam->tanggal_kembali_rencana?->format('Y-m-d') ?? '-') }}
                                </td>
                                <td style="max-width: 260px;">
                                    <div>{{ $itemText !== '' ? $itemText : '-' }}</div>
                                    @if ($pinjamUnitStr !== '')
                                        <div class="small text-muted font-monospace mt-1" style="font-size: 0.71rem;">Unit: {{ $pinjamUnitStr }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="simpul-admin-badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="simpul-empty-icon mx-auto"><i class="bi bi-file-earmark-bar-graph"></i></div>
                                    <p class="fw-semibold mb-0" style="color: var(--simpul-text);">Data rekapitulasi tidak ditemukan</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                @else
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Penyewa</th>
                            <th>Periode</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Total Sewa</th>
                            <th class="text-end">Diterima</th>
                            <th class="text-end">Sisa</th>
                            <th class="text-end">Denda</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $statusPemasukanSah = $summary['status_pemasukan_sah'] ?? ['disetujui', 'berjalan', 'selesai'];
                        @endphp
                        @forelse ($rows as $sewa)
                            @php
                                $badge = $statusPenyewaanMap[$sewa->status] ?? [
                                    'label' => ucfirst(str_replace('_', ' ', (string) $sewa->status)),
                                    'class' => 'simpul-admin-badge--muted',
                                ];
                                $isPemasukanSah = in_array((string) $sewa->status, $statusPemasukanSah, true);
                                $nominalPengajuan = (float) ($sewa->total_biaya ?? 0);
                                if (! $isPemasukanSah) {
                                    $bayarBadge = ['label' => '-', 'class' => 'simpul-admin-badge--muted'];
                                    $diterima = 0.0;
                                    $sisa = 0.0;
                                    $dendaNominal = 0.0;
                                } elseif ($sewa->status === 'selesai' || $sewa->status_pembayaran === 'lunas') {
                                    $bayarBadge = ['label' => 'Lunas', 'class' => 'simpul-admin-badge--dikembalikan'];
                                    $diterima = $nominalPengajuan;
                                    $sisa = 0.0;
                                    $dendaNominal = (float) ($sewa->denda ?? 0);
                                } elseif ($sewa->status_pembayaran === 'dp') {
                                    $bayarBadge = ['label' => 'DP 50%', 'class' => 'simpul-admin-badge--dipinjam'];
                                    $diterima = min($nominalPengajuan, (float) ($sewa->jumlah_dibayar ?? 0));
                                    $sisa = max(0.0, $nominalPengajuan - $diterima);
                                    $dendaNominal = (float) ($sewa->denda ?? 0);
                                } else {
                                    $bayarBadge = ['label' => 'Belum Bayar', 'class' => 'simpul-admin-badge--rusak'];
                                    $diterima = 0.0;
                                    $sisa = $nominalPengajuan;
                                    $dendaNominal = (float) ($sewa->denda ?? 0);
                                }
                            @endphp
                            <tr>
                                <td>
                                    <code>#{{ $sewa->kode_transaksi }}</code>
                                    @php
                                        $sewaUnitCodes = $sewa->detailPenyewaans
                                            ->flatMap(fn ($d) => $d->detailUnits->map(fn ($du) => $du->unitPeralatan?->kode_unit)->filter())
                                            ->values();
                                    @endphp
                                    @if ($sewaUnitCodes->isNotEmpty())
                                        <div class="small text-muted font-monospace" style="font-size: 0.68rem;">
                                            {{ $sewaUnitCodes->take(5)->implode(', ') }}@if ($sewaUnitCodes->count() > 5) (+{{ $sewaUnitCodes->count() - 5 }})@endif
                                        </div>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ $sewa->user?->name ?? '-' }}</td>
                                <td class="text-nowrap small">
                                    {{ $sewa->tanggal_mulai?->format('Y-m-d') }} s.d. {{ $sewa->tanggal_selesai?->format('Y-m-d') }}
                                </td>
                                <td>
                                    <span class="simpul-admin-badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                </td>
                                <td>
                                    @if ($isPemasukanSah)
                                        <span class="simpul-admin-badge {{ $bayarBadge['class'] }}">{{ $bayarBadge['label'] }}</span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($isPemasukanSah)
                                        <span class="fw-semibold">Rp {{ number_format($nominalPengajuan, 0, ',', '.') }}</span>
                                    @else
                                        <div class="fw-semibold" style="color: var(--simpul-text-muted);">Rp 0</div>
                                        @if ($nominalPengajuan > 0)
                                            <div class="small text-decoration-line-through" style="color: var(--simpul-text-placeholder); font-size: 0.72rem;">
                                                Rp {{ number_format($nominalPengajuan, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end text-nowrap fw-semibold text-success">
                                    Rp {{ number_format($diterima, 0, ',', '.') }}
                                </td>
                                <td class="text-end text-nowrap {{ $sisa > 0 ? 'fw-semibold text-danger' : 'text-muted' }}">
                                    Rp {{ number_format($sisa, 0, ',', '.') }}
                                </td>
                                <td class="text-end text-nowrap" style="max-width: 170px;">
                                    @if ($isPemasukanSah && $dendaNominal > 0)
                                        <div class="fw-semibold text-danger">Rp {{ number_format($dendaNominal, 0, ',', '.') }}</div>
                                        @if (! empty($sewa->catatan_denda))
                                            <div class="small text-muted text-wrap" style="font-size: 0.72rem;">{{ $sewa->catatan_denda }}</div>
                                        @endif
                                    @else
                                        <span style="color: var(--simpul-text-muted);">Rp 0</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="simpul-empty-icon mx-auto"><i class="bi bi-file-earmark-bar-graph"></i></div>
                                    <p class="fw-semibold mb-0" style="color: var(--simpul-text);">Data rekapitulasi tidak ditemukan</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        @php
                            $totalDiterimaPeriode = (float) ($summary['total_diterima'] ?? $summary['total_nilai'] ?? 0);
                            $totalSisaPeriode = (float) ($summary['total_sisa'] ?? 0);
                            $totalDendaPeriode = (float) ($summary['total_denda'] ?? 0);
                            $totalKeseluruhanPeriode = (float) ($summary['total_keseluruhan'] ?? ($totalDiterimaPeriode + $totalDendaPeriode));
                        @endphp
                        <tfoot>
                            <tr style="background-color: var(--simpul-admin-sidebar-bg);">
                                <td colspan="8" class="py-2 px-4 fw-semibold" style="color: var(--simpul-text-muted);">
                                    Total Pemasukan Sewa (Diterima)
                                </td>
                                <td class="text-end py-2 px-4 fw-semibold text-nowrap text-success">
                                    Rp {{ number_format($totalDiterimaPeriode, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr style="background-color: var(--simpul-admin-sidebar-bg);">
                                <td colspan="8" class="py-2 px-4 fw-semibold" style="color: var(--simpul-text-muted);">
                                    Total Sisa Belum Lunas
                                </td>
                                <td class="text-end py-2 px-4 fw-semibold text-nowrap {{ $totalSisaPeriode > 0 ? 'text-danger' : 'text-muted' }}">
                                    Rp {{ number_format($totalSisaPeriode, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr style="background-color: var(--simpul-admin-sidebar-bg);">
                                <td colspan="8" class="py-2 px-4 fw-semibold" style="color: var(--simpul-text-muted);">
                                    Total Denda
                                </td>
                                <td class="text-end py-2 px-4 fw-semibold text-nowrap {{ $totalDendaPeriode > 0 ? 'text-danger' : '' }}">
                                    Rp {{ number_format($totalDendaPeriode, 0, ',', '.') }}
                                </td>
                            </tr>
                            <tr style="background-color: var(--simpul-admin-sidebar-bg);">
                                <td colspan="8" class="fw-bold py-3 px-4" style="color: var(--simpul-text);">
                                    Total Uang Masuk Keseluruhan (Sewa Diterima + Denda)
                                </td>
                                <td class="text-end fw-bold py-3 px-4 text-nowrap" style="color: var(--simpul-primary); font-size: 1rem;">
                                    Rp {{ number_format($totalKeseluruhanPeriode, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                @endif
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const jenisSelect = document.getElementById('jenis_laporan');
            const peruntukanWrap = document.getElementById('filterPeruntukanWrap');
            if (!jenisSelect || !peruntukanWrap) return;

            const togglePeruntukan = () => {
                peruntukanWrap.classList.toggle('d-none', jenisSelect.value !== 'inventaris');
            };
            jenisSelect.addEventListener('change', togglePeruntukan);
            togglePeruntukan();
        });
    </script>
@endpush
