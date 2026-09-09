@props(['prioritas'])

@php
    $peta = [
        'rendah' => ['Rendah', 'badge-netral'],
        'sedang' => ['Sedang', 'badge-oranye'],
        'tinggi' => ['Tinggi', 'badge-merah'],
    ];

    [$label, $warna] = $peta[$prioritas] ?? [$prioritas, 'badge-netral'];
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$warna]) }}>
    {{ $label }}
</span>
