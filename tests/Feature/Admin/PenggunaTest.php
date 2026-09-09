<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\PenggunaController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PenggunaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $ganti = []): User
    {
        return User::factory()->create(array_merge(['peran' => 'admin'], $ganti));
    }

    // ---------- Akses ----------

    public function test_hanya_admin_yang_boleh_masuk(): void
    {
        $this->get('/admin/pengguna')->assertRedirect('/login');

        foreach (['pemohon', 'editor', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/admin/pengguna')
                ->assertForbidden();
        }

        $this->actingAs($this->admin())->get('/admin/pengguna')->assertOk();
    }

    public function test_menu_sidebar_hanya_untuk_admin(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')
            ->assertSee(route('admin.pengguna.index'));

        foreach (['pemohon', 'editor', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/dashboard')
                ->assertDontSee(route('admin.pengguna.index'));
        }
    }

    public function test_daftar_menampilkan_semua_pengguna(): void
    {
        $this->admin(['name' => 'Admin Satu']);
        User::factory()->create(['peran' => 'editor', 'name' => 'Editor Dua', 'tim' => 'IPDS']);
        User::factory()->create(['peran' => 'pemohon', 'name' => 'Pemohon Tiga']);

        $this->actingAs($this->admin())->get('/admin/pengguna')
            ->assertOk()
            ->assertSee('Admin Satu')
            ->assertSee('Editor Dua')
            ->assertSee('Pemohon Tiga')
            ->assertSee('IPDS');
    }

    public function test_urut_berdasarkan_peran_lalu_nama(): void
    {
        User::factory()->create(['peran' => 'pimpinan', 'name' => 'Zulkifli']);
        User::factory()->create(['peran' => 'pemohon', 'name' => 'Budi']);
        User::factory()->create(['peran' => 'pemohon', 'name' => 'Ani']);
        User::factory()->create(['peran' => 'editor', 'name' => 'Rudi']);

        $urutan = $this->actingAs($this->admin(['name' => 'Zaki']))
            ->get('/admin/pengguna')
            ->viewData('pengguna')
            ->pluck('name')
            ->all();

        // pemohon -> editor -> admin -> pimpinan (urutan User::PERAN),
        // di dalam tiap peran diurut menurut nama.
        $this->assertSame(['Ani', 'Budi', 'Rudi', 'Zaki', 'Zulkifli'], $urutan);
    }

    // ---------- Aturan keamanan ----------

    public function test_peran_ngawur_ditolak(): void
    {
        $target = User::factory()->create(['peran' => 'pemohon']);

        $this->actingAs($this->admin())
            ->from('/admin/pengguna')
            ->patch(route('admin.pengguna.update', $target), [
                'peran' => 'superadmin',
                'tim' => 'IPDS',
            ])
            ->assertSessionHasErrors('peran');

        $this->assertSame('pemohon', $target->fresh()->peran);
    }

    public function test_admin_tidak_bisa_mengubah_perannya_sendiri(): void
    {
        // Dibuat dua admin supaya aturan "admin terakhir" tidak ikut menutupi.
        $this->admin();
        $saya = $this->admin();

        $this->actingAs($saya)
            ->from('/admin/pengguna')
            ->patch(route('admin.pengguna.update', $saya), [
                'peran' => 'pemohon',
                'tim' => null,
            ])
            ->assertSessionHasErrors('peran');

        $this->assertSame('admin', $saya->fresh()->peran);
    }

    public function test_admin_terakhir_tidak_bisa_diturunkan(): void
    {
        $satuSatunyaAdmin = $this->admin();
        $pimpinan = User::factory()->create(['peran' => 'pimpinan']);

        // Simulasikan pihak lain yang mencoba menurunkan admin terakhir.
        $this->actingAs($pimpinan);
        $this->app['auth']->setUser($pimpinan);

        $this->assertSame(1, User::where('peran', 'admin')->count());

        // Lewat controller langsung, supaya aturan (c) yang diuji — bukan
        // middleware role:admin yang lebih dulu menolak.
        $request = Request::create('/x', 'PATCH', [
            'peran' => 'pemohon',
            'tim' => null,
        ]);
        $request->setLaravelSession($this->app['session.store']);

        app(PenggunaController::class)->update($request, $satuSatunyaAdmin);

        $this->assertSame('admin', $satuSatunyaAdmin->fresh()->peran, 'Admin terakhir tidak boleh turun peran');
    }

    public function test_admin_boleh_diturunkan_kalau_masih_ada_admin_lain(): void
    {
        $saya = $this->admin();
        $adminLain = $this->admin();

        $this->actingAs($saya)
            ->from('/admin/pengguna')
            ->patch(route('admin.pengguna.update', $adminLain), [
                'peran' => 'editor',
                'tim' => null,
            ])
            ->assertSessionHas('sukses');

        $this->assertSame('editor', $adminLain->fresh()->peran);
    }

    public function test_mengubah_tim_admin_terakhir_tetap_boleh(): void
    {
        $saya = $this->admin();
        $adminLain = $this->admin(['tim' => null]);

        // Peran tetap admin, hanya tim yang diubah => tidak kena aturan (c).
        $this->actingAs($saya)
            ->from('/admin/pengguna')
            ->patch(route('admin.pengguna.update', $adminLain), [
                'peran' => 'admin',
                'tim' => 'Bagian Umum',
            ])
            ->assertSessionHas('sukses');

        $this->assertSame('Bagian Umum', $adminLain->fresh()->tim);
    }

    // ---------- Perubahan yang sah ----------

    public function test_mengubah_peran_dan_tim_pengguna_lain(): void
    {
        $target = User::factory()->create(['peran' => 'pemohon', 'tim' => null]);

        $this->actingAs($this->admin())
            ->from('/admin/pengguna')
            ->patch(route('admin.pengguna.update', $target), [
                'peran' => 'editor',
                'tim' => 'IPDS',
            ])
            ->assertRedirect('/admin/pengguna')
            ->assertSessionHas('sukses');

        $target->refresh();

        $this->assertSame('editor', $target->peran);
        $this->assertSame('IPDS', $target->tim);
    }

    public function test_tim_boleh_dikosongkan(): void
    {
        $target = User::factory()->create(['peran' => 'pemohon', 'tim' => 'IPDS']);

        $this->actingAs($this->admin())
            ->from('/admin/pengguna')
            ->patch(route('admin.pengguna.update', $target), ['peran' => 'pemohon', 'tim' => '']);

        $this->assertNull($target->fresh()->tim);
    }

    public function test_baris_akun_sendiri_tanpa_form(): void
    {
        $saya = $this->admin(['name' => 'Admin Aktif']);
        User::factory()->create(['peran' => 'pemohon', 'name' => 'Orang Lain']);

        $response = $this->actingAs($saya)->get('/admin/pengguna');

        $response->assertSee('Akun Anda')
            // Form ubah peran ada untuk orang lain, tidak untuk diri sendiri.
            ->assertDontSee('name="peran" id="peran_'.$saya->id.'"', false);
    }
}
