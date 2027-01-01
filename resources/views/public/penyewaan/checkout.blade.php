@extends('layouts.app')

@section('title', 'Pengajuan Sewa Peralatan')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .flatpickr-day.selected,
        .flatpickr-day.selected:hover,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange {
            background: #432406;
            border-color: #432406;
        }
        .flatpickr-day.today {
            border-color: #8C6239;
        }
    </style>
@endpush

@section('content')
    @php
        $totalUnit = $keranjangs->sum('jumlah');
        $today = date('Y-m-d');
    @endphp

    {{-- Breadcrumb Navigasi --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb simpul-breadcrumb mb-0">
            <li class="breadcrumb-item">
                <a href="{{ route('public.katalog.index') }}">Katalog Alat</a>
            </li>
            <li class="breadcrumb-item">
                <a href="{{ route('public.keranjang.index') }}">Keranjang Sewa</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Pengajuan Sewa</li>
        </ol>
    </nav>

    <div class="mb-4">
        <h1 class="simpul-catalog-title">Pengajuan Sewa Peralatan</h1>
        <p class="simpul-catalog-subtitle">
            Lengkapi data peminjam dan tentukan jadwal sewa untuk menghitung estimasi biaya sebelum mengirim pengajuan.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger simpul-alert alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Mohon periksa kembali formulir pengajuan Anda.</strong>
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

    <form method="POST" action="{{ route('public.penyewaan.store') }}" id="checkoutForm" novalidate>
        @csrf
        @foreach (old('items', $selectedIds ?? $keranjangs->pluck('id')->all()) as $selectedItemId)
            <input type="hidden" name="items[]" value="{{ $selectedItemId }}">
        @endforeach

        <div class="row g-4 align-items-start">
            {{-- Kolom Kiri: Formulir Pengajuan Sewa --}}
            <div class="col-12 col-lg-7">
                {{-- Bagian Data Peminjam --}}
                <div class="simpul-auth-card mb-4" style="max-width: none;">
                    <h2 class="h5 fw-bold mb-1" style="color: var(--simpul-text);">
                        <i class="bi bi-person-badge me-2" style="color: var(--simpul-primary);"></i>Data Peminjam
                    </h2>
                    <p class="small mb-3" style="color: var(--simpul-text-muted);">
                        Pastikan nomor HP/WhatsApp dan alamat aktif agar pengurus mudah menghubungi Anda.
                    </p>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="pemesan_nama" class="form-label simpul-form-label">Nama Lengkap</label>
                            <input
                                type="text"
                                id="pemesan_nama"
                                class="form-control simpul-form-control bg-light"
                                value="{{ $user->name }}"
                                readonly
                            >
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="pemesan_email" class="form-label simpul-form-label">Email</label>
                            <input
                                type="email"
                                id="pemesan_email"
                                class="form-control simpul-form-control bg-light"
                                value="{{ $user->email }}"
                                readonly
                            >
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="no_telp" class="form-label simpul-form-label">
                                Nomor HP / WhatsApp <span class="text-danger">*</span>
                            </label>
                            <input
                                type="tel"
                                id="no_telp"
                                name="no_telp"
                                value="{{ old('no_telp', $user->no_telp) }}"
                                class="form-control simpul-form-control @error('no_telp') is-invalid @enderror"
                                placeholder="Contoh: 081234567890"
                                maxlength="15"
                                required
                            >
                            @error('no_telp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="alamat" class="form-label simpul-form-label">
                                Alamat / Asal Instansi / Gudep <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="alamat"
                                name="alamat"
                                value="{{ old('alamat', $user->alamat) }}"
                                class="form-control simpul-form-control @error('alamat') is-invalid @enderror"
                                placeholder="Contoh: UKM Mapala / Gudep 04.011"
                                maxlength="255"
                                required
                            >
                            @error('alamat')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Bagian Jadwal & Keperluan Sewa --}}
                <div class="simpul-auth-card mb-4" style="max-width: none;">
                    <h2 class="h5 fw-bold mb-1" style="color: var(--simpul-text);">
                        <i class="bi bi-calendar-range me-2" style="color: var(--simpul-primary);"></i>Jadwal &amp; Keperluan Sewa
                    </h2>
                    <p class="small mb-3" style="color: var(--simpul-text-muted);">
                        Tanggal mulai tidak boleh di masa lalu (format tanggal/bulan/tahun). Durasi dihitung inklusif termasuk hari mulai dan selesai.
                    </p>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="tanggal_mulai" class="form-label simpul-form-label">
                                Tanggal Mulai Sewa <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="tanggal_mulai"
                                name="tanggal_mulai"
                                value="{{ old('tanggal_mulai', $today) }}"
                                class="form-control simpul-form-control @error('tanggal_mulai') is-invalid @enderror"
                                placeholder="dd/mm/yyyy"
                                required
                            >
                            @error('tanggal_mulai')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="tanggal_selesai" class="form-label simpul-form-label">
                                Tanggal Selesai Sewa <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="tanggal_selesai"
                                name="tanggal_selesai"
                                value="{{ old('tanggal_selesai', $today) }}"
                                class="form-control simpul-form-control @error('tanggal_selesai') is-invalid @enderror"
                                placeholder="dd/mm/yyyy"
                                required
                            >
                            @error('tanggal_selesai')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="tujuan_kegiatan" class="form-label simpul-form-label">
                                Tujuan Kegiatan <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="tujuan_kegiatan"
                                name="tujuan_kegiatan"
                                value="{{ old('tujuan_kegiatan') }}"
                                class="form-control simpul-form-control @error('tujuan_kegiatan') is-invalid @enderror"
                                placeholder="Contoh: Pentas Seni Teater / Kegiatan Kemah Sanggar"
                                maxlength="255"
                                required
                            >
                            @error('tujuan_kegiatan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="catatan_penyewa" class="form-label simpul-form-label">
                                Catatan Tambahan <span class="text-muted fw-normal">(Opsional)</span>
                            </label>
                            <textarea
                                id="catatan_penyewa"
                                name="catatan_penyewa"
                                rows="3"
                                class="form-control simpul-form-control @error('catatan_penyewa') is-invalid @enderror"
                                placeholder="Contoh: Rencana pengambilan alat pukul 09.00 WIB"
                            >{{ old('catatan_penyewa') }}</textarea>
                            @error('catatan_penyewa')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Bagian Pilihan Pembayaran & Jaminan --}}
                @php
                    $selectedSkema = old('skema_pembayaran', 'dp');
                    $selectedJaminan = old('jenis_jaminan', 'KTP');
                @endphp
                <div class="simpul-auth-card" style="max-width: none;">
                    <h2 class="h5 fw-bold mb-1" style="color: var(--simpul-text);">
                        <i class="bi bi-wallet2 me-2" style="color: var(--simpul-primary);"></i>Pembayaran &amp; Jaminan
                    </h2>
                    <p class="small mb-3" style="color: var(--simpul-text-muted);">
                        Pilih skema pembayaran awal dan dokumen jaminan yang akan diserahkan saat pengambilan alat.
                    </p>

                    <div class="mb-3">
                        <label class="form-label simpul-form-label d-block">
                            Pilihan Pembayaran <span class="text-danger">*</span>
                        </label>
                        <div class="row g-2">
                            <div class="col-12 col-sm-6">
                                <label class="d-flex align-items-start gap-2 rounded-3 p-3 h-100" style="border: 1px solid var(--simpul-border); background-color: var(--simpul-hero-bg); cursor: pointer;">
                                    <input
                                        class="form-check-input mt-1 flex-shrink-0"
                                        type="radio"
                                        name="skema_pembayaran"
                                        value="dp"
                                        @checked($selectedSkema === 'dp')
                                        required
                                    >
                                    <div>
                                        <div class="fw-bold small" style="color: var(--simpul-text);">DP 50% (Minimal Wajib)</div>
                                        <div class="small" style="color: var(--simpul-text-muted); font-size: 0.76rem;">
                                            Bayar awal: <strong id="nominalDpText">Rp 0</strong><br>
                                            Sisa sebelum kembali: <strong id="nominalSisaDpText">Rp 0</strong>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="d-flex align-items-start gap-2 rounded-3 p-3 h-100" style="border: 1px solid var(--simpul-border); background-color: var(--simpul-hero-bg); cursor: pointer;">
                                    <input
                                        class="form-check-input mt-1 flex-shrink-0"
                                        type="radio"
                                        name="skema_pembayaran"
                                        value="lunas"
                                        @checked($selectedSkema === 'lunas')
                                        required
                                    >
                                    <div>
                                        <div class="fw-bold small" style="color: var(--simpul-text);">Lunas 100%</div>
                                        <div class="small" style="color: var(--simpul-text-muted); font-size: 0.76rem;">
                                            Bayar penuh: <strong id="nominalLunasText">Rp 0</strong>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        @error('skema_pembayaran')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                        <div class="rounded-3 p-2 px-3 mt-2 small" style="background-color: var(--simpul-surface-callout); border: 1px solid var(--simpul-callout-border); color: var(--simpul-text-muted);">
                            <i class="bi bi-info-circle me-1"></i>
                            Barang baru dapat diambil setelah pengajuan disetujui dan minimal pembayaran DP 50% diterima pengurus.
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="jenis_jaminan" class="form-label simpul-form-label">
                                Jaminan <span class="text-danger">*</span>
                            </label>
                            <select
                                id="jenis_jaminan"
                                name="jenis_jaminan"
                                class="form-select simpul-form-control @error('jenis_jaminan') is-invalid @enderror"
                                required
                            >
                                <option value="KTP" @selected($selectedJaminan === 'KTP')>KTP</option>
                                <option value="SIM" @selected($selectedJaminan === 'SIM')>SIM</option>
                                <option value="KTM" @selected($selectedJaminan === 'KTM')>KTM</option>
                                <option value="Lainnya" @selected($selectedJaminan === 'Lainnya')>Lainnya</option>
                            </select>
                            @error('jenis_jaminan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6 {{ $selectedJaminan !== 'Lainnya' ? 'd-none' : '' }}" id="jaminanLainnyaWrap">
                            <label for="jaminan_lainnya" class="form-label simpul-form-label">
                                Sebutkan Jenis Jaminan <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                id="jaminan_lainnya"
                                name="jaminan_lainnya"
                                value="{{ old('jaminan_lainnya') }}"
                                class="form-control simpul-form-control @error('jaminan_lainnya') is-invalid @enderror"
                                placeholder="Contoh: Kartu Pelajar / Surat Pengantar"
                                maxlength="100"
                            >
                            @error('jaminan_lainnya')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Alat & Kalkulasi Biaya Otomatis --}}
            <div class="col-12 col-lg-5">
                <div class="simpul-detail-card">
                    <h2 class="h5 fw-bold mb-1" style="color: var(--simpul-text);">Ringkasan Alat &amp; Biaya</h2>
                    <p class="small mb-3" style="color: var(--simpul-text-muted);">
                        Periksa daftar alat yang akan disewa sebelum mengirim pengajuan.
                    </p>

                    {{-- Daftar Ringkas Peralatan --}}
                    <div class="simpul-detail-inner-box mb-3">
                        <div class="d-flex flex-column gap-2">
                            @foreach ($keranjangs as $item)
                                @php
                                    $alat = $item->peralatan;
                                    $itemSubtotal = $item->jumlah * $alat->tarif_harian;
                                @endphp
                                <div class="d-flex justify-content-between align-items-start gap-2 {{ ! $loop->last ? 'pb-2 border-bottom' : '' }}" style="border-color: var(--simpul-callout-border) !important;">
                                    <div>
                                        <div class="small fw-bold" style="color: var(--simpul-text);">{{ $alat->nama_alat }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            {{ $item->jumlah }} unit &times; Rp {{ number_format($alat->tarif_harian, 0, ',', '.') }} / hari
                                        </div>
                                    </div>
                                    <div class="small fw-bold text-nowrap" style="color: var(--simpul-primary);">
                                        Rp {{ number_format($itemSubtotal, 0, ',', '.') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Kalkulasi Biaya Real-Time --}}
                    <div class="simpul-detail-inner-box mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Total Tarif Harian ({{ $totalUnit }} unit)</span>
                            <span class="fw-semibold" style="color: var(--simpul-text);">
                                Rp {{ number_format($totalHarian, 0, ',', '.') }} / hari
                            </span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Durasi Sewa</span>
                            <span class="fw-bold" id="durasiHariText" style="color: var(--simpul-text);">1 Hari</span>
                        </div>

                        <hr class="my-2" style="border-color: var(--simpul-callout-border); opacity: 1;">

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold" style="color: var(--simpul-text);">Estimasi Total Biaya</span>
                            <span class="fs-5 fw-bold" id="estimasiTotalText" style="color: var(--simpul-primary);">
                                Rp {{ number_format($totalHarian, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Peringatan Jika Tanggal Tidak Valid --}}
                    <div id="dateErrorAlert" class="alert alert-danger simpul-alert d-none mb-3" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>
                        Tanggal selesai sewa tidak boleh lebih awal dari tanggal mulai sewa.
                    </div>

                    {{-- Info Status Pengajuan --}}
                    <div class="rounded-3 p-2 px-3 mb-3 small" style="background-color: var(--simpul-badge-success-bg); color: var(--simpul-badge-success-text);">
                        <i class="bi bi-info-circle me-1"></i>
                        Setelah dikirim, pengajuan berstatus <strong>Menunggu Verifikasi</strong> oleh Pengurus Racana.
                    </div>

                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <a href="{{ route('public.keranjang.index') }}" class="btn-simpul-outline flex-fill py-2">
                            <i class="bi bi-arrow-left"></i>
                            <span>Kembali ke Keranjang</span>
                        </a>
                        <button type="submit" id="submitCheckoutBtn" class="btn btn-simpul-primary flex-fill py-2">
                            <i class="bi bi-send-check me-1"></i>
                            <span>Kirim Pengajuan Sewa</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const startInput = document.getElementById('tanggal_mulai');
        const endInput = document.getElementById('tanggal_selesai');
        const durasiEl = document.getElementById('durasiHariText');
        const totalEl = document.getElementById('estimasiTotalText');
        const dateErrorAlert = document.getElementById('dateErrorAlert');
        const submitBtn = document.getElementById('submitCheckoutBtn');
        const totalHarian = {{ (float) $totalHarian }};

        if (!startInput || !endInput || !durasiEl || !totalEl) return;

        const parseUtcDate = (dateStr) => {
            if (!dateStr) return null;
            if (/^\d{2}\/\d{2}\/\d{4}$/.test(dateStr)) {
                const [d, m, y] = dateStr.split('/').map(Number);
                return Date.UTC(y, m - 1, d);
            }
            const parts = dateStr.split('-').map(Number);
            if (parts.length !== 3 || parts.some(isNaN)) return null;
            return Date.UTC(parts[0], parts[1] - 1, parts[2]);
        };

        const formatRupiah = (angka) => {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(angka));
        };

        const recalculate = () => {
            const startUtc = parseUtcDate(startInput.value);
            const endUtc = parseUtcDate(endInput.value);

            if (startUtc === null || endUtc === null) {
                durasiEl.textContent = '-';
                totalEl.textContent = formatRupiah(0);
                return;
            }

            const diffDays = Math.round((endUtc - startUtc) / 86400000) + 1;

            if (diffDays < 1) {
                if (dateErrorAlert) dateErrorAlert.classList.remove('d-none');
                if (submitBtn) submitBtn.disabled = true;
                durasiEl.textContent = '-';
                totalEl.textContent = formatRupiah(0);
                return;
            }

            if (dateErrorAlert) dateErrorAlert.classList.add('d-none');
            if (submitBtn) submitBtn.disabled = false;

            durasiEl.textContent = diffDays + ' Hari';
            const totalBiaya = totalHarian * diffDays;
            const nominalDp = Math.ceil(totalBiaya * 0.5);
            const sisaDp = Math.max(0, totalBiaya - nominalDp);
            totalEl.textContent = formatRupiah(totalBiaya);

            const dpEl = document.getElementById('nominalDpText');
            const sisaDpEl = document.getElementById('nominalSisaDpText');
            const lunasEl = document.getElementById('nominalLunasText');
            if (dpEl) dpEl.textContent = formatRupiah(nominalDp);
            if (sisaDpEl) sisaDpEl.textContent = formatRupiah(sisaDp);
            if (lunasEl) lunasEl.textContent = formatRupiah(totalBiaya);
        };

        // Toggle input jaminan lainnya
        const jenisJaminanEl = document.getElementById('jenis_jaminan');
        const jaminanLainnyaWrap = document.getElementById('jaminanLainnyaWrap');
        const jaminanLainnyaInput = document.getElementById('jaminan_lainnya');
        const syncJaminan = () => {
            if (!jenisJaminanEl || !jaminanLainnyaWrap) return;
            const isLainnya = jenisJaminanEl.value === 'Lainnya';
            jaminanLainnyaWrap.classList.toggle('d-none', !isLainnya);
            if (jaminanLainnyaInput) jaminanLainnyaInput.required = isLainnya;
        };
        if (jenisJaminanEl) {
            jenisJaminanEl.addEventListener('change', syncJaminan);
            syncJaminan();
        }

        let endPicker = null;
        if (typeof flatpickr !== 'undefined') {
            endPicker = flatpickr(endInput, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                altInputClass: endInput.className + ' bg-white',
                minDate: '{{ $today }}',
                locale: 'id',
                allowInput: true,
                onChange: recalculate
            });

            flatpickr(startInput, {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                altInputClass: startInput.className + ' bg-white',
                minDate: '{{ $today }}',
                locale: 'id',
                allowInput: true,
                onChange: function (selectedDates, dateStr) {
                    if (endPicker && dateStr) {
                        endPicker.set('minDate', dateStr);
                    }
                    recalculate();
                }
            });
        }

        startInput.addEventListener('change', recalculate);
        endInput.addEventListener('change', recalculate);
        endInput.addEventListener('input', recalculate);

        recalculate();
    });
</script>
@endpush
