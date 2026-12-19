<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PenggunaSeeder extends Seeder
{
    /**
     * Lokasi daftar pengguna. File ini SENGAJA tidak ikut ke Git
     * (storage/app/private di-gitignore) supaya nama dan email pegawai
     * tidak tersebar di repository.
     *
     * Kolom CSV (baris pertama = judul kolom):
     *   nama, nickname, username, email, tim, peran
     *
     * - username : dipakai untuk login (huruf kecil, tanpa spasi).
     * - email    : boleh kosong, otomatis menjadi <username>@bps.go.id.
     * - peran    : pemohon, editor, admin, atau pimpinan. Kosong = pemohon
     *              untuk akun baru, dan TIDAK mengubah peran akun lama.
     * - tim      : boleh kosong.
     */
    public static function lokasiBerkas(): string
    {
        return storage_path('app/private/pengguna.csv');
    }

    public function run(): void
    {
        $berkas = self::lokasiBerkas();

        if (! is_file($berkas)) {
            $this->command->error('Berkas daftar pengguna tidak ditemukan: '.$berkas);
            $this->command->line('Unggah pengguna.csv ke folder storage/app/private, lalu jalankan lagi.');

            return;
        }

        $baru = [];
        $diperbarui = 0;
        $dilewati = [];

        foreach ($this->bacaCsv($berkas) as $nomor => $data) {
            $username = Str::lower(trim($data['username'] ?? ''));
            $nama = trim($data['nama'] ?? '');

            if ($username === '' || $nama === '') {
                $dilewati[] = "baris {$nomor}: nama atau username kosong";

                continue;
            }

            $email = Str::lower(trim($data['email'] ?? '')) ?: $username.'@bps.go.id';
            $peran = Str::lower(trim($data['peran'] ?? ''));

            if ($peran !== '' && ! isset(User::PERAN[$peran])) {
                $dilewati[] = "baris {$nomor} ({$nama}): peran '{$peran}' tidak dikenal";

                continue;
            }

            // Cocokkan akun lama: username dulu, lalu email, lalu nama lengkap.
            $user = User::where('username', $username)->first()
                ?? User::where('email', $email)->first()
                ?? User::where('name', $nama)->first();

            if ($user) {
                // Akun lama: data diperbarui, kata sandi TIDAK disentuh.
                $user->name = $nama;
                $user->username = $username;
                $user->nickname = trim($data['nickname'] ?? '') ?: $user->nickname;
                if ($peran !== '') {
                    $user->peran = $peran;
                }
                if (trim($data['tim'] ?? '') !== '') {
                    $user->tim = trim($data['tim']);
                }
                $user->save();
                $diperbarui++;

                continue;
            }

            if (User::where('email', $email)->exists()) {
                $dilewati[] = "baris {$nomor} ({$nama}): email {$email} sudah dipakai akun lain";

                continue;
            }

            // Akun baru: kata sandi acak yang berbeda untuk setiap orang.
            $sandi = Str::password(10, true, true, false, false);

            $user = new User;
            $user->name = $nama;
            $user->nickname = trim($data['nickname'] ?? '') ?: null;
            $user->username = $username;
            $user->email = $email;
            $user->password = Hash::make($sandi);
            $user->peran = $peran ?: 'pemohon';
            $user->tim = trim($data['tim'] ?? '') ?: null;
            $user->email_verified_at = now();
            $user->save();

            $baru[] = [$nama, $username, $user->peran, $sandi];
        }

        $this->command->info("Akun lama diperbarui: {$diperbarui}");

        foreach ($dilewati as $alasan) {
            $this->command->warn('Dilewati: '.$alasan);
        }

        if (empty($baru)) {
            $this->command->info('Tidak ada akun baru.');

            return;
        }

        $this->command->newLine();
        $this->command->info('=== AKUN BARU BESERTA KATA SANDI AWAL ===');
        $this->command->warn('Catat sekarang juga. Daftar ini hanya muncul satu kali.');
        $this->command->table(['Nama', 'Username', 'Peran', 'Kata Sandi Awal'], $baru);
        $this->command->warn('Bagikan kata sandi secara pribadi, lalu minta pegawai menggantinya lewat menu Profil.');
    }

    /**
     * Baca CSV menjadi daftar baris berkunci judul kolom (huruf kecil).
     *
     * @return array<int, array<string, string>>
     */
    private function bacaCsv(string $berkas): array
    {
        $handle = fopen($berkas, 'r');
        $judul = null;
        $baris = [];
        $nomor = 1;

        while (($kolom = fgetcsv($handle, escape: '')) !== false) {
            if ($judul === null) {
                // Buang BOM Excel di awal file bila ada.
                $kolom[0] = preg_replace('/^\xEF\xBB\xBF/', '', $kolom[0] ?? '');
                $judul = array_map(fn ($j) => Str::lower(trim($j)), $kolom);

                continue;
            }

            $nomor++;

            if (count(array_filter($kolom, fn ($k) => trim((string) $k) !== '')) === 0) {
                continue;
            }

            $baris[$nomor] = array_combine($judul, array_pad(array_slice($kolom, 0, count($judul)), count($judul), ''));
        }

        fclose($handle);

        return $baris;
    }
}
