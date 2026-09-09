{{--
    Dashboard editor: hanya permintaan yang ditugaskan kepadanya.
    Variabel dari DashboardController::dataEditor().
--}}

<div class="stat-row">
    @include('dashboard.kartu-status')
</div>

<div class="grid2">
    {{-- Mendekati tenggat (tugas sendiri) --}}
    <div class="card">
        <div class="card-judul">Tenggat Terdekat</div>

        @if ($mendekatiTenggat->isEmpty())
            <div class="card-kosong">Tidak ada tugas yang jatuh tempo dalam 3 hari ke depan.</div>
        @else
            <ul class="dl">
                @foreach ($mendekatiTenggat as $item)
                    @php
                        $sisa = $item->hari_tersisa;
                        $labelTenggat = $sisa <= 0 ? 'Hari ini' : 'H-'.$sisa;
                        $kelasTenggat = $sisa <= 1 ? 'h-red' : 'h-org';
                    @endphp

                    <li class="dl-item">
                        <div class="min-w-0">
                            <a href="{{ route('editor.tugas.show', $item) }}"
                               class="text-sm font-medium text-bps-blue hover:underline truncate block">
                                {{ $item->judul }}
                            </a>
                            <div class="text-xs text-bps-muted truncate">
                                {{ $item->pemohon?->name ?? '—' }}
                                @if ($item->pemohon?->tim)
                                    &middot; {{ $item->pemohon->tim }}
                                @endif
                            </div>
                        </div>

                        <span class="hbadge {{ $kelasTenggat }}">{{ $labelTenggat }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Tugas terbaru --}}
    <div class="card">
        <div class="card-judul">Tugas Terbaru</div>

        <div class="overflow-x-auto">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Judul</th>
                        <th>Status</th>
                        <th>Tenggat</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($tugasTerbaru as $item)
                        <tr>
                            <td class="font-medium text-bps-muted whitespace-nowrap">{{ $item->kode_tiket }}</td>

                            <td>
                                <a href="{{ route('editor.tugas.show', $item) }}"
                                   class="font-medium text-bps-blue hover:underline">
                                    {{ $item->judul }}
                                </a>
                                <div class="text-xs text-bps-muted">{{ $item->pemohon?->name ?? '—' }}</div>
                            </td>

                            <td><x-badge-status :status="$item->status" /></td>

                            <td class="whitespace-nowrap">
                                {{ $item->tanggal_dibutuhkan->locale('id')->translatedFormat('d M') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-bps-muted py-8">Belum ada tugas untuk Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
