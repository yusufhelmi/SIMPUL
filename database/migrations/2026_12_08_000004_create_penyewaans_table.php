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
        Schema::create('penyewaans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->integer('durasi_hari');
            $table->string('tujuan_kegiatan', 255);
            $table->text('catatan_penyewa')->nullable();
            $table->decimal('total_biaya', 12, 2)->default(0);
            $table->decimal('denda', 12, 2)->default(0);
            $table->enum('status', [
                'menunggu_verifikasi',
                'disetujui',
                'ditolak',
                'berjalan',
                'selesai',
                'dibatalkan',
            ])->default('menunggu_verifikasi')->index();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->date('tanggal_kembali_aktual')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penyewaans');
    }
};
