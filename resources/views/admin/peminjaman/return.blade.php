@extends('layouts.admin')

@section('title', 'Pengembalian & Update Kondisi Barang')

@section('content')
    @php
        $today = now()->toDateString();
    @endphp

    {{-- Header Halaman --}}
    <div class="mb-4">
        <a href="{{ route('admin.peminjaman.index') }}" class="simpul-back-link mt-0 mb-2 fw-semibold">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Peminjaman Internal</span>
        </a>
        <h1 class="simpul-admin-page-title">Pengembalian &amp; Update Kondisi Barang</h1>
        <p class="simpul-admin-page-subtitle" style="max-width: 700px;">
            Catat pengembalian alat kegiatan internal sekaligus perbarui kondisi fisik barang setelah digunakan di lapangan.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger simpul-alert alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Mohon periksa kembali formulir pengembalian.</strong>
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

    @if ($activeDetails->isEmpty())
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-check2-circle"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Tidak ada peminjaman aktif yang perlu dikembalikan</h2>
            <p class="text-muted small mb-3">
                Seluruh peralatan kegiatan internal sudah dikembalikan ke gudang sanggar.
            </p>
            <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-simpul-primary px-4">
                Kembali ke Peminjaman Internal
            </a>
        </div>
    @else
        <form method="POST" action="{{ route('admin.peminjaman.return.store') }}" id="formPengembalian">
            @csrf

            <div class="row g-4 align-items-start">
                {{-- Kolom Kiri: Kartu Form --}}
                <div class="col-12 col-lg-8">
                    <div class="simpul-auth-card p-3 p-md-4" style="max-width: none;">
                        <div class="mb-3">
                            <label for="detail_id" class="form-label simpul-form-label">
                                Peminjaman Aktif <span class="text-danger">*</span>
                            </label>
                            <select
                                id="detail_id"
                                name="detail_id"
                                class="form-select simpul-form-control @error('detail_id') is-invalid @enderror"
                                required
                            >
                                @foreach ($activeDetails as $detail)
                                    @php
                                        $pinjam = $detail->peminjamanInternal;
                                        $alat = $detail->peralatan;
                                        $sisa = $detail->jumlah - $detail->jumlah_dikembalikan;
                                    @endphp
                                    <option
                                        value="{{ $detail->id }}"
                                        data-kode="{{ $alat?->kode_alat ?? '-' }}"
                                        data-nama="{{ $alat?->nama_alat ?? 'Peralatan' }}"
                                        data-kategori="{{ $alat?->kategori?->nama_kategori ?? 'Umum' }}"
                                        data-keperluan="{{ $pinjam?->nama_kegiatan ?? '-' }}"
                                        data-sisa="{{ $sisa }}"
                                        data-tgl-pinjam="{{ $pinjam?->tanggal_pinjam?->format('Y-m-d') ?? $today }}"
                                        {{ (string) $selectedDetailId === (string) $detail->id ? 'selected' : '' }}
                                    >
                                        {{ $pinjam?->kode_peminjaman }} &bull; {{ $alat?->nama_alat }} (Sisa {{ $sisa }} unit) — {{ $pinjam?->nama_kegiatan }}
                                    </option>
                                @endforeach
                            </select>
                            @error('detail_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label for="ret_kode_display" class="form-label simpul-form-label">No. Inventaris Barang</label>
                                <input
                                    type="text"
                                    id="ret_kode_display"
                                    class="form-control simpul-form-control"
                                    style="background-color: var(--simpul-admin-sidebar-bg); color: var(--simpul-text);"
                                    readonly
                                >
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="ret_jenis_display" class="form-label simpul-form-label">Jenis Barang</label>
                                <input
                                    type="text"
                                    id="ret_jenis_display"
                                    class="form-control simpul-form-control"
                                    style="background-color: var(--simpul-admin-sidebar-bg); color: var(--simpul-text);"
                                    readonly
                                >
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="jumlah_dikembalikan" class="form-label simpul-form-label mb-0">
                                        Jumlah Dikembalikan <span class="text-danger">*</span>
                                    </label>
                                    <span class="small fw-medium" id="sisaUnitLabel" style="color: var(--simpul-accent); font-size: 0.74rem;">
                                        Maks: 0 unit
                                    </span>
                                </div>
                                <input
                                    type="number"
                                    id="jumlah_dikembalikan"
                                    name="jumlah_dikembalikan"
                                    value="{{ old('jumlah_dikembalikan') }}"
                                    min="1"
                                    class="form-control simpul-form-control @error('jumlah_dikembalikan') is-invalid @enderror"
                                    required
                                >
                                @error('jumlah_dikembalikan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="tanggal_kembali_aktual" class="form-label simpul-form-label">
                                    Tanggal Kembali Aktual <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="tanggal_kembali_aktual"
                                    name="tanggal_kembali_aktual"
                                    value="{{ old('tanggal_kembali_aktual', $today) }}"
                                    class="form-control simpul-form-control @error('tanggal_kembali_aktual') is-invalid @enderror"
                                    required
                                >
                                @error('tanggal_kembali_aktual')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="kondisi_kembali" class="form-label simpul-form-label">
                                Update Kondisi Barang <span class="text-danger">*</span>
                            </label>
                            <select
                                id="kondisi_kembali"
                                name="kondisi_kembali"
                                class="form-select simpul-form-control @error('kondisi_kembali') is-invalid @enderror"
                                required
                            >
                                <option value="baik" {{ old('kondisi_kembali', 'baik') === 'baik' ? 'selected' : '' }}>
                                    Baik — Siap pakai &amp; stok kembali ke katalog
                                </option>
                                <option value="rusak" {{ old('kondisi_kembali') === 'rusak' ? 'selected' : '' }}>
                                    Rusak — Teruskan otomatis ke daftar Maintenance
                                </option>
                            </select>
                            @error('kondisi_kembali')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="catatan_kondisi" class="form-label simpul-form-label" id="catatanLabel">
                                Catatan Kondisi / Kelengkapan <span class="text-muted fw-normal" id="catatanStatusTag">(Opsional)</span>
                            </label>
                            <textarea
                                id="catatan_kondisi"
                                name="catatan_kondisi"
                                rows="3"
                                class="form-control simpul-form-control @error('catatan_kondisi') is-invalid @enderror"
                                placeholder="Contoh: Semua komponen lengkap, kondisi kering dan siap dipakai kembali."
                            >{{ old('catatan_kondisi') }}</textarea>
                            @error('catatan_kondisi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr class="my-3" style="border-color: var(--simpul-callout-border); opacity: 1;">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.peminjaman.index') }}" class="btn-simpul-outline px-4 py-2">
                                Batal
                            </a>
                            <button type="submit" id="btnSimpanPengembalian" class="btn btn-simpul-primary px-4 py-2">
                                <i class="bi bi-check2-square me-1"></i>
                                <span>Simpan Pengembalian</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Ringkasan Pengembalian --}}
                <div class="col-12 col-lg-4">
                    <div class="simpul-admin-summary-card">
                        <h2 class="h5 fw-bold mb-3" style="color: var(--simpul-text);">Ringkasan Pengembalian</h2>

                        <div class="simpul-admin-summary-inner mb-3">
                            <div class="small text-muted mb-1">Barang &amp; No. Inventaris</div>
                            <div class="fw-bold mb-1" id="sumRetNama" style="color: var(--simpul-text);">-</div>
                            <div class="small text-muted mb-3" id="sumRetKode" style="font-size: 0.78rem;">-</div>

                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2 small">
                                <span style="color: var(--simpul-text-muted);">Keperluan</span>
                                <span class="fw-bold text-end" id="sumRetKeperluan">-</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 small">
                                <span style="color: var(--simpul-text-muted);">Jumlah Kembali</span>
                                <span class="fw-bold" id="sumRetJumlah">-</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 small">
                                <span style="color: var(--simpul-text-muted);">Tanggal Kembali</span>
                                <span class="fw-medium" id="sumRetTanggal">{{ \Carbon\Carbon::parse(old('tanggal_kembali_aktual', $today))->format('d-m-Y') }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small">
                                <span style="color: var(--simpul-text-muted);">Kondisi Barang</span>
                                <span id="sumRetKondisi" class="simpul-admin-badge simpul-admin-badge--dikembalikan">Baik</span>
                            </div>
                        </div>

                        <div class="simpul-admin-info-green d-flex align-items-start gap-2">
                            <i class="bi bi-info-circle mt-1"></i>
                            <span>
                                Jika kondisi barang <strong>Baik</strong>, stok katalog publik otomatis bertambah. Jika <strong>Rusak</strong>, alat langsung diteruskan ke daftar Maintenance.
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('formPengembalian');
        const submitBtn = document.getElementById('btnSimpanPengembalian');
        const selectDetail = document.getElementById('detail_id');
        const kodeDisplay = document.getElementById('ret_kode_display');
        const jenisDisplay = document.getElementById('ret_jenis_display');
        const sisaLabel = document.getElementById('sisaUnitLabel');
        const qtyInput = document.getElementById('jumlah_dikembalikan');
        const tglInput = document.getElementById('tanggal_kembali_aktual');
        const kondisiSelect = document.getElementById('kondisi_kembali');
        const catatanInput = document.getElementById('catatan_kondisi');
        const catatanTag = document.getElementById('catatanStatusTag');

        const sumNama = document.getElementById('sumRetNama');
        const sumKode = document.getElementById('sumRetKode');
        const sumKeperluan = document.getElementById('sumRetKeperluan');
        const sumJumlah = document.getElementById('sumRetJumlah');
        const sumTanggal = document.getElementById('sumRetTanggal');
        const sumKondisi = document.getElementById('sumRetKondisi');

        if (!selectDetail) return;

        const formatDmy = (val) => {
            if (!val) return '—';
            const parts = val.split('-');
            if (parts.length !== 3) return val;
            return `${parts[2]}-${parts[1]}-${parts[0]}`;
        };

        let hadOldQty = @json(old('jumlah_dikembalikan') !== null);

        const syncDetail = (resetQty) => {
            const opt = selectDetail.options[selectDetail.selectedIndex];
            if (!opt) return;

            const kode = opt.dataset.kode || '-';
            const nama = opt.dataset.nama || '-';
            const kategori = opt.dataset.kategori || '-';
            const keperluan = opt.dataset.keperluan || '-';
            const sisa = parseInt(opt.dataset.sisa || '1', 10);
            const tglPinjam = opt.dataset.tglPinjam || '';

            if (kodeDisplay) kodeDisplay.value = kode;
            if (jenisDisplay) jenisDisplay.value = kategori;
            if (sisaLabel) sisaLabel.textContent = `Maks: ${sisa} unit`;
            if (tglInput && tglPinjam) tglInput.min = tglPinjam;

            if (qtyInput) {
                qtyInput.max = Math.max(1, sisa);
                if (resetQty || !qtyInput.value) {
                    qtyInput.value = sisa;
                }
            }

            if (sumNama) sumNama.textContent = nama;
            if (sumKode) sumKode.textContent = kode;
            if (sumKeperluan) sumKeperluan.textContent = keperluan;
            if (sumJumlah) sumJumlah.textContent = `${qtyInput?.value || 0} unit`;
            if (sumTanggal) sumTanggal.textContent = formatDmy(tglInput?.value);
        };

        const syncKondisi = () => {
            if (!kondisiSelect) return;
            const isRusak = kondisiSelect.value === 'rusak';

            if (catatanInput) {
                catatanInput.required = isRusak;
                catatanInput.placeholder = isRusak
                    ? 'Wajib jelaskan detail kerusakan alat untuk laporan Maintenance...'
                    : 'Contoh: Semua komponen lengkap, kondisi kering dan siap dipakai kembali.';
            }
            if (catatanTag) {
                catatanTag.textContent = isRusak ? '*' : '(Opsional)';
                catatanTag.className = isRusak ? 'text-danger fw-bold' : 'text-muted fw-normal';
            }
            if (sumKondisi) {
                sumKondisi.textContent = isRusak ? 'Rusak' : 'Baik';
                sumKondisi.className = isRusak
                    ? 'simpul-admin-badge simpul-admin-badge--rusak'
                    : 'simpul-admin-badge simpul-admin-badge--dikembalikan';
            }
        };

        selectDetail.addEventListener('change', () => {
            hadOldQty = false;
            syncDetail(true);
        });
        if (qtyInput) qtyInput.addEventListener('input', () => {
            if (sumJumlah) sumJumlah.textContent = `${qtyInput.value || 0} unit`;
        });
        if (tglInput) tglInput.addEventListener('change', () => {
            if (sumTanggal) sumTanggal.textContent = formatDmy(tglInput.value);
        });
        if (kondisiSelect) kondisiSelect.addEventListener('change', syncKondisi);

        syncDetail(!hadOldQty);
        syncKondisi();

        if (form && submitBtn) {
            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Menyimpan...';
            });
        }
    });
</script>
@endpush
