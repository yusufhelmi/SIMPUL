<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exports\RekapitulasiExport;
use App\Http\Controllers\Controller;
use App\Models\PeminjamanInternal;
use App\Models\Penyewaan;
use App\Models\Peralatan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RekapitulasiController extends Controller
{
    /**
     * Daftar status penyewaan publik yang sah dihitung sebagai pemasukan bersih.
     * Status selain ini (menunggu_verifikasi, ditolak, dibatalkan) dihitung Rp 0.
     *
     * @var list<string>
     */
    public const STATUS_PEMASUKAN_SAH = ['disetujui', 'berjalan', 'selesai'];

    /**
     * Daftar label jenis laporan yang didukung.
     *
     * @var array<string, string>
     */
    private const JENIS_LAPORAN_LABELS = [
        'inventaris' => 'Inventaris / Stok Akhir',
        'penyewaan' => 'Penyewaan Publik',
        'peminjaman' => 'Peminjaman Internal',
    ];

    /**
     * Menampilkan halaman Laporan Rekapitulasi dengan filter jenis laporan & periode tanggal.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $filter = $this->parseAndValidateFilter($request);

        if ($filter['error'] !== null) {
            return redirect()
                ->route('super_admin.rekapitulasi.index', [
                    'jenis_laporan' => $filter['jenis_laporan'],
                ])
                ->with('error', $filter['error']);
        }

        $reportData = $this->buildReportData(
            $filter['jenis_laporan'],
            $filter['tanggal_mulai'],
            $filter['tanggal_akhir'],
            $filter['peruntukan'],
        );

        return view('super_admin.rekapitulasi.index', [
            'jenisLaporan' => $filter['jenis_laporan'],
            'jenisLabel' => self::JENIS_LAPORAN_LABELS[$filter['jenis_laporan']],
            'jenisOptions' => self::JENIS_LAPORAN_LABELS,
            'peruntukan' => $filter['peruntukan'],
            'tanggalMulai' => $filter['tanggal_mulai'],
            'tanggalAkhir' => $filter['tanggal_akhir'],
            'rows' => $reportData['rows'],
            'summary' => $reportData['summary'],
        ]);
    }

    /**
     * Ekspor laporan rekapitulasi ke PDF (A4 landscape via DomPDF).
     */
    public function exportPdf(Request $request): Response|RedirectResponse
    {
        $filter = $this->parseAndValidateFilter($request);

        if ($filter['error'] !== null) {
            return redirect()
                ->route('super_admin.rekapitulasi.index', [
                    'jenis_laporan' => $filter['jenis_laporan'],
                ])
                ->with('error', $filter['error']);
        }

        $reportData = $this->buildReportData(
            $filter['jenis_laporan'],
            $filter['tanggal_mulai'],
            $filter['tanggal_akhir'],
            $filter['peruntukan'],
        );

        if ($reportData['rows']->isEmpty()) {
            return redirect()
                ->route('super_admin.rekapitulasi.index', $this->filterQueryParams($filter))
                ->with('error', 'Tidak ada data untuk dicetak');
        }

        $filename = 'laporan-simpul-'.$filter['jenis_laporan'].'-'.now()->format('Ymd').'.pdf';

        $pdf = Pdf::loadView('super_admin.rekapitulasi.pdf', [
            'jenisLaporan' => $filter['jenis_laporan'],
            'jenisLabel' => self::JENIS_LAPORAN_LABELS[$filter['jenis_laporan']],
            'peruntukan' => $filter['peruntukan'],
            'tanggalMulai' => $filter['tanggal_mulai'],
            'tanggalAkhir' => $filter['tanggal_akhir'],
            'rows' => $reportData['rows'],
            'summary' => $reportData['summary'],
            'printedAt' => now()->format('d/m/Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->setOptions([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
            ]);

        return $pdf->download($filename);
    }

    /**
     * Ekspor laporan rekapitulasi ke Excel (.xlsx via Laravel Excel).
     */
    public function exportExcel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $filter = $this->parseAndValidateFilter($request);

        if ($filter['error'] !== null) {
            return redirect()
                ->route('super_admin.rekapitulasi.index', [
                    'jenis_laporan' => $filter['jenis_laporan'],
                ])
                ->with('error', $filter['error']);
        }

        $reportData = $this->buildReportData(
            $filter['jenis_laporan'],
            $filter['tanggal_mulai'],
            $filter['tanggal_akhir'],
            $filter['peruntukan'],
        );

        if ($reportData['rows']->isEmpty()) {
            return redirect()
                ->route('super_admin.rekapitulasi.index', $this->filterQueryParams($filter))
                ->with('error', 'Tidak ada data untuk dicetak');
        }

        $filename = 'laporan-simpul-'.$filter['jenis_laporan'].'-'.now()->format('Ymd').'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new RekapitulasiExport(
                $filter['jenis_laporan'],
                $reportData['rows'],
                $reportData['summary'],
            ),
            $filename
        );
    }

    /**
     * Validasi terpusat parameter filter laporan untuk index, PDF, dan Excel.
     *
     * @return array{jenis_laporan: string, peruntukan: string, tanggal_mulai: ?string, tanggal_akhir: ?string, error: ?string}
     */
    private function parseAndValidateFilter(Request $request): array
    {
        $jenisLaporan = (string) $request->query('jenis_laporan', 'penyewaan');
        if (! array_key_exists($jenisLaporan, self::JENIS_LAPORAN_LABELS)) {
            $jenisLaporan = 'penyewaan';
        }

        $peruntukan = (string) $request->query('peruntukan', 'semua');
        if (! in_array($peruntukan, ['semua', 'publik', 'internal'], true)) {
            $peruntukan = 'semua';
        }

        $tanggalMulai = $request->query('tanggal_mulai');
        $tanggalAkhir = $request->query('tanggal_akhir');
        $tanggalMulai = ($tanggalMulai !== null && $tanggalMulai !== '') ? trim((string) $tanggalMulai) : null;
        $tanggalAkhir = ($tanggalAkhir !== null && $tanggalAkhir !== '') ? trim((string) $tanggalAkhir) : null;

        $validator = Validator::make([
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
        ], [
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if ($validator->fails()) {
            return [
                'jenis_laporan' => $jenisLaporan,
                'peruntukan' => $peruntukan,
                'tanggal_mulai' => null,
                'tanggal_akhir' => null,
                'error' => 'Rentang tanggal tidak valid',
            ];
        }

        if ($tanggalMulai !== null && $tanggalAkhir !== null) {
            $mulai = Carbon::createFromFormat('Y-m-d', $tanggalMulai)->startOfDay();
            $akhir = Carbon::createFromFormat('Y-m-d', $tanggalAkhir)->startOfDay();

            if ($akhir->lt($mulai)) {
                return [
                    'jenis_laporan' => $jenisLaporan,
                    'peruntukan' => $peruntukan,
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_akhir' => $tanggalAkhir,
                    'error' => 'Rentang tanggal tidak valid',
                ];
            }
        }

        return [
            'jenis_laporan' => $jenisLaporan,
            'peruntukan' => $peruntukan,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
            'error' => null,
        ];
    }

    /**
     * Ambil parameter query filter untuk redirect kembali ke halaman index.
     *
     * @param  array{jenis_laporan: string, peruntukan: string, tanggal_mulai: ?string, tanggal_akhir: ?string, error: ?string}  $filter
     * @return array<string, string>
     */
    private function filterQueryParams(array $filter): array
    {
        return array_filter([
            'jenis_laporan' => $filter['jenis_laporan'],
            'peruntukan' => $filter['jenis_laporan'] === 'inventaris' && $filter['peruntukan'] !== 'semua'
                ? $filter['peruntukan']
                : null,
            'tanggal_mulai' => $filter['tanggal_mulai'],
            'tanggal_akhir' => $filter['tanggal_akhir'],
        ], fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Query terpusat yang dipakai bersama oleh tampilan web, PDF, dan Excel.
     *
     * @return array{rows: Collection<int, mixed>, summary: array<string, mixed>}
     */
    private function buildReportData(
        string $jenisLaporan,
        ?string $tanggalMulai,
        ?string $tanggalAkhir,
        string $peruntukan = 'semua'
    ): array {
        if ($jenisLaporan === 'inventaris') {
            $rows = Peralatan::with('kategori')
                ->withCount([
                    'units as units_total_count',
                    'units as units_tersedia_count' => fn ($q) => $q->where('status', 'tersedia'),
                    'units as units_disewa_count' => fn ($q) => $q->where('status', 'disewa'),
                    'units as units_dipinjam_count' => fn ($q) => $q->where('status', 'dipinjam'),
                    'units as units_maintenance_count' => fn ($q) => $q->where('status', 'maintenance'),
                    'units as units_rusak_count' => fn ($q) => $q->where('status', 'rusak'),
                    'units as units_hilang_count' => fn ($q) => $q->where('status', 'hilang'),
                ])
                ->when(in_array($peruntukan, ['publik', 'internal'], true), fn ($query) => $query->where('peruntukan', $peruntukan))
                ->when($tanggalMulai !== null, fn ($query) => $query->where(
                    'created_at',
                    '>=',
                    Carbon::createFromFormat('Y-m-d', $tanggalMulai)->startOfDay()
                ))
                ->when($tanggalAkhir !== null, fn ($query) => $query->where(
                    'created_at',
                    '<=',
                    Carbon::createFromFormat('Y-m-d', $tanggalAkhir)->endOfDay()
                ))
                ->orderBy('nama_alat')
                ->get();

            $totalStok = 0;
            $totalTersedia = 0;
            $totalDisewa = 0;
            $totalDipinjam = 0;
            $totalMaintenance = 0;
            $totalRusak = 0;
            $totalHilang = 0;

            foreach ($rows as $alat) {
                if ((int) $alat->units_total_count > 0) {
                    $totalStok += (int) $alat->units_total_count;
                    $totalTersedia += (int) $alat->units_tersedia_count;
                    $totalDisewa += (int) $alat->units_disewa_count;
                    $totalDipinjam += (int) $alat->units_dipinjam_count;
                    $totalMaintenance += (int) $alat->units_maintenance_count;
                    $totalRusak += (int) $alat->units_rusak_count;
                    $totalHilang += (int) $alat->units_hilang_count;
                } else {
                    $totalStok += (int) $alat->stok_total;
                    $totalTersedia += (int) $alat->stok_tersedia;
                }
            }

            return [
                'rows' => $rows,
                'summary' => [
                    'total_jenis' => $rows->count(),
                    'total_stok' => $totalStok,
                    'total_tersedia' => $totalTersedia,
                    'total_terpakai' => max(0, $totalStok - $totalTersedia),
                    'total_disewa' => $totalDisewa,
                    'total_dipinjam' => $totalDipinjam,
                    'total_maintenance' => $totalMaintenance,
                    'total_rusak' => $totalRusak,
                    'total_hilang' => $totalHilang,
                ],
            ];
        }

        if ($jenisLaporan === 'peminjaman') {
            $rows = PeminjamanInternal::with([
                'user',
                'detailPeminjamans.peralatan',
                'detailPeminjamans.detailUnits.unitPeralatan',
            ])
                ->when($tanggalMulai !== null, fn ($query) => $query->whereDate('tanggal_pinjam', '>=', $tanggalMulai))
                ->when($tanggalAkhir !== null, fn ($query) => $query->whereDate('tanggal_pinjam', '<=', $tanggalAkhir))
                ->orderByDesc('tanggal_pinjam')
                ->orderByDesc('id')
                ->get();

            $totalUnit = (int) $rows->sum(fn ($item) => $item->detailPeminjamans->sum('jumlah'));

            return [
                'rows' => $rows,
                'summary' => [
                    'total_transaksi' => $rows->count(),
                    'total_unit' => $totalUnit,
                    'sedang_dipinjam' => $rows->where('status', 'dipinjam')->count(),
                    'dikembalikan' => $rows->where('status', 'dikembalikan')->count(),
                ],
            ];
        }

        // Default: penyewaan publik (hindari memuat blob kwitansi_data)
        $rows = Penyewaan::select([
                'id',
                'kode_transaksi',
                'user_id',
                'tanggal_mulai',
                'tanggal_selesai',
                'durasi_hari',
                'skema_pembayaran',
                'status_pembayaran',
                'nominal_dp',
                'jumlah_dibayar',
                'total_biaya',
                'denda',
                'denda_keterlambatan',
                'denda_kerusakan',
                'catatan_denda',
                'status',
            ])
            ->with([
                'user',
                'detailPenyewaans.peralatan',
                'detailPenyewaans.detailUnits.unitPeralatan',
            ])
            ->when($tanggalMulai !== null, fn ($query) => $query->whereDate('tanggal_mulai', '>=', $tanggalMulai))
            ->when($tanggalAkhir !== null, fn ($query) => $query->whereDate('tanggal_mulai', '<=', $tanggalAkhir))
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        $statusCounts = $rows->countBy('status')->all();
        $totalNilai = 0.0;
        $totalDiterima = 0.0;
        $totalSisaBelumLunas = 0.0;
        $totalDenda = 0.0;

        foreach ($rows as $row) {
            if (! in_array((string) $row->status, self::STATUS_PEMASUKAN_SAH, true)) {
                continue;
            }

            $biaya = (float) ($row->total_biaya ?? 0);
            $dendaRow = (float) ($row->denda ?? 0);

            if ($row->status === 'selesai' || $row->status_pembayaran === 'lunas') {
                $diterima = $biaya;
                $sisa = 0.0;
            } elseif ($row->status_pembayaran === 'dp') {
                $diterima = min($biaya, (float) ($row->jumlah_dibayar ?? 0));
                $sisa = max(0.0, $biaya - $diterima);
            } else {
                $diterima = 0.0;
                $sisa = $biaya;
            }

            $totalNilai += $biaya;
            $totalDiterima += $diterima;
            $totalSisaBelumLunas += $sisa;
            $totalDenda += $dendaRow;
        }

        return [
            'rows' => $rows,
            'summary' => [
                'total_transaksi' => $rows->count(),
                'total_nilai' => $totalNilai,
                'total_diterima' => $totalDiterima,
                'total_sisa' => $totalSisaBelumLunas,
                'total_denda' => $totalDenda,
                'total_keseluruhan' => $totalDiterima + $totalDenda,
                'status_counts' => $statusCounts,
                'status_pemasukan_sah' => self::STATUS_PEMASUKAN_SAH,
            ],
        ];
    }
}
