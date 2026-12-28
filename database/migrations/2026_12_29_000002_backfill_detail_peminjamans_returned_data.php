<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('detail_peminjamans') || ! Schema::hasTable('peminjaman_internals')) {
            return;
        }

        $returnedLoans = DB::table('peminjaman_internals')
            ->where('status', 'dikembalikan')
            ->select('id', 'tanggal_kembali')
            ->get();

        foreach ($returnedLoans as $loan) {
            DB::table('detail_peminjamans')
                ->where('peminjaman_internal_id', $loan->id)
                ->whereColumn('jumlah_dikembalikan', '<', 'jumlah')
                ->update([
                    'jumlah_dikembalikan' => DB::raw('jumlah'),
                ]);

            if (Schema::hasColumn('detail_peminjamans', 'tanggal_kembali') && $loan->tanggal_kembali !== null) {
                DB::table('detail_peminjamans')
                    ->where('peminjaman_internal_id', $loan->id)
                    ->whereNull('tanggal_kembali')
                    ->update([
                        'tanggal_kembali' => $loan->tanggal_kembali,
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Backfill data tidak dibalik agar riwayat pengembalian lama tetap utuh.
    }
};
