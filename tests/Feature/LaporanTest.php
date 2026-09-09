<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Buat permintaan lalu paksa updated_at (dipakai sebagai tanggal selesai).
     */
    private function buatPermintaan(array $ganti = [], ?string $selesaiPada = null): Permintaan
    {
        $permintaan = Permintaan::create(array_merge([
            'id_pemohon' => User::factory()->create(['peran' => 'pemohon'])->id,
            'jenis' => 'desain_non_konten',
            'kategori' => 'Banner',
            'judul' => 'Judul Contoh',
            'deskripsi' => 'Deskripsi contoh.',
            'tanggal_permintaan' => today()->toDateString(),
            'tanggal_dibutuhkan' => today()->addDays(5)->toDateString(),
            'prioritas' => 'sedang',
            'status' => 'diajukan',
        ], $ganti));

        if ($selesaiPada) {
            $permintaan->forceFill(['updated_at' => $selesaiPada])->save();
        }

        return $permintaan;
    }

    private function bukaLaporan(string $peran = 'admin')
    {
        return $this->actingAs(User::factory()->create(['peran' => $peran]))->get('/laporan');
    }

    public function test_akses_hanya_admin_dan_pimpinan(): void
    {
        $this->get('/laporan')->assertRedirect('/login');

        foreach (['pemohon', 'editor'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/laporan')
                ->assertForbidden();
        }

        foreach (['admin', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/laporan')
                ->assertOk();
        }
    }

    public function test_menu_laporan_hanya_untuk_admin_dan_pimpinan(): void
    {
        foreach (['admin', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/dashboard')
                ->assertSee(route('laporan.index'));
        }

        foreach (['pemohon', 'editor'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/dashboard')
                ->assertDontSee(route('laporan.index'));
        }
    }

    public function test_halaman_kosong_tidak_error(): void
    {
        $response = $this->bukaLaporan()->assertOk();

        $this->assertSame(0, $response->viewData('totalBulanIni'));
        $this->assertNull($response->viewData('trenTotal'));
        $this->assertNull($response->viewData('rataRataHari'));
        $this->assertNull($response->viewData('persenTepatWaktu'));

        $response->assertSee('Belum ada permintaan pada periode ini');
    }

    public function test_total_dan_tren_bulan_lalu(): void
    {
        // 2 permintaan bulan lalu, 3 bulan ini => naik 50%.
        foreach (range(1, 2) as $ke) {
            $this->buatPermintaan(['tanggal_permintaan' => now()->subMonthNoOverflow()->toDateString()]);
        }

        foreach (range(1, 3) as $ke) {
            $this->buatPermintaan();
        }

        $response = $this->bukaLaporan();

        $this->assertSame(3, $response->viewData('totalBulanIni'));
        $this->assertSame(2, $response->viewData('totalBulanLalu'));
        $this->assertSame(50, $response->viewData('trenTotal'));

        $response->assertSee('50% dari bulan lalu');
    }

    public function test_rata_rata_hari_dan_format_indonesia(): void
    {
        // Selisih 2 hari dan 3 hari => rata-rata 2,5.
        $this->buatPermintaan(
            ['status' => 'selesai', 'tanggal_permintaan' => today()->subDays(4)->toDateString()],
            today()->subDays(2)->toDateTimeString()
        );

        $this->buatPermintaan(
            ['status' => 'selesai', 'tanggal_permintaan' => today()->subDays(5)->toDateString()],
            today()->subDays(2)->toDateTimeString()
        );

        $response = $this->bukaLaporan();

        $this->assertSame(2.5, $response->viewData('rataRataHari'));
        $response->assertSee('2,5');
    }

    public function test_persen_tepat_waktu(): void
    {
        // Selesai pas di hari tenggat => tetap dihitung tepat waktu.
        $this->buatPermintaan(
            ['status' => 'selesai', 'tanggal_dibutuhkan' => today()->toDateString()],
            today()->setTime(16, 0)->toDateTimeString()
        );

        // Selesai sebelum tenggat.
        $this->buatPermintaan(
            ['status' => 'selesai', 'tanggal_dibutuhkan' => today()->addDays(3)->toDateString()],
            today()->toDateTimeString()
        );

        // Telat satu hari.
        $this->buatPermintaan(
            ['status' => 'selesai', 'tanggal_dibutuhkan' => today()->subDay()->toDateString()],
            today()->toDateTimeString()
        );

        // Belum selesai => tidak masuk hitungan sama sekali.
        $this->buatPermintaan(['status' => 'dikerjakan']);

        $response = $this->bukaLaporan();

        // 2 dari 3 yang selesai => 67%.
        $this->assertSame(67, $response->viewData('persenTepatWaktu'));
    }

    public function test_grafik_per_jenis_dan_max(): void
    {
        foreach (range(1, 3) as $ke) {
            $this->buatPermintaan(['kategori' => 'Infografis']);
        }

        $this->buatPermintaan(['kategori' => 'Banner']);

        $response = $this->bukaLaporan();

        $perJenis = $response->viewData('perJenis');

        // Terbanyak di atas.
        $this->assertSame(['Infografis', 'Banner'], $perJenis->pluck('kategori')->all());
        $this->assertSame([3, 1], $perJenis->pluck('jumlah')->all());
        $this->assertSame(3, $response->viewData('maxJenis'));

        // Bar terpanjang 100%, yang lain proporsional (1/3 => 33%).
        $response->assertSee('width: 100%', false)
            ->assertSee('width: 33%', false);
    }

    public function test_max_jenis_minimal_satu_saat_kosong(): void
    {
        $this->assertSame(1, $this->bukaLaporan()->viewData('maxJenis'));
    }

    public function test_komposisi_status_kumulatif_menyambung(): void
    {
        // 2 selesai + 1 dikerjakan + 1 diajukan = 4 => 50% / 25% / 25%.
        $this->buatPermintaan(['status' => 'selesai']);
        $this->buatPermintaan(['status' => 'selesai']);
        $this->buatPermintaan(['status' => 'dikerjakan']);
        $this->buatPermintaan(['status' => 'diajukan']);

        $response = $this->bukaLaporan();

        $komposisi = $response->viewData('komposisiStatus');

        $terpakai = $komposisi->where('jumlah', '>', 0)->values();

        $this->assertSame(['selesai', 'dikerjakan', 'diajukan'], $terpakai->pluck('status')->all());
        $this->assertSame([50.0, 25.0, 25.0], $terpakai->pluck('persen')->all());

        // Inti conic-gradient: akhir potongan sebelumnya = awal potongan berikutnya.
        $this->assertSame(0.0, $terpakai[0]['kumulatif_awal']);
        $this->assertSame(50.0, $terpakai[0]['kumulatif_akhir']);
        $this->assertSame(50.0, $terpakai[1]['kumulatif_awal']);
        $this->assertSame(75.0, $terpakai[1]['kumulatif_akhir']);
        $this->assertSame(75.0, $terpakai[2]['kumulatif_awal']);
        $this->assertSame(100.0, $terpakai[2]['kumulatif_akhir']);

        // Status tanpa data tetap ada di legenda dengan angka 0.
        $this->assertCount(5, $komposisi);

        // Warna irisan kini memakai variabel CSS supaya bisa disesuaikan
        // otomatis di mode gelap, bukan hex yang ditulis langsung.
        $response->assertSee(
            'conic-gradient(var(--grafik-selesai) 0% 50%, var(--grafik-dikerjakan) 50% 75%, var(--grafik-diajukan) 75% 100%)',
            false
        );
    }

    public function test_rekap_tim_menggabungkan_data_users(): void
    {
        $ipds = User::factory()->create(['peran' => 'pemohon', 'tim' => 'IPDS']);
        $umum = User::factory()->create(['peran' => 'pemohon', 'tim' => 'Umum']);

        // IPDS: 2 permintaan, 1 selesai tepat waktu (2 hari).
        $this->buatPermintaan([
            'id_pemohon' => $ipds->id,
            'status' => 'selesai',
            'tanggal_permintaan' => today()->subDays(3)->toDateString(),
            'tanggal_dibutuhkan' => today()->toDateString(),
        ], today()->subDay()->toDateTimeString());

        $this->buatPermintaan(['id_pemohon' => $ipds->id, 'status' => 'dikerjakan']);

        // Umum: 1 permintaan, selesai telat.
        $this->buatPermintaan([
            'id_pemohon' => $umum->id,
            'status' => 'selesai',
            'tanggal_permintaan' => today()->subDays(5)->toDateString(),
            'tanggal_dibutuhkan' => today()->subDays(3)->toDateString(),
        ], today()->toDateTimeString());

        $response = $this->bukaLaporan();

        $rekap = $response->viewData('rekapTim');
        $baris = $rekap->keyBy('tim');

        $this->assertSame(2, $baris['IPDS']['jumlah']);
        $this->assertSame(1, $baris['IPDS']['selesai']);
        $this->assertSame(2.0, $baris['IPDS']['rata_rata']);
        $this->assertSame(100, $baris['IPDS']['tepat_waktu_persen']);

        $this->assertSame(1, $baris['Umum']['jumlah']);
        $this->assertSame(0, $baris['Umum']['tepat_waktu_persen']);

        $response->assertSee('IPDS')->assertSee('2,0 hari')->assertSee('100%');
    }

    public function test_pemohon_tanpa_tim_tetap_muncul(): void
    {
        $tanpaTim = User::factory()->create(['peran' => 'pemohon', 'tim' => null]);

        $this->buatPermintaan(['id_pemohon' => $tanpaTim->id]);

        $response = $this->bukaLaporan();

        $rekap = $response->viewData('rekapTim');

        $this->assertSame('Tanpa Tim', $rekap->first()['tim']);
        // Belum ada yang selesai => kolom persen null supaya Blade cetak "—".
        $this->assertNull($rekap->first()['tepat_waktu_persen']);
        $this->assertNull($rekap->first()['rata_rata']);

        $response->assertOk()->assertSee('Tanpa Tim');
    }

    public function test_data_bulan_lain_tidak_ikut(): void
    {
        $this->buatPermintaan([
            'kategori' => 'Kategori Bulan Lalu',
            'tanggal_permintaan' => now()->subMonthNoOverflow()->toDateString(),
        ]);

        $response = $this->bukaLaporan();

        $this->assertSame(0, $response->viewData('totalBulanIni'));
        $response->assertDontSee('Kategori Bulan Lalu');
    }
}
