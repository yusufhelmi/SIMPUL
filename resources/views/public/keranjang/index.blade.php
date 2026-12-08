@extends('layouts.app')

@section('title', 'Keranjang Sewa')

@section('content')
    @php
        $checkoutUrl = Route::has('public.penyewaan.checkout') ? route('public.penyewaan.checkout') : '#';
        $katalogUrl = route('public.katalog.index');
    @endphp

    <div class="simpul-catalog-hero mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="simpul-catalog-title">Keranjang Sewa</h1>
                <p class="simpul-catalog-subtitle">
                    Kelola daftar peralatan dan jumlah unit yang akan Anda ajukan untuk penyewaan.
                </p>
            </div>
            <a href="{{ $katalogUrl }}" class="btn-simpul-outline px-3 py-2 text-nowrap">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Katalog</span>
            </a>
        </div>
    </div>

    @if ($items->isEmpty())
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-cart-x"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Keranjang sewa Anda masih kosong</h2>
            <p class="text-muted small mb-3">
                Silakan jelajahi katalog alat terlebih dahulu untuk menambahkan peralatan yang ingin disewa.
            </p>
            <a href="{{ $katalogUrl }}" class="btn btn-simpul-primary px-4">
                <i class="bi bi-grid me-1"></i>
                Lihat Katalog Alat
            </a>
        </div>
    @else
        <div class="row g-4 align-items-start">
            {{-- Kolom Kiri: Daftar Item Keranjang --}}
            <div class="col-12 col-lg-8">
                <div class="d-flex flex-column gap-3">
                    @foreach ($items as $item)
                        @php
                            $alat = $item->peralatan;
                            $subtotalHarian = $item->jumlah * $alat->tarif_harian;
                            $maxStok = max(1, (int) $alat->stok_tersedia);
                        @endphp
                        <div class="simpul-auth-card p-3 p-md-4" style="max-width: none;">
                            <div class="row g-3 align-items-center">
                                {{-- Foto Peralatan --}}
                                <div class="col-4 col-sm-3 col-md-2">
                                    <a href="{{ route('public.katalog.show', $alat->slug) }}" class="d-block rounded-3 overflow-hidden border" style="aspect-ratio: 4 / 3; background-color: var(--simpul-hero-bg); border-color: var(--simpul-border) !important;">
                                        <img
                                            src="{{ $alat->gambar_url }}"
                                            alt="{{ $alat->nama_alat }}"
                                            class="w-100 h-100"
                                            style="object-fit: cover;"
                                            loading="lazy"
                                            decoding="async"
                                            onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                                        >
                                    </a>
                                </div>

                                {{-- Informasi Alat --}}
                                <div class="col-8 col-sm-9 col-md-5">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="badge rounded-pill px-2 py-1" style="background-color: var(--simpul-primary); color: #fff; font-size: 0.68rem;">
                                            {{ $alat->kode_alat }}
                                        </span>
                                        <span class="simpul-category-tag" style="max-width: none;">
                                            {{ $alat->kategori->nama_kategori ?? 'Umum' }}
                                        </span>
                                    </div>

                                    <h2 class="h6 fw-bold mb-1">
                                        <a href="{{ route('public.katalog.show', $alat->slug) }}" class="text-decoration-none" style="color: var(--simpul-text);">
                                            {{ $alat->nama_alat }}
                                        </a>
                                    </h2>

                                    <div class="small" style="color: var(--simpul-text-muted);">
                                        <span class="fw-semibold" style="color: var(--simpul-primary);">
                                            Rp {{ number_format($alat->tarif_harian, 0, ',', '.') }}
                                        </span> / hari
                                        <span class="mx-1">&middot;</span>
                                        <span class="{{ $alat->stok_tersedia > 0 ? 'text-success' : 'text-danger' }} fw-medium">
                                            Tersedia: {{ $alat->stok_tersedia }} unit
                                        </span>
                                    </div>
                                </div>

                                {{-- Kontrol Kuantitas --}}
                                <div class="col-7 col-md-3">
                                    <form method="POST" action="{{ route('public.keranjang.update', $item->id) }}" class="simpul-cart-qty-form">
                                        @csrf
                                        @method('PATCH')
                                        <label for="qty-{{ $item->id }}" class="visually-hidden">Jumlah {{ $alat->nama_alat }}</label>
                                        <div class="simpul-qty-stepper">
                                            <button
                                                type="button"
                                                class="simpul-qty-btn simpul-cart-dec"
                                                aria-label="Kurangi jumlah"
                                                {{ $item->jumlah <= 1 ? 'disabled' : '' }}
                                            >
                                                &minus;
                                            </button>
                                            <input
                                                type="number"
                                                id="qty-{{ $item->id }}"
                                                name="jumlah"
                                                class="simpul-qty-input simpul-cart-qty-input"
                                                value="{{ $item->jumlah }}"
                                                min="1"
                                                max="{{ $maxStok }}"
                                                required
                                            >
                                            <button
                                                type="button"
                                                class="simpul-qty-btn simpul-cart-inc"
                                                aria-label="Tambah jumlah"
                                                {{ $item->jumlah >= $maxStok ? 'disabled' : '' }}
                                            >
                                                +
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                {{-- Subtotal & Hapus --}}
                                <div class="col-5 col-md-2 text-end">
                                    <div class="small text-muted" style="font-size: 0.72rem;">Subtotal / hari</div>
                                    <div class="fw-bold mb-2" style="color: var(--simpul-primary); font-size: 0.92rem;">
                                        Rp {{ number_format($subtotalHarian, 0, ',', '.') }}
                                    </div>

                                    <form
                                        method="POST"
                                        action="{{ route('public.keranjang.destroy', $item->id) }}"
                                        onsubmit="return confirm('Hapus {{ $alat->nama_alat }} dari keranjang sewa?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-2 py-1" title="Hapus item">
                                            <i class="bi bi-trash3 me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Kolom Kanan: Kartu Ringkasan --}}
            <div class="col-12 col-lg-4">
                <div class="simpul-detail-card">
                    <h2 class="h5 fw-bold mb-3" style="color: var(--simpul-text);">Ringkasan Keranjang</h2>

                    <div class="simpul-detail-inner-box mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Total Jenis Alat</span>
                            <span class="fw-bold" style="color: var(--simpul-text);">{{ $totalJenisAlat }} jenis</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Total Unit Disewa</span>
                            <span class="fw-bold" style="color: var(--simpul-text);">{{ $totalUnitDisewa }} unit</span>
                        </div>

                        <hr class="my-2" style="border-color: var(--simpul-callout-border); opacity: 1;">

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold" style="color: var(--simpul-text);">Estimasi Tarif / Hari</span>
                            <span class="fs-5 fw-bold" style="color: var(--simpul-primary);">
                                Rp {{ number_format($estimasiTotalHarian, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="simpul-role-callout mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Biaya akhir akan dikalikan <strong>durasi hari sewa</strong> saat pengajuan penyewaan.
                    </div>

                    <div class="d-grid gap-2">
                        <a href="{{ $checkoutUrl }}" class="btn btn-simpul-primary py-2">
                            <i class="bi bi-send-check me-1"></i>
                            Ajukan Penyewaan
                        </a>
                        <a href="{{ $katalogUrl }}" class="btn-simpul-outline py-2">
                            <i class="bi bi-plus-circle"></i>
                            <span>Tambah Alat Lain</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.simpul-cart-qty-form').forEach(function (form) {
            const input = form.querySelector('.simpul-cart-qty-input');
            const decBtn = form.querySelector('.simpul-cart-dec');
            const incBtn = form.querySelector('.simpul-cart-inc');
            if (!input) return;

            const minVal = parseInt(input.min || '1', 10);
            const maxVal = parseInt(input.max || '1', 10);

            const submitUpdatedQty = (nextVal) => {
                let qty = parseInt(nextVal, 10);
                if (isNaN(qty) || qty < minVal) qty = minVal;
                if (qty > maxVal) qty = maxVal;
                input.value = qty;
                form.submit();
            };

            if (decBtn) {
                decBtn.addEventListener('click', function () {
                    submitUpdatedQty(parseInt(input.value, 10) - 1);
                });
            }

            if (incBtn) {
                incBtn.addEventListener('click', function () {
                    submitUpdatedQty(parseInt(input.value, 10) + 1);
                });
            }

            input.addEventListener('change', function () {
                submitUpdatedQty(input.value);
            });
        });
    });
</script>
@endpush
