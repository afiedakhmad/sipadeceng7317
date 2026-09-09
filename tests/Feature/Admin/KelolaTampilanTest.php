<?php

namespace Tests\Feature\Admin;

use App\Models\HasilDesain;
use App\Models\Permintaan;
use App\Models\Revisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KelolaTampilanTest extends TestCase
{
    use RefreshDatabase;

    private function buatPermintaan(array $ganti = []): Permintaan
    {
        return Permintaan::create(array_merge([
            'id_pemohon' => User::factory()->create(['peran' => 'pemohon', 'tim' => 'IPDS'])->id,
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

    private function admin(): User
    {
        return User::factory()->create(['peran' => 'admin']);
    }

    // ---------- Filter bar ----------

    public function test_hitungan_menampilkan_x_dari_y(): void
    {
        $this->buatPermintaan(['status' => 'diajukan']);
        $this->buatPermintaan(['status' => 'selesai']);
        $this->buatPermintaan(['status' => 'selesai']);

        $response = $this->actingAs($this->admin())->get('/admin/kelola-permintaan?status=selesai');

        $this->assertSame(2, $response->viewData('jumlahTampil'));
        $this->assertSame(3, $response->viewData('totalSemua'));

        $response->assertSee('Menampilkan 2 dari 3 permintaan');
    }

    public function test_filter_prioritas_dan_jenis(): void
    {
        $this->buatPermintaan(['judul' => 'Prioritas Tinggi', 'prioritas' => 'tinggi']);
        $this->buatPermintaan(['judul' => 'Prioritas Rendah', 'prioritas' => 'rendah']);
        $this->buatPermintaan(['judul' => 'Konten Medsos', 'jenis' => 'konten_media_sosial']);

        $admin = $this->admin();

        // Diperiksa lewat data tabel: judul permintaan berstatus 'diajukan'
        // juga muncul di panel lonceng topbar, sehingga assertDontSee pada
        // seluruh HTML halaman bukan ukuran yang tepat untuk filter tabel.
        $tinggi = $this->actingAs($admin)->get('/admin/kelola-permintaan?prioritas=tinggi')
            ->viewData('permintaan')->pluck('judul');

        $this->assertTrue($tinggi->contains('Prioritas Tinggi'));
        $this->assertFalse($tinggi->contains('Prioritas Rendah'));

        $medsos = $this->actingAs($admin)->get('/admin/kelola-permintaan?jenis=konten_media_sosial')
            ->viewData('permintaan')->pluck('judul');

        $this->assertTrue($medsos->contains('Konten Medsos'));
        $this->assertFalse($medsos->contains('Prioritas Rendah'));
    }

    public function test_filter_gabungan_dan_nilai_ngawur_diabaikan(): void
    {
        $this->buatPermintaan(['judul' => 'Cocok', 'status' => 'dikerjakan', 'prioritas' => 'tinggi']);
        $this->buatPermintaan(['judul' => 'Tidak Cocok', 'status' => 'dikerjakan', 'prioritas' => 'rendah']);

        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/kelola-permintaan?status=dikerjakan&prioritas=tinggi')
            ->assertSee('Cocok')
            ->assertDontSee('Tidak Cocok');

        // Nilai asing diabaikan => semua tampil, bukan error/kosong.
        $response = $this->actingAs($admin)->get('/admin/kelola-permintaan?status=ngawur&prioritas=ngawur&jenis=ngawur');

        $response->assertOk();
        $this->assertNull($response->viewData('status'));
        $this->assertSame(2, $response->viewData('jumlahTampil'));
    }

    // ---------- Kolom editor & aksi ----------

    public function test_dropdown_editor_hanya_untuk_status_diajukan(): void
    {
        $editor = User::factory()->create(['peran' => 'editor', 'name' => 'Rudi Editor']);

        $diajukan = $this->buatPermintaan(['status' => 'diajukan']);

        $this->actingAs($this->admin())->get('/admin/kelola-permintaan')
            ->assertSee('name="id_editor"', false)
            ->assertSee('form="form-'.$diajukan->id.'"', false)
            ->assertSee('Verifikasi');

        // Sudah lewat tahap diajukan => nama editor jadi teks biasa.
        $diajukan->update(['status' => 'dikerjakan', 'id_editor' => $editor->id]);

        $this->actingAs($this->admin())->get('/admin/kelola-permintaan')
            ->assertSee('Rudi Editor')
            ->assertDontSee('name="id_editor" form=', false)
            ->assertDontSee('Verifikasi');
    }

    public function test_tidak_ada_tombol_setujui_untuk_admin(): void
    {
        $this->buatPermintaan(['status' => 'menunggu_persetujuan']);

        // Persetujuan hasil adalah wewenang pemohon, bukan admin.
        $this->actingAs($this->admin())->get('/admin/kelola-permintaan')
            ->assertDontSee('Setujui Tayang')
            ->assertDontSee('Setujui Hasil');
    }

    public function test_tombol_verifikasi_menugaskan_editor_sekaligus(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'diajukan']);

        $this->actingAs($this->admin())
            ->from('/admin/kelola-permintaan')
            ->put(route('admin.kelola.update', $permintaan), [
                'id_editor' => $editor->id,
                'status' => 'diverifikasi',
            ])
            ->assertRedirect('/admin/kelola-permintaan')
            ->assertSessionHas('sukses');

        $permintaan->refresh();

        $this->assertSame('diverifikasi', $permintaan->status);
        $this->assertSame($editor->id, $permintaan->id_editor);
    }

    public function test_ubah_status_tidak_menghapus_editor(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'dikerjakan', 'id_editor' => $editor->id]);

        // Baris non-diajukan mengirim id_editor sebagai hidden field. Kalau
        // hidden itu hilang, controller akan mengosongkan penugasan editor.
        $this->actingAs($this->admin())
            ->from('/admin/kelola-permintaan')
            ->put(route('admin.kelola.update', $permintaan), [
                'id_editor' => $permintaan->id_editor,
                'status' => 'menunggu_persetujuan',
            ]);

        $permintaan->refresh();

        $this->assertSame('menunggu_persetujuan', $permintaan->status);
        $this->assertSame($editor->id, $permintaan->id_editor, 'Editor tidak boleh hilang saat status diubah');
    }

    public function test_hidden_id_editor_ada_di_markup(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['status' => 'dikerjakan', 'id_editor' => $editor->id]);

        $this->actingAs($this->admin())->get('/admin/kelola-permintaan')
            ->assertSee('<input type="hidden" name="id_editor" value="'.$permintaan->id_editor.'">', false);
    }

    public function test_kolom_pemohon_menampilkan_tim(): void
    {
        $this->buatPermintaan();

        $this->actingAs($this->admin())->get('/admin/kelola-permintaan')
            ->assertSee('IPDS')
            ->assertSee('class="sub"', false);
    }

    // ---------- Halaman editor ----------

    public function test_filter_status_editor_tetap_terbatas_tugas_sendiri(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan(['id_editor' => $editor->id, 'judul' => 'Tugas Saya', 'status' => 'dikerjakan']);
        $this->buatPermintaan(['id_editor' => $editor->id, 'judul' => 'Tugas Selesai', 'status' => 'selesai']);
        $this->buatPermintaan(['id_editor' => $editorLain->id, 'judul' => 'Tugas Editor Lain', 'status' => 'dikerjakan']);

        $response = $this->actingAs($editor)->get('/editor/tugas?status=dikerjakan');

        $response->assertSee('Tugas Saya')
            ->assertDontSee('Tugas Selesai')
            ->assertDontSee('Tugas Editor Lain')
            ->assertSee('Menampilkan 1 dari 2 tugas');

        $this->assertSame(2, $response->viewData('totalSemua'));
    }

    public function test_tombol_aksi_editor_sesuai_status(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan(['id_editor' => $editor->id, 'status' => 'dikerjakan']);

        $this->actingAs($editor)->get('/editor/tugas')->assertSee('Upload Hasil');

        Permintaan::query()->update(['status' => 'selesai']);

        $this->actingAs($editor)->get('/editor/tugas')
            ->assertSee('Detail')
            ->assertDontSee('Upload Hasil');
    }

    public function test_versi_berikutnya_tampil_sebagai_info(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['id_editor' => $editor->id, 'status' => 'dikerjakan']);

        $response = $this->actingAs($editor)->get(route('editor.tugas.show', $permintaan));

        $this->assertSame(1, $response->viewData('versiBerikutnya'));
        $response->assertSee('Versi 1');

        HasilDesain::create([
            'id_permintaan' => $permintaan->id,
            'berkas' => 'hasil-desain/contoh.png',
            'versi' => 1,
            'tanggal_unggah' => now(),
        ]);

        $response = $this->actingAs($editor)->get(route('editor.tugas.show', $permintaan));

        $this->assertSame(2, $response->viewData('versiBerikutnya'));
        $response->assertSee('Versi 2');

        // Nomor versi hanya info, tidak boleh jadi input yang bisa diubah.
        $response->assertDontSee('name="versi"', false);
    }

    public function test_catatan_revisi_tampil_sebagai_daftar(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['id_editor' => $editor->id, 'status' => 'dikerjakan']);

        Revisi::create([
            'id_permintaan' => $permintaan->id,
            'catatan' => 'Logo kurang besar.',
        ]);

        $this->actingAs($editor)->get(route('editor.tugas.show', $permintaan))
            ->assertSee('Catatan Revisi dari Pemohon')
            ->assertSee('Logo kurang besar.')
            ->assertSee('class="note"', false);
    }

    public function test_upload_hasil_masih_berfungsi_setelah_dipoles(): void
    {
        Storage::fake('public');

        $editor = User::factory()->create(['peran' => 'editor']);
        $permintaan = $this->buatPermintaan(['id_editor' => $editor->id, 'status' => 'dikerjakan']);

        $this->actingAs($editor)
            ->from(route('editor.tugas.show', $permintaan))
            ->post(route('editor.tugas.upload', $permintaan), [
                'berkas' => UploadedFile::fake()->image('desain.png'),
            ])
            ->assertSessionHas('sukses');

        $this->assertSame(1, HasilDesain::firstOrFail()->versi);
        $this->assertSame('menunggu_persetujuan', $permintaan->fresh()->status);
    }
}
