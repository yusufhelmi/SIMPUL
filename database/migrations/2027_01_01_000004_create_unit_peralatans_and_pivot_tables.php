<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('peralatans') && ! Schema::hasColumn('peralatans', 'prefix_kode')) {
            Schema::table('peralatans', function (Blueprint $table) {
                $table->string('prefix_kode', 20)->nullable()->after('kode_alat');
            });
        }

        if (! Schema::hasTable('unit_peralatans')) {
            Schema::create('unit_peralatans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('peralatan_id')->constrained('peralatans')->restrictOnDelete();
                $table->string('kode_unit', 40)->unique();
                $table->string('status', 30)->default('tersedia')->index();
                $table->string('kondisi', 30)->default('baik');
                $table->string('catatan', 255)->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('detail_penyewaan_units')) {
            Schema::create('detail_penyewaan_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('detail_penyewaan_id')->constrained('detail_penyewaans')->cascadeOnDelete();
                $table->foreignId('unit_peralatan_id')->constrained('unit_peralatans')->restrictOnDelete();
                $table->string('status_kembali', 30)->default('belum');
                $table->string('kondisi_kembali', 30)->nullable();
                $table->text('catatan_kembali')->nullable();
                $table->timestamps();

                $table->unique(['detail_penyewaan_id', 'unit_peralatan_id'], 'dpy_unit_unique');
            });
        }

        if (! Schema::hasTable('detail_peminjaman_units')) {
            Schema::create('detail_peminjaman_units', function (Blueprint $table) {
                $table->id();
                $table->foreignId('detail_peminjaman_id')->constrained('detail_peminjamans')->cascadeOnDelete();
                $table->foreignId('unit_peralatan_id')->constrained('unit_peralatans')->restrictOnDelete();
                $table->string('status_kembali', 30)->default('belum');
                $table->date('tanggal_kembali')->nullable();
                $table->string('kondisi_kembali', 30)->nullable();
                $table->text('catatan_kembali')->nullable();
                $table->timestamps();

                $table->unique(['detail_peminjaman_id', 'unit_peralatan_id'], 'dpj_unit_unique');
            });
        }

        if (Schema::hasTable('maintenance_alats') && ! Schema::hasColumn('maintenance_alats', 'unit_peralatan_id')) {
            Schema::table('maintenance_alats', function (Blueprint $table) {
                $table->foreignId('unit_peralatan_id')
                    ->nullable()
                    ->after('peralatan_id')
                    ->constrained('unit_peralatans')
                    ->nullOnDelete();
            });
        }

        // Backfill unit fisik untuk seluruh peralatan aktif yang belum memiliki unit
        $this->backfillExistingUnits();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('maintenance_alats') && Schema::hasColumn('maintenance_alats', 'unit_peralatan_id')) {
            Schema::table('maintenance_alats', function (Blueprint $table) {
                $table->dropConstrainedForeignId('unit_peralatan_id');
            });
        }

        Schema::dropIfExists('detail_peminjaman_units');
        Schema::dropIfExists('detail_penyewaan_units');
        Schema::dropIfExists('unit_peralatans');

        if (Schema::hasTable('peralatans') && Schema::hasColumn('peralatans', 'prefix_kode')) {
            Schema::table('peralatans', function (Blueprint $table) {
                $table->dropColumn('prefix_kode');
            });
        }
    }

    /**
     * Buat unit fisik awal secara aman & idempotent berdasarkan stok & transaksi aktif asli.
     */
    private function backfillExistingUnits(): void
    {
        if (! Schema::hasTable('peralatans') || ! Schema::hasTable('unit_peralatans')) {
            return;
        }

        $usedPrefixes = DB::table('peralatans')
            ->whereNotNull('prefix_kode')
            ->pluck('prefix_kode')
            ->map(fn ($p) => strtoupper((string) $p))
            ->all();

        $peralatans = DB::table('peralatans')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        $now = now();

        foreach ($peralatans as $alat) {
            $hasUnits = DB::table('unit_peralatans')
                ->where('peralatan_id', $alat->id)
                ->exists();

            if ($hasUnits) {
                continue;
            }

            $prefix = $alat->prefix_kode
                ? strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $alat->prefix_kode))
                : $this->deriveUniquePrefix((string) $alat->nama_alat, (string) $alat->kode_alat, $usedPrefixes);

            if ($prefix === '') {
                $prefix = 'ALT'.$alat->id;
            }

            if (! in_array($prefix, $usedPrefixes, true)) {
                $usedPrefixes[] = $prefix;
            }

            DB::table('peralatans')
                ->where('id', $alat->id)
                ->update(['prefix_kode' => $prefix]);

            $stokTersedia = max(0, (int) $alat->stok_tersedia);
            $stokTotal = max($stokTersedia, (int) $alat->stok_total);

            if ($stokTotal <= 0) {
                continue;
            }

            $sisaAlokasi = $stokTotal - $stokTersedia;

            // Hitung unit aktif dari penyewaan, peminjaman internal, dan maintenance
            $qtyDisewa = (int) DB::table('detail_penyewaans')
                ->join('penyewaans', 'penyewaans.id', '=', 'detail_penyewaans.penyewaan_id')
                ->where('detail_penyewaans.peralatan_id', $alat->id)
                ->whereIn('penyewaans.status', ['disetujui', 'berjalan'])
                ->sum('detail_penyewaans.jumlah');

            $qtyDipinjam = (int) DB::table('detail_peminjamans')
                ->join('peminjaman_internals', 'peminjaman_internals.id', '=', 'detail_peminjamans.peminjaman_internal_id')
                ->where('detail_peminjamans.peralatan_id', $alat->id)
                ->where('peminjaman_internals.status', 'dipinjam')
                ->whereColumn('detail_peminjamans.jumlah_dikembalikan', '<', 'detail_peminjamans.jumlah')
                ->selectRaw('COALESCE(SUM(detail_peminjamans.jumlah - detail_peminjamans.jumlah_dikembalikan), 0) as total_sisa')
                ->value('total_sisa');

            $qtyMaintenance = (int) DB::table('maintenance_alats')
                ->where('peralatan_id', $alat->id)
                ->where('status_kondisi', 'sedang_diperbaiki')
                ->sum('jumlah');

            $qtyRusak = (int) DB::table('maintenance_alats')
                ->where('peralatan_id', $alat->id)
                ->where('status_kondisi', 'rusak')
                ->sum('jumlah');

            $statusQueue = [];

            for ($i = 0; $i < $stokTersedia; $i++) {
                $statusQueue[] = ['status' => 'tersedia', 'kondisi' => $alat->kondisi === 'rusak' ? 'baik' : ($alat->kondisi ?: 'baik')];
            }

            $allocDisewa = min($qtyDisewa, $sisaAlokasi);
            for ($i = 0; $i < $allocDisewa; $i++) {
                $statusQueue[] = ['status' => 'disewa', 'kondisi' => 'baik'];
            }
            $sisaAlokasi -= $allocDisewa;

            $allocDipinjam = min($qtyDipinjam, $sisaAlokasi);
            for ($i = 0; $i < $allocDipinjam; $i++) {
                $statusQueue[] = ['status' => 'dipinjam', 'kondisi' => 'baik'];
            }
            $sisaAlokasi -= $allocDipinjam;

            $allocMaintenance = min($qtyMaintenance, $sisaAlokasi);
            for ($i = 0; $i < $allocMaintenance; $i++) {
                $statusQueue[] = ['status' => 'maintenance', 'kondisi' => 'perlu_perawatan'];
            }
            $sisaAlokasi -= $allocMaintenance;

            $allocRusak = min($qtyRusak, $sisaAlokasi);
            for ($i = 0; $i < $allocRusak; $i++) {
                $statusQueue[] = ['status' => 'rusak', 'kondisi' => 'rusak'];
            }
            $sisaAlokasi -= $allocRusak;

            // Sisa yang tidak terpetakan ke transaksi aktif dianggap rusak/maintenance jika kondisi induk rusak, else tersedia
            for ($i = 0; $i < $sisaAlokasi; $i++) {
                $statusQueue[] = $alat->kondisi === 'rusak'
                    ? ['status' => 'rusak', 'kondisi' => 'rusak']
                    : ['status' => 'maintenance', 'kondisi' => 'perlu_perawatan'];
            }

            $rows = [];
            foreach ($statusQueue as $idx => $entry) {
                $nomor = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                $kodeUnit = $prefix.'-'.$nomor;

                // Jaga keunikan kode_unit bila ada tabrakan
                $seq = $idx + 1;
                while (DB::table('unit_peralatans')->where('kode_unit', $kodeUnit)->exists()) {
                    $seq++;
                    $kodeUnit = $prefix.'-'.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
                }

                $rows[] = [
                    'peralatan_id' => $alat->id,
                    'kode_unit' => $kodeUnit,
                    'status' => $entry['status'],
                    'kondisi' => $entry['kondisi'],
                    'catatan' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (! empty($rows)) {
                DB::table('unit_peralatans')->insert($rows);
            }
        }
    }

    /**
     * Buat prefix 3 huruf kapital unik dari nama alat (atau fallback kode alat).
     *
     * @param  list<string>  $usedPrefixes
     */
    private function deriveUniquePrefix(string $namaAlat, string $kodeAlat, array &$usedPrefixes): string
    {
        $cleanName = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $namaAlat));
        $consonants = (string) preg_replace('/[AEIOU]/', '', $cleanName);

        $base = strlen($consonants) >= 3
            ? substr($consonants, 0, 3)
            : substr($cleanName ?: strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $kodeAlat)), 0, 3);

        if (strlen($base) < 2) {
            $base = 'ALT';
        }

        $candidate = $base;
        $counter = 2;

        while (in_array($candidate, $usedPrefixes, true)) {
            $candidate = substr($base, 0, 2).$counter;
            $counter++;
        }

        $usedPrefixes[] = $candidate;

        return $candidate;
    }
};
