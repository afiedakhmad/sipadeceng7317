@props(['status'])

@php
    // Label Indonesia + kelas warna. Warnanya sendiri didefinisikan sebagai
    // variabel CSS di app.css, sehingga mode gelap otomatis memakai versi
    // latar transparan + teks cerah tanpa mengubah komponen ini.
    $peta = [
        'diajukan' => ['Diajukan', 'badge-netral'],
        'diverifikasi' => ['Diverifikasi', 'badge-biru'],
        'dikerjakan' => ['Dikerjakan', 'badge-oranye'],
        'menunggu_persetujuan' => ['Menunggu Persetujuan', 'badge-ungu'],
        'selesai' => ['Selesai', 'badge-hijau'],
    ];

    [$label, $warna] = $peta[$status] ?? [$status, 'badge-netral'];
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$warna]) }}>
    {{ $label }}
</span>
