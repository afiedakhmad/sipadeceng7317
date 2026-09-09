<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AsetRepositori extends Model
{
    protected $table = 'aset_repositori';

    protected $fillable = [
        'id_permintaan', 'nama', 'kategori', 'berkas', 'tahun', 'bulan',
    ];

    /**
     * Nama bulan berbahasa Indonesia, dipakai saat mencatat periode aset.
     *
     * @var array<int, string>
     */
    public const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Periode siap tampil dalam format pendek, mis. "Agu 2026".
     *
     * Kolom `bulan` menyimpan nama bulan lengkap ("Agustus"), jadi di sini
     * cukup dipotong 3 huruf pertama.
     */
    public function periode(): string
    {
        return mb_substr((string) $this->bulan, 0, 3).' '.$this->tahun;
    }

    /**
     * URL publik berkas aset (lewat symlink public/storage).
     */
    public function urlBerkas(): string
    {
        return Storage::disk('public')->url($this->berkas);
    }

    public function permintaan()
    {
        return $this->belongsTo(Permintaan::class, 'id_permintaan');
    }
}
