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

        .simpul-unit-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 0.3rem;
            max-height: 82px;
            overflow-y: auto;
        }

        .simpul-unit-chip {
            font-family: var(--bs-font-monospace);
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.14rem 0.45rem;
            border-radius: 6px;
            border: 1px solid var(--simpul-border);
            background-color: var(--simpul-admin-sidebar-bg);
            color: var(--simpul-primary);
            white-space: nowrap;
        }

        .simpul-unit-chip--rusak {
            border-color: #f1aeb5;
            background-color: #f8d7da;
            color: #842029;
        }

        .simpul-unit-chip--hilang {
            border-color: #f1aeb5;
            background-color: #f8d7da;
            color: #842029;
            text-decoration: line-through;
        }

        .simpul-unit-picker-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(112px, 1fr));
            gap: 0.35rem;
            max-height: 180px;
            overflow-y: auto;
            padding: 0.5rem;
            border-radius: 8px;
            background-color: var(--simpul-surface);
            border: 1px solid var(--simpul-border);
        }

        .simpul-unit-check-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.28rem 0.45rem;
            border-radius: 6px;
            border: 1px solid var(--simpul-border);
            font-family: var(--bs-font-monospace);
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            background-color: var(--simpul-surface);
        }

        .simpul-unit-check-item:has(input:checked) {
            background-color: #f4ebe2;
            border-color: var(--simpul-primary);
            color: var(--simpul-primary);
        }

        .simpul-unit-return-list {
            max-height: 250px;
            overflow-y: auto;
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
        $biayaSewa = (float) ($penyewaan->total_biaya ?? 0);
        $dendaTerlambat = (float) ($penyewaan->denda_keterlambatan ?? 0);
        $dendaRusak = (float) ($penyewaan->denda_kerusakan ?? 0);
        $totalDenda = (float) ($penyewaan->denda ?? 0);
        $totalAkhir = $biayaSewa + $totalDenda;
        $sudahDibayar = (float) ($penyewaan->jumlah_dibayar ?? 0);
        $sisaSewa = $penyewaan->sisa_tagihan_sewa;
        $statusBayar = (string) ($penyewaan->status_pembayaran ?? 'belum_bayar');
        $skemaBayar = (string) ($penyewaan->skema_pembayaran ?? 'lunas');
        $nominalDpHitung = (float) ceil($biayaSewa * 0.5);
        $statusBayarBadge = match ($statusBayar) {
            'lunas' => ['label' => 'Lunas', 'class' => 'simpul-admin-badge--dikembalikan'],
            'dp' => ['label' => 'DP 50%', 'class' => 'simpul-admin-badge--dipinjam'],
            default => ['label' => 'Belum Bayar', 'class' => 'simpul-admin-badge--rusak'],
        };
        $isApproveValidation = old('form_type') === 'approve_dp';
        $isPelunasanValidation = old('form_type') === 'pelunasan';
        $isCompleteValidation = old('form_type') === 'complete_denda';
        $isUpdateDendaValidation = old('form_type') === 'update_denda';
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
                                                @if ($detail->detailUnits->isNotEmpty())
                                                    <div class="simpul-unit-chips mt-2">
                                                        @foreach ($detail->detailUnits as $du)
                                                            @php
                                                                $uKode = $du->unitPeralatan?->kode_unit ?? ('#'.$du->unit_peralatan_id);
                                                                $uKondisi = $du->kondisi_kembali;
                                                                $chipClass = match ($uKondisi) {
                                                                    'rusak' => 'simpul-unit-chip--rusak',
                                                                    'hilang' => 'simpul-unit-chip--hilang',
                                                                    default => '',
                                                                };
                                                                $chipTitle = $uKondisi
                                                                    ? 'Kondisi kembali: '.ucfirst($uKondisi).($du->catatan_kembali ? ' — '.$du->catatan_kembali : '')
                                                                    : 'Unit disewa';
                                                            @endphp
                                                            <span class="simpul-unit-chip {{ $chipClass }}" title="{{ $chipTitle }}">
                                                                {{ $uKode }}
                                                                @if ($uKondisi === 'rusak')
                                                                    (R)
                                                                @elseif ($uKondisi === 'hilang')
                                                                    (H)
                                                                @endif
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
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
                        <span style="color: var(--simpul-text-muted);">Total Denda</span>
                        <span class="fw-semibold {{ $totalDenda > 0 ? 'text-danger' : '' }}">
                            Rp {{ number_format($totalDenda, 0, ',', '.') }}
                        </span>
                    </div>
                    @if ($totalDenda > 0)
                        <div class="ps-2 mb-2" style="border-left: 2px solid var(--simpul-callout-border); font-size: 0.76rem; color: var(--simpul-text-muted);">
                            <div class="d-flex justify-content-between">
                                <span>&bull; Denda Keterlambatan</span>
                                <span>Rp {{ number_format($dendaTerlambat, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>&bull; Denda Kerusakan / Hilang</span>
                                <span>Rp {{ number_format($dendaRusak, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endif
                    @if (! empty($penyewaan->catatan_denda))
                        <div class="small mb-2 p-2 rounded-2" style="background-color: var(--simpul-admin-sidebar-bg); color: var(--simpul-text-muted); font-size: 0.76rem;">
                            <strong style="color: var(--simpul-text);">Catatan Denda:</strong> {{ $penyewaan->catatan_denda }}
                        </div>
                    @endif
                    <hr class="my-2" style="border-color: var(--simpul-callout-border);">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold" style="color: var(--simpul-text);">Total Keseluruhan</span>
                        <span class="fs-5 fw-bold" style="color: var(--simpul-primary);">
                            Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                {{-- Ringkasan Pembayaran, Jaminan & Kwitansi --}}
                <div class="simpul-admin-summary-inner mb-3 small">
                    <div class="fw-bold mb-2" style="color: var(--simpul-text);">
                        <i class="bi bi-wallet2 me-1"></i>Pembayaran &amp; Jaminan
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="color: var(--simpul-text-muted);">Skema</span>
                        <span class="fw-semibold">{{ $skemaBayar === 'dp' ? 'DP 50%' : 'Lunas 100%' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="color: var(--simpul-text-muted);">Status Bayar</span>
                        <span class="simpul-admin-badge {{ $statusBayarBadge['class'] }}">{{ $statusBayarBadge['label'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="color: var(--simpul-text-muted);">Sudah Dibayar</span>
                        <span class="fw-semibold text-success">Rp {{ number_format($sudahDibayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span style="color: var(--simpul-text-muted);">Sisa Tagihan Sewa</span>
                        <span class="fw-bold {{ $sisaSewa > 0 && in_array($penyewaan->status, ['disetujui', 'berjalan'], true) ? 'text-danger' : '' }}">
                            Rp {{ number_format($sisaSewa, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="pt-2 border-top" style="border-color: var(--simpul-callout-border) !important;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span style="color: var(--simpul-text-muted);">Jaminan</span>
                            <span class="fw-semibold text-end">{{ $penyewaan->label_jaminan }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span style="color: var(--simpul-text-muted);">Status Jaminan</span>
                            <span class="fw-semibold">{{ $penyewaan->status_jaminan ?: 'Belum Diserahkan' }}</span>
                        </div>
                    </div>

                    <div class="mt-2 pt-2 border-top" style="border-color: var(--simpul-callout-border) !important;">
                        <div class="fw-semibold mb-2" style="color: var(--simpul-text);">Kwitansi</div>
                        @if ($penyewaan->punya_kwitansi)
                            <div class="small text-muted mb-2 text-truncate" title="{{ $penyewaan->kwitansi_nama }}">
                                <i class="bi bi-file-earmark-check me-1 text-success"></i>{{ $penyewaan->kwitansi_nama }}
                            </div>
                            <div class="d-flex gap-2 mb-2">
                                <a href="{{ route('kwitansi.show', $penyewaan) }}" target="_blank" class="btn btn-simpul-outline btn-sm flex-fill">
                                    <i class="bi bi-eye me-1"></i>Lihat
                                </a>
                                <a href="{{ route('kwitansi.download', $penyewaan) }}" class="btn btn-simpul-primary btn-sm flex-fill">
                                    <i class="bi bi-download me-1"></i>Unduh
                                </a>
                            </div>
                        @else
                            <div class="text-muted mb-2">Belum ada kwitansi diunggah.</div>
                        @endif

                        <form method="POST" action="{{ route('super_admin.verifikasi.kwitansi.store', $penyewaan) }}" enctype="multipart/form-data" class="m-0">
                            @csrf
                            <input
                                type="file"
                                name="kwitansi"
                                accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                class="form-control simpul-form-control form-control-sm mb-2 @error('kwitansi') is-invalid @enderror"
                                required
                            >
                            @error('kwitansi')
                                <div class="invalid-feedback d-block mb-1">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn btn-simpul-outline btn-sm w-100">
                                <i class="bi bi-upload me-1"></i>{{ $penyewaan->punya_kwitansi ? 'Ganti Kwitansi' : 'Upload Kwitansi' }}
                            </button>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">JPG/PNG/PDF, maksimal 2 MB.</div>
                        </form>
                    </div>
                </div>

                @if ($penyewaan->status === 'menunggu_verifikasi')
                    <div class="d-grid gap-2">
                        <button
                            type="button"
                            class="btn btn-simpul-primary w-100 py-2"
                            data-bs-toggle="modal"
                            data-bs-target="#setujuiPengajuanModal"
                        >
                            <i class="bi bi-check-lg me-1"></i> Setujui
                        </button>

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
                        @if ($statusBayar === 'dp' && $sisaSewa > 0)
                            <button
                                type="button"
                                class="btn btn-simpul-outline w-100 py-2"
                                data-bs-toggle="modal"
                                data-bs-target="#konfirmasiPelunasanModal"
                            >
                                <i class="bi bi-cash-coin me-1"></i> Konfirmasi Pelunasan
                            </button>
                        @endif

                        <button
                            type="button"
                            class="btn btn-simpul-primary w-100 py-2"
                            data-bs-toggle="modal"
                            data-bs-target="#selesaikanTransaksiModal"
                        >
                            <i class="bi bi-check2-all me-1"></i> Selesaikan Penyewaan
                        </button>
                    </div>
                @elseif ($penyewaan->status === 'selesai')
                    <div class="d-grid gap-2">
                        <button
                            type="button"
                            class="btn btn-simpul-outline w-100 py-2"
                            data-bs-toggle="modal"
                            data-bs-target="#aturDendaModal"
                        >
                            <i class="bi bi-pencil-square me-1"></i> Atur / Ubah Denda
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

    {{-- Modal Setujui Pengajuan + Konfirmasi Pembayaran Awal & Jaminan --}}
    @if ($penyewaan->status === 'menunggu_verifikasi')
        @php
            $oldAppBayar = $isApproveValidation ? old('tipe_bayar_awal', $skemaBayar) : $skemaBayar;
            if (! in_array($oldAppBayar, ['dp', 'lunas'], true)) {
                $oldAppBayar = 'lunas';
            }
        @endphp
        <div class="modal fade" id="setujuiPengajuanModal" tabindex="-1" aria-labelledby="setujuiPengajuanModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form
                    method="POST"
                    action="{{ route('super_admin.verifikasi.approve', $penyewaan) }}"
                    enctype="multipart/form-data"
                    class="modal-content simpul-modal-content"
                    style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form_type" value="approve_dp">

                    <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                        <div>
                            <h2 class="modal-title fs-5 fw-bold mb-0" id="setujuiPengajuanModalLabel" style="color: var(--simpul-text);">
                                Setujui Pengajuan Sewa
                            </h2>
                            <div class="small" style="color: var(--simpul-text-muted);">
                                {{ $penyewaan->kode_transaksi }} &bull; {{ $penyewaan->user?->name ?? '-' }}
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                        {{-- Pilihan ID Unit Fisik (otomatis tercentang sesuai jumlah) --}}
                        @php
                            $oldUnitsMap = $isApproveValidation ? (array) old('units', []) : [];
                            $usedAutoIds = [];
                        @endphp
                        <div class="rounded-3 p-3 mb-3" style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="small fw-bold" style="color: var(--simpul-text);">
                                    <i class="bi bi-upc-scan me-1"></i>Alokasi ID Unit Fisik
                                </div>
                                <span class="small" style="color: var(--simpul-text-muted);">Otomatis dipilihkan sesuai jumlah pesanan</span>
                            </div>

                            @foreach ($penyewaan->detailPenyewaans as $detail)
                                @php
                                    $pid = (int) $detail->peralatan_id;
                                    $qtyNeed = (int) $detail->jumlah;
                                    $hasUnits = (bool) ($hasUnitsByPeralatan[$pid] ?? false);
                                    $availUnits = $availableUnitsByPeralatan[$pid] ?? collect();
                                    $oldSelected = isset($oldUnitsMap[$detail->id])
                                        ? array_map('intval', (array) $oldUnitsMap[$detail->id])
                                        : null;

                                    $autoSelectedIds = [];
                                    if ($oldSelected !== null) {
                                        $autoSelectedIds = $oldSelected;
                                    } else {
                                        foreach ($availUnits as $u) {
                                            if (count($autoSelectedIds) >= $qtyNeed) {
                                                break;
                                            }
                                            if (isset($usedAutoIds[$u->id])) {
                                                continue;
                                            }
                                            $autoSelectedIds[] = (int) $u->id;
                                            $usedAutoIds[$u->id] = true;
                                        }
                                    }

                                    $selectedCodes = $availUnits
                                        ->whereIn('id', $autoSelectedIds)
                                        ->pluck('kode_unit')
                                        ->values()
                                        ->all();
                                    $stokCukupUnit = ! $hasUnits || $availUnits->count() >= $qtyNeed;
                                @endphp

                                <div
                                    class="unit-allocation-block rounded-2 p-2 px-3 mb-2 {{ $loop->last ? 'mb-0' : '' }}"
                                    style="background-color: var(--simpul-surface); border: 1px solid {{ $stokCukupUnit ? 'var(--simpul-border)' : '#f1aeb5' }};"
                                    data-detail-id="{{ $detail->id }}"
                                    data-peralatan-id="{{ $pid }}"
                                    data-needed="{{ $qtyNeed }}"
                                >
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div class="small">
                                            <strong style="color: var(--simpul-text);">{{ $detail->peralatan?->nama_alat ?? 'Peralatan' }}</strong>
                                            <span style="color: var(--simpul-text-muted);">&bull; Pesan {{ $qtyNeed }} unit</span>
                                        </div>
                                        @if ($hasUnits)
                                            <span
                                                class="simpul-admin-badge {{ count($autoSelectedIds) === $qtyNeed ? 'simpul-admin-badge--dikembalikan' : 'simpul-admin-badge--rusak' }} unit-count-badge"
                                                data-detail-id="{{ $detail->id }}"
                                            >
                                                <span class="picked-count">{{ count($autoSelectedIds) }}</span> / {{ $qtyNeed }} dipilih
                                            </span>
                                        @else
                                            <span class="simpul-admin-badge simpul-admin-badge--muted">Stok legacy</span>
                                        @endif
                                    </div>

                                    @if ($hasUnits)
                                        <div class="small mt-1 unit-preview-text" data-detail-id="{{ $detail->id }}" style="color: var(--simpul-text-muted);">
                                            @if (! empty($selectedCodes))
                                                Terpilih: <code>{{ implode(', ', array_slice($selectedCodes, 0, 8)) }}</code>@if (count($selectedCodes) > 8) <em>(+{{ count($selectedCodes) - 8 }} lainnya)</em>@endif
                                            @else
                                                <span class="text-danger">Belum ada unit tersedia untuk dipilih.</span>
                                            @endif
                                        </div>

                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-link p-0 text-decoration-underline small"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#pickerDetail-{{ $detail->id }}"
                                                aria-expanded="false"
                                                style="color: var(--simpul-primary); font-size: 0.78rem;"
                                            >
                                                Ubah pilihan ID unit
                                            </button>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-simpul-outline py-0 px-2 btn-auto-pick-units"
                                                data-detail-id="{{ $detail->id }}"
                                                style="font-size: 0.74rem;"
                                            >
                                                Pilih Otomatis
                                            </button>
                                        </div>

                                        <div class="collapse mt-2" id="pickerDetail-{{ $detail->id }}">
                                            <div class="simpul-unit-picker-grid">
                                                @forelse ($availUnits as $u)
                                                    <label class="simpul-unit-check-item">
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input m-0 unit-pick-checkbox"
                                                            name="units[{{ $detail->id }}][]"
                                                            value="{{ $u->id }}"
                                                            data-detail-id="{{ $detail->id }}"
                                                            data-peralatan-id="{{ $pid }}"
                                                            data-kode="{{ $u->kode_unit }}"
                                                            @checked(in_array((int) $u->id, $autoSelectedIds, true))
                                                        >
                                                        <span>{{ $u->kode_unit }}</span>
                                                    </label>
                                                @empty
                                                    <div class="small text-danger" style="grid-column: 1 / -1;">
                                                        Tidak ada unit berstatus tersedia.
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="rounded-3 p-3 mb-3" style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);">
                            <div class="small fw-bold mb-2">Konfirmasi Pembayaran Awal</div>
                            <div class="d-flex flex-column gap-2 mb-3">
                                <label class="d-flex align-items-start gap-2 small" style="cursor: pointer;">
                                    <input class="form-check-input mt-1" type="radio" name="tipe_bayar_awal" value="dp" @checked($oldAppBayar === 'dp')>
                                    <span>
                                        <strong>DP 50%</strong> — Rp {{ number_format($nominalDpHitung, 0, ',', '.') }}
                                        <span class="d-block text-muted">Sisa Rp {{ number_format(max(0, $biayaSewa - $nominalDpHitung), 0, ',', '.') }} dilunasi sebelum pengembalian selesai.</span>
                                    </span>
                                </label>
                                <label class="d-flex align-items-start gap-2 small" style="cursor: pointer;">
                                    <input class="form-check-input mt-1" type="radio" name="tipe_bayar_awal" value="lunas" @checked($oldAppBayar === 'lunas')>
                                    <span>
                                        <strong>Lunas 100%</strong> — Rp {{ number_format($biayaSewa, 0, ',', '.') }}
                                    </span>
                                </label>
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="konfirmasiBayarAwal" name="pembayaran_diterima" value="1" @checked(old('pembayaran_diterima')) required>
                                <label class="form-check-label small fw-semibold" for="konfirmasiBayarAwal">
                                    Pembayaran awal sudah diterima <span class="text-danger">*</span>
                                </label>
                            </div>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="konfirmasiJaminanDitahan" name="jaminan_diterima" value="1" @checked(old('jaminan_diterima'))>
                                <label class="form-check-label small" for="konfirmasiJaminanDitahan">
                                    Jaminan ({{ $penyewaan->label_jaminan }}) telah diterima / ditahan
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="approveKwitansi" class="simpul-form-label small">
                                Upload Kwitansi (Opsional — JPG/PNG/PDF, maks 2 MB)
                            </label>
                            <input
                                type="file"
                                id="approveKwitansi"
                                name="kwitansi"
                                accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                class="form-control simpul-form-control"
                            >
                        </div>
                    </div>

                    <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                        <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-simpul-primary px-4">
                            <i class="bi bi-check-lg me-1"></i> Setujui Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>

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

    {{-- Modal Konfirmasi Pelunasan (saat Disetujui dan masih DP 50%) --}}
    @if (in_array($penyewaan->status, ['disetujui', 'berjalan'], true) && $statusBayar === 'dp' && $sisaSewa > 0)
        <div class="modal fade" id="konfirmasiPelunasanModal" tabindex="-1" aria-labelledby="konfirmasiPelunasanModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <form
                    method="POST"
                    action="{{ route('super_admin.verifikasi.pelunasan', $penyewaan) }}"
                    class="modal-content simpul-modal-content"
                    style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form_type" value="pelunasan">

                    <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                        <div>
                            <h2 class="modal-title fs-5 fw-bold mb-0" id="konfirmasiPelunasanModalLabel">Konfirmasi Pelunasan</h2>
                            <div class="small" style="color: var(--simpul-text-muted);">{{ $penyewaan->kode_transaksi }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                        <p class="small mb-3" style="color: var(--simpul-text-muted);">
                            Konfirmasi bahwa sisa tagihan sewa telah dibayar penuh oleh penyewa.
                        </p>
                        <div class="simpul-admin-summary-inner small mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Total Biaya Sewa</span>
                                <span class="fw-semibold">Rp {{ number_format($biayaSewa, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Sudah Dibayar (DP)</span>
                                <span class="fw-semibold text-success">Rp {{ number_format($sudahDibayar, 0, ',', '.') }}</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold">Sisa yang Dilunasi</span>
                                <span class="fw-bold text-danger">Rp {{ number_format($sisaSewa, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="cekPelunasanDiterima" name="pelunasan_diterima" value="1" required>
                            <label class="form-check-label small fw-semibold" for="cekPelunasanDiterima">
                                Sisa pembayaran sewa sebesar Rp {{ number_format($sisaSewa, 0, ',', '.') }} sudah diterima
                            </label>
                        </div>
                    </div>

                    <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                        <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-simpul-primary px-4">Konfirmasi Lunas</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Selesaikan Penyewaan + Denda Manual + Pelunasan --}}
    @if (in_array($penyewaan->status, ['disetujui', 'berjalan'], true))
        @php
            $oldCompTerlambat = $isCompleteValidation ? old('denda_keterlambatan', 0) : 0;
            $oldCompRusak = $isCompleteValidation ? old('denda_kerusakan', 0) : 0;
            $oldCompCatatan = $isCompleteValidation ? old('catatan_denda', '') : '';
        @endphp
        <div class="modal fade" id="selesaikanTransaksiModal" tabindex="-1" aria-labelledby="selesaikanTransaksiModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form
                    method="POST"
                    action="{{ route('super_admin.verifikasi.complete', $penyewaan) }}"
                    class="modal-content simpul-modal-content"
                    style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
                    novalidate
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form_type" value="complete_denda">

                    <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                        <div>
                            <h2 class="modal-title fs-5 fw-bold mb-0" id="selesaikanTransaksiModalLabel" style="color: var(--simpul-text);">
                                Konfirmasi Penyelesaian
                            </h2>
                            <div class="small" style="color: var(--simpul-text-muted);">
                                {{ $penyewaan->kode_transaksi }} &bull; {{ $penyewaan->user?->name ?? '-' }}
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                        <p class="mb-3" style="color: var(--simpul-text);">
                            Apakah Anda yakin ingin menyelesaikan transaksi penyewaan ini? Status setiap unit akan diperbarui sesuai kondisi pengembalian di bawah.
                        </p>

                        @php
                            $hasAnyDetailUnits = $penyewaan->detailPenyewaans->contains(fn ($d) => $d->detailUnits->isNotEmpty());
                            $oldUnitReturns = $isCompleteValidation ? (array) old('unit_returns', []) : [];
                        @endphp

                        @if ($hasAnyDetailUnits)
                            <div class="rounded-3 p-3 mb-3" style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="small fw-bold" style="color: var(--simpul-text);">
                                        <i class="bi bi-check2-square me-1"></i>Kondisi Pengembalian Per ID Unit
                                    </div>
                                    <span class="small" style="color: var(--simpul-text-muted);">Default semua <strong>Baik</strong></span>
                                </div>

                                <div class="simpul-unit-return-list pe-1">
                                    @foreach ($penyewaan->detailPenyewaans as $detail)
                                        @if ($detail->detailUnits->isNotEmpty())
                                            <div class="mb-2 {{ $loop->last ? 'mb-0' : '' }}">
                                                <div class="small fw-semibold mb-1" style="color: var(--simpul-text);">
                                                    {{ $detail->peralatan?->nama_alat ?? 'Peralatan' }} ({{ $detail->detailUnits->count() }} unit)
                                                </div>
                                                <div class="d-flex flex-column gap-1">
                                                    @foreach ($detail->detailUnits as $du)
                                                        @php
                                                            $uKode = $du->unitPeralatan?->kode_unit ?? ('#'.$du->unit_peralatan_id);
                                                            $oldKond = (string) ($oldUnitReturns[$du->id]['kondisi'] ?? 'baik');
                                                            $oldCat = (string) ($oldUnitReturns[$du->id]['catatan'] ?? '');
                                                        @endphp
                                                        <div class="row g-2 align-items-center p-2 rounded-2 m-0" style="background-color: var(--simpul-surface); border: 1px solid var(--simpul-border);">
                                                            <div class="col-12 col-sm-3 mt-0">
                                                                <span class="simpul-unit-chip">{{ $uKode }}</span>
                                                            </div>
                                                            <div class="col-12 col-sm-4 mt-0">
                                                                <select
                                                                    name="unit_returns[{{ $du->id }}][kondisi]"
                                                                    class="form-select simpul-form-control py-1 px-2 small"
                                                                >
                                                                    <option value="baik" @selected($oldKond === 'baik')>Baik (Tersedia)</option>
                                                                    <option value="rusak" @selected($oldKond === 'rusak')>Rusak</option>
                                                                    <option value="hilang" @selected($oldKond === 'hilang')>Hilang</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-12 col-sm-5 mt-0">
                                                                <input
                                                                    type="text"
                                                                    name="unit_returns[{{ $du->id }}][catatan]"
                                                                    value="{{ $oldCat }}"
                                                                    maxlength="255"
                                                                    class="form-control simpul-form-control py-1 px-2 small"
                                                                    placeholder="Catatan opsional (jika rusak/hilang)"
                                                                >
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="alert alert-light border small mb-3 py-2" style="color: var(--simpul-text-muted);">
                                <i class="bi bi-info-circle me-1"></i>
                                Transaksi lama (sebelum sistem ID unit fisik). Stok akan dikembalikan otomatis sesuai jumlah sewa.
                            </div>
                        @endif

                        <div class="rounded-3 p-3 mb-3" style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);">
                            <div class="small fw-bold mb-2" style="color: var(--simpul-text);">
                                Denda Manual (Opsional)
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-12 col-sm-6">
                                    <label for="compDendaTerlambat" class="simpul-form-label small mb-1">Denda Keterlambatan (Rp)</label>
                                    <input
                                        type="number"
                                        id="compDendaTerlambat"
                                        name="denda_keterlambatan"
                                        value="{{ $oldCompTerlambat }}"
                                        min="0"
                                        step="1"
                                        class="form-control simpul-form-control denda-calc-input @error('denda_keterlambatan') is-invalid @enderror"
                                        data-target="comp"
                                    >
                                    @if ($isCompleteValidation)
                                        @error('denda_keterlambatan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label for="compDendaRusak" class="simpul-form-label small mb-1">Denda Kerusakan / Hilang (Rp)</label>
                                    <input
                                        type="number"
                                        id="compDendaRusak"
                                        name="denda_kerusakan"
                                        value="{{ $oldCompRusak }}"
                                        min="0"
                                        step="1"
                                        class="form-control simpul-form-control denda-calc-input @error('denda_kerusakan') is-invalid @enderror"
                                        data-target="comp"
                                    >
                                    @if ($isCompleteValidation)
                                        @error('denda_kerusakan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>
                            </div>

                            <div>
                                <label for="compCatatanDenda" class="simpul-form-label small mb-1">Catatan / Alasan Denda (Opsional)</label>
                                <textarea
                                    id="compCatatanDenda"
                                    name="catatan_denda"
                                    rows="2"
                                    class="form-control simpul-form-control @error('catatan_denda') is-invalid @enderror"
                                    placeholder="Contoh: Telat 2 hari, pasak hilang 2 pcs..."
                                >{{ $oldCompCatatan }}</textarea>
                                @if ($isCompleteValidation)
                                    @error('catatan_denda')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <div class="simpul-admin-summary-inner small mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span style="color: var(--simpul-text-muted);">Sisa Tagihan Sewa</span>
                                <span class="fw-semibold {{ $sisaSewa > 0 ? 'text-danger' : 'text-success' }}">
                                    Rp {{ number_format($sisaSewa, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span style="color: var(--simpul-text-muted);">Total Denda</span>
                                <span class="fw-semibold text-danger" id="compTotalDendaLabel">Rp 0</span>
                            </div>
                            <hr class="my-2" style="border-color: var(--simpul-callout-border);">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Total Pembayaran Saat Pengembalian</span>
                                <span class="fw-bold fs-6" style="color: var(--simpul-primary);" id="compTotalAkhirLabel">
                                    Rp {{ number_format($sisaSewa, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        @if ($statusBayar === 'dp' && $sisaSewa > 0)
                            <div class="alert alert-warning simpul-alert mb-2 py-2 small" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                Transaksi ini masih berstatus <strong>DP 50%</strong>. Pastikan sisa tagihan sewa telah dilunasi sebelum menyelesaikan transaksi.
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="cekLunasSaatSelesai" name="pelunasan_diterima" value="1" required>
                                <label class="form-check-label small fw-semibold" for="cekLunasSaatSelesai">
                                    Sisa pembayaran sewa (dan denda jika ada) sudah diterima / Lunas <span class="text-danger">*</span>
                                </label>
                            </div>
                        @endif

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="cekJaminanKembali" name="jaminan_dikembalikan" value="1" checked>
                            <label class="form-check-label small" for="cekJaminanKembali">
                                Jaminan ({{ $penyewaan->label_jaminan }}) telah dikembalikan ke penyewa
                            </label>
                        </div>
                    </div>

                    <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                        <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-simpul-primary px-3">
                            Ya / Konfirmasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Atur / Ubah Denda (untuk transaksi yang sudah Selesai) --}}
    @if ($penyewaan->status === 'selesai')
        @php
            $oldUpdTerlambat = $isUpdateDendaValidation ? old('denda_keterlambatan', 0) : (int) $dendaTerlambat;
            $oldUpdRusak = $isUpdateDendaValidation ? old('denda_kerusakan', 0) : (int) $dendaRusak;
            $oldUpdCatatan = $isUpdateDendaValidation ? old('catatan_denda', '') : ($penyewaan->catatan_denda ?? '');
        @endphp
        <div class="modal fade" id="aturDendaModal" tabindex="-1" aria-labelledby="aturDendaModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <form
                    method="POST"
                    action="{{ route('super_admin.verifikasi.denda.update', $penyewaan) }}"
                    class="modal-content simpul-modal-content"
                    style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
                    novalidate
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form_type" value="update_denda">

                    <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                        <div>
                            <h2 class="modal-title fs-5 fw-bold mb-0" id="aturDendaModalLabel" style="color: var(--simpul-text);">
                                Atur / Ubah Denda Manual
                            </h2>
                            <div class="small" style="color: var(--simpul-text-muted);">
                                {{ $penyewaan->kode_transaksi }} &bull; {{ $penyewaan->user?->name ?? '-' }}
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6">
                                <label for="updDendaTerlambat" class="simpul-form-label small mb-1">Denda Keterlambatan (Rp)</label>
                                <input
                                    type="number"
                                    id="updDendaTerlambat"
                                    name="denda_keterlambatan"
                                    value="{{ $oldUpdTerlambat }}"
                                    min="0"
                                    step="1"
                                    class="form-control simpul-form-control denda-calc-input @error('denda_keterlambatan') is-invalid @enderror"
                                    data-target="upd"
                                >
                                @if ($isUpdateDendaValidation)
                                    @error('denda_keterlambatan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="updDendaRusak" class="simpul-form-label small mb-1">Denda Kerusakan / Hilang (Rp)</label>
                                <input
                                    type="number"
                                    id="updDendaRusak"
                                    name="denda_kerusakan"
                                    value="{{ $oldUpdRusak }}"
                                    min="0"
                                    step="1"
                                    class="form-control simpul-form-control denda-calc-input @error('denda_kerusakan') is-invalid @enderror"
                                    data-target="upd"
                                >
                                @if ($isUpdateDendaValidation)
                                    @error('denda_kerusakan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="updCatatanDenda" class="simpul-form-label small mb-1">Catatan / Alasan Denda (Opsional)</label>
                            <textarea
                                id="updCatatanDenda"
                                name="catatan_denda"
                                rows="3"
                                class="form-control simpul-form-control @error('catatan_denda') is-invalid @enderror"
                                placeholder="Contoh: Telat 2 hari, pasak hilang 2 pcs..."
                            >{{ $oldUpdCatatan }}</textarea>
                            @if ($isUpdateDendaValidation)
                                @error('catatan_denda')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="simpul-admin-summary-inner small">
                            <div class="d-flex justify-content-between mb-1">
                                <span style="color: var(--simpul-text-muted);">Biaya Sewa</span>
                                <span class="fw-semibold">Rp {{ number_format($biayaSewa, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span style="color: var(--simpul-text-muted);">Total Denda</span>
                                <span class="fw-semibold text-danger" id="updTotalDendaLabel">Rp {{ number_format($totalDenda, 0, ',', '.') }}</span>
                            </div>
                            <hr class="my-2" style="border-color: var(--simpul-callout-border);">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Total Akhir</span>
                                <span class="fw-bold fs-6" style="color: var(--simpul-primary);" id="updTotalAkhirLabel">
                                    Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                        <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-simpul-primary px-3">
                            Simpan Denda
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const biayaSewa = {{ $biayaSewa }};
            const sisaSewa = {{ $sisaSewa }};
            const fmtRp = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(num)));

            const calcDenda = (prefix) => {
                const terlambatEl = document.getElementById(prefix + 'DendaTerlambat');
                const rusakEl = document.getElementById(prefix + 'DendaRusak');
                const dendaLabel = document.getElementById(prefix + 'TotalDendaLabel');
                const akhirLabel = document.getElementById(prefix + 'TotalAkhirLabel');
                if (!terlambatEl || !rusakEl || !dendaLabel || !akhirLabel) return;

                const t = Math.max(0, parseFloat(terlambatEl.value || '0') || 0);
                const r = Math.max(0, parseFloat(rusakEl.value || '0') || 0);
                const totalDenda = t + r;
                const baseAmount = prefix === 'comp' ? sisaSewa : biayaSewa;
                dendaLabel.textContent = fmtRp(totalDenda);
                akhirLabel.textContent = fmtRp(baseAmount + totalDenda);
            };

            document.querySelectorAll('.denda-calc-input').forEach((el) => {
                el.addEventListener('input', () => calcDenda(el.dataset.target));
            });
            calcDenda('comp');
            calcDenda('upd');

            // Sinkronisasi pilihan ID unit fisik pada modal Setujui
            const refreshUnitBlock = (detailId) => {
                const block = document.querySelector(`.unit-allocation-block[data-detail-id="${detailId}"]`);
                if (!block) return;
                const needed = parseInt(block.dataset.needed || '0', 10);
                const checked = Array.from(block.querySelectorAll('.unit-pick-checkbox:checked'));
                const badge = block.querySelector('.unit-count-badge');
                const pickedEl = block.querySelector('.picked-count');
                const preview = block.querySelector('.unit-preview-text');

                if (pickedEl) pickedEl.textContent = String(checked.length);
                if (badge) {
                    badge.classList.toggle('simpul-admin-badge--dikembalikan', checked.length === needed);
                    badge.classList.toggle('simpul-admin-badge--rusak', checked.length !== needed);
                }

                if (preview) {
                    if (checked.length === 0) {
                        preview.innerHTML = '<span class="text-danger">Belum ada unit dipilih.</span>';
                    } else {
                        const codes = checked.map((cb) => cb.dataset.kode || cb.value);
                        const shown = codes.slice(0, 8).join(', ');
                        const extra = codes.length > 8 ? ` <em>(+${codes.length - 8} lainnya)</em>` : '';
                        preview.innerHTML = `Terpilih: <code>${shown}</code>${extra}`;
                    }
                }
            };

            document.querySelectorAll('.unit-pick-checkbox').forEach((cb) => {
                cb.addEventListener('change', () => refreshUnitBlock(cb.dataset.detailId));
            });

            document.querySelectorAll('.btn-auto-pick-units').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const detailId = btn.dataset.detailId;
                    const block = document.querySelector(`.unit-allocation-block[data-detail-id="${detailId}"]`);
                    if (!block) return;
                    const needed = parseInt(block.dataset.needed || '0', 10);
                    const checkboxes = Array.from(block.querySelectorAll('.unit-pick-checkbox'));

                    // Hindari bentrok dengan checkbox alat yang sama di baris detail lain
                    const pid = block.dataset.peralatanId;
                    const usedElsewhere = new Set();
                    document.querySelectorAll(`.unit-pick-checkbox[data-peralatan-id="${pid}"]:checked`).forEach((other) => {
                        if (other.dataset.detailId !== detailId) {
                            usedElsewhere.add(other.value);
                        }
                    });

                    let count = 0;
                    checkboxes.forEach((cb) => {
                        if (count < needed && !usedElsewhere.has(cb.value)) {
                            cb.checked = true;
                            count++;
                        } else {
                            cb.checked = false;
                        }
                    });

                    refreshUnitBlock(detailId);
                });
            });

            @if ($errors->has('alasan_penolakan'))
                const rejectModal = document.getElementById('tolakPengajuanModal');
                if (rejectModal && typeof bootstrap !== 'undefined') new bootstrap.Modal(rejectModal).show();
            @elseif ($isApproveValidation && ($errors->any() || session('error')))
                const appModal = document.getElementById('setujuiPengajuanModal');
                if (appModal && typeof bootstrap !== 'undefined') new bootstrap.Modal(appModal).show();
            @elseif ($isPelunasanValidation && $errors->any())
                const pelModal = document.getElementById('konfirmasiPelunasanModal');
                if (pelModal && typeof bootstrap !== 'undefined') new bootstrap.Modal(pelModal).show();
            @elseif ($isCompleteValidation && ($errors->any() || session('error')))
                const compModal = document.getElementById('selesaikanTransaksiModal');
                if (compModal && typeof bootstrap !== 'undefined') new bootstrap.Modal(compModal).show();
            @elseif ($isUpdateDendaValidation && $errors->any())
                const updModal = document.getElementById('aturDendaModal');
                if (updModal && typeof bootstrap !== 'undefined') new bootstrap.Modal(updModal).show();
            @endif
        });
    </script>
@endpush
