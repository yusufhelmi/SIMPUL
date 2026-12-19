@extends('layouts.admin')

@section('title', 'Detail Peminjaman ' . $peminjaman->kode_peminjaman)

@section('content')
    {{-- Baris Atas --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
        <a href="{{ route('admin.peminjaman.index') }}" class="simpul-back-link mt-0 fw-semibold">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Peminjaman Internal</span>
        </a>

        @if ($peminjaman->status === 'dipinjam')
            <a
                href="{{ route('admin.peminjaman.return.form', ['peminjaman_id' => $peminjaman->id]) }}"
                class="btn btn-simpul-primary px-4 py-2 text-nowrap"
            >
                <i class="bi bi-box-arrow-in-left me-1"></i>
                <span>Catat Pengembalian</span>
            </a>
        @endif
    </div>

    {{-- Kartu Header Informasi Transaksi --}}
    <div class="simpul-auth-card p-3 p-md-4 mb-4" style="max-width: none;">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <div class="small fw-semibold mb-1" style="color: var(--simpul-accent);">
                    {{ $peminjaman->kode_peminjaman }}
                </div>
                <h1 class="simpul-admin-page-title mb-0" style="font-size: 1.55rem;">
                    {{ $peminjaman->nama_kegiatan }}
                </h1>
            </div>

            @if ($peminjaman->status === 'dikembalikan')
                <span class="simpul-admin-badge simpul-admin-badge--dikembalikan px-3 py-2" style="font-size: 0.82rem;">
                    Dikembalikan
                </span>
            @else
                <span class="simpul-admin-badge simpul-admin-badge--dipinjam px-3 py-2" style="font-size: 0.82rem;">
                    Dipinjam
                </span>
            @endif
        </div>

        <div class="row g-3 small pt-3 border-top" style="border-color: var(--simpul-callout-border) !important;">
            <div class="col-6 col-md-3">
                <div class="text-muted mb-1">Dicatat Oleh</div>
                <div class="fw-bold" style="color: var(--simpul-text);">{{ $peminjaman->user?->name ?? '—' }}</div>
            </div>

            <div class="col-6 col-md-3">
                <div class="text-muted mb-1">Tanggal Pinjam</div>
                <div class="fw-bold" style="color: var(--simpul-text);">
                    {{ $peminjaman->tanggal_pinjam?->format('d-m-Y') ?? '—' }}
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="text-muted mb-1">Rencana Kembali</div>
                <div class="fw-bold" style="color: var(--simpul-text);">
                    {{ $peminjaman->tanggal_kembali_rencana?->format('d-m-Y') ?? '—' }}
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="text-muted mb-1">Tanggal Kembali Aktual</div>
                <div class="fw-bold" style="color: var(--simpul-text);">
                    {{ $peminjaman->tanggal_kembali?->format('d-m-Y') ?? '—' }}
                </div>
            </div>
        </div>

        @if (! empty($peminjaman->keterangan))
            <div class="mt-3 pt-3 border-top" style="border-color: var(--simpul-callout-border) !important;">
                <div class="small text-muted mb-1">Keterangan</div>
                <p class="small mb-0" style="color: var(--simpul-text); white-space: pre-line;">{{ $peminjaman->keterangan }}</p>
            </div>
        @endif
    </div>

    {{-- Kartu Tabel Daftar Alat Dipinjam --}}
    <section class="mb-4">
        <h2 class="simpul-admin-section-title mb-3" style="font-size: 1.2rem;">Daftar Alat Dipinjam</h2>

        <div class="simpul-admin-table-card">
            <div class="table-responsive">
                <table class="table simpul-admin-table">
                    <thead>
                        <tr>
                            <th>Kode &amp; Nama Alat</th>
                            <th>Kategori</th>
                            <th class="text-center">Dipinjam</th>
                            <th class="text-center">Kembali / Sisa</th>
                            <th>Kondisi Terakhir</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peminjaman->detailPeminjamans as $detail)
                            @php
                                $alat = $detail->peralatan;
                                $sisa = max(0, $detail->jumlah - $detail->jumlah_dikembalikan);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold" style="color: var(--simpul-text);">
                                        {{ $alat?->nama_alat ?? 'Peralatan' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $alat?->kode_alat ?? '-' }}
                                    </div>
                                    @if (! empty($detail->catatan_kondisi))
                                        <div
                                            class="mt-2 p-2 rounded-2 small"
                                            style="background-color: var(--simpul-admin-sidebar-bg); color: var(--simpul-text-muted); white-space: pre-line; font-size: 0.75rem;"
                                        >{{ $detail->catatan_kondisi }}</div>
                                    @endif
                                </td>
                                <td style="color: var(--simpul-text-muted);">
                                    {{ $alat?->kategori?->nama_kategori ?? 'Umum' }}
                                </td>
                                <td class="text-center fw-semibold">{{ $detail->jumlah }} unit</td>
                                <td class="text-center">
                                    <span class="fw-semibold text-success">{{ $detail->jumlah_dikembalikan }}</span>
                                    <span class="text-muted">/</span>
                                    <span class="fw-semibold {{ $sisa > 0 ? 'text-danger' : 'text-muted' }}">{{ $sisa }}</span>
                                </td>
                                <td>
                                    @if ($detail->kondisi_kembali === 'baik')
                                        <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Baik</span>
                                    @elseif ($detail->kondisi_kembali === 'rusak')
                                        <span class="simpul-admin-badge simpul-admin-badge--rusak">Rusak</span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($sisa > 0)
                                        <a
                                            href="{{ route('admin.peminjaman.return.form', ['detail_id' => $detail->id]) }}"
                                            class="btn-simpul-outline py-1 px-3"
                                            style="font-size: 0.78rem;"
                                        >
                                            Kembalikan
                                        </a>
                                    @else
                                        <span class="small fw-semibold text-success">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Kartu Tindak Lanjut Maintenance Terkait (hanya tampil jika ada) --}}
    @if ($peminjaman->maintenanceAlats->isNotEmpty())
        <section>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="simpul-admin-section-title" style="font-size: 1.2rem;">
                    Tindak Lanjut Maintenance Terkait
                </h2>
                @if (Route::has('admin.maintenance.index'))
                    <a href="{{ route('admin.maintenance.index') }}" class="simpul-admin-detail-link">
                        Lihat Semua Maintenance <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                @endif
            </div>

            <div class="simpul-admin-table-card">
                <div class="table-responsive">
                    <table class="table simpul-admin-table">
                        <thead>
                            <tr>
                                <th>Kode Maintenance</th>
                                <th>Nama Alat</th>
                                <th class="text-center">Jumlah</th>
                                <th>Deskripsi Kerusakan</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($peminjaman->maintenanceAlats as $mnt)
                                <tr>
                                    <td class="fw-bold" style="color: var(--simpul-primary);">
                                        <a href="{{ route('admin.maintenance.index', ['edit' => $mnt->id]) }}" class="text-decoration-none" style="color: inherit;">
                                            {{ $mnt->kode_maintenance }}
                                        </a>
                                    </td>
                                    <td class="fw-semibold">{{ $mnt->peralatan?->nama_alat ?? 'Peralatan' }}</td>
                                    <td class="text-center">{{ $mnt->jumlah }} unit</td>
                                    <td style="color: var(--simpul-text-muted);">{{ $mnt->deskripsi_kerusakan }}</td>
                                    <td class="text-end text-nowrap">
                                        @if ($mnt->status_kondisi === 'selesai_diperbaiki')
                                            <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Selesai Diperbaiki</span>
                                        @elseif ($mnt->status_kondisi === 'sedang_diperbaiki')
                                            <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Sedang Diperbaiki</span>
                                        @else
                                            <span class="simpul-admin-badge simpul-admin-badge--rusak">Rusak</span>
                                        @endif
                                        <a href="{{ route('admin.maintenance.index', ['edit' => $mnt->id]) }}" class="simpul-admin-detail-link ms-2">
                                            Kelola
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
@endsection
