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
        if (! Schema::hasTable('detail_peminjamans')) {
            Schema::create('detail_peminjamans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('peminjaman_internal_id')->constrained('peminjaman_internals')->cascadeOnDelete();
                $table->foreignId('peralatan_id')->constrained('peralatans')->restrictOnDelete();
                $table->integer('jumlah');
                $table->integer('jumlah_dikembalikan')->default(0);
                $table->enum('kondisi_kembali', ['baik', 'rusak'])->nullable();
                $table->text('catatan_kondisi')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_peminjamans');
    }
};
