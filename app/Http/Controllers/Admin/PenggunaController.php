<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    /**
     * Daftar seluruh pengguna, dikelompokkan menurut urutan peran lalu nama.
     */
    public function index(): View
    {
        // Urutan peran mengikuti User::PERAN (pemohon, editor, admin, pimpinan).
        // FIELD() tidak ada di SQLite, jadi pengurutannya dilakukan di PHP
        // memakai sortBy() — jumlah pengguna kecil, jadi ini murah.
        $urutanPeran = array_flip(array_keys(User::PERAN));

        $pengguna = User::orderBy('name')
            ->get()
            ->sortBy(fn (User $u) => [$urutanPeran[$u->peran] ?? 99, mb_strtolower($u->name)])
            ->values();

        return view('admin.pengguna.index', [
            'pengguna' => $pengguna,
            'jumlahAdmin' => $pengguna->where('peran', 'admin')->count(),
        ]);
    }

    /**
     * Ubah peran dan tim satu pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        // (a) Peran divalidasi terhadap daftar resmi di User::PERAN.
        //     Dropdown di HTML gampang diakali lewat devtools, jadi nilai yang
        //     masuk tetap harus dicocokkan di server — bukan sekadar percaya form.
        $validated = $request->validate([
            'peran' => ['required', 'in:'.implode(',', array_keys(User::PERAN))],
            'tim' => ['nullable', 'string', 'max:255'],
        ]);

        // (b) Admin tidak boleh mengubah perannya sendiri. Tanpa aturan ini,
        //     seorang admin bisa menurunkan dirinya jadi pemohon lalu kehilangan
        //     akses ke halaman ini — dan kalau dia satu-satunya admin, tidak ada
        //     siapa pun yang bisa mengembalikannya.
        if ($user->id === auth()->id()) {
            return back()->withErrors([
                'peran' => 'Anda tidak dapat mengubah peran akun Anda sendiri.',
            ]);
        }

        // (c) Pengaman tambahan: jangan sampai admin terakhir di sistem
        //     diturunkan perannya. Dicek hanya kalau perannya memang berpindah
        //     KELUAR dari admin — mengubah tim seorang admin tetap boleh.
        $menurunkanAdmin = $user->peran === 'admin' && $validated['peran'] !== 'admin';

        if ($menurunkanAdmin && User::where('peran', 'admin')->count() === 1) {
            return back()->withErrors([
                'peran' => 'Tidak dapat menurunkan admin terakhir. Angkat admin lain terlebih dahulu.',
            ]);
        }

        $user->update([
            'peran' => $validated['peran'],
            'tim' => $validated['tim'] ?? null,
        ]);

        return back()->with('sukses', "Data {$user->name} berhasil diperbarui.");
    }
}
