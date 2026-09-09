<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KalenderKonten extends Model
{
    protected $table = 'kalender_konten';

    protected $fillable = [
        'id_permintaan', 'tanggal_tayang', 'caption',
        'pic_caption', 'status_tayang',
    ];

    /**
     * Pilihan status tayang. Kunci harus sama dengan enum pada migration.
     *
     * @var array<string, string>
     */
    public const STATUS_TAYANG = [
        'terjadwal' => 'Terjadwal',
        'tayang' => 'Tayang',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_tayang' => 'date',
        ];
    }

    public function labelStatusTayang(): string
    {
        return self::STATUS_TAYANG[$this->status_tayang] ?? $this->status_tayang;
    }

    public function permintaan()
    {
        return $this->belongsTo(Permintaan::class, 'id_permintaan');
    }
}
