<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermintaanTampilanTest extends TestCase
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

    public function test_urutan_status_memetakan_ke_angka_nol_sampai_empat(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $harapan = [
            'diajukan' => 0,
            'diverifikasi' => 1,
            'dikerjakan' => 2,
            'menunggu_persetujuan' => 3,
            'selesai' => 4,
        ];

        foreach ($harapan as $status => $angka) {
            $permintaan = $this->buatPermintaan($pemohon, ['status' => $status]);

            $this->assertSame($angka, $permintaan->urutan_status, "Status {$status} seharusnya tahap {$angka}");
        }
    }

    public function test_form_memakai_radio_kartu_bukan_select(): void
    {
        $response = $this->actingAs(User::factory()->create(['peran' => 'pemohon']))
            ->get('/permintaan/create')
            ->assertOk();

        // Radio tetap bernama "jenis" dengan nilai yang dikenal backend.
        $response->assertSee('type="radio"', false)
            ->assertSee('name="jenis"', false)
            ->assertSee('value="konten_media_sosial"', false)
            ->assertSee('value="desain_non_konten"', false)
            ->assertSee('class="choice"', false);

        // Semua field yang divalidasi controller harus tetap ada.
        foreach (['judul', 'kategori', 'prioritas', 'platform', 'tone', 'tanggal_dibutuhkan', 'deskripsi'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }

        $response->assertSee('Kirim Permintaan')->assertSee('Batal');
    }

    public function test_submit_form_masih_berhasil_setelah_dipoles(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $this->actingAs($pemohon)
            ->post('/permintaan', [
                'jenis' => 'konten_media_sosial',
                'kategori' => 'Infografis',
                'judul' => 'Infografis Inflasi',
                'platform' => 'Instagram',
                'tone' => 'terang',
                'deskripsi' => 'Data inflasi bulanan.',
                'tanggal_dibutuhkan' => today()->addDays(3)->toDateString(),
                'prioritas' => 'tinggi',
            ])
            ->assertRedirect(route('permintaan.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('permintaan', [
            'id_pemohon' => $pemohon->id,
            'judul' => 'Infografis Inflasi',
            'platform' => 'Instagram',
            'status' => 'diajukan',
        ]);
    }

    public function test_stepper_menandai_tahap_sekarang_dan_yang_sudah_lewat(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        // Status 'dikerjakan' = tahap 2 => dua tahap "done", satu "now".
        $this->buatPermintaan($pemohon, ['status' => 'dikerjakan']);

        $html = $this->actingAs($pemohon)->get('/permintaan')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'class="step done"'));
        $this->assertSame(1, substr_count($html, 'class="step now"'));
        // Dua tahap sisanya tanpa kelas tambahan.
        $this->assertSame(2, substr_count($html, 'class="step "'));
    }

    public function test_stepper_permintaan_selesai_semua_tahap_terlewati(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $this->buatPermintaan($pemohon, ['status' => 'selesai']);

        $html = $this->actingAs($pemohon)->get('/permintaan')->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, 'class="step done"'));
        $this->assertSame(1, substr_count($html, 'class="step now"'));
    }

    public function test_semua_label_tahap_tampil(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $this->buatPermintaan($pemohon);

        $response = $this->actingAs($pemohon)->get('/permintaan');

        foreach (['Diajukan', 'Diverifikasi', 'Dikerjakan', 'Persetujuan', 'Selesai'] as $label) {
            $response->assertSee($label);
        }
    }

    public function test_tombol_aksi_hanya_saat_menunggu_persetujuan(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);

        $this->buatPermintaan($pemohon, ['status' => 'dikerjakan']);

        $this->actingAs($pemohon)->get('/permintaan')
            ->assertDontSee('Setujui Hasil')
            ->assertDontSee('Minta Revisi');

        $menunggu = $this->buatPermintaan($pemohon, ['status' => 'menunggu_persetujuan']);

        $this->actingAs($pemohon)->get('/permintaan')
            ->assertSee('Setujui Hasil')
            ->assertSee('Minta Revisi')
            ->assertSee(route('permintaan.setujui', $menunggu))
            ->assertSee(route('permintaan.revisi', $menunggu));
    }

    public function test_setujui_dari_kartu_daftar_berfungsi(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, ['status' => 'menunggu_persetujuan']);

        $this->actingAs($pemohon)
            ->from('/permintaan')
            ->patch(route('permintaan.setujui', $permintaan))
            ->assertRedirect('/permintaan')
            ->assertSessionHas('sukses');

        $this->assertSame('selesai', $permintaan->fresh()->status);
    }

    public function test_minta_revisi_dari_kartu_daftar_berfungsi(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, ['status' => 'menunggu_persetujuan']);

        $this->actingAs($pemohon)
            ->from('/permintaan')
            ->post(route('permintaan.revisi', $permintaan), ['catatan' => 'Logo kurang besar.'])
            ->assertRedirect('/permintaan')
            ->assertSessionHas('sukses');

        $this->assertSame('dikerjakan', $permintaan->fresh()->status);
        $this->assertDatabaseHas('revisi', ['catatan' => 'Logo kurang besar.']);
    }

    public function test_kartu_menampilkan_kode_tiket_dan_tanggal(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon);

        $this->actingAs($pemohon)->get('/permintaan')
            ->assertSee($permintaan->kode_tiket)
            ->assertSee('Diajukan '.today()->locale('id')->translatedFormat('d M Y'))
            ->assertSee('Tenggat '.today()->addWeek()->locale('id')->translatedFormat('d M Y'));
    }

    public function test_halaman_detail_tetap_utuh(): void
    {
        $pemohon = User::factory()->create(['peran' => 'pemohon']);
        $permintaan = $this->buatPermintaan($pemohon, ['status' => 'menunggu_persetujuan']);

        // Aksi di halaman detail tidak dihapus, hanya ditambahkan di daftar.
        $this->actingAs($pemohon)
            ->get(route('permintaan.show', $permintaan))
            ->assertOk()
            ->assertSee('Setujui')
            ->assertSee('Kirim Catatan Revisi');
    }
}
