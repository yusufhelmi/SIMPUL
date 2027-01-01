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

        .simpul-status-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .simpul-status-tab {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.48rem 0.95rem;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--simpul-text-muted);
            background-color: var(--simpul-surface);
            border: 1px solid var(--simpul-input-border);
            transition: all 0.15s ease;
        }

        .simpul-status-tab:hover {
            border-color: var(--simpul-primary);
            color: var(--simpul-primary);
        }

        .simpul-status-tab.active {
            background-color: var(--simpul-primary);
            border-color: var(--simpul-primary);
            color: #FFFFFF;
        }

        .simpul-status-tab .badge-count {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.12rem 0.48rem;
            border-radius: 999px;
            background-color: rgba(67, 36, 6, 0.12);
            color: var(--simpul-primary);
            line-height: 1.25;
        }

        .simpul-status-tab.active .badge-count {
            background-color: rgba(255, 255, 255, 0.28);
            color: #FFFFFF;
        }
    </style>
@endpush

@section('content')
    @php
        $tabs = [
            'semua' => ['label' => 'Semua', 'count' => $countSemua ?? 0],
            'publik' => ['label' => 'Alat Publik', 'count' => $countPublik ?? 0],
            'internal' => ['label' => 'Alat Internal', 'count' => $countInternal ?? 0],
        ];
    @endphp

    {{-- Header Halaman --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
            <h1 class="simpul-admin-page-title">Master Data Inventaris</h1>
            <p class="simpul-admin-page-subtitle">
                Kelola daftar alat sewa publik dan peminjaman internal (Tambah, Ubah, Hapus) beserta kategori/paket.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button
                type="button"
                class="btn btn-simpul-outline d-inline-flex align-items-center justify-content-center gap-2 text-nowrap px-3"
                data-bs-toggle="modal"
                data-bs-target="#kelolaKategoriModal"
            >
                <i class="bi bi-tags"></i>
                <span>Kelola Kategori / Paket</span>
            </button>

            <a
                href="{{ route('super_admin.inventaris.create', $peruntukan !== 'semua' ? ['peruntukan' => $peruntukan] : []) }}"
                class="btn btn-simpul-primary d-inline-flex align-items-center justify-content-center gap-2 text-nowrap px-3"
            >
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Alat</span>
            </a>
        </div>
    </div>

    {{-- Alert Validasi Kategori --}}
    @if ($errors->has('nama_kategori') || $errors->has('peruntukan'))
        <div class="alert alert-danger simpul-alert alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ $errors->first('nama_kategori') ?: $errors->first('peruntukan') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    {{-- Tab Peruntukan + Pencarian & Filter Kategori --}}
    <div class="simpul-admin-table-card p-3 mb-3">
        <div class="simpul-status-tabs mb-3" role="tablist" aria-label="Filter peruntukan alat">
            @foreach ($tabs as $key => $tab)
                <a
                    href="{{ route('super_admin.inventaris.index', array_filter(['peruntukan' => $key !== 'semua' ? $key : null, 'q' => $search !== '' ? $search : null])) }}"
                    class="simpul-status-tab {{ $peruntukan === $key ? 'active' : '' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    @if ($tab['count'] > 0)
                        <span class="badge-count">{{ $tab['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('super_admin.inventaris.index') }}" class="row g-2 align-items-end">
            @if ($peruntukan !== 'semua')
                <input type="hidden" name="peruntukan" value="{{ $peruntukan }}">
            @endif
            <div class="col-12 col-md-5 col-lg-5">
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
                <label for="kategori_id" class="simpul-form-label">Filter Kategori / Paket</label>
                <select id="kategori_id" name="kategori_id" class="form-select simpul-form-control">
                    <option value="">Semua Kategori / Paket</option>
                    @foreach ($kategoris as $kategori)
                        @if ($peruntukan === 'semua' || $kategori->peruntukan === $peruntukan)
                            <option value="{{ $kategori->id }}" @selected((string) $kategoriId === (string) $kategori->id)>
                                {{ $kategori->nama_kategori }} ({{ $kategori->peruntukan === 'internal' ? 'Internal' : 'Publik' }})
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-3 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-simpul-primary flex-grow-1">
                    Terapkan
                </button>
                @if ($search !== '' || ($kategoriId !== null && $kategoriId !== ''))
                    <a
                        href="{{ route('super_admin.inventaris.index', $peruntukan !== 'semua' ? ['peruntukan' => $peruntukan] : []) }}"
                        class="btn btn-simpul-outline"
                        title="Reset filter"
                    >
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
                        <th>Peruntukan</th>
                        <th>Kategori / Paket</th>
                        <th>Harga Sewa</th>
                        <th>Stok (Tersedia / Total)</th>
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
                            $satuanLabel = $alat->satuan ?: 'unit';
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
                            <td>
                                @if ($alat->peruntukan === 'internal')
                                    <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Internal</span>
                                @else
                                    <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Publik</span>
                                @endif
                            </td>
                            <td>{{ $alat->kategori?->nama_kategori ?? '-' }}</td>
                            <td class="text-nowrap">
                                @if ($alat->peruntukan === 'internal')
                                    <span class="small" style="color: var(--simpul-text-muted);">—</span>
                                @elseif ($alat->tarif_harian === null || (float) $alat->tarif_harian <= 0)
                                    <span class="simpul-admin-badge simpul-admin-badge--muted">Tarif belum ditentukan</span>
                                @else
                                    <span class="fw-medium">Rp {{ number_format((float) $alat->tarif_harian, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                @php
                                    $unitTotal = $alat->units_count > 0 ? $alat->units_count : $alat->stok_total;
                                    $unitTersedia = $alat->units_count > 0 ? $alat->units_tersedia_count : $alat->stok_tersedia;
                                @endphp
                                <span class="{{ $unitTersedia <= 0 ? 'fw-semibold text-danger' : 'fw-semibold' }}">
                                    {{ $unitTersedia }} / {{ $unitTotal }}
                                </span>
                                <span class="small" style="color: var(--simpul-text-muted);">{{ $satuanLabel }}</span>
                            </td>
                            <td>
                                <span class="simpul-admin-badge {{ $kondisiBadge['class'] }}">
                                    {{ $kondisiBadge['label'] }}
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-3">
                                    <a
                                        href="{{ route('super_admin.inventaris.units', $alat) }}"
                                        class="btn btn-sm btn-simpul-outline py-1 px-2"
                                        title="Kelola unit fisik {{ $alat->nama_alat }}"
                                    >
                                        <i class="bi bi-upc-scan me-1"></i>Kelola Unit
                                    </a>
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
                            <td colspan="7" class="text-center py-5">
                                <div class="simpul-empty-icon mx-auto">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--simpul-text);">Belum ada data peralatan</h2>
                                <p class="small mb-3" style="color: var(--simpul-text-muted);">
                                    @if ($search !== '' || ($kategoriId !== null && $kategoriId !== '') || $peruntukan !== 'semua')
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

    {{-- Modal Konfirmasi Hapus Alat --}}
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

    {{-- Modal Kelola Kategori / Paket --}}
    <div class="modal fade" id="kelolaKategoriModal" tabindex="-1" aria-labelledby="kelolaKategoriModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content simpul-modal-content" style="max-height: min(90dvh, calc(100vh - 2rem));">
                <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;">
                    <div>
                        <h2 class="modal-title fs-5 fw-bold mb-0" id="kelolaKategoriModalLabel" style="color: var(--simpul-text);">
                            Kelola Kategori / Paket
                        </h2>
                        <div class="small" style="color: var(--simpul-text-muted);">
                            Pisahkan kategori sewa publik dan paket alat peminjaman internal (contoh: Paket A, Paket B, Paket C).
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4" style="overflow-y: auto;">
                    {{-- Form Tambah Kategori / Paket Baru --}}
                    <form method="POST" action="{{ route('super_admin.inventaris.kategori.store') }}" class="rounded-3 p-3 mb-4" style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);">
                        @csrf
                        <h3 class="h6 fw-bold mb-3" style="color: var(--simpul-text);">Tambah Kategori / Paket Baru</h3>
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-5">
                                <label for="katNamaBaru" class="simpul-form-label small mb-1">Nama Kategori / Paket</label>
                                <input
                                    type="text"
                                    id="katNamaBaru"
                                    name="nama_kategori"
                                    class="form-control simpul-form-control"
                                    placeholder="Contoh: Paket A - Pionering"
                                    required
                                >
                            </div>
                            <div class="col-12 col-md-4">
                                <label for="katPeruntukanBaru" class="simpul-form-label small mb-1">Peruntukan</label>
                                <select id="katPeruntukanBaru" name="peruntukan" class="form-select simpul-form-control" required>
                                    <option value="publik">Publik</option>
                                    <option value="internal">Internal</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-3 d-grid">
                                <button type="submit" class="btn btn-simpul-primary">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah
                                </button>
                            </div>
                        </div>
                    </form>

                    {{-- Daftar Kategori / Paket --}}
                    <div class="table-responsive">
                        <table class="table simpul-admin-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Kategori / Paket</th>
                                    <th>Peruntukan</th>
                                    <th class="text-center">Alat</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($kategoris as $kat)
                                    <tr>
                                        <td>
                                            <form method="POST" action="{{ route('super_admin.inventaris.kategori.update', $kat) }}" class="d-flex flex-column flex-sm-row gap-2 align-items-sm-center" id="formEditKat-{{ $kat->id }}">
                                                @csrf
                                                @method('PUT')
                                                <input
                                                    type="text"
                                                    name="nama_kategori"
                                                    value="{{ $kat->nama_kategori }}"
                                                    class="form-control simpul-form-control py-1 px-2"
                                                    style="min-width: 170px;"
                                                    required
                                                >
                                                <select name="peruntukan" class="form-select simpul-form-control py-1 px-2" style="width: auto;">
                                                    <option value="publik" @selected($kat->peruntukan === 'publik')>Publik</option>
                                                    <option value="internal" @selected($kat->peruntukan === 'internal')>Internal</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            @if ($kat->peruntukan === 'internal')
                                                <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Internal</span>
                                            @else
                                                <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Publik</span>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $kat->peralatans_count }}</td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center gap-2">
                                                <button type="submit" form="formEditKat-{{ $kat->id }}" class="btn btn-sm btn-simpul-primary py-1 px-2">
                                                    Simpan
                                                </button>
                                                <form
                                                    method="POST"
                                                    action="{{ route('super_admin.inventaris.kategori.destroy', $kat) }}"
                                                    class="m-0 d-inline"
                                                    onsubmit="return confirm('Hapus kategori {{ addslashes($kat->nama_kategori) }}?');"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus kategori">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 small" style="color: var(--simpul-text-muted);">
                                            Belum ada kategori / paket.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('hapusAlatModal');
            if (modalEl) {
                modalEl.addEventListener('show.bs.modal', function (event) {
                    const trigger = event.relatedTarget;
                    if (!trigger) return;

                    document.getElementById('hapusAlatForm').setAttribute('action', trigger.getAttribute('data-action') || '');
                    document.getElementById('hapusAlatNama').textContent = trigger.getAttribute('data-nama') || '-';
                });
            }

            @if ($errors->has('nama_kategori') || $errors->has('peruntukan'))
                const katModalEl = document.getElementById('kelolaKategoriModal');
                if (katModalEl && typeof bootstrap !== 'undefined') {
                    new bootstrap.Modal(katModalEl).show();
                }
            @endif
        });
    </script>
@endpush
