@extends($layout)

@section('title', 'Catat Peminjaman Barang')

@section('content')
    @php
        $today = now()->toDateString();
        $defaultKembali = old('tanggal_kembali_rencana', $today);
        $defaultPinjam = old('tanggal_pinjam', $today);
    @endphp

    {{-- Header Halaman --}}
    <div class="mb-4">
        <a href="{{ $mode === 'multi' ? route($keranjangRoute) : route($routePrefix.'.index') }}" class="simpul-back-link mt-0 mb-2 fw-semibold">
            <i class="bi bi-arrow-left"></i>
            <span>{{ $mode === 'multi' ? 'Kembali ke Keranjang' : 'Kembali ke Peminjaman Internal' }}</span>
        </a>
        <h1 class="simpul-admin-page-title">Catat Peminjaman Barang</h1>
        <p class="simpul-admin-page-subtitle" style="max-width: 720px;">
            Lengkapi data barang yang dipinjam untuk kegiatan internal Racana beserta nomor inventaris, jenis, jumlah, keperluan, dan jadwal pengembalian.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger simpul-alert alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>
                    <strong>Mohon periksa kembali formulir peminjaman.</strong>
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

    @if ($mode === 'single' && $peralatans->isEmpty())
        <div class="simpul-empty-state">
            <div class="simpul-empty-icon">
                <i class="bi bi-box-seam"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Tidak ada peralatan tersedia untuk dipinjam</h2>
            <p class="text-muted small mb-3">
                Seluruh peralatan saat ini sedang habis, dipinjam, atau dalam kondisi rusak.
            </p>
            <a href="{{ route($routePrefix.'.index') }}" class="btn btn-simpul-primary px-4">
                Kembali ke Peminjaman Internal
            </a>
        </div>
    @else
        <form method="POST" action="{{ route($routePrefix.'.store') }}" id="formCatatPeminjaman">
            @csrf
            <input type="hidden" name="mode" value="{{ $mode }}">

            <div class="row g-4 align-items-start">
                {{-- Kolom Kiri: Kartu Form --}}
                <div class="col-12 col-lg-8">
                    <div class="simpul-auth-card p-3 p-md-4" style="max-width: none;">
                        @if ($mode === 'multi')
                            {{-- Mode Multi-Alat dari Keranjang Internal --}}
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 fw-bold mb-0" style="color: var(--simpul-text);">
                                    Daftar Alat Terpilih ({{ $cartItems->count() }} jenis)
                                </h2>
                                <a href="{{ route($keranjangRoute) }}" class="small fw-semibold text-decoration-none" style="color: var(--simpul-accent);">
                                    Ubah Pilihan Keranjang
                                </a>
                            </div>

                            <div class="d-flex flex-column gap-2 mb-4">
                                @foreach ($cartItems as $idx => $cartItem)
                                    @php
                                        $alat = $cartItem->peralatan;
                                        $stok = (int) ($alat->stok_tersedia ?? 0);
                                        $valQty = (int) old("items.$idx.jumlah", $cartItem->jumlah);
                                    @endphp
                                    <div
                                        class="rounded-3 p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 multi-item-row"
                                        style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);"
                                        data-name="{{ $alat->nama_alat }}"
                                        data-kode="{{ $alat->kode_alat }}"
                                        data-kategori="{{ $alat->kategori->nama_kategori ?? 'Umum' }}"
                                    >
                                        <input type="hidden" name="items[{{ $idx }}][keranjang_id]" value="{{ $cartItem->id }}">
                                        <input type="hidden" name="items[{{ $idx }}][peralatan_id]" value="{{ $alat->id }}">

                                        <div class="min-w-0">
                                            <div class="small text-muted" style="font-size: 0.74rem;">
                                                {{ $alat->kode_alat }} &bull; {{ $alat->kategori->nama_kategori ?? 'Umum' }}
                                            </div>
                                            <div class="fw-bold" style="color: var(--simpul-text);">
                                                {{ $alat->nama_alat }}
                                            </div>
                                            <div class="small {{ $stok > 0 ? 'text-success' : 'text-danger' }} fw-medium" style="font-size: 0.76rem;">
                                                Tersedia: {{ $stok }} unit
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                            <label for="multi-qty-{{ $idx }}" class="small fw-semibold mb-0">Jumlah:</label>
                                            <input
                                                type="number"
                                                id="multi-qty-{{ $idx }}"
                                                name="items[{{ $idx }}][jumlah]"
                                                value="{{ $valQty }}"
                                                min="1"
                                                max="{{ max(1, $stok) }}"
                                                class="form-control simpul-form-control multi-qty-input py-1 px-2"
                                                style="width: 84px;"
                                                required
                                            >
                                            <span class="small text-muted">unit</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            {{-- Mode Single / Langsung --}}
                            <div class="row g-3 mb-2">
                                <div class="col-12 col-md-6">
                                    <label for="peralatan_id" class="form-label simpul-form-label">
                                        Nama Barang <span class="text-danger">*</span>
                                    </label>
                                    <select
                                        id="peralatan_id"
                                        name="peralatan_id"
                                        class="form-select simpul-form-control @error('peralatan_id') is-invalid @enderror"
                                        required
                                    >
                                        @foreach ($peralatans as $alat)
                                            <option
                                                value="{{ $alat->id }}"
                                                data-kode="{{ $alat->kode_alat }}"
                                                data-nama="{{ $alat->nama_alat }}"
                                                data-kategori="{{ $alat->kategori->nama_kategori ?? 'Umum' }}"
                                                data-stok="{{ $alat->stok_tersedia }}"
                                                {{ (string) $selectedPeralatanId === (string) $alat->id ? 'selected' : '' }}
                                            >
                                                {{ $alat->nama_alat }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('peralatan_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="no_inventaris_display" class="form-label simpul-form-label">No. Inventaris Barang</label>
                                    <input
                                        type="text"
                                        id="no_inventaris_display"
                                        class="form-control simpul-form-control"
                                        style="background-color: var(--simpul-admin-sidebar-bg); color: var(--simpul-text);"
                                        readonly
                                    >
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="jenis_barang_display" class="form-label simpul-form-label">Jenis Barang</label>
                                    <input
                                        type="text"
                                        id="jenis_barang_display"
                                        class="form-control simpul-form-control"
                                        style="background-color: var(--simpul-admin-sidebar-bg); color: var(--simpul-text);"
                                        readonly
                                    >
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="jumlah" class="form-label simpul-form-label mb-0">
                                            Jumlah Dipinjam <span class="text-danger">*</span>
                                        </label>
                                        <span class="small fw-medium" id="stokTersediaLabel" style="color: var(--simpul-accent); font-size: 0.74rem;">
                                            Tersedia: 0 unit
                                        </span>
                                    </div>
                                    <input
                                        type="number"
                                        id="jumlah"
                                        name="jumlah"
                                        value="{{ $selectedJumlah }}"
                                        min="1"
                                        class="form-control simpul-form-control @error('jumlah') is-invalid @enderror"
                                        required
                                    >
                                    @error('jumlah')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-4">
                                <a href="{{ route($katalogRoute) }}" class="small fw-medium text-decoration-none" style="color: var(--simpul-accent);">
                                    <i class="bi bi-grid me-1"></i>Ingin pinjam banyak alat sekaligus? Pilih lewat Katalog / Keranjang
                                </a>
                            </div>
                        @endif

                        {{-- Penanggung Jawab (Instruktur Racana) --}}
                        <div class="rounded-3 p-3 mb-3" style="background-color: var(--simpul-admin-sidebar-bg); border: 1px solid var(--simpul-border);">
                            <div class="small fw-bold mb-2" style="color: var(--simpul-text);">
                                <i class="bi bi-person-badge me-1"></i>Penanggung Jawab (Instruktur Racana)
                            </div>

                            <input type="hidden" id="instruktur_id" name="instruktur_id" value="{{ old('instruktur_id') }}">

                            <div class="row g-2">
                                <div class="col-12 col-md-7">
                                    <label for="penanggung_jawab_nama" class="form-label simpul-form-label small mb-1">
                                        Nama Instruktur
                                    </label>
                                    <input
                                        type="text"
                                        id="penanggung_jawab_nama"
                                        name="penanggung_jawab_nama"
                                        list="datalistInstrukturNama"
                                        value="{{ old('penanggung_jawab_nama') }}"
                                        class="form-control simpul-form-control @error('penanggung_jawab_nama') is-invalid @enderror"
                                        placeholder="Ketik atau pilih nama instruktur..."
                                        autocomplete="off"
                                    >
                                    <datalist id="datalistInstrukturNama">
                                        @foreach ($instrukturs ?? [] as $ins)
                                            <option value="{{ $ins->nama }}">{{ $ins->id_instruktur }}</option>
                                        @endforeach
                                    </datalist>
                                    @error('penanggung_jawab_nama')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 col-md-5">
                                    <label for="penanggung_jawab_kode" class="form-label simpul-form-label small mb-1">
                                        ID Instruktur
                                    </label>
                                    <input
                                        type="text"
                                        id="penanggung_jawab_kode"
                                        name="penanggung_jawab_kode"
                                        list="datalistInstrukturKode"
                                        value="{{ old('penanggung_jawab_kode') }}"
                                        class="form-control simpul-form-control @error('penanggung_jawab_kode') is-invalid @enderror"
                                        placeholder="Contoh: INS-001"
                                        autocomplete="off"
                                    >
                                    <datalist id="datalistInstrukturKode">
                                        @foreach ($instrukturs ?? [] as $ins)
                                            <option value="{{ $ins->id_instruktur }}">{{ $ins->nama }}</option>
                                        @endforeach
                                    </datalist>
                                    @error('penanggung_jawab_kode')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="small mt-2" id="instrukturMatchStatus" style="color: var(--simpul-text-muted); font-size: 0.75rem;">
                                Ketik atau pilih nama / ID instruktur aktif.
                            </div>
                            @error('instruktur_id')
                                <div class="text-danger small mt-1 fw-semibold">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Field Bersama --}}
                        <div class="mb-3">
                            <label for="keperluan_peminjaman" class="form-label simpul-form-label">
                                Keperluan Peminjaman <span class="text-danger">*</span>
                            </label>
                            <textarea
                                id="keperluan_peminjaman"
                                name="keperluan_peminjaman"
                                rows="3"
                                class="form-control simpul-form-control @error('keperluan_peminjaman') is-invalid @enderror"
                                placeholder="Contoh: Latihan Gabungan & Orientasi Medan Calon Anggota Racana"
                                required
                            >{{ old('keperluan_peminjaman') }}</textarea>
                            @error('keperluan_peminjaman')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label for="tanggal_pinjam" class="form-label simpul-form-label">
                                    Tanggal Pinjam <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="tanggal_pinjam"
                                    name="tanggal_pinjam"
                                    value="{{ $defaultPinjam }}"
                                    class="form-control simpul-form-control @error('tanggal_pinjam') is-invalid @enderror"
                                    required
                                >
                                @error('tanggal_pinjam')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="tanggal_kembali_rencana" class="form-label simpul-form-label">
                                    Tanggal Kembali <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="date"
                                    id="tanggal_kembali_rencana"
                                    name="tanggal_kembali_rencana"
                                    value="{{ $defaultKembali }}"
                                    min="{{ $defaultPinjam }}"
                                    class="form-control simpul-form-control @error('tanggal_kembali_rencana') is-invalid @enderror"
                                    required
                                >
                                @error('tanggal_kembali_rencana')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-3" style="border-color: var(--simpul-callout-border); opacity: 1;">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route($routePrefix.'.index') }}" class="btn-simpul-outline px-4 py-2">
                                Batal
                            </a>
                            <button type="submit" id="btnSimpanPeminjaman" class="btn btn-simpul-primary px-4 py-2">
                                <i class="bi bi-floppy me-1"></i>
                                <span>Simpan Peminjaman</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Ringkasan Peminjaman --}}
                <div class="col-12 col-lg-4">
                    <div class="simpul-admin-summary-card">
                        <h2 class="h5 fw-bold mb-3" style="color: var(--simpul-text);">Ringkasan Peminjaman</h2>

                        <div class="simpul-admin-summary-inner mb-3">
                            @if ($mode === 'multi')
                                <div class="small text-muted mb-2">Daftar Alat Dipinjam</div>
                                <div id="summaryMultiList" class="d-flex flex-column gap-2 mb-3"></div>
                                <hr class="my-2" style="border-color: var(--simpul-callout-border); opacity: 1;">
                                <div class="d-flex justify-content-between align-items-center mb-1 small">
                                    <span style="color: var(--simpul-text-muted);">Total Jenis</span>
                                    <span class="fw-bold" id="summaryTotalJenis">{{ $cartItems->count() }} jenis</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2 small">
                                    <span style="color: var(--simpul-text-muted);">Total Unit</span>
                                    <span class="fw-bold" id="summaryTotalUnit">{{ $cartItems->sum('jumlah') }} unit</span>
                                </div>
                            @else
                                <div class="small text-muted mb-1">Barang &amp; No. Inventaris</div>
                                <div class="fw-bold mb-1" id="summaryNamaBarang" style="color: var(--simpul-text);">-</div>
                                <div class="small text-muted mb-3" id="summaryKodeBarang" style="font-size: 0.78rem;">-</div>

                                <div class="d-flex justify-content-between align-items-center mb-2 small">
                                    <span style="color: var(--simpul-text-muted);">Jenis</span>
                                    <span class="fw-bold" id="summaryJenisBarang">-</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2 small">
                                    <span style="color: var(--simpul-text-muted);">Jumlah</span>
                                    <span class="fw-bold" id="summaryJumlahBarang">-</span>
                                </div>
                            @endif

                            <div class="d-flex justify-content-between align-items-center mb-2 small">
                                <span style="color: var(--simpul-text-muted);">Tanggal Pinjam</span>
                                <span class="fw-medium" id="summaryTglPinjam">{{ \Carbon\Carbon::parse($defaultPinjam)->format('d-m-Y') }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center small">
                                <span style="color: var(--simpul-text-muted);">Tanggal Kembali</span>
                                <span class="fw-medium" id="summaryTglKembali">{{ \Carbon\Carbon::parse($defaultKembali)->format('d-m-Y') }}</span>
                            </div>
                        </div>

                        <div class="simpul-admin-info-green d-flex align-items-start gap-2">
                            <i class="bi bi-arrow-repeat mt-1"></i>
                            <span>
                                Setelah disimpan, stok katalog publik otomatis berkurang sesuai jumlah yang dipinjam hingga alat dikembalikan.
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
@php
    $instrukturOptions = ($instrukturs ?? collect())->map(function ($i) {
        return [
            'id' => $i->id,
            'kode' => $i->id_instruktur,
            'nama' => $i->nama,
        ];
    })->values()->all();
@endphp
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const mode = @json($mode);
        const form = document.getElementById('formCatatPeminjaman');
        const submitBtn = document.getElementById('btnSimpanPeminjaman');
        const tglPinjam = document.getElementById('tanggal_pinjam');
        const tglKembali = document.getElementById('tanggal_kembali_rencana');
        const sumPinjam = document.getElementById('summaryTglPinjam');
        const sumKembali = document.getElementById('summaryTglKembali');

        const formatDmy = (val) => {
            if (!val) return '—';
            const parts = val.split('-');
            if (parts.length !== 3) return val;
            return `${parts[2]}-${parts[1]}-${parts[0]}`;
        };

        const syncDates = () => {
            if (tglPinjam && tglKembali && tglPinjam.value) {
                tglKembali.min = tglPinjam.value;
            }
            if (sumPinjam) sumPinjam.textContent = formatDmy(tglPinjam?.value);
            if (sumKembali) sumKembali.textContent = formatDmy(tglKembali?.value);
        };

        if (tglPinjam) tglPinjam.addEventListener('change', syncDates);
        if (tglKembali) tglKembali.addEventListener('change', syncDates);
        syncDates();

        if (mode === 'single') {
            const selectAlat = document.getElementById('peralatan_id');
            const kodeInput = document.getElementById('no_inventaris_display');
            const jenisInput = document.getElementById('jenis_barang_display');
            const stokLabel = document.getElementById('stokTersediaLabel');
            const qtyInput = document.getElementById('jumlah');

            const sumNama = document.getElementById('summaryNamaBarang');
            const sumKode = document.getElementById('summaryKodeBarang');
            const sumJenis = document.getElementById('summaryJenisBarang');
            const sumJumlah = document.getElementById('summaryJumlahBarang');

            const syncSingle = () => {
                if (!selectAlat) return;
                const opt = selectAlat.options[selectAlat.selectedIndex];
                if (!opt) return;

                const nama = opt.dataset.nama || opt.textContent.trim();
                const kode = opt.dataset.kode || '-';
                const kategori = opt.dataset.kategori || 'Umum';
                const stok = parseInt(opt.dataset.stok || '0', 10);

                if (kodeInput) kodeInput.value = kode;
                if (jenisInput) jenisInput.value = kategori;
                if (stokLabel) stokLabel.textContent = `Tersedia: ${stok} unit`;

                if (qtyInput) {
                    qtyInput.max = Math.max(1, stok);
                    let current = parseInt(qtyInput.value || '1', 10);
                    if (isNaN(current) || current < 1) current = 1;
                    if (stok > 0 && current > stok) current = stok;
                    qtyInput.value = current;
                }

                if (sumNama) sumNama.textContent = nama;
                if (sumKode) sumKode.textContent = kode;
                if (sumJenis) sumJenis.textContent = kategori;
                if (sumJumlah) sumJumlah.textContent = `${qtyInput?.value || 0} unit`;
            };

            if (selectAlat) selectAlat.addEventListener('change', syncSingle);
            if (qtyInput) qtyInput.addEventListener('input', syncSingle);
            syncSingle();
        } else {
            const rows = Array.from(document.querySelectorAll('.multi-item-row'));
            const listWrap = document.getElementById('summaryMultiList');
            const totalJenisEl = document.getElementById('summaryTotalJenis');
            const totalUnitEl = document.getElementById('summaryTotalUnit');

            const syncMulti = () => {
                let totalUnit = 0;
                if (listWrap) listWrap.innerHTML = '';

                rows.forEach((row) => {
                    const input = row.querySelector('.multi-qty-input');
                    const qty = Math.max(0, parseInt(input?.value || '0', 10) || 0);
                    totalUnit += qty;

                    if (listWrap) {
                        const div = document.createElement('div');
                        div.className = 'd-flex justify-content-between align-items-start gap-2 small';
                        div.innerHTML = `
                            <div>
                                <div class="fw-bold" style="color: var(--simpul-text);"></div>
                                <div class="text-muted" style="font-size: 0.72rem;"></div>
                            </div>
                            <span class="fw-semibold text-nowrap">${qty} unit</span>
                        `;
                        div.querySelector('.fw-bold').textContent = row.dataset.name || '';
                        div.querySelector('.text-muted').textContent = row.dataset.kode || '';
                        listWrap.appendChild(div);
                    }
                });

                if (totalJenisEl) totalJenisEl.textContent = `${rows.length} jenis`;
                if (totalUnitEl) totalUnitEl.textContent = `${totalUnit} unit`;
            };

            document.querySelectorAll('.multi-qty-input').forEach((input) => {
                input.addEventListener('input', syncMulti);
            });
            syncMulti();
        }

        // Sinkronisasi dua arah Nama <-> ID Instruktur Racana
        const instrukturData = @json($instrukturOptions);
        const insIdInput = document.getElementById('instruktur_id');
        const insNamaInput = document.getElementById('penanggung_jawab_nama');
        const insKodeInput = document.getElementById('penanggung_jawab_kode');
        const insStatusEl = document.getElementById('instrukturMatchStatus');

        const setInsStatus = (matched, record) => {
            if (!insStatusEl) return;
            if (matched && record) {
                insStatusEl.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Terdaftar: ${record.nama} (${record.kode})</span>`;
            } else if ((insNamaInput?.value || '').trim() !== '' || (insKodeInput?.value || '').trim() !== '') {
                insStatusEl.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle-fill me-1"></i>Pilih instruktur yang terdaftar</span>';
            } else {
                insStatusEl.innerHTML = '<span style="color: var(--simpul-text-muted);">Ketik atau pilih nama / ID instruktur aktif.</span>';
            }
        };

        if (insNamaInput && insKodeInput && insIdInput) {
            insNamaInput.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                const found = q !== '' ? instrukturData.find((i) => i.nama.toLowerCase() === q) : null;
                if (found) {
                    insIdInput.value = found.id;
                    insKodeInput.value = found.kode;
                    setInsStatus(true, found);
                } else {
                    insIdInput.value = '';
                    setInsStatus(false, null);
                }
            });

            insKodeInput.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                const found = q !== '' ? instrukturData.find((i) => i.kode.toLowerCase() === q) : null;
                if (found) {
                    insIdInput.value = found.id;
                    insNamaInput.value = found.nama;
                    setInsStatus(true, found);
                } else {
                    insIdInput.value = '';
                    setInsStatus(false, null);
                }
            });

            // Restore indicator on initial render (mis. saat old input validasi gagal)
            if (insIdInput.value) {
                const initial = instrukturData.find((i) => String(i.id) === String(insIdInput.value));
                if (initial) {
                    insNamaInput.value = initial.nama;
                    insKodeInput.value = initial.kode;
                    setInsStatus(true, initial);
                } else {
                    insIdInput.value = '';
                    setInsStatus(false, null);
                }
            }
        }

        if (form && submitBtn) {
            form.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Menyimpan...';
            });
        }
    });
</script>
@endpush
