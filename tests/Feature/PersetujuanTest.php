<?php

namespace Tests\Feature;

use App\Models\KalenderKonten;
use App\Models\Permintaan;
use App\Models\Revisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersetujuanTest extends TestCase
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
            'status' => 'menunggu_persetujuan',
        ], $ganti));
    }

    public function test_show_hanya_untuk_pemilik(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, ['judul' => 'Banner Sensus']);

        // Tamu diperiksa lebih dulu; actingAs() di bawah menetap untuk
        // request berikutnya dalam satu metode tes.
        $this->get("/permintaan/{$permintaan->id}")->assertRedirect('/login');

        $this->actingAs($pemohon)
            ->get("/permintaan/{$permintaan->id}")
            ->assertOk()
            ->assertSee('Banner Sensus')
            ->assertSee('Deskripsi contoh.');

        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get("/permintaan/{$permintaan->id}")
            ->assertForbidden();
    }

    public function test_tombol_aksi_hanya_saat_menunggu_persetujuan(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $menunggu = $this->buatPermintaan($pemohon);
        $this->actingAs($pemohon)->get("/permintaan/{$menunggu->id}")
            ->assertSee('Setujui')
            ->assertSee('Kirim Catatan Revisi');

        $dikerjakan = $this->buatPermintaan($pemohon, ['status' => 'dikerjakan']);
        $this->actingAs($pemohon)->get("/permintaan/{$dikerjakan->id}")
            ->assertDontSee('Kirim Catatan Revisi');
    }

    public function test_setujui_menutup_siklus(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon);

        $this->actingAs($pemohon)
            ->from("/permintaan/{$permintaan->id}")
            ->patch("/permintaan/{$permintaan->id}/setujui")
            ->assertRedirect("/permintaan/{$permintaan->id}")
            ->assertSessionHas('sukses');

        $this->assertSame('selesai', $permintaan->fresh()->status);
    }

    public function test_setujui_ditolak_bila_status_belum_menunggu(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, ['status' => 'dikerjakan']);

        $this->actingAs($pemohon)
            ->patch("/permintaan/{$permintaan->id}/setujui")
            ->assertForbidden();

        $this->assertSame('dikerjakan', $permintaan->fresh()->status);
    }

    public function test_setujui_ditolak_bila_bukan_pemilik(): void
    {
        $permintaan = $this->buatPermintaan(User::factory()->create(['peran' => 'pemohon']));

        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->patch("/permintaan/{$permintaan->id}/setujui")
            ->assertForbidden();

        $this->assertSame('menunggu_persetujuan', $permintaan->fresh()->status);
    }

    public function test_minta_revisi_mengembalikan_ke_editor(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon);

        $this->actingAs($pemohon)
            ->from("/permintaan/{$permintaan->id}")
            ->post("/permintaan/{$permintaan->id}/revisi", [
                'catatan' => 'Tolong perbesar logo dan ganti warna latar.',
            ])
            ->assertRedirect("/permintaan/{$permintaan->id}")
            ->assertSessionHas('sukses');

        $this->assertSame('dikerjakan', $permintaan->fresh()->status);

        $this->assertDatabaseHas('revisi', [
            'id_permintaan' => $permintaan->id,
            'catatan' => 'Tolong perbesar logo dan ganti warna latar.',
        ]);
    }

    public function test_catatan_revisi_wajib_diisi(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon);

        $this->actingAs($pemohon)
            ->from("/permintaan/{$permintaan->id}")
            ->post("/permintaan/{$permintaan->id}/revisi", ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->assertDatabaseCount('revisi', 0);
        $this->assertSame('menunggu_persetujuan', $permintaan->fresh()->status);
    }

    public function test_revisi_tampil_di_halaman_pemohon_dan_editor(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan($pemohon, ['id_editor' => $editor->id]);

        Revisi::create([
            'id_permintaan' => $permintaan->id,
            'catatan' => 'Warna judul kurang kontras.',
        ]);

        $this->actingAs($pemohon)
            ->get("/permintaan/{$permintaan->id}")
            ->assertSee('Warna judul kurang kontras.');

        $this->actingAs($editor)
            ->get("/editor/tugas/{$permintaan->id}")
            ->assertOk()
            ->assertSee('Catatan Revisi dari Pemohon')
            ->assertSee('Warna judul kurang kontras.');
    }

    public function test_konten_medsos_selesai_masuk_kalender_otomatis(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, [
            'jenis' => 'konten_media_sosial',
            'platform' => 'Instagram',
            'tanggal_dibutuhkan' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($pemohon)->patch("/permintaan/{$permintaan->id}/setujui");

        $entri = KalenderKonten::firstOrFail();

        $this->assertSame($permintaan->id, $entri->id_permintaan);
        $this->assertSame('terjadwal', $entri->status_tayang);
        $this->assertSame(
            now()->addDays(5)->toDateString(),
            $entri->tanggal_tayang->toDateString()
        );
    }

    public function test_desain_non_konten_tidak_masuk_kalender(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, ['jenis' => 'desain_non_konten']);

        $this->actingAs($pemohon)->patch("/permintaan/{$permintaan->id}/setujui");

        $this->assertDatabaseCount('kalender_konten', 0);
    }

    public function test_entri_kalender_tidak_terduplikasi(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, ['jenis' => 'konten_media_sosial']);

        // Siklus disetujui, direvisi, lalu disetujui lagi.
        $this->actingAs($pemohon)->patch("/permintaan/{$permintaan->id}/setujui");
        $permintaan->update(['status' => 'menunggu_persetujuan']);
        $this->actingAs($pemohon)->patch("/permintaan/{$permintaan->id}/setujui");

        $this->assertDatabaseCount('kalender_konten', 1);
    }

    public function test_judul_di_daftar_menjadi_tautan_detail(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon);

        $this->actingAs($pemohon)
            ->get('/permintaan')
            ->assertOk()
            ->assertSee(route('permintaan.show', $permintaan));
    }
}
