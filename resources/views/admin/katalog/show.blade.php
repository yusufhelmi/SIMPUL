@extends('layouts.admin')

@section('title', $peralatan->nama_alat . ' — Detail Alat')

@section('content')
    @php
        $isAvailable = $peralatan->stok_tersedia > 0 && $peralatan->kondisi !== 'rusak';
        $maxStok = max(1, (int) $peralatan->stok_tersedia);
        $satuanLabel = $peralatan->satuan ?: 'unit';
    @endphp

    {{-- Baris Atas: Kembali & Ikon Keranjang --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="{{ route('admin.katalog.index') }}" class="simpul-back-link mt-0 fw-semibold">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog Alat</span>
        </a>

        <a
            href="{{ route('admin.keranjang.index') }}"
            class="simpul-cart-btn"
            title="Keranjang Peminjaman Internal"
            aria-label="Keranjang Peminjaman Internal"
        >
            <i class="bi bi-cart3"></i>
            @if ($cartCount > 0)
                <span class="simpul-cart-badge">{{ $cartCount }}</span>
            @endif
        </a>
    </div>

    {{-- Kartu Detail 2 Kolom --}}
    <div class="simpul-auth-card p-3 p-md-4 p-lg-5" style="max-width: none;">
        <div class="row g-4 g-lg-5 align-items-center">
            {{-- Kolom Kiri: Foto Besar --}}
            <div class="col-12 col-lg-5">
                <div class="simpul-detail-image-box">
                    <img
                        src="{{ $peralatan->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
                        alt="{{ $peralatan->nama_alat }}"
                        decoding="async"
                        onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                    >
                </div>
            </div>

            {{-- Kolom Kanan: Info & Aksi --}}
            <div class="col-12 col-lg-7">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="small fw-medium" style="color: var(--simpul-text-muted);">
                        {{ $peralatan->kode_alat }} &bull; {{ $peralatan->kategori->nama_kategori ?? 'Umum' }}
                    </span>

                    @if ($isAvailable)
                        <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">
                            Tersedia: {{ $peralatan->stok_tersedia }} {{ $satuanLabel }}
                        </span>
                    @elseif ($peralatan->sedang_dipinjam_internal ?? false)
                        <span class="simpul-admin-badge simpul-admin-badge--dipinjam">
                            Dipinjam Internal
                        </span>
                    @else
                        <span class="simpul-admin-badge simpul-admin-badge--rusak">
                            Stok: 0 {{ $satuanLabel }}
                        </span>
                    @endif
                </div>

                <h1 class="fw-bold mb-3" style="font-size: 1.9rem; color: var(--simpul-text);">
                    {{ $peralatan->nama_alat }}
                </h1>

                <p class="mb-4" style="font-size: 0.92rem; line-height: 1.6; color: var(--simpul-text-muted);">
                    {{ $peralatan->deskripsi ?: 'Belum ada deskripsi lengkap untuk peralatan ini.' }}
                </p>

                {{-- Kotak Krem Stepper Jumlah --}}
                <div
                    class="rounded-3 p-3 mb-3 d-flex justify-content-between align-items-center gap-3"
                    style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);"
                >
                    <div>
                        <div class="small fw-bold" style="color: var(--simpul-text);">Jumlah Unit Dipinjam</div>
                        <div class="text-muted" style="font-size: 0.78rem;">
                            @if ($isAvailable)
                                Maksimal {{ $peralatan->stok_tersedia }} {{ $satuanLabel }} tersedia
                            @else
                                Tidak ada unit tersedia saat ini
                            @endif
                        </div>
                    </div>

                    <div class="simpul-qty-stepper">
                        <button
                            type="button"
                            class="simpul-qty-btn"
                            id="adminDetailDec"
                            aria-label="Kurangi jumlah"
                            {{ ! $isAvailable ? 'disabled' : '' }}
                        >
                            &minus;
                        </button>
                        <input
                            type="number"
                            id="adminDetailQty"
                            class="simpul-qty-input"
                            value="{{ $isAvailable ? 1 : 0 }}"
                            min="{{ $isAvailable ? 1 : 0 }}"
                            max="{{ $isAvailable ? $maxStok : 0 }}"
                            {{ ! $isAvailable ? 'disabled readonly' : '' }}
                        >
                        <button
                            type="button"
                            class="simpul-qty-btn"
                            id="adminDetailInc"
                            aria-label="Tambah jumlah"
                            {{ ! $isAvailable ? 'disabled' : '' }}
                        >
                            +
                        </button>
                    </div>
                </div>

                {{-- Kotak Info Hijau --}}
                <div class="simpul-admin-info-green d-flex align-items-start gap-2 mb-4">
                    <i class="bi bi-patch-check mt-1"></i>
                    <span>
                        Peminjaman internal Admin Instruktur langsung aktif tanpa perlu verifikasi SuperAdmin.
                    </span>
                </div>

                {{-- 2 Tombol Sejajar --}}
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <form method="POST" action="{{ route('admin.keranjang.store') }}" class="flex-fill m-0">
                        @csrf
                        <input type="hidden" name="peralatan_id" value="{{ $peralatan->id }}">
                        <input type="hidden" name="jumlah" id="cartQtyInput" value="{{ $isAvailable ? 1 : 0 }}">
                        <button
                            type="submit"
                            class="btn w-100 py-2 {{ $isAvailable ? 'btn-simpul-outline' : 'btn-simpul-disabled' }}"
                            {{ ! $isAvailable ? 'disabled aria-disabled=true' : '' }}
                        >
                            <i class="bi bi-cart-plus"></i>
                            <span>Tambah ke Keranjang</span>
                        </button>
                    </form>

                    <form method="GET" action="{{ route('admin.peminjaman.create') }}" class="flex-fill m-0">
                        <input type="hidden" name="peralatan_id" value="{{ $peralatan->id }}">
                        <input type="hidden" name="jumlah" id="borrowQtyInput" value="{{ $isAvailable ? 1 : 0 }}">
                        <button
                            type="submit"
                            class="btn w-100 py-2 {{ $isAvailable ? 'btn-simpul-primary' : 'btn-simpul-disabled' }}"
                            {{ ! $isAvailable ? 'disabled aria-disabled=true' : '' }}
                        >
                            <i class="bi bi-clipboard-plus me-1"></i>
                            <span>Pinjam Sekarang</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const qtyInput = document.getElementById('adminDetailQty');
        const decBtn = document.getElementById('adminDetailDec');
        const incBtn = document.getElementById('adminDetailInc');
        const cartQtyInput = document.getElementById('cartQtyInput');
        const borrowQtyInput = document.getElementById('borrowQtyInput');

        if (!qtyInput || qtyInput.disabled) return;

        const minQty = parseInt(qtyInput.min || '1', 10);
        const maxQty = parseInt(qtyInput.max || '1', 10);

        const syncQty = (val) => {
            let num = parseInt(val, 10);
            if (isNaN(num) || num < minQty) num = minQty;
            if (num > maxQty) num = maxQty;

            qtyInput.value = num;
            if (cartQtyInput) cartQtyInput.value = num;
            if (borrowQtyInput) borrowQtyInput.value = num;
            if (decBtn) decBtn.disabled = num <= minQty;
            if (incBtn) incBtn.disabled = num >= maxQty;
        };

        if (decBtn) decBtn.addEventListener('click', () => syncQty(parseInt(qtyInput.value, 10) - 1));
        if (incBtn) incBtn.addEventListener('click', () => syncQty(parseInt(qtyInput.value, 10) + 1));
        qtyInput.addEventListener('input', () => syncQty(qtyInput.value));

        syncQty(qtyInput.value);
    });
</script>
@endpush
