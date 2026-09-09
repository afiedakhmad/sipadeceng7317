<?php

namespace Tests\Feature;

use App\Models\AsetRepositori;
use App\Models\KalenderKonten;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RepositoriKalenderTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Repositori aset ----------

    public function test_akses_repositori_terbatas_admin_dan_editor(): void
    {
        $this->get('/repositori')->assertRedirect('/login');

        foreach (['pemohon', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/repositori')
                ->assertForbidden();
        }

        foreach (['admin', 'editor'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/repositori')
                ->assertOk();
        }
    }

    public function test_unggah_aset(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->from('/repositori')
            ->post('/repositori', [
                'nama' => 'Logo BPS Luwu',
                'kategori' => 'logo',
                'berkas' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect('/repositori')
            ->assertSessionHas('sukses');

        $aset = AsetRepositori::firstOrFail();

        $this->assertSame('Logo BPS Luwu', $aset->nama);
        $this->assertSame(now()->year, $aset->tahun);
        $this->assertSame(AsetRepositori::BULAN[now()->month], $aset->bulan);
        $this->assertStringStartsWith('repositori/', $aset->berkas);

        Storage::disk('public')->assertExists($aset->berkas);
    }

    public function test_validasi_unggah_aset(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)->from('/repositori')->post('/repositori', [])
            ->assertSessionHasErrors(['nama', 'kategori', 'berkas']);

        $this->actingAs($admin)->from('/repositori')->post('/repositori', [
            'nama' => 'Uji', 'kategori' => 'lain',
            'berkas' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors('berkas');

        $this->actingAs($admin)->from('/repositori')->post('/repositori', [
            'nama' => 'Uji', 'kategori' => 'lain',
            'berkas' => UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('berkas');

        $this->assertDatabaseCount('aset_repositori', 0);
    }

    public function test_hapus_aset_beserta_berkas(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create(['peran' => 'editor']);

        $this->actingAs($editor)->post('/repositori', [
            'nama' => 'Template Cover',
            'kategori' => 'template',
            'berkas' => UploadedFile::fake()->image('cover.png'),
        ]);

        $aset = AsetRepositori::firstOrFail();
        Storage::disk('public')->assertExists($aset->berkas);

        $this->actingAs($editor)
            ->from('/repositori')
            ->delete("/repositori/{$aset->id}")
            ->assertRedirect('/repositori')
            ->assertSessionHas('sukses');

        $this->assertDatabaseCount('aset_repositori', 0);
        Storage::disk('public')->assertMissing($aset->berkas);
    }

    public function test_pemohon_tidak_bisa_menghapus_aset(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create(['peran' => 'admin']))->post('/repositori', [
            'nama' => 'Aset', 'kategori' => 'logo',
            'berkas' => UploadedFile::fake()->image('a.png'),
        ]);

        $aset = AsetRepositori::firstOrFail();

        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->delete("/repositori/{$aset->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('aset_repositori', 1);
    }

    public function test_daftar_aset_tampil(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['peran' => 'admin']);

        $this->actingAs($admin)->get('/repositori')->assertSee('Belum ada aset');

        $this->actingAs($admin)->post('/repositori', [
            'nama' => 'Piagam Template',
            'kategori' => 'template',
            'berkas' => UploadedFile::fake()->create('piagam.pdf', 100, 'application/pdf'),
        ]);

        $this->actingAs($admin)->get('/repositori')
            ->assertSee('Piagam Template')
            ->assertSee('template')
            // Periode kini ditampilkan pendek ("Agu 2026"), bukan nama bulan penuh.
            ->assertSee(mb_substr(AsetRepositori::BULAN[now()->month], 0, 3).' '.now()->year);
    }

    // ---------- Kalender konten ----------

    public function test_kalender_terbuka_untuk_user_login(): void
    {
        $this->get('/kalender')->assertRedirect('/login');

        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/kalender')
            ->assertOk()
            ->assertSee('Belum ada konten terjadwal');
    }

    public function test_kalender_menampilkan_entri_urut_tanggal(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $buat = function (string $judul, int $tambahHari) use ($pemohon) {
            $permintaan = Permintaan::create([
                'id_pemohon' => $pemohon->id,
                'jenis' => 'konten_media_sosial',
                'kategori' => 'Infografis',
                'judul' => $judul,
                'platform' => 'Instagram',
                'deskripsi' => 'x',
                'tanggal_permintaan' => now()->toDateString(),
                'tanggal_dibutuhkan' => now()->addDays($tambahHari)->toDateString(),
                'prioritas' => 'sedang',
                'status' => 'selesai',
            ]);

            KalenderKonten::create([
                'id_permintaan' => $permintaan->id,
                'tanggal_tayang' => now()->addDays($tambahHari)->toDateString(),
                'status_tayang' => 'terjadwal',
            ]);
        };

        $buat('Konten Nanti', 20);
        $buat('Konten Segera', 2);

        $this->actingAs($pemohon)
            ->get('/kalender')
            ->assertOk()
            ->assertSeeInOrder(['Konten Segera', 'Konten Nanti'])
            ->assertSee('Terjadwal')
            ->assertSee('Instagram');
    }

    // ---------- Sidebar & dashboard ----------

    public function test_menu_sidebar_repositori_dan_kalender(): void
    {
        $admin = $this->actingAs(User::factory()->create(['peran' => 'admin']))->get('/dashboard');
        $admin->assertSee(route('repositori.index'));
        $admin->assertSee(route('kalender.index'));

        $editor = $this->actingAs(User::factory()->create(['peran' => 'editor']))->get('/dashboard');
        $editor->assertSee(route('repositori.index'));
        $editor->assertDontSee(route('kalender.index'));

        $pemohon = $this->actingAs(User::factory()->create(['peran' => 'pemohon']))->get('/dashboard');
        $pemohon->assertSee(route('kalender.index'));
        $pemohon->assertDontSee(route('repositori.index'));
    }
}
