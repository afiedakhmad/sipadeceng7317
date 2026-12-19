<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GantiPasswordPenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_mengganti_password_pegawai(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $pegawai = User::factory()->create(['peran' => 'editor', 'username' => 'taufiq.mukhtar']);

        $this->actingAs($admin)
            ->patch(route('admin.pengguna.password', $pegawai), [
                'password' => 'RahasiaBaru123',
                'password_confirmation' => 'RahasiaBaru123',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertTrue(Hash::check('RahasiaBaru123', $pegawai->refresh()->password));

        // Pegawai bisa masuk dengan password baru memakai username.
        auth()->logout();
        $this->post('/login', ['email' => 'taufiq.mukhtar', 'password' => 'RahasiaBaru123']);
        $this->assertAuthenticatedAs($pegawai);
    }

    public function test_konfirmasi_dan_panjang_password_diperiksa(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $pegawai = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.pengguna.password', $pegawai), [
                'password' => 'pendek',
                'password_confirmation' => 'lain',
            ])
            ->assertSessionHasErrorsIn('gantiPassword', 'password');

        $this->assertTrue(Hash::check('password', $pegawai->refresh()->password));
    }

    public function test_admin_tidak_bisa_mengganti_password_sendiri_dari_sini(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('admin.pengguna.password', $admin), [
                'password' => 'RahasiaBaru123',
                'password_confirmation' => 'RahasiaBaru123',
            ])
            ->assertSessionHasErrorsIn('gantiPassword', 'password');

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
    }

    public function test_selain_admin_ditolak(): void
    {
        $pegawai = User::factory()->create();

        foreach (['pemohon', 'editor', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->patch(route('admin.pengguna.password', $pegawai), [
                    'password' => 'RahasiaBaru123',
                    'password_confirmation' => 'RahasiaBaru123',
                ])
                ->assertForbidden();
        }

        $this->assertTrue(Hash::check('password', $pegawai->refresh()->password));
    }

    public function test_halaman_pengguna_menampilkan_tombol_ganti_password(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        User::factory()->create(['name' => 'Fadli Lantera', 'username' => 'fadli.lantera']);

        $this->actingAs($admin)->get(route('admin.pengguna.index'))
            ->assertOk()
            ->assertSee('Ganti Password')
            ->assertSee('fadli.lantera');
    }
}
