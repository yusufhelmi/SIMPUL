@extends('layouts.super_admin')

@section('title', 'Tambah Alat')

@push('styles')
    <style>
        .simpul-preview-box {
            width: 100%;
            aspect-ratio: 4 / 3;
            max-width: 280px;
            border-radius: 12px;
            border: 1px dashed var(--simpul-input-border);
            background-color: var(--simpul-admin-sidebar-bg);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .simpul-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
    </style>
@endpush

@section('content')
    @php
        $defaultPeruntukan = old('peruntukan', request()->query('peruntukan', 'publik'));
        if (! in_array($defaultPeruntukan, ['publik', 'internal'], true)) {
            $defaultPeruntukan = 'publik';
        }
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb simpul-breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('super_admin.inventaris.index') }}">Master Inventaris</a></li>
            <li class="breadcrumb-item active" aria-current="page">Tambah Alat</li>
        </ol>
    </nav>

    <div class="mb-4">
        <h1 class="simpul-admin-page-title">Tambah Data Alat</h1>
        <p class="simpul-admin-page-subtitle">
            Lengkapi informasi peralatan sanggar baru sesuai peruntukannya (Sewa Publik atau Peminjaman Internal).
        </p>
    </div>

    <div class="simpul-admin-table-card p-4">
        <form method="POST" action="{{ route('super_admin.inventaris.store') }}" enctype="multipart/form-data" novalidate>
            @csrf

            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="nama_alat" class="simpul-form-label">Nama Alat <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="nama_alat"
                                name="nama_alat"
                                value="{{ old('nama_alat') }}"
                                class="form-control simpul-form-control @error('nama_alat') is-invalid @enderror"
                                placeholder="Contoh: Tenda Dome 4 Orang"
                                required
                            >
                            @error('nama_alat')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="kode_alat" class="simpul-form-label">Kode Alat</label>
                            <input
                                type="text"
                                id="kode_alat"
                                name="kode_alat"
                                value="{{ old('kode_alat') }}"
                                class="form-control simpul-form-control @error('kode_alat') is-invalid @enderror"
                                placeholder="Contoh: ALT-001"
                            >
                            @error('kode_alat')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="prefix_kode" class="simpul-form-label">Prefix Kode Unit</label>
                            <input
                                type="text"
                                id="prefix_kode"
                                name="prefix_kode"
                                value="{{ old('prefix_kode') }}"
                                maxlength="20"
                                class="form-control simpul-form-control @error('prefix_kode') is-invalid @enderror"
                                placeholder="Contoh: TND"
                            >
                            <div class="form-text small" style="color: var(--simpul-text-muted);">
                                Opsional. Otomatis membuat ID unit seperti TND-01, TND-02, dst.
                            </div>
                            @error('prefix_kode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="peruntukan" class="simpul-form-label">Peruntukan <span class="text-danger">*</span></label>
                            <select
                                id="peruntukan"
                                name="peruntukan"
                                class="form-select simpul-form-control @error('peruntukan') is-invalid @enderror"
                                required
                            >
                                <option value="publik" @selected($defaultPeruntukan === 'publik')>Sewa Publik</option>
                                <option value="internal" @selected($defaultPeruntukan === 'internal')>Peminjaman Internal</option>
                            </select>
                            @error('peruntukan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="kategori_id" class="simpul-form-label">Kategori / Paket <span class="text-danger">*</span></label>
                            <select
                                id="kategori_id"
                                name="kategori_id"
                                class="form-select simpul-form-control @error('kategori_id') is-invalid @enderror"
                                required
                            >
                                <option value="">-- Pilih Kategori / Paket --</option>
                                @foreach ($kategoris as $kategori)
                                    <option
                                        value="{{ $kategori->id }}"
                                        data-peruntukan="{{ $kategori->peruntukan }}"
                                        @selected((string) old('kategori_id') === (string) $kategori->id)
                                    >
                                        {{ $kategori->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                            @error('kategori_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="kondisi" class="simpul-form-label">Kondisi <span class="text-danger">*</span></label>
                            <select
                                id="kondisi"
                                name="kondisi"
                                class="form-select simpul-form-control @error('kondisi') is-invalid @enderror"
                                required
                            >
                                <option value="baik" @selected(old('kondisi', 'baik') === 'baik')>Baik</option>
                                <option value="perlu_perawatan" @selected(old('kondisi') === 'perlu_perawatan')>Perlu Perawatan</option>
                                <option value="rusak" @selected(old('kondisi') === 'rusak')>Rusak</option>
                            </select>
                            @error('kondisi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="satuan" class="simpul-form-label">Satuan</label>
                            <input
                                type="text"
                                id="satuan"
                                name="satuan"
                                value="{{ old('satuan', 'unit') }}"
                                class="form-control simpul-form-control @error('satuan') is-invalid @enderror"
                                placeholder="unit, buah, pcs, paket"
                            >
                            @error('satuan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-4" id="hargaSewaGroup">
                            <label for="tarif_harian" class="simpul-form-label">Harga Sewa (Rp / Hari)</label>
                            <input
                                type="number"
                                id="tarif_harian"
                                name="tarif_harian"
                                value="{{ old('tarif_harian') }}"
                                min="0"
                                step="1000"
                                class="form-control simpul-form-control @error('tarif_harian') is-invalid @enderror"
                                placeholder="Kosongkan jika belum ditentukan"
                            >
                            <div class="form-text small" style="color: var(--simpul-text-muted);">
                                Opsional. Kosongkan jika tarif belum ditentukan.
                            </div>
                            @error('tarif_harian')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="stok_total" class="simpul-form-label">Stok Total</label>
                            <input
                                type="number"
                                id="stok_total"
                                name="stok_total"
                                value="{{ old('stok_total', 1) }}"
                                min="0"
                                class="form-control simpul-form-control @error('stok_total') is-invalid @enderror"
                            >
                            @error('stok_total')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="stok_tersedia" class="simpul-form-label">Stok Tersedia <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                id="stok_tersedia"
                                name="stok_tersedia"
                                value="{{ old('stok_tersedia', 1) }}"
                                min="1"
                                class="form-control simpul-form-control @error('stok_tersedia') is-invalid @enderror"
                                required
                            >
                            @error('stok_tersedia')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="deskripsi" class="simpul-form-label">Deskripsi</label>
                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="4"
                                class="form-control simpul-form-control @error('deskripsi') is-invalid @enderror"
                                placeholder="Tuliskan deskripsi singkat kegunaan dan kelengkapan alat..."
                            >{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="spesifikasi" class="simpul-form-label">Spesifikasi (Opsional)</label>
                            <textarea
                                id="spesifikasi"
                                name="spesifikasi"
                                rows="3"
                                class="form-control simpul-form-control @error('spesifikasi') is-invalid @enderror"
                                placeholder="Contoh: Kapasitas 4 orang, bahan waterproof 3000mm, berat 3.2 kg..."
                            >{{ old('spesifikasi') }}</textarea>
                            @error('spesifikasi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <label for="gambar" class="simpul-form-label">Foto Alat <span class="text-danger">*</span></label>
                    <div class="simpul-preview-box mb-3" id="gambarPreviewBox">
                        <img
                            src="{{ asset('images/placeholder-peralatan.svg') }}"
                            alt="Pratinjau gambar alat"
                            id="gambarPreview"
                        >
                    </div>
                    <input
                        type="file"
                        id="gambar"
                        name="gambar"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="form-control simpul-form-control @error('gambar') is-invalid @enderror"
                        required
                    >
                    <div class="form-text small" style="color: var(--simpul-text-muted);">
                        Format JPG, JPEG, PNG, atau WEBP. Maksimal 4 MB (otomatis dioptimasi di Cloudinary).
                    </div>
                    @error('gambar')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <hr class="my-4" style="border-color: var(--simpul-callout-border);">

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-simpul-primary px-4">
                    <i class="bi bi-check-lg me-1"></i> Simpan
                </button>
                <a href="{{ route('super_admin.inventaris.index') }}" class="btn btn-simpul-outline px-4">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('gambar');
            const preview = document.getElementById('gambarPreview');
            if (input && preview) {
                const defaultSrc = preview.getAttribute('src');
                input.addEventListener('change', function () {
                    const file = input.files && input.files[0];
                    if (!file) {
                        preview.setAttribute('src', defaultSrc);
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        preview.setAttribute('src', e.target.result);
                    };
                    reader.readAsDataURL(file);
                });
            }

            // Sinkronisasi kategori/paket & input harga sewa berdasarkan Peruntukan
            const peruntukanSelect = document.getElementById('peruntukan');
            const kategoriSelect = document.getElementById('kategori_id');
            const hargaGroup = document.getElementById('hargaSewaGroup');
            const hargaInput = document.getElementById('tarif_harian');

            const syncPeruntukan = () => {
                if (!peruntukanSelect || !kategoriSelect) return;
                const mode = peruntukanSelect.value;

                // Tampilkan/sembunyikan harga sewa
                if (hargaGroup) {
                    const isInternal = mode === 'internal';
                    hargaGroup.classList.toggle('d-none', isInternal);
                    if (hargaInput && isInternal) {
                        hargaInput.value = '';
                    }
                }

                // Filter opsi kategori sesuai peruntukan
                const options = Array.from(kategoriSelect.querySelectorAll('option[data-peruntukan]'));
                let selectedVisible = false;

                options.forEach((opt) => {
                    const match = opt.dataset.peruntukan === mode;
                    opt.hidden = !match;
                    opt.disabled = !match;
                    if (opt.selected && match) {
                        selectedVisible = true;
                    }
                });

                if (kategoriSelect.value !== '' && !selectedVisible) {
                    kategoriSelect.value = '';
                }
            };

            if (peruntukanSelect) {
                peruntukanSelect.addEventListener('change', syncPeruntukan);
                syncPeruntukan();
            }
        });
    </script>
@endpush
