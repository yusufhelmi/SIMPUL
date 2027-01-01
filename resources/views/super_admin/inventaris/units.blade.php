@extends('layouts.super_admin')

@section('title', 'Kelola Unit - ' . $peralatan->nama_alat)

@push('styles')
    <style>
        .simpul-unit-stat {
            border: 1px solid var(--simpul-border);
            border-radius: 12px;
            background-color: var(--simpul-surface);
            padding: 0.85rem 1rem;
        }

        .simpul-unit-stat .label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--simpul-text-muted);
        }

        .simpul-unit-stat .value {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--simpul-text);
            line-height: 1.2;
        }

        .simpul-modal-content {
            border: 1px solid var(--simpul-border);
            border-radius: 16px;
            background-color: var(--simpul-surface);
            max-height: min(90dvh, calc(100vh - 2rem));
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .simpul-modal-scroll-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
        }

        .simpul-kode-unit {
            font-family: var(--bs-font-monospace);
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--simpul-primary);
            background-color: var(--simpul-admin-sidebar-bg);
            border: 1px solid var(--simpul-border);
            border-radius: 6px;
            padding: 0.2rem 0.55rem;
            display: inline-block;
        }
    </style>
@endpush

@section('content')
    @php
        $satuanLabel = $peralatan->satuan ?: 'unit';
        $statusMap = [
            'tersedia' => ['label' => 'Tersedia', 'class' => 'simpul-admin-badge--dikembalikan'],
            'disewa' => ['label' => 'Disewa', 'class' => 'simpul-admin-badge--dipinjam'],
            'dipinjam' => ['label' => 'Dipinjam', 'class' => 'simpul-admin-badge--dipinjam'],
            'maintenance' => ['label' => 'Maintenance', 'class' => 'simpul-admin-badge--muted'],
            'rusak' => ['label' => 'Rusak', 'class' => 'simpul-admin-badge--rusak'],
            'hilang' => ['label' => 'Hilang', 'class' => 'simpul-admin-badge--rusak'],
        ];
        $kondisiMap = [
            'baik' => ['label' => 'Baik', 'class' => 'simpul-admin-badge--dikembalikan'],
            'perlu_perawatan' => ['label' => 'Perlu Perawatan', 'class' => 'simpul-admin-badge--dipinjam'],
            'rusak' => ['label' => 'Rusak', 'class' => 'simpul-admin-badge--rusak'],
        ];
    @endphp

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb simpul-breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('super_admin.inventaris.index') }}">Master Inventaris</a></li>
            <li class="breadcrumb-item active" aria-current="page">Kelola Unit</li>
        </ol>
    </nav>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
        <div>
            <h1 class="simpul-admin-page-title">Kelola Unit Fisik</h1>
            <p class="simpul-admin-page-subtitle mb-0">
                <strong>{{ $peralatan->nama_alat }}</strong>
                <span class="mx-1">&middot;</span>
                Kode Alat: <code>{{ $peralatan->kode_alat }}</code>
                @if ($peralatan->prefix_kode)
                    <span class="mx-1">&middot;</span>
                    Prefix Unit: <code>{{ $peralatan->prefix_kode }}</code>
                @endif
                <span class="mx-1">&middot;</span>
                Kategori: {{ $peralatan->kategori?->nama_kategori ?? '-' }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('super_admin.inventaris.index') }}" class="btn btn-simpul-outline px-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <button
                type="button"
                class="btn btn-simpul-primary px-3"
                data-bs-toggle="modal"
                data-bs-target="#tambahUnitModal"
            >
                <i class="bi bi-plus-lg me-1"></i> Tambah Unit
            </button>
        </div>
    </div>

    {{-- Ringkasan Status Unit --}}
    <div class="row g-2 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="simpul-unit-stat">
                <div class="label">Total Unit</div>
                <div class="value">{{ $ringkasanStatus['total'] }} <span class="fs-6 fw-normal" style="color: var(--simpul-text-muted);">{{ $satuanLabel }}</span></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="simpul-unit-stat">
                <div class="label">Tersedia</div>
                <div class="value text-success">{{ $ringkasanStatus['tersedia'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="simpul-unit-stat">
                <div class="label">Disewa</div>
                <div class="value">{{ $ringkasanStatus['disewa'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="simpul-unit-stat">
                <div class="label">Dipinjam</div>
                <div class="value">{{ $ringkasanStatus['dipinjam'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="simpul-unit-stat">
                <div class="label">Maintenance</div>
                <div class="value">{{ $ringkasanStatus['maintenance'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="simpul-unit-stat">
                <div class="label">Rusak / Hilang</div>
                <div class="value text-danger">{{ $ringkasanStatus['rusak'] + $ringkasanStatus['hilang'] }}</div>
            </div>
        </div>
    </div>

    {{-- Tabel Daftar Unit --}}
    <div class="simpul-admin-table-card">
        <div class="table-responsive">
            <table class="table simpul-admin-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 56px;">No</th>
                        <th>Kode Unit</th>
                        <th>Status</th>
                        <th>Kondisi</th>
                        <th>Catatan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $index => $unit)
                        @php
                            $sBadge = $statusMap[$unit->status] ?? ['label' => ucfirst($unit->status), 'class' => 'simpul-admin-badge--muted'];
                            $kBadge = $kondisiMap[$unit->kondisi] ?? ['label' => ucfirst(str_replace('_', ' ', $unit->kondisi)), 'class' => 'simpul-admin-badge--muted'];
                            $isLockedDelete = in_array($unit->status, ['disewa', 'dipinjam', 'maintenance'], true);
                            $isLockedStatus = in_array($unit->status, ['disewa', 'dipinjam'], true);
                        @endphp
                        <tr>
                            <td class="text-muted">{{ $index + 1 }}</td>
                            <td>
                                <span class="simpul-kode-unit">{{ $unit->kode_unit }}</span>
                            </td>
                            <td>
                                <span class="simpul-admin-badge {{ $sBadge['class'] }}">{{ $sBadge['label'] }}</span>
                            </td>
                            <td>
                                <span class="simpul-admin-badge {{ $kBadge['class'] }}">{{ $kBadge['label'] }}</span>
                            </td>
                            <td>
                                <span class="small" style="color: var(--simpul-text-muted);">{{ $unit->catatan ?: '-' }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-simpul-outline py-1 px-2"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editUnitModal"
                                        data-action="{{ route('super_admin.inventaris.units.update', [$peralatan, $unit]) }}"
                                        data-kode="{{ $unit->kode_unit }}"
                                        data-status="{{ $unit->status }}"
                                        data-kondisi="{{ $unit->kondisi }}"
                                        data-catatan="{{ $unit->catatan ?? '' }}"
                                        data-locked="{{ $isLockedStatus ? '1' : '0' }}"
                                    >
                                        <i class="bi bi-pencil-square me-1"></i>Ubah
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger py-1 px-2"
                                        data-bs-toggle="modal"
                                        data-bs-target="#hapusUnitModal"
                                        data-action="{{ route('super_admin.inventaris.units.destroy', [$peralatan, $unit]) }}"
                                        data-kode="{{ $unit->kode_unit }}"
                                        @disabled($isLockedDelete)
                                        title="{{ $isLockedDelete ? 'Unit aktif tidak dapat dihapus' : 'Hapus unit' }}"
                                    >
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <div class="simpul-empty-icon mx-auto">
                                    <i class="bi bi-upc-scan"></i>
                                </div>
                                <h2 class="h6 fw-bold mb-1" style="color: var(--simpul-text);">Belum ada unit fisik</h2>
                                <p class="small mb-3" style="color: var(--simpul-text-muted);">
                                    Tambahkan unit fisik agar setiap barang memiliki kode unik sendiri.
                                </p>
                                <button
                                    type="button"
                                    class="btn btn-simpul-primary btn-sm px-3"
                                    data-bs-toggle="modal"
                                    data-bs-target="#tambahUnitModal"
                                >
                                    <i class="bi bi-plus-lg me-1"></i> Tambah Unit
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah Unit --}}
    <div class="modal fade" id="tambahUnitModal" tabindex="-1" aria-labelledby="tambahUnitModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ route('super_admin.inventaris.units.store', $peralatan) }}" class="modal-content simpul-modal-content">
                @csrf
                <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold" id="tambahUnitModalLabel" style="color: var(--simpul-text);">
                        Tambah Unit Fisik Baru
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body simpul-modal-scroll-body p-4">
                    <div class="mb-3">
                        <label for="tambah_jumlah" class="simpul-form-label">Jumlah Unit Baru <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            id="tambah_jumlah"
                            name="jumlah"
                            min="1"
                            max="200"
                            value="{{ old('jumlah', 1) }}"
                            class="form-control simpul-form-control @error('jumlah') is-invalid @enderror"
                            required
                        >
                        <div class="form-text small" style="color: var(--simpul-text-muted);">
                            Nomor urut akan otomatis melanjutkan kode tertinggi yang pernah dipakai (termasuk unit yang pernah dihapus).
                        </div>
                        @error('jumlah')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="tambah_kondisi" class="simpul-form-label">Kondisi Awal</label>
                        <select id="tambah_kondisi" name="kondisi" class="form-select simpul-form-control @error('kondisi') is-invalid @enderror">
                            <option value="baik" @selected(old('kondisi', 'baik') === 'baik')>Baik</option>
                            <option value="perlu_perawatan" @selected(old('kondisi') === 'perlu_perawatan')>Perlu Perawatan</option>
                            <option value="rusak" @selected(old('kondisi') === 'rusak')>Rusak</option>
                        </select>
                        @error('kondisi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label for="tambah_prefix_kode" class="simpul-form-label">Prefix Kode (Opsional)</label>
                        <input
                            type="text"
                            id="tambah_prefix_kode"
                            name="prefix_kode"
                            maxlength="20"
                            value="{{ old('prefix_kode', $peralatan->prefix_kode) }}"
                            class="form-control simpul-form-control @error('prefix_kode') is-invalid @enderror"
                            placeholder="Contoh: TND"
                        >
                        <div class="form-text small" style="color: var(--simpul-text-muted);">
                            Kosongkan untuk memakai prefix saat ini ({{ $peralatan->prefix_kode ?: 'otomatis' }}).
                        </div>
                        @error('prefix_kode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpul-primary px-4">
                        <i class="bi bi-plus-lg me-1"></i> Simpan Unit
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Unit --}}
    <div class="modal fade" id="editUnitModal" tabindex="-1" aria-labelledby="editUnitModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="" id="editUnitForm" class="modal-content simpul-modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold" id="editUnitModalLabel" style="color: var(--simpul-text);">
                        Ubah Data Unit
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body simpul-modal-scroll-body p-4">
                    <div id="editUnitLockedNotice" class="alert alert-warning small d-none mb-3">
                        <i class="bi bi-lock-fill me-1"></i>
                        Unit ini sedang berstatus <strong>disewa / dipinjam</strong>. Status tidak dapat diubah manual sampai transaksi terkait selesai.
                    </div>

                    <div class="mb-3">
                        <label for="edit_kode_unit" class="simpul-form-label">Kode Unit <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="edit_kode_unit"
                            name="kode_unit"
                            maxlength="40"
                            class="form-control simpul-form-control"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="edit_status" class="simpul-form-label">Status <span class="text-danger">*</span></label>
                        <select id="edit_status" name="status" class="form-select simpul-form-control" required>
                            <option value="tersedia">Tersedia</option>
                            <option value="disewa">Disewa</option>
                            <option value="dipinjam">Dipinjam</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="rusak">Rusak</option>
                            <option value="hilang">Hilang</option>
                        </select>
                        <input type="hidden" id="edit_status_hidden" name="status" value="" disabled>
                    </div>

                    <div class="mb-3">
                        <label for="edit_kondisi" class="simpul-form-label">Kondisi <span class="text-danger">*</span></label>
                        <select id="edit_kondisi" name="kondisi" class="form-select simpul-form-control" required>
                            <option value="baik">Baik</option>
                            <option value="perlu_perawatan">Perlu Perawatan</option>
                            <option value="rusak">Rusak</option>
                        </select>
                    </div>

                    <div>
                        <label for="edit_catatan" class="simpul-form-label">Catatan (Opsional)</label>
                        <textarea
                            id="edit_catatan"
                            name="catatan"
                            rows="3"
                            maxlength="255"
                            class="form-control simpul-form-control"
                            placeholder="Contoh: Resleting agak seret, pasak lengkap..."
                        ></textarea>
                    </div>
                </div>

                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpul-primary px-4">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Unit --}}
    <div class="modal fade" id="hapusUnitModal" tabindex="-1" aria-labelledby="hapusUnitModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="" id="hapusUnitForm" class="modal-content simpul-modal-content">
                @csrf
                @method('DELETE')
                <div class="modal-header border-bottom flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold" id="hapusUnitModalLabel" style="color: var(--simpul-text);">
                        Konfirmasi Hapus Unit
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body simpul-modal-scroll-body">
                    <p class="mb-2" style="color: var(--simpul-text);">
                        Apakah Anda yakin ingin menghapus unit fisik ini?
                    </p>
                    <p class="small mb-0" style="color: var(--simpul-text-muted);">
                        Kode unit: <strong id="hapusUnitKode" style="color: var(--simpul-text);">-</strong>
                    </p>
                </div>
                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-semibold px-3" style="border-radius: 8px; padding: 0.65rem 1rem; font-size: 0.84rem;">
                        Ya / Hapus
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const editModal = document.getElementById('editUnitModal');
            if (editModal) {
                editModal.addEventListener('show.bs.modal', function (event) {
                    const trigger = event.relatedTarget;
                    if (!trigger) return;

                    const form = document.getElementById('editUnitForm');
                    const kodeInput = document.getElementById('edit_kode_unit');
                    const statusSelect = document.getElementById('edit_status');
                    const statusHidden = document.getElementById('edit_status_hidden');
                    const kondisiSelect = document.getElementById('edit_kondisi');
                    const catatanInput = document.getElementById('edit_catatan');
                    const lockedNotice = document.getElementById('editUnitLockedNotice');

                    const status = trigger.getAttribute('data-status') || 'tersedia';
                    const isLocked = trigger.getAttribute('data-locked') === '1';

                    form.setAttribute('action', trigger.getAttribute('data-action') || '');
                    kodeInput.value = trigger.getAttribute('data-kode') || '';
                    statusSelect.value = status;
                    kondisiSelect.value = trigger.getAttribute('data-kondisi') || 'baik';
                    catatanInput.value = trigger.getAttribute('data-catatan') || '';

                    statusSelect.disabled = isLocked;
                    statusHidden.disabled = !isLocked;
                    statusHidden.value = status;
                    lockedNotice.classList.toggle('d-none', !isLocked);
                });
            }

            const hapusModal = document.getElementById('hapusUnitModal');
            if (hapusModal) {
                hapusModal.addEventListener('show.bs.modal', function (event) {
                    const trigger = event.relatedTarget;
                    if (!trigger) return;

                    document.getElementById('hapusUnitForm').setAttribute('action', trigger.getAttribute('data-action') || '');
                    document.getElementById('hapusUnitKode').textContent = trigger.getAttribute('data-kode') || '-';
                });
            }

            @if ($errors->has('jumlah') || $errors->has('prefix_kode'))
                const tambahModalEl = document.getElementById('tambahUnitModal');
                if (tambahModalEl && typeof bootstrap !== 'undefined') {
                    new bootstrap.Modal(tambahModalEl).show();
                }
            @endif
        });
    </script>
@endpush
