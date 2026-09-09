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
        Schema::create('permintaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pemohon')->constrained('users');
            $table->foreignId('id_editor')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('jenis', ['konten_media_sosial', 'desain_non_konten']);
            $table->string('kategori');
            $table->string('judul');
            $table->string('platform')->nullable();
            $table->enum('tone', ['terang', 'gelap'])->nullable();
            $table->text('deskripsi');
            $table->date('tanggal_permintaan');
            $table->date('tanggal_dibutuhkan');
            $table->enum('prioritas', ['rendah', 'sedang', 'tinggi'])->default('sedang');
            $table->enum('status', [
                'diajukan',
                'diverifikasi',
                'dikerjakan',
                'menunggu_persetujuan',
                'selesai',
            ])->default('diajukan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permintaan');
    }
};
