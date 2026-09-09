{{--
    Dashboard admin & pimpinan: data skala seluruh sistem.
    Variabel dari DashboardController::dataPenyelia().
--}}

{{-- Baris statistik --}}
<div class="stat-row">
    @include('dashboard.kartu-status')

    <div class="stat">
        <div class="stat-label">
            <span class="stat-dot bg-bps-green"></span>
            <span class="truncate">Selesai bulan ini</span>
        </div>

        <div class="stat-angka">{{ $selesaiBulanIni }}</div>

        {{-- Teks tren hanya tampil kalau bulan lalu ada datanya (tidak null) --}}
        @if (! is_null($trenSelesai))
            <div class="stat-tren {{ $trenSelesai >= 0 ? 'tren-naik' : 'tren-turun' }}">
                {{ $trenSelesai >= 0 ? '▲' : '▼' }} {{ abs($trenSelesai) }}% dari bulan lalu
            </div>
        @endif
    </div>
</div>

<div class="grid2">
    {{-- Mendekati tenggat --}}
    <div class="card">
        <div class="card-judul">Mendekati Tenggat</div>

        @if ($mendekatiTenggat->isEmpty())
            <div class="card-kosong">Tidak ada permintaan yang jatuh tempo dalam 3 hari ke depan.</div>
        @else
            <ul class="dl">
                @foreach ($mendekatiTenggat as $item)
                    @php
                        // hari_tersisa dihitung di controller: 0 = hari ini, 1 = besok, dst.
                        $sisa = $item->hari_tersisa;
                        $labelTenggat = $sisa <= 0 ? 'Hari ini' : 'H-'.$sisa;
                        $kelasTenggat = $sisa <= 1 ? 'h-red' : 'h-org';
                    @endphp

                    <li class="dl-item">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-bps-text truncate">
                                {{ $item->judul }}
                            </div>
                            <div class="text-xs text-bps-muted truncate">
                                {{ $item->pemohon?->tim ?? 'Tanpa tim' }}
                                &middot;
                                {{ $item->editor?->name ?? 'belum ditugaskan' }}
                            </div>
                        </div>

                        <span class="hbadge {{ $kelasTenggat }}">{{ $labelTenggat }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Beban kerja editor --}}
    <div class="card">
        <div class="card-judul">Beban Kerja Editor</div>

        @if ($editors->isEmpty())
            <div class="card-kosong">Belum ada pengguna dengan peran editor.</div>
        @else
            <div class="wl">
                @foreach ($editors as $editor)
                    @php
                        // Ambil huruf pertama dari maksimal dua kata nama sebagai avatar.
                        $inisial = collect(explode(' ', $editor->name))
                            ->filter()
                            ->take(2)
                            ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
                            ->implode('');

                        // maxBeban sudah dijamin minimal 1 di controller (anti bagi nol).
                        $lebar = $editor->tugas_aktif > 0
                            ? round($editor->tugas_aktif / $maxBeban * 100)
                            : 0;
                    @endphp

                    <div class="wl-item">
                        <span class="wl-avatar">{{ $inisial }}</span>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-medium text-bps-text truncate">{{ $editor->name }}</span>
                                <span class="text-xs text-bps-muted whitespace-nowrap">{{ $editor->tugas_aktif }} aktif</span>
                            </div>

                            <div class="track">
                                <div class="fill" style="width: {{ $lebar }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach

                @if ($editors->contains(fn ($editor) => $editor->tugas_aktif >= 3))
                    <p class="text-xs" style="color: var(--badge-oranye-teks)">
                        Ada editor dengan 3 tugas aktif atau lebih. Pertimbangkan menyebar penugasan berikutnya.
                    </p>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- Permintaan terbaru --}}
<div class="card">
    <div class="card-judul">Permintaan Terbaru</div>

    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Judul</th>
                    <th>Pemohon</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Editor</th>
                    <th>Tenggat</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($permintaanTerbaru as $item)
                    <tr>
                        <td class="font-medium text-bps-muted whitespace-nowrap">{{ $item->kode_tiket }}</td>

                        <td>
                            <span class="font-medium">{{ $item->judul }}</span>
                            <div class="text-xs text-bps-muted">{{ $item->labelJenis() }}</div>
                        </td>

                        <td>
                            {{ $item->pemohon?->name ?? '—' }}
                            @if ($item->pemohon?->tim)
                                <div class="text-xs text-bps-muted">{{ $item->pemohon->tim }}</div>
                            @endif
                        </td>

                        <td><x-badge-prioritas :prioritas="$item->prioritas" /></td>
                        <td><x-badge-status :status="$item->status" /></td>
                        <td>{{ $item->editor?->name ?? '—' }}</td>

                        <td class="whitespace-nowrap">
                            {{ $item->tanggal_dibutuhkan->locale('id')->translatedFormat('d M') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-bps-muted py-8">Belum ada permintaan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
