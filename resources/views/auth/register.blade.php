@extends('layouts.auth')

@section('title', 'Registrasi Akun Penyewa')

@section('content')
    <div class="simpul-brand-horizontal">
        <img src="{{ asset('images/logo-simpul.svg') }}" alt="Logo SIMPUL" class="simpul-logo-img">
        <div>
            <h1 class="simpul-brand-title">SIMPUL</h1>
            <p class="simpul-brand-subtitle">Sanggar Racana</p>
        </div>
    </div>

    <div class="simpul-auth-card simpul-auth-card--register">
        <h2 class="simpul-card-title">Registrasi Akun Penyewa</h2>
        <p class="simpul-card-subtitle">
            Daftarkan akun publik Anda untuk mulai menyewa perlengkapan Pramuka secara online.
        </p>

        @if ($errors->any())
            <div class="alert alert-danger simpul-alert alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Mohon periksa kembali kolom formulir yang ditandai merah.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="name" class="form-label simpul-form-label">Nama Lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        class="form-control simpul-form-control @error('name') is-invalid @enderror"
                        placeholder="Raka Pratama"
                        maxlength="100"
                        required
                        autofocus
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="username" class="form-label simpul-form-label">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        class="form-control simpul-form-control @error('username') is-invalid @enderror"
                        placeholder="rakapratama24"
                        maxlength="30"
                        required
                    >
                    @error('username')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label simpul-form-label">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control simpul-form-control @error('email') is-invalid @enderror"
                        placeholder="raka@amikom.ac.id"
                        required
                    >
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="no_telp" class="form-label simpul-form-label">Nomor HP / WhatsApp</label>
                    <input
                        type="tel"
                        id="no_telp"
                        name="no_telp"
                        value="{{ old('no_telp') }}"
                        class="form-control simpul-form-control @error('no_telp') is-invalid @enderror"
                        placeholder="081234567890"
                        maxlength="15"
                        required
                    >
                    @error('no_telp')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="alamat" class="form-label simpul-form-label">Alamat / Instansi (Gudep / Organisasi)</label>
                    <input
                        type="text"
                        id="alamat"
                        name="alamat"
                        value="{{ old('alamat') }}"
                        class="form-control simpul-form-control @error('alamat') is-invalid @enderror"
                        placeholder="Gudep 04.011 Sleman / Jl. Ring Road Utara"
                        maxlength="255"
                        required
                    >
                    @error('alamat')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="password" class="form-label simpul-form-label">Password</label>
                    <div class="simpul-password-group">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control simpul-form-control @error('password') is-invalid @enderror"
                            placeholder="Min. 8 karakter (huruf, angka)"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="simpul-password-toggle"
                            data-target="password"
                            aria-label="Tampilkan atau sembunyikan password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="password_confirmation" class="form-label simpul-form-label">Konfirmasi Password</label>
                    <div class="simpul-password-group">
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control simpul-form-control @error('password_confirmation') is-invalid @enderror"
                            placeholder="Ulangi password"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="simpul-password-toggle"
                            data-target="password_confirmation"
                            aria-label="Tampilkan atau sembunyikan konfirmasi password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-simpul-primary w-100 mt-4">
                Daftar Akun
            </button>
        </form>

        <p class="simpul-card-footer-text">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="simpul-link-primary">Masuk di sini</a>
        </p>
    </div>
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
