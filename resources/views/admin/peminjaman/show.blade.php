@extends($layout)

@section('title', 'Detail Peminjaman ' . $peminjaman->kode_peminjaman)

@push('styles')
    <style>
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

        .simpul-unit-chip--baik {
            border-color: #a3cfbb;
            background-color: #d1e7dd;
            color: #0f5132;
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

        .simpul-unit-return-scroll {
            max-height: 240px;
            overflow-y: auto;
        }
    </style>
@endpush

@section('content')
    @php
        $details = $peminjaman->detailPeminjamans;
        $totalBaris = $details->count();
        $barisSelesai = $details->filter(fn ($d) => (int) $d->jumlah_dikembalikan >= (int) $d->jumlah)->count();
        $adaProgresKembali = (int) $details->sum('jumlah_dikembalikan') > 0;
        $unreturnedDetails = $details->filter(fn ($d) => (int) $d->jumlah_dikembalikan < (int) $d->jumlah);
        $isBatchValidation = old('form_type') === 'batch_return';
        $today = now()->toDateString();
    @endphp

    {{-- Baris Atas --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
        <a href="{{ route($routePrefix.'.index') }}" class="simpul-back-link mt-0 fw-semibold">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Peminjaman Internal</span>
        </a>

        @if ($peminjaman->status === 'dipinjam' && $unreturnedDetails->isNotEmpty())
            <button
                type="button"
                class="btn btn-simpul-primary px-4 py-2 text-nowrap"
                data-bs-toggle="modal"
                data-bs-target="#modalProsesPengembalian"
            >
                <i class="bi bi-box-arrow-in-left me-1"></i>
                <span>Proses Pengembalian</span>
            </button>
        @endif
    </div>

    {{-- Alert Validasi Global --}}
    @if ($errors->any())
        <div class="alert alert-danger simpul-alert alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Gagal memproses pengembalian.</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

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

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($peminjaman->status === 'dikembalikan')
                    <span class="simpul-admin-badge simpul-admin-badge--dikembalikan px-3 py-2" style="font-size: 0.82rem;">
                        Dikembalikan
                    </span>
                @else
                    <span class="simpul-admin-badge simpul-admin-badge--dipinjam px-3 py-2" style="font-size: 0.82rem;">
                        Dipinjam
                    </span>
                    @if ($adaProgresKembali)
                        <span class="simpul-admin-badge simpul-admin-badge--muted px-3 py-2" style="font-size: 0.82rem;">
                            Sebagian ({{ $barisSelesai }}/{{ $totalBaris }})
                        </span>
                    @endif
                @endif
            </div>
        </div>

        <div class="row g-3 small pt-3 border-top" style="border-color: var(--simpul-callout-border) !important;">
            <div class="col-6 col-md-4 col-lg-2">
                <div class="text-muted mb-1">Dicatat Oleh</div>
                <div class="fw-bold" style="color: var(--simpul-text);">{{ $peminjaman->user?->name ?? '—' }}</div>
            </div>

            <div class="col-6 col-md-8 col-lg-4">
                <div class="text-muted mb-1">Penanggung Jawab</div>
                @if (! empty($peminjaman->penanggung_jawab_nama))
                    <div class="fw-bold" style="color: var(--simpul-text);">
                        {{ $peminjaman->penanggung_jawab_nama }}
                        @if (! empty($peminjaman->penanggung_jawab_kode))
                            <span class="fw-normal text-muted">({{ $peminjaman->penanggung_jawab_kode }})</span>
                        @endif
                    </div>
                @else
                    <div class="text-muted">-</div>
                @endif
            </div>

            <div class="col-4 col-md-4 col-lg-2">
                <div class="text-muted mb-1">Tanggal Pinjam</div>
                <div class="fw-bold" style="color: var(--simpul-text);">
                    {{ $peminjaman->tanggal_pinjam?->format('d-m-Y') ?? '—' }}
                </div>
            </div>

            <div class="col-4 col-md-4 col-lg-2">
                <div class="text-muted mb-1">Rencana Kembali</div>
                <div class="fw-bold" style="color: var(--simpul-text);">
                    {{ $peminjaman->tanggal_kembali_rencana?->format('d-m-Y') ?? '—' }}
                </div>
            </div>

            <div class="col-4 col-md-4 col-lg-2">
                <div class="text-muted mb-1">Kembali Aktual</div>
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
                            <th>Status Baris &amp; Kondisi</th>
                            <th>Tgl Kembali</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($details as $detail)
                            @php
                                $alat = $detail->peralatan;
                                $jumlahPinjam = (int) $detail->jumlah;
                                $jumlahKembali = (int) $detail->jumlah_dikembalikan;
                                $sisa = max(0, $jumlahPinjam - $jumlahKembali);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold" style="color: var(--simpul-text);">
                                        {{ $alat?->nama_alat ?? 'Peralatan' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $alat?->kode_alat ?? '-' }}
                                    </div>
                                    @if ($detail->detailUnits->isNotEmpty())
                                        <div class="simpul-unit-chips mt-2">
                                            @foreach ($detail->detailUnits as $du)
                                                @php
                                                    $uKode = $du->unitPeralatan?->kode_unit ?? ('#'.$du->unit_peralatan_id);
                                                    $isKembali = $du->status_kembali === 'dikembalikan';
                                                    $uKondisi = $du->kondisi_kembali;
                                                    if (! $isKembali) {
                                                        $chipClass = '';
                                                        $chipStatus = 'Dipinjam';
                                                    } elseif ($uKondisi === 'rusak') {
                                                        $chipClass = 'simpul-unit-chip--rusak';
                                                        $chipStatus = 'Rusak';
                                                    } elseif ($uKondisi === 'hilang') {
                                                        $chipClass = 'simpul-unit-chip--hilang';
                                                        $chipStatus = 'Hilang';
                                                    } else {
                                                        $chipClass = 'simpul-unit-chip--baik';
                                                        $chipStatus = 'Baik';
                                                    }
                                                @endphp
                                                <span
                                                    class="simpul-unit-chip {{ $chipClass }}"
                                                    title="{{ $chipStatus }}{{ $du->catatan_kembali ? ' — '.$du->catatan_kembali : '' }}"
                                                >
                                                    {{ $uKode }} &middot; {{ $chipStatus }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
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
                                <td class="text-center fw-semibold">{{ $jumlahPinjam }} unit</td>
                                <td class="text-center">
                                    <span class="fw-semibold text-success">{{ $jumlahKembali }}</span>
                                    <span class="text-muted">/</span>
                                    <span class="fw-semibold {{ $sisa > 0 ? 'text-danger' : 'text-muted' }}">{{ $sisa }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        @if ($jumlahKembali <= 0)
                                            <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Belum Kembali</span>
                                        @elseif ($jumlahKembali < $jumlahPinjam)
                                            <span class="simpul-admin-badge simpul-admin-badge--muted">
                                                Kembali Sebagian ({{ $jumlahKembali }}/{{ $jumlahPinjam }})
                                            </span>
                                        @else
                                            <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Dikembalikan</span>
                                        @endif

                                        @if ($detail->kondisi_kembali === 'baik')
                                            <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Baik</span>
                                        @elseif ($detail->kondisi_kembali === 'rusak')
                                            <span class="simpul-admin-badge simpul-admin-badge--rusak">Rusak</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    {{ $detail->tanggal_kembali?->format('d-m-Y') ?? '—' }}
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
                @if (Route::has($maintenancePrefix.'.index'))
                    <a href="{{ route($maintenancePrefix.'.index') }}" class="simpul-admin-detail-link">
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
                                        <a href="{{ route($maintenancePrefix.'.index', ['edit' => $mnt->id]) }}" class="text-decoration-none" style="color: inherit;">
                                            {{ $mnt->kode_maintenance }}
                                        </a>
                                    </td>
                                    <td class="fw-semibold">
                                        {{ $mnt->peralatan?->nama_alat ?? 'Peralatan' }}
                                        @if ($mnt->unitPeralatan)
                                            <span class="simpul-unit-chip ms-1">{{ $mnt->unitPeralatan->kode_unit }}</span>
                                        @endif
                                    </td>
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
                                        <a href="{{ route($maintenancePrefix.'.index', ['edit' => $mnt->id]) }}" class="simpul-admin-detail-link ms-2">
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

    {{-- Modal Proses Pengembalian Batch (Checklist 1 Transaksi) --}}
    @if ($peminjaman->status === 'dipinjam' && $unreturnedDetails->isNotEmpty())
        <div
            class="modal fade"
            id="modalProsesPengembalian"
            tabindex="-1"
            aria-labelledby="modalProsesPengembalianLabel"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form
                    method="POST"
                    action="{{ route($routePrefix.'.return.batch', $peminjaman) }}"
                    id="formBatchPengembalian"
                    class="modal-content rounded-4 border"
                    style="border-color: var(--simpul-border) !important; max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
                >
                    @csrf
                    <input type="hidden" name="form_type" value="batch_return">

                    <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;">
                        <div>
                            <h2 class="modal-title h5 fw-bold mb-0" id="modalProsesPengembalianLabel" style="color: var(--simpul-text);">
                                Proses Pengembalian Barang
                            </h2>
                            <div class="small" style="color: var(--simpul-text-muted);">
                                {{ $peminjaman->kode_peminjaman }} &bull; {{ $peminjaman->nama_kegiatan }}
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                            {{-- Bagian Atas: Tanggal Kembali & Catatan Umum --}}
                            <div class="row g-3 mb-4">
                                <div class="col-12 col-md-5">
                                    <label for="batchTanggalKembali" class="form-label simpul-form-label">
                                        Tanggal Kembali <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="date"
                                        id="batchTanggalKembali"
                                        name="tanggal_kembali_aktual"
                                        value="{{ $isBatchValidation ? old('tanggal_kembali_aktual', $today) : $today }}"
                                        min="{{ $peminjaman->tanggal_pinjam?->format('Y-m-d') }}"
                                        class="form-control simpul-form-control @error('tanggal_kembali_aktual') is-invalid @enderror"
                                        required
                                    >
                                    @error('tanggal_kembali_aktual')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 col-md-7">
                                    <label for="batchCatatanUmum" class="form-label simpul-form-label">
                                        Catatan Umum <span class="text-muted fw-normal">(Opsional)</span>
                                    </label>
                                    <textarea
                                        id="batchCatatanUmum"
                                        name="catatan_umum"
                                        rows="2"
                                        class="form-control simpul-form-control @error('catatan_umum') is-invalid @enderror"
                                        placeholder="Catatan umum pengembalian untuk transaksi ini..."
                                    >{{ $isBatchValidation ? old('catatan_umum') : '' }}</textarea>
                                    @error('catatan_umum')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            {{-- Bagian Tengah: Checklist Barang Belum Kembali --}}
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h3 class="h6 fw-bold mb-0" style="color: var(--simpul-text);">
                                    Daftar Barang Belum Kembali ({{ $unreturnedDetails->count() }} jenis)
                                </h3>
                                <span class="small" style="color: var(--simpul-text-muted);">
                                    Hapus centang jika barang belum dikembalikan
                                </span>
                            </div>

                            <div class="d-flex flex-column gap-3">
                                @foreach ($unreturnedDetails as $detail)
                                    @php
                                        $alat = $detail->peralatan;
                                        $hasDetailUnits = $detail->detailUnits->isNotEmpty();
                                        $pendingUnits = $hasDetailUnits
                                            ? $detail->detailUnits->filter(fn ($du) => $du->status_kembali !== 'dikembalikan')
                                            : collect();
                                        $sisa = max(0, (int) $detail->jumlah - (int) $detail->jumlah_dikembalikan);
                                    @endphp

                                    @if ($hasDetailUnits && $pendingUnits->isNotEmpty())
                                        {{-- Mode Unit Fisik (Tahap 4D): checklist per ID unit, default tercentang semua --}}
                                        <div
                                            class="rounded-3 p-3 batch-unit-group"
                                            style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);"
                                            data-detail-id="{{ $detail->id }}"
                                        >
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                <div>
                                                    <span class="fw-bold d-block" style="color: var(--simpul-text);">
                                                        {{ $alat?->nama_alat ?? 'Peralatan' }}
                                                    </span>
                                                    <span class="small" style="color: var(--simpul-text-muted);">
                                                        {{ $alat?->kode_alat ?? '-' }} &bull; Belum kembali: <strong>{{ $pendingUnits->count() }} unit</strong>
                                                    </span>
                                                </div>
                                                <div class="d-flex gap-1">
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-simpul-outline py-0 px-2 btn-group-check-all"
                                                        data-detail-id="{{ $detail->id }}"
                                                        style="font-size: 0.72rem;"
                                                    >
                                                        Centang semua
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-simpul-outline py-0 px-2 btn-group-uncheck-all"
                                                        data-detail-id="{{ $detail->id }}"
                                                        style="font-size: 0.72rem;"
                                                    >
                                                        Lepas semua
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="simpul-unit-return-scroll d-flex flex-column gap-2 pe-1">
                                                @foreach ($pendingUnits as $du)
                                                    @php
                                                        $uKode = $du->unitPeralatan?->kode_unit ?? ('#'.$du->unit_peralatan_id);
                                                        $oldDu = $isBatchValidation ? old("unit_returns.{$du->id}") : null;
                                                        $duChecked = $isBatchValidation ? (is_array($oldDu) && ! empty($oldDu['selected'])) : true;
                                                        $duKondisi = $duChecked && isset($oldDu['kondisi_kembali']) ? $oldDu['kondisi_kembali'] : 'baik';
                                                        $duCatatan = $duChecked && isset($oldDu['catatan_kembali']) ? $oldDu['catatan_kembali'] : '';
                                                    @endphp
                                                    <div
                                                        class="row g-2 align-items-center p-2 rounded-2 m-0 batch-unit-row"
                                                        style="background-color: var(--simpul-surface); border: 1px solid var(--simpul-border);"
                                                        data-detail-id="{{ $detail->id }}"
                                                    >
                                                        <div class="col-12 col-sm-3 mt-0 d-flex align-items-center gap-2">
                                                            <input
                                                                class="form-check-input simpul-round-checkbox batch-unit-checkbox m-0"
                                                                type="checkbox"
                                                                name="unit_returns[{{ $du->id }}][selected]"
                                                                value="1"
                                                                id="batchUnitCheck-{{ $du->id }}"
                                                                data-detail-id="{{ $detail->id }}"
                                                                @checked($duChecked)
                                                            >
                                                            <label for="batchUnitCheck-{{ $du->id }}" class="simpul-unit-chip m-0" style="cursor: pointer;">
                                                                {{ $uKode }}
                                                            </label>
                                                        </div>
                                                        <div class="col-12 col-sm-4 mt-0">
                                                            <select
                                                                name="unit_returns[{{ $du->id }}][kondisi_kembali]"
                                                                class="form-select simpul-form-control py-1 px-2 small batch-control"
                                                                @disabled(! $duChecked)
                                                                required
                                                            >
                                                                <option value="baik" @selected($duKondisi === 'baik')>Baik (Tersedia)</option>
                                                                <option value="rusak" @selected($duKondisi === 'rusak')>Rusak</option>
                                                                <option value="hilang" @selected($duKondisi === 'hilang')>Hilang</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-12 col-sm-5 mt-0">
                                                            <input
                                                                type="text"
                                                                name="unit_returns[{{ $du->id }}][catatan_kembali]"
                                                                value="{{ $duCatatan }}"
                                                                maxlength="255"
                                                                class="form-control simpul-form-control py-1 px-2 small batch-control"
                                                                placeholder="Catatan opsional..."
                                                                @disabled(! $duChecked)
                                                            >
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        {{-- Fallback transaksi lama (sebelum 4D): pengembalian berbasis kuantitas --}}
                                        @php
                                            $oldItem = $isBatchValidation ? old("items.{$detail->id}") : null;
                                            $isChecked = $isBatchValidation ? is_array($oldItem) && ! empty($oldItem['selected']) : true;
                                            $valQty = $isChecked && isset($oldItem['jumlah_dikembalikan']) ? $oldItem['jumlah_dikembalikan'] : $sisa;
                                            $valKondisi = $isChecked && isset($oldItem['kondisi_kembali']) ? $oldItem['kondisi_kembali'] : 'baik';
                                            $valCatatan = $isChecked && isset($oldItem['catatan_kondisi']) ? $oldItem['catatan_kondisi'] : '';
                                        @endphp
                                        <div
                                            class="rounded-3 p-3 batch-return-row"
                                            style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);"
                                        >
                                            <div class="d-flex align-items-start gap-3">
                                                <div class="form-check pt-1 mb-0">
                                                    <input
                                                        class="form-check-input simpul-round-checkbox batch-item-checkbox"
                                                        type="checkbox"
                                                        name="items[{{ $detail->id }}][selected]"
                                                        value="1"
                                                        id="batchCheck-{{ $detail->id }}"
                                                        @checked($isChecked)
                                                    >
                                                </div>

                                                <div class="flex-grow-1 min-w-0">
                                                    <label for="batchCheck-{{ $detail->id }}" class="d-block mb-2" style="cursor: pointer;">
                                                        <span class="fw-bold d-block" style="color: var(--simpul-text);">
                                                            {{ $alat?->nama_alat ?? 'Peralatan' }}
                                                            <span class="badge bg-light text-muted border fw-normal ms-1" style="font-size: 0.68rem;">Transaksi lama</span>
                                                        </span>
                                                        <span class="small" style="color: var(--simpul-text-muted);">
                                                            {{ $alat?->kode_alat ?? '-' }} &bull; Sisa belum kembali: <strong>{{ $sisa }} unit</strong>
                                                        </span>
                                                    </label>

                                                    <div class="row g-2 batch-item-fields">
                                                        <div class="col-12 col-sm-4">
                                                            <label class="form-label simpul-form-label small mb-1" for="batchQty-{{ $detail->id }}">
                                                                Jumlah Dikembalikan
                                                            </label>
                                                            <input
                                                                type="number"
                                                                id="batchQty-{{ $detail->id }}"
                                                                name="items[{{ $detail->id }}][jumlah_dikembalikan]"
                                                                value="{{ $valQty }}"
                                                                min="1"
                                                                max="{{ $sisa }}"
                                                                class="form-control simpul-form-control batch-control @error("items.{$detail->id}.jumlah_dikembalikan") is-invalid @enderror"
                                                                @disabled(! $isChecked)
                                                                required
                                                            >
                                                            @error("items.{$detail->id}.jumlah_dikembalikan")
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        <div class="col-12 col-sm-4">
                                                            <label class="form-label simpul-form-label small mb-1" for="batchKondisi-{{ $detail->id }}">
                                                                Kondisi Kembali
                                                            </label>
                                                            <select
                                                                id="batchKondisi-{{ $detail->id }}"
                                                                name="items[{{ $detail->id }}][kondisi_kembali]"
                                                                class="form-select simpul-form-control batch-control @error("items.{$detail->id}.kondisi_kembali") is-invalid @enderror"
                                                                @disabled(! $isChecked)
                                                                required
                                                            >
                                                                <option value="baik" @selected($valKondisi === 'baik')>Baik</option>
                                                                <option value="rusak" @selected($valKondisi === 'rusak')>Rusak</option>
                                                            </select>
                                                            @error("items.{$detail->id}.kondisi_kembali")
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        <div class="col-12 col-sm-4">
                                                            <label class="form-label simpul-form-label small mb-1" for="batchNote-{{ $detail->id }}">
                                                                Catatan Item <span class="text-muted fw-normal">(Opsional)</span>
                                                            </label>
                                                            <input
                                                                type="text"
                                                                id="batchNote-{{ $detail->id }}"
                                                                name="items[{{ $detail->id }}][catatan_kondisi]"
                                                                value="{{ $valCatatan }}"
                                                                class="form-control simpul-form-control batch-control @error("items.{$detail->id}.catatan_kondisi") is-invalid @enderror"
                                                                placeholder="Kondisi / kerusakan..."
                                                                @disabled(! $isChecked)
                                                            >
                                                            @error("items.{$detail->id}.catatan_kondisi")
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                    <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                        <button type="button" class="btn-simpul-outline px-4 py-2" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" id="btnSimpanBatchPengembalian" class="btn btn-simpul-primary px-4 py-2">
                            <i class="bi bi-check2-square me-1"></i>
                            <span>Simpan Pengembalian</span>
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
        @if ($isBatchValidation && $errors->any())
            const modalEl = document.getElementById('modalProsesPengembalian');
            if (modalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(modalEl).show();
            }
        @endif

        const rows = Array.from(document.querySelectorAll('.batch-return-row'));
        const unitRows = Array.from(document.querySelectorAll('.batch-unit-row'));
        const submitBtn = document.getElementById('btnSimpanBatchPengembalian');

        const syncBatchRows = () => {
            let checkedCount = 0;

            rows.forEach((row) => {
                const checkbox = row.querySelector('.batch-item-checkbox');
                const controls = row.querySelectorAll('.batch-control');
                const isChecked = !!(checkbox && checkbox.checked);

                if (isChecked) checkedCount++;

                controls.forEach((el) => {
                    el.disabled = !isChecked;
                });

                row.style.opacity = isChecked ? '1' : '0.62';
            });

            unitRows.forEach((row) => {
                const checkbox = row.querySelector('.batch-unit-checkbox');
                const controls = row.querySelectorAll('.batch-control');
                const isChecked = !!(checkbox && checkbox.checked);

                if (isChecked) checkedCount++;

                controls.forEach((el) => {
                    el.disabled = !isChecked;
                });

                row.style.opacity = isChecked ? '1' : '0.58';
            });

            if (submitBtn) {
                submitBtn.disabled = checkedCount === 0;
            }
        };

        rows.forEach((row) => {
            const checkbox = row.querySelector('.batch-item-checkbox');
            if (checkbox) {
                checkbox.addEventListener('change', syncBatchRows);
            }
        });

        unitRows.forEach((row) => {
            const checkbox = row.querySelector('.batch-unit-checkbox');
            if (checkbox) {
                checkbox.addEventListener('change', syncBatchRows);
            }
        });

        document.querySelectorAll('.btn-group-check-all').forEach((btn) => {
            btn.addEventListener('click', () => {
                const did = btn.dataset.detailId;
                document.querySelectorAll(`.batch-unit-checkbox[data-detail-id="${did}"]`).forEach((cb) => {
                    cb.checked = true;
                });
                syncBatchRows();
            });
        });

        document.querySelectorAll('.btn-group-uncheck-all').forEach((btn) => {
            btn.addEventListener('click', () => {
                const did = btn.dataset.detailId;
                document.querySelectorAll(`.batch-unit-checkbox[data-detail-id="${did}"]`).forEach((cb) => {
                    cb.checked = false;
                });
                syncBatchRows();
            });
        });

        syncBatchRows();

        const formBatch = document.getElementById('formBatchPengembalian');
        if (formBatch && submitBtn) {
            formBatch.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Menyimpan...';
            });
        }
    });
</script>
@endpush
