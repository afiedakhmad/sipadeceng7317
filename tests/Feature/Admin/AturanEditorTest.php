<?php

namespace Tests\Feature\Admin;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan alur: permintaan berstatus 'diajukan' tidak boleh punya id_editor.
 * Editor hanya melekat bersamaan dengan aksi Verifikasi.
 */
class AturanEditorTest extends TestCase
{
    use RefreshDatabase;

    private function buatPermintaan(array $ganti = []): Permintaan
    {
        return Permintaan::create(array_merge([
            'id_pemohon' => User::factory()->create(['peran' => 'pemohon'])->id,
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

    private function kirim(Permintaan $permintaan, array $data)
    {
        return $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->from('/admin/kelola-permintaan')
            ->put(route('admin.kelola.update', $permintaan), $data);
    }

    public function test_editor_ditolak_kalau_status_tetap_diajukan(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'diajukan', 'id_editor' => null]);

        // Inilah request yang dulu membuat data rusak.
        $this->kirim($permintaan, [
            'id_editor' => $editor->id,
            'status' => 'diajukan',
        ])->assertSessionHas('sukses');

        $this->assertNull(
            $permintaan->fresh()->id_editor,
            'Permintaan berstatus diajukan tidak boleh punya editor'
        );
    }

    public function test_verifikasi_tetap_bisa_menugaskan_editor(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'diajukan']);

        $this->kirim($permintaan, [
            'id_editor' => $editor->id,
            'status' => 'diverifikasi',
        ])->assertSessionHas('sukses');

        $permintaan->refresh();

        $this->assertSame('diverifikasi', $permintaan->status);
        $this->assertSame($editor->id, $permintaan->id_editor);
    }

    public function test_realokasi_editor_di_tengah_jalan_tetap_boleh(): void
    {
        $lama = User::factory()->create(['peran' => 'editor']);
        $baru = User::factory()->create(['peran' => 'editor']);

        $permintaan = $this->buatPermintaan(['status' => 'dikerjakan', 'id_editor' => $lama->id]);

        $this->kirim($permintaan, [
            'id_editor' => $baru->id,
            'status' => 'dikerjakan',
        ]);

        $this->assertSame($baru->id, $permintaan->fresh()->id_editor);
    }

    public function test_mengembalikan_ke_diajukan_melepas_editor(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'dikerjakan', 'id_editor' => $editor->id]);

        $response = $this->kirim($permintaan, [
            'id_editor' => $editor->id,
            'status' => 'diajukan',
        ]);

        $permintaan->refresh();

        $this->assertSame('diajukan', $permintaan->status);
        $this->assertNull($permintaan->id_editor);

        // Admin diberi tahu, bukan diam-diam.
        $response->assertSessionHas('sukses', fn (string $pesan) => str_contains($pesan, 'Penugasan editor dilepas'));
    }

    public function test_ubah_status_maju_tidak_menghapus_editor(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'dikerjakan', 'id_editor' => $editor->id]);

        $this->kirim($permintaan, [
            'id_editor' => $editor->id,
            'status' => 'menunggu_persetujuan',
        ]);

        $permintaan->refresh();

        $this->assertSame('menunggu_persetujuan', $permintaan->status);
        $this->assertSame($editor->id, $permintaan->id_editor);
    }

    public function test_tidak_ada_kombinasi_terlarang_setelah_semua_transisi(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'diajukan']);

        // Coba semua status sebagai tujuan, selalu sambil mengirim id_editor.
        foreach (array_keys(Permintaan::STATUS) as $tujuan) {
            $this->kirim($permintaan, ['id_editor' => $editor->id, 'status' => $tujuan]);

            $permintaan->refresh();

            if ($permintaan->status === 'diajukan') {
                $this->assertNull($permintaan->id_editor, 'Status diajukan tidak boleh punya editor');
            }
        }

        // Tidak ada satu baris pun yang melanggar aturan.
        $this->assertSame(
            0,
            Permintaan::where('status', 'diajukan')->whereNotNull('id_editor')->count()
        );
    }
}
