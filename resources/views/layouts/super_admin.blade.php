<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel SuperAdmin') — SIMPUL</title>

    {{-- Favicon SIMPUL --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-simpul.svg') }}?v={{ filemtime(public_path('images/logo-simpul.svg')) }}">
    <link rel="shortcut icon" href="{{ asset('images/logo-simpul.svg') }}?v={{ filemtime(public_path('images/logo-simpul.svg')) }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-simpul.svg') }}?v={{ filemtime(public_path('images/logo-simpul.svg')) }}">

    {{-- Google Fonts: Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 CSS (CDN) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    {{-- Bootstrap Icons (CDN) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    {{-- Custom SIMPUL Stylesheet --}}
    <link rel="stylesheet" href="{{ asset('css/simpul.css') }}">
    @stack('styles')
</head>
<body class="simpul-admin-body">
    @php
        $superAdminUser = auth()->user();
        $verifikasiUrl = Route::has('super_admin.verifikasi.index') ? route('super_admin.verifikasi.index') : '#';
        $inventarisUrl = Route::has('super_admin.inventaris.index') ? route('super_admin.inventaris.index') : '#';
        $maintenanceUrl = Route::has('super_admin.maintenance.index') ? route('super_admin.maintenance.index') : '#';
        $peminjamanUrl = Route::has('super_admin.peminjaman.index') ? route('super_admin.peminjaman.index') : '#';
        $rekapitulasiUrl = Route::has('super_admin.rekapitulasi.index') ? route('super_admin.rekapitulasi.index') : '#';
        $akunInstrukturUrl = Route::has('super_admin.akun_instruktur.index') ? route('super_admin.akun_instruktur.index') : '#';

        $isVerifikasiActive = request()->routeIs('super_admin.verifikasi.*');
        $isInventarisActive = request()->routeIs('super_admin.inventaris.*');
        $isMaintenanceActive = request()->routeIs('super_admin.maintenance.*');
        $isPeminjamanActive = request()->routeIs('super_admin.peminjaman.*');
        $isRekapitulasiActive = request()->routeIs('super_admin.rekapitulasi.*');
        $isAkunInstrukturActive = request()->routeIs('super_admin.akun_instruktur.*');
    @endphp

    {{-- Topbar Mobile --}}
    <header class="simpul-admin-topbar">
        <a href="{{ $verifikasiUrl }}" class="simpul-admin-brand mb-0">
            <img src="{{ asset('images/logo-simpul.svg') }}" alt="Logo SIMPUL" class="simpul-logo-img">
            <div>
                <span class="simpul-brand-title d-block">SIMPUL</span>
                <span class="simpul-brand-subtitle d-block">Panel SuperAdmin</span>
            </div>
        </a>

        <button
            class="btn btn-simpul-outline py-1 px-2"
            type="button"
            data-bs-toggle="offcanvas"
            data-bs-target="#superAdminSidebarOffcanvas"
            aria-controls="superAdminSidebarOffcanvas"
            aria-label="Buka menu navigasi"
        >
            <i class="bi bi-list fs-5"></i>
        </button>
    </header>

    <div class="simpul-admin-shell">
        {{-- Sidebar Tetap Desktop --}}
        <aside class="simpul-admin-sidebar" aria-label="Navigasi Super Admin">
            <a href="{{ $verifikasiUrl }}" class="simpul-admin-brand">
                <img src="{{ asset('images/logo-simpul.svg') }}" alt="Logo SIMPUL" class="simpul-logo-img">
                <div>
                    <span class="simpul-brand-title d-block">SIMPUL</span>
                    <span class="simpul-brand-subtitle d-block">Panel SuperAdmin</span>
                </div>
            </a>

            <nav class="flex-grow-1">
                <ul class="simpul-admin-nav">
                    <li>
                        <a
                            href="{{ $verifikasiUrl }}"
                            class="simpul-admin-nav-link {{ $isVerifikasiActive ? 'active' : '' }}"
                        >
                            <i class="bi bi-clipboard-check"></i>
                            <span>Verifikasi Transaksi</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ $inventarisUrl }}"
                            class="simpul-admin-nav-link {{ $isInventarisActive ? 'active' : '' }}"
                        >
                            <i class="bi bi-box-seam"></i>
                            <span>Master Inventaris</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ $maintenanceUrl }}"
                            class="simpul-admin-nav-link {{ $isMaintenanceActive ? 'active' : '' }}"
                        >
                            <i class="bi bi-wrench"></i>
                            <span>Maintenance Alat</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ $peminjamanUrl }}"
                            class="simpul-admin-nav-link {{ $isPeminjamanActive ? 'active' : '' }}"
                        >
                            <i class="bi bi-arrow-left-right"></i>
                            <span>Peminjaman Internal</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ $rekapitulasiUrl }}"
                            class="simpul-admin-nav-link {{ $isRekapitulasiActive ? 'active' : '' }}"
                        >
                            <i class="bi bi-file-earmark-bar-graph"></i>
                            <span>Laporan Rekapitulasi</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="{{ $akunInstrukturUrl }}"
                            class="simpul-admin-nav-link {{ $isAkunInstrukturActive ? 'active' : '' }}"
                        >
                            <i class="bi bi-people"></i>
                            <span>Kelola Akun &amp; Instruktur</span>
                        </a>
                    </li>
                </ul>
            </nav>

            @if ($superAdminUser)
                <div class="simpul-admin-profile-card">
                    <div class="min-w-0">
                        <p class="simpul-admin-profile-name" title="{{ $superAdminUser->name }}">{{ $superAdminUser->name }}</p>
                        <p class="simpul-admin-profile-role">Pengurus Racana</p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button
                            type="submit"
                            class="simpul-admin-logout-btn"
                            title="Keluar (Logout)"
                            aria-label="Keluar (Logout)"
                        >
                            <i class="bi bi-box-arrow-right fs-5"></i>
                        </button>
                    </form>
                </div>
            @endif
        </aside>

        {{-- Offcanvas Sidebar Mobile --}}
        <div
            class="offcanvas offcanvas-start simpul-admin-offcanvas d-lg-none"
            tabindex="-1"
            id="superAdminSidebarOffcanvas"
            aria-labelledby="superAdminSidebarOffcanvasLabel"
        >
            <div class="offcanvas-header border-bottom" style="border-color: var(--simpul-border) !important;">
                <a href="{{ $verifikasiUrl }}" class="simpul-admin-brand mb-0" id="superAdminSidebarOffcanvasLabel">
                    <img src="{{ asset('images/logo-simpul.svg') }}" alt="Logo SIMPUL" class="simpul-logo-img">
                    <div>
                        <span class="simpul-brand-title d-block">SIMPUL</span>
                        <span class="simpul-brand-subtitle d-block">Panel SuperAdmin</span>
                    </div>
                </a>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column p-3">
                <nav class="flex-grow-1">
                    <ul class="simpul-admin-nav">
                        <li>
                            <a
                                href="{{ $verifikasiUrl }}"
                                class="simpul-admin-nav-link {{ $isVerifikasiActive ? 'active' : '' }}"
                            >
                                <i class="bi bi-clipboard-check"></i>
                                <span>Verifikasi Transaksi</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ $inventarisUrl }}"
                                class="simpul-admin-nav-link {{ $isInventarisActive ? 'active' : '' }}"
                            >
                                <i class="bi bi-box-seam"></i>
                                <span>Master Inventaris</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ $maintenanceUrl }}"
                                class="simpul-admin-nav-link {{ $isMaintenanceActive ? 'active' : '' }}"
                            >
                                <i class="bi bi-wrench"></i>
                                <span>Maintenance Alat</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ $peminjamanUrl }}"
                                class="simpul-admin-nav-link {{ $isPeminjamanActive ? 'active' : '' }}"
                            >
                                <i class="bi bi-arrow-left-right"></i>
                                <span>Peminjaman Internal</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ $rekapitulasiUrl }}"
                                class="simpul-admin-nav-link {{ $isRekapitulasiActive ? 'active' : '' }}"
                            >
                                <i class="bi bi-file-earmark-bar-graph"></i>
                                <span>Laporan Rekapitulasi</span>
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ $akunInstrukturUrl }}"
                                class="simpul-admin-nav-link {{ $isAkunInstrukturActive ? 'active' : '' }}"
                            >
                                <i class="bi bi-people"></i>
                                <span>Kelola Akun &amp; Instruktur</span>
                            </a>
                        </li>
                    </ul>
                </nav>

                @if ($superAdminUser)
                    <div class="simpul-admin-profile-card">
                        <div class="min-w-0">
                            <p class="simpul-admin-profile-name" title="{{ $superAdminUser->name }}">{{ $superAdminUser->name }}</p>
                            <p class="simpul-admin-profile-role">Pengurus Racana</p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button
                                type="submit"
                                class="simpul-admin-logout-btn"
                                title="Keluar (Logout)"
                                aria-label="Keluar (Logout)"
                            >
                                <i class="bi bi-box-arrow-right fs-5"></i>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        {{-- Area Konten Utama --}}
        <main class="simpul-admin-content">
            @if (session('success'))
                <div class="alert alert-success simpul-alert alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger simpul-alert alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-info simpul-alert alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Bootstrap 5 Bundle JS (CDN) --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    @stack('scripts')
</body>
</html>
