@extends('layouts.app')

@section('title', $peralatan->nama_alat)

@section('content')
    @php
        $katalogUrl = (Auth::check() && Auth::user()->isPublic() && Route::has('public.katalog.index'))
            ? route('public.katalog.index')
            : route('home');
        $kategori = $peralatan->kategori;
        $kategoriUrl = $kategori ? $katalogUrl . '?kategori=' . $kategori->slug : $katalogUrl;
        $addCartUrl = Route::has('public.keranjang.store') ? route('public.keranjang.store') : '#';
        $isAvailable = $peralatan->stok_tersedia > 0;
        $hasTarif = $peralatan->tarif_harian !== null && (float) $peralatan->tarif_harian > 0;
        $canRent = $isAvailable && $hasTarif;
        $satuanLabel = $peralatan->satuan ?: 'unit';

        $kondisiLabel = match ($peralatan->kondisi) {
            'perlu_perawatan' => 'Perlu Perawatan',
            'rusak' => 'Rusak',
            default => 'Baik',
        };
        $kondisiClass = match ($peralatan->kondisi) {
            'perlu_perawatan' => 'simpul-condition-badge--warning',
            'rusak' => 'simpul-stock-badge--empty',
            default => 'simpul-stock-badge--available',
        };

        $spesifikasiItems = collect(preg_split('/\r\n|\r|\n|,/', (string) $peralatan->spesifikasi))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();
    @endphp

    {{-- Breadcrumb Navigasi --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb simpul-breadcrumb mb-0">
            <li class="breadcrumb-item">
                <a href="{{ $katalogUrl }}">Katalog Alat</a>
            </li>
            @if ($kategori)
                <li class="breadcrumb-item">
                    <a href="{{ $kategoriUrl }}">{{ $kategori->nama_kategori }}</a>
                </li>
            @endif
            <li class="breadcrumb-item active" aria-current="page">{{ $peralatan->nama_alat }}</li>
        </ol>
    </nav>

    <div class="mb-4">
        <a href="{{ $katalogUrl }}" class="simpul-back-link mt-0">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog Alat</span>
        </a>
    </div>

    <div class="row g-4 align-items-start">
        {{-- Kolom Kiri: Foto Peralatan Ukuran Besar --}}
        <div class="col-12 col-lg-6">
            <div class="simpul-detail-image-box">
                <img
                    src="{{ $peralatan->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
                    alt="{{ $peralatan->nama_alat }}"
                    decoding="async"
                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                >
            </div>
        </div>

        {{-- Kolom Kanan: Informasi & Form Tambah Keranjang --}}
        <div class="col-12 col-lg-6">
            <div class="simpul-detail-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge rounded-pill px-2 py-1" style="background-color: var(--simpul-primary); color: #fff; font-size: 0.72rem;">
                            {{ $peralatan->kode_alat }}
                        </span>
                        <span class="simpul-category-tag" style="max-width: none;">
                            {{ $kategori->nama_kategori ?? 'Umum' }}
                        </span>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="simpul-stock-badge {{ $kondisiClass }}">
                            Kondisi: {{ $kondisiLabel }}
                        </span>
                        @if ($isAvailable)
                            <span class="simpul-stock-badge simpul-stock-badge--available">
                                <i class="bi bi-box-seam me-1"></i>Tersedia: {{ $peralatan->stok_tersedia }} {{ $satuanLabel }}
                            </span>
                        @else
                            <span class="simpul-stock-badge simpul-stock-badge--empty">
                                Stok Habis
                            </span>
                        @endif
                    </div>
                </div>

                <h1 class="h3 fw-bold mb-2" style="color: var(--simpul-text);">
                    {{ $peralatan->nama_alat }}
                </h1>

                <p class="small mb-3" style="color: var(--simpul-text-muted); line-height: 1.55;">
                    {{ $peralatan->deskripsi ?: 'Belum ada deskripsi lengkap untuk peralatan ini.' }}
                </p>

                {{-- Tarif Harian --}}
                <div class="simpul-detail-inner-box d-flex justify-content-between align-items-center mb-3">
                    <span class="small fw-medium" style="color: var(--simpul-text-muted);">Tarif Sewa Satuan</span>
                    <div>
                        @if ($hasTarif)
                            <span class="fs-5 fw-bold" style="color: var(--simpul-primary);">
                                Rp {{ number_format((float) $peralatan->tarif_harian, 0, ',', '.') }}
                            </span>
                            <span class="small" style="color: var(--simpul-text-muted);">/ {{ $satuanLabel }} / hari</span>
                        @else
                            <span class="simpul-admin-badge simpul-admin-badge--muted">Tarif Belum Ditentukan</span>
                        @endif
                    </div>
                </div>

                @if (! $hasTarif)
                    <div class="alert alert-warning simpul-alert mb-3" role="alert">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Tarif sewa belum ditentukan, hubungi admin untuk informasi penyewaan.
                    </div>
                @endif

                {{-- Daftar Spesifikasi Teknis --}}
                <div class="simpul-detail-inner-box mb-3">
                    <div class="small fw-bold mb-2" style="color: var(--simpul-text);">
                        <i class="bi bi-list-check me-1"></i>Spesifikasi Teknis
                    </div>
                    @if ($spesifikasiItems->isNotEmpty())
                        <ul class="small mb-0 ps-3" style="color: var(--simpul-text-muted); line-height: 1.6;">
                            @foreach ($spesifikasiItems as $spec)
                                <li>{{ $spec }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="small mb-0" style="color: var(--simpul-text-muted);">
                            Informasi spesifikasi teknis belum ditambahkan.
                        </p>
                    @endif
                    <div class="small mt-2 pt-2 border-top" style="border-color: var(--simpul-callout-border) !important; color: var(--simpul-text-muted);">
                        Total inventaris sanggar: <strong>{{ $peralatan->stok_total }} {{ $satuanLabel }}</strong> &middot; Tersedia: <strong>{{ $peralatan->stok_tersedia }} {{ $satuanLabel }}</strong>
                    </div>
                </div>

                {{-- Form Tambah ke Keranjang --}}
                <form method="POST" action="{{ $addCartUrl }}">
                    @csrf
                    <input type="hidden" name="peralatan_id" value="{{ $peralatan->id }}">

                    <div class="simpul-detail-inner-box mb-3">
                        <div class="d-flex justify-content-between align-items-center gap-3">
                            <div>
                                <label for="jumlahSewa" class="small fw-bold d-block" style="color: var(--simpul-text);">
                                    Jumlah Item Disewa
                                </label>
                                <span class="text-muted" style="font-size: 0.74rem;">
                                    @if (! $hasTarif)
                                        Tarif sewa belum ditentukan, hubungi admin untuk informasi penyewaan.
                                    @elseif ($isAvailable)
                                        Maksimal {{ $peralatan->stok_tersedia }} {{ $satuanLabel }} sesuai stok tersedia
                                    @else
                                        Stok peralatan sedang tidak tersedia
                                    @endif
                                </span>
                            </div>

                            <div class="simpul-qty-stepper">
                                <button
                                    type="button"
                                    class="simpul-qty-btn"
                                    id="qtyDecreaseBtn"
                                    aria-label="Kurangi jumlah"
                                    {{ ! $canRent ? 'disabled' : '' }}
                                >
                                    &minus;
                                </button>
                                <input
                                    type="number"
                                    id="jumlahSewa"
                                    name="jumlah"
                                    class="simpul-qty-input"
                                    value="{{ $canRent ? 1 : 0 }}"
                                    min="{{ $canRent ? 1 : 0 }}"
                                    max="{{ $canRent ? $peralatan->stok_tersedia : 0 }}"
                                    {{ ! $canRent ? 'readonly disabled' : 'required' }}
                                >
                                <button
                                    type="button"
                                    class="simpul-qty-btn"
                                    id="qtyIncreaseBtn"
                                    aria-label="Tambah jumlah"
                                    {{ ! $canRent ? 'disabled' : '' }}
                                >
                                    +
                                </button>
                            </div>
                        </div>

                        <hr class="my-2" style="border-color: var(--simpul-callout-border); opacity: 1;">

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small" style="color: var(--simpul-text-muted);">Subtotal Harian</span>
                            <span class="fw-bold" id="subtotalHarianDisplay" style="color: var(--simpul-primary);">
                                @if ($hasTarif)
                                    Rp {{ number_format($isAvailable ? (float) $peralatan->tarif_harian : 0, 0, ',', '.') }}
                                @else
                                    Tarif Belum Ditentukan
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <a href="{{ $katalogUrl }}" class="btn-simpul-outline flex-fill py-2">
                            <i class="bi bi-arrow-left"></i>
                            <span>Kembali ke Katalog</span>
                        </a>

                        @if (! $isAvailable)
                            <button type="button" class="btn flex-fill py-2 btn-simpul-disabled" disabled aria-disabled="true">
                                <i class="bi bi-cart-plus me-1"></i>
                                <span>Stok Habis</span>
                            </button>
                        @elseif (! $hasTarif)
                            <button type="button" class="btn flex-fill py-2 btn-simpul-disabled" disabled aria-disabled="true">
                                <i class="bi bi-info-circle me-1"></i>
                                <span>Tarif Belum Ditentukan</span>
                            </button>
                        @elseif (Auth::check())
                            <button type="submit" class="btn flex-fill py-2 btn-simpul-primary">
                                <i class="bi bi-cart-plus me-1"></i>
                                <span>Tambah ke Keranjang</span>
                            </button>
                        @else
                            <a href="{{ route('login') }}" class="btn flex-fill py-2 btn-simpul-primary">
                                <i class="bi bi-box-arrow-in-right me-1"></i>
                                <span>Login untuk Menyewa</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const qtyInput = document.getElementById('jumlahSewa');
        const btnDec = document.getElementById('qtyDecreaseBtn');
        const btnInc = document.getElementById('qtyIncreaseBtn');
        const subtotalEl = document.getElementById('subtotalHarianDisplay');
        const dailyRate = {{ (float) ($peralatan->tarif_harian ?? 0) }};

        if (!qtyInput || !subtotalEl || qtyInput.disabled) return;

        const minQty = parseInt(qtyInput.min || '1', 10);
        const maxQty = parseInt(qtyInput.max || '1', 10);

        const formatRupiah = (angka) => {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(angka));
        };

        const syncQty = (val) => {
            let num = parseInt(val, 10);
            if (isNaN(num) || num < minQty) num = minQty;
            if (num > maxQty) num = maxQty;
            qtyInput.value = num;
            subtotalEl.textContent = formatRupiah(num * dailyRate);
            if (btnDec) btnDec.disabled = num <= minQty;
            if (btnInc) btnInc.disabled = num >= maxQty;
        };

        if (btnDec) {
            btnDec.addEventListener('click', () => syncQty(parseInt(qtyInput.value, 10) - 1));
        }
        if (btnInc) {
            btnInc.addEventListener('click', () => syncQty(parseInt(qtyInput.value, 10) + 1));
        }
        qtyInput.addEventListener('input', () => syncQty(qtyInput.value));

        syncQty(qtyInput.value);
    });
</script>
@endpush
