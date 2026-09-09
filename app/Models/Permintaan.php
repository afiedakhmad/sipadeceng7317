<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Permintaan extends Model
{
    // Nama tabel (karena Laravel menebak 'permintaans', kita luruskan)
    protected $table = 'permintaan';

    // Kolom yang boleh diisi massal (mass assignment)
    protected $fillable = [
        'id_pemohon', 'id_editor', 'jenis', 'kategori', 'judul',
        'platform', 'tone', 'deskripsi', 'tanggal_permintaan',
        'tanggal_dibutuhkan', 'prioritas', 'status',
    ];

    /**
     * Pilihan jenis permintaan. Kunci harus sama dengan enum pada migration.
     *
     * @var array<string, string>
     */
    public const JENIS = [
        'konten_media_sosial' => 'Konten Media Sosial',
        'desain_non_konten' => 'Desain Non Konten',
    ];

    /**
     * Pilihan nuansa warna desain.
     *
     * @var array<string, string>
     */
    public const TONE = [
        'terang' => 'Terang',
        'gelap' => 'Gelap',
    ];

    /**
     * Pilihan tingkat prioritas.
     *
     * @var array<string, string>
     */
    public const PRIORITAS = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
    ];

    /**
     * Alur status permintaan, dari pengajuan sampai selesai.
     *
     * @var array<string, string>
     */
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'diverifikasi' => 'Diverifikasi',
        'dikerjakan' => 'Dikerjakan',
        'menunggu_persetujuan' => 'Menunggu Persetujuan',
        'selesai' => 'Selesai',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_permintaan' => 'date',
            'tanggal_dibutuhkan' => 'date',
        ];
    }

    /**
     * Kode tiket siap tampil, mis. id 142 menjadi "#TRX-0142".
     *
     * Nama method kodeTiket() otomatis dikenali Laravel sebagai atribut
     * $permintaan->kode_tiket (camelCase pada method, snake_case saat dipakai).
     * str_pad menambah nol di depan sampai panjangnya 4 digit.
     */
    protected function kodeTiket(): Attribute
    {
        return Attribute::make(
            get: fn (): string => '#TRX-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
        );
    }

    /**
     * Urutan tahap status sebagai angka 0-4, dipakai stepper di halaman
     * "Permintaan Saya".
     *
     * Cara kerjanya: array_keys(self::STATUS) menghasilkan daftar berurutan
     * ['diajukan', 'diverifikasi', 'dikerjakan', 'menunggu_persetujuan',
     * 'selesai']. array_search() mencari posisi status saat ini di daftar itu
     * dan mengembalikan indeksnya — karena urutan konstanta sudah mengikuti
     * alur kerja, indeks itu langsung jadi nomor tahap.
     *
     * Ditaruh di model (bukan controller) supaya bisa dipakai di view mana pun
     * tanpa tiap controller perlu menghitung ulang, dan karena nilainya murni
     * turunan dari kolom status milik model ini sendiri.
     */
    protected function urutanStatus(): Attribute
    {
        return Attribute::make(
            // Status tak dikenal (mis. data lama) dianggap tahap awal (0).
            get: fn (): int => (int) array_search($this->status, array_keys(self::STATUS), true),
        );
    }

    /**
     * Saring berdasarkan kata kunci: judul permintaan ATAU nama pemohonnya.
     *
     * PENTING: scope ini memakai orWhereHas, jadi WAJIB dipanggil di dalam
     * kurung pengelompokan — yaitu ->where(fn ($sub) => $sub->cariJudulAtauPemohon(...)).
     * Tanpa kurung itu, "OR" akan meloncati pembatasan peran di query induk
     * (mis. where id_editor = saya) dan membocorkan data milik orang lain.
     *
     * @param  Builder<Permintaan>  $query
     * @return Builder<Permintaan>
     */
    public function scopeCariJudulAtauPemohon(Builder $query, string $kata): Builder
    {
        $pola = '%'.$kata.'%';

        return $query->where('judul', 'like', $pola)
            ->orWhereHas('pemohon', fn (Builder $pemohon) => $pemohon->where('name', 'like', $pola));
    }

    /**
     * Label siap tampil untuk kolom-kolom enum.
     */
    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function labelPrioritas(): string
    {
        return self::PRIORITAS[$this->prioritas] ?? $this->prioritas;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    // RELASI: permintaan ini MILIK satu pemohon (User)
    public function pemohon()
    {
        return $this->belongsTo(User::class, 'id_pemohon');
    }

    // RELASI: permintaan ini ditangani satu editor (User)
    public function editor()
    {
        return $this->belongsTo(User::class, 'id_editor');
    }

    // RELASI: satu permintaan punya banyak hasil desain
    public function hasilDesain()
    {
        return $this->hasMany(HasilDesain::class, 'id_permintaan');
    }

    // RELASI: satu permintaan punya banyak revisi
    public function revisi()
    {
        return $this->hasMany(Revisi::class, 'id_permintaan');
    }

    // RELASI: satu permintaan punya satu entri kalender konten
    public function kalenderKonten()
    {
        return $this->hasOne(KalenderKonten::class, 'id_permintaan');
    }
}
