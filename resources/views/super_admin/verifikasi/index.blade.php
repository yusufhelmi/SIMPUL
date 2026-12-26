@extends('layouts.super_admin')

@section('title', 'Verifikasi Transaksi')

@push('styles')
    <style>
        .simpul-status-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .simpul-status-tab {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.48rem 0.95rem;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--simpul-text-muted);
            background-color: var(--simpul-surface);
            border: 1px solid var(--simpul-input-border);
            transition: all 0.15s ease;
        }

        .simpul-status-tab:hover {
            border-color: var(--simpul-primary);
            color: var(--simpul-primary);
        }

        .simpul-status-tab.active {
            background-color: var(--simpul-primary);
            border-color: var(--simpul-primary);
            color: #FFFFFF;
        }

        .simpul-status-tab .badge-count {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.12rem 0.48rem;
            border-radius: 999px;
            background-color: rgba(67, 36, 6, 0.12);
            color: var(--simpul-primary);
            line-height: 1.25;
        }

        .simpul-status-tab.active .badge-count {
            background-color: rgba(255, 255, 255, 0.28);
            color: #FFFFFF;
        }
    </style>
@endpush

@section('content')
    @php
        $tabs = [
            'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'count' => $countMenunggu],
            'disetujui' => ['label' => 'Disetujui', 'count' => $countDisetujui],
            'selesai' => ['label' => 'Selesai', 'count' => $countSelesaiTotal],
            'ditolak' => ['label' => 'Ditolak', 'count' => $countDitolak],
            'semua' => ['label' => 'Semua', 'count' => null],
        ];

        $statusBadgeMap = [
            'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'class' => 'simpul-admin-badge--dipinjam'],
            'disetujui' => ['label' => 'Disetujui', 'class' => 'simpul-admin-badge--dikembalikan'],
            'berjalan' => ['label' => 'Sedang Disewa', 'class' => 'simpul-admin-badge--dikembalikan'],
            'selesai' => ['label' => 'Selesai', 'class' => 'simpul-admin-badge--muted'],
            'ditolak' => ['label' => 'Ditolak', 'class' => 'simpul-admin-badge--rusak'],
            'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'simpul-admin-badge--muted'],
        ];

        $emptyMessages = [
            'menunggu_verifikasi' => 'Tidak ada pengajuan penyewaan yang menunggu verifikasi',
            'disetujui' => 'Belum ada transaksi penyewaan yang berstatus disetujui saat ini.',
            'selesai' => 'Belum ada transaksi penyewaan yang selesai.',
            'ditolak' => 'Belum ada pengajuan penyewaan yang ditolak.',
            'semua' => 'Belum ada data transaksi penyewaan publik.',
        ];
    @endphp

    {{-- Header Halaman --}}
    <div class="mb-4">
        <h1 class="simpul-admin-page-title">Proses Pengajuan Penyewaan Publik</h1>
        <p class="simpul-admin-page-subtitle">
            Verifikasi ketersediaan stok secara real-time sebelum menyetujui pengajuan sewa, serta selesaikan transaksi saat alat dikembalikan.
        </p>
    </div>

    {{-- Kartu Statistik Ringkas --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <p class="simpul-admin-stat-label">Menunggu Verifikasi</p>
                <p class="simpul-admin-stat-value">{{ $countMenunggu }}</p>
                <p class="simpul-admin-stat-caption">Perlu tinjauan pengurus</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <p class="simpul-admin-stat-label">Sewa Aktif (Disetujui)</p>
                <p class="simpul-admin-stat-value">{{ $countDisetujui }}</p>
                <p class="simpul-admin-stat-caption">Alat sedang di penyewa</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <p class="simpul-admin-stat-label">Transaksi Selesai</p>
                <p class="simpul-admin-stat-value simpul-admin-stat-value--green">{{ $countSelesaiBulanIni }}</p>
                <p class="simpul-admin-stat-caption">Bulan berjalan</p>
            </div>
        </div>
    </div>

    {{-- Tab Status & Pencarian --}}
    <div class="simpul-admin-table-card p-3 mb-3">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
            <div class="simpul-status-tabs" role="tablist" aria-label="Filter status transaksi">
                @foreach ($tabs as $key => $tab)
                    <a
                        href="{{ route('super_admin.verifikasi.index', array_filter(['status' => $key, 'q' => $search !== '' ? $search : null])) }}"
                        class="simpul-status-tab {{ $status === $key ? 'active' : '' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        @if (($tab['count'] ?? 0) > 0)
                            <span class="badge-count">{{ $tab['count'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('super_admin.verifikasi.index') }}" class="d-flex gap-2" style="min-width: 260px;">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="simpul-search-group flex-grow-1">
                    <i class="bi bi-search simpul-search-icon"></i>
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="form-control simpul-form-control py-2"
                        placeholder="Cari kode atau nama penyewa..."
                    >
                </div>
                <button type="submit" class="btn btn-simpul-primary px-3 py-2 text-nowrap">
                    Cari
                </button>
                @if ($search !== '')
                    <a
                        href="{{ route('super_admin.verifikasi.index', ['status' => $status]) }}"
                        class="btn btn-simpul-outline px-3 py-2"
                        title="Reset pencarian"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- Tabel Daftar Pengajuan & Penyewaan --}}
    <div class="simpul-admin-table-card">
        <div class="px-3 px-md-4 py-3 border-bottom" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;">
            <h2 class="h6 fw-bold mb-0" style="color: var(--simpul-text);">
                Daftar Pengajuan &amp; Penyewaan Publik
            </h2>
        </div>

        <div class="table-responsive">
            <table class="table simpul-admin-table align-middle">
                <thead>
                    <tr>
                        <th>Penyewa</th>
                        <th>Item Alat</th>
                        <th>Tanggal &amp; Biaya</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($penyewaans as $item)
                        @php
                            $badge = $statusBadgeMap[$item->status] ?? [
                                'label' => ucfirst(str_replace('_', ' ', (string) $item->status)),
                                'class' => 'simpul-admin-badge--muted',
                            ];

                            $ringkasanAlat = $item->detailPenyewaans
                                ->map(fn ($d) => ($d->peralatan?->nama_alat ?? 'Alat').' ('.$d->jumlah.')')
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold" style="color: var(--simpul-text);">{{ $item->user?->name ?? '-' }}</div>
                                <div class="small" style="color: var(--simpul-text-muted);">
                                    <code>{{ $item->kode_transaksi }}</code>
                                    @if ($item->user?->no_telp)
                                        &middot; {{ $item->user->no_telp }}
                                    @endif
                                </div>
                            </td>
                            <td style="max-width: 280px;">
                                <div class="small" style="color: var(--simpul-text);">
                                    {{ $ringkasanAlat !== '' ? $ringkasanAlat : '-' }}
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <div class="small" style="color: var(--simpul-text-muted);">
                                    {{ $item->tanggal_mulai?->format('d M Y') }} – {{ $item->tanggal_selesai?->format('d M Y') }}
                                    ({{ $item->durasi_hari }} hari)
                                </div>
                                <div class="fw-bold" style="color: var(--simpul-primary);">
                                    Rp {{ number_format((float) $item->total_biaya, 0, ',', '.') }}
                                </div>
                            </td>
                            <td>
                                <span class="simpul-admin-badge {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a
                                    href="{{ route('super_admin.verifikasi.show', $item) }}"
                                    class="btn btn-simpul-outline btn-sm px-3"
                                >
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <div class="simpul-empty-icon mx-auto">
                                    <i class="bi bi-clipboard-check"></i>
                                </div>
                                <p class="fw-semibold mb-1" style="color: var(--simpul-text);">
                                    @if ($search !== '')
                                        Tidak ditemukan transaksi untuk pencarian "{{ $search }}".
                                    @else
                                        {{ $emptyMessages[$status] ?? 'Tidak ada data transaksi.' }}
                                    @endif
                                </p>
                                @if ($search !== '')
                                    <a href="{{ route('super_admin.verifikasi.index', ['status' => $status]) }}" class="btn btn-simpul-outline btn-sm mt-2">
                                        Reset Pencarian
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($penyewaans->hasPages())
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 px-3 py-3 border-top simpul-pagination" style="border-color: var(--simpul-callout-border) !important;">
                <small style="color: var(--simpul-text-muted);">
                    Menampilkan {{ $penyewaans->firstItem() }}–{{ $penyewaans->lastItem() }} dari {{ $penyewaans->total() }} transaksi
                </small>
                {{ $penyewaans->links() }}
            </div>
        @endif
    </div>
@endsection
