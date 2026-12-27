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
                    Pilih alat yang ingin diajukan penyewaannya, atur jumlah unit, lalu lanjutkan ke formulir pengajuan.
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
                {{-- Bar Pilih Semua --}}
                <div class="simpul-auth-card p-3 mb-3 d-flex justify-content-between align-items-center" style="max-width: none;">
                    <div class="form-check mb-0">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="selectAllCartItems"
                            checked
                        >
                        <label class="form-check-label fw-semibold small" for="selectAllCartItems" style="color: var(--simpul-text);">
                            Pilih Semua Alat ({{ $items->count() }})
                        </label>
                    </div>
                    <span class="text-muted small" id="selectedCountHint">
                        {{ $items->count() }} dari {{ $items->count() }} alat dipilih
                    </span>
                </div>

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
                                {{-- Checkbox Pilih Alat --}}
                                <div class="col-auto">
                                    <div class="form-check mb-0">
                                        <input
                                            class="form-check-input simpul-cart-checkbox"
                                            type="checkbox"
                                            id="select-item-{{ $item->id }}"
                                            value="{{ $item->id }}"
                                            data-qty="{{ $item->jumlah }}"
                                            data-rate="{{ (float) ($alat->tarif_harian ?? 0) }}"
                                            data-problematic="{{ $isItemProblematic ? '1' : '0' }}"
                                            aria-label="Pilih {{ $alat->nama_alat }}"
                                            checked
                                        >
                                    </div>
                                </div>

                                {{-- Foto Peralatan --}}
                                <div class="col-3 col-sm-2">
                                    <a href="{{ route('public.katalog.show', $alat->slug) }}" class="d-block rounded-3 overflow-hidden border" style="aspect-ratio: 4 / 3; background-color: var(--simpul-hero-bg); border-color: var(--simpul-border) !important;">
                                        <img
                                            src="{{ $alat->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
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
                                <div class="col-7 col-sm-8 col-md-4">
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
                                        Peralatan ini sedang tidak tersedia (stok habis atau rusak). Silakan hapus atau jangan centang item ini sebelum melanjutkan pengajuan.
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
                    <h2 class="h5 fw-bold mb-3" style="color: var(--simpul-text);">Ringkasan Pengajuan</h2>

                    <div class="simpul-detail-inner-box mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Alat Dipilih</span>
                            <span class="fw-bold" id="summaryJenisText" style="color: var(--simpul-text);">{{ $totalJenisAlat }} jenis</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Total Unit Disewa</span>
                            <span class="fw-bold" id="summaryUnitText" style="color: var(--simpul-text);">{{ $totalUnitDisewa }} unit</span>
                        </div>

                        <hr class="my-2" style="border-color: var(--simpul-callout-border); opacity: 1;">

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small fw-semibold" style="color: var(--simpul-text);">Estimasi Tarif / Hari</span>
                            <span class="fs-5 fw-bold" id="summaryTarifText" style="color: var(--simpul-primary);">
                                Rp {{ number_format($estimasiTotalHarian, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div id="summaryStockWarning" class="alert alert-warning simpul-alert mb-3 {{ $adaStokBermasalah ? '' : 'd-none' }}" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>
                        Sesuaikan jumlah atau hilangkan centang pada item yang stoknya bermasalah sebelum mengajukan penyewaan.
                    </div>

                    <div id="summaryEmptySelection" class="alert alert-warning simpul-alert mb-3 d-none" role="alert">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Pilih minimal 1 alat untuk diajukan penyewaannya.
                    </div>

                    <div id="summaryInfoCallout" class="simpul-role-callout mb-3 {{ $adaStokBermasalah ? 'd-none' : '' }}">
                        <i class="bi bi-info-circle me-1"></i>
                        Alat yang tidak dicentang akan tetap tersimpan di keranjang Anda.
                    </div>

                    <form method="GET" action="{{ $checkoutUrl }}" id="checkoutSelectedForm" class="d-grid gap-2">
                        <div id="selectedItemsInputs">
                            @foreach ($items as $item)
                                <input type="hidden" name="items[]" value="{{ $item->id }}">
                            @endforeach
                        </div>

                        <button
                            type="submit"
                            id="checkoutSubmitBtn"
                            class="btn py-2 {{ $adaStokBermasalah ? 'btn-simpul-disabled' : 'btn-simpul-primary' }}"
                            {{ $adaStokBermasalah ? 'disabled aria-disabled=true' : '' }}
                        >
                            <i class="bi bi-send-check me-1"></i>
                            Ajukan Penyewaan
                        </button>

                        <a href="{{ $katalogUrl }}" class="btn-simpul-outline py-2">
                            <i class="bi bi-plus-circle"></i>
                            <span>Tambah Alat Lain</span>
                        </a>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const confirmDeleteMsg = 'Apakah Anda yakin ingin menghapus barang ini dari keranjang?';

        // Kontrol ubah kuantitas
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

        // Kontrol checklist pilih alat untuk pengajuan
        const selectAllCheckbox = document.getElementById('selectAllCartItems');
        const itemCheckboxes = Array.from(document.querySelectorAll('.simpul-cart-checkbox'));
        const selectedHint = document.getElementById('selectedCountHint');
        const summaryJenis = document.getElementById('summaryJenisText');
        const summaryUnit = document.getElementById('summaryUnitText');
        const summaryTarif = document.getElementById('summaryTarifText');
        const summaryStockWarning = document.getElementById('summaryStockWarning');
        const summaryEmptySelection = document.getElementById('summaryEmptySelection');
        const summaryInfoCallout = document.getElementById('summaryInfoCallout');
        const selectedInputsWrap = document.getElementById('selectedItemsInputs');
        const checkoutBtn = document.getElementById('checkoutSubmitBtn');

        if (itemCheckboxes.length === 0) return;

        const formatRupiah = (angka) => {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(angka));
        };

        const syncSelection = () => {
            let checkedCount = 0;
            let totalUnits = 0;
            let totalDaily = 0;
            let hasProblematic = false;

            if (selectedInputsWrap) selectedInputsWrap.innerHTML = '';

            itemCheckboxes.forEach(function (cb) {
                if (cb.checked) {
                    checkedCount++;
                    const qty = parseInt(cb.dataset.qty || '0', 10);
                    const rate = parseFloat(cb.dataset.rate || '0');
                    totalUnits += qty;
                    totalDaily += qty * rate;
                    if (cb.dataset.problematic === '1') {
                        hasProblematic = true;
                    }

                    if (selectedInputsWrap) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'items[]';
                        hidden.value = cb.value;
                        selectedInputsWrap.appendChild(hidden);
                    }
                }
            });

            if (selectAllCheckbox) {
                selectAllCheckbox.checked = checkedCount === itemCheckboxes.length;
                selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < itemCheckboxes.length;
            }

            if (selectedHint) {
                selectedHint.textContent = `${checkedCount} dari ${itemCheckboxes.length} alat dipilih`;
            }
            if (summaryJenis) summaryJenis.textContent = `${checkedCount} jenis`;
            if (summaryUnit) summaryUnit.textContent = `${totalUnits} unit`;
            if (summaryTarif) summaryTarif.textContent = formatRupiah(totalDaily);

            const canCheckout = checkedCount > 0 && !hasProblematic;

            if (summaryStockWarning) summaryStockWarning.classList.toggle('d-none', !hasProblematic);
            if (summaryEmptySelection) summaryEmptySelection.classList.toggle('d-none', checkedCount > 0);
            if (summaryInfoCallout) summaryInfoCallout.classList.toggle('d-none', !canCheckout);

            if (checkoutBtn) {
                checkoutBtn.disabled = !canCheckout;
                checkoutBtn.setAttribute('aria-disabled', canCheckout ? 'false' : 'true');
                checkoutBtn.classList.toggle('btn-simpul-primary', canCheckout);
                checkoutBtn.classList.toggle('btn-simpul-disabled', !canCheckout);
            }
        };

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function () {
                itemCheckboxes.forEach(function (cb) {
                    cb.checked = selectAllCheckbox.checked;
                });
                syncSelection();
            });
        }

        itemCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', syncSelection);
        });

        syncSelection();
    });
</script>
@endpush
