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
        Schema::table('peralatans', function (Blueprint $table) {
            if (! Schema::hasColumn('peralatans', 'gambar_data')) {
                $table->longText('gambar_data')->nullable()->after('gambar');
            }

            if (! Schema::hasColumn('peralatans', 'gambar_mime')) {
                $table->string('gambar_mime', 50)->nullable()->after('gambar_data');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('peralatans', function (Blueprint $table) {
            $columnsToDrop = [];

            if (Schema::hasColumn('peralatans', 'gambar_data')) {
                $columnsToDrop[] = 'gambar_data';
            }

            if (Schema::hasColumn('peralatans', 'gambar_mime')) {
                $columnsToDrop[] = 'gambar_mime';
            }

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
