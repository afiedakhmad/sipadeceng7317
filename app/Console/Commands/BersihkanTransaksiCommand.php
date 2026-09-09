<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BersihkanTransaksiCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipadeceng:bersihkan-transaksi
        {--paksa : Izinkan perintah berjalan walau APP_ENV=production}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus seluruh data transaksi uji coba (permintaan, hasil desain, revisi, kalender konten). Tidak menyentuh users maupun aset_repositori.';

    /**
     * Tabel transaksi yang dihapus, DIURUTKAN dari anak ke induk supaya
     * tidak melanggar foreign key: hasil_desain, revisi, dan kalender_konten
     * masing-masing mengacu ke permintaan lewat id_permintaan.
     *
     * @var list<string>
     */
    private const TABEL_TERURUT = ['revisi', 'hasil_desain', 'kalender_konten', 'permintaan'];

    public function handle(): int
    {
        // Pengaman utama: perintah ini menghapus data secara permanen dan
        // tidak boleh pernah tersentuh sengaja/tidak sengaja di server
        // produksi yang sudah berisi data pegawai/pemohon sungguhan. --paksa
        // mengharuskan orang yang menjalankannya secara sadar melewati
        // pengaman ini, bukan menghapus tanpa sengaja lewat kebiasaan tangan.
        if (app()->environment('production') && ! $this->option('paksa')) {
            $this->error('Perintah ini dinonaktifkan di APP_ENV=production. Tambahkan --paksa jika Anda benar-benar yakin.');

            return self::FAILURE;
        }

        $this->warn('Perintah ini akan MENGHAPUS PERMANEN seluruh data transaksi:');
        $this->line('  - permintaan (semua pengajuan desain)');
        $this->line('  - hasil_desain (semua hasil yang diunggah editor)');
        $this->line('  - revisi (semua catatan revisi)');
        $this->line('  - kalender_konten (semua entri kalender)');
        $this->line('Data users dan aset_repositori TIDAK akan disentuh.');

        if (! $this->confirm('Lanjutkan menghapus data di atas?', false)) {
            $this->info('Dibatalkan, tidak ada data yang dihapus.');

            return self::SUCCESS;
        }

        $jumlahTerhapus = DB::transaction(function (): array {
            $hasil = [];

            foreach (self::TABEL_TERURUT as $tabel) {
                $hasil[$tabel] = DB::table($tabel)->delete();
            }

            return $hasil;
        });

        $this->info('Selesai. Jumlah baris terhapus:');
        $this->table(
            ['Tabel', 'Baris Terhapus'],
            collect($jumlahTerhapus)->map(fn (int $jumlah, string $tabel) => [$tabel, $jumlah])->values()->all()
        );

        return self::SUCCESS;
    }
}
