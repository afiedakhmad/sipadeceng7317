<?php

namespace App\Http\Controllers;

use App\Models\KalenderKonten;
use App\Models\Permintaan;
use App\Models\Revisi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermintaanController extends Controller
{
    /**
     * Daftar permintaan milik pemohon yang sedang login, terbaru di atas.
     */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari')) ?: null;

        $permintaan = Permintaan::where('id_pemohon', auth()->id())
            ->when($cari, fn (Builder $query) => $query->where(
                fn (Builder $sub) => $sub->cariJudulAtauPemohon($cari)
            ))
            ->latest()
            ->get();

        return view('permintaan.index', [
            'permintaan' => $permintaan,
            'cari' => $cari,
        ]);
    }

    /**
     * Formulir pengajuan permintaan desain baru.
     */
    public function create(): View
    {
        return view('permintaan.create');
    }

    /**
     * Simpan permintaan baru atas nama pemohon yang sedang login.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'in:'.implode(',', array_keys(Permintaan::JENIS))],
            'kategori' => ['required', 'string', 'max:255'],
            'judul' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'max:255'],
            'tone' => ['nullable', 'in:'.implode(',', array_keys(Permintaan::TONE))],
            'deskripsi' => ['required', 'string'],
            'tanggal_dibutuhkan' => ['required', 'date', 'after_or_equal:today'],
            'prioritas' => ['required', 'in:'.implode(',', array_keys(Permintaan::PRIORITAS))],
        ]);

        // Platform hanya relevan untuk konten media sosial. Input tersembunyi di
        // form tetap ikut terkirim, jadi dikosongkan di sini agar tidak nyangkut.
        if ($validated['jenis'] !== 'konten_media_sosial') {
            $validated['platform'] = null;
        }

        Permintaan::create([
            ...$validated,
            'id_pemohon' => auth()->id(),
            'status' => 'diajukan',
            'tanggal_permintaan' => now()->toDateString(),
        ]);

        return redirect()
            ->route('permintaan.index')
            ->with('sukses', 'Permintaan desain berhasil diajukan.');
    }

    /**
     * Detail permintaan milik pemohon, lengkap dengan hasil desain dan revisi.
     */
    public function show(Permintaan $permintaan): View
    {
        $this->pastikanPemilik($permintaan);

        $permintaan->load('editor');

        $hasilDesain = $permintaan->hasilDesain()->orderByDesc('versi')->get();
        $revisi = $permintaan->revisi()->latest()->get();

        return view('permintaan.show', compact('permintaan', 'hasilDesain', 'revisi'));
    }

    /**
     * Pemohon menyetujui hasil desain sehingga permintaan dinyatakan selesai.
     */
    public function setujui(Permintaan $permintaan): RedirectResponse
    {
        $this->pastikanPemilik($permintaan);

        abort_if(
            $permintaan->status !== 'menunggu_persetujuan',
            403,
            'Permintaan ini sedang tidak menunggu persetujuan.'
        );

        $permintaan->update(['status' => 'selesai']);

        $this->jadwalkanKalenderKonten($permintaan);

        return back()->with('sukses', 'Hasil desain disetujui. Permintaan dinyatakan selesai.');
    }

    /**
     * Pemohon meminta perbaikan; permintaan dikembalikan ke editor.
     */
    public function mintaRevisi(Request $request, Permintaan $permintaan): RedirectResponse
    {
        $this->pastikanPemilik($permintaan);

        abort_if(
            $permintaan->status !== 'menunggu_persetujuan',
            403,
            'Permintaan ini sedang tidak menunggu persetujuan.'
        );

        $validated = $request->validate([
            'catatan' => ['required', 'string'],
        ]);

        Revisi::create([
            'id_permintaan' => $permintaan->id,
            'catatan' => $validated['catatan'],
        ]);

        $permintaan->update(['status' => 'dikerjakan']);

        return back()->with('sukses', 'Catatan revisi terkirim. Permintaan dikembalikan ke editor.');
    }

    /**
     * Konten media sosial yang selesai otomatis masuk kalender konten,
     * kecuali entrinya memang sudah pernah dibuat.
     */
    private function jadwalkanKalenderKonten(Permintaan $permintaan): void
    {
        if ($permintaan->jenis !== 'konten_media_sosial') {
            return;
        }

        if ($permintaan->kalenderKonten()->exists()) {
            return;
        }

        KalenderKonten::create([
            'id_permintaan' => $permintaan->id,
            'tanggal_tayang' => $permintaan->tanggal_dibutuhkan,
            'status_tayang' => 'terjadwal',
        ]);
    }

    /**
     * Tolak akses kalau permintaan ini bukan milik pemohon yang sedang login.
     */
    private function pastikanPemilik(Permintaan $permintaan): void
    {
        abort_if(
            $permintaan->id_pemohon !== auth()->id(),
            403,
            'Permintaan ini bukan milik Anda.'
        );
    }
}
