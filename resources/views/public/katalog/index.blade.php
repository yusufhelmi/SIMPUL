@extends('layouts.app')

@section('title', 'Katalog Alat Sewa Publik')

@section('content')
    @php
        $katalogUrl = Route::has('public.katalog.index') ? route('public.katalog.index') : url('/public/katalog');
        $kategoris = $kategoris ?? collect();
        $totalAlat = method_exists($peralatans, 'total') ? $peralatans->total() : $peralatans->count();
    @endphp

    {{-- Hero & Filter Pencarian --}}
    <section class="simpul-catalog-hero">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
            <div>
                @auth
                    <span class="simpul-session-pill">
                        <i class="bi bi-check-circle"></i>
                        <span>Sesi Aktif &middot; {{ Auth::user()->name }}</span>
                    </span>
                @endauth
                <h1 class="simpul-catalog-title">Katalog Alat Sewa Publik</h1>
                <p class="simpul-catalog-subtitle">
                    Pilih perlengkapan Sanggar Racana yang tersedia untuk dimasukkan ke keranjang dan diajukan penyewaannya.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ $katalogUrl }}" class="simpul-filter-bar">
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-4">
                    <div class="simpul-search-group">
                        <i class="bi bi-search simpul-search-icon"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            class="form-control simpul-form-control"
                            placeholder="Cari nama atau kode alat..."
                            aria-label="Cari nama atau kode alat"
                        >
                    </div>
                </div>

                <div class="col-12 col-md-4 col-lg-3">
                    <select name="kategori" class="form-select simpul-form-control" aria-label="Filter kategori">
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoris as $kategori)
                            <option
                                value="{{ $kategori->slug }}"
                                {{ request('kategori') == $kategori->slug || request('kategori') == $kategori->id ? 'selected' : '' }}
                            >
                                {{ $kategori->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4 col-lg-2">
                    <select name="sort" class="form-select simpul-form-control" aria-label="Urutkan peralatan">
                        <option value="terbaru" {{ request('sort', 'terbaru') === 'terbaru' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                        <option value="termurah" {{ request('sort') === 'termurah' ? 'selected' : '' }}>Harga Termurah</option>
                        <option value="termahal" {{ request('sort') === 'termahal' ? 'selected' : '' }}>Harga Termahal</option>
                    </select>
                </div>

                <div class="col-12 col-md-4 col-lg-3 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                    <div class="form-check me-auto me-lg-2">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="tersedia"
                            value="1"
                            id="filterTersedia"
                            {{ request()->boolean('tersedia') ? 'checked' : '' }}
                        >
                        <label class="form-check-label small fw-medium" for="filterTersedia">
                            Hanya yang tersedia
                        </label>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-simpul-primary px-3 py-2">
                            <i class="bi bi-search me-1"></i>Cari
                        </button>
                        <a href="{{ $katalogUrl }}" class="btn-simpul-outline px-3 py-2">
                            Reset
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </section>

    {{-- Pill Kategori Cepat & Ringkasan Jumlah --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div class="simpul-category-pills">
            <a
                href="{{ $katalogUrl . (request()->except(['kategori', 'page']) ? '?' . http_build_query(request()->except(['kategori', 'page'])) : '') }}"
                class="simpul-category-pill {{ ! request('kategori') ? 'active' : '' }}"
            >
                Semua Alat
            </a>
            @foreach ($kategoris as $kategori)
                @php
                    $isActiveKat = request('kategori') == $kategori->slug || request('kategori') == $kategori->id;
                    $katQuery = array_merge(request()->except(['kategori', 'page']), ['kategori' => $kategori->slug]);
                @endphp
                <a
                    href="{{ $katalogUrl . '?' . http_build_query($katQuery) }}"
                    class="simpul-category-pill {{ $isActiveKat ? 'active' : '' }}"
                >
                    {{ $kategori->nama_kategori }}
                </a>
            @endforeach
        </div>

        <span class="text-muted small fw-medium text-nowrap">
            Menampilkan {{ $totalAlat }} alat
        </span>
    </div>

    {{-- Grid Kartu Peralatan --}}
    @if ($peralatans->isEmpty())
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-search"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Peralatan tidak ditemukan</h2>
            <p class="text-muted small mb-3">
                Tidak ada peralatan yang sesuai dengan kata kunci atau filter yang Anda pilih.
            </p>
            <a href="{{ $katalogUrl }}" class="btn btn-simpul-primary px-4">
                Tampilkan Semua Peralatan
            </a>
        </div>
    @else
        <div class="row g-4">
            @foreach ($peralatans as $item)
                @php
                    $detailUrl = Route::has('public.katalog.show')
                        ? route('public.katalog.show', $item->slug)
                        : url('/public/katalog/' . $item->slug);
                    $addCartUrl = Route::has('public.keranjang.store') ? route('public.keranjang.store') : '#';
                    $isAvailable = $item->stok_tersedia > 0;
                    $hasTarif = $item->tarif_harian !== null && (float) $item->tarif_harian > 0;
                    $canRent = $isAvailable && $hasTarif;
                    $satuanLabel = $item->satuan ?: 'unit';
                @endphp
                <div class="col-12 col-md-6 col-lg-3">
                    <article class="simpul-equipment-card">
                        <a href="{{ $detailUrl }}" class="simpul-equipment-thumb d-block">
                            <img
                                src="{{ $item->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
                                alt="{{ $item->nama_alat }}"
                                loading="lazy"
                                decoding="async"
                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                            >
                        </a>

                        <div class="simpul-equipment-body">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="simpul-category-tag" title="{{ $item->kategori->nama_kategori ?? 'Umum' }}">
                                    {{ $item->kategori->nama_kategori ?? 'Umum' }}
                                </span>
                                @if ($isAvailable)
                                    <span class="simpul-stock-badge simpul-stock-badge--available">
                                        Tersedia: {{ $item->stok_tersedia }} {{ $satuanLabel }}
                                    </span>
                                @else
                                    <span class="simpul-stock-badge simpul-stock-badge--empty">
                                        Stok Habis
                                    </span>
                                @endif
                            </div>

                            <h2 class="simpul-equipment-name">
                                <a href="{{ $detailUrl }}" class="text-decoration-none" style="color: inherit;">
                                    {{ $item->nama_alat }}
                                </a>
                            </h2>

                            <p class="simpul-equipment-desc">
                                {{ $item->deskripsi ?: 'Peralatan inventaris Sanggar Racana siap digunakan untuk kegiatan.' }}
                            </p>

                            <div class="simpul-equipment-footer">
                                <div class="mb-3">
                                    @if ($hasTarif)
                                        <span class="simpul-price-value">Rp {{ number_format((float) $item->tarif_harian, 0, ',', '.') }}</span>
                                        <span class="simpul-price-unit"> / {{ $satuanLabel }} / hari</span>
                                    @else
                                        <span class="small fw-semibold" style="color: var(--simpul-text-muted);">Tarif Belum Ditentukan</span>
                                    @endif
                                </div>

                                <div class="d-flex gap-2">
                                    <a href="{{ $detailUrl }}" class="btn-simpul-outline flex-grow-1 py-2 px-2">
                                        Detail
                                    </a>

                                    <form method="POST" action="{{ $addCartUrl }}" class="flex-grow-1">
                                        @csrf
                                        <input type="hidden" name="peralatan_id" value="{{ $item->id }}">
                                        <input type="hidden" name="jumlah" value="1">
                                        <button
                                            type="submit"
                                            class="btn w-100 py-2 px-2 {{ $canRent ? 'btn-simpul-primary' : 'btn-simpul-disabled' }}"
                                            {{ ! $canRent ? 'disabled aria-disabled=true' : '' }}
                                        >
                                            <i class="bi bi-cart-plus me-1"></i>+ Keranjang
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        {{-- Pagination Bootstrap 5 --}}
        @if (method_exists($peralatans, 'links') && $peralatans->hasPages())
            <div class="d-flex justify-content-center mt-4 pt-2 simpul-pagination">
                {{ $peralatans->withQueryString()->links() }}
            </div>
        @endif
    @endif
@endsection
