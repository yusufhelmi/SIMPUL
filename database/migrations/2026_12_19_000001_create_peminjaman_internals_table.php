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
        if (! Schema::hasTable('peminjaman_internals')) {
            Schema::create('peminjaman_internals', function (Blueprint $table) {
                $table->id();
                $table->string('kode_peminjaman', 30)->unique();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->string('nama_kegiatan', 150);
                $table->date('tanggal_pinjam');
                $table->date('tanggal_kembali_rencana')->nullable();
                $table->date('tanggal_kembali')->nullable();
                $table->enum('status', ['dipinjam', 'dikembalikan'])->default('dipinjam')->index();
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('peminjaman_internals');
    }
};
