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
    Schema::create('aset_repositori', function (Blueprint $table) {
    $table->id();
    $table->foreignId('id_permintaan')->nullable()->constrained('permintaan')->nullOnDelete();
    $table->string('nama');
    $table->string('kategori');   // banner, cover, infografis, dll.
    $table->string('berkas');     // path/nama file aset
    $table->integer('tahun');
    $table->string('bulan');
    $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aset_repositori');
    }
};
