<?php

namespace App\Http\Controllers;

use App\Models\AsetRepositori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class RepositoriController extends Controller
{
    /**
     * Daftar aset repositori, terbaru di atas.
     */
    public function index(Request $request): View
    {
        // Pilihan filter diambil dari data yang benar-benar ada, bukan daftar
        // tetap — kategori aset bebas diketik saat unggah.
        $daftarKategori = AsetRepositori::query()
            ->select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        $daftarTahun = AsetRepositori::query()
            ->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');

        // Nilai filter hanya dipakai kalau memang ada di daftar di atas.
        $kategori = $request->query('kategori');
        $kategori = $daftarKategori->contains($kategori) ? $kategori : null;

        $tahun = $request->query('tahun');
        $tahun = $daftarTahun->contains($tahun) ? (int) $tahun : null;

        $aset = AsetRepositori::with('permintaan')
            ->when($kategori, fn ($query) => $query->where('kategori', $kategori))
            ->when($tahun, fn ($query) => $query->where('tahun', $tahun))
            ->latest()
            ->get();

        return view('repositori.index', [
            'aset' => $aset,
            'daftarKategori' => $daftarKategori,
            'daftarTahun' => $daftarTahun,
            'kategori' => $kategori,
            'tahun' => $tahun,
            'jumlahTampil' => $aset->count(),
        ]);
    }

    /**
     * Unggah aset baru ke repositori.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:255'],
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        // Disk 'public' ditulis eksplisit; disk default aplikasi ini ('local')
        // mengarah ke storage/app/private yang tidak terjangkau symlink.
        $path = $request->file('berkas')->store('repositori', 'public');

        AsetRepositori::create([
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'],
            'berkas' => $path,
            'tahun' => now()->year,
            'bulan' => AsetRepositori::BULAN[now()->month],
        ]);

        return back()->with('sukses', 'Aset berhasil diunggah ke repositori.');
    }

    /**
     * Hapus aset beserta berkas fisiknya.
     */
    public function destroy(AsetRepositori $aset): RedirectResponse
    {
        Storage::disk('public')->delete($aset->berkas);

        $aset->delete();

        return back()->with('sukses', 'Aset berhasil dihapus.');
    }
}
