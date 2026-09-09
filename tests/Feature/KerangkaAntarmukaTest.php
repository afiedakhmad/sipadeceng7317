<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use App\View\Composers\NavigasiComposer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KerangkaAntarmukaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Jalankan view composer untuk user tertentu lalu kembalikan datanya.
     *
     * Dipakai karena data composer menempel di view 'layouts.app' (view
     * bersarang), bukan di view halaman — jadi tidak terbaca lewat viewData().
     */
    private function dataNavigasi(User $user): array
    {
        $this->actingAs($user);

        $view = view('layouts.toast');
        (new NavigasiComposer)->compose($view);

        return $view->getData();
    }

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

    // ---------- Sidebar: pengelompokan & badge ----------

    public function test_label_kelompok_hanya_muncul_kalau_ada_isinya(): void
    {
        // Pemohon: punya Dashboard (Pemantauan), Ajukan/Permintaan Saya
        // (Permintaan), dan Kalender (Pengaturan).
        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/dashboard')
            ->assertSee('Pemantauan')
            ->assertSee('Permintaan')
            ->assertSee('Pengaturan');

        // Pimpinan: tidak punya satu pun menu di kelompok Permintaan,
        // jadi label kelompoknya tidak boleh ikut tampil.
        $html = $this->actingAs(User::factory()->create(['peran' => 'pimpinan']))
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('sb-group-label">Pemantauan', $html);
        $this->assertStringContainsString('sb-group-label">Pengaturan', $html);
        $this->assertStringNotContainsString('sb-group-label">Permintaan', $html);
    }

    public function test_badge_menu_admin_dan_editor(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan(['status' => 'diajukan']);
        $this->buatPermintaan(['status' => 'diajukan']);
        $this->buatPermintaan(['status' => 'dikerjakan', 'id_editor' => $editor->id]);

        $admin = User::factory()->create(['peran' => 'admin']);

        $this->assertSame(2, $this->dataNavigasi($admin)['badgeKelola']);
        $this->actingAs($admin)->get('/dashboard')->assertSee('<span class="sb-badge">2</span>', false);

        $this->assertSame(1, $this->dataNavigasi($editor)['badgeTugas']);
    }

    public function test_badge_disembunyikan_saat_nol(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->assertSame(0, $this->dataNavigasi($admin)['badgeKelola']);
        $this->actingAs($admin)->get('/dashboard')->assertDontSee('sb-badge', false);
    }

    // ---------- Sidebar ciut ----------

    public function test_status_ciut_diingat_lewat_localstorage(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/dashboard')
            ->assertSee("localStorage.getItem('sidebarCiut')", false)
            ->assertSee('sidebarCiut', false)
            ->assertSee('sidebar-ciut', false);
    }

    // ---------- Lonceng notifikasi ----------

    public function test_lonceng_admin_berisi_permintaan_diajukan(): void
    {
        $this->buatPermintaan(['judul' => 'Perlu Diverifikasi', 'status' => 'diajukan']);
        $this->buatPermintaan(['judul' => 'Sudah Kelar', 'status' => 'selesai']);

        $data = $this->dataNavigasi(User::factory()->create(['peran' => 'admin']));

        $this->assertSame(1, $data['notifJumlah']);
        $this->assertSame(['Perlu Diverifikasi'], $data['notifItem']->pluck('judul')->all());
    }

    public function test_lonceng_editor_hanya_tugas_sendiri(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan(['judul' => 'Tugas Saya', 'status' => 'dikerjakan', 'id_editor' => $editor->id]);
        $this->buatPermintaan(['judul' => 'Tugas Orang Lain', 'status' => 'dikerjakan', 'id_editor' => $editorLain->id]);

        $data = $this->dataNavigasi($editor);

        $this->assertSame(1, $data['notifJumlah']);
        $this->assertSame(['Tugas Saya'], $data['notifItem']->pluck('judul')->all());
    }

    public function test_lonceng_pemohon_hanya_yang_menunggu_persetujuan(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $this->buatPermintaan(['id_pemohon' => $pemohon->id, 'judul' => 'Tunggu Saya', 'status' => 'menunggu_persetujuan']);
        $this->buatPermintaan(['id_pemohon' => $pemohon->id, 'judul' => 'Masih Digarap', 'status' => 'dikerjakan']);

        $data = $this->dataNavigasi($pemohon);

        $this->assertSame(1, $data['notifJumlah']);
        $this->assertSame(['Tunggu Saya'], $data['notifItem']->pluck('judul')->all());
    }

    public function test_lonceng_dibatasi_lima_item(): void
    {
        foreach (range(1, 8) as $ke) {
            $this->buatPermintaan(['judul' => "Antre {$ke}", 'status' => 'diajukan']);
        }

        $data = $this->dataNavigasi(User::factory()->create(['peran' => 'admin']));

        // Jumlah tetap menghitung semuanya, tapi daftarnya dibatasi lima.
        $this->assertSame(8, $data['notifJumlah']);
        $this->assertCount(5, $data['notifItem']);
    }

    public function test_lonceng_disembunyikan_untuk_pimpinan(): void
    {
        $this->buatPermintaan(['status' => 'diajukan']);

        $this->actingAs(User::factory()->create(['peran' => 'pimpinan']))
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('aria-label="Notifikasi"', false);
    }

    public function test_pesan_ramah_saat_tidak_ada_notifikasi(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/dashboard')
            ->assertSee('Tidak ada yang perlu ditindaklanjuti.');
    }

    // ---------- Pencarian ----------

    public function test_kotak_cari_mengarah_ke_halaman_sesuai_peran(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'admin']))->get('/dashboard')
            ->assertSee('action="'.route('admin.kelola.index').'"', false);

        $this->actingAs(User::factory()->create(['peran' => 'editor']))->get('/dashboard')
            ->assertSee('action="'.route('editor.tugas.index').'"', false);

        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))->get('/dashboard')
            ->assertSee('action="'.route('permintaan.index').'"', false);

        // Pimpinan tidak punya halaman daftar permintaan, kotak cari disembunyikan.
        $this->actingAs(User::factory()->create(['peran' => 'pimpinan']))->get('/dashboard')
            ->assertDontSee('Cari permintaan, pemohon');
    }

    public function test_pencarian_pemohon_menemukan_judul_dan_nama(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon', 'name' => 'Budi Santoso']);

        $this->buatPermintaan(['id_pemohon' => $pemohon->id, 'judul' => 'Banner Sensus']);
        $this->buatPermintaan(['id_pemohon' => $pemohon->id, 'judul' => 'Infografis Inflasi']);

        $hasil = $this->actingAs($pemohon)->get('/permintaan?cari=Banner')
            ->assertOk()
            ->viewData('permintaan')->pluck('judul');

        $this->assertSame(['Banner Sensus'], $hasil->all());

        // Nama pemohon juga dicari (lewat relasi).
        $hasilNama = $this->actingAs($pemohon)->get('/permintaan?cari=Budi')
            ->viewData('permintaan');

        $this->assertCount(2, $hasilNama);
    }

    /**
     * INI YANG PALING PENTING: pencarian tidak boleh menembus batas peran.
     */
    public function test_pencarian_tidak_membocorkan_data_pemohon_lain(): void
    {
        $saya = User::factory()->create(['peran' => 'pemohon', 'name' => 'Saya']);
        $orangLain = User::factory()->create(['peran' => 'pemohon', 'name' => 'Orang Lain']);

        $this->buatPermintaan(['id_pemohon' => $orangLain->id, 'judul' => 'Rahasia Orang Lain']);

        // Mencari judul milik orang lain
        $this->assertCount(0, $this->actingAs($saya)->get('/permintaan?cari=Rahasia')->viewData('permintaan'));

        // Mencari NAMA orang lain — inilah jalur yang bocor kalau orWhereHas
        // tidak dibungkus kurung.
        $this->assertCount(0, $this->actingAs($saya)->get('/permintaan?cari=Orang Lain')->viewData('permintaan'));
    }

    public function test_pencarian_editor_tetap_terbatas_tugasnya(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);
        $budi = User::factory()->create(['peran' => 'pemohon', 'name' => 'Budi Santoso']);

        $this->buatPermintaan(['judul' => 'Milik Editor Lain', 'id_pemohon' => $budi->id, 'id_editor' => $editorLain->id]);

        // Nama pemohonnya cocok, tapi tugasnya bukan miliknya => tetap kosong.
        $this->assertCount(0, $this->actingAs($editor)->get('/editor/tugas?cari=Budi')->viewData('tugas'));
        $this->assertCount(0, $this->actingAs($editor)->get('/editor/tugas?cari=Milik')->viewData('tugas'));
    }

    public function test_pencarian_tetap_menghormati_filter_lain(): void
    {
        $admin = User::factory()->create(['peran' => 'admin']);

        $this->buatPermintaan(['judul' => 'Banner Selesai', 'status' => 'selesai']);
        $this->buatPermintaan(['judul' => 'Banner Diajukan', 'status' => 'diajukan']);

        $hasil = $this->actingAs($admin)->get('/admin/kelola-permintaan?cari=Banner&status=selesai')
            ->viewData('permintaan')->pluck('judul');

        $this->assertSame(['Banner Selesai'], $hasil->all());
    }

    public function test_keterangan_hasil_pencarian_dan_tautan_hapus(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $this->buatPermintaan(['id_pemohon' => $pemohon->id, 'judul' => 'Banner Sensus']);

        $this->actingAs($pemohon)->get('/permintaan?cari=Banner')
            ->assertSee('Hasil pencarian untuk:')
            ->assertSee('(1 permintaan)')
            ->assertSee('Hapus pencarian');
    }

    // ---------- Toast ----------

    public function test_toast_muncul_dari_flash_dan_banner_lama_hilang(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $response = $this->actingAs($pemohon)
            ->withSession(['sukses' => 'Permintaan berhasil disimpan.'])
            ->get('/permintaan')
            ->assertOk();

        $response->assertSee('toast-wrap', false)
            ->assertSee('toast-sukses', false)
            ->assertSee('Permintaan berhasil disimpan.');

        // Banner hijau lama sudah tidak dipakai lagi.
        $response->assertDontSee('bg-bps-green/10 border border-bps-green/30', false);
    }

    public function test_tanpa_flash_tidak_ada_toast(): void
    {
        $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/permintaan')
            ->assertDontSee('toast-wrap', false);
    }
}
