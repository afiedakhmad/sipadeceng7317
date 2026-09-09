<?php

namespace App\Http\Controllers;

use App\Models\Permintaan;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    /**
     * Label untuk pemohon yang belum mengisi kolom tim.
     */
    private const TANPA_TIM = 'Tanpa Tim';

    /**
     * Urutan status pada legenda dan potongan donut, dari tahap paling akhir
     * ke paling awal supaya "Selesai" tampil lebih dulu.
     */
    private const URUTAN_STATUS = [
        'selesai',
        'menunggu_persetujuan',
        'dikerjakan',
        'diverifikasi',
        'diajukan',
    ];

    /**
     * Laporan kinerja layanan desain untuk periode yang dipilih.
     *
     * Tanpa parameter ?bulan=&tahun=, periodenya bulan berjalan seperti semula.
     */
    public function index(Request $request): View
    {
        $bulanIni = $this->periodeTerpilih($request);

        // copy() penting: Carbon itu mutable, jadi subMonthNoOverflow() tanpa
        // copy akan MENGUBAH $bulanIni dan membuat seluruh laporan meleset
        // satu bulan.
        $bulanLalu = $bulanIni->copy()->subMonthNoOverflow();

        $totalBulanIni = $this->permintaanBulan($bulanIni)->count();
        $totalBulanLalu = $this->permintaanBulan($bulanLalu)->count();

        // Bulan lalu 0 => persentase tidak bisa dihitung (bagi nol) => null,
        // supaya Blade menyembunyikan teks trennya.
        $trenTotal = $totalBulanLalu > 0
            ? (int) round(($totalBulanIni - $totalBulanLalu) / $totalBulanLalu * 100)
            : null;

        // Satu query dipakai untuk dua metrik sekaligus: rata-rata lama
        // pengerjaan dan persentase tepat waktu. Jumlah baris "selesai" dalam
        // sebulan kecil, jadi aman diambil lalu dihitung di PHP.
        $selesai = $this->permintaanBulan($bulanIni)
            ->where('status', 'selesai')
            ->get(['tanggal_permintaan', 'tanggal_dibutuhkan', 'updated_at']);

        return view('laporan', [
            'totalBulanIni' => $totalBulanIni,
            'totalBulanLalu' => $totalBulanLalu,
            'trenTotal' => $trenTotal,
            'rataRataHari' => $this->rataRataHari($selesai),
            'persenTepatWaktu' => $this->persenTepatWaktu($selesai),
            ...$this->grafikPerJenis($bulanIni),
            'komposisiStatus' => $this->komposisiStatus($bulanIni),
            'rekapTim' => $this->rekapTim($bulanIni),
            'periode' => $bulanIni->locale('id')->translatedFormat('F Y'),
            'daftarPeriode' => $this->daftarPeriode($bulanIni),
            'bulanTerpilih' => $bulanIni->month,
            'tahunTerpilih' => $bulanIni->year,
        ]);
    }

    /**
     * Tentukan periode laporan dari query string, dengan penjagaan nilai.
     *
     * Bulan harus 1-12 dan tahun harus angka wajar; kalau tidak, parameternya
     * diabaikan dan laporan kembali ke bulan berjalan — bukan error.
     */
    private function periodeTerpilih(Request $request): CarbonInterface
    {
        $bulan = (int) $request->query('bulan');
        $tahun = (int) $request->query('tahun');

        // Dropdown mengirim satu parameter gabungan ?periode=YYYY-MM, karena
        // satu <select> tidak bisa mengirim dua parameter sekaligus tanpa
        // JavaScript. Bentuk ?bulan=&tahun= tetap didukung penuh.
        $gabungan = $request->query('periode');

        if (is_string($gabungan) && preg_match('/^(\d{4})-(\d{2})$/', $gabungan, $cocok)) {
            $tahun = (int) $cocok[1];
            $bulan = (int) $cocok[2];
        }

        $sah = $bulan >= 1
            && $bulan <= 12
            && $tahun >= 2000
            && $tahun <= (int) now()->year + 1;

        return $sah
            ? Carbon::create($tahun, $bulan, 1)->startOfMonth()
            : now()->startOfMonth();
    }

    /**
     * Daftar bulan yang BENAR-BENAR punya data, terbaru di atas.
     *
     * Diambil dari tanggal_permintaan yang tersedia, bukan daftar 12 bulan
     * yang ditulis tetap. Pengelompokan per bulan dikerjakan di PHP supaya
     * portabel: fungsi YEAR()/MONTH() milik MySQL tidak ada di SQLite yang
     * dipakai test suite.
     *
     * @return Collection<int, CarbonInterface>
     */
    private function daftarPeriode(CarbonInterface $aktif): Collection
    {
        $daftar = Permintaan::query()
            ->select('tanggal_permintaan')
            ->distinct()
            ->orderByDesc('tanggal_permintaan')
            ->pluck('tanggal_permintaan')
            ->map(fn (CarbonInterface $tanggal) => $tanggal->format('Y-m'))
            ->unique()
            ->values();

        // Periode yang sedang dipilih selalu ikut ditampilkan, walau bulan itu
        // belum punya data — supaya dropdown tidak terlihat kosong/keliru.
        if (! $daftar->contains($aktif->format('Y-m'))) {
            $daftar = $daftar->push($aktif->format('Y-m'))->sortDesc()->values();
        }

        return $daftar->map(
            fn (string $kunci) => Carbon::createFromFormat('Y-m-d', $kunci.'-01')->startOfDay()
        );
    }

    /**
     * Rata-rata jumlah hari dari pengajuan sampai selesai.
     *
     * CATATAN: spesifikasi awal memakai SQL DATEDIFF(updated_at,
     * tanggal_permintaan). Fungsi itu hanya ada di MySQL — database
     * pengembangan — sedangkan test suite berjalan di SQLite, sehingga query
     * seperti itu akan error saat `php artisan test`. Karena itu selisihnya
     * dihitung di PHP dengan diffInDays(): hasilnya sama, tapi jalan di kedua
     * database. updated_at dipakai sebagai perkiraan tanggal selesai karena
     * tabel permintaan belum punya kolom tanggal_selesai.
     *
     * @param  Collection<int, Permintaan>  $selesai
     */
    private function rataRataHari(Collection $selesai): ?float
    {
        if ($selesai->isEmpty()) {
            return null;
        }

        $rata = $selesai->avg(
            fn (Permintaan $p) => $p->tanggal_permintaan->diffInDays($p->updated_at)
        );

        return round($rata, 1);
    }

    /**
     * Persentase permintaan selesai yang tuntas pada atau sebelum tenggat.
     *
     * Perbandingannya memakai toDateString() supaya jam tidak ikut dihitung:
     * selesai pukul berapa pun di hari tenggat tetap dianggap tepat waktu.
     *
     * @param  Collection<int, Permintaan>  $selesai
     */
    private function persenTepatWaktu(Collection $selesai): ?int
    {
        if ($selesai->isEmpty()) {
            return null;
        }

        $tepat = $selesai->filter(
            fn (Permintaan $p) => $p->updated_at->toDateString() <= $p->tanggal_dibutuhkan->toDateString()
        )->count();

        return (int) round($tepat / $selesai->count() * 100);
    }

    /**
     * Jumlah permintaan per kategori desain, terbanyak di atas.
     *
     * $maxJenis dihitung di sini (bukan di Blade) supaya view tinggal memakai
     * round($item->jumlah / $maxJenis * 100) untuk lebar bar. ?: 1 mencegah
     * pembagian dengan nol saat belum ada data sama sekali.
     *
     * @return array{perJenis: Collection, maxJenis: int}
     */
    private function grafikPerJenis(CarbonInterface $waktu): array
    {
        $perJenis = $this->permintaanBulan($waktu)
            ->selectRaw('kategori, count(*) as jumlah')
            ->groupBy('kategori')
            ->orderByDesc('jumlah')
            ->get();

        return [
            'perJenis' => $perJenis,
            'maxJenis' => (int) ($perJenis->max('jumlah') ?: 1),
        ];
    }

    /**
     * Komposisi status + persentase KUMULATIF untuk conic-gradient donut.
     *
     * Kenapa perlu kumulatif? conic-gradient tidak menerima "besar potongan",
     * melainkan "dari sudut berapa sampai sudut berapa". Jadi kalau ada
     * Selesai 50%, Dikerjakan 30%, Diajukan 20%, CSS-nya harus berbunyi:
     *
     *     conic-gradient(hijau 0% 50%, oranye 50% 80%, abu 80% 100%)
     *                           ^  ^          ^  ^         ^   ^
     *                        awal akhir    awal akhir   awal akhir
     *
     * Angka "awal" tiap potongan = jumlah persen semua potongan sebelumnya.
     * Cara menghitungnya: siapkan satu variabel penampung $kumulatif = 0,
     * lalu untuk setiap status: catat $kumulatif sekarang sebagai awal,
     * tambahkan persen status ini ke $kumulatif, dan catat hasilnya sebagai
     * akhir. Variabel itu "dibawa" antar-iterasi memakai &$kumulatif
     * (referensi), jadi nilainya terus menumpuk sampai 100% di potongan
     * terakhir. Bisa juga pakai reduce(), tapi loop dengan penampung seperti
     * ini lebih gampang dibaca.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function komposisiStatus(CarbonInterface $waktu): Collection
    {
        // Pola yang sama seperti di dashboard: groupBy + pluck menghasilkan
        // array asosiatif ['selesai' => 4, 'dikerjakan' => 2, ...].
        $hitungan = $this->permintaanBulan($waktu)
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $total = (int) $hitungan->sum();

        $kumulatif = 0.0;

        return collect(self::URUTAN_STATUS)
            ->map(function (string $status) use ($hitungan, $total, &$kumulatif) {
                $jumlah = (int) ($hitungan[$status] ?? 0);
                $persen = $total > 0 ? $jumlah / $total * 100 : 0.0;

                $awal = $kumulatif;      // batas bawah potongan ini
                $kumulatif += $persen;   // penampung bertambah untuk iterasi berikutnya

                return [
                    'status' => $status,
                    'label' => Permintaan::STATUS[$status],
                    'jumlah' => $jumlah,
                    'persen' => round($persen, 1),
                    'kumulatif_awal' => round($awal, 2),
                    'kumulatif_akhir' => round($kumulatif, 2),
                ];
            })
            ->values();
    }

    /**
     * Rekap per tim pemohon.
     *
     * JOIN dipakai karena kolom "tim" ada di tabel users, sedangkan data yang
     * dihitung ada di tabel permintaan. Barisnya disambung lewat
     * users.id = permintaan.id_pemohon, lalu groupBy('users.tim') membuat satu
     * baris hasil per tim.
     *
     * SUM(CASE WHEN kondisi THEN 1 ELSE 0 END) adalah cara menghitung "berapa
     * baris yang memenuhi kondisi" di dalam satu query yang sudah di-groupBy:
     * tiap baris disulap jadi angka 1 (memenuhi) atau 0 (tidak), lalu
     * dijumlahkan. Ini dipilih daripada subquery terpisah karena lebih mudah
     * dibaca dan cukup satu kali jalan ke database.
     *
     * DATE(updated_at) <= tanggal_dibutuhkan membandingkan tanggal saja tanpa
     * jam; fungsi DATE() ada di MySQL maupun SQLite, jadi aman untuk test.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rekapTim(CarbonInterface $waktu): Collection
    {
        $baris = DB::table('permintaan')
            ->join('users', 'users.id', '=', 'permintaan.id_pemohon')
            ->whereMonth('permintaan.tanggal_permintaan', $waktu->month)
            ->whereYear('permintaan.tanggal_permintaan', $waktu->year)
            ->groupBy('users.tim')
            ->orderByDesc('jumlah')
            ->selectRaw('users.tim as tim')
            ->selectRaw('count(*) as jumlah')
            ->selectRaw("SUM(CASE WHEN permintaan.status = 'selesai' THEN 1 ELSE 0 END) as selesai")
            ->selectRaw("SUM(CASE WHEN permintaan.status = 'selesai' AND DATE(permintaan.updated_at) <= permintaan.tanggal_dibutuhkan THEN 1 ELSE 0 END) as tepat_waktu")
            ->get();

        $rataPerTim = $this->rataRataHariPerTim($waktu);

        return $baris->map(function (object $row) use ($rataPerTim) {
            // tim NULL (atau string kosong) tetap ditampilkan sebagai satu baris.
            $tim = $row->tim ?: self::TANPA_TIM;
            $selesai = (int) $row->selesai;

            return [
                'tim' => $tim,
                'jumlah' => (int) $row->jumlah,
                'selesai' => $selesai,
                'rata_rata' => $rataPerTim[$tim] ?? null,
                // Tidak ada yang selesai => persentase tidak terdefinisi (null),
                // bukan 0, supaya Blade bisa menampilkan "-".
                'tepat_waktu_persen' => $selesai > 0
                    ? (int) round((int) $row->tepat_waktu / $selesai * 100)
                    : null,
            ];
        })->values();
    }

    /**
     * Rata-rata lama pengerjaan per tim, dihitung di PHP.
     *
     * Alasannya sama seperti rataRataHari(): DATEDIFF tidak tersedia di SQLite.
     * Baris "selesai" bulan ini diambil beserta tim pemohonnya, dikelompokkan
     * memakai groupBy() milik Collection (bukan SQL), lalu tiap kelompok
     * dirata-ratakan.
     *
     * @return Collection<string, float>
     */
    private function rataRataHariPerTim(CarbonInterface $waktu): Collection
    {
        return DB::table('permintaan')
            ->join('users', 'users.id', '=', 'permintaan.id_pemohon')
            ->where('permintaan.status', 'selesai')
            ->whereMonth('permintaan.tanggal_permintaan', $waktu->month)
            ->whereYear('permintaan.tanggal_permintaan', $waktu->year)
            ->get(['users.tim', 'permintaan.tanggal_permintaan', 'permintaan.updated_at'])
            ->groupBy(fn (object $row) => $row->tim ?: self::TANPA_TIM)
            ->map(fn (Collection $rows) => round($rows->avg(
                fn (object $r) => Carbon::parse($r->tanggal_permintaan)->diffInDays(Carbon::parse($r->updated_at))
            ), 1));
    }

    /**
     * Query dasar: permintaan yang diajukan pada bulan & tahun tertentu.
     *
     * @return Builder<Permintaan>
     */
    private function permintaanBulan(CarbonInterface $waktu): Builder
    {
        return Permintaan::whereMonth('tanggal_permintaan', $waktu->month)
            ->whereYear('tanggal_permintaan', $waktu->year);
    }
}
