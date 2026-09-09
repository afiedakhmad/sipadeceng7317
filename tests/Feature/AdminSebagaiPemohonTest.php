<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use App\View\Composers\NavigasiComposer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin (Ketua Tim Humas) juga pegawai, jadi ia boleh mengajukan permintaan
 * desain untuk timnya sendiri — tanpa kehilangan wewenang mengelola.
 */
class AdminSebagaiPemohonTest extends TestCase
{
    use RefreshDatabase;

    private function buatPermintaan(User $pemohon, array $ganti = []): Permintaan
    {
        return Permintaan::create(array_merge([
            'id_pemohon' => $pemohon->id,
            'jenis' => 'desain_non_konten',
            'kategori' => 'Banner',
            'judul' => 'Judul Contoh',
            'deskripsi' => 'Deskripsi contoh.',
            'tanggal_permintaan' => today()->toDateString(),
            'tanggal_dibutuhkan' => today()->addWeek()->toDateString(),
            'prioritas' => 'sedang',
            'status' => 'diajukan',
        ], $ganti));
    }

    private function dataNavigasi(User $user): array
    {
        $this->actingAs($user);

        $view = view('layouts.toast');
        (new NavigasiComposer)->compose($view);

        return $view->getData();
    }

    // ---------- Akses route ----------

    public function test_admin_boleh_membuka_dan_mengirim_permintaan(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)->get('/permintaan')->assertOk();
        $this->actingAs($admin)->get('/permintaan/create')->assertOk();

        $this->actingAs($admin)->post('/permintaan', [
            'jenis' => 'desain_non_konten',
            'kategori' => 'Banner',
            'judul' => 'Banner Rapat Tim Humas',
            'deskripsi' => 'Untuk kebutuhan internal tim.',
            'tanggal_dibutuhkan' => today()->addDays(5)->toDateString(),
            'prioritas' => 'sedang',
        ])->assertRedirect(route('permintaan.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('permintaan', [
            'id_pemohon' => $admin->id,
            'judul' => 'Banner Rapat Tim Humas',
            'status' => 'diajukan',
        ]);
    }

    public function test_editor_dan_pimpinan_tetap_ditolak(): void
    {
        foreach (['editor', 'pimpinan'] as $peran) {
            $pengguna = User::factory()->create(['peran' => $peran]);

            $this->actingAs($pengguna)->get('/permintaan')->assertForbidden();
            $this->actingAs($pengguna)->get('/permintaan/create')->assertForbidden();
            $this->actingAs($pengguna)->post('/permintaan', [])->assertForbidden();
        }
    }

    // ---------- Pembatasan data ----------

    public function test_permintaan_saya_admin_hanya_miliknya_sendiri(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $pemohonLain = User::factory()->create(['peran' => 'pemohon']);

        $this->buatPermintaan($admin, ['judul' => 'Punya Admin']);
        $this->buatPermintaan($pemohonLain, ['judul' => 'Punya Pegawai Lain']);

        $daftar = $this->actingAs($admin)->get('/permintaan')
            ->assertOk()
            ->viewData('permintaan')
            ->pluck('judul');

        // Halaman ini bukan pengganti Kelola Permintaan.
        $this->assertSame(['Punya Admin'], $daftar->all());
    }

    public function test_permintaan_admin_tetap_muncul_di_kelola(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->buatPermintaan($admin, ['judul' => 'Punya Admin']);

        $this->assertTrue(
            $this->actingAs($admin)->get('/admin/kelola-permintaan')
                ->viewData('permintaan')
                ->pluck('judul')
                ->contains('Punya Admin')
        );
    }

    public function test_admin_tidak_bisa_melihat_detail_milik_orang_lain(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $milikOrangLain = $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']));

        $this->actingAs($admin)
            ->get(route('permintaan.show', $milikOrangLain))
            ->assertForbidden();
    }

    // ---------- Sidebar ----------

    public function test_menu_admin_lengkap_dan_urut(): void
    {
        $html = $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Ajukan Permintaan', $html);
        $this->assertStringContainsString('Permintaan Saya', $html);

        // Urutan di kelompok PERMINTAAN: Ajukan -> Permintaan Saya -> Kelola.
        $this->assertLessThan(
            strpos($html, 'Permintaan Saya'),
            strpos($html, 'Ajukan Permintaan')
        );
        $this->assertLessThan(
            strpos($html, 'Kelola Permintaan'),
            strpos($html, 'Permintaan Saya')
        );

        // Menu editor tidak boleh ikut muncul.
        $this->assertStringNotContainsString('Tugas Desain Saya', $html);
    }

    public function test_editor_tidak_melihat_menu_ajukan(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'editor']))
            ->get('/dashboard')
            ->assertDontSee(route('permintaan.create'))
            ->assertDontSee(route('permintaan.index'));
    }

    // ---------- Efek samping ----------

    public function test_permintaan_admin_sendiri_masuk_lonceng_verifikasi(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->buatPermintaan($admin, ['judul' => 'Banner Tim Humas']);

        $data = $this->dataNavigasi($admin);

        // Ini memang disengaja: admin tetap harus memverifikasi, termasuk
        // permintaannya sendiri.
        $this->assertSame(1, $data['notifJumlah']);
        $this->assertSame(['Banner Tim Humas'], $data['notifItem']->pluck('judul')->all());
    }

    public function test_admin_bisa_memverifikasi_permintaannya_sendiri(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($admin);

        $this->actingAs($admin)
            ->from('/admin/kelola-permintaan')
            ->put(route('admin.kelola.update', $permintaan), [
                'id_editor' => $editor->id,
                'status' => 'diverifikasi',
            ])
            ->assertSessionHas('sukses');

        $permintaan->refresh();

        $this->assertSame('diverifikasi', $permintaan->status);
        $this->assertSame($editor->id, $permintaan->id_editor);
    }

    public function test_admin_bisa_menyetujui_hasil_permintaannya_sendiri(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $permintaan = $this->buatPermintaan($admin, ['status' => 'menunggu_persetujuan']);

        // Di halaman ini admin berperan sebagai pemohon, jadi tombolnya tampil.
        $this->actingAs($admin)->get('/permintaan')
            ->assertSee('Setujui Hasil')
            ->assertSee('Minta Revisi');

        $this->actingAs($admin)
            ->from('/permintaan')
            ->patch(route('permintaan.setujui', $permintaan))
            ->assertSessionHas('sukses');

        $this->assertSame('selesai', $permintaan->fresh()->status);
    }

    public function test_admin_bisa_meminta_revisi_permintaannya_sendiri(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $permintaan = $this->buatPermintaan($admin, ['status' => 'menunggu_persetujuan']);

        $this->actingAs($admin)
            ->from('/permintaan')
            ->post(route('permintaan.revisi', $permintaan), ['catatan' => 'Logo kurang besar.'])
            ->assertSessionHas('sukses');

        $this->assertSame('dikerjakan', $permintaan->fresh()->status);
        $this->assertDatabaseHas('revisi', ['catatan' => 'Logo kurang besar.']);
    }

    public function test_dashboard_admin_tetap_skala_sistem(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->buatPermintaan($admin, ['judul' => 'Punya Admin']);
        $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']), ['judul' => 'Punya Orang Lain']);

        $response = $this->actingAs($admin)->get('/dashboard')->assertOk();

        // Dashboard admin tidak ikut menyempit jadi "punya saya saja".
        $this->assertSame(2, $response->viewData('jumlahPerStatus')['diajukan']);
        $response->assertSee('Punya Orang Lain');
    }
}
