<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Melengkapi tabel hasil_desain yang sebelumnya hanya berisi id dan
     * timestamps, padahal model HasilDesain sudah mengacu ke kolom-kolom ini.
     */
    public function up(): void
    {
        // Pada database baru, kolom-kolom ini sudah dibuat oleh migration
        // create_hasil_desain_table, jadi migration ini cukup dilewati.
        if (Schema::hasColumn('hasil_desain', 'berkas')) {
            return;
        }

        Schema::table('hasil_desain', function (Blueprint $table) {
            $table->foreignId('id_permintaan')->constrained('permintaan')->cascadeOnDelete();
            $table->string('berkas');
            $table->unsignedInteger('versi')->default(1);
            $table->dateTime('tanggal_unggah');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hasil_desain', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_permintaan');
            $table->dropColumn(['berkas', 'versi', 'tanggal_unggah']);
        });
    }
};
