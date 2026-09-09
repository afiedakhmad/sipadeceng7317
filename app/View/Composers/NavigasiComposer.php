<?php

namespace App\View\Composers;

use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Menyiapkan data navigasi (badge menu + isi lonceng notifikasi) untuk layout.
 *
 * Kelas ini dipasang sebagai "view composer": Laravel memanggilnya otomatis
 * setiap kali view layout dirender, sehingga datanya tersedia di SEMUA halaman
 * tanpa perlu menambahkan apa pun ke tiap controller.
 */
class NavigasiComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        // Tamu (mis. halaman login) tidak butuh apa pun.
        if (! $user) {
            $view->with($this->kosong());

            return;
        }

        $view->with(match (true) {
            $user->isAdmin() => $this->untukAdmin(),
            $user->isEditor() => $this->untukEditor($user),
            $user->isPemohon() => $this->untukPemohon($user),
            // Pimpinan hanya memantau, tidak punya antrean tindakan.
            default => $this->kosong(),
        });
    }

    /**
     * Admin: permintaan baru yang menunggu diverifikasi.
     */
    private function untukAdmin(): array
    {
        $antrean = Permintaan::where('status', 'diajukan');

        return [
            'badgeKelola' => (clone $antrean)->count(),
            'badgeTugas' => 0,
            'notifJumlah' => (clone $antrean)->count(),
            'notifItem' => $this->ambilLima(
                (clone $antrean)->with('pemohon'),
                fn (Permintaan $p) => 'Diajukan oleh '.($p->pemohon?->name ?? 'pemohon'),
                route('admin.kelola.index'),
            ),
        ];
    }

    /**
     * Editor: tugas yang masih harus digarap atau diunggah hasilnya.
     */
    private function untukEditor(User $user): array
    {
        $tugasSaya = Permintaan::where('id_editor', $user->id);

        // Badge menu memakai definisi "tugas aktif" yang sama dengan dashboard:
        // semua yang belum selesai.
        $tugasAktif = (clone $tugasSaya)->whereNotIn('status', ['selesai'])->count();

        // Lonceng lebih sempit: hanya yang benar-benar menunggu dikerjakan.
        $perluDigarap = (clone $tugasSaya)->whereIn('status', ['diverifikasi', 'dikerjakan']);

        return [
            'badgeKelola' => 0,
            'badgeTugas' => $tugasAktif,
            'notifJumlah' => (clone $perluDigarap)->count(),
            'notifItem' => $this->ambilLima(
                (clone $perluDigarap)->with('pemohon'),
                fn (Permintaan $p) => $p->status === 'diverifikasi'
                    ? 'Menunggu dikerjakan'
                    : 'Sedang dikerjakan, hasil belum diunggah',
                fn (Permintaan $p) => route('editor.tugas.show', $p),
            ),
        ];
    }

    /**
     * Pemohon: hasil desain yang menunggu keputusannya.
     */
    private function untukPemohon(User $user): array
    {
        $perluDitinjau = Permintaan::where('id_pemohon', $user->id)
            ->where('status', 'menunggu_persetujuan');

        return [
            'badgeKelola' => 0,
            'badgeTugas' => 0,
            'notifJumlah' => (clone $perluDitinjau)->count(),
            'notifItem' => $this->ambilLima(
                (clone $perluDitinjau),
                fn (Permintaan $p) => 'Hasil desain menunggu persetujuan Anda',
                fn (Permintaan $p) => route('permintaan.show', $p),
            ),
        ];
    }

    /**
     * Ambil maksimal 5 baris untuk isi panel lonceng.
     *
     * Sengaja dipisah dari count(): jumlahnya dihitung di database dengan
     * count(), dan hanya lima baris yang benar-benar diambil ke PHP —
     * bukan mengambil semua baris lalu menghitungnya di memori.
     *
     * @param  Builder<Permintaan>  $query
     * @return Collection<int, array<string, string>>
     */
    private function ambilLima(Builder $query, callable $keterangan, callable|string $tautan): Collection
    {
        return $query->latest()
            ->limit(5)
            ->get()
            ->map(fn (Permintaan $p) => [
                'judul' => $p->judul,
                'keterangan' => $keterangan($p),
                'tautan' => is_callable($tautan) ? $tautan($p) : $tautan,
            ]);
    }

    /**
     * Nilai bawaan supaya view tidak pernah menemui variabel yang belum ada.
     */
    private function kosong(): array
    {
        return [
            'badgeKelola' => 0,
            'badgeTugas' => 0,
            'notifJumlah' => 0,
            'notifItem' => collect(),
        ];
    }
}
