<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelolaPermintaanController extends Controller
{
    /**
     * Daftar seluruh permintaan untuk admin, beserta daftar editor
     * yang bisa ditugaskan. Bisa disaring lewat query string:
     * ?status=... &prioritas=... &jenis=...
     */
    public function index(Request $request): View
    {
        // Tiap filter dicocokkan dulu ke daftar nilai yang dikenal. Nilai asing
        // (mis. ?status=ngawur) diabaikan jadi null = tampilkan semua, bukan
        // error dan bukan hasil kosong yang membingungkan.
        $status = $this->filterSah($request->query('status'), Permintaan::STATUS);
        $prioritas = $this->filterSah($request->query('prioritas'), Permintaan::PRIORITAS);
        $jenis = $this->filterSah($request->query('jenis'), Permintaan::JENIS);

        $cari = trim((string) $request->query('cari')) ?: null;

        $permintaan = Permintaan::with(['pemohon', 'editor'])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($prioritas, fn (Builder $query) => $query->where('prioritas', $prioritas))
            ->when($jenis, fn (Builder $query) => $query->where('jenis', $jenis))
            // Pencarian dibungkus where(...) sendiri supaya "OR" di dalamnya
            // tidak membatalkan filter status/prioritas/jenis di atas.
            ->when($cari, fn (Builder $query) => $query->where(
                fn (Builder $sub) => $sub->cariJudulAtauPemohon($cari)
            ))
            ->latest()
            ->get();

        $daftarEditor = User::where('peran', 'editor')
            ->orderBy('name')
            ->get();

        return view('admin.kelola.index', [
            'permintaan' => $permintaan,
            'daftarEditor' => $daftarEditor,
            'status' => $status,
            'prioritas' => $prioritas,
            'jenis' => $jenis,
            'cari' => $cari,
            // Untuk teks "Menampilkan X dari Y permintaan".
            // X = baris yang lolos filter, Y = total tanpa filter apa pun.
            'jumlahTampil' => $permintaan->count(),
            'totalSemua' => Permintaan::count(),
        ]);
    }

    /**
     * Tugaskan editor dan/atau ubah status sebuah permintaan.
     *
     * ATURAN ALUR: permintaan yang masih menunggu verifikasi (status
     * 'diajukan') TIDAK BOLEH punya editor. Editor baru melekat bersamaan
     * dengan aksi Verifikasi, yaitu saat status dipindahkan keluar dari
     * 'diajukan'. Aturan ini dijaga di sini — bukan di form — karena form
     * apa pun (termasuk request yang dibuat manual) berakhir di method ini.
     */
    public function update(Request $request, Permintaan $permintaan): RedirectResponse
    {
        $validated = $request->validate([
            'id_editor' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:'.implode(',', array_keys(Permintaan::STATUS))],
        ]);

        $statusBaru = $validated['status'];

        // Kalau hasil akhirnya tetap/kembali 'diajukan', id_editor dipaksa null
        // berapa pun nilai yang dikirim. Dengan begitu kombinasi terlarang
        // (diajukan + punya editor) tidak mungkin tersimpan lewat jalur mana pun:
        //   - status keluar dari 'diajukan'  -> ini aksi Verifikasi, editor diterima
        //   - status sudah di luar 'diajukan' -> realokasi editor, diterima
        //   - status tetap/kembali 'diajukan' -> editor diabaikan & dikosongkan
        $tetapDiajukan = $statusBaru === 'diajukan';

        // Dicatat sebelum update, untuk memberi tahu admin kalau penugasan
        // yang sudah ada terpaksa dilepas.
        $editorDilepas = $tetapDiajukan && $permintaan->id_editor !== null;

        $permintaan->update([
            'id_editor' => $tetapDiajukan ? null : ($validated['id_editor'] ?? null),
            'status' => $statusBaru,
        ]);

        $pesan = "Permintaan {$permintaan->kode_tiket} berhasil diperbarui.";

        if ($editorDilepas) {
            $pesan .= ' Penugasan editor dilepas karena permintaan kembali ke tahap Diajukan.';
        }

        return back()->with('sukses', $pesan);
    }

    /**
     * Kembalikan nilai filter hanya kalau memang ada di daftar pilihan.
     *
     * @param  array<string, string>  $pilihan
     */
    private function filterSah(mixed $nilai, array $pilihan): ?string
    {
        return is_string($nilai) && isset($pilihan[$nilai]) ? $nilai : null;
    }
}
