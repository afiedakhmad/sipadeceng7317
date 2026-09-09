<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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
            'tanggal_permintaan' => now()->toDateString(),
            'tanggal_dibutuhkan' => now()->addWeek()->toDateString(),
            'prioritas' => 'sedang',
            'status' => 'diajukan',
        ], $ganti));
    }

    public function test_kode_tiket_dipad_empat_digit(): void
    {
        $permintaan = $this->buatPermintaan();

        $this->assertSame('#TRX-'.str_pad((string) $permintaan->id, 4, '0', STR_PAD_LEFT), $permintaan->kode_tiket);

        // Pastikan formatnya benar untuk id kecil.
        $permintaan->id = 142;
        $this->assertSame('#TRX-0142', $permintaan->kode_tiket);
    }

    public function test_hitungan_per_status_menampilkan_nol_untuk_status_kosong(): void
    {
        $this->buatPermintaan(['status' => 'diajukan']);
        $this->buatPermintaan(['status' => 'diajukan']);
        $this->buatPermintaan(['status' => 'dikerjakan']);

        $response = $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/dashboard')
            ->assertOk();

        $hitungan = $response->viewData('jumlahPerStatus');

        // Semua kunci status harus ada, termasuk yang jumlahnya nol.
        $this->assertSame(array_keys(Permintaan::STATUS), array_keys($hitungan));
        $this->assertSame(2, $hitungan['diajukan']);
        $this->assertSame(1, $hitungan['dikerjakan']);
        $this->assertSame(0, $hitungan['selesai']);
    }

    public function test_tren_null_saat_bulan_lalu_kosong(): void
    {
        $this->buatPermintaan(['status' => 'selesai']);

        $response = $this->actingAs(User::factory()->create(['peran' => 'admin']))->get('/dashboard');

        $this->assertSame(1, $response->viewData('selesaiBulanIni'));
        $this->assertNull($response->viewData('trenSelesai'));
        $response->assertDontSee('dari bulan lalu');
    }

    public function test_tren_dihitung_saat_bulan_lalu_ada_data(): void
    {
        // 2 selesai bulan lalu, 3 bulan ini => naik 50%.
        foreach (range(1, 2) as $ke) {
            $this->buatPermintaan(['status' => 'selesai'])
                ->forceFill(['updated_at' => now()->subMonthNoOverflow()])->save();
        }

        foreach (range(1, 3) as $ke) {
            $this->buatPermintaan(['status' => 'selesai']);
        }

        $response = $this->actingAs(User::factory()->create(['peran' => 'admin']))->get('/dashboard');

        $this->assertSame(3, $response->viewData('selesaiBulanIni'));
        $this->assertSame(50, $response->viewData('trenSelesai'));
        $response->assertSee('50% dari bulan lalu');
    }

    public function test_mendekati_tenggat_dan_hari_tersisa(): void
    {
        $this->buatPermintaan(['judul' => 'Jatuh Tempo Hari Ini', 'tanggal_dibutuhkan' => today()->toDateString()]);
        $this->buatPermintaan(['judul' => 'Besok', 'tanggal_dibutuhkan' => today()->addDay()->toDateString()]);
        $this->buatPermintaan(['judul' => 'Lusa', 'tanggal_dibutuhkan' => today()->addDays(2)->toDateString()]);

        // Di luar jendela 3 hari, tidak boleh ikut.
        $this->buatPermintaan(['judul' => 'Masih Lama', 'tanggal_dibutuhkan' => today()->addDays(10)->toDateString()]);

        // Sudah selesai, tidak boleh ikut walau tenggatnya dekat.
        $this->buatPermintaan([
            'judul' => 'Sudah Kelar',
            'status' => 'selesai',
            'tanggal_dibutuhkan' => today()->addDay()->toDateString(),
        ]);

        $response = $this->actingAs(User::factory()->create(['peran' => 'admin']))->get('/dashboard');

        $tenggat = $response->viewData('mendekatiTenggat');

        $this->assertCount(3, $tenggat);
        $this->assertSame([0, 1, 2], $tenggat->pluck('hari_tersisa')->all());

        // Yang di luar jendela 3 hari dan yang sudah selesai tidak ikut ke panel
        // (keduanya tetap boleh muncul di tabel "Permintaan Terbaru").
        $this->assertSame(
            ['Jatuh Tempo Hari Ini', 'Besok', 'Lusa'],
            $tenggat->pluck('judul')->all()
        );

        $response->assertSee('Hari ini')
            ->assertSee('H-1')
            ->assertSee('H-2');
    }

    public function test_beban_kerja_editor_tidak_menghitung_yang_selesai(): void
    {
        $editor = User::factory()->create(['peran' => 'editor', 'name' => 'Rudi Editor']);

        $this->buatPermintaan(['id_editor' => $editor->id, 'status' => 'dikerjakan']);
        $this->buatPermintaan(['id_editor' => $editor->id, 'status' => 'diverifikasi']);
        $this->buatPermintaan(['id_editor' => $editor->id, 'status' => 'selesai']);

        $response = $this->actingAs(User::factory()->create(['peran' => 'admin']))->get('/dashboard');

        $editors = $response->viewData('editors');

        $this->assertSame(2, $editors->firstWhere('name', 'Rudi Editor')->tugas_aktif);
        $this->assertSame(2, $response->viewData('maxBeban'));
        $response->assertSee('Rudi Editor')->assertSee('2 aktif');
    }

    public function test_max_beban_minimal_satu(): void
    {
        User::factory()->create(['peran' => 'editor']);

        $response = $this->actingAs(User::factory()->create(['peran' => 'admin']))->get('/dashboard');

        // Tanpa penjaga ?: 1 nilainya 0 dan lebar progress bar akan membagi nol.
        $this->assertSame(1, $response->viewData('maxBeban'));
    }

    public function test_pimpinan_melihat_data_skala_sistem(): void
    {
        $this->buatPermintaan(['judul' => 'Milik Orang Lain']);

        $this->actingAs(User::factory()->create(['peran' => 'pimpinan']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Beban Kerja Editor')
            ->assertSee('Milik Orang Lain');
    }

    public function test_editor_hanya_melihat_tugasnya_sendiri(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan(['id_editor' => $editor->id, 'judul' => 'Tugas Saya', 'status' => 'dikerjakan']);
        $this->buatPermintaan(['id_editor' => $editorLain->id, 'judul' => 'Tugas Editor Lain', 'status' => 'dikerjakan']);

        $response = $this->actingAs($editor)->get('/dashboard')->assertOk();

        $this->assertSame(1, $response->viewData('jumlahPerStatus')['dikerjakan']);

        $response->assertSee('Tugas Saya')
            ->assertDontSee('Tugas Editor Lain')
            ->assertDontSee('Beban Kerja Editor');
    }

    public function test_pemohon_hanya_melihat_permintaannya_sendiri(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $this->buatPermintaan(['id_pemohon' => $pemohon->id, 'judul' => 'Punya Saya']);
        $this->buatPermintaan(['judul' => 'Punya Orang Lain']);

        $response = $this->actingAs($pemohon)->get('/dashboard')->assertOk();

        $this->assertSame(1, $response->viewData('jumlahPerStatus')['diajukan']);

        $response->assertSee('Punya Saya')
            ->assertDontSee('Punya Orang Lain')
            ->assertDontSee('Beban Kerja Editor');
    }

    public function test_panel_perlu_tindakan_pemohon(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        // Belum ada yang menunggu persetujuan => panel disembunyikan.
        $this->buatPermintaan(['id_pemohon' => $pemohon->id, 'status' => 'dikerjakan']);
        $this->actingAs($pemohon)->get('/dashboard')->assertDontSee('Perlu Tindakan Anda');

        $this->buatPermintaan([
            'id_pemohon' => $pemohon->id,
            'judul' => 'Menanti Keputusan',
            'status' => 'menunggu_persetujuan',
        ]);

        $this->actingAs($pemohon)->get('/dashboard')
            ->assertSee('Perlu Tindakan Anda')
            ->assertSee('Menanti Keputusan');
    }

    public function test_tanggal_tenggat_berbahasa_indonesia(): void
    {
        $this->buatPermintaan(['tanggal_dibutuhkan' => '2026-08-25']);

        $this->actingAs(User::factory()->create(['peran' => 'admin']))
            ->get('/dashboard')
            ->assertSee('25 Agt');
    }

    /**
     * Regresi: kartu "Diajukan" milik editor tidak boleh ikut menghitung
     * permintaan berstatus diajukan milik editor lain atau yang belum
     * ditugaskan ke siapa pun.
     */
    public function test_kartu_diajukan_editor_tidak_menghitung_milik_orang_lain(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);

        // Milik editor lain.
        $this->buatPermintaan(['status' => 'diajukan', 'id_editor' => $editorLain->id]);
        // Belum ditugaskan ke siapa pun.
        $this->buatPermintaan(['status' => 'diajukan', 'id_editor' => null]);

        $response = $this->actingAs($editor)->get('/dashboard')->assertOk();

        $hitungan = $response->viewData('jumlahPerStatus');

        $this->assertSame(0, $hitungan['diajukan']);
        $this->assertSame(0, array_sum($hitungan), 'Editor tanpa tugas harus melihat semua kartu 0');
    }

    /**
     * Kasus sah: permintaan boleh berstatus diajukan SEKALIGUS punya editor,
     * karena admin bisa menugaskan editor tanpa menaikkan statusnya. Kalau itu
     * terjadi, kartu "Diajukan" editor yang bersangkutan memang bernilai > 0.
     */
    public function test_diajukan_dengan_editor_terisi_memang_dihitung(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan(['status' => 'diajukan', 'id_editor' => $editor->id]);

        $response = $this->actingAs($editor)->get('/dashboard');

        $this->assertSame(1, $response->viewData('jumlahPerStatus')['diajukan']);
    }

    /**
     * Regresi: semua query dashboard pemohon terbatas pada id_pemohon miliknya.
     */
    public function test_semua_panel_pemohon_terbatas_miliknya(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $pemohonLain = User::factory()->create(['peran' => 'pemohon']);

        $this->buatPermintaan([
            'id_pemohon' => $pemohonLain->id,
            'judul' => 'Punya Orang Lain',
            'status' => 'menunggu_persetujuan',
            'tanggal_dibutuhkan' => today()->addDay()->toDateString(),
        ]);

        $response = $this->actingAs($pemohon)->get('/dashboard')->assertOk();

        $this->assertSame(0, array_sum($response->viewData('jumlahPerStatus')));
        $this->assertCount(0, $response->viewData('menungguPersetujuan'));
        $this->assertCount(0, $response->viewData('permintaanTerbaruSaya'));

        $response->assertDontSee('Punya Orang Lain')
            ->assertDontSee('Perlu Tindakan Anda');
    }

    /**
     * Regresi: panel "Mendekati Tenggat" milik editor juga ter-scope.
     */
    public function test_mendekati_tenggat_editor_terbatas_tugasnya(): void
    {
        $editor = User::factory()->create(['peran' => 'editor']);
        $editorLain = User::factory()->create(['peran' => 'editor']);

        $this->buatPermintaan([
            'judul' => 'Tenggat Editor Lain',
            'status' => 'dikerjakan',
            'id_editor' => $editorLain->id,
            'tanggal_dibutuhkan' => today()->toDateString(),
        ]);

        $response = $this->actingAs($editor)->get('/dashboard');

        $this->assertCount(0, $response->viewData('mendekatiTenggat'));
        $response->assertDontSee('Tenggat Editor Lain');
    }
}
