<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModeGelapTest extends TestCase
{
    use RefreshDatabase;

    public function test_skrip_tema_ada_di_head_sebelum_stylesheet(): void
    {
        $html = $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $posisiSkrip = strpos($html, "localStorage.getItem('tema')");
        $posisiCss = strpos($html, 'rel="stylesheet" href');
        $posisiBody = strpos($html, '<body');

        $this->assertNotFalse($posisiSkrip, 'Skrip pemasang tema harus ada');

        // Inilah pencegah kilatan putih: skrip harus jalan sebelum CSS dimuat
        // dan sebelum <body> mulai digambar.
        $this->assertLessThan($posisiCss, $posisiSkrip, 'Skrip tema harus sebelum stylesheet');
        $this->assertLessThan($posisiBody, $posisiSkrip, 'Skrip tema harus di dalam <head>');
    }

    public function test_skrip_tema_mengikuti_preferensi_sistem_saat_belum_memilih(): void
    {
        $html = $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/dashboard')
            ->getContent();

        $this->assertStringContainsString('prefers-color-scheme: dark', $html);
        $this->assertStringContainsString("setAttribute('data-theme'", $html);
    }

    public function test_tombol_pengalih_ada_di_topbar(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/dashboard')
            ->assertSee('gantiTema()', false)
            ->assertSee("localStorage.setItem('tema'", false);
    }

    public function test_pengalih_tersedia_untuk_semua_peran(): void
    {
        // Termasuk pimpinan, yang loncengnya disembunyikan — tombol tema
        // tidak boleh ikut hilang.
        foreach (['pemohon', 'editor', 'admin', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/dashboard')
                ->assertSee('gantiTema()', false);
        }
    }

    public function test_halaman_berdiri_sendiri_ikut_menerapkan_tema(): void
    {
        // Landing page dan halaman login punya <head> sendiri, jadi skripnya
        // harus dipasang di sana juga supaya tidak berkedip.
        $this->get('/')->assertOk()->assertSee("localStorage.getItem('tema')", false);
        $this->get('/login')->assertOk()->assertSee("localStorage.getItem('tema')", false);
    }

    public function test_warna_dipusatkan_bukan_ditulis_langsung(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // Variabel peran harus terdefinisi untuk kedua mode.
        $this->assertStringContainsString('--bg-kartu:', $css);
        $this->assertStringContainsString('--teks-utama:', $css);
        $this->assertStringContainsString("[data-theme='dark']", $css);

        // Nama variabel harus berdasarkan peran, bukan wujud warnanya.
        // Dicek sebagai definisi ("--putih:"), bukan sekadar penyebutan,
        // karena komentar di file itu memang membahas nama-nama terlarang ini.
        $this->assertStringNotContainsString('--putih:', $css);
        $this->assertStringNotContainsString('--abu-muda:', $css);
    }

    public function test_tidak_ada_lagi_hex_keras_di_luar_definisi_palet(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // Ambil hanya bagian komponen: setelah definisi palet (@layer
        // components) dan sebelum blok cetak. Blok @media print dikecualikan
        // karena ia sendiri sebuah definisi palet — palet kertas, yang memang
        // harus berisi nilai warna nyata seperti :root.
        $awal = strpos($css, '@layer components');
        $akhirCetak = strpos($css, 'ATURAN CETAK');

        $komponen = $akhirCetak !== false
            ? substr($css, $awal, $akhirCetak - $awal)
            : substr($css, $awal);

        $this->assertSame(
            0,
            preg_match_all('/#[0-9a-fA-F]{3,8}\b/', $komponen),
            'Warna di bagian komponen harus lewat variabel, bukan hex langsung'
        );
    }

    public function test_donat_laporan_memakai_variabel_warna(): void
    {
        $blade = file_get_contents(resource_path('views/laporan.blade.php'));

        $this->assertStringContainsString('var(--grafik-selesai)', $blade);
        $this->assertStringNotContainsString('#39B54A', $blade);
    }

    public function test_lubang_donat_ikut_warna_kartu(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // Kalau ini tetap #fff, di mode gelap akan muncul lingkaran putih
        // menyala di tengah grafik.
        $this->assertMatchesRegularExpression(
            '/\.ring::after\s*\{[^}]*background:\s*rgb\(var\(--bg-kartu\)\)/s',
            $css
        );
    }

    public function test_badge_memakai_variabel_bukan_warna_tetap(): void
    {
        $status = file_get_contents(resource_path('views/components/badge-status.blade.php'));

        $this->assertStringContainsString('badge-hijau', $status);
        $this->assertStringNotContainsString('text-green-700', $status);
    }

    public function test_halaman_utama_tetap_terbuka_normal(): void
    {
        // Perapian warna tidak boleh merusak halaman mana pun.
        $admin = User::factory()->create(['peran' => 'admin']);

        foreach (['/dashboard', '/laporan', '/admin/kelola-permintaan', '/admin/pengguna', '/kalender', '/repositori'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        foreach (['/dashboard', '/permintaan', '/permintaan/create', '/kalender'] as $url) {
            $this->actingAs($pemohon)->get($url)->assertOk();
        }
    }
}
