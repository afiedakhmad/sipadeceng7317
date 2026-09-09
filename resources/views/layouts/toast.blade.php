@php
    /*
     * Diambil dari kunci flash yang SUDAH dipakai controller ('sukses').
     * 'galat'/'error' disiapkan untuk pesan kegagalan; belum ada controller
     * yang mengirimnya, tapi jalurnya sudah siap dipakai kapan saja.
     */
    $pesanSukses = session('sukses') ?? session('success');
    $pesanGalat = session('galat') ?? session('error');
@endphp

@if ($pesanSukses || $pesanGalat)
    <div class="toast-wrap" aria-live="polite">
        @foreach ([['sukses', $pesanSukses], ['galat', $pesanGalat]] as [$jenis, $pesan])
            @continue(! $pesan)

            <div x-data="{ tampil: false }"
                 x-init="$nextTick(() => tampil = true); setTimeout(() => tampil = false, 3000)"
                 x-show="tampil"
                 x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-6"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 translate-y-6"
                 class="toast {{ $jenis === 'sukses' ? 'toast-sukses' : 'toast-galat' }}"
                 role="status">
                <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    @if ($jenis === 'sukses')
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    @else
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M12 3l9 16.5H3L12 3z" />
                    @endif
                </svg>

                <span class="flex-1 leading-snug">{{ $pesan }}</span>

                <button type="button" @click="tampil = false" class="toast-tutup" aria-label="Tutup notifikasi">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endforeach
    </div>
@endif
