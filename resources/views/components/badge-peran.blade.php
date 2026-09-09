@props(['peran'])

@php
    // Warna per peran, memakai palet BPS yang sudah dipakai halaman lain.
    $peta = [
        'admin' => ['Admin', 'bg-bps-blue-dark text-white'],
        'editor' => ['Editor', 'badge-biru'],
        'pemohon' => ['Pemohon', 'badge-netral'],
        'pimpinan' => ['Pimpinan', 'badge-oranye'],
    ];

    [$label, $warna] = $peta[$peran] ?? [$peran, 'badge-netral'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap '.$warna]) }}>
    {{ $label }}
</span>
