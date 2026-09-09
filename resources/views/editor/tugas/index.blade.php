<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
            {{ __('Tugas Desain Saya') }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto">
        <x-hasil-cari :cari="$cari" :jumlah="$jumlahTampil" :reset="route('editor.tugas.index')" />

        {{-- Filter bar: cukup status saja untuk halaman editor --}}
        <form method="GET" action="{{ route('editor.tugas.index') }}" class="fbar">
            {{-- Jaga kata kunci pencarian saat filter di-submit --}}
            <input type="hidden" name="cari" value="{{ $cari }}">

            <div class="fbar-item">
                <x-input-label for="f-status" :value="__('Status')" />
                <x-select-input id="f-status" name="status" class="block mt-1 w-full">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Permintaan::STATUS as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <button type="submit" class="btn btn-biru btn-sm">{{ __('Saring') }}</button>

            @if ($status)
                <a href="{{ route('editor.tugas.index') }}" class="btn btn-ghost btn-sm">{{ __('Reset') }}</a>
            @endif

            <span class="fbar-info">
                Menampilkan {{ $jumlahTampil }} dari {{ $totalSemua }} tugas
            </span>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Pemohon</th>
                            <th>Prioritas</th>
                            <th>Status</th>
                            <th>Tenggat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($tugas as $item)
                            <tr>
                                <td class="font-medium text-bps-muted whitespace-nowrap">{{ $item->kode_tiket }}</td>

                                <td>
                                    <span class="font-medium">{{ $item->judul }}</span>
                                    <div class="sub">{{ $item->labelJenis() }} &middot; {{ $item->kategori }}</div>
                                </td>

                                <td>
                                    {{ $item->pemohon?->name ?? '—' }}
                                    <div class="sub">{{ $item->pemohon?->tim ?? 'Tanpa tim' }}</div>
                                </td>

                                <td><x-badge-prioritas :prioritas="$item->prioritas" /></td>
                                <td><x-badge-status :status="$item->status" /></td>

                                <td class="whitespace-nowrap">
                                    {{ $item->tanggal_dibutuhkan->locale('id')->translatedFormat('d M Y') }}
                                </td>

                                <td>
                                    @if ($item->status === 'dikerjakan')
                                        <a href="{{ route('editor.tugas.show', $item) }}" class="btn btn-primary btn-sm">
                                            {{ __('Upload Hasil') }}
                                        </a>
                                    @else
                                        <a href="{{ route('editor.tugas.show', $item) }}" class="btn btn-ghost btn-sm">
                                            {{ __('Detail') }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-bps-muted py-10">
                                    @if ($status)
                                        Tidak ada tugas dengan status ini.
                                    @else
                                        Belum ada tugas desain yang ditugaskan kepada Anda.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
