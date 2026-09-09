<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HasilDesain extends Model
{
    protected $table = 'hasil_desain';

    protected $fillable = ['id_permintaan', 'berkas', 'versi', 'tanggal_unggah'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_unggah' => 'datetime',
        ];
    }

    /**
     * URL publik berkas hasil desain (lewat symlink public/storage).
     */
    public function urlBerkas(): string
    {
        return Storage::disk('public')->url($this->berkas);
    }

    // Hasil desain ini MILIK satu permintaan
    public function permintaan()
    {
        return $this->belongsTo(Permintaan::class, 'id_permintaan');
    }
}
