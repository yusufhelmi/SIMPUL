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
        if (! Schema::hasTable('instrukturs')) {
            Schema::create('instrukturs', function (Blueprint $table) {
                $table->id();
                $table->string('id_instruktur', 50)->unique();
                $table->string('nama', 100);
                $table->boolean('aktif')->default(true);
                $table->string('catatan', 255)->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'id_instruktur')) {
                    $table->string('id_instruktur', 50)->nullable()->unique()->after('role');
                }

                if (! Schema::hasColumn('users', 'aktif')) {
                    $table->boolean('aktif')->default(true)->after('id_instruktur');
                }
            });
        }

        if (Schema::hasTable('peminjaman_internals')) {
            Schema::table('peminjaman_internals', function (Blueprint $table) {
                if (! Schema::hasColumn('peminjaman_internals', 'instruktur_id')) {
                    $table->foreignId('instruktur_id')
                        ->nullable()
                        ->after('user_id')
                        ->constrained('instrukturs')
                        ->nullOnDelete();
                }

                if (! Schema::hasColumn('peminjaman_internals', 'penanggung_jawab_nama')) {
                    $table->string('penanggung_jawab_nama', 100)->nullable()->after('instruktur_id');
                }

                if (! Schema::hasColumn('peminjaman_internals', 'penanggung_jawab_kode')) {
                    $table->string('penanggung_jawab_kode', 50)->nullable()->after('penanggung_jawab_nama');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('peminjaman_internals')) {
            Schema::table('peminjaman_internals', function (Blueprint $table) {
                if (Schema::hasColumn('peminjaman_internals', 'instruktur_id')) {
                    $table->dropConstrainedForeignId('instruktur_id');
                }

                $cols = [];
                foreach (['penanggung_jawab_nama', 'penanggung_jawab_kode'] as $col) {
                    if (Schema::hasColumn('peminjaman_internals', $col)) {
                        $cols[] = $col;
                    }
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = [];
                foreach (['id_instruktur', 'aktif'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $cols[] = $col;
                    }
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('instrukturs');
    }
};
