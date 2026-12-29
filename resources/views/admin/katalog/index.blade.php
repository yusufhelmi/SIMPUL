@extends('layouts.admin')

@section('title', 'Katalog Alat Sanggar')

@section('content')
    @php
        $totalAlat = method_exists($peralatans, 'total') ? $peralatans->total() : $peralatans->count();
    @endphp

    {{-- Header Halaman --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-3">
        <div>
            <h1 class="simpul-admin-page-title">Katalog Alat Sanggar (Admin Instruktur)</h1>
            <p class="simpul-admin-page-subtitle">
                Cek ketersediaan stok dan kondisi alat untuk keperluan latihan internal sebelum mencatat peminjaman keluar.
            </p>
        </div>

        <div class="d-flex flex-column align-items-lg-end gap-2" style="min-width: 245px;">
            <form method="GET" action="{{ route('admin.katalog.index') }}" class="simpul-search-group w-100">
                @if (request('kategori'))
                    <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                @endif
                <i class="bi bi-search simpul-search-icon"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    class="form-control simpul-form-control"
                    placeholder="Cari nama atau ID alat..."
                    aria-label="Cari nama atau ID alat"
                >
            </form>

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
    </div>

    {{-- Filter Kategori Pill --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
        <div class="simpul-category-pills">
            <a
                href="{{ route('admin.katalog.index', array_filter(['search' => request('search')])) }}"
                class="simpul-category-pill {{ ! request('kategori') ? 'active' : '' }}"
            >
                Semua Paket
            </a>
            @foreach ($kategoris as $kategori)
                <a
                    href="{{ route('admin.katalog.index', array_filter(['kategori' => $kategori->slug, 'search' => request('search')])) }}"
                    class="simpul-category-pill {{ request('kategori') === $kategori->slug ? 'active' : '' }}"
                >
                    {{ $kategori->nama_kategori }}
                </a>
            @endforeach
        </div>

        <span class="text-muted small fw-medium text-nowrap">
            Menampilkan {{ $totalAlat }} alat
        </span>
    </div>

    {{-- Grid Kartu Alat (3 kolom di desktop) --}}
    @if ($peralatans->isEmpty())
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-search"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Peralatan tidak ditemukan</h2>
            <p class="text-muted small mb-3">
                Tidak ada peralatan yang sesuai dengan pencarian atau kategori yang dipilih.
            </p>
            <a href="{{ route('admin.katalog.index') }}" class="btn btn-simpul-primary px-4">
                Tampilkan Semua Alat
            </a>
        </div>
    @else
        <div class="row g-4">
            @foreach ($peralatans as $item)
                @php
                    $isAvailable = $item->stok_tersedia > 0 && $item->kondisi !== 'rusak';
                    $isBorrowedInternal = (bool) ($item->sedang_dipinjam_internal ?? false);
                    $satuanLabel = $item->satuan ?: 'unit';
                @endphp
                <div class="col-12 col-md-6 col-xl-4">
                    <article class="simpul-equipment-card">
                        <a href="{{ route('admin.katalog.show', $item) }}" class="simpul-equipment-thumb d-block">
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
                                <span class="small text-muted text-truncate" style="font-size: 0.74rem;" title="{{ $item->kode_alat }} • {{ $item->kategori->nama_kategori ?? 'Umum' }}">
                                    <span class="fw-semibold">{{ $item->kode_alat }}</span>
                                    &bull;
                                    {{ $item->kategori->nama_kategori ?? 'Umum' }}
                                </span>

                                @if ($isAvailable)
                                    <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Baik</span>
                                @elseif ($isBorrowedInternal)
                                    <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Dipinjam Internal</span>
                                @elseif (($item->sedang_maintenance ?? false) || $item->kondisi === 'rusak')
                                    <span class="simpul-admin-badge simpul-admin-badge--rusak">Maintenance</span>
                                @else
                                    <span class="simpul-admin-badge simpul-admin-badge--muted">Kosong</span>
                                @endif
                            </div>

                            <h2 class="simpul-equipment-name">
                                <a href="{{ route('admin.katalog.show', $item) }}" class="text-decoration-none" style="color: inherit;">
                                    {{ $item->nama_alat }}
                                </a>
                            </h2>

                            <p class="simpul-equipment-desc">
                                {{ $item->deskripsi ?: 'Peralatan inventaris Sanggar Racana.' }}
                            </p>

                            <div class="simpul-equipment-footer d-flex justify-content-between align-items-center gap-2">
                                @if ($isAvailable)
                                    <div style="min-width: 78px;">
                                        <div class="fw-bold small" style="color: var(--simpul-text); line-height: 1.2;">
                                            Stok: {{ $item->stok_tersedia }} {{ $satuanLabel }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Siap latihan</div>
                                    </div>

                                    <div class="simpul-admin-card-actions">
                                        <a href="{{ route('admin.katalog.show', $item) }}" class="btn-simpul-outline py-2 px-2 text-nowrap" style="font-size: 0.78rem;">
                                            Lihat Detail
                                        </a>

                                        <form method="POST" action="{{ route('admin.keranjang.store') }}" class="m-0">
                                            @csrf
                                            <input type="hidden" name="peralatan_id" value="{{ $item->id }}">
                                            <input type="hidden" name="jumlah" value="1">
                                            <button
                                                type="submit"
                                                class="simpul-admin-icon-btn"
                                                title="Tambah 1 unit ke keranjang"
                                                aria-label="Tambah ke keranjang"
                                            >
                                                <i class="bi bi-cart-plus"></i>
                                            </button>
                                        </form>

                                        <a
                                            href="{{ route('admin.peminjaman.create', ['peralatan_id' => $item->id]) }}"
                                            class="btn btn-simpul-primary py-2 px-3 text-nowrap"
                                            style="font-size: 0.78rem;"
                                        >
                                            Pinjam
                                        </a>
                                    </div>
                                @elseif ($isBorrowedInternal)
                                    <div>
                                        <div class="fw-bold small text-danger" style="line-height: 1.2;">
                                            Stok: 0 {{ $satuanLabel }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Catat kembali</div>
                                    </div>

                                    <a href="{{ route('admin.peminjaman.return.form', ['peralatan_id' => $item->id]) }}" class="btn-simpul-outline py-2 px-3 text-nowrap" style="font-size: 0.8rem;">
                                        Kembalikan
                                    </a>
                                @else
                                    <div>
                                        <div class="fw-bold small text-danger" style="line-height: 1.2;">
                                            Stok: 0 {{ $satuanLabel }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Tidak tersedia</div>
                                    </div>

                                    <a href="{{ route('admin.katalog.show', $item) }}" class="btn-simpul-outline py-2 px-3 text-nowrap" style="font-size: 0.8rem;">
                                        Lihat Detail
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
@endsection
