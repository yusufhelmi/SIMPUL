@extends('layouts.auth')

@section('title', 'Masuk ke Akun')

@section('content')
    <div class="simpul-brand-vertical">
        <img src="{{ asset('images/logo-simpul.svg') }}" alt="Logo SIMPUL" class="simpul-logo-img">
        <h1 class="simpul-brand-title">SIMPUL</h1>
        <p class="simpul-brand-subtitle">Sistem Inventaris &amp; Manajemen Peralatan Sanggar Racana</p>
    </div>

    <div class="simpul-auth-card simpul-auth-card--login">
        <h2 class="simpul-card-title">Masuk ke Akun</h2>
        <p class="simpul-card-subtitle">
            Masuk menggunakan akun Anda. Sistem akan mengarahkan otomatis ke halaman sesuai peran akun.
        </p>

        @if (session('status'))
            <div class="alert alert-success simpul-alert alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i>
                {{ session('status') }}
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

        @if ($errors->any())
            <div class="alert alert-danger simpul-alert alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div>
                        <strong>Gagal masuk.</strong> Periksa kembali data yang Anda masukkan.
                        <ul class="mb-0 mt-1 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="login" class="form-label simpul-form-label">Username atau Email</label>
                <input
                    type="text"
                    id="login"
                    name="login"
                    value="{{ old('login') }}"
                    class="form-control simpul-form-control @error('login') is-invalid @enderror"
                    placeholder="Contoh: budipramuka atau budi@email.com"
                    autocomplete="username"
                    required
                    autofocus
                >
                @error('login')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="password" class="form-label simpul-form-label mb-0">Kata Sandi</label>
                    <a href="#" class="simpul-link-accent">Lupa kata sandi?</a>
                </div>
                <div class="simpul-password-group">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control simpul-form-control @error('password') is-invalid @enderror"
                        placeholder="Minimal 8 karakter"
                        autocomplete="current-password"
                        required
                    >
                    <button
                        type="button"
                        class="simpul-password-toggle"
                        data-target="password"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-check mb-3">
                <input
                    class="form-check-input"
                    type="checkbox"
                    id="remember"
                    name="remember"
                    value="1"
                    @checked(old('remember'))
                >
                <label class="form-check-label small" for="remember" style="color: var(--simpul-text-muted);">
                    Ingat saya
                </label>
            </div>

            <button type="submit" class="btn btn-simpul-primary w-100 mt-1">
                Masuk
            </button>
        </form>

        <div class="simpul-divider">
            <span>atau</span>
        </div>

        <a href="{{ route('google.redirect') }}" class="btn-simpul-outline w-100">
            <i class="bi bi-google"></i>
            <span>Masuk dengan Google</span>
        </a>

        <p class="simpul-card-footer-text">
            Belum punya akun penyewa?
            <a href="{{ route('register') }}" class="simpul-link-primary">Daftar sekarang</a>
        </p>
    </div>

    <a href="{{ route('home') }}" class="simpul-back-link">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali ke Katalog Alat</span>
    </a>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.simpul-password-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.target);
                const icon = this.querySelector('i');
                if (!input || !icon) return;

                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                icon.classList.toggle('bi-eye', !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            });
        });
    });
</script>
@endpush
