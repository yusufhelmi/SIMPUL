@extends('layouts.app')

@section('title', 'Katalog Peralatan')

@section('content')
    @php
        $landingUrl = route('home');
        $kategoris = $kategoris ?? collect();
        $totalAlat = method_exists($peralatans, 'total') ? $peralatans->total() : $peralatans->count();
    @endphp

    {{-- Hero Section --}}
    <section class="py-3 py-lg-4 mb-4">
        <div class="row g-4 align-items-center">
            <div class="col-12 col-lg-6">
                <span class="simpul-session-pill mb-3">
                    <i class="bi bi-arrow-repeat"></i>
                    <span>Stok Tersinkronisasi Real-Time</span>
                </span>

                <h1 class="fw-bold mb-3" style="font-size: clamp(1.85rem, 3vw, 2.5rem); line-height: 1.2; color: var(--simpul-text);">
                    Sewa Peralatan Pramuka &amp; Kemah Sanggar Racana
                </h1>

                <p class="mb-4" style="font-size: 0.95rem; line-height: 1.6; color: var(--simpul-text-muted);">
                    Cek ketersediaan tenda, kompor, penerangan, hingga perlengkapan panggung secara langsung.
                    Ajukan penyewaan online dan ambil alat di sanggar setelah diverifikasi pengurus.
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <a href="#katalog-peralatan" class="btn btn-simpul-primary px-4 py-2">
                        Lihat Katalog Alat
                    </a>
                    <a href="#panduan-sewa" class="btn-simpul-outline px-4 py-2">
                        Cara Menyewa
                    </a>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div
                    class="rounded-4 p-4 d-flex flex-column justify-content-center align-items-center text-center"
                    style="background-color: #EFE6E0; border: 1px solid var(--simpul-border); min-height: 270px;"
                >
                    <img
                        src="{{ asset('images/logo-simpul.svg') }}"
                        alt="SIMPUL Sanggar Racana"
                        style="width: 68px; height: 68px; border-radius: 16px;"
                        class="mb-3 shadow-sm"
                    >
                    <h2 class="h5 fw-bold mb-1" style="color: var(--simpul-primary);">
                        SIMPUL — Sanggar Racana
                    </h2>
                    <p class="small mb-3" style="color: var(--simpul-text-muted); max-width: 340px;">
                        Sistem Inventaris &amp; Manajemen Peralatan Untuk Logistik Sanggar yang transparan dan mudah diakses.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--simpul-surface); color: var(--simpul-primary); border: 1px solid var(--simpul-border);">
                            {{ $totalAlat }} Peralatan Terdaftar
                        </span>
                        <span class="badge rounded-pill px-3 py-2" style="background-color: var(--simpul-surface); color: var(--simpul-primary); border: 1px solid var(--simpul-border);">
                            {{ $kategoris->count() }} Kategori
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Katalog Peralatan --}}
    <section id="katalog-peralatan" class="pt-3 mb-5">
        <div class="row g-3 align-items-end mb-3">
            <div class="col-12 col-lg-7">
                <h2 class="h4 fw-bold mb-1" style="color: var(--simpul-text);">Katalog Peralatan</h2>
                <p class="small mb-0" style="color: var(--simpul-text-muted);">
                    Pilih perlengkapan yang tersedia untuk disewa oleh masyarakat umum maupun organisasi.
                </p>
            </div>

            <div class="col-12 col-lg-5">
                <form method="GET" action="{{ $landingUrl }}#katalog-peralatan" class="d-flex gap-2">
                    @if (request('kategori'))
                        <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                    @endif
                    <div class="simpul-search-group flex-grow-1">
                        <i class="bi bi-search simpul-search-icon"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            class="form-control simpul-form-control"
                            placeholder="Cari nama alat (mis. tenda, kompor)..."
                            aria-label="Cari nama alat"
                        >
                    </div>
                    <button type="submit" class="btn btn-simpul-primary px-3">Cari</button>
                    @if (request('search') || request('kategori'))
                        <a href="{{ $landingUrl }}#katalog-peralatan" class="btn-simpul-outline px-3">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        {{-- Pill Kategori --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
            <div class="simpul-category-pills">
                <a
                    href="{{ $landingUrl . (request('search') ? '?search=' . urlencode(request('search')) : '') }}#katalog-peralatan"
                    class="simpul-category-pill {{ ! request('kategori') ? 'active' : '' }}"
                >
                    Semua Alat
                </a>
                @foreach ($kategoris as $kategori)
                    @php
                        $isActiveKat = request('kategori') === $kategori->slug;
                        $katQuery = array_filter([
                            'kategori' => $kategori->slug,
                            'search' => request('search'),
                        ]);
                    @endphp
                    <a
                        href="{{ $landingUrl . '?' . http_build_query($katQuery) }}#katalog-peralatan"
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
                <h3 class="h5 fw-bold mb-2">Peralatan tidak ditemukan</h3>
                <p class="text-muted small mb-3">
                    Tidak ada peralatan yang cocok dengan pencarian Anda.
                </p>
                <a href="{{ $landingUrl }}#katalog-peralatan" class="btn btn-simpul-primary px-4">
                    Tampilkan Semua Alat
                </a>
            </div>
        @else
            <div class="row g-4">
                @foreach ($peralatans as $item)
                    @php
                        $detailUrl = Auth::check() && Auth::user()->isPublic()
                            ? route('public.katalog.show', $item->slug)
                            : route('katalog.guest.show', $item->slug);
                        $isAvailable = $item->stok_tersedia > 0;
                        $hasTarif = $item->tarif_harian !== null && (float) $item->tarif_harian > 0;
                        $satuanLabel = $item->satuan ?: 'unit';
                    @endphp
                    <div class="col-12 col-md-6 col-lg-4">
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

                                <h3 class="simpul-equipment-name">
                                    <a href="{{ $detailUrl }}" class="text-decoration-none" style="color: inherit;">
                                        {{ $item->nama_alat }}
                                    </a>
                                </h3>

                                <p class="simpul-equipment-desc">
                                    {{ $item->deskripsi ?: 'Peralatan inventaris Sanggar Racana siap digunakan.' }}
                                </p>

                                <div class="simpul-equipment-footer d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        @if ($hasTarif)
                                            <div class="simpul-price-value">Rp {{ number_format((float) $item->tarif_harian, 0, ',', '.') }}</div>
                                            <div class="simpul-price-unit">per {{ $satuanLabel }} / hari</div>
                                        @else
                                            <div class="small fw-semibold" style="color: var(--simpul-text-muted);">Tarif Belum Ditentukan</div>
                                        @endif
                                    </div>

                                    @if (! $isAvailable)
                                        <button type="button" class="btn btn-simpul-disabled px-3 py-2" disabled>
                                            Stok Habis
                                        </button>
                                    @elseif (! $hasTarif)
                                        <button type="button" class="btn btn-simpul-disabled px-3 py-2" disabled>
                                            Belum Tersedia
                                        </button>
                                    @elseif (Auth::check() && Auth::user()->isPublic())
                                        <form method="POST" action="{{ route('public.keranjang.store') }}">
                                            @csrf
                                            <input type="hidden" name="peralatan_id" value="{{ $item->id }}">
                                            <input type="hidden" name="jumlah" value="1">
                                            <button type="submit" class="btn btn-simpul-primary px-3 py-2">
                                                <i class="bi bi-cart-plus me-1"></i>Tambah ke Keranjang
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('login') }}" class="btn btn-simpul-primary px-3 py-2">
                                            <i class="bi bi-cart-plus me-1"></i>Tambah ke Keranjang
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            @if ($peralatans->hasPages())
                <div class="d-flex justify-content-center mt-4 pt-2 simpul-pagination">
                    {{ $peralatans->withQueryString()->links() }}
                </div>
            @endif
        @endif
    </section>

    {{-- Alur Penyewaan Singkat --}}
    <section id="panduan-sewa" class="pt-3 pb-2">
        <h2 class="h4 fw-bold mb-1" style="color: var(--simpul-text);">Alur Penyewaan Singkat</h2>
        <p class="small mb-4" style="color: var(--simpul-text-muted);">
            Tiga langkah mudah menyewa peralatan logistik Sanggar Racana.
        </p>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="simpul-auth-card h-100" style="max-width: none; padding: 1.35rem;">
                    <div class="mb-2" style="color: var(--simpul-primary); font-size: 1.25rem;">
                        <i class="bi bi-sliders"></i>
                    </div>
                    <h3 class="h6 fw-bold mb-2" style="color: var(--simpul-text);">Pilih Alat &amp; Cek Stok</h3>
                    <p class="small mb-0" style="color: var(--simpul-text-muted); line-height: 1.55;">
                        Masukkan alat yang dibutuhkan ke keranjang penyewaan sesuai stok real-time yang tersedia.
                    </p>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="simpul-auth-card h-100" style="max-width: none; padding: 1.35rem;">
                    <div class="mb-2" style="color: var(--simpul-primary); font-size: 1.25rem;">
                        <i class="bi bi-calendar-event"></i>
                    </div>
                    <h3 class="h6 fw-bold mb-2" style="color: var(--simpul-text);">Tentukan Tanggal Sewa</h3>
                    <p class="small mb-0" style="color: var(--simpul-text-muted); line-height: 1.55;">
                        Login sebagai penyewa, tentukan tanggal mulai serta selesai, lalu kirim pengajuan sewa.
                    </p>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="simpul-auth-card h-100" style="max-width: none; padding: 1.35rem;">
                    <div class="mb-2" style="color: var(--simpul-primary); font-size: 1.25rem;">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <h3 class="h6 fw-bold mb-2" style="color: var(--simpul-text);">Verifikasi &amp; Ambil Alat</h3>
                    <p class="small mb-0" style="color: var(--simpul-text-muted); line-height: 1.55;">
                        Pantau status hingga Disetujui di Riwayat Transaksi sebelum mengambil alat di sanggar.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
