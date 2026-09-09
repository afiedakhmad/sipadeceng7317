<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
            {{ __('Kalender Konten') }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto">
        @if ($kalender->isEmpty())
            {{-- Empty state ramah, bukan tabel kosong --}}
            <div class="card">
                <div class="p-10 text-center">
                    <div class="mx-auto w-12 h-12 rounded-full bg-bps-blue/10 text-bps-blue flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5h18v7.5" />
                        </svg>
                    </div>

                    <h3 class="mt-4 font-heading font-semibold text-bps-text">Belum ada konten terjadwal</h3>

                    <p class="mt-1 text-sm text-bps-muted max-w-md mx-auto">
                        Konten akan muncul di sini otomatis setelah permintaan jenis
                        Konten Media Sosial disetujui.
                    </p>
                </div>
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Tanggal Tayang</th>
                                <th>Judul Konten</th>
                                <th>Platform</th>
                                <th>Caption</th>
                                <th>PIC Caption</th>
                                <th>Status Tayang</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($kalender as $item)
                                @php
                                    // Penanda halus untuk konten yang tayang hari ini.
                                    $tayangHariIni = $item->tanggal_tayang->isToday();

                                    $warnaTayang = $item->status_tayang === 'tayang'
                                        ? 'badge-hijau'
                                        : 'badge-biru';
                                @endphp

                                <tr class="{{ $tayangHariIni ? 'bg-bps-orange/5' : '' }}">
                                    <td class="whitespace-nowrap font-medium">
                                        {{ $item->tanggal_tayang->locale('id')->translatedFormat('d M Y') }}

                                        @if ($tayangHariIni)
                                            <div class="text-[11px] font-semibold text-bps-orange">Hari ini</div>
                                        @endif
                                    </td>

                                    <td>
                                        <span class="font-medium">{{ $item->permintaan?->judul ?? '—' }}</span>
                                        @if ($item->permintaan)
                                            <div class="sub">{{ $item->permintaan->kategori }}</div>
                                        @endif
                                    </td>

                                    <td>{{ $item->permintaan?->platform ?? '—' }}</td>

                                    <td class="max-w-xs">
                                        {{-- Dipotong agar tabel tidak melebar --}}
                                        {{ $item->caption ? \Illuminate\Support\Str::limit($item->caption, 80) : '—' }}
                                    </td>

                                    <td>{{ $item->pic_caption ?: '—' }}</td>

                                    <td>
                                        <span class="badge {{ $warnaTayang }}">
                                            {{ $item->labelStatusTayang() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
