<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermintaanTest extends TestCase
{
    use RefreshDatabase;

    private function dataValid(array $ganti = []): array
    {
        return array_merge([
            'jenis' => 'konten_media_sosial',
            'kategori' => 'Infografis',
            'judul' => 'Infografis Inflasi Agustus',
            'platform' => 'Instagram',
            'tone' => 'terang',
            'deskripsi' => 'Menampilkan angka inflasi bulanan Kabupaten Luwu.',
            'tanggal_dibutuhkan' => now()->addDays(3)->toDateString(),
            'prioritas' => 'tinggi',
        ], $ganti);
    }

    private function buatPermintaan(User $user, array $ganti = []): Permintaan
    {
        return Permintaan::create(array_merge([
            'id_pemohon' => $user->id,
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

    public function test_tamu_ditolak(): void
    {
        $this->get('/permintaan')->assertRedirect('/login');
        $this->get('/permintaan/create')->assertRedirect('/login');
        $this->post('/permintaan', $this->dataValid())->assertRedirect('/login');
    }

    public function test_form_create_tampil(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/permintaan/create')
            ->assertOk()
            ->assertSee('Ajukan Permintaan Desain')
            ->assertSee('Konten Media Sosial');
    }

    public function test_store_menyimpan_permintaan(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $this->actingAs($pemohon)
            ->post('/permintaan', $this->dataValid())
            ->assertRedirect(route('permintaan.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('permintaan', [
            'id_pemohon' => $pemohon->id,
            'judul' => 'Infografis Inflasi Agustus',
            'platform' => 'Instagram',
            'status' => 'diajukan',
            'id_editor' => null,
        ]);

        $permintaan = Permintaan::firstOrFail();

        $this->assertTrue($permintaan->tanggal_permintaan->isToday());
        $this->assertSame(
            now()->addDays(3)->toDateString(),
            $permintaan->tanggal_dibutuhkan->toDateString()
        );
    }

    public function test_platform_dikosongkan_untuk_desain_non_konten(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/permintaan', $this->dataValid([
                'jenis' => 'desain_non_konten',
                'platform' => 'Instagram',
            ]))
            ->assertRedirect(route('permintaan.index'));

        $this->assertDatabaseHas('permintaan', [
            'jenis' => 'desain_non_konten',
            'platform' => null,
        ]);
    }

    public function test_validasi_menolak_input_salah(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/permintaan', $this->dataValid(['jenis' => 'ngawur']))
            ->assertSessionHasErrors('jenis');

        $this->actingAs($user)
            ->post('/permintaan', $this->dataValid(['tone' => 'pelangi']))
            ->assertSessionHasErrors('tone');

        $this->actingAs($user)
            ->post('/permintaan', $this->dataValid(['prioritas' => 'darurat']))
            ->assertSessionHasErrors('prioritas');

        $this->actingAs($user)
            ->post('/permintaan', $this->dataValid([
                'tanggal_dibutuhkan' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('tanggal_dibutuhkan');

        $this->actingAs($user)
            ->post('/permintaan', $this->dataValid(['judul' => str_repeat('a', 256)]))
            ->assertSessionHasErrors('judul');

        foreach (['kategori', 'judul', 'deskripsi'] as $wajib) {
            $this->actingAs($user)
                ->post('/permintaan', $this->dataValid([$wajib => '']))
                ->assertSessionHasErrors($wajib);
        }

        $this->assertDatabaseCount('permintaan', 0);
    }

    public function test_tanggal_hari_ini_diterima(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/permintaan', $this->dataValid([
                'tanggal_dibutuhkan' => now()->toDateString(),
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_tone_boleh_kosong(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/permintaan', $this->dataValid(['tone' => '']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('permintaan', ['tone' => null]);
    }

    public function test_index_hanya_menampilkan_milik_sendiri(): void
    {
        $saya = User::factory()->create();
        $orangLain = User::factory()->create();

        $punyaSaya = $this->buatPermintaan($saya, [
            'judul' => 'Piagam Penghargaan',
            'kategori' => 'Piagam',
            'status' => 'dikerjakan',
        ]);

        $this->buatPermintaan($orangLain, ['judul' => 'Banner Rahasia Orang Lain']);

        $this->actingAs($saya)
            ->get('/permintaan')
            ->assertOk()
            ->assertSee($punyaSaya->judul)
            ->assertSee('Dikerjakan')
            ->assertDontSee('Banner Rahasia Orang Lain');
    }

    public function test_index_kosong_saat_belum_ada_permintaan(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/permintaan')
            ->assertOk()
            ->assertSee('Belum ada permintaan');
    }

    public function test_index_urut_terbaru_di_atas(): void
    {
        $user = User::factory()->create();

        $lama = $this->buatPermintaan($user, ['judul' => 'Permintaan Lama']);
        $lama->forceFill(['created_at' => now()->subDay()])->save();

        $this->buatPermintaan($user, ['judul' => 'Permintaan Baru']);

        $this->actingAs($user)
            ->get('/permintaan')
            ->assertSeeInOrder(['Permintaan Baru', 'Permintaan Lama']);
    }

    public function test_dashboard_pemohon_punya_link_aktif(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('permintaan.create'))
            ->assertSee(route('permintaan.index'));
    }
}
