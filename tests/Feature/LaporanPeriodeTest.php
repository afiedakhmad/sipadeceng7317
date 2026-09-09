<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanPeriodeTest extends TestCase
{
    use RefreshDatabase;

    private function buatPermintaan(string $tanggalPermintaan, array $ganti = []): Permintaan
    {
        return Permintaan::create(array_merge([
            'id_pemohon' => User::factory()->create(['peran' => 'pemohon'])->id,
            'jenis' => 'desain_non_konten',
            'kategori' => 'Banner',
            'judul' => 'Judul Contoh',
            'deskripsi' => 'Deskripsi contoh.',
            'tanggal_permintaan' => $tanggalPermintaan,
            'tanggal_dibutuhkan' => today()->addWeek()->toDateString(),
            'prioritas' => 'sedang',
            'status' => 'diajukan',
        ], $ganti));
    }

    private function admin(): User
    {
        return User::factory()->create(['peran' => 'admin']);
    }

    // ---------- Periode bawaan ----------

    public function test_tanpa_parameter_tetap_bulan_berjalan(): void
    {
        $this->buatPermintaan(today()->toDateString());

        $response = $this->actingAs($this->admin())->get('/laporan')->assertOk();

        $this->assertSame(now()->month, $response->viewData('bulanTerpilih'));
        $this->assertSame(now()->year, $response->viewData('tahunTerpilih'));
        $this->assertSame(1, $response->viewData('totalBulanIni'));

        $response->assertSee('Periode '.now()->locale('id')->translatedFormat('F Y'));
    }

    // ---------- Periode terpilih ----------

    public function test_semua_angka_mengikuti_periode_terpilih(): void
    {
        $duaBulanLalu = now()->copy()->subMonthsNoOverflow(2);
        $sebulanLalu = now()->copy()->subMonthNoOverflow();

        // 2 permintaan dua bulan lalu (pembanding), 3 sebulan lalu (periode uji).
        foreach (range(1, 2) as $ke) {
            $this->buatPermintaan($duaBulanLalu->copy()->startOfMonth()->addDay()->toDateString());
        }

        foreach (range(1, 3) as $ke) {
            $this->buatPermintaan(
                $sebulanLalu->copy()->startOfMonth()->addDay()->toDateString(),
                ['kategori' => 'Infografis']
            );
        }

        // Bulan berjalan sengaja diisi banyak, tidak boleh ikut terhitung.
        foreach (range(1, 9) as $ke) {
            $this->buatPermintaan(today()->toDateString());
        }

        $response = $this->actingAs($this->admin())
            ->get('/laporan?bulan='.$sebulanLalu->month.'&tahun='.$sebulanLalu->year)
            ->assertOk();

        $this->assertSame(3, $response->viewData('totalBulanIni'), 'Total harus milik periode terpilih');

        // Pembandingnya bulan SEBELUM periode terpilih, bukan sebelum hari ini.
        $this->assertSame(2, $response->viewData('totalBulanLalu'));
        $this->assertSame(50, $response->viewData('trenTotal'));

        // Grafik & rekap ikut periode terpilih.
        $this->assertSame(['Infografis'], $response->viewData('perJenis')->pluck('kategori')->all());
        $this->assertSame(3, $response->viewData('komposisiStatus')->sum('jumlah'));
        $this->assertSame(3, $response->viewData('rekapTim')->sum('jumlah'));

        $response->assertSee('Periode '.$sebulanLalu->locale('id')->translatedFormat('F Y'));
    }

    public function test_parameter_periode_gabungan_juga_diterima(): void
    {
        $sebulanLalu = now()->copy()->subMonthNoOverflow();

        $this->buatPermintaan($sebulanLalu->copy()->startOfMonth()->addDay()->toDateString());

        $response = $this->actingAs($this->admin())
            ->get('/laporan?periode='.$sebulanLalu->format('Y-m'))
            ->assertOk();

        $this->assertSame($sebulanLalu->month, $response->viewData('bulanTerpilih'));
        $this->assertSame(1, $response->viewData('totalBulanIni'));
    }

    // ---------- Validasi parameter ----------

    public function test_parameter_ngawur_tidak_error(): void
    {
        $admin = $this->admin();

        foreach ([
            '?bulan=13&tahun=2026',
            '?bulan=0&tahun=2026',
            '?bulan=-3&tahun=2026',
            '?bulan=8&tahun=1800',
            '?bulan=8&tahun=99999',
            '?bulan=abc&tahun=xyz',
            '?periode=bukan-tanggal',
            '?periode=2026-99',
        ] as $query) {
            $response = $this->actingAs($admin)->get('/laporan'.$query)->assertOk();

            // Selalu jatuh kembali ke bulan berjalan.
            $this->assertSame(now()->month, $response->viewData('bulanTerpilih'), "Gagal pada {$query}");
            $this->assertSame(now()->year, $response->viewData('tahunTerpilih'), "Gagal pada {$query}");
        }
    }

    // ---------- Daftar periode ----------

    public function test_daftar_periode_hanya_bulan_yang_ada_datanya(): void
    {
        $sebulanLalu = now()->copy()->subMonthNoOverflow();
        $tigaBulanLalu = now()->copy()->subMonthsNoOverflow(3);

        $this->buatPermintaan($sebulanLalu->copy()->startOfMonth()->addDay()->toDateString());
        $this->buatPermintaan($tigaBulanLalu->copy()->startOfMonth()->addDay()->toDateString());

        $daftar = $this->actingAs($this->admin())->get('/laporan')
            ->viewData('daftarPeriode')
            ->map(fn ($p) => $p->format('Y-m'));

        // Bulan berjalan ikut karena sedang dipilih, walau belum ada datanya.
        $this->assertTrue($daftar->contains(now()->format('Y-m')));
        $this->assertTrue($daftar->contains($sebulanLalu->format('Y-m')));
        $this->assertTrue($daftar->contains($tigaBulanLalu->format('Y-m')));

        // Bulan tanpa data tidak dibuat-buat: hanya 3 entri, bukan 12.
        $this->assertCount(3, $daftar);

        // Terbaru di atas.
        $this->assertSame($daftar->sortDesc()->values()->all(), $daftar->values()->all());
    }

    public function test_dropdown_periode_tampil_berbahasa_indonesia(): void
    {
        $this->buatPermintaan(today()->toDateString());

        $this->actingAs($this->admin())->get('/laporan')
            ->assertSee('name="periode"', false)
            ->assertSee(now()->locale('id')->translatedFormat('F Y'));
    }

    // ---------- Tombol unduh & blok cetak ----------

    public function test_tombol_unduh_dan_blok_cetak_ada(): void
    {
        $response = $this->actingAs($this->admin())->get('/laporan')->assertOk();

        $response->assertSee('window.print()', false)
            ->assertSee('Unduh Laporan')
            // Kontrol yang tidak boleh ikut tercetak.
            ->assertSee('tanpa-cetak', false)
            // Kop & catatan kaki khusus cetak.
            ->assertSee('cetak-kop', false)
            ->assertSee('BPS Kabupaten Luwu')
            ->assertSee('Laporan Kinerja Pelayanan Desain')
            ->assertSee('Dicetak dari sistem SIPADECENG pada');
    }

    public function test_aturan_cetak_menimpa_mode_gelap(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $cetak = substr($css, strpos($css, '@media print'));

        // Palet cetak harus ditulis untuk :root DAN mode gelap, kalau tidak
        // hasil cetak akan hitam pekat saat pengguna memakai mode gelap.
        $this->assertStringContainsString("[data-theme='dark']", $cetak);
        $this->assertStringContainsString('--bg-kartu: 255 255 255', $cetak);
        $this->assertStringContainsString('print-color-adjust: exact', $cetak);
        $this->assertStringContainsString('break-inside: avoid', $cetak);

        // Kerangka aplikasi disembunyikan.
        $this->assertStringContainsString('.sb-aside', $cetak);
        $this->assertStringContainsString('.tb-utama', $cetak);
        $this->assertStringContainsString('.tanpa-cetak', $cetak);
    }

    public function test_teks_penjelas_di_bawah_judul(): void
    {
        $this->actingAs($this->admin())->get('/laporan')
            ->assertSee('Laporan otomatis kinerja pelayanan desain');
    }

    public function test_akses_tetap_terbatas_admin_dan_pimpinan(): void
    {
        foreach (['pemohon', 'editor'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/laporan?bulan=1&tahun=2026')
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['peran' => 'pimpinan']))
            ->get('/laporan?bulan=1&tahun=2026')
            ->assertOk();
    }
}
