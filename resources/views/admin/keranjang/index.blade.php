@extends('layouts.admin')

@section('title', 'Keranjang Peminjaman Internal')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.katalog.index') }}" class="simpul-back-link mt-0 mb-2 fw-semibold">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Katalog Alat</span>
        </a>
        <h1 class="simpul-admin-page-title">Keranjang Peminjaman Internal</h1>
        <p class="simpul-admin-page-subtitle">
            Pilih alat yang akan dipinjam untuk kegiatan Racana, lalu lanjutkan ke pencatatan peminjaman tanpa verifikasi.
        </p>
    </div>

    @if ($items->isEmpty())
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-cart-x"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Keranjang peminjaman internal masih kosong</h2>
            <p class="text-muted small mb-3">
                Silakan pilih peralatan dari Katalog Alat untuk mulai mencatat peminjaman internal.
            </p>
            <a href="{{ route('admin.katalog.index') }}" class="btn btn-simpul-primary px-4">
                <i class="bi bi-clipboard2-check me-1"></i>
                Kembali ke Katalog Alat
            </a>
        </div>
    @else
        <div class="row g-4 align-items-start">
            {{-- Kolom Kiri: Daftar Item --}}
            <div class="col-12 col-lg-8">
                <div class="simpul-admin-select-bar d-flex justify-content-between align-items-center mb-3">
                    <div class="form-check d-flex align-items-center gap-2 mb-0 ps-0">
                        <input
                            class="form-check-input simpul-round-checkbox m-0"
                            type="checkbox"
                            id="adminSelectAll"
                            checked
                        >
                        <label class="form-check-label small fw-bold" for="adminSelectAll" style="color: var(--simpul-text);">
                            Pilih Semua Alat ({{ $items->count() }})
                        </label>
                    </div>

                    <a href="{{ route('admin.katalog.index') }}" class="small fw-semibold text-decoration-none" style="color: var(--simpul-text);">
                        + Tambah Alat Lain
                    </a>
                </div>

                <div class="d-flex flex-column gap-3">
                    @foreach ($items as $item)
                        @php
                            $alat = $item->peralatan;
                            $stokTersedia = (int) ($alat->stok_tersedia ?? 0);
                            $collapseId = 'editQtyCollapse-' . $item->id;
                        @endphp
                        <div class="simpul-admin-cart-card">
                            <div class="d-flex align-items-center gap-3">
                                <input
                                    class="form-check-input simpul-round-checkbox simpul-admin-cart-check m-0 flex-shrink-0"
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    data-qty="{{ $item->jumlah }}"
                                    aria-label="Pilih {{ $alat->nama_alat }}"
                                    checked
                                >

                                <a
                                    href="{{ route('admin.katalog.show', $alat) }}"
                                    class="rounded-3 overflow-hidden border flex-shrink-0 d-block"
                                    style="width: 68px; height: 58px; background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;"
                                >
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

                                <div class="flex-grow-1 min-w-0">
                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                        {{ $alat->kode_alat }} &bull; {{ $alat->kategori->nama_kategori ?? 'Umum' }}
                                    </div>
                                    <div class="fw-bold text-truncate" style="color: var(--simpul-text);">
                                        <a href="{{ route('admin.katalog.show', $alat) }}" class="text-decoration-none" style="color: inherit;">
                                            {{ $alat->nama_alat }}
                                        </a>
                                    </div>
                                    <div class="small text-muted" style="font-size: 0.78rem;">
                                        Stok tersedia: {{ $stokTersedia }} unit
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <span class="small fw-semibold text-nowrap" style="color: var(--simpul-text);">
                                        {{ $item->jumlah }} unit
                                    </span>

                                    <button
                                        type="button"
                                        class="btn-simpul-outline py-1 px-3"
                                        style="font-size: 0.78rem;"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#{{ $collapseId }}"
                                        aria-expanded="false"
                                        aria-controls="{{ $collapseId }}"
                                    >
                                        Ubah
                                    </button>
                                </div>
                            </div>

                            {{-- Collapse Ubah Jumlah & Hapus --}}
                            <div class="collapse mt-3 pt-3 border-top" id="{{ $collapseId }}" style="border-color: var(--simpul-callout-border) !important;">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <form method="POST" action="{{ route('admin.keranjang.update', $item) }}" class="d-flex align-items-center gap-2 m-0">
                                        @csrf
                                        @method('PATCH')
                                        <label for="input-qty-{{ $item->id }}" class="small fw-semibold mb-0">Jumlah:</label>
                                        <input
                                            type="number"
                                            id="input-qty-{{ $item->id }}"
                                            name="jumlah"
                                            value="{{ $item->jumlah }}"
                                            min="1"
                                            max="{{ max(1, $stokTersedia) }}"
                                            class="form-control simpul-form-control py-1 px-2"
                                            style="width: 82px;"
                                            required
                                        >
                                        <button type="submit" class="btn btn-simpul-primary btn-sm px-3">
                                            Simpan
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.keranjang.destroy', $item) }}"
                                        class="m-0"
                                        onsubmit="return confirm('Hapus {{ $alat->nama_alat }} dari keranjang peminjaman internal?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3">
                                            <i class="bi bi-trash3 me-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Pinjam --}}
            <div class="col-12 col-lg-4">
                <div class="simpul-admin-summary-card">
                    <h2 class="h5 fw-bold mb-3" style="color: var(--simpul-text);">Ringkasan Pinjam</h2>

                    <div class="simpul-admin-summary-inner mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Alat Dipilih</span>
                            <span class="fw-bold" id="adminSummaryJenis">{{ $items->count() }} jenis</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span style="color: var(--simpul-text-muted);">Total Unit</span>
                            <span class="fw-bold" id="adminSummaryUnit">{{ $items->sum('jumlah') }} unit</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span style="color: var(--simpul-text-muted);">Persetujuan</span>
                            <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Tanpa Verifikasi</span>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('admin.peminjaman.create') }}" id="adminCheckoutForm">
                        <div id="adminSelectedItemsWrap">
                            @foreach ($items as $item)
                                <input type="hidden" name="items[]" value="{{ $item->id }}">
                            @endforeach
                        </div>

                        <button type="submit" id="adminProceedBtn" class="btn btn-simpul-primary w-100 py-2">
                            <i class="bi bi-arrow-right me-1"></i>
                            <span>Lanjut Catat Peminjaman</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectAll = document.getElementById('adminSelectAll');
        const checks = Array.from(document.querySelectorAll('.simpul-admin-cart-check'));
        const summaryJenis = document.getElementById('adminSummaryJenis');
        const summaryUnit = document.getElementById('adminSummaryUnit');
        const wrap = document.getElementById('adminSelectedItemsWrap');
        const proceedBtn = document.getElementById('adminProceedBtn');

        if (checks.length === 0) return;

        const syncSummary = () => {
            let count = 0;
            let totalUnit = 0;

            if (wrap) wrap.innerHTML = '';

            checks.forEach(function (cb) {
                if (cb.checked) {
                    count++;
                    totalUnit += parseInt(cb.dataset.qty || '0', 10);

                    if (wrap) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'items[]';
                        input.value = cb.value;
                        wrap.appendChild(input);
                    }
                }
            });

            if (selectAll) {
                selectAll.checked = count === checks.length;
                selectAll.indeterminate = count > 0 && count < checks.length;
            }
            if (summaryJenis) summaryJenis.textContent = `${count} jenis`;
            if (summaryUnit) summaryUnit.textContent = `${totalUnit} unit`;
            if (proceedBtn) {
                const disabled = count === 0;
                proceedBtn.disabled = disabled;
                proceedBtn.classList.toggle('btn-simpul-primary', !disabled);
                proceedBtn.classList.toggle('btn-simpul-disabled', disabled);
            }
        };

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checks.forEach((cb) => { cb.checked = selectAll.checked; });
                syncSummary();
            });
        }

        checks.forEach((cb) => cb.addEventListener('change', syncSummary));
        syncSummary();
    });
</script>
@endpush
