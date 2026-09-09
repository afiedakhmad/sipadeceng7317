<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_depan_terbuka_untuk_tamu(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('SIPADECENG')
            ->assertSee('Sistem Integrasi Pelayanan Administrasi Desain Cermat, Efisien, dan Tepat Guna')
            ->assertSee('BPS Kabupaten Luwu');
    }

    public function test_tamu_melihat_tombol_masuk_dan_daftar(): void
    {
        $response = $this->get('/');

        $response->assertSee('Masuk')
            ->assertSee('Daftar')
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertDontSee('Masuk ke Dashboard');
    }

    public function test_user_login_melihat_tombol_dashboard(): void
    {
        $response = $this->actingAs(User::factory()->create(['peran' => 'pemohon']))->get('/');

        $response->assertOk()
            ->assertSee('Masuk ke Dashboard')
            ->assertSee(route('dashboard'))
            // Tidak lagi diminta login/daftar ulang.
            ->assertDontSee(route('login'))
            ->assertDontSee(route('register'));
    }

    public function test_menampilkan_lima_tahap_alur(): void
    {
        $response = $this->get('/');

        foreach (['Diajukan', 'Diverifikasi', 'Dikerjakan', 'Menunggu Persetujuan', 'Selesai'] as $tahap) {
            $response->assertSee($tahap);
        }

        // Lima kartu tahap, tidak lebih.
        $this->assertSame(5, substr_count($response->getContent(), 'class="alur-item"'));
    }

    public function test_menampilkan_empat_peran(): void
    {
        $response = $this->get('/');

        foreach (['Pemohon', 'Editor', 'Admin', 'Pimpinan'] as $peran) {
            $response->assertSee($peran);
        }
    }

    public function test_menampilkan_kartu_manfaat(): void
    {
        $this->get('/')
            ->assertSee('Permintaan Satu Pintu')
            ->assertSee('Pemantauan Status Real-time')
            ->assertSee('Kalender Konten Otomatis')
            ->assertSee('Repositori Aset Terpusat');
    }

    public function test_footer_dan_logo(): void
    {
        $this->get('/')
            // Ditulis sebagai entitas HTML di Blade, jadi dicek apa adanya.
            ->assertSee('BPS Kabupaten Luwu &copy; 2026', false)
            ->assertSee('sistem internal')
            ->assertSee('images/logo-sipadeceng.png', false);
    }

    public function test_tidak_memakai_layout_sidebar(): void
    {
        $html = $this->get('/')->getContent();

        // Landing page berdiri sendiri; tidak boleh ikut menarik sidebar
        // yang diperuntukkan bagi pengguna yang sudah login.
        $this->assertStringNotContainsString('sidebarTerbuka', $html);
        $this->assertStringNotContainsString('lg:pl-[250px]', $html);
    }
}
