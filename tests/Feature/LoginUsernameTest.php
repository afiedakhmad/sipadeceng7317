<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PenggunaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginUsernameTest extends TestCase
{
    use RefreshDatabase;

    public function test_bisa_masuk_dengan_username(): void
    {
        $user = User::factory()->create(['username' => 'taufiq.mukhtar', 'nickname' => 'Taufiq']);

        $this->post('/login', ['email' => 'Taufiq.Mukhtar', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('sukses', 'Halo, Taufiq! Selamat datang kembali.');

        $this->assertAuthenticatedAs($user);
    }

    public function test_kolom_password_punya_tombol_lihat(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Tampilkan password')
            ->assertSee("lihat ? 'text' : 'password'", false);
    }

    public function test_masih_bisa_masuk_dengan_email(): void
    {
        $user = User::factory()->create(['email' => 'rina@bps.go.id']);

        $this->post('/login', ['email' => 'rina@bps.go.id', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_username_salah_ditolak(): void
    {
        User::factory()->create(['username' => 'afied.akhmad']);

        $this->post('/login', ['email' => 'afied.akhmad', 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_dashboard_menyapa_dengan_nama_panggilan(): void
    {
        $user = User::factory()->create(['name' => 'Nurjannah Jabar', 'nickname' => 'Jein', 'peran' => 'pemohon']);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Halo, Jein!');
    }

    public function test_tanpa_nama_panggilan_memakai_kata_pertama_nama(): void
    {
        $user = User::factory()->create(['name' => 'Dina Purnamasari', 'nickname' => null]);

        $this->assertSame('Dina', $user->sapaan);
    }

    public function test_nama_panggilan_bisa_diubah_di_profil(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'nickname' => 'Ola',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Ola', $user->refresh()->nickname);
    }

    public function test_seeder_membuat_akun_dari_csv_tanpa_menimpa_sandi_lama(): void
    {
        $lama = User::factory()->create([
            'name' => 'Muh. Taufiq Mukhtar',
            'email' => 'taufiq.mukhtar@bps.go.id',
            'peran' => 'pemohon',
            'password' => Hash::make('sandi-lama'),
        ]);

        $berkas = PenggunaSeeder::lokasiBerkas();
        $cadangan = is_file($berkas) ? file_get_contents($berkas) : null;
        @mkdir(dirname($berkas), 0775, true);
        file_put_contents($berkas, implode("\n", [
            'nama,nickname,username,email,tim,peran',
            'Muh. Taufiq Mukhtar,Taufiq,taufiq.mukhtar,taufiq.mukhtar@bps.go.id,Tim IPDS,editor',
            'Nurjannah Jabar,Jein,nurjannah.jabar,,,',
            'Tanpa Username,X,,,,',
        ]));

        try {
            $this->seed(PenggunaSeeder::class);
        } finally {
            $cadangan === null ? unlink($berkas) : file_put_contents($berkas, $cadangan);
        }

        $lama->refresh();
        $this->assertSame('taufiq.mukhtar', $lama->username);
        $this->assertSame('editor', $lama->peran);
        $this->assertTrue(Hash::check('sandi-lama', $lama->password));

        $this->assertDatabaseHas('users', [
            'username' => 'nurjannah.jabar',
            'email' => 'nurjannah.jabar@bps.go.id',
            'nickname' => 'Jein',
            'peran' => 'pemohon',
        ]);
        $this->assertDatabaseMissing('users', ['name' => 'Tanpa Username']);
    }
}
