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
        Schema::create('kalender_konten', function (Blueprint $table) {
        $table->id();
        $table->foreignId('id_permintaan')->constrained('permintaan')->cascadeOnDelete();
        $table->date('tanggal_tayang');
        $table->text('caption')->nullable();
        $table->string('pic_caption')->nullable();  // penanggung jawab caption
        $table->enum('status_tayang', ['terjadwal', 'tayang'])->default('terjadwal');
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kalender_konten');
    }
};
