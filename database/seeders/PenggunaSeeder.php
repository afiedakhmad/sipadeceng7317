<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PenggunaSeeder extends Seeder
{
    /**
     * Daftar pengguna SIPADECENG.
     *
     * Silakan tambah / ubah baris di bawah ini bila ada pegawai baru.
     * Kolom peran hanya boleh diisi: pemohon, editor, admin, atau pimpinan.
     * Satu orang hanya boleh punya SATU peran.
     */
    private array $pengguna = [
        // ---------- ADMIN ----------
        ['nama' => 'Afied Akhmad',           'email' => 'afied.akhmad@bps.go.id',   'tim' => 'Tim Humas',   'peran' => 'admin'],

        // ---------- EDITOR ----------
        ['nama' => 'Muh. Taufiq Mukhtar',    'email' => 'taufiq.mukhtar@bps.go.id', 'tim' => 'Tim IPDS',    'peran' => 'editor'],
        ['nama' => 'Izza Annisa Ramadhani',  'email' => 'izza.annisa@bps.go.id',    'tim' => 'Tim Hayati',  'peran' => 'editor'],
        ['nama' => 'Dina Purnamasari',       'email' => 'dina.purnama@bps.go.id',   'tim' => 'Tim Sosial',  'peran' => 'editor'],
        ['nama' => 'Almuyasa Vidia Dinata',  'email' => 'almuyasa.vidia@bps.go.id', 'tim' => 'Tim Umum',    'peran' => 'editor'],
        ['nama' => 'Yanuar Krisna Pamuja',   'email' => 'krisna.pamuja@bps.go.id',  'tim' => 'Tim IPDS',    'peran' => 'editor'],
        ['nama' => 'Nashif Satria Ramadhan', 'email' => 'nashif.satria@bps.go.id',  'tim' => 'Tim Ekonomi', 'peran' => 'editor'],

        // ---------- PIMPINAN ----------
        ['nama' => 'Andi Cakra Atmajaya',    'email' => 'andi.cakra@bps.go.id',     'tim' => 'Pimpinan',    'peran' => 'pimpinan'],

        // ---------- PEMOHON ----------
        ['nama' => 'Fadli Lantera',          'email' => 'fadli.lantera@bps.go.id',  'tim' => 'Tim Hayati',  'peran' => 'pemohon'],
        ['nama' => 'Ridwan',                 'email' => 'ridwan@bps.go.id',         'tim' => 'Tim Ekonomi', 'peran' => 'pemohon'],

        // Dua nama di bawah muncul di data LKE Kehumasan 2026 tetapi belum ada
        // di daftar akun. Ditambahkan sebagai pemohon agar data permintaan
        // tidak menggantung tanpa pemilik. Mohon periksa ejaan email-nya.
        ['nama' => 'Sintya Dwi Lestari',     'email' => 'sintya.dwi@bps.go.id',     'tim' => 'Tim Ekonomi', 'peran' => 'pemohon'],
        ['nama' => 'Isti Samrotul Hidayati', 'email' => 'isti.samrotul@bps.go.id',  'tim' => 'Tim Sosial',  'peran' => 'pemohon'],
    ];

    public function run(): void
    {
        $baru = [];

        foreach ($this->pengguna as $data) {
            // Cari dulu berdasarkan email. Kalau sudah ada, akun TIDAK dibuat ulang
            // dan kata sandinya TIDAK ditimpa (bisa saja sudah diganti pemiliknya).
            $user = User::where('email', $data['email'])->first();

            if ($user) {
                $user->name  = $data['nama'];
                $user->peran = $data['peran'];
                $user->tim   = $data['tim'];
                $user->save();
                continue;
            }

            // Akun baru: buatkan kata sandi acak yang berbeda untuk setiap orang.
            $sandi = Str::password(10, true, true, false, false);

            $user = new User();
            $user->name              = $data['nama'];
            $user->email             = $data['email'];
            $user->password          = Hash::make($sandi);
            $user->peran             = $data['peran'];
            $user->tim               = $data['tim'];
            $user->email_verified_at = now();
            $user->save();

            $baru[] = [$data['nama'], $data['email'], $data['peran'], $sandi];
        }

        if (empty($baru)) {
            $this->command->info('Tidak ada akun baru. Semua pengguna sudah ada dan datanya diperbarui.');
            return;
        }

        $this->command->newLine();
        $this->command->info('=== AKUN BARU BESERTA KATA SANDI AWAL ===');
        $this->command->warn('Catat sekarang juga. Daftar ini hanya muncul satu kali.');
        $this->command->table(['Nama', 'Email', 'Peran', 'Kata Sandi Awal'], $baru);
        $this->command->warn('Bagikan kata sandi secara pribadi, lalu minta pegawai menggantinya lewat menu Profil.');
    }
}
