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
        if (Schema::hasTable('peralatans')) {
            Schema::table('peralatans', function (Blueprint $table) {
                if (! Schema::hasColumn('peralatans', 'gambar_url')) {
                    $table->text('gambar_url')->nullable()->after('gambar');
                }
                if (! Schema::hasColumn('peralatans', 'gambar_public_id')) {
                    $table->string('gambar_public_id', 255)->nullable()->after('gambar_url');
                }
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
                $columns = [];
                if (Schema::hasColumn('peralatans', 'gambar_public_id')) {
                    $columns[] = 'gambar_public_id';
                }
                if (Schema::hasColumn('peralatans', 'gambar_url')) {
                    $columns[] = 'gambar_url';
                }
                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
