@extends('layouts.auth')

@section('title', 'Dashboard Super Admin')

@section('content')
    <div class="simpul-brand-horizontal">
        <img src="{{ asset('images/logo-simpul.svg') }}" alt="Logo SIMPUL" class="simpul-logo-img">
        <div>
            <h1 class="simpul-brand-title">SIMPUL</h1>
            <p class="simpul-brand-subtitle">Panel Koordinator Logistik (Super Admin)</p>
        </div>
    </div>

    <div class="simpul-auth-card simpul-auth-card--register">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h2 class="simpul-card-title mb-1">Dashboard Super Admin</h2>
                <p class="simpul-card-subtitle mb-0">Kelola master inventaris, verifikasi sewa, pengguna, dan laporan.</p>
            </div>
            <span class="badge rounded-pill text-bg-dark px-3 py-2">{{ Auth::user()->role }}</span>
        </div>

        <div class="simpul-role-callout mb-4">
            <div class="mb-1"><strong>Nama:</strong> {{ Auth::user()->name }}</div>
            <div class="mb-1"><strong>Username:</strong> {{ Auth::user()->username ?? '-' }}</div>
            <div class="mb-1"><strong>Email:</strong> {{ Auth::user()->email }}</div>
            <div><strong>Peran:</strong> Super Admin / Koordinator Logistik (<code>{{ Auth::user()->role }}</code>)</div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-simpul-primary w-100">
                <i class="bi bi-box-arrow-right me-1"></i>
                Keluar (Logout)
            </button>
        </form>
    </div>
@endsection
