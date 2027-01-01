@extends('layouts.super_admin')

@section('title', 'Kelola Akun & Instruktur')

@push('styles')
    <style>
        .simpul-status-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .simpul-status-tab {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.52rem 1.05rem;
            border-radius: 999px;
            font-size: 0.84rem;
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
            <h1 class="simpul-admin-page-title">Kelola Akun &amp; Instruktur</h1>
            <p class="simpul-admin-page-subtitle">
                Kelola akun login pengurus (Admin &amp; SuperAdmin) serta data master Instruktur Racana yang terpisah dari akun login.
            </p>
        </div>

        @if ($tab === 'instruktur')
            <button
                type="button"
                class="btn btn-simpul-primary d-inline-flex align-items-center gap-2 text-nowrap px-3"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahInstruktur"
            >
                <i class="bi bi-person-plus"></i>
                <span>Tambah Instruktur</span>
            </button>
        @else
            <button
                type="button"
                class="btn btn-simpul-primary d-inline-flex align-items-center gap-2 text-nowrap px-3"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahAkun"
            >
                <i class="bi bi-plus-lg"></i>
                <span>Tambah Akun Pengurus</span>
            </button>
        @endif
    </div>

    {{-- Tab Navigasi --}}
    <div class="simpul-status-tabs mb-3" role="tablist" aria-label="Tab kelola akun dan instruktur">
        <a
            href="{{ route('super_admin.akun_instruktur.index', ['tab' => 'akun']) }}"
            class="simpul-status-tab {{ $tab === 'akun' ? 'active' : '' }}"
        >
            <i class="bi bi-shield-lock"></i>
            <span>Akun Pengurus</span>
            @if ($akunPengurus->count() > 0)
                <span class="badge-count">{{ $akunPengurus->count() }}</span>
            @endif
        </a>
        <a
            href="{{ route('super_admin.akun_instruktur.index', ['tab' => 'instruktur']) }}"
            class="simpul-status-tab {{ $tab === 'instruktur' ? 'active' : '' }}"
        >
            <i class="bi bi-person-badge"></i>
            <span>Data Instruktur Racana</span>
            @if ($instrukturs->count() > 0)
                <span class="badge-count">{{ $instrukturs->count() }}</span>
            @endif
        </a>
    </div>

    {{-- Error Validasi --}}
    @if ($errors->any())
        <div class="alert alert-danger simpul-alert alert-dismissible fade show mb-3" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Gagal menyimpan data.</strong>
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

    @if ($tab === 'akun')
        {{-- TAB 1: AKUN PENGURUS --}}
        <div class="simpul-admin-table-card">
            <div class="table-responsive">
                <table class="table simpul-admin-table align-middle">
                    <thead>
                        <tr>
                            <th>Nama &amp; Email</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>ID Instruktur</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($akunPengurus as $akun)
                            <tr>
                                <td>
                                    <div class="fw-bold" style="color: var(--simpul-text);">{{ $akun->name }}</div>
                                    <div class="small" style="color: var(--simpul-text-muted);">{{ $akun->email }}</div>
                                </td>
                                <td><code>{{ $akun->username ?: '-' }}</code></td>
                                <td>
                                    @if ($akun->role === 'super_admin')
                                        <span class="simpul-admin-badge" style="background-color: var(--simpul-primary); color: #FFFFFF;">Super Admin</span>
                                    @else
                                        <span class="simpul-admin-badge simpul-admin-badge--dipinjam">Admin</span>
                                    @endif
                                </td>
                                <td><code>{{ $akun->id_instruktur ?: '-' }}</code></td>
                                <td>
                                    @if ($akun->aktif ?? true)
                                        <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Aktif</span>
                                    @else
                                        <span class="simpul-admin-badge simpul-admin-badge--rusak">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-simpul-outline py-1 px-2 btn-edit-akun"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditAkun"
                                            data-action="{{ route('super_admin.akun_instruktur.akun.update', $akun) }}"
                                            data-name="{{ $akun->name }}"
                                            data-username="{{ $akun->username ?? '' }}"
                                            data-email="{{ $akun->email }}"
                                            data-role="{{ $akun->role }}"
                                            data-id-instruktur="{{ $akun->id_instruktur ?? '' }}"
                                        >
                                            Ubah
                                        </button>

                                        @if ($akun->id !== auth()->id())
                                            <form method="POST" action="{{ route('super_admin.akun_instruktur.akun.toggle', $akun) }}" class="m-0 d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm {{ ($akun->aktif ?? true) ? 'btn-outline-danger' : 'btn-outline-success' }} py-1 px-2"
                                                >
                                                    {{ ($akun->aktif ?? true) ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 small" style="color: var(--simpul-text-muted);">
                                    Belum ada akun pengurus.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        {{-- TAB 2: DATA INSTRUKTUR RACANA --}}
        <div class="simpul-admin-table-card">
            <div class="table-responsive">
                <table class="table simpul-admin-table align-middle">
                    <thead>
                        <tr>
                            <th>ID Instruktur</th>
                            <th>Nama Lengkap</th>
                            <th>Catatan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($instrukturs as $ins)
                            <tr>
                                <td><code>{{ $ins->id_instruktur }}</code></td>
                                <td class="fw-bold" style="color: var(--simpul-text);">{{ $ins->nama }}</td>
                                <td class="small" style="color: var(--simpul-text-muted);">{{ $ins->catatan ?: '-' }}</td>
                                <td>
                                    @if ($ins->aktif)
                                        <span class="simpul-admin-badge simpul-admin-badge--dikembalikan">Aktif</span>
                                    @else
                                        <span class="simpul-admin-badge simpul-admin-badge--rusak">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-simpul-outline py-1 px-2 btn-edit-instruktur"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditInstruktur"
                                            data-action="{{ route('super_admin.akun_instruktur.instruktur.update', $ins) }}"
                                            data-kode="{{ $ins->id_instruktur }}"
                                            data-nama="{{ $ins->nama }}"
                                            data-catatan="{{ $ins->catatan ?? '' }}"
                                        >
                                            Ubah
                                        </button>

                                        <form method="POST" action="{{ route('super_admin.akun_instruktur.instruktur.toggle', $ins) }}" class="m-0 d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="btn btn-sm {{ $ins->aktif ? 'btn-outline-warning' : 'btn-outline-success' }} py-1 px-2"
                                            >
                                                {{ $ins->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('super_admin.akun_instruktur.instruktur.destroy', $ins) }}"
                                            class="m-0 d-inline"
                                            onsubmit="return confirm('Hapus data instruktur {{ addslashes($ins->nama) }}?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="simpul-empty-icon mx-auto"><i class="bi bi-person-badge"></i></div>
                                    <p class="fw-semibold mb-1" style="color: var(--simpul-text);">Belum ada data Instruktur Racana</p>
                                    <p class="small mb-0" style="color: var(--simpul-text-muted);">
                                        Tambahkan data instruktur agar bisa dipilih sebagai penanggung jawab pada Peminjaman Internal.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Modal Tambah Akun Pengurus --}}
    <div class="modal fade" id="modalTambahAkun" tabindex="-1" aria-labelledby="modalTambahAkunLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form
                method="POST"
                action="{{ route('super_admin.akun_instruktur.akun.store') }}"
                class="modal-content simpul-modal-content"
                style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
            >
                @csrf
                <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold mb-0" id="modalTambahAkunLabel">Tambah Akun Pengurus</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                    <div class="mb-3">
                        <label for="addAkunName" class="simpul-form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="addAkunName" name="name" class="form-control simpul-form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="addAkunUsername" class="simpul-form-label">Username</label>
                            <input type="text" id="addAkunUsername" name="username" class="form-control simpul-form-control">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="addAkunRole" class="simpul-form-label">Role <span class="text-danger">*</span></label>
                            <select id="addAkunRole" name="role" class="form-select simpul-form-control" required>
                                <option value="admin">Admin</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="addAkunEmail" class="simpul-form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" id="addAkunEmail" name="email" class="form-control simpul-form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="addAkunKodeIns" class="simpul-form-label">ID Instruktur (Opsional)</label>
                        <input type="text" id="addAkunKodeIns" name="id_instruktur" class="form-control simpul-form-control" placeholder="Jika pengurus juga seorang instruktur">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="addDaftarkanIns" name="daftarkan_instruktur" value="1" checked>
                            <label class="form-check-label small" for="addDaftarkanIns" style="color: var(--simpul-text-muted);">
                                Daftarkan juga ke Data Instruktur Racana
                            </label>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="addAkunPassword" class="simpul-form-label">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" id="addAkunPassword" name="password" class="form-control simpul-form-control" placeholder="Minimal 8 karakter" required>
                    </div>
                </div>
                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpul-primary px-4">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Akun Pengurus --}}
    <div class="modal fade" id="modalEditAkun" tabindex="-1" aria-labelledby="modalEditAkunLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form
                method="POST"
                action=""
                id="formEditAkun"
                class="modal-content simpul-modal-content"
                style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
            >
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold mb-0" id="modalEditAkunLabel">Ubah Akun Pengurus</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                    <div class="mb-3">
                        <label for="editAkunName" class="simpul-form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="editAkunName" name="name" class="form-control simpul-form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label for="editAkunUsername" class="simpul-form-label">Username</label>
                            <input type="text" id="editAkunUsername" name="username" class="form-control simpul-form-control">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="editAkunRole" class="simpul-form-label">Role <span class="text-danger">*</span></label>
                            <select id="editAkunRole" name="role" class="form-select simpul-form-control" required>
                                <option value="admin">Admin</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="editAkunEmail" class="simpul-form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" id="editAkunEmail" name="email" class="form-control simpul-form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="editAkunKodeIns" class="simpul-form-label">ID Instruktur (Opsional)</label>
                        <input type="text" id="editAkunKodeIns" name="id_instruktur" class="form-control simpul-form-control">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="editDaftarkanIns" name="daftarkan_instruktur" value="1" checked>
                            <label class="form-check-label small" for="editDaftarkanIns" style="color: var(--simpul-text-muted);">
                                Daftarkan / perbarui juga di Data Instruktur Racana
                            </label>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="editAkunPassword" class="simpul-form-label">Kata Sandi Baru (Opsional)</label>
                        <input type="password" id="editAkunPassword" name="password" class="form-control simpul-form-control" placeholder="Kosongkan jika tidak ingin mengubah">
                    </div>
                </div>
                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpul-primary px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Tambah Instruktur --}}
    <div class="modal fade" id="modalTambahInstruktur" tabindex="-1" aria-labelledby="modalTambahInstrukturLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form
                method="POST"
                action="{{ route('super_admin.akun_instruktur.instruktur.store') }}"
                class="modal-content simpul-modal-content"
                style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
            >
                @csrf
                <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold mb-0" id="modalTambahInstrukturLabel">Tambah Data Instruktur</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                    <div class="mb-3">
                        <label for="addInsKode" class="simpul-form-label">ID Instruktur <span class="text-danger">*</span></label>
                        <input type="text" id="addInsKode" name="id_instruktur" class="form-control simpul-form-control" placeholder="Contoh: INS-001" required>
                    </div>
                    <div class="mb-3">
                        <label for="addInsNama" class="simpul-form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="addInsNama" name="nama" class="form-control simpul-form-control" placeholder="Nama lengkap instruktur" required>
                    </div>
                    <div class="mb-0">
                        <label for="addInsCatatan" class="simpul-form-label">Catatan (Opsional)</label>
                        <textarea id="addInsCatatan" name="catatan" rows="2" class="form-control simpul-form-control" placeholder="Keterangan tambahan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpul-primary px-4">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Instruktur --}}
    <div class="modal fade" id="modalEditInstruktur" tabindex="-1" aria-labelledby="modalEditInstrukturLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form
                method="POST"
                action=""
                id="formEditInstruktur"
                class="modal-content simpul-modal-content"
                style="max-height: min(90dvh, calc(100vh - 2rem)); display: flex; flex-direction: column; overflow: hidden;"
            >
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom flex-shrink-0" style="background-color: var(--simpul-admin-sidebar-bg); border-color: var(--simpul-callout-border) !important;">
                    <h2 class="modal-title fs-5 fw-bold mb-0" id="modalEditInstrukturLabel">Ubah Data Instruktur</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4" style="flex: 1 1 auto; min-height: 0; overflow-y: auto;">
                    <div class="mb-3">
                        <label for="editInsKode" class="simpul-form-label">ID Instruktur <span class="text-danger">*</span></label>
                        <input type="text" id="editInsKode" name="id_instruktur" class="form-control simpul-form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="editInsNama" class="simpul-form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="editInsNama" name="nama" class="form-control simpul-form-control" required>
                    </div>
                    <div class="mb-0">
                        <label for="editInsCatatan" class="simpul-form-label">Catatan (Opsional)</label>
                        <textarea id="editInsCatatan" name="catatan" rows="2" class="form-control simpul-form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top flex-shrink-0" style="border-color: var(--simpul-callout-border) !important;">
                    <button type="button" class="btn btn-simpul-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simpul-primary px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.btn-edit-akun').forEach((btn) => {
                btn.addEventListener('click', function () {
                    document.getElementById('formEditAkun').setAttribute('action', this.dataset.action || '');
                    document.getElementById('editAkunName').value = this.dataset.name || '';
                    document.getElementById('editAkunUsername').value = this.dataset.username || '';
                    document.getElementById('editAkunEmail').value = this.dataset.email || '';
                    document.getElementById('editAkunRole').value = this.dataset.role || 'admin';
                    document.getElementById('editAkunKodeIns').value = this.dataset.idInstruktur || '';
                    document.getElementById('editAkunPassword').value = '';
                });
            });

            document.querySelectorAll('.btn-edit-instruktur').forEach((btn) => {
                btn.addEventListener('click', function () {
                    document.getElementById('formEditInstruktur').setAttribute('action', this.dataset.action || '');
                    document.getElementById('editInsKode').value = this.dataset.kode || '';
                    document.getElementById('editInsNama').value = this.dataset.nama || '';
                    document.getElementById('editInsCatatan').value = this.dataset.catatan || '';
                });
            });
        });
    </script>
@endpush
