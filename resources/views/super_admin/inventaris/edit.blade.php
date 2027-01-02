@extends('layouts.super_admin')

@section('title', 'Ubah Alat')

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
        $selectedPeruntukan = old('peruntukan', $peralatan->peruntukan ?: 'publik');
        $selectedKategoriId = (string) old('kategori_id', $peralatan->kategori_id);
        $hargaOld = old('tarif_harian', $peralatan->tarif_harian !== null ? (int) $peralatan->tarif_harian : '');
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb simpul-breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('super_admin.inventaris.index') }}">Master Inventaris</a></li>
            <li class="breadcrumb-item active" aria-current="page">Ubah Alat</li>
        </ol>
    </nav>

    <div class="mb-4">
        <h1 class="simpul-admin-page-title">Ubah Data Alat</h1>
        <p class="simpul-admin-page-subtitle">
            Perbarui informasi untuk <strong>{{ $peralatan->nama_alat }}</strong> (<code>{{ $peralatan->kode_alat }}</code>).
        </p>
    </div>

    <div class="simpul-admin-table-card p-4">
        <form method="POST" action="{{ route('super_admin.inventaris.update', $peralatan) }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label for="nama_alat" class="simpul-form-label">Nama Alat <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="nama_alat"
                                name="nama_alat"
                                value="{{ old('nama_alat', $peralatan->nama_alat) }}"
                                class="form-control simpul-form-control @error('nama_alat') is-invalid @enderror"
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
                                value="{{ old('kode_alat', $peralatan->kode_alat) }}"
                                class="form-control simpul-form-control @error('kode_alat') is-invalid @enderror"
                            >
                            @error('kode_alat')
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
                                <option value="publik" @selected($selectedPeruntukan === 'publik')>Sewa Publik</option>
                                <option value="internal" @selected($selectedPeruntukan === 'internal')>Peminjaman Internal</option>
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
                                        @selected($selectedKategoriId === (string) $kategori->id)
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
                                <option value="baik" @selected(old('kondisi', $peralatan->kondisi) === 'baik')>Baik</option>
                                <option value="perlu_perawatan" @selected(old('kondisi', $peralatan->kondisi) === 'perlu_perawatan')>Perlu Perawatan</option>
                                <option value="rusak" @selected(old('kondisi', $peralatan->kondisi) === 'rusak')>Rusak</option>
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
                                value="{{ old('satuan', $peralatan->satuan ?: 'unit') }}"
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
                                value="{{ $hargaOld }}"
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
                                value="{{ old('stok_total', $peralatan->stok_total) }}"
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
                                value="{{ old('stok_tersedia', $peralatan->stok_tersedia) }}"
                                min="0"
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
                            >{{ old('deskripsi', $peralatan->deskripsi) }}</textarea>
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
                            >{{ old('spesifikasi', $peralatan->spesifikasi) }}</textarea>
                            @error('spesifikasi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <label for="gambar" class="simpul-form-label">Foto Alat</label>
                    <div class="simpul-preview-box mb-3" id="gambarPreviewBox">
                        <img
                            src="{{ $peralatan->gambar_url ?? asset('images/placeholder-peralatan.svg') }}"
                            alt="Pratinjau gambar {{ $peralatan->nama_alat }}"
                            id="gambarPreview"
                            onerror="this.onerror=null;this.src='{{ asset('images/placeholder-peralatan.svg') }}';"
                        >
                    </div>
                    <input
                        type="file"
                        id="gambar"
                        name="gambar"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="form-control simpul-form-control @error('gambar') is-invalid @enderror"
                    >
                    <div class="form-text small" style="color: var(--simpul-text-muted);">
                        Biarkan kosong jika tidak ingin mengganti foto. Format JPG, JPEG, PNG, atau WEBP (maks. 4 MB, otomatis dioptimasi di Cloudinary).
                    </div>
                    @error('gambar')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <hr class="my-4" style="border-color: var(--simpul-callout-border);">

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-simpul-primary px-4">
                    <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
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

            // Sinkronisasi kategori/paket & harga sewa; pertahankan kategori lama saat form Edit dibuka
            const peruntukanSelect = document.getElementById('peruntukan');
            const kategoriSelect = document.getElementById('kategori_id');
            const hargaGroup = document.getElementById('hargaSewaGroup');
            const hargaInput = document.getElementById('tarif_harian');
            const originalKategoriId = @json($selectedKategoriId);

            const syncPeruntukan = (isInitial) => {
                if (!peruntukanSelect || !kategoriSelect) return;
                const mode = peruntukanSelect.value;

                if (hargaGroup) {
                    const isInternal = mode === 'internal';
                    hargaGroup.classList.toggle('d-none', isInternal);
                    if (hargaInput && isInternal) {
                        hargaInput.value = '';
                    }
                }

                const options = Array.from(kategoriSelect.querySelectorAll('option[data-peruntukan]'));
                let selectedVisible = false;

                options.forEach((opt) => {
                    const isOriginal = isInitial && opt.value === originalKategoriId;
                    const match = opt.dataset.peruntukan === mode || isOriginal;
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
                peruntukanSelect.addEventListener('change', () => syncPeruntukan(false));
                syncPeruntukan(true);
            }
        });
    </script>
@endpush
