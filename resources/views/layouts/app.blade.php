<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog Peralatan') — SIMPUL</title>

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
<body class="simpul-app-body">
    @php
        $user = Auth::user();
        $dashboardUrl = url('/');
        $roleLabel = 'Pengguna';

        if ($user) {
            $dashboardUrl = match ($user->role) {
                'super_admin' => Route::has('super_admin.dashboard') ? route('super_admin.dashboard') : url('/super-admin/dashboard'),
                'admin' => Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin/dashboard'),
                default => Route::has('public.dashboard') ? route('public.dashboard') : url('/public/dashboard'),
            };
            $roleLabel = match ($user->role) {
                'super_admin' => 'Super Admin',
                'admin' => 'Admin Instruktur',
                default => 'Penyewa Publik',
            };
        }

        $katalogUrl = ($user && $user->isPublic() && Route::has('public.katalog.index'))
            ? route('public.katalog.index')
            : (Route::has('home') ? route('home') : url('/'));
        $keranjangUrl = ($user && $user->isPublic() && Route::has('public.keranjang.index'))
            ? route('public.keranjang.index')
            : ($user ? '#' : route('login'));
        $riwayatUrl = ($user && $user->isPublic() && Route::has('public.riwayat.index'))
            ? route('public.riwayat.index')
            : ($user ? '#' : route('login'));
        $panduanUrl = (Route::has('home') ? route('home') : url('/')) . '#panduan-sewa';
        $cartCount = ($user && $user->isPublic()) ? $user->keranjangs()->sum('jumlah') : 0;
    @endphp

    <nav class="navbar navbar-expand-lg simpul-navbar sticky-top">
        <div class="container">
            <a class="simpul-navbar-brand" href="{{ $katalogUrl }}">
                <img src="{{ asset('images/logo-simpul.svg') }}" alt="Logo SIMPUL" class="simpul-logo-img">
                <div>
                    <span class="simpul-brand-title d-block">SIMPUL</span>
                    <span class="simpul-brand-subtitle d-block">Sanggar Racana</span>
                </div>
            </a>

            <button
                class="navbar-toggler border-0 shadow-none"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#simpulMainNavbar"
                aria-controls="simpulMainNavbar"
                aria-expanded="false"
                aria-label="Buka menu navigasi"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="simpulMainNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 mt-3 mt-lg-0">
                    @auth
                        <li class="nav-item">
                            <a
                                href="{{ $dashboardUrl }}"
                                class="nav-link simpul-nav-link {{ request()->routeIs('*.dashboard') ? 'active' : '' }}"
                            >
                                Dashboard
                            </a>
                        </li>
                    @endauth
                    <li class="nav-item">
                        <a
                            href="{{ $katalogUrl }}"
                            class="nav-link simpul-nav-link {{ request()->routeIs('home', 'katalog.guest.*', 'public.katalog.*') || request()->is('public/katalog*') ? 'active' : '' }}"
                        >
                            Katalog Alat
                        </a>
                    </li>
                    @auth
                        <li class="nav-item">
                            <a
                                href="{{ $keranjangUrl }}"
                                class="nav-link simpul-nav-link {{ request()->routeIs('public.keranjang.*') ? 'active' : '' }}"
                            >
                                Keranjang Sewa
                            </a>
                        </li>
                    @endauth
                    <li class="nav-item">
                        <a
                            href="{{ $riwayatUrl }}"
                            class="nav-link simpul-nav-link {{ request()->routeIs('public.riwayat.*') ? 'active' : '' }}"
                        >
                            Riwayat Sewa
                        </a>
                    </li>
                    @guest
                        <li class="nav-item">
                            <a href="{{ $panduanUrl }}" class="nav-link simpul-nav-link">
                                Panduan Sewa
                            </a>
                        </li>
                    @endguest
                </ul>

                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <a href="{{ $keranjangUrl }}" class="simpul-cart-btn" title="Keranjang Sewa" aria-label="Keranjang Sewa">
                        <i class="bi bi-cart3"></i>
                        @if ($cartCount > 0)
                            <span class="simpul-cart-badge">{{ $cartCount }}</span>
                        @endif
                    </a>

                    @auth
                        @php
                            $initials = collect(explode(' ', trim($user->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                        @endphp
                        <div class="dropdown">
                            <button
                                class="simpul-user-dropdown-btn dropdown-toggle"
                                type="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                            >
                                <span class="simpul-user-avatar">{{ $initials ?: 'U' }}</span>
                                <span class="simpul-user-meta d-none d-sm-block">
                                    <span class="simpul-user-name">{{ $user->name }}</span>
                                    <span class="simpul-user-role">{{ $roleLabel }}</span>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end simpul-dropdown-menu">
                                <li class="px-3 py-2 border-bottom mb-1">
                                    <div class="fw-bold small">{{ $user->name }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $user->email }}</div>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ $dashboardUrl }}">
                                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ $katalogUrl }}">
                                        <i class="bi bi-grid me-2"></i>Katalog Alat
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form method="POST" action="{{ Route::has('logout') ? route('logout') : url('/logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger fw-semibold">
                                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ Route::has('login') ? route('login') : url('/login') }}" class="btn btn-simpul-primary btn-sm px-3 py-2">
                            Login
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main class="simpul-app-main">
        <div class="container">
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
        </div>
    </main>

    <footer class="simpul-footer">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
                <div>
                    <div class="fw-bold small" style="color: var(--simpul-primary);">SIMPUL — Sanggar Pramuka Racana</div>
                    <div class="text-muted" style="font-size: 0.78rem;">
                        Layanan pengambilan &amp; pengembalian alat: Senin–Sabtu, 08.00–16.00 WIB
                    </div>
                </div>
                <div class="text-muted" style="font-size: 0.78rem;">
                    &copy; {{ date('Y') }} Sanggar Pramuka Racana
                </div>
            </div>
        </div>
    </footer>

    {{-- Bootstrap 5 Bundle JS (CDN) --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    @stack('scripts')
</body>
</html>
