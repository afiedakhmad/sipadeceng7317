<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use App\Models\HasilDesain;
use App\Models\Permintaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TugasController extends Controller
{
    /**
     * Daftar permintaan yang ditugaskan kepada editor yang sedang login.
     */
    public function index(Request $request): View
    {
        // Nilai filter hanya dipakai kalau memang salah satu status yang
        // dikenal; selain itu diabaikan (tampilkan semua tugas).
        $status = $request->query('status');
        $status = is_string($status) && isset(Permintaan::STATUS[$status]) ? $status : null;

        $cari = trim((string) $request->query('cari')) ?: null;

        // Selalu dibatasi ke id_editor milik yang sedang login — editor tidak
        // bisa melihat tugas editor lain, berapa pun query string yang dikirim.
        // Pencarian ditempel SETELAH pembatasan itu dan dibungkus where(...)
        // sendiri, sehingga "OR" di dalamnya tidak bisa keluar dari batasan.
        $tugas = Permintaan::with('pemohon')
            ->where('id_editor', auth()->id())
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($cari, fn (Builder $query) => $query->where(
                fn (Builder $sub) => $sub->cariJudulAtauPemohon($cari)
            ))
            ->latest()
            ->get();

        return view('editor.tugas.index', [
            'tugas' => $tugas,
            'status' => $status,
            'cari' => $cari,
            'jumlahTampil' => $tugas->count(),
            'totalSemua' => Permintaan::where('id_editor', auth()->id())->count(),
        ]);
    }

    /**
     * Detail satu tugas beserta riwayat hasil desain yang sudah diunggah.
     */
    public function show(Permintaan $permintaan): View
    {
        $this->pastikanPemilikTugas($permintaan);

        $permintaan->load('pemohon');

        $hasilDesain = $permintaan->hasilDesain()
            ->orderByDesc('versi')
            ->get();

        // Catatan revisi dari pemohon, terbaru di atas.
        $revisi = $permintaan->revisi()
            ->latest()
            ->get();

        // Nomor versi berikutnya, sekadar untuk ditampilkan sebagai info di
        // form unggah. Angka yang benar-benar disimpan tetap dihitung ulang di
        // uploadHasil(), jadi ini murni tampilan — tidak bisa diubah user.
        $versiBerikutnya = $hasilDesain->count() + 1;

        return view('editor.tugas.show', compact('permintaan', 'hasilDesain', 'revisi', 'versiBerikutnya'));
    }

    /**
     * Unggah berkas hasil desain sebagai versi baru, lalu ajukan untuk disetujui.
     */
    public function uploadHasil(Request $request, Permintaan $permintaan): RedirectResponse
    {
        $this->pastikanPemilikTugas($permintaan);

        $request->validate([
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        // Disimpan ke disk 'public' secara eksplisit — disk default aplikasi
        // ini adalah 'local' yang mengarah ke storage/app/private (tidak bisa
        // diakses lewat symlink public/storage).
        $path = $request->file('berkas')->store('hasil-desain', 'public');

        HasilDesain::create([
            'id_permintaan' => $permintaan->id,
            'berkas' => $path,
            'versi' => $permintaan->hasilDesain()->count() + 1,
            'tanggal_unggah' => now(),
        ]);

        $permintaan->update(['status' => 'menunggu_persetujuan']);

        return back()->with('sukses', 'Hasil desain berhasil diunggah dan menunggu persetujuan.');
    }

    /**
     * Tolak akses kalau permintaan ini bukan tugas editor yang sedang login.
     */
    private function pastikanPemilikTugas(Permintaan $permintaan): void
    {
        abort_if(
            $permintaan->id_editor !== auth()->id(),
            403,
            'Permintaan ini bukan tugas Anda.'
        );
    }
}
