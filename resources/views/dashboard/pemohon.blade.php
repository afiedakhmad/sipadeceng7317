{{--
    Dashboard pemohon: hanya permintaan yang ia ajukan sendiri.
    Variabel dari DashboardController::dataPemohon().
--}}

<div class="stat-row">
    @include('dashboard.kartu-status')
</div>

{{-- Pengingat: hasil desain yang menunggu keputusan pemohon --}}
@if ($menungguPersetujuan->isNotEmpty())
    <div class="card border-bps-orange/40">
        <div class="card-judul flex items-center gap-2">
            <span class="stat-dot bg-bps-orange"></span>
            Perlu Tindakan Anda ({{ $menungguPersetujuan->count() }})
        </div>

        <ul class="dl">
            @foreach ($menungguPersetujuan as $item)
                <li class="dl-item">
                    <div class="min-w-0">
                        <a href="{{ route('permintaan.show', $item) }}"
                           class="text-sm font-medium text-bps-blue hover:underline truncate block">
                            {{ $item->judul }}
                        </a>
                        <div class="text-xs text-bps-muted">
                            {{ $item->kode_tiket }} &middot; hasil desain menunggu persetujuan Anda
                        </div>
                    </div>

                    <a href="{{ route('permintaan.show', $item) }}"
                       class="inline-flex items-center px-3 py-1.5 bg-bps-orange border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:brightness-95 transition whitespace-nowrap">
                        Tinjau
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Permintaan terbaru milik pemohon --}}
<div class="card">
    <div class="card-judul">Permintaan Terbaru Saya</div>

    <div class="overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Judul</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Editor</th>
                    <th>Tenggat</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($permintaanTerbaruSaya as $item)
                    <tr>
                        <td class="font-medium text-bps-muted whitespace-nowrap">{{ $item->kode_tiket }}</td>

                        <td>
                            <a href="{{ route('permintaan.show', $item) }}"
                               class="font-medium text-bps-blue hover:underline">
                                {{ $item->judul }}
                            </a>
                            <div class="text-xs text-bps-muted">{{ $item->labelJenis() }}</div>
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
                        <td colspan="6" class="text-center text-bps-muted py-8">
                            Belum ada permintaan.
                            <a href="{{ route('permintaan.create') }}" class="text-bps-blue underline">Ajukan yang pertama</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
