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
        if (Schema::hasTable('penyewaans')) {
            Schema::table('penyewaans', function (Blueprint $table) {
                if (! Schema::hasColumn('penyewaans', 'denda_keterlambatan')) {
                    $table->decimal('denda_keterlambatan', 12, 2)->default(0)->after('denda');
                }

                if (! Schema::hasColumn('penyewaans', 'denda_kerusakan')) {
                    $table->decimal('denda_kerusakan', 12, 2)->default(0)->after('denda_keterlambatan');
                }

                if (! Schema::hasColumn('penyewaans', 'catatan_denda')) {
                    $table->text('catatan_denda')->nullable()->after('denda_kerusakan');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('penyewaans')) {
            Schema::table('penyewaans', function (Blueprint $table) {
                $cols = [];
                foreach (['denda_keterlambatan', 'denda_kerusakan', 'catatan_denda'] as $col) {
                    if (Schema::hasColumn('penyewaans', $col)) {
                        $cols[] = $col;
                    }
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
