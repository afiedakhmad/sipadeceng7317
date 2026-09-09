<?php

namespace Database\Seeders;

use App\Models\KalenderKonten;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Memindahkan data LKE Kehumasan 2026 (sheet Konten dan Desain Non Konten)
 * ke dalam tabel permintaan dan kalender_konten.
 *
 * Sumber data: database/seeders/data/permintaan_lke.json
 *
 * Catatan penting:
 * - Seluruh baris yang dibuat seeder ini diberi penanda "[Migrasi LKE Kehumasan 2026]"
 *   pada kolom deskripsi, sehingga sewaktu-waktu dapat dipisahkan dari data
 *   pemakaian nyata (misalnya untuk keperluan evaluasi).
 * - Tanggal pembuatan dan pembaruan baris sengaja ditulis mengikuti tanggal
 *   pada LKE, bukan tanggal seeder dijalankan. Tanpa ini, seluruh permintaan
 *   akan terhitung "selesai bulan ini" dan angka pada halaman Laporan menjadi keliru.
 */
class PermintaanLkeSeeder extends Seeder
{
    public function run(): void
    {
        $berkas = database_path('seeders/data/permintaan_lke.json');

        if (! file_exists($berkas)) {
            $this->command->error('Berkas data tidak ditemukan: ' . $berkas);
            return;
        }

        $baris = json_decode(file_get_contents($berkas), true);

        if (! is_array($baris)) {
            $this->command->error('Isi berkas JSON tidak dapat dibaca.');
            return;
        }

        // Ambil sekali saja: peta email -> id pengguna, supaya tidak query berulang.
        $petaUser = User::pluck('id', 'email');

        $dibuat = 0;
        $dilewati = 0;
        $kalender = 0;
        $emailHilang = [];

        foreach ($baris as $data) {
            $idPemohon = $petaUser[$data['email_pemohon']] ?? null;

            if (! $idPemohon) {
                $emailHilang[$data['email_pemohon']] = true;
                $dilewati++;
                continue;
            }

            $idEditor = null;
            if (! empty($data['email_editor'])) {
                $idEditor = $petaUser[$data['email_editor']] ?? null;
                if (! $idEditor) {
                    $emailHilang[$data['email_editor']] = true;
                }
            }

            // Aman diulang: judul + tanggal dibutuhkan dianggap kunci unik.
            $sudahAda = Permintaan::where('judul', $data['judul'])
                ->whereDate('tanggal_dibutuhkan', $data['tanggal_dibutuhkan'])
                ->exists();

            if ($sudahAda) {
                $dilewati++;
                continue;
            }

            $p = new Permintaan();
            $p->id_pemohon         = $idPemohon;
            $p->id_editor          = $idEditor;
            $p->jenis              = $data['jenis'];
            $p->kategori           = $data['kategori'];
            $p->judul              = $data['judul'];
            $p->platform           = $data['platform'];
            $p->tone               = $data['tone'];
            $p->deskripsi          = $data['deskripsi'];
            $p->tanggal_permintaan = $data['tanggal_permintaan'];
            $p->tanggal_dibutuhkan = $data['tanggal_dibutuhkan'];
            $p->prioritas          = $data['prioritas'];
            $p->status             = $data['status'];

            // Tulis sendiri kolom waktunya agar laporan tidak salah hitung.
            $p->timestamps = false;
            $p->created_at = $data['tanggal_permintaan'] . ' 08:00:00';
            $p->updated_at = ($data['status'] === 'selesai')
                ? $data['tanggal_dibutuhkan'] . ' 16:00:00'
                : $data['tanggal_permintaan'] . ' 08:00:00';
            $p->save();

            $dibuat++;

            if (! empty($data['kalender'])) {
                $k = new KalenderKonten();
                $k->id_permintaan  = $p->id;
                $k->tanggal_tayang = $data['kalender']['tanggal_tayang'];
                $k->caption        = $data['kalender']['caption'];
                $k->pic_caption    = $data['kalender']['pic_caption'];
                $k->status_tayang  = $data['kalender']['status_tayang'];
                $k->save();
                $kalender++;
            }
        }

        $this->command->newLine();
        $this->command->info('=== HASIL PEMINDAHAN DATA LKE KEHUMASAN 2026 ===');
        $this->command->table(
            ['Keterangan', 'Jumlah'],
            [
                ['Permintaan dibuat', $dibuat],
                ['Permintaan dilewati (sudah ada / pemohon tidak ditemukan)', $dilewati],
                ['Entri kalender konten dibuat', $kalender],
            ]
        );

        if (! empty($emailHilang)) {
            $this->command->warn('Email berikut ada di data tetapi tidak ditemukan akunnya. Jalankan PenggunaSeeder lebih dahulu:');
            foreach (array_keys($emailHilang) as $e) {
                $this->command->warn(' - ' . $e);
            }
        }
    }
}
