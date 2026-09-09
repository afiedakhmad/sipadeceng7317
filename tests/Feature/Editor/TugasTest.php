<?php

namespace Tests\Feature\Editor;

use App\Models\HasilDesain;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TugasTest extends TestCase
{
    use RefreshDatabase;

    private function buatPermintaan(?User $editor = null, array $ganti = []): Permintaan
    {
        return Permintaan::create(array_merge([
            'id_pemohon' => User::factory()->create(['peran' => 'pemohon'])->id,
            'id_editor' => $editor?->id,
            'jenis' => 'desain_non_konten',
            'kategori' => 'Banner',
            'judul' => 'Judul Contoh',
            'deskripsi' => 'Deskripsi contoh.',
            'tanggal_permintaan' => now()->toDateString(),
            'tanggal_dibutuhkan' => now()->addWeek()->toDateString(),
            'prioritas' => 'sedang',
            'status' => 'dikerjakan',
        ], $ganti));
    }

    public function test_hanya_editor_yang_boleh_masuk(): void
    {
        $this->get('/editor/tugas')->assertRedirect('/login');

        foreach (['pemohon', 'admin', 'pimpinan'] as $peran) {
            $this->actingAs(User::factory()->create(['peran' => $peran]))
                ->get('/editor/tugas')
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['peran' => 'editor']))
            ->get('/editor/tugas')
            ->assertOk();
    }

    public function test_index_hanya_menampilkan_tugas_sendiri(): void
    {
        $saya = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan($saya, ['judul' => 'Tugas Saya']);
        $this->buatPermintaan($editorLain, ['judul' => 'Tugas Editor Lain']);
        $this->buatPermintaan(null, ['judul' => 'Belum Ditugaskan', 'status' => 'diajukan']);

        $this->actingAs($saya)
            ->get('/editor/tugas')
            ->assertOk()
            ->assertSee('Tugas Saya')
            ->assertDontSee('Tugas Editor Lain')
            ->assertDontSee('Belum Ditugaskan');
    }

    public function test_index_kosong_dan_urut_terbaru(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);

        $this->actingAs($editor)->get('/editor/tugas')
            ->assertOk()
            ->assertSee('Belum ada tugas desain');

        $lama = $this->buatPermintaan($editor, ['judul' => 'Tugas Lama']);
        $lama->forceFill(['created_at' => now()->subDay()])->save();

        $this->buatPermintaan($editor, ['judul' => 'Tugas Baru']);

        $this->actingAs($editor)->get('/editor/tugas')
            ->assertSeeInOrder(['Tugas Baru', 'Tugas Lama']);
    }

    public function test_show_hanya_untuk_pemilik_tugas(): void
    {
        $pemilik = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($pemilik, ['judul' => 'Desain Rahasia']);

        $this->actingAs($pemilik)
            ->get("/editor/tugas/{$permintaan->id}")
            ->assertOk()
            ->assertSee('Desain Rahasia')
            ->assertSee('Deskripsi contoh.');

        $this->actingAs($editorLain)
            ->get("/editor/tugas/{$permintaan->id}")
            ->assertForbidden();
    }

    public function test_show_menolak_permintaan_tanpa_editor(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(null, ['status' => 'diajukan']);

        $this->actingAs($editor)
            ->get("/editor/tugas/{$permintaan->id}")
            ->assertForbidden();
    }

    public function test_upload_menyimpan_berkas_dan_mengubah_status(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($editor);

        $this->actingAs($editor)
            ->from("/editor/tugas/{$permintaan->id}")
            ->post("/editor/tugas/{$permintaan->id}/hasil", [
                'berkas' => UploadedFile::fake()->image('desain.png'),
            ])
            ->assertRedirect("/editor/tugas/{$permintaan->id}")
            ->assertSessionHas('sukses');

        $hasil = HasilDesain::firstOrFail();

        $this->assertSame($permintaan->id, $hasil->id_permintaan);
        $this->assertSame(1, $hasil->versi);
        $this->assertTrue($hasil->tanggal_unggah->isToday());

        Storage::disk('public')->assertExists($hasil->berkas);
        $this->assertStringStartsWith('hasil-desain/', $hasil->berkas);

        $this->assertSame('menunggu_persetujuan', $permintaan->fresh()->status);
    }

    public function test_versi_bertambah_tiap_unggahan(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($editor);

        foreach (range(1, 3) as $ke) {
            $this->actingAs($editor)
                ->post("/editor/tugas/{$permintaan->id}/hasil", [
                    'berkas' => UploadedFile::fake()->image("desain-{$ke}.png"),
                ]);
        }

        $this->assertSame(
            [1, 2, 3],
            HasilDesain::orderBy('versi')->pluck('versi')->all()
        );
    }

    public function test_upload_ditolak_kalau_bukan_pemilik_tugas(): void
    {
        Storage::fake('public');

        $permintaan = $this->buatPermintaan(User::factory()->create(['peran' => 'editor']));

        $this->actingAs(User::factory()->create(['peran' => 'editor']))
            ->post("/editor/tugas/{$permintaan->id}/hasil", [
                'berkas' => UploadedFile::fake()->image('nakal.png'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('hasil_desain', 0);
        $this->assertSame('dikerjakan', $permintaan->fresh()->status);
    }

    public function test_validasi_berkas(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($editor);
        $url = "/editor/tugas/{$permintaan->id}/hasil";

        $this->actingAs($editor)->from($url)->post($url, [])
            ->assertSessionHasErrors('berkas');

        $this->actingAs($editor)->from($url)->post($url, [
            'berkas' => UploadedFile::fake()->create('virus.exe', 100),
        ])->assertSessionHasErrors('berkas');

        $this->actingAs($editor)->from($url)->post($url, [
            'berkas' => UploadedFile::fake()->create('besar.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('berkas');

        $this->assertDatabaseCount('hasil_desain', 0);
        $this->assertSame('dikerjakan', $permintaan->fresh()->status);
    }

    public function test_pdf_dan_batas_ukuran_diterima(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($editor);

        $this->actingAs($editor)
            ->post("/editor/tugas/{$permintaan->id}/hasil", [
                'berkas' => UploadedFile::fake()->create('desain.pdf', 5120, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('hasil_desain', 1);
    }

    public function test_show_menampilkan_riwayat_hasil_terbaru_di_atas(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($editor);

        foreach (range(1, 2) as $ke) {
            $this->actingAs($editor)->post("/editor/tugas/{$permintaan->id}/hasil", [
                'berkas' => UploadedFile::fake()->image("desain-{$ke}.png"),
            ]);
        }

        $this->actingAs($editor)
            ->get("/editor/tugas/{$permintaan->id}")
            ->assertOk()
            ->assertSeeInOrder(['Versi 2', 'Versi 1']);
    }

    public function test_dashboard_editor_punya_link_aktif(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'editor']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(route('editor.tugas.index'));
    }
}
