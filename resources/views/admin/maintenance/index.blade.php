@extends('layouts.admin')

@section('title', 'Kelola Data Maintenance Alat')

@section('content')
    @php
        $today = now()->toDateString();
        $activeStatus = request('status');
        $hasFilter = request()->filled('search') || request()->filled('status');
        $isEditActive = $selectedMaintenance !== null;
        $isUpdateValidation = old('form_type') === 'update';
        $isCreateValidation = old('form_type') === 'create';

        $editAction = $isEditActive ? route('admin.maintenance.update', $selectedMaintenance) : '#';
        $editLabel = $isEditActive
            ? ($selectedMaintenance->peralatan?->kode_alat ?? '-') . ' — ' . ($selectedMaintenance->peralatan?->nama_alat ?? 'Peralatan') . ' (' . $selectedMaintenance->jumlah . ' unit • ' . $selectedMaintenance->kode_maintenance . ')'
            : '';
        $editStatus = $isUpdateValidation
            ? old('status_kondisi', $selectedMaintenance?->status_kondisi)
            : ($selectedMaintenance?->status_kondisi ?? 'sedang_diperbaiki');
        $editCatatan = $isUpdateValidation
            ? old('deskripsi_kerusakan', $selectedMaintenance?->deskripsi_kerusakan)
            : ($selectedMaintenance?->deskripsi_kerusakan ?? '');
        $editBiaya = $isUpdateValidation
            ? old('biaya_perawatan', $selectedMaintenance?->biaya_perawatan ?? 0)
            : ($selectedMaintenance?->biaya_perawatan ?? 0);
        $editTglSelesai = $isUpdateValidation
            ? old('tanggal_selesai', $selectedMaintenance?->tanggal_selesai?->format('Y-m-d'))
            : ($selectedMaintenance?->tanggal_selesai?->format('Y-m-d') ?? '');
    @endphp

    {{-- Header Halaman --}}
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-start gap-3 mb-3">
        <div>
            <h1 class="simpul-admin-page-title">Kelola Data Maintenance Alat</h1>
            <p class="simpul-admin-page-subtitle" style="max-width: 600px;">
                Catat alat rusak, pantau proses perbaikan, dan perbarui status kondisi agar stok siap pakai selalu akurat.
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('admin.maintenance.index') }}" class="d-flex m-0">
                @if ($activeStatus)
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif
                <div class="input-group" style="min-width: 260px;">
                    <span class="input-group-text bg-white border-end-0" style="border-color: var(--simpul-input-border); color: var(--simpul-text-placeholder);">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        class="form-control simpul-form-control border-start-0 rounded-start-0 rounded-end-0"
                        placeholder="Cari nama atau ID alat..."
                        aria-label="Cari nama atau ID alat"
                    >
                    <button type="submit" class="btn-simpul-outline px-3 py-2 rounded-start-0">
                        Cari
                    </button>
                </div>
            </form>

            <button
                type="button"
                class="btn btn-simpul-primary px-3 py-2 text-nowrap"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahMaintenance"
            >
                <i class="bi bi-plus-lg me-1"></i>
                <span>Tambah Data</span>
            </button>
        </div>
    </div>

    {{-- Alert Validasi --}}
    @if ($errors->any())
        <div class="alert alert-danger simpul-alert alert-dismissible fade show mb-3" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Gagal menyimpan data maintenance.</strong>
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

    {{-- Baris Filter Kondisi (Pill Buttons) --}}
    <div class="simpul-category-pills mb-4">
        <a
            href="{{ route('admin.maintenance.index', array_filter(['search' => request('search')])) }}"
            class="simpul-category-pill {{ ! $activeStatus ? 'active' : '' }}"
        >
            Semua Kondisi
        </a>
        <a
            href="{{ route('admin.maintenance.index', array_filter(['status' => 'rusak', 'search' => request('search')])) }}"
            class="simpul-category-pill {{ $activeStatus === 'rusak' ? 'active' : '' }}"
        >
            Rusak
        </a>
        <a
            href="{{ route('admin.maintenance.index', array_filter(['status' => 'sedang_diperbaiki', 'search' => request('search')])) }}"
            class="simpul-category-pill {{ $activeStatus === 'sedang_diperbaiki' ? 'active' : '' }}"
        >
            Sedang Diperbaiki
        </a>
        <a
            href="{{ route('admin.maintenance.index', array_filter(['status' => 'selesai_diperbaiki', 'search' => request('search')])) }}"
            class="simpul-category-pill {{ $activeStatus === 'selesai_diperbaiki' ? 'active' : '' }}"
        >
            Selesai Diperbaiki
        </a>
    </div>

    {{-- Tabel Daftar Maintenance --}}
    <div class="simpul-admin-table-card mb-4">
        <div class="table-responsive">
            <table class="table simpul-admin-table">
                <thead>
                    <tr>
                        <th>ID &amp; Nama Alat</th>
                        <th>Unit &amp; Catatan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($maintenances as $item)
                        @php
                            $alat = $item->peralatan;
                            $isSelesai = $item->status_kondisi === 'selesai_diperbaiki';
                            $confirmDeleteText = $isSelesai
                                ? 'Hapus riwayat maintenance ' . $item->kode_maintenance . '? Status sudah selesai sehingga stok tidak berubah.'
                                : 'Hapus data maintenance ' . $item->kode_maintenance . '? Karena status belum selesai, stok katalog publik akan otomatis dikembalikan sebanyak ' . $item->jumlah . ' unit.';
                            $selectedLabel = ($alat?->kode_alat ?? '-') . ' — ' . ($alat?->nama_alat ?? 'Peralatan') . ' (' . $item->jumlah . ' unit • ' . $item->kode_maintenance . ')';
                        @endphp
                        <tr>
                            <td style="min-width: 210px;">
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    {{ $alat?->kode_alat ?? '-' }} &bull; {{ $item->kode_maintenance }}
                                </div>
                                <div class="fw-bold" style="color: var(--simpul-text);">
                                    {{ $alat?->nama_alat ?? 'Peralatan' }}
                                </div>
                                @if ($item->peminjaman_internal_id)
                                    <span class="badge rounded-pill mt-1" style="background-color: var(--simpul-admin-pill-amber-bg); color: var(--simpul-admin-pill-amber-text); font-size: 0.68rem;">
                                        Dari Pengembalian
                                    </span>
                                @endif
                            </td>

                            <td style="min-width: 280px;">
                                <div class="small fw-semibold mb-1" style="color: var(--simpul-text);">
                                    {{ $item->jumlah }} unit &bull; Biaya: Rp {{ number_format($item->biaya_perawatan, 0, ',', '.') }} &bull; Mulai: {{ $item->tanggal_mulai?->format('Y-m-d') ?? '—' }}@if ($item->tanggal_selesai) &bull; Selesai: {{ $item->tanggal_selesai->format('Y-m-d') }}@endif
                                </div>
                                <div class="small" style="color: var(--simpul-text-muted); white-space: pre-line;">{{ $item->deskripsi_kerusakan }}</div>
                            </td>

                            <td>
                                @if ($item->status_kondisi === 'selesai_diperbaiki')
                                    <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Selesai Diperbaiki</span>
                                @elseif ($item->status_kondisi === 'sedang_diperbaiki')
                                    <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Sedang Diperbaiki</span>
                                @else
                                    <span class="simpul-admin-badge simpul-admin-badge--rusak">Rusak</span>
                                @endif
                            </td>

                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-link p-0 simpul-admin-detail-link text-decoration-underline btn-ubah-status"
                                        data-id="{{ $item->id }}"
                                        data-action="{{ route('admin.maintenance.update', $item) }}"
                                        data-label="{{ $selectedLabel }}"
                                        data-status="{{ $item->status_kondisi }}"
                                        data-qty="{{ $item->jumlah }}"
                                        data-mulai="{{ $item->tanggal_mulai?->format('Y-m-d') ?? '' }}"
                                        data-selesai="{{ $item->tanggal_selesai?->format('Y-m-d') ?? '' }}"
                                        data-biaya="{{ $item->biaya_perawatan }}"
                                        data-catatan="{{ $item->deskripsi_kerusakan }}"
                                    >
                                        Ubah Status
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.maintenance.destroy', $item) }}"
                                        class="m-0 d-inline"
                                        onsubmit="return confirm(@js($confirmDeleteText));"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger rounded-3 py-1 px-2"
                                            title="Hapus data maintenance"
                                            aria-label="Hapus data maintenance"
                                        >
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5">
                                @if ($totalSemua === 0)
                                    <div class="simpul-empty-icon mx-auto mb-3">
                                        <i class="bi bi-wrench"></i>
                                    </div>
                                    <div class="fw-bold mb-1" style="color: var(--simpul-text);">
                                        Belum ada data maintenance alat
                                    </div>
                                    <p class="small text-muted mb-3">
                                        Alat yang dikembalikan dalam kondisi rusak akan masuk otomatis ke sini, atau tambahkan secara manual.
                                    </p>
                                    <button
                                        type="button"
                                        class="btn btn-simpul-primary px-4 py-2"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalTambahMaintenance"
                                    >
                                        <i class="bi bi-plus-lg me-1"></i>
                                        Tambah Data
                                    </button>
                                @else
                                    <div class="simpul-empty-icon mx-auto mb-3">
                                        <i class="bi bi-search"></i>
                                    </div>
                                    <div class="fw-bold mb-1" style="color: var(--simpul-text);">
                                        Data maintenance tidak ditemukan
                                    </div>
                                    <p class="small text-muted mb-3">
                                        Tidak ada catatan maintenance yang cocok dengan kata kunci atau filter kondisi yang dipilih.
                                    </p>
                                    <a href="{{ route('admin.maintenance.index') }}" class="btn-simpul-outline px-4 py-2">
                                        Reset Filter
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($maintenances->hasPages())
        <div class="d-flex justify-content-end mb-4 simpul-pagination">
            {{ $maintenances->withQueryString()->links() }}
        </div>
    @endif

    {{-- Panel Ubah Status Perawatan (Langsung di Bawah Tabel) --}}
    <section id="panel-ubah-status" class="simpul-admin-summary-card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0" style="color: var(--simpul-text);">Ubah Status Perawatan</h2>
            @if (! $isEditActive)
                <span class="small text-muted" id="panelGuideText">
                    Klik <strong>"Ubah Status"</strong> pada salah satu alat di tabel atas untuk memperbarui perawatan.
                </span>
            @else
                <span class="small text-muted d-none" id="panelGuideText">
                    Klik <strong>"Ubah Status"</strong> pada salah satu alat di tabel atas untuk memperbarui perawatan.
                </span>
            @endif
        </div>

        <form method="POST" action="{{ $editAction }}" id="formUbahMaintenance">
            @csrf
            @method('PATCH')
            <input type="hidden" name="form_type" value="update">
            <input type="hidden" name="edit_id" id="updEditId" value="{{ $selectedMaintenance?->id ?? '' }}">
            <input type="hidden" id="updOriginalStatus" value="{{ $selectedMaintenance?->status_kondisi ?? '' }}">
            <input type="hidden" id="updQtyHidden" value="{{ $selectedMaintenance?->jumlah ?? 0 }}">

            <div class="mb-3">
                <label for="updAlatTerpilih" class="form-label simpul-form-label">Alat Terpilih</label>
                <input
                    type="text"
                    id="updAlatTerpilih"
                    class="form-control simpul-form-control"
                    style="background-color: #EFE8E3; color: var(--simpul-text);"
                    value="{{ $editLabel }}"
                    placeholder="Belum ada alat dipilih"
                    readonly
                >
            </div>

            <div class="mb-3">
                <label for="updStatus" class="form-label simpul-form-label">Status Maintenance</label>
                <select
                    id="updStatus"
                    name="status_kondisi"
                    class="form-select simpul-form-control"
                    {{ ! $isEditActive ? 'disabled' : '' }}
                    required
                >
                    <option value="rusak" {{ $editStatus === 'rusak' ? 'selected' : '' }}>Rusak</option>
                    <option value="sedang_diperbaiki" {{ $editStatus === 'sedang_diperbaiki' ? 'selected' : '' }}>Sedang Diperbaiki</option>
                    <option value="selesai_diperbaiki" {{ $editStatus === 'selesai_diperbaiki' ? 'selected' : '' }}>Selesai Diperbaiki</option>
                </select>
            </div>

            <div id="updStockNotice" class="d-none mb-3 rounded-3 p-2 px-3 small"></div>

            <div class="mb-3">
                <label for="updCatatan" class="form-label simpul-form-label">Catatan Perawatan</label>
                <textarea
                    id="updCatatan"
                    name="deskripsi_kerusakan"
                    rows="3"
                    class="form-control simpul-form-control"
                    placeholder="Catatan kerusakan atau hasil perbaikan..."
                    {{ ! $isEditActive ? 'disabled' : '' }}
                    required
                >{{ $editCatatan }}</textarea>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label for="updBiaya" class="form-label simpul-form-label">Biaya (Rp)</label>
                    <input
                        type="number"
                        id="updBiaya"
                        name="biaya_perawatan"
                        min="0"
                        step="1"
                        class="form-control simpul-form-control"
                        value="{{ $editBiaya }}"
                        {{ ! $isEditActive ? 'disabled' : '' }}
                    >
                </div>

                <div class="col-12 col-md-6">
                    <label for="updTglSelesai" class="form-label simpul-form-label">Tgl Selesai</label>
                    <input
                        type="date"
                        id="updTglSelesai"
                        name="tanggal_selesai"
                        class="form-control simpul-form-control"
                        value="{{ $editTglSelesai }}"
                        {{ ! $isEditActive ? 'disabled' : '' }}
                    >
                </div>
            </div>

            <div class="row g-2">
                <div class="col-6">
                    <button
                        type="button"
                        id="btnBatalUpdate"
                        class="btn-simpul-outline w-100 py-2"
                        {{ ! $isEditActive ? 'disabled' : '' }}
                    >
                        Batal
                    </button>
                </div>
                <div class="col-6">
                    <button
                        type="submit"
                        id="btnSimpanUpdate"
                        class="btn w-100 py-2 {{ $isEditActive ? 'btn-simpul-primary' : 'btn-simpul-disabled' }}"
                        {{ ! $isEditActive ? 'disabled' : '' }}
                    >
                        Simpan
                    </button>
                </div>
            </div>
        </form>
    </section>

    {{-- Modal + Tambah Data (Manual) --}}
    <div class="modal fade" id="modalTambahMaintenance" tabindex="-1" aria-labelledby="modalTambahMaintenanceLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border" style="border-color: var(--simpul-border) !important;">
                <form method="POST" action="{{ route('admin.maintenance.store') }}" id="formTambahMaintenance">
                    @csrf
                    <input type="hidden" name="form_type" value="create">

                    <div class="modal-header border-bottom" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;">
                        <h2 class="modal-title h5 fw-bold" id="modalTambahMaintenanceLabel" style="color: var(--simpul-text);">
                            Catat Alat Rusak / Maintenance
                        </h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="createPeralatanId" class="form-label simpul-form-label">
                                Pilih Alat <span class="text-danger">*</span>
                            </label>
                            <select
                                id="createPeralatanId"
                                name="peralatan_id"
                                class="form-select simpul-form-control"
                                required
                            >
                                <option value="" data-stok="0">-- Pilih Peralatan --</option>
                                @foreach ($peralatans as $alat)
                                    <option
                                        value="{{ $alat->id }}"
                                        data-stok="{{ $alat->stok_tersedia }}"
                                        {{ $isCreateValidation && (string) old('peralatan_id') === (string) $alat->id ? 'selected' : '' }}
                                    >
                                        {{ $alat->kode_alat }} — {{ $alat->nama_alat }} (Tersedia: {{ $alat->stok_tersedia }} unit)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label for="createJumlah" class="form-label simpul-form-label">
                                    Jumlah Unit <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="number"
                                    id="createJumlah"
                                    name="jumlah"
                                    min="1"
                                    value="{{ $isCreateValidation ? old('jumlah', 1) : 1 }}"
                                    class="form-control simpul-form-control"
                                    required
                                >
                                <div class="text-muted mt-1" id="createStokHint" style="font-size: 0.72rem;"></div>
                            </div>

                            <div class="col-6">
                                <label for="createTglMulai" class="form-label simpul-form-label">
                                    Tanggal Mulai <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="createTglMulai"
                                    name="tanggal_mulai"
                                    value="{{ $isCreateValidation ? old('tanggal_mulai', $today) : $today }}"
                                    class="form-control simpul-form-control"
                                    required
                                >
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label for="createStatus" class="form-label simpul-form-label">
                                    Status Awal <span class="text-danger">*</span>
                                </label>
                                <select id="createStatus" name="status_kondisi" class="form-select simpul-form-control" required>
                                    <option value="rusak" {{ $isCreateValidation && old('status_kondisi') === 'rusak' ? 'selected' : '' }}>Rusak</option>
                                    <option value="sedang_diperbaiki" {{ $isCreateValidation && old('status_kondisi') === 'sedang_diperbaiki' ? 'selected' : '' }}>Sedang Diperbaiki</option>
                                </select>
                            </div>

                            <div class="col-6">
                                <label for="createBiaya" class="form-label simpul-form-label">Biaya Awal (Rp)</label>
                                <input
                                    type="number"
                                    id="createBiaya"
                                    name="biaya_perawatan"
                                    min="0"
                                    step="1"
                                    value="{{ $isCreateValidation ? old('biaya_perawatan', 0) : 0 }}"
                                    class="form-control simpul-form-control"
                                >
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="createDeskripsi" class="form-label simpul-form-label">
                                Deskripsi Kerusakan <span class="text-danger">*</span>
                            </label>
                            <textarea
                                id="createDeskripsi"
                                name="deskripsi_kerusakan"
                                rows="3"
                                class="form-control simpul-form-control"
                                placeholder="Jelaskan kondisi kerusakan atau perawatan yang diperlukan..."
                                required
                            >{{ $isCreateValidation ? old('deskripsi_kerusakan') : '' }}</textarea>
                        </div>

                        <div class="simpul-role-callout mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Stok katalog publik akan otomatis berkurang sesuai jumlah unit yang dicatat.
                        </div>
                    </div>

                    <div class="modal-footer border-top" style="border-color: var(--simpul-callout-border) !important;">
                        <button type="button" class="btn-simpul-outline px-3 py-2" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" id="btnSimpanCreate" class="btn btn-simpul-primary px-4 py-2">
                            Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Auto-buka modal tambah jika validasi gagal
        @if ($isCreateValidation && $errors->any())
            const modalEl = document.getElementById('modalTambahMaintenance');
            if (modalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(modalEl).show();
            }
        @endif

        // Sync max stok di modal Tambah Data
        const createSelect = document.getElementById('createPeralatanId');
        const createJumlah = document.getElementById('createJumlah');
        const createHint = document.getElementById('createStokHint');

        const syncCreateStock = () => {
            if (!createSelect || !createJumlah) return;
            const opt = createSelect.options[createSelect.selectedIndex];
            const stok = parseInt(opt?.dataset?.stok || '0', 10);
            if (stok > 0) {
                createJumlah.max = stok;
                if (parseInt(createJumlah.value || '1', 10) > stok) {
                    createJumlah.value = stok;
                }
                if (createHint) createHint.textContent = `Maksimal: ${stok} unit`;
            } else {
                createJumlah.removeAttribute('max');
                if (createHint) createHint.textContent = '';
            }
        };
        if (createSelect) {
            createSelect.addEventListener('change', syncCreateStock);
            syncCreateStock();
        }

        // Anti double-submit modal create
        const formCreate = document.getElementById('formTambahMaintenance');
        const btnCreate = document.getElementById('btnSimpanCreate');
        if (formCreate && btnCreate) {
            formCreate.addEventListener('submit', function () {
                btnCreate.disabled = true;
                btnCreate.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';
            });
        }

        // Panel Ubah Status Perawatan
        const panel = document.getElementById('panel-ubah-status');
        const formUpd = document.getElementById('formUbahMaintenance');
        const guideText = document.getElementById('panelGuideText');
        const updEditId = document.getElementById('updEditId');
        const updOrigStatus = document.getElementById('updOriginalStatus');
        const updQtyHidden = document.getElementById('updQtyHidden');
        const updAlat = document.getElementById('updAlatTerpilih');
        const updStatus = document.getElementById('updStatus');
        const updCatatan = document.getElementById('updCatatan');
        const updBiaya = document.getElementById('updBiaya');
        const updTglSelesai = document.getElementById('updTglSelesai');
        const updNotice = document.getElementById('updStockNotice');
        const btnBatal = document.getElementById('btnBatalUpdate');
        const btnSimpan = document.getElementById('btnSimpanUpdate');

        const syncStockNotice = () => {
            if (!updNotice || !updStatus || !updOrigStatus) return;
            const orig = updOrigStatus.value;
            const next = updStatus.value;
            const qty = parseInt(updQtyHidden?.value || '0', 10);

            if (!orig) {
                updNotice.className = 'd-none mb-3 rounded-3 p-2 px-3 small';
                return;
            }

            const wasActive = orig === 'rusak' || orig === 'sedang_diperbaiki';
            const willBeActive = next === 'rusak' || next === 'sedang_diperbaiki';

            if (wasActive && next === 'selesai_diperbaiki') {
                updNotice.className = 'simpul-admin-info-green mb-3';
                updNotice.innerHTML = `<i class="bi bi-arrow-up-circle me-1"></i>Saat disimpan, stok katalog publik akan bertambah <strong>${qty} unit</strong>.`;
            } else if (orig === 'selesai_diperbaiki' && willBeActive) {
                updNotice.className = 'alert alert-warning simpul-alert mb-3 py-2';
                updNotice.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>Membuka ulang perbaikan akan mengurangi stok katalog publik <strong>${qty} unit</strong> (jika stok mencukupi).`;
            } else {
                updNotice.className = 'd-none mb-3 rounded-3 p-2 px-3 small';
            }
        };

        const setPanelEnabled = (enabled) => {
            [updStatus, updCatatan, updBiaya, updTglSelesai, btnBatal, btnSimpan].forEach((el) => {
                if (el) el.disabled = !enabled;
            });
            if (btnSimpan) {
                btnSimpan.classList.toggle('btn-simpul-primary', enabled);
                btnSimpan.classList.toggle('btn-simpul-disabled', !enabled);
            }
            if (guideText) {
                guideText.classList.toggle('d-none', enabled);
            }
        };

        document.querySelectorAll('.btn-ubah-status').forEach((btn) => {
            btn.addEventListener('click', function () {
                if (!formUpd) return;
                formUpd.action = this.dataset.action;
                if (updEditId) updEditId.value = this.dataset.id || '';
                if (updOrigStatus) updOrigStatus.value = this.dataset.status || '';
                if (updQtyHidden) updQtyHidden.value = this.dataset.qty || '0';
                if (updAlat) updAlat.value = this.dataset.label || '';
                if (updStatus) updStatus.value = this.dataset.status || 'rusak';
                if (updCatatan) updCatatan.value = this.dataset.catatan || '';
                if (updBiaya) updBiaya.value = this.dataset.biaya || '0';
                if (updTglSelesai) {
                    updTglSelesai.value = this.dataset.selesai || '';
                    if (this.dataset.mulai) updTglSelesai.min = this.dataset.mulai;
                }

                setPanelEnabled(true);
                syncStockNotice();
                if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (updStatus) updStatus.addEventListener('change', syncStockNotice);
        syncStockNotice();

        if (btnBatal) {
            btnBatal.addEventListener('click', function () {
                if (formUpd) formUpd.action = '#';
                if (updEditId) updEditId.value = '';
                if (updOrigStatus) updOrigStatus.value = '';
                if (updQtyHidden) updQtyHidden.value = '0';
                if (updAlat) updAlat.value = '';
                if (updCatatan) updCatatan.value = '';
                if (updBiaya) updBiaya.value = '0';
                if (updTglSelesai) updTglSelesai.value = '';
                setPanelEnabled(false);
                syncStockNotice();
            });
        }

        if (formUpd && btnSimpan) {
            formUpd.addEventListener('submit', function (e) {
                if (!updEditId?.value) {
                    e.preventDefault();
                    return;
                }
                btnSimpan.disabled = true;
                btnSimpan.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';
            });
        }
    });
</script>
@endpush
