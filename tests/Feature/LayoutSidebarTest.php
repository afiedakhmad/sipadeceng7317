<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_dan_logout_selalu_tampil(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'pemohon', 'name' => 'Budi']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('SIPADECENG')
            ->assertSee('BPS Kabupaten Luwu')
            ->assertSee('Budi')
            ->assertSee('Log Out')
            ->assertSee(route('logout'))
            ->assertSee(route('profile.edit'));
    }

    public function test_menu_pemohon(): void
    {
        $response = $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/dashboard')
            ->assertOk();

        $response->assertSee(route('permintaan.create'));
        $response->assertSee(route('permintaan.index'));
        $response->assertDontSee(route('admin.kelola.index'));
        $response->assertDontSee(route('editor.tugas.index'));
    }

    public function test_menu_admin(): void
    {
        $response = $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/dashboard')
            ->assertOk();

        $response->assertSee(route('admin.kelola.index'));

        // Admin (Ketua Tim Humas) juga pegawai yang mengajukan desain,
        // jadi kedua menu pemohon ikut tampil untuknya.
        $response->assertSee(route('permintaan.create'));
        $response->assertSee(route('permintaan.index'));

        $response->assertDontSee(route('editor.tugas.index'));
    }

    public function test_menu_editor(): void
    {
        $response = $this->actingAs(User::factory()->create(['peran' => 'editor']))
            ->get('/dashboard')
            ->assertOk();

        $response->assertSee(route('editor.tugas.index'));
        $response->assertDontSee(route('admin.kelola.index'));
        $response->assertDontSee(route('permintaan.create'));
    }

    public function test_pimpinan_hanya_dapat_dashboard(): void
    {
        $response = $this->actingAs(User::factory()->create(['peran' => 'pimpinan']))
            ->get('/dashboard')
            ->assertOk();

        $response->assertSee(route('dashboard'));
        $response->assertDontSee(route('admin.kelola.index'));
        $response->assertDontSee(route('editor.tugas.index'));
        $response->assertDontSee(route('permintaan.create'));
    }

    public function test_penanda_menu_aktif(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/admin/kelola-permintaan')
            ->assertOk()
            ->assertSee('bg-bps-orange/20 border-bps-orange', false);
    }

    public function test_halaman_tamu_memuat_font_dan_brand(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('SIPADECENG')
            ->assertSee('fonts.googleapis.com', false)
            ->assertSee('Poppins', false)
            ->assertSee('Inter', false);
    }
}
