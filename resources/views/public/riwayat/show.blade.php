@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $penyewaan->kode_transaksi)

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
        $badge = $statusMap[$penyewaan->status] ?? ['class' => 'text-bg-secondary', 'label' => $penyewaan->status];
        $totalAkhir = (float) $penyewaan->total_biaya + (float) $penyewaan->denda;

        $kondisiKembaliMap = [
            'baik' => ['class' => 'simpul-stock-badge--available', 'label' => 'Baik'],
            'perlu_perawatan' => ['class' => 'simpul-condition-badge--warning', 'label' => 'Perlu Perawatan'],
            'rusak' => ['class' => 'simpul-stock-badge--empty', 'label' => 'Rusak'],
            'hilang' => ['class' => 'simpul-stock-badge--empty', 'label' => 'Hilang'],
        ];
    @endphp

    {{-- Breadcrumb Navigasi --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb simpul-breadcrumb mb-0">
            <li class="breadcrumb-item">
                <a href="{{ route('public.riwayat.index') }}">Riwayat Sewa</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Detail Transaksi</li>
        </ol>
    </nav>

    {{-- Kartu Informasi Utama --}}
    <div class="simpul-catalog-hero mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
            <div>
                <div class="small fw-semibold" style="color: var(--simpul-accent);">Kode Transaksi</div>
                <h1 class="simpul-catalog-title mb-1">{{ $penyewaan->kode_transaksi }}</h1>
                <p class="simpul-catalog-subtitle">
                    Diajukan pada {{ $penyewaan->created_at?->format('d/m/Y H:i') }} WIB
                </p>
            </div>
            <div>
                <span class="badge rounded-pill {{ $badge['class'] }} px-3 py-2 fs-6">
                    {{ $badge['label'] }}
                </span>
            </div>
        </div>

        {{-- Kotak Pemberitahuan Sesuai Status --}}
        @if ($penyewaan->status === 'ditolak')
            <div class="alert alert-danger simpul-alert mb-0" role="alert">
                <div class="fw-bold mb-1">
                    <i class="bi bi-x-circle-fill me-1"></i>Pengajuan Penyewaan Ditolak
                </div>
                <div>
                    <strong>Alasan penolakan:</strong>
                    {{ $penyewaan->alasan_penolakan ?: 'Tidak ada catatan tambahan dari pengurus.' }}
                </div>
            </div>
        @elseif ($penyewaan->status === 'disetujui')
            <div class="alert alert-info simpul-alert mb-0" role="alert">
                <div class="fw-bold mb-1">
                    <i class="bi bi-check-circle-fill me-1"></i>Pengajuan Disetujui — Siap Diambil
                </div>
                <div>
                    Silakan ambil peralatan di <strong>Sanggar Pramuka Racana</strong> (Senin–Sabtu, 08.00–16.00 WIB) dengan menunjukkan kode transaksi <strong>{{ $penyewaan->kode_transaksi }}</strong>.
                </div>
            </div>
        @elseif ($penyewaan->status === 'menunggu_verifikasi')
            <div class="alert alert-warning simpul-alert mb-0" role="alert">
                <i class="bi bi-hourglass-split me-1"></i>
                Pengajuan Anda sedang <strong>menunggu verifikasi</strong> oleh Koordinator Logistik / Pengurus Racana.
            </div>
        @elseif ($penyewaan->status === 'berjalan')
            <div class="alert alert-primary simpul-alert mb-0" role="alert">
                <i class="bi bi-box-seam me-1"></i>
                Peralatan sedang dalam masa sewa. Pastikan mengembalikan tepat waktu sebelum tanggal <strong>{{ $penyewaan->tanggal_selesai?->format('d/m/Y') }}</strong> untuk menghindari denda keterlambatan.
            </div>
        @elseif ($penyewaan->status === 'selesai')
            <div class="alert alert-success simpul-alert mb-0" role="alert">
                <i class="bi bi-check2-all me-1"></i>
                Transaksi penyewaan telah selesai dan seluruh peralatan telah dikembalikan. Terima kasih!
            </div>
        @else
            <div class="alert alert-secondary simpul-alert mb-0" role="alert">
                <i class="bi bi-slash-circle me-1"></i>
                Pengajuan penyewaan ini telah dibatalkan.
            </div>
        @endif

        @if ((float) $penyewaan->denda > 0)
            @php
                $dendaTerlambat = (float) ($penyewaan->denda_keterlambatan ?? 0);
                $dendaRusak = (float) ($penyewaan->denda_kerusakan ?? 0);
            @endphp
            <div class="alert alert-danger simpul-alert mt-3 mb-0" role="alert">
                <div class="fw-bold mb-1">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    Terdapat Denda: Rp {{ number_format((float) $penyewaan->denda, 0, ',', '.') }}
                </div>
                @if ($dendaTerlambat > 0 || $dendaRusak > 0)
                    <div class="small">
                        @if ($dendaTerlambat > 0)
                            <span>Keterlambatan: <strong>Rp {{ number_format($dendaTerlambat, 0, ',', '.') }}</strong></span>
                        @endif
                        @if ($dendaTerlambat > 0 && $dendaRusak > 0)
                            <span> &middot; </span>
                        @endif
                        @if ($dendaRusak > 0)
                            <span>Kerusakan / Hilang: <strong>Rp {{ number_format($dendaRusak, 0, ',', '.') }}</strong></span>
                        @endif
                    </div>
                @endif
                @if (! empty($penyewaan->catatan_denda))
                    <div class="small mt-1">
                        <strong>Alasan / Catatan Denda:</strong> {{ $penyewaan->catatan_denda }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri: Jadwal & Daftar Alat --}}
        <div class="col-12 col-lg-8">
            {{-- Informasi Jadwal & Keperluan --}}
            <div class="simpul-auth-card mb-4" style="max-width: none;">
                <h2 class="h5 fw-bold mb-3" style="color: var(--simpul-text);">
                    <i class="bi bi-calendar-check me-2" style="color: var(--simpul-primary);"></i>Jadwal &amp; Keperluan Sewa
                </h2>

                <div class="row g-3 small">
                    <div class="col-6 col-md-4">
                        <div class="text-muted">Tanggal Mulai</div>
                        <div class="fw-bold" style="color: var(--simpul-text);">{{ $penyewaan->tanggal_mulai?->format('d/m/Y') }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="text-muted">Tanggal Selesai</div>
                        <div class="fw-bold" style="color: var(--simpul-text);">{{ $penyewaan->tanggal_selesai?->format('d/m/Y') }}</div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="text-muted">Durasi Sewa</div>
                        <div class="fw-bold" style="color: var(--simpul-primary);">{{ $penyewaan->durasi_hari }} Hari</div>
                    </div>

                    @if ($penyewaan->tanggal_kembali_aktual)
                        <div class="col-6 col-md-4">
                            <div class="text-muted">Tanggal Kembali Aktual</div>
                            <div class="fw-bold" style="color: var(--simpul-text);">{{ $penyewaan->tanggal_kembali_aktual->format('d/m/Y') }}</div>
                        </div>
                    @endif

                    @if ($penyewaan->verifikator)
                        <div class="col-12 col-md-8">
                            <div class="text-muted">Petugas Verifikator</div>
                            <div class="fw-bold" style="color: var(--simpul-text);">
                                {{ $penyewaan->verifikator->name }}
                                @if ($penyewaan->verified_at)
                                    <span class="text-muted fw-normal">({{ $penyewaan->verified_at->format('d/m/Y H:i') }})</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="col-12">
                        <div class="text-muted">Tujuan Kegiatan</div>
                        <div class="fw-semibold" style="color: var(--simpul-text);">{{ $penyewaan->tujuan_kegiatan }}</div>
                    </div>

                    @if ($penyewaan->catatan_penyewa)
                        <div class="col-12">
                            <div class="text-muted">Catatan Penyewa</div>
                            <div style="color: var(--simpul-text);">{{ $penyewaan->catatan_penyewa }}</div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Rincian Daftar Alat --}}
            <div class="simpul-auth-card p-0 overflow-hidden" style="max-width: none;">
                <div class="p-3 p-md-4 border-bottom" style="border-color: var(--simpul-border) !important;">
                    <h2 class="h5 fw-bold mb-0" style="color: var(--simpul-text);">
                        <i class="bi bi-box-seam me-2" style="color: var(--simpul-primary);"></i>Rincian Peralatan Disewa
                    </h2>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead style="background-color: var(--simpul-hero-bg);">
                            <tr class="small text-uppercase" style="color: var(--simpul-text-muted); font-size: 0.74rem;">
                                <th class="ps-4 py-3">Peralatan</th>
                                <th class="py-3 text-center">Jumlah</th>
                                <th class="py-3 text-center">Durasi</th>
                                <th class="py-3 text-end">Tarif / Hari</th>
                                <th class="py-3 text-end">Subtotal</th>
                                <th class="pe-4 py-3 text-end">Kondisi Kembali</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($penyewaan->detailPenyewaans as $detail)
                                @php
                                    $alat = $detail->peralatan;
                                    $kondisi = $detail->kondisi_kembali ? ($kondisiKembaliMap[$detail->kondisi_kembali] ?? null) : null;
                                @endphp
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <img
                                                src="{{ $alat?->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
                                                alt="{{ $alat?->nama_alat ?? 'Peralatan' }}"
                                                class="rounded-3 border flex-shrink-0"
                                                style="width: 56px; height: 44px; object-fit: cover; border-color: var(--simpul-border) !important;"
                                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                                            >
                                            <div>
                                                <div class="fw-bold small" style="color: var(--simpul-text);">
                                                    {{ $alat?->nama_alat ?? 'Peralatan' }}
                                                </div>
                                                <div class="text-muted" style="font-size: 0.74rem;">
                                                    {{ $alat?->kode_alat }} &middot; {{ $alat?->kategori?->nama_kategori ?? 'Umum' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 text-center small fw-semibold">{{ $detail->jumlah }} unit</td>
                                    <td class="py-3 text-center small">{{ $penyewaan->durasi_hari }} hari</td>
                                    <td class="py-3 text-end small">
                                        Rp {{ number_format($detail->tarif_harian_satuan, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 text-end small fw-bold" style="color: var(--simpul-primary);">
                                        Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        @if ($kondisi)
                                            <span class="simpul-stock-badge {{ $kondisi['class'] }}">{{ $kondisi['label'] }}</span>
                                            @if ($detail->catatan_kembali)
                                                <div class="text-muted mt-1" style="font-size: 0.72rem;">{{ $detail->catatan_kembali }}</div>
                                            @endif
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan Total Pembayaran --}}
        <div class="col-12 col-lg-4">
            <div class="simpul-detail-card">
                <h2 class="h5 fw-bold mb-3" style="color: var(--simpul-text);">Ringkasan Pembayaran</h2>

                <div class="simpul-detail-inner-box mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span style="color: var(--simpul-text-muted);">Biaya Sewa ({{ $penyewaan->durasi_hari }} hari)</span>
                        <span class="fw-semibold" style="color: var(--simpul-text);">
                            Rp {{ number_format($penyewaan->total_biaya, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span style="color: var(--simpul-text-muted);">Denda</span>
                        <span class="fw-semibold {{ (float) $penyewaan->denda > 0 ? 'text-danger' : '' }}">
                            Rp {{ number_format((float) $penyewaan->denda, 0, ',', '.') }}
                        </span>
                    </div>

                    @if ((float) $penyewaan->denda > 0 && ((float) ($penyewaan->denda_keterlambatan ?? 0) > 0 || (float) ($penyewaan->denda_kerusakan ?? 0) > 0))
                        <div class="ps-2 mb-2" style="border-left: 2px solid var(--simpul-callout-border); font-size: 0.76rem; color: var(--simpul-text-muted);">
                            @if ((float) ($penyewaan->denda_keterlambatan ?? 0) > 0)
                                <div class="d-flex justify-content-between">
                                    <span>&bull; Keterlambatan</span>
                                    <span>Rp {{ number_format((float) $penyewaan->denda_keterlambatan, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            @if ((float) ($penyewaan->denda_kerusakan ?? 0) > 0)
                                <div class="d-flex justify-content-between">
                                    <span>&bull; Kerusakan / Hilang</span>
                                    <span>Rp {{ number_format((float) $penyewaan->denda_kerusakan, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if (! empty($penyewaan->catatan_denda))
                        <div class="small mb-2 p-2 rounded-2" style="background-color: var(--simpul-hero-bg); color: var(--simpul-text-muted); font-size: 0.76rem;">
                            <strong style="color: var(--simpul-text);">Alasan Denda:</strong> {{ $penyewaan->catatan_denda }}
                        </div>
                    @endif

                    <hr class="my-2" style="border-color: var(--simpul-callout-border); opacity: 1;">

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold" style="color: var(--simpul-text);">Total Akhir</span>
                        <span class="fs-5 fw-bold" style="color: var(--simpul-primary);">
                            Rp {{ number_format($totalAkhir, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                {{-- Status Pembayaran, Jaminan & Kwitansi --}}
                @php
                    $statusBayarMap = [
                        'lunas' => ['label' => 'Lunas', 'class' => 'simpul-stock-badge--available'],
                        'dp' => ['label' => 'DP 50%', 'class' => 'simpul-condition-badge--warning'],
                        'belum_bayar' => ['label' => 'Belum Bayar', 'class' => 'simpul-stock-badge--empty'],
                    ];
                    $stBayar = $statusBayarMap[$penyewaan->status_pembayaran ?? 'belum_bayar'] ?? $statusBayarMap['belum_bayar'];
                    $sudahDibayar = (float) ($penyewaan->jumlah_dibayar ?? 0);
                    $sisaSewa = $penyewaan->sisa_tagihan_sewa;
                @endphp
                <div class="simpul-detail-inner-box mb-3 small">
                    <div class="fw-bold mb-2" style="color: var(--simpul-text);">
                        <i class="bi bi-wallet2 me-1"></i>Pembayaran &amp; Jaminan
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="color: var(--simpul-text-muted);">Status Pembayaran</span>
                        <span class="simpul-stock-badge {{ $stBayar['class'] }}">{{ $stBayar['label'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="color: var(--simpul-text-muted);">Skema</span>
                        <span class="fw-semibold">{{ ($penyewaan->skema_pembayaran ?? 'lunas') === 'dp' ? 'DP 50%' : 'Lunas 100%' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="color: var(--simpul-text-muted);">Sudah Dibayar</span>
                        <span class="fw-semibold text-success">Rp {{ number_format($sudahDibayar, 0, ',', '.') }}</span>
                    </div>
                    @if (($penyewaan->status_pembayaran ?? '') === 'dp' && $sisaSewa > 0)
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span style="color: var(--simpul-text-muted);">Sisa Belum Lunas</span>
                            <span class="fw-bold text-danger">Rp {{ number_format($sisaSewa, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top" style="border-color: var(--simpul-callout-border) !important;">
                        <span style="color: var(--simpul-text-muted);">Jaminan</span>
                        <span class="fw-semibold text-end">{{ $penyewaan->label_jaminan }}</span>
                    </div>
                    @if (! empty($penyewaan->status_jaminan))
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <span style="color: var(--simpul-text-muted);">Status Jaminan</span>
                            <span class="fw-semibold">{{ $penyewaan->status_jaminan }}</span>
                        </div>
                    @endif

                    <div class="mt-2 pt-2 border-top" style="border-color: var(--simpul-callout-border) !important;">
                        <div class="fw-semibold mb-2" style="color: var(--simpul-text);">Kwitansi Pembayaran</div>
                        @if ($penyewaan->punya_kwitansi)
                            <div class="d-flex gap-2">
                                <a href="{{ route('kwitansi.show', $penyewaan) }}" target="_blank" class="btn btn-simpul-outline btn-sm flex-fill">
                                    <i class="bi bi-eye me-1"></i>Lihat Kwitansi
                                </a>
                                <a href="{{ route('kwitansi.download', $penyewaan) }}" class="btn btn-simpul-primary btn-sm flex-fill">
                                    <i class="bi bi-download me-1"></i>Unduh
                                </a>
                            </div>
                        @else
                            <div class="text-muted">Kwitansi belum diunggah pengurus.</div>
                        @endif
                    </div>
                </div>

                <div class="d-grid gap-2">
                    @if ($penyewaan->status === 'menunggu_verifikasi')
                        <form
                            method="POST"
                            action="{{ route('public.riwayat.cancel', $penyewaan->kode_transaksi) }}"
                            onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pengajuan penyewaan ini?');"
                        >
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-outline-danger w-100 py-2 fw-semibold">
                                <i class="bi bi-x-circle me-1"></i>
                                Batalkan Pengajuan
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('public.riwayat.index') }}" class="btn-simpul-outline py-2">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali ke Riwayat</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
