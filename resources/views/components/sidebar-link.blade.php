@props(['href', 'active' => false, 'icon' => null, 'badge' => null])

@php
    // Teks menu dipakai dua kali: sebagai label yang terlihat, dan sebagai
    // tooltip (atribut title) ketika sidebar sedang diciutkan.
    $label = trim($slot);
    $angka = (int) $badge;
@endphp

<a href="{{ $href }}"
   :title="ciut ? @js($label) : null"
   {{ $attributes->merge(['class' => 'sb-link relative flex items-center gap-3 px-4 py-2.5 text-sm border-l-4 transition '.($active
        ? 'bg-bps-orange/20 border-bps-orange text-white font-medium'
        : 'border-transparent text-white/75 hover:bg-white/10 hover:text-white')]) }}>
    @if ($icon)
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" />
        </svg>
    @endif

    <span class="sb-label min-w-0 truncate">{{ $label }}</span>

    @if ($angka > 0)
        <span class="sb-badge">{{ $angka > 99 ? '99+' : $angka }}</span>

        {{-- Saat sidebar ciut, label & badge disembunyikan; titik kecil ini
             menggantikannya supaya tetap kelihatan ada yang perlu ditangani.
             Kemunculannya diatur murni lewat CSS (.sidebar-ciut pada lg ke
             atas), bukan Alpine, supaya tidak salah tampil di layar sempit. --}}
        <span class="sb-dot" aria-hidden="true"></span>
    @endif
</a>
