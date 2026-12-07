@extends('layouts.app')

@section('title', 'Dashboard Penyewa Publik')

@section('content')
    <div class="simpul-catalog-hero mb-4">
        <span class="simpul-session-pill">
            <i class="bi bi-check-circle"></i>
            <span>Sesi Aktif &middot; Penyewa Publik</span>
        </span>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="simpul-catalog-title">Selamat Datang, {{ Auth::user()->name }}</h1>
                <p class="simpul-catalog-subtitle">
                    Jelajahi katalog perlengkapan Sanggar Racana, masukkan ke keranjang sewa, dan pantau riwayat pengajuan Anda.
                </p>
            </div>
            <a href="{{ route('public.katalog.index') }}" class="btn btn-simpul-primary px-4 py-2 text-nowrap">
                <i class="bi bi-grid me-1"></i>
                Buka Katalog Alat
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="simpul-auth-card" style="max-width: none;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="simpul-card-title mb-0">Informasi Akun Penyewa</h2>
                    <span class="simpul-stock-badge simpul-stock-badge--available">{{ Auth::user()->role }}</span>
                </div>

                <div class="simpul-role-callout mb-3">
                    <div class="mb-1"><strong>Nama:</strong> {{ Auth::user()->name }}</div>
                    <div class="mb-1"><strong>Username:</strong> {{ Auth::user()->username ?? '-' }}</div>
                    <div class="mb-1"><strong>Email:</strong> {{ Auth::user()->email }}</div>
                    <div class="mb-1"><strong>No. HP / WhatsApp:</strong> {{ Auth::user()->no_telp ?? '-' }}</div>
                    <div><strong>Alamat / Instansi:</strong> {{ Auth::user()->alamat ?? '-' }}</div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('public.katalog.index') }}" class="btn btn-simpul-primary px-4">
                        <i class="bi bi-bag-check me-1"></i>
                        Mulai Sewa Peralatan
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-simpul-outline px-4">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Keluar (Logout)</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="simpul-auth-card" style="max-width: none;">
                <h2 class="simpul-card-title">Akses Cepat</h2>
                <p class="simpul-card-subtitle">Pintasan menu utama portal penyewa publik SIMPUL.</p>
                <div class="d-grid gap-2">
                    <a href="{{ route('public.katalog.index') }}" class="btn-simpul-outline justify-content-between px-3">
                        <span><i class="bi bi-grid me-2"></i>Katalog Peralatan</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                    <a href="{{ route('public.katalog.index', ['tersedia' => 1]) }}" class="btn-simpul-outline justify-content-between px-3">
                        <span><i class="bi bi-box-seam me-2"></i>Alat Siap Sewa (Stok Tersedia)</span>
                        <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
