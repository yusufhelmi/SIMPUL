@extends('layouts.super_admin')

@section('title', 'Detail Verifikasi ' . $penyewaan->kode_transaksi)

@push('styles')
    <style>
        .simpul-inv-thumb {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            border: 1px solid var(--simpul-border);
            background-color: var(--simpul-admin-sidebar-bg);
            overflow: hidden;
            flex-shrink: 0;
        }

        .simpul-inv-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .simpul-modal-content {
            border: 1px solid var(--simpul-border);
            border-radius: 16px;
            background-color: var(--simpul-surface);
        }
    </style>
@endpush

@section('content')
    @php
        $statusBadgeMap = [
            'menunggu_verifikasi' => ['label' => 'Menunggu Verifikasi', 'class' => 'simpul-admin-badge--dipinjam'],
            'disetujui' => ['label' => 'Disetujui', 'class' => 'simpul-admin-badge--dikembalikan'],
            'berjalan' => ['label' => 'Sedang Disewa', 'class' => 'simpul-admin-badge--dikembalikan'],
            'selesai' => ['label' => 'Selesai', 'class' => 'simpul-admin-badge--muted'],
            'ditolak' => ['label' => 'Ditolak', 'class' => 'simpul-admin-badge--rusak'],
            'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'simpul-admin-badge--muted'],
        ];
        $badge = $statusBadgeMap[$penyewaan->status] ?? [
            'label' => ucfirst(str_replace('_', ' ', (string) $penyewaan->status)),
            'class' => 'simpul-admin-badge--muted',
        ];
        $totalAkhir = (float) $penyewaan->total_biaya + (float) $penyewaan->denda;
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb simpul-breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('super_admin.verifikasi.index') }}">Verifikasi Transaksi</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $penyewaan->kode_transaksi }}</li>
        </ol>
    </nav>

    {{-- Header Detail Transaksi --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="simpul-admin-page-title mb-0">{{ $penyewaan->kode_transaksi }}</h1>
                <span class="simpul-admin-badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
            </div>
            <p class="simpul-admin-page-subtitle">
                Diajukan pada {{ $penyewaan->created_at?->format('d M Y H:i') }} WIB
            </p>
        </div>

        <a href="{{ route('super_admin.verifikasi.index') }}" class="btn btn-simpul-outline text-nowrap">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>

    {{-- Banner Alasan Penolakan bila status ditolak --}}
    @if ($penyewaan->status === 'ditolak')
        <div class="alert alert-danger simpul-alert mb-4" role="alert">
            <div class="fw-bold mb-1">
                <i class="bi bi-x-circle-fill me-1"></i> Pengajuan Ini Telah Ditolak
            </div>
            <div>
                <strong>Alasan Penolakan:</strong>
                {{ $penyewaan->alasan_penolakan ?: 'Tidak ada catatan tambahan.' }}
            </div>
        </div>
    @endif

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri: Info Penyewa, Jadwal, dan Tabel Alat --}}
        <div class="col-12 col-lg-8">
            <div class="simpul-admin-table-card p-4 mb-4">
                <h2 class="h6 fw-bold mb-3" style="color: var(--simpul-text);">
                    <i class="bi bi-person-lines-fill me-2" style="color: var(--simpul-primary);"></i>Data Penyewa &amp; Jadwal Sewa
                </h2>

                <div class="row g-3 small">
                    <div class="col-12 col-md-6">
                        <div style="color: var(--simpul-text-muted);">Nama Penyewa</div>
                        <div class="fw-bold" style="color: var(--simpul-text);">{{ $penyewaan->user?->name ?? '-' }}</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div style="color: var(--simpul-text-muted);">Email &amp; No. Telepon</div>
                        <div class="fw-semibold" style="color: var(--simpul-text);">
                            {{ $penyewaan->user?->email ?? '-' }}
                            @if ($penyewaan->user?->no_telp)
                                &middot; {{ $penyewaan->user->no_telp }}
                            @endif
                        </div>
                    </div>

                    @if ($penyewaan->user?->alamat)
                        <div class="col-12">
                            <div style="color: var(--simpul-text-muted);">Alamat Penyewa</div>
                            <div style="color: var(--simpul-text);">{{ $penyewaan->user->alamat }}</div>
                        </div>
                    @endif

                    <div class="col-6 col-md-4">
                        <div style="color: var(--simpul-text-muted);">Tanggal Mulai</div>
                        <div class="fw-bold" style="color: var(--simpul-text);">{{ $penyewaan->tanggal_mulai?->format('d M Y') }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div style="color: var(--simpul-text-muted);">Tanggal Selesai</div>
                        <div class="fw-bold" style="color: var(--simpul-text);">{{ $penyewaan->tanggal_selesai?->format('d M Y') }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div style="color: var(--simpul-text-muted);">Durasi Sewa</div>
                        <div class="fw-bold" style="color: var(--simpul-primary);">{{ $penyewaan->durasi_hari }} Hari</div>
                    </div>

                    @if ($penyewaan->tanggal_kembali_aktual)
                        <div class="col-6 col-md-4">
                            <div style="color: var(--simpul-text-muted);">Tanggal Kembali Aktual</div>
                            <div class="fw-bold" style="color: var(--simpul-text);">{{ $penyewaan->tanggal_kembali_aktual->format('d M Y') }}</div>
                        </div>
                    @endif

                    @if ($penyewaan->verifikator)
                        <div class="col-12 col-md-8">
                            <div style="color: var(--simpul-text-muted);">Petugas Verifikator (<code>verified_by</code>)</div>
                            <div class="fw-bold" style="color: var(--simpul-text);">
                                {{ $penyewaan->verifikator->name }}
                                @if ($penyewaan->verified_at)
                                    <span class="fw-normal" style="color: var(--simpul-text-muted);">
                                        ({{ $penyewaan->verified_at->format('d M Y H:i') }} WIB)
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="col-12">
                        <div style="color: var(--simpul-text-muted);">Tujuan Kegiatan</div>
                        <div class="fw-semibold" style="color: var(--simpul-text);">{{ $penyewaan->tujuan_kegiatan }}</div>
                    </div>

                    @if ($penyewaan->catatan_penyewa)
                        <div class="col-12">
                            <div style="color: var(--simpul-text-muted);">Catatan Penyewa</div>
                            <div style="color: var(--simpul-text);">{{ $penyewaan->catatan_penyewa }}</div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Tabel Detail Alat --}}
            <div class="simpul-admin-table-card">
                <div class="px-4 py-3 border-bottom" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;">
                    <h2 class="h6 fw-bold mb-0" style="color: var(--simpul-text);">
                        <i class="bi bi-box-seam me-2" style="color: var(--simpul-primary);"></i>Rincian Peralatan &amp; Cek Stok
                    </h2>
                </div>

                <div class="table-responsive">
                    <table class="table simpul-admin-table align-middle">
                        <thead>
                            <tr>
                                <th>Alat</th>
                                <th class="text-center">Jumlah Sewa</th>
                                <th class="text-center">Stok Tersedia</th>
                                <th class="text-end">Tarif / Hari</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($penyewaan->detailPenyewaans as $detail)
                                @php
                                    $alat = $detail->peralatan;
                                    $stokTersedia = (int) ($alat?->stok_tersedia ?? 0);
                                    $stokKurang = $penyewaan->status === 'menunggu_verifikasi' && $stokTersedia < (int) $detail->jumlah;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="simpul-inv-thumb">
                                                <img
                                                    src="{{ $alat?->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
                                                    alt="{{ $alat?->nama_alat ?? 'Peralatan' }}"
                                                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                                                >
                                            </div>
                                            <div class="min-w-0">
                                                <div class="fw-bold" style="color: var(--simpul-text);">
                                                    {{ $alat?->nama_alat ?? 'Peralatan' }}
                                                </div>
                                                <div class="small" style="color: var(--simpul-text-muted);">
                                                    {{ $alat?->kode_alat ?? '-' }} &middot; {{ $alat?->kategori?->nama_kategori ?? 'Umum' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-bold text-nowrap">
                                        {{ $detail->jumlah }} unit
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="simpul-admin-badge {{ $stokKurang ? 'simpul-admin-badge--rusak' : 'simpul-admin-badge--dikembalikan' }}">
                                            {{ $stokTersedia }} unit
                                        </span>
                                        @if ($stokKurang)
                                            <div class="small text-danger fw-semibold mt-1">Stok tidak cukup</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        Rp {{ number_format((float) $detail->tarif_harian_satuan, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fw-bold text-nowrap" style="color: var(--simpul-primary);">
                                        Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan Biaya & Aksi Verifikasi --}}
        <div class="col-12 col-lg-4">
            <div class="simpul-admin-summary-card">
                <h2 class="h6 fw-bold mb-3" style="color: var(--simpul-text);">Ringkasan Biaya &amp; Tindakan</h2>

                <div class="simpul-admin-summary-inner mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span style="color: var(--simpul-text-muted);">Total Biaya ({{ $penyewaan->durasi_hari }} hari)</span>
                        <span class="fw-semibold" style="color: var(--simpul-text);">
                            Rp {{ number_format((float) $penyewaan->total_biaya, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span style="color: var(--simpul-text-muted);">Denda</span>
                        <span class="fw-semibold {{ (float) $penyewaan->denda > 0 ? 'text-danger' : '' }}">
                            Rp {{ number_format((float) $penyewaan->denda, 0, ',', '.') }}
                        </span>
                    </div>
                    <hr class="my-2" style="border-color: var(--simpul-callout-border);">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold" style="color: var(--simpul-text);">Total Akhir</span>
                        <span class="fs-5 fw-bold" style="color: var(--simpul-primary);">
                            Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if ($penyewaan->status === 'menunggu_verifikasi')
                    <div class="d-grid gap-2">
                        <form method="POST" action="{{ route('super_admin.verifikasi.approve', $penyewaan) }}" class="m-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-simpul-primary w-100 py-2">
                                <i class="bi bi-check-lg me-1"></i> Setujui
                            </button>
                        </form>

                        <button
                            type="button"
                            class="btn btn-outline-danger w-100 py-2 fw-semibold"
                            style="border-radius: 8px; font-size: 0.84rem;"
                            data-bs-toggle="modal"
                            data-bs-target="#tolakPengajuanModal"
                        >
                            <i class="bi bi-x-lg me-1"></i> Tolak
                        </button>
                    </div>
                @elseif (in_array($penyewaan->status, ['disetujui', 'berjalan'], true))
                    <div class="d-grid gap-2">
                        <button
                            type="button"
                            class="btn btn-simpul-primary w-100 py-2"
                            data-bs-toggle="modal"
                            data-bs-target="#selesaikanTransaksiModal"
                        >
                            <i class="bi bi-check2-all me-1"></i> Selesaikan Penyewaan
                        </button>
                    </div>
                @else
                    <div class="small text-center py-2 px-3 rounded-3" style="background-color: var(--simpul-surface); border: 1px solid var(--simpul-border); color: var(--simpul-text-muted);">
                        Transaksi berstatus <strong>{{ $badge['label'] }}</strong> dan tidak memerlukan tindakan lebih lanjut.
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Tolak Pengajuan --}}
    @if ($penyewaan->status === 'menunggu_verifikasi')
        <div class="modal fade" id="tolakPengajuanModal" tabindex="-1" aria-labelledby="tolakPengajuanModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content simpul-modal-content">
                    <form method="POST" action="{{ route('super_admin.verifikasi.reject', $penyewaan) }}" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="modal-header border-bottom" style="border-color: var(--simpul-callout-border) !important;">
                            <h2 class="modal-title fs-5 fw-bold" id="tolakPengajuanModalLabel" style="color: var(--simpul-text);">
                                Tolak Pengajuan Penyewaan
                            </h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            <p class="small mb-3" style="color: var(--simpul-text-muted);">
                                Masukkan alasan penolakan untuk pengajuan <strong>{{ $penyewaan->kode_transaksi }}</strong> oleh <strong>{{ $penyewaan->user?->name ?? '-' }}</strong>.
                            </p>

                            <label for="alasan_penolakan" class="simpul-form-label">
                                Alasan Penolakan <span class="text-danger">*</span>
                            </label>
                            <textarea
                                id="alasan_penolakan"
                                name="alasan_penolakan"
                                rows="4"
                                class="form-control simpul-form-control @error('alasan_penolakan') is-invalid @enderror"
                                placeholder="Tuliskan alasan penolakan secara jelas..."
                                required
                            >{{ old('alasan_penolakan') }}</textarea>
                            @error('alasan_penolakan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="modal-footer border-top" style="border-color: var(--simpul-callout-border) !important;">
                            <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-danger fw-semibold px-3" style="border-radius: 8px; padding: 0.65rem 1rem; font-size: 0.84rem;">
                                Tolak Pengajuan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Selesaikan Penyewaan --}}
    @if (in_array($penyewaan->status, ['disetujui', 'berjalan'], true))
        <div class="modal fade" id="selesaikanTransaksiModal" tabindex="-1" aria-labelledby="selesaikanTransaksiModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content simpul-modal-content">
                    <div class="modal-header border-bottom" style="border-color: var(--simpul-callout-border) !important;">
                        <h2 class="modal-title fs-5 fw-bold" id="selesaikanTransaksiModalLabel" style="color: var(--simpul-text);">
                            Konfirmasi Penyelesaian
                        </h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2" style="color: var(--simpul-text);">
                            Apakah Anda yakin ingin menyelesaikan transaksi penyewaan ini?
                        </p>
                        <p class="small mb-0" style="color: var(--simpul-text-muted);">
                            Transaksi: <strong>{{ $penyewaan->kode_transaksi }}</strong> ({{ $penyewaan->user?->name ?? '-' }})
                        </p>
                    </div>
                    <div class="modal-footer border-top" style="border-color: var(--simpul-callout-border) !important;">
                        <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <form method="POST" action="{{ route('super_admin.verifikasi.complete', $penyewaan) }}" class="m-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-simpul-primary px-3">
                                Ya / Konfirmasi
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    @if ($errors->has('alasan_penolakan'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('tolakPengajuanModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
            });
        </script>
    @endif
@endpush
