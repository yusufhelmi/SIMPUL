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
        if (Schema::hasTable('kategoris')) {
            Schema::table('kategoris', function (Blueprint $table) {
                if (! Schema::hasColumn('kategoris', 'peruntukan')) {
                    $table->enum('peruntukan', ['publik', 'internal'])->default('publik')->after('slug');
                }
            });
        }

        if (Schema::hasTable('peralatans')) {
            Schema::table('peralatans', function (Blueprint $table) {
                if (! Schema::hasColumn('peralatans', 'peruntukan')) {
                    $table->enum('peruntukan', ['publik', 'internal'])->default('publik')->after('kategori_id');
                }

                if (! Schema::hasColumn('peralatans', 'satuan')) {
                    $table->string('satuan', 30)->default('unit')->after('stok_tersedia');
                }

                $table->decimal('tarif_harian', 12, 2)->nullable()->default(null)->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('peralatans')) {
            Schema::table('peralatans', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('peralatans', 'peruntukan')) {
                    $cols[] = 'peruntukan';
                }
                if (Schema::hasColumn('peralatans', 'satuan')) {
                    $cols[] = 'satuan';
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('kategoris')) {
            Schema::table('kategoris', function (Blueprint $table) {
                if (Schema::hasColumn('kategoris', 'peruntukan')) {
                    $table->dropColumn('peruntukan');
                }
            });
        }
    }
};
