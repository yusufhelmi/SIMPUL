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
        if (! Schema::hasTable('penyewaans')) {
            return;
        }

        Schema::table('penyewaans', function (Blueprint $table) {
            if (! Schema::hasColumn('penyewaans', 'jenis_jaminan')) {
                $table->string('jenis_jaminan', 50)->nullable()->after('catatan_penyewa');
            }
            if (! Schema::hasColumn('penyewaans', 'jaminan_lainnya')) {
                $table->string('jaminan_lainnya', 100)->nullable()->after('jenis_jaminan');
            }
            if (! Schema::hasColumn('penyewaans', 'status_jaminan')) {
                $table->string('status_jaminan', 30)->nullable()->after('jaminan_lainnya');
            }

            if (! Schema::hasColumn('penyewaans', 'skema_pembayaran')) {
                $table->string('skema_pembayaran', 20)->default('lunas')->after('status_jaminan');
            }
            if (! Schema::hasColumn('penyewaans', 'status_pembayaran')) {
                $table->string('status_pembayaran', 20)->default('belum_bayar')->after('skema_pembayaran');
            }
            if (! Schema::hasColumn('penyewaans', 'nominal_dp')) {
                $table->decimal('nominal_dp', 12, 2)->default(0)->after('status_pembayaran');
            }
            if (! Schema::hasColumn('penyewaans', 'jumlah_dibayar')) {
                $table->decimal('jumlah_dibayar', 12, 2)->default(0)->after('nominal_dp');
            }
            if (! Schema::hasColumn('penyewaans', 'tanggal_dp')) {
                $table->timestamp('tanggal_dp')->nullable()->after('jumlah_dibayar');
            }
            if (! Schema::hasColumn('penyewaans', 'tanggal_lunas')) {
                $table->timestamp('tanggal_lunas')->nullable()->after('tanggal_dp');
            }

            if (! Schema::hasColumn('penyewaans', 'kwitansi_nama')) {
                $table->string('kwitansi_nama', 255)->nullable()->after('tanggal_kembali_aktual');
            }
            if (! Schema::hasColumn('penyewaans', 'kwitansi_mime')) {
                $table->string('kwitansi_mime', 100)->nullable()->after('kwitansi_nama');
            }
            if (! Schema::hasColumn('penyewaans', 'kwitansi_size')) {
                $table->unsignedInteger('kwitansi_size')->nullable()->after('kwitansi_mime');
            }
            if (! Schema::hasColumn('penyewaans', 'kwitansi_data')) {
                // LONGTEXT base64 mengikuti pola gambar_data yang sudah terbukti aman di Wasmer
                $table->longText('kwitansi_data')->nullable()->after('kwitansi_size');
            }
            if (! Schema::hasColumn('penyewaans', 'kwitansi_uploaded_at')) {
                $table->timestamp('kwitansi_uploaded_at')->nullable()->after('kwitansi_data');
            }
            if (! Schema::hasColumn('penyewaans', 'kwitansi_uploaded_by')) {
                $table->foreignId('kwitansi_uploaded_by')
                    ->nullable()
                    ->after('kwitansi_uploaded_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        // Backfill transaksi lama yang sudah disetujui/berjalan/selesai agar tetap terhitung Lunas di laporan
        DB::table('penyewaans')
            ->whereIn('status', ['selesai', 'disetujui', 'berjalan'])
            ->where('status_pembayaran', 'belum_bayar')
            ->update([
                'skema_pembayaran' => 'lunas',
                'status_pembayaran' => 'lunas',
                'nominal_dp' => DB::raw('total_biaya'),
                'jumlah_dibayar' => DB::raw('total_biaya'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('penyewaans')) {
            return;
        }

        Schema::table('penyewaans', function (Blueprint $table) {
            if (Schema::hasColumn('penyewaans', 'kwitansi_uploaded_by')) {
                $table->dropConstrainedForeignId('kwitansi_uploaded_by');
            }

            $cols = [];
            foreach ([
                'jenis_jaminan',
                'jaminan_lainnya',
                'status_jaminan',
                'skema_pembayaran',
                'status_pembayaran',
                'nominal_dp',
                'jumlah_dibayar',
                'tanggal_dp',
                'tanggal_lunas',
                'kwitansi_nama',
                'kwitansi_mime',
                'kwitansi_size',
                'kwitansi_data',
                'kwitansi_uploaded_at',
            ] as $col) {
                if (Schema::hasColumn('penyewaans', $col)) {
                    $cols[] = $col;
                }
            }

            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
