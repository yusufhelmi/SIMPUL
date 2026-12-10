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
                            $subtotalHarian = $item->jumlah * ($alat->tarif_harian ?? 0);
                            $stokTersedia = (int) ($alat->stok_tersedia ?? 0);
                            $isRusak = ($alat->kondisi ?? '') === 'rusak';
                            $isOutOfStock = $isRusak || $stokTersedia <= 0;
                            $isExceedingStock = ! $isOutOfStock && $item->jumlah > $stokTersedia;
                            $isItemProblematic = $isOutOfStock || $isExceedingStock;
                            $atStockLimit = ! $isOutOfStock && $item->jumlah >= $stokTersedia;
                        @endphp
                        <div class="simpul-auth-card p-3 p-md-4 {{ $isItemProblematic ? 'border-danger' : '' }}" style="max-width: none;">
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
                                        <span class="{{ $stokTersedia > 0 && ! $isRusak ? 'text-success' : 'text-danger' }} fw-medium">
                                            Tersedia: {{ $stokTersedia }} unit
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
                                            >
                                                &minus;
                                            </button>
                                            <input
                                                type="number"
                                                id="qty-{{ $item->id }}"
                                                name="jumlah"
                                                class="simpul-qty-input simpul-cart-qty-input"
                                                value="{{ $item->jumlah }}"
                                                data-prev="{{ $item->jumlah }}"
                                                step="1"
                                                required
                                            >
                                            <button
                                                type="button"
                                                class="simpul-qty-btn simpul-cart-inc {{ $atStockLimit ? 'opacity-50' : '' }}"
                                                aria-label="Tambah jumlah"
                                                title="{{ $atStockLimit ? 'Sudah mencapai batas stok tersedia' : 'Tambah jumlah' }}"
                                            >
                                                +
                                            </button>
                                        </div>
                                        @if ($atStockLimit)
                                            <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                                Batas stok: {{ $stokTersedia }} unit
                                            </div>
                                        @endif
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
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus barang ini dari keranjang?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-2 py-1" title="Hapus item">
                                            <i class="bi bi-trash3 me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            @if ($isItemProblematic)
                                <div class="alert alert-danger simpul-alert mt-3 mb-0 py-2" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    @if ($isOutOfStock)
                                        Peralatan ini sedang tidak tersedia (stok habis atau rusak). Silakan hapus dari keranjang sebelum melanjutkan pengajuan.
                                    @else
                                        Jumlah yang diminta ({{ $item->jumlah }} unit) melebihi stok tersedia saat ini ({{ $stokTersedia }} unit). Silakan kurangi jumlah atau hapus item ini.
                                    @endif
                                </div>
                            @endif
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

                    @if ($adaStokBermasalah)
                        <div class="alert alert-warning simpul-alert mb-3" role="alert">
                            <i class="bi bi-exclamation-circle-fill me-1"></i>
                            Sesuaikan jumlah atau hapus item yang stoknya bermasalah sebelum mengajukan penyewaan.
                        </div>
                    @else
                        <div class="simpul-role-callout mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            Biaya akhir akan dikalikan <strong>durasi hari sewa</strong> saat pengajuan penyewaan.
                        </div>
                    @endif

                    <div class="d-grid gap-2">
                        @if ($adaStokBermasalah)
                            <button type="button" class="btn btn-simpul-disabled py-2" disabled aria-disabled="true">
                                <i class="bi bi-send-check me-1"></i>
                                Ajukan Penyewaan
                            </button>
                        @else
                            <a href="{{ $checkoutUrl }}" class="btn btn-simpul-primary py-2">
                                <i class="bi bi-send-check me-1"></i>
                                Ajukan Penyewaan
                            </a>
                        @endif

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
        const confirmDeleteMsg = 'Apakah Anda yakin ingin menghapus barang ini dari keranjang?';

        document.querySelectorAll('.simpul-cart-qty-form').forEach(function (form) {
            const input = form.querySelector('.simpul-cart-qty-input');
            const decBtn = form.querySelector('.simpul-cart-dec');
            const incBtn = form.querySelector('.simpul-cart-inc');
            if (!input) return;

            const prevVal = parseInt(input.dataset.prev || input.value || '1', 10);

            if (decBtn) {
                decBtn.addEventListener('click', function () {
                    const current = parseInt(input.value, 10);
                    if (isNaN(current) || current <= 1) {
                        if (confirm(confirmDeleteMsg)) {
                            input.value = 0;
                            form.submit();
                        } else {
                            input.value = prevVal;
                        }
                        return;
                    }

                    input.value = current - 1;
                    form.submit();
                });
            }

            if (incBtn) {
                incBtn.addEventListener('click', function () {
                    const current = parseInt(input.value, 10);
                    input.value = (isNaN(current) ? prevVal : current) + 1;
                    form.submit();
                });
            }

            input.addEventListener('change', function () {
                const val = parseInt(input.value, 10);
                if (isNaN(val)) {
                    input.value = prevVal;
                    return;
                }

                if (val <= 0) {
                    if (confirm(confirmDeleteMsg)) {
                        input.value = 0;
                        form.submit();
                    } else {
                        input.value = prevVal;
                    }
                    return;
                }

                input.value = val;
                form.submit();
            });
        });
    });
</script>
@endpush
