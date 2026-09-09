<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
                {{ __('Permintaan Saya') }}
            </h2>

            <a href="{{ route('permintaan.create') }}" class="btn btn-primary">
                {{ __('Ajukan Permintaan') }}
            </a>
        </div>
    </x-slot>

    @php
        // Label pendek tiap tahap, urutannya mengikuti Permintaan::STATUS
        // (diajukan=0 ... selesai=4) yang dibaca lewat $item->urutan_status.
        $langkah = ['Diajukan', 'Diverifikasi', 'Dikerjakan', 'Persetujuan', 'Selesai'];
    @endphp

    <div class="max-w-5xl mx-auto space-y-4">
        <x-hasil-cari :cari="$cari" :jumlah="$permintaan->count()" :reset="route('permintaan.index')" />

        @if ($errors->any())
            <div class="kotak-galat">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @forelse ($permintaan as $item)
            <div class="card" x-data="{ formRevisi: false }">
                <div class="p-5">
                    {{-- Kepala kartu: badge, judul, info ringkas --}}
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge-status :status="$item->status" />
                                <x-badge-prioritas :prioritas="$item->prioritas" />
                            </div>

                            <h3 class="mt-2 font-heading font-semibold text-bps-text">
                                <a href="{{ route('permintaan.show', $item) }}" class="hover:text-bps-blue">
                                    {{ $item->judul }}
                                </a>
                            </h3>

                            <div class="mt-1 text-xs text-bps-muted">
                                {{ $item->kode_tiket }}
                                &middot; {{ $item->labelJenis() }} &middot; {{ $item->kategori }}
                            </div>

                            <div class="mt-0.5 text-xs text-bps-muted">
                                Diajukan {{ $item->tanggal_permintaan->locale('id')->translatedFormat('d M Y') }}
                                &middot;
                                @if ($item->status === 'selesai')
                                    Selesai {{ $item->updated_at->locale('id')->translatedFormat('d M Y') }}
                                @else
                                    Tenggat {{ $item->tanggal_dibutuhkan->locale('id')->translatedFormat('d M Y') }}
                                @endif
                            </div>
                        </div>

                        <a href="{{ route('permintaan.show', $item) }}" class="btn btn-ghost btn-sm">
                            {{ __('Detail') }}
                        </a>
                    </div>

                    {{-- Stepper 5 tahap --}}
                    <div class="stepper">
                        @foreach ($langkah as $i => $label)
                            @php
                                // i < urutan  -> tahap sudah lewat  (done, hijau)
                                // i == urutan -> tahap sekarang     (now, oranye)
                                // i > urutan  -> belum dijalani     (abu-abu)
                                $kelas = $i < $item->urutan_status
                                    ? 'done'
                                    : ($i === $item->urutan_status ? 'now' : '');
                            @endphp

                            <div class="step {{ $kelas }}">
                                <span class="step-bulat">
                                    @if ($kelas === 'done')
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    @else
                                        {{ $i + 1 }}
                                    @endif
                                </span>

                                <span class="step-label">{{ $label }}</span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Aksi persetujuan, hanya saat hasil desain menunggu keputusan --}}
                    @if ($item->status === 'menunggu_persetujuan')
                        <div class="mt-5 pt-4 border-t border-bps-border">
                            <p class="text-sm text-bps-text">
                                Hasil desain sudah diunggah dan menunggu keputusan Anda.
                            </p>

                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <form method="POST" action="{{ route('permintaan.setujui', $item) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit" class="btn btn-hijau btn-sm">
                                        {{ __('Setujui Hasil') }}
                                    </button>
                                </form>

                                <button type="button"
                                        class="btn btn-ghost btn-sm"
                                        @click="formRevisi = ! formRevisi">
                                    {{ __('Minta Revisi') }}
                                </button>
                            </div>

                            {{-- Textarea revisi muncul saat tombol di atas ditekan --}}
                            <form method="POST"
                                  action="{{ route('permintaan.revisi', $item) }}"
                                  class="mt-3"
                                  x-show="formRevisi"
                                  x-cloak>
                                @csrf

                                <x-input-label for="catatan-{{ $item->id }}" :value="__('Catatan revisi')" />

                                <x-textarea-input id="catatan-{{ $item->id }}" name="catatan" rows="3"
                                                  class="block mt-1 w-full"
                                                  placeholder="Jelaskan bagian yang perlu diperbaiki."
                                                  required></x-textarea-input>

                                <div class="mt-3 flex justify-end">
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        {{ __('Kirim Catatan Revisi') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-kosong">
                    Belum ada permintaan.
                    <a href="{{ route('permintaan.create') }}" class="text-bps-blue underline">Ajukan yang pertama</a>.
                </div>
            </div>
        @endforelse
    </div>
</x-app-layout>
