<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('detail_peminjamans', 'tanggal_kembali')) {
            Schema::table('detail_peminjamans', function (Blueprint $table) {
                $table->date('tanggal_kembali')->nullable()->after('jumlah_dikembalikan');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('detail_peminjamans', 'tanggal_kembali')) {
            Schema::table('detail_peminjamans', function (Blueprint $table) {
                $table->dropColumn('tanggal_kembali');
            });
        }
    }
};
