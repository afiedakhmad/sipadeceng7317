<?php

namespace App\Http\Controllers;

use App\Models\Permintaan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard menampilkan data berbeda tergantung peran yang login:
     * admin & pimpinan melihat skala sistem, editor dan pemohon hanya miliknya.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $data = match (true) {
            $user->isAdmin(), $user->isPimpinan() => $this->dataPenyelia(),
            $user->isEditor() => $this->dataEditor(),
            default => $this->dataPemohon(),
        };

        return view('dashboard', $data);
    }

    /**
     * Data skala seluruh sistem untuk admin dan pimpinan.
     */
    private function dataPenyelia(): array
    {
        // CATATAN: tabel permintaan belum punya kolom tanggal_selesai, jadi
        // updated_at dipakai sebagai perkiraan kapan permintaan diselesaikan.
        // TODO: tambah migration kolom tanggal_selesai (nullable) yang diisi
        // saat status berubah ke 'selesai' kalau nanti butuh angka presisi.
        $selesaiBulanIni = $this->hitungSelesaiPada(now());
        $selesaiBulanLalu = $this->hitungSelesaiPada(now()->subMonth());

        // Bulan lalu 0 => persentase tidak bisa dihitung (bagi nol), jadi null
        // supaya Blade bisa menyembunyikan teks trennya sama sekali.
        $trenSelesai = $selesaiBulanLalu > 0
            ? (int) round(($selesaiBulanIni - $selesaiBulanLalu) / $selesaiBulanLalu * 100)
            : null;

        // withCount() menambahkan satu kolom hitung hasil subquery — di sini
        // dinamai "tugas_aktif" — tanpa ikut memuat seluruh baris relasinya.
        // Closure-nya menyaring supaya tugas yang sudah selesai tidak dihitung.
        $editors = User::where('peran', 'editor')
            ->withCount([
                'permintaanDikerjakan as tugas_aktif' => fn (Builder $q) => $q->whereNotIn('status', ['selesai']),
            ])
            ->orderByDesc('tugas_aktif')
            ->get();

        // Pembagi lebar progress bar. ?: 1 mencegah pembagian dengan nol saat
        // belum ada editor atau semua editor sedang tidak punya tugas.
        $maxBeban = $editors->max('tugas_aktif') ?: 1;

        return [
            'jumlahPerStatus' => $this->hitungPerStatus(Permintaan::query()),
            'selesaiBulanIni' => $selesaiBulanIni,
            'trenSelesai' => $trenSelesai,
            'mendekatiTenggat' => $this->mendekatiTenggat(Permintaan::query()),
            'editors' => $editors,
            'maxBeban' => $maxBeban,
            'permintaanTerbaru' => Permintaan::with(['pemohon', 'editor'])
                ->latest('tanggal_permintaan')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * Data khusus editor: hanya permintaan yang ditugaskan kepadanya.
     */
    private function dataEditor(): array
    {
        return [
            'jumlahPerStatus' => $this->hitungPerStatus($this->tugasSaya()),
            'mendekatiTenggat' => $this->mendekatiTenggat($this->tugasSaya()),
            'tugasTerbaru' => $this->tugasSaya()
                ->with('pemohon')
                ->latest('tanggal_permintaan')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * Data khusus pemohon: hanya permintaan yang ia ajukan.
     */
    private function dataPemohon(): array
    {
        return [
            'jumlahPerStatus' => $this->hitungPerStatus($this->permintaanSaya()),
            'menungguPersetujuan' => $this->permintaanSaya()
                ->where('status', 'menunggu_persetujuan')
                ->latest('tanggal_permintaan')
                ->get(),
            'permintaanTerbaruSaya' => $this->permintaanSaya()
                ->with('editor')
                ->latest('tanggal_permintaan')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * Hitung jumlah permintaan per status.
     *
     * selectRaw + groupBy menghasilkan satu baris per status (status, jumlah),
     * lalu pluck('jumlah', 'status') mengubahnya jadi ['diajukan' => 4, ...].
     * Hasil itu ditimpa ke atas daftar Permintaan::STATUS supaya status yang
     * belum punya data tetap muncul dengan angka 0, bukan hilang dari kartu.
     *
     * @param  Builder<Permintaan>  $query
     * @return array<string, int>
     */
    private function hitungPerStatus(Builder $query): array
    {
        $hitungan = $query->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return collect(Permintaan::STATUS)
            ->map(fn (string $label, string $status) => (int) ($hitungan[$status] ?? 0))
            ->all();
    }

    /**
     * Jumlah permintaan selesai pada bulan & tahun dari waktu yang diberikan.
     */
    private function hitungSelesaiPada(CarbonInterface $waktu): int
    {
        return Permintaan::where('status', 'selesai')
            ->whereMonth('updated_at', $waktu->month)
            ->whereYear('updated_at', $waktu->year)
            ->count();
    }

    /**
     * Permintaan yang tenggatnya jatuh dalam 3 hari ke depan dan belum selesai.
     *
     * @param  Builder<Permintaan>  $query
     * @return Collection<int, Permintaan>
     */
    private function mendekatiTenggat(Builder $query): Collection
    {
        $daftar = $query->with(['pemohon', 'editor'])
            ->whereNotIn('status', ['selesai'])
            ->whereBetween('tanggal_dibutuhkan', [today(), today()->addDays(3)])
            ->orderBy('tanggal_dibutuhkan')
            ->limit(5)
            ->get();

        // today()->diffInDays($target, false) = selisih BERTANDA dari hari ini
        // ke tenggat: 0 berarti jatuh tempo hari ini, 1 besok, dan seterusnya.
        // Query di atas menjamin tenggat >= hari ini, jadi hasilnya tidak minus.
        // Carbon mengembalikan float (2.0), di-cast ke int agar tercetak "H-2".
        // hari_tersisa bukan kolom database, hanya atribut tempelan untuk view.
        return $daftar->each(function (Permintaan $item) {
            $item->hari_tersisa = (int) today()->diffInDays($item->tanggal_dibutuhkan, false);
        });
    }

    /**
     * Query dasar: permintaan yang ditugaskan ke editor yang sedang login.
     *
     * @return Builder<Permintaan>
     */
    private function tugasSaya(): Builder
    {
        return Permintaan::where('id_editor', auth()->id());
    }

    /**
     * Query dasar: permintaan yang diajukan pemohon yang sedang login.
     *
     * @return Builder<Permintaan>
     */
    private function permintaanSaya(): Builder
    {
        return Permintaan::where('id_pemohon', auth()->id());
    }
}
