@extends('layouts.admin')

@section('title', 'Keluar Masuk Alat Internal')

@section('content')
    {{-- Header Halaman --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="simpul-admin-page-title">Keluar Masuk Alat Internal</h1>
            <p class="simpul-admin-page-subtitle">
                Catat sirkulasi peminjaman latihan internal instruktur. Stok katalog publik otomatis tersinkronisasi real-time.
            </p>
        </div>

        <div class="simpul-admin-header-actions">
            <a href="{{ route('admin.peminjaman.return.form') }}" class="btn-simpul-outline py-2 px-3">
                <i class="bi bi-box-arrow-in-left"></i>
                <span>Catat Pengembalian</span>
            </a>
            <a href="{{ route('admin.peminjaman.create') }}" class="btn btn-simpul-primary py-2 px-3 text-center">
                <i class="bi bi-plus-lg me-1"></i>
                <span>Catat Peminjaman</span>
            </a>
        </div>
    </div>

    {{-- 3 Kartu Ringkasan Angka --}}
    <div class="row g-3 mb-4 pb-1">
        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <div class="simpul-admin-stat-label">Sedang Dipinjam Internal</div>
                <div class="simpul-admin-stat-value">{{ $sedangDipinjam }}</div>
                <p class="simpul-admin-stat-caption">Kegiatan latihan aktif</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <div class="simpul-admin-stat-label">Total Unit Keluar</div>
                <div class="simpul-admin-stat-value">{{ $totalUnitKeluar }}</div>
                <p class="simpul-admin-stat-caption">Mengurangi stok publik sementara</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <div class="simpul-admin-stat-label">Dikembalikan Bulan Ini</div>
                <div class="simpul-admin-stat-value simpul-admin-stat-value--green">{{ $dikembalikanBulanIni }}</div>
                <p class="simpul-admin-stat-caption">Selesai &amp; stok kembali</p>
            </div>
        </div>
    </div>

    {{-- Bagian Riwayat Peminjaman & Pengembalian --}}
    <section>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <h2 class="simpul-admin-section-title">Riwayat Peminjaman &amp; Pengembalian</h2>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <input
                    type="date"
                    class="form-control simpul-admin-filter-input"
                    style="width: auto; min-width: 160px;"
                    aria-label="Filter tanggal"
                >
                <select
                    class="form-select simpul-admin-filter-input"
                    style="width: auto; min-width: 155px;"
                    aria-label="Filter status peminjaman"
                >
                    <option value="">Semua Status</option>
                    <option value="dipinjam">Dipinjam</option>
                    <option value="dikembalikan">Dikembalikan</option>
                </select>
            </div>
        </div>

        <div class="simpul-admin-table-card">
            <div class="table-responsive">
                <table class="table simpul-admin-table">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Alat Dipinjam</th>
                            <th>Tgl Pinjam / Kembali</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($peminjamans as $item)
                            @php
                                $details = $item->detailPeminjamans;
                                $firstDetail = $details->first();
                                $firstNamaAlat = $firstDetail?->peralatan?->nama_alat ?? 'Peralatan';
                                $firstJumlah = $firstDetail?->jumlah ?? 0;
                                $firstKembali = $firstDetail?->jumlah_dikembalikan ?? 0;
                                $extraCount = max(0, $details->count() - 1);

                                $tglPinjam = $item->tanggal_pinjam?->format('Y-m-d') ?? '—';
                                $tglKembali = $item->tanggal_kembali?->format('Y-m-d') ?? '—';
                            @endphp
                            <tr>
                                <td class="fw-bold">{{ $item->nama_kegiatan }}</td>
                                <td style="color: var(--simpul-text-muted);">
                                    {{ $firstNamaAlat }} ({{ $firstJumlah }} unit{!! $firstKembali > 0 && $firstKembali < $firstJumlah ? ' &bull; kembali ' . $firstKembali : '' !!})@if ($extraCount > 0), <span class="fw-medium">+ {{ $extraCount }} alat lain</span>@endif
                                </td>
                                <td class="text-nowrap">
                                    {{ $tglPinjam }} &nbsp;/&nbsp; {{ $tglKembali }}
                                </td>
                                <td>
                                    @if ($item->status === 'dikembalikan')
                                        <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Dikembalikan</span>
                                    @else
                                        <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Dipinjam</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="#" class="simpul-admin-detail-link">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="simpul-empty-icon mx-auto mb-3">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </div>
                                    <div class="fw-bold mb-1" style="color: var(--simpul-text);">
                                        Belum ada riwayat peminjaman internal
                                    </div>
                                    <p class="small text-muted mb-3">
                                        Catat peminjaman peralatan latihan pertama Anda menggunakan tombol <strong>+ Catat Peminjaman</strong>.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($peminjamans->hasPages())
            <div class="d-flex justify-content-end mt-3 simpul-pagination">
                {{ $peminjamans->withQueryString()->links() }}
            </div>
        @endif
    </section>
@endsection
