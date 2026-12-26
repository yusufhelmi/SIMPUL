@extends('layouts.super_admin')

@section('title', 'Dashboard Super Admin')

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
            <h1 class="simpul-admin-page-title">Dashboard Super Admin</h1>
            <p class="simpul-admin-page-subtitle">
                Selamat datang, <strong>{{ Auth::user()->name }}</strong>. Kelola master inventaris, verifikasi penyewaan publik, maintenance alat, dan rekapitulasi laporan.
            </p>
        </div>

        <a href="{{ route('super_admin.inventaris.index') }}" class="btn btn-simpul-primary d-inline-flex align-items-center gap-2 text-nowrap">
            <i class="bi bi-box-seam"></i>
            <span>Kelola Inventaris</span>
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <p class="simpul-admin-stat-label">Master Inventaris</p>
                <div class="d-flex align-items-baseline justify-content-between gap-2">
                    <span class="simpul-admin-stat-value mb-0">
                        <i class="bi bi-box-seam fs-3"></i>
                    </span>
                    <a href="{{ route('super_admin.inventaris.index') }}" class="simpul-admin-detail-link">
                        Buka <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <p class="simpul-admin-stat-caption mt-2">Tambah, ubah, dan hapus data peralatan sanggar</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <p class="simpul-admin-stat-label">Maintenance Alat</p>
                <div class="d-flex align-items-baseline justify-content-between gap-2">
                    <span class="simpul-admin-stat-value mb-0">
                        <i class="bi bi-wrench fs-3"></i>
                    </span>
                    <a href="{{ route('admin.maintenance.index') }}" class="simpul-admin-detail-link">
                        Buka <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <p class="simpul-admin-stat-caption mt-2">Pantau perbaikan dan kondisi peralatan</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="simpul-admin-stat-card">
                <p class="simpul-admin-stat-label">Informasi Akun</p>
                <p class="mb-1 fw-semibold" style="color: var(--simpul-text);">{{ Auth::user()->email }}</p>
                <p class="simpul-admin-stat-caption">Peran: <code>{{ Auth::user()->role }}</code></p>
            </div>
        </div>
    </div>
@endsection
