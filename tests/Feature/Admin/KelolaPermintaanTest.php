<?php

namespace Tests\Feature\Admin;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaPermintaanTest extends TestCase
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
            'tanggal_permintaan' => now()->toDateString(),
            'tanggal_dibutuhkan' => now()->addWeek()->toDateString(),
            'prioritas' => 'sedang',
            'status' => 'diajukan',
        ], $ganti));
    }

    public function test_hanya_admin_yang_boleh_masuk(): void
    {
        $this->get('/admin/kelola-permintaan')->assertRedirect('/login');

        foreach (['pemohon', 'editor', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/admin/kelola-permintaan')
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/admin/kelola-permintaan')
            ->assertOk();
    }

    public function test_index_menampilkan_semua_permintaan_lintas_pemohon(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $budi = User::factory()->create(['peran' => 'pemohon', 'name' => 'Budi Santoso']);
        $siti = User::factory()->create(['peran' => 'pemohon', 'name' => 'Siti Aminah']);
        $editor = User::factory()->create(['peran' => 'editor', 'name' => 'Rudi Editor']);

        $this->buatPermintaan($budi, ['judul' => 'Banner Sensus']);
        $this->buatPermintaan($siti, ['judul' => 'Infografis Inflasi', 'id_editor' => $editor->id]);

        $this->actingAs($admin)
            ->get('/admin/kelola-permintaan')
            ->assertOk()
            ->assertSee('Banner Sensus')
            ->assertSee('Infografis Inflasi')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertSee('Rudi Editor')
            // Placeholder dropdown penugasan (label diubah di Gelombang 4).
            ->assertSee('Tugaskan editor');
    }

    public function test_dropdown_hanya_berisi_user_berperan_editor(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']));

        User::factory()->create(['peran' => 'editor', 'name' => 'Editor Sah']);
        User::factory()->create(['peran' => 'pimpinan', 'name' => 'Pimpinan Bukan Editor']);

        $this->actingAs($admin)
            ->get('/admin/kelola-permintaan')
            ->assertSee('Editor Sah')
            ->assertDontSee('Pimpinan Bukan Editor');
    }

    public function test_index_urut_terbaru(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $lama = $this->buatPermintaan($pemohon, ['judul' => 'Permintaan Lama']);
        $lama->forceFill(['created_at' => now()->subDay()])->save();

        $this->buatPermintaan($pemohon, ['judul' => 'Permintaan Baru']);

        $this->actingAs($admin)
            ->get('/admin/kelola-permintaan')
            ->assertSeeInOrder(['Permintaan Baru', 'Permintaan Lama']);
    }

    public function test_filter_status(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $this->buatPermintaan($pemohon, ['judul' => 'Masih Diajukan', 'status' => 'diajukan']);
        $this->buatPermintaan($pemohon, ['judul' => 'Sudah Selesai', 'status' => 'selesai']);

        // Diperiksa lewat data tabel, bukan seluruh HTML: judul permintaan
        // berstatus 'diajukan' juga muncul di panel lonceng topbar, jadi
        // assertDontSee pada seluruh halaman akan menyesatkan.
        $tersaring = $this->actingAs($admin)
            ->get('/admin/kelola-permintaan?status=selesai')
            ->assertOk()
            ->viewData('permintaan')
            ->pluck('judul');

        $this->assertTrue($tersaring->contains('Sudah Selesai'));
        $this->assertFalse($tersaring->contains('Masih Diajukan'));

        // Status ngawur diabaikan, bukan error: semua data tetap tampil.
        $semua = $this->actingAs($admin)
            ->get('/admin/kelola-permintaan?status=ngawur')
            ->assertOk()
            ->viewData('permintaan')
            ->pluck('judul');

        $this->assertTrue($semua->contains('Sudah Selesai'));
        $this->assertTrue($semua->contains('Masih Diajukan'));
    }

    public function test_admin_menugaskan_editor_dan_mengubah_status(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']));

        $this->actingAs($admin)
            ->from('/admin/kelola-permintaan')
            ->put("/admin/kelola-permintaan/{$permintaan->id}", [
                'id_editor' => $editor->id,
                'status' => 'dikerjakan',
            ])
            ->assertRedirect('/admin/kelola-permintaan')
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('permintaan', [
            'id' => $permintaan->id,
            'id_editor' => $editor->id,
            'status' => 'dikerjakan',
        ]);
    }

    public function test_penugasan_editor_bisa_dibatalkan(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(
            User::factory()->create(['peran' => 'pemohon']),
            ['id_editor' => $editor->id, 'status' => 'dikerjakan']
        );

        $this->actingAs($admin)
            ->from('/admin/kelola-permintaan')
            ->put("/admin/kelola-permintaan/{$permintaan->id}", [
                'id_editor' => '',
                'status' => 'diajukan',
            ])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('permintaan', [
            'id' => $permintaan->id,
            'id_editor' => null,
            'status' => 'diajukan',
        ]);
    }

    public function test_filter_dipertahankan_setelah_simpan(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $permintaan = $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']));

        $this->actingAs($admin)
            ->from('/admin/kelola-permintaan?status=diajukan')
            ->put("/admin/kelola-permintaan/{$permintaan->id}", ['status' => 'diverifikasi'])
            ->assertRedirect('/admin/kelola-permintaan?status=diajukan');
    }

    public function test_validasi_update(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);
        $permintaan = $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']));

        $this->actingAs($admin)
            ->from('/admin/kelola-permintaan')
            ->put("/admin/kelola-permintaan/{$permintaan->id}", ['status' => 'ngawur'])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from('/admin/kelola-permintaan')
            ->put("/admin/kelola-permintaan/{$permintaan->id}", [])
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from('/admin/kelola-permintaan')
            ->put("/admin/kelola-permintaan/{$permintaan->id}", [
                'id_editor' => 99999,
                'status' => 'dikerjakan',
            ])
            ->assertSessionHasErrors('id_editor');

        $this->assertDatabaseHas('permintaan', [
            'id' => $permintaan->id,
            'status' => 'diajukan',
            'id_editor' => null,
        ]);
    }

    public function test_non_admin_tidak_bisa_update(): void
    {
        $permintaan = $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']));

        $this->actingAs(User::factory()->create(['peran' => 'editor']))
            ->put("/admin/kelola-permintaan/{$permintaan->id}", ['status' => 'selesai'])
            ->assertForbidden();

        $this->assertDatabaseHas('permintaan', [
            'id' => $permintaan->id,
            'status' => 'diajukan',
        ]);
    }

    public function test_id_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->put('/admin/kelola-permintaan/99999', ['status' => 'selesai'])
            ->assertNotFound();
    }

    public function test_dashboard_admin_punya_link_aktif(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('admin.kelola.index'));
    }
}
