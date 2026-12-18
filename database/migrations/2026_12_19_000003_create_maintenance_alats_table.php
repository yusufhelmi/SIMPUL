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
        if (! Schema::hasTable('maintenance_alats')) {
            Schema::create('maintenance_alats', function (Blueprint $table) {
                $table->id();
                $table->string('kode_maintenance', 30)->unique();
                $table->foreignId('peralatan_id')->constrained('peralatans')->restrictOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('peminjaman_internal_id')->nullable()->constrained('peminjaman_internals')->nullOnDelete();
                $table->integer('jumlah')->default(1);
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai')->nullable();
                $table->text('deskripsi_kerusakan');
                $table->unsignedBigInteger('biaya_perawatan')->default(0);
                $table->enum('status_kondisi', ['rusak', 'sedang_diperbaiki', 'selesai_diperbaiki'])->default('rusak')->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_alats');
    }
};
