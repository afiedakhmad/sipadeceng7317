<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PeranTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_tiap_peran(): void
    {
        // Sejak Gelombang 3 dashboard menampilkan data asli, bukan kartu statis.
        // Teks kedua diambil dari panel nyata yang muncul untuk peran tersebut.
        $harapan = [
            'pemohon' => ['Pemohon', 'Permintaan Terbaru Saya'],
            'editor' => ['Editor', 'Tugas Terbaru'],
            'admin' => ['Admin', 'Beban Kerja Editor'],
            'pimpinan' => ['Pimpinan', 'Beban Kerja Editor'],
        ];

        foreach ($harapan as $peran => $teks) {
            $user = User::factory()->create(['peran' => $peran, 'name' => 'Budi', 'tim' => 'IPDS']);

            $this->actingAs($user)->get('/dashboard')
                ->assertOk()
                ->assertSee('Halo, Budi!')
                ->assertSee($teks[0])
                ->assertSee($teks[1])
                ->assertSee('IPDS');
        }
    }

    public function test_helper_peran(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isEditor());
        $this->assertFalse($admin->isPemohon());
        $this->assertFalse($admin->isPimpinan());
    }

    public function test_middleware_role(): void
    {
        Route::middleware(['web', 'auth', 'role:admin,pimpinan'])->get('/uji-role', fn () => 'boleh');

        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/uji-role')->assertOk()->assertSee('boleh');

        $this->actingAs(User::factory()->create(['peran' => 'pimpinan']))
            ->get('/uji-role')->assertOk();

        $this->actingAs(User::factory()->create(['peran' => 'editor']))
            ->get('/uji-role')->assertForbidden();

        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/uji-role')->assertForbidden();
    }

    public function test_registrasi_selalu_menjadi_pemohon_dan_menyimpan_tim(): void
    {
        // Peran yang dikirim dari luar formulir diabaikan.
        $this->post('/register', [
            'name' => 'Siti',
            'email' => 'siti@example.com',
            'peran' => 'admin',
            'tim' => 'Humas',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'siti@example.com',
            'peran' => 'pemohon',
            'tim' => 'Humas',
        ]);
    }

    public function test_registrasi_tanpa_peran_tetap_pemohon(): void
    {
        $this->post('/register', [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'peran' => 'pemohon']);
    }

    public function test_tim_boleh_kosong(): void
    {
        $this->post('/register', [
            'name' => 'Andi',
            'email' => 'andi@example.com',
            'peran' => 'pemohon',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', ['email' => 'andi@example.com', 'tim' => null]);
    }
}
