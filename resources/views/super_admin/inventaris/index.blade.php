@extends('layouts.super_admin')

@section('title', 'Master Data Inventaris')

@push('styles')
    <style>
        .simpul-inv-thumb {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            border: 1px solid var(--simpul-border);
            background-color: var(--simpul-admin-sidebar-bg);
            overflow: hidden;
            flex-shrink: 0;
        }

        .simpul-inv-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .simpul-inv-action-edit {
            color: var(--simpul-text);
            font-size: 0.84rem;
            font-weight: 700;
            text-decoration: none;
        }

        .simpul-inv-action-edit:hover {
            color: var(--simpul-primary);
            text-decoration: underline;
        }

        .simpul-inv-action-delete {
            color: var(--simpul-admin-pill-rose-text);
            font-size: 0.84rem;
            font-weight: 600;
            background: transparent;
            border: none;
            padding: 0;
            cursor: pointer;
        }

        .simpul-inv-action-delete:hover {
            text-decoration: underline;
        }

        .simpul-modal-content {
            border: 1px solid var(--simpul-border);
            border-radius: 16px;
            background-color: var(--simpul-surface);
        }
    </style>
@endpush

@section('content')
    {{-- Header Halaman --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
            <h1 class="simpul-admin-page-title">Master Data Inventaris</h1>
            <p class="simpul-admin-page-subtitle">
                Kelola daftar seluruh alat sanggar (Tambah, Ubah, Hapus). Perubahan langsung tersinkron ke katalog publik.
            </p>
        </div>

        <a
            href="{{ route('super_admin.inventaris.create') }}"
            class="btn btn-simpul-primary d-inline-flex align-items-center justify-content-center gap-2 text-nowrap px-3"
        >
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Alat</span>
        </a>
    </div>

    {{-- Bar Pencarian & Filter Kategori --}}
    <div class="simpul-admin-table-card p-3 mb-3">
        <form method="GET" action="{{ route('super_admin.inventaris.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-lg-5">
                <label for="q" class="simpul-form-label">Cari Alat</label>
                <div class="simpul-search-group">
                    <i class="bi bi-search simpul-search-icon"></i>
                    <input
                        type="text"
                        id="q"
                        name="q"
                        value="{{ $search }}"
                        class="form-control simpul-form-control"
                        placeholder="Cari nama alat atau kode alat..."
                    >
                </div>
            </div>

            <div class="col-12 col-md-4 col-lg-4">
                <label for="kategori_id" class="simpul-form-label">Filter Kategori</label>
                <select id="kategori_id" name="kategori_id" class="form-select simpul-form-control">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoris as $kategori)
                        <option value="{{ $kategori->id }}" @selected((string) $kategoriId === (string) $kategori->id)>
                            {{ $kategori->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-2 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-simpul-primary flex-grow-1">
                    Terapkan
                </button>
                @if ($search !== '' || ($kategoriId !== null && $kategoriId !== ''))
                    <a href="{{ route('super_admin.inventaris.index') }}" class="btn btn-simpul-outline" title="Reset filter">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Inventaris --}}
    <div class="simpul-admin-table-card">
        <div class="table-responsive">
            <table class="table simpul-admin-table align-middle">
                <thead>
                    <tr>
                        <th>Alat</th>
                        <th>Kategori</th>
                        <th>Harga Sewa</th>
                        <th>Stok Tersedia</th>
                        <th>Kondisi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($peralatans as $alat)
                        @php
                            $kondisiBadge = match ($alat->kondisi) {
                                'baik' => ['label' => 'Baik', 'class' => 'simpul-admin-badge--dikembalikan'],
                                'perlu_perawatan' => ['label' => 'Perlu Perawatan', 'class' => 'simpul-admin-badge--dipinjam'],
                                'rusak' => ['label' => 'Rusak', 'class' => 'simpul-admin-badge--rusak'],
                                default => ['label' => ucfirst(str_replace('_', ' ', (string) $alat->kondisi)), 'class' => 'simpul-admin-badge--muted'],
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="simpul-inv-thumb">
                                        <img
                                            src="{{ $alat->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
                                            alt="{{ $alat->nama_alat }}"
                                            onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                                        >
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold" style="color: var(--simpul-text);">{{ $alat->nama_alat }}</div>
                                        <div class="small" style="color: var(--simpul-text-muted);">{{ $alat->kode_alat }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $alat->kategori?->nama_kategori ?? '-' }}</td>
                            <td class="fw-medium text-nowrap">
                                Rp {{ number_format((float) $alat->tarif_harian, 0, ',', '.') }}
                            </td>
                            <td class="text-nowrap">
                                <span class="{{ $alat->stok_tersedia <= 0 ? 'fw-semibold text-danger' : '' }}">
                                    {{ $alat->stok_tersedia }} unit
                                </span>
                            </td>
                            <td>
                                <span class="simpul-admin-badge {{ $kondisiBadge['class'] }}">
                                    {{ $kondisiBadge['label'] }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-3">
                                    <a
                                        href="{{ route('super_admin.inventaris.edit', $alat) }}"
                                        class="simpul-inv-action-edit"
                                    >
                                        Ubah
                                    </a>
                                    <button
                                        type="button"
                                        class="simpul-inv-action-delete"
                                        data-bs-toggle="modal"
                                        data-bs-target="#hapusAlatModal"
                                        data-action="{{ route('super_admin.inventaris.destroy', $alat) }}"
                                        data-nama="{{ $alat->nama_alat }}"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="simpul-empty-icon mx-auto">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--simpul-text);">Belum ada data peralatan</h2>
                                <p class="small mb-3" style="color: var(--simpul-text-muted);">
                                    @if ($search !== '' || ($kategoriId !== null && $kategoriId !== ''))
                                        Tidak ditemukan peralatan yang sesuai dengan pencarian atau filter Anda.
                                    @else
                                        Tambahkan peralatan pertama Anda agar tampil di katalog inventaris.
                                    @endif
                                </p>
                                <a href="{{ route('super_admin.inventaris.create') }}" class="btn btn-simpul-primary btn-sm px-3">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah Alat
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($peralatans->hasPages())
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 px-3 py-3 border-top simpul-pagination" style="border-color: var(--simpul-callout-border) !important;">
                <small style="color: var(--simpul-text-muted);">
                    Menampilkan {{ $peralatans->firstItem() }}–{{ $peralatans->lastItem() }} dari {{ $peralatans->total() }} peralatan
                </small>
                {{ $peralatans->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Hapus --}}
    <div class="modal fade" id="hapusAlatModal" tabindex="-1" aria-labelledby="hapusAlatModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content simpul-modal-content">
                <div class="modal-header border-bottom" style="border-color: var(--simpul-callout-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold" id="hapusAlatModalLabel" style="color: var(--simpul-text);">
                        Konfirmasi Hapus Alat
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2" style="color: var(--simpul-text);">
                        Apakah Anda yakin ingin menghapus data alat ini?
                    </p>
                    <p class="small mb-0" style="color: var(--simpul-text-muted);">
                        Alat yang dipilih: <strong id="hapusAlatNama" style="color: var(--simpul-text);">-</strong>
                    </p>
                </div>
                <div class="modal-footer border-top" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <form id="hapusAlatForm" method="POST" action="" class="m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger fw-semibold px-3" style="border-radius: 8px; padding: 0.65rem 1rem; font-size: 0.84rem;">
                            Ya / Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('hapusAlatModal');
            if (!modalEl) return;

            modalEl.addEventListener('show.bs.modal', function (event) {
                const trigger = event.relatedTarget;
                if (!trigger) return;

                const action = trigger.getAttribute('data-action') || '';
                const nama = trigger.getAttribute('data-nama') || '-';

                document.getElementById('hapusAlatForm').setAttribute('action', action);
                document.getElementById('hapusAlatNama').textContent = nama;
            });
        });
    </script>
@endpush
