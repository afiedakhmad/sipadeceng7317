<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'username', 'nickname', 'password', 'peran', 'tim'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Daftar peran yang valid beserta labelnya untuk ditampilkan di antarmuka.
     *
     * Nilai kunci harus sama persis dengan enum `peran` pada migration users.
     *
     * @var array<string, string>
     */
    public const PERAN = [
        'pemohon' => 'Pemohon',
        'editor' => 'Editor',
        'admin' => 'Admin',
        'pimpinan' => 'Pimpinan',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Apakah user ini seorang pemohon?
     */
    public function isPemohon(): bool
    {
        return $this->peran === 'pemohon';
    }

    /**
     * Apakah user ini seorang editor?
     */
    public function isEditor(): bool
    {
        return $this->peran === 'editor';
    }

    /**
     * Apakah user ini seorang admin?
     */
    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    /**
     * Apakah user ini seorang pimpinan?
     */
    public function isPimpinan(): bool
    {
        return $this->peran === 'pimpinan';
    }

    /**
     * Label peran yang siap ditampilkan, mis. "Pemohon".
     */
    public function labelPeran(): string
    {
        return self::PERAN[$this->peran] ?? $this->peran;
    }

    /**
     * Nama untuk menyapa pengguna, mis. "Halo, Taufiq!".
     * Memakai nama panggilan bila ada, selain itu kata pertama nama lengkap.
     */
    protected function sapaan(): Attribute
    {
        return Attribute::make(
            get: fn (): string => filled($this->nickname)
                ? $this->nickname
                : (Str::of($this->name)->explode(' ')->first() ?: $this->name),
        );
    }

    // User (sebagai pemohon) punya banyak permintaan
    public function permintaanDiajukan()
    {
        return $this->hasMany(Permintaan::class, 'id_pemohon');
    }

    // User (sebagai editor) menangani banyak permintaan
    public function permintaanDikerjakan()
    {
        return $this->hasMany(Permintaan::class, 'id_editor');
    }
}
