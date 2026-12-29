@extends('layouts.app')

@section('title', 'Riwayat Transaksi Penyewaan')

@section('content')
    @php
        $statusMap = [
            'menunggu_verifikasi' => ['class' => 'text-bg-warning', 'label' => 'Menunggu Verifikasi'],
            'disetujui' => ['class' => 'text-bg-info', 'label' => 'Disetujui'],
            'berjalan' => ['class' => 'text-bg-primary', 'label' => 'Sedang Disewa'],
            'selesai' => ['class' => 'text-bg-success', 'label' => 'Selesai'],
            'ditolak' => ['class' => 'text-bg-danger', 'label' => 'Ditolak'],
            'dibatalkan' => ['class' => 'text-bg-secondary', 'label' => 'Dibatalkan'],
        ];
    @endphp

    {{-- Header & Bilah Filter --}}
    <section class="simpul-catalog-hero mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="simpul-catalog-title">Riwayat Transaksi Penyewaan</h1>
                <p class="simpul-catalog-subtitle">
                    Pantau status pengajuan sewa alat Anda dan lihat rincian biaya serta durasi penyewaan.
                </p>
            </div>
            <a href="{{ route('public.katalog.index') }}" class="btn btn-simpul-primary px-3 py-2 text-nowrap">
                <i class="bi bi-plus-circle me-1"></i>
                Ajukan Sewa Baru
            </a>
        </div>

        <form method="GET" action="{{ route('public.riwayat.index') }}" class="simpul-filter-bar">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-md-6 col-lg-5">
                    <div class="simpul-search-group">
                        <i class="bi bi-search simpul-search-icon"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            class="form-control simpul-form-control"
                            placeholder="Cari kode transaksi atau tujuan kegiatan..."
                            aria-label="Cari kode transaksi atau tujuan kegiatan"
                        >
                    </div>
                </div>

                <div class="col-12 col-md-4 col-lg-4">
                    <select name="status" class="form-select simpul-form-control" aria-label="Filter status">
                        <option value="">Semua Status</option>
                        @foreach ($statusMap as $key => $meta)
                            <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>
                                {{ $meta['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-2 col-lg-3 d-flex justify-content-md-end gap-2">
                    <button type="submit" class="btn btn-simpul-primary px-3 py-2 flex-fill flex-md-grow-0 text-nowrap">
                        <i class="bi bi-search me-1"></i>Cari / Filter
                    </button>
                    @if (request()->filled('search') || request()->filled('status'))
                        <a href="{{ route('public.riwayat.index') }}" class="btn-simpul-outline px-3 py-2 flex-fill flex-md-grow-0">
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    @if ($totalSemuaTransaksi === 0)
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-receipt"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Belum ada riwayat transaksi penyewaan</h2>
            <p class="text-muted small mb-3">
                Anda belum pernah mengajukan penyewaan peralatan. Mulai pilih alat yang tersedia di katalog.
            </p>
            <a href="{{ route('public.katalog.index') }}" class="btn btn-simpul-primary px-4">
                <i class="bi bi-grid me-1"></i>
                Lihat Katalog Alat
            </a>
        </div>
    @elseif ($penyewaans->isEmpty())
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-search"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Data riwayat transaksi tidak ditemukan</h2>
            <p class="text-muted small mb-3">
                Tidak ada transaksi yang cocok dengan kata kunci atau filter status yang Anda pilih.
            </p>
            <a href="{{ route('public.riwayat.index') }}" class="btn btn-simpul-primary px-4">
                Reset Filter
            </a>
        </div>
    @else
        {{-- Tampilan Tabel Desktop --}}
        <div class="d-none d-md-block simpul-auth-card p-0 overflow-hidden" style="max-width: none;">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--simpul-hero-bg);">
                        <tr class="small text-uppercase" style="color: var(--simpul-text-muted); font-size: 0.75rem;">
                            <th class="ps-4 py-3">Kode &amp; Pengajuan</th>
                            <th class="py-3">Peralatan</th>
                            <th class="py-3">Jadwal Sewa</th>
                            <th class="py-3">Total Biaya</th>
                            <th class="py-3">Status</th>
                            <th class="pe-4 py-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($penyewaans as $item)
                            @php
                                $badge = $statusMap[$item->status] ?? ['class' => 'text-bg-secondary', 'label' => $item->status];
                                $details = $item->detailPenyewaans;
                                $firstAlat = $details->first()?->peralatan?->nama_alat ?? 'Peralatan';
                                $extraCount = max(0, $details->count() - 1);
                            @endphp
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold small" style="color: var(--simpul-primary);">{{ $item->kode_transaksi }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ $item->created_at?->format('d/m/Y H:i') }}
                                    </div>
                                </td>
                                <td class="py-3">
                                    <div class="fw-semibold small" style="color: var(--simpul-text);">{{ $firstAlat }}</div>
                                    @if ($extraCount > 0)
                                        <div class="text-muted" style="font-size: 0.75rem;">+ {{ $extraCount }} alat lainnya</div>
                                    @else
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $item->tujuan_kegiatan }}</div>
                                    @endif
                                </td>
                                <td class="py-3">
                                    <div class="small fw-medium" style="color: var(--simpul-text);">
                                        {{ $item->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $item->tanggal_selesai?->format('d/m/Y') }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $item->durasi_hari }} Hari</div>
                                </td>
                                <td class="py-3">
                                    <div class="fw-bold small" style="color: var(--simpul-primary);">
                                        Rp {{ number_format($item->total_biaya, 0, ',', '.') }}
                                    </div>
                                    @if ((float) $item->denda > 0)
                                        <div class="text-danger fw-semibold" style="font-size: 0.74rem;">
                                            + Denda: Rp {{ number_format($item->denda, 0, ',', '.') }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            Total: Rp {{ number_format((float) $item->total_biaya + (float) $item->denda, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3">
                                    <span class="badge rounded-pill {{ $badge['class'] }} px-3 py-2" style="font-size: 0.73rem;">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="pe-4 py-3 text-end">
                                    <a href="{{ route('public.riwayat.show', $item->kode_transaksi) }}" class="btn-simpul-outline btn-sm px-3 py-1">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tampilan Kartu Mobile --}}
        <div class="d-md-none d-flex flex-column gap-3">
            @foreach ($penyewaans as $item)
                @php
                    $badge = $statusMap[$item->status] ?? ['class' => 'text-bg-secondary', 'label' => $item->status];
                    $details = $item->detailPenyewaans;
                    $firstAlat = $details->first()?->peralatan?->nama_alat ?? 'Peralatan';
                    $extraCount = max(0, $details->count() - 1);
                @endphp
                <div class="simpul-auth-card p-3" style="max-width: none;">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold small" style="color: var(--simpul-primary);">{{ $item->kode_transaksi }}</div>
                            <div class="text-muted" style="font-size: 0.73rem;">{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                        </div>
                        <span class="badge rounded-pill {{ $badge['class'] }} px-2 py-1" style="font-size: 0.7rem;">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <div class="small fw-semibold mb-1" style="color: var(--simpul-text);">
                        {{ $firstAlat }}
                        @if ($extraCount > 0)
                            <span class="text-muted fw-normal">(+ {{ $extraCount }} alat lainnya)</span>
                        @endif
                    </div>

                    <div class="text-muted mb-2" style="font-size: 0.76rem;">
                        <i class="bi bi-calendar3 me-1"></i>
                        {{ $item->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $item->tanggal_selesai?->format('d/m/Y') }} ({{ $item->durasi_hari }} Hari)
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: var(--simpul-callout-border) !important;">
                        <div>
                            <div class="fw-bold small" style="color: var(--simpul-primary);">
                                Rp {{ number_format($item->total_biaya, 0, ',', '.') }}
                            </div>
                            @if ((float) $item->denda > 0)
                                <div class="text-danger fw-semibold" style="font-size: 0.72rem;">
                                    + Denda: Rp {{ number_format($item->denda, 0, ',', '.') }}
                                </div>
                                <div class="text-muted" style="font-size: 0.7rem;">
                                    Total: Rp {{ number_format((float) $item->total_biaya + (float) $item->denda, 0, ',', '.') }}
                                </div>
                            @endif
                        </div>

                        <a href="{{ route('public.riwayat.show', $item->kode_transaksi) }}" class="btn-simpul-outline btn-sm px-3 py-1">
                            Detail
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($penyewaans->hasPages())
            <div class="d-flex justify-content-center mt-4 pt-2 simpul-pagination">
                {{ $penyewaans->withQueryString()->links() }}
            </div>
        @endif
    @endif
@endsection
