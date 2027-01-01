@extends($layout)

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
            <a href="{{ route($routePrefix.'.return.form') }}" class="btn-simpul-outline py-2 px-3">
                <i class="bi bi-box-arrow-in-left"></i>
                <span>Catat Pengembalian</span>
            </a>
            <a href="{{ route($routePrefix.'.create') }}" class="btn btn-simpul-primary py-2 px-3 text-center">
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
    @php
        $hasActiveFilter = request()->filled('search') || request()->filled('tanggal') || request()->filled('status');
    @endphp
    <section>
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-3">
            <h2 class="simpul-admin-section-title">Riwayat Peminjaman &amp; Pengembalian</h2>

            <form method="GET" action="{{ route($routePrefix.'.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                <div class="simpul-search-group" style="min-width: 220px;">
                    <i class="bi bi-search simpul-search-icon" style="font-size: 0.85rem;"></i>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        class="form-control simpul-admin-filter-input ps-4"
                        placeholder="Cari kegiatan, kode, atau alat..."
                        aria-label="Cari kegiatan, kode, atau alat"
                    >
                </div>

                <input
                    type="date"
                    name="tanggal"
                    value="{{ request('tanggal') }}"
                    class="form-control simpul-admin-filter-input"
                    style="width: auto; min-width: 150px;"
                    aria-label="Filter tanggal"
                >

                <select
                    name="status"
                    class="form-select simpul-admin-filter-input"
                    style="width: auto; min-width: 150px;"
                    aria-label="Filter status peminjaman"
                >
                    <option value="">Semua Status</option>
                    <option value="dipinjam" {{ request('status') === 'dipinjam' ? 'selected' : '' }}>Dipinjam</option>
                    <option value="dikembalikan" {{ request('status') === 'dikembalikan' ? 'selected' : '' }}>Dikembalikan</option>
                </select>

                <button type="submit" class="btn-simpul-outline py-2 px-3" style="font-size: 0.82rem;">
                    <i class="bi bi-funnel"></i>
                    <span>Filter</span>
                </button>

                @if ($hasActiveFilter)
                    <a href="{{ route($routePrefix.'.index') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold px-2" style="color: var(--simpul-accent);">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="simpul-admin-table-card">
            <div class="table-responsive">
                <table class="table simpul-admin-table">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Penanggung Jawab</th>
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

                                $tglPinjam = $item->tanggal_pinjam?->format('d-m-Y') ?? '—';
                                $tglKembali = $item->tanggal_kembali?->format('d-m-Y') ?? '—';
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold" style="color: var(--simpul-text);">{{ $item->nama_kegiatan }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $item->kode_peminjaman }}</div>
                                </td>
                                <td>
                                    @if (! empty($item->penanggung_jawab_nama))
                                        <div class="fw-semibold small" style="color: var(--simpul-text);">{{ $item->penanggung_jawab_nama }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $item->penanggung_jawab_kode ?: '-' }}</div>
                                    @else
                                        <span class="small text-muted">-</span>
                                    @endif
                                </td>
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
                                        @php
                                            $totalBaris = $details->count();
                                            $barisSelesai = $details->filter(fn ($d) => (int) $d->jumlah_dikembalikan >= (int) $d->jumlah)->count();
                                            $adaProgresKembali = (int) $details->sum('jumlah_dikembalikan') > 0;
                                        @endphp
                                        <div class="d-inline-flex flex-wrap align-items-center gap-1">
                                            <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Dipinjam</span>
                                            @if ($adaProgresKembali)
                                                <span class="simpul-admin-badge simpul-admin-badge--muted">
                                                    Sebagian ({{ $barisSelesai }}/{{ $totalBaris }})
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route($routePrefix.'.show', $item) }}" class="simpul-admin-detail-link">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    @if ($totalSemuaRiwayat === 0)
                                        <div class="simpul-empty-icon mx-auto mb-3">
                                            <i class="bi bi-arrow-left-right"></i>
                                        </div>
                                        <div class="fw-bold mb-1" style="color: var(--simpul-text);">
                                            Belum ada riwayat peminjaman internal
                                        </div>
                                        <p class="small text-muted mb-3">
                                            Catat peminjaman peralatan latihan pertama Anda untuk mulai memantau sirkulasi alat.
                                        </p>
                                        <a href="{{ route($routePrefix.'.create') }}" class="btn btn-simpul-primary px-4 py-2">
                                            <i class="bi bi-plus-lg me-1"></i>
                                            Catat Peminjaman
                                        </a>
                                    @else
                                        <div class="simpul-empty-icon mx-auto mb-3">
                                            <i class="bi bi-search"></i>
                                        </div>
                                        <div class="fw-bold mb-1" style="color: var(--simpul-text);">
                                            Tidak ada riwayat yang cocok dengan filter
                                        </div>
                                        <p class="small text-muted mb-3">
                                            Coba ubah kata kunci pencarian, tanggal, atau status peminjaman yang dipilih.
                                        </p>
                                        <a href="{{ route($routePrefix.'.index') }}" class="btn-simpul-outline px-4 py-2">
                                            Reset Filter
                                        </a>
                                    @endif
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
