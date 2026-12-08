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
        Schema::create('detail_penyewaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penyewaan_id')->constrained('penyewaans')->onDelete('cascade');
            $table->foreignId('peralatan_id')->constrained('peralatans')->onDelete('restrict');
            $table->integer('jumlah');
            $table->decimal('tarif_harian_satuan', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->enum('kondisi_kembali', [
                'baik',
                'perlu_perawatan',
                'rusak',
                'hilang',
            ])->nullable();
            $table->text('catatan_kembali')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_penyewaans');
    }
};
