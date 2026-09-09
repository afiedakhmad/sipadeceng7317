<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
                    {{ __('Laporan') }}
                </h2>

                <p class="mt-1 text-sm text-bps-muted">
                    Laporan otomatis kinerja pelayanan desain &mdash; dihasilkan langsung dari data sistem.
                </p>
            </div>

            {{-- Pemilih periode + tombol unduh; keduanya disembunyikan saat dicetak --}}
            <div class="tanpa-cetak flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('laporan.index') }}" class="flex items-center gap-2">
                    <label class="sr-only" for="periode">Periode laporan</label>

                    <select id="periode"
                            name="periode"
                            class="kolom-isian text-sm"
                            onchange="this.form.submit()">
                        @foreach ($daftarPeriode as $pilihan)
                            <option value="{{ $pilihan->format('Y-m') }}"
                                    @selected($pilihan->month === $bulanTerpilih && $pilihan->year === $tahunTerpilih)>
                                {{ $pilihan->locale('id')->translatedFormat('F Y') }}
                            </option>
                        @endforeach
                    </select>

                    {{-- Cadangan kalau JavaScript mati --}}
                    <noscript>
                        <button type="submit" class="btn btn-biru btn-sm">Tampilkan</button>
                    </noscript>
                </form>

                <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
                    {{ __('Unduh Laporan') }}
                </button>
            </div>
        </div>
    </x-slot>

    {{-- Kepala dokumen: hanya muncul di hasil cetak --}}
    <div class="cetak-saja cetak-kop">
        @if (file_exists(public_path('images/logo-sipadeceng.png')))
            <img src="{{ asset('images/logo-sipadeceng.png') }}" alt="Logo" class="cetak-logo">
        @endif

        <div>
            <div class="cetak-instansi">BPS Kabupaten Luwu</div>
            <div class="cetak-judul">Laporan Kinerja Pelayanan Desain &mdash; SIPADECENG</div>
            <div class="cetak-meta">
                Periode {{ $periode }}
                &middot;
                Dicetak {{ now()->locale('id')->translatedFormat('d F Y, H:i') }}
            </div>
        </div>
    </div>

    @php
        // Warna potongan donut & legenda. Disamakan dengan komponen
        // <x-badge-status> supaya konsisten dengan halaman lain.
        // Harus berupa nilai hex, bukan class Tailwind, karena dipakai
        // di dalam string conic-gradient pada atribut style.
        $warnaStatus = [
            'selesai' => 'var(--grafik-selesai)',
            'menunggu_persetujuan' => 'var(--grafik-menunggu)',
            'dikerjakan' => 'var(--grafik-dikerjakan)',
            'diverifikasi' => 'var(--grafik-diverifikasi)',
            'diajukan' => 'var(--grafik-diajukan)',
        ];

        $adaData = $komposisiStatus->sum('jumlah') > 0;

        // Susun stop conic-gradient dari persentase kumulatif yang sudah
        // dihitung controller: "warna dariPersen sampaiPersen".
        // Potongan berjumlah 0 dilewati supaya tidak menambah stop kosong.
        $stopGradien = $komposisiStatus
            ->filter(fn ($bagian) => $bagian['jumlah'] > 0)
            ->map(fn ($bagian) => sprintf(
                '%s %s%% %s%%',
                $warnaStatus[$bagian['status']],
                $bagian['kumulatif_awal'],
                $bagian['kumulatif_akhir'],
            ))
            ->implode(', ');
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Tiga kartu ringkasan --}}
        <div class="rep-stats">
            <div class="stat">
                <div class="stat-label">
                    <span class="stat-dot bg-bps-blue"></span>
                    <span class="truncate">Total permintaan bulan ini</span>
                </div>

                <div class="stat-angka">{{ $totalBulanIni }}</div>

                @if ($trenTotal !== null)
                    <div class="stat-tren {{ $trenTotal >= 0 ? 'tren-naik' : 'tren-turun' }}">
                        {{ $trenTotal >= 0 ? '▲' : '▼' }} {{ abs($trenTotal) }}% dari bulan lalu
                    </div>
                @endif
            </div>

            <div class="stat">
                <div class="stat-label">
                    <span class="stat-dot bg-bps-orange"></span>
                    <span class="truncate">Rata-rata waktu penyelesaian</span>
                </div>

                <div class="stat-angka">
                    @if ($rataRataHari !== null)
                        {{ number_format($rataRataHari, 1, ',', '.') }}
                        <span class="text-base font-medium text-bps-muted">hari</span>
                    @else
                        &mdash;
                    @endif
                </div>
            </div>

            <div class="stat">
                <div class="stat-label">
                    <span class="stat-dot bg-bps-green"></span>
                    <span class="truncate">Selesai tepat waktu</span>
                </div>

                <div class="stat-angka">
                    @if ($persenTepatWaktu !== null)
                        {{ $persenTepatWaktu }}<span class="text-base font-medium text-bps-muted">%</span>
                    @else
                        &mdash;
                    @endif
                </div>
            </div>
        </div>

        <div class="chart-row">
            {{-- Grafik bar per jenis desain --}}
            <div class="card">
                <div class="card-judul">Permintaan per Jenis Desain</div>

                @if ($perJenis->isEmpty())
                    <div class="card-kosong">Belum ada permintaan pada periode ini.</div>
                @else
                    <div class="bar-c">
                        @foreach ($perJenis as $item)
                            <div class="bar-item">
                                <div class="bar-head">
                                    <span class="text-bps-text truncate">{{ $item->kategori }}</span>
                                    <span class="font-semibold text-bps-text">{{ $item->jumlah }}</span>
                                </div>

                                <div class="bar-track">
                                    {{-- maxJenis dijamin minimal 1 di controller (anti bagi nol) --}}
                                    <div class="bar-fill" style="width: {{ round($item->jumlah / $maxJenis * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Donut komposisi status --}}
            <div class="card">
                <div class="card-judul">Komposisi Status</div>

                @if (! $adaData)
                    <div class="card-kosong">Belum ada permintaan pada periode ini.</div>
                @else
                    <div class="donut">
                        <div class="ring" style="background: conic-gradient({{ $stopGradien }})"></div>

                        <ul class="legend">
                            @foreach ($komposisiStatus as $bagian)
                                <li class="legend-item">
                                    <span class="legend-dot" style="background: {{ $warnaStatus[$bagian['status']] }}"></span>
                                    <span class="flex-1 text-bps-text truncate">{{ $bagian['label'] }}</span>
                                    <span class="font-semibold text-bps-text">{{ $bagian['jumlah'] }}</span>
                                    <span class="text-xs text-bps-muted w-12 text-right">
                                        {{ number_format($bagian['persen'], 1, ',', '.') }}%
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        {{-- Rekap per tim pemohon --}}
        <div class="card">
            <div class="card-judul">Rekap per Tim Pemohon</div>

            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Tim</th>
                            <th>Jumlah Permintaan</th>
                            <th>Selesai</th>
                            <th>Rata-rata Waktu</th>
                            <th>Tepat Waktu</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($rekapTim as $baris)
                            <tr>
                                <td class="font-medium">{{ $baris['tim'] }}</td>
                                <td>{{ $baris['jumlah'] }}</td>
                                <td>{{ $baris['selesai'] }}</td>

                                <td>
                                    @if ($baris['rata_rata'] !== null)
                                        {{ number_format($baris['rata_rata'], 1, ',', '.') }} hari
                                    @else
                                        &mdash;
                                    @endif
                                </td>

                                <td>
                                    @if ($baris['tepat_waktu_persen'] !== null)
                                        {{ $baris['tepat_waktu_persen'] }}%
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-bps-muted py-8">
                                    Belum ada permintaan pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Catatan kaki: hanya muncul di hasil cetak --}}
        <div class="cetak-saja cetak-kaki">
            Dicetak dari sistem SIPADECENG pada {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WITA.
        </div>
    </div>
</x-app-layout>
