{{--
    Kartu jumlah permintaan per status.
    Butuh variabel: $jumlahPerStatus (array ['diajukan' => 4, ...] dari controller).
    Warna titik disamakan dengan komponen <x-badge-status> supaya konsisten.
--}}
@php
    $warnaTitik = [
        'diajukan' => 'bg-bps-muted',
        'diverifikasi' => 'bg-bps-blue',
        'dikerjakan' => 'bg-bps-orange',
        'menunggu_persetujuan' => 'bg-[var(--grafik-menunggu)]',
        'selesai' => 'bg-bps-green',
    ];
@endphp

@foreach (\App\Models\Permintaan::STATUS as $kunci => $label)
    <div class="stat">
        <div class="stat-label">
            <span class="stat-dot {{ $warnaTitik[$kunci] ?? 'bg-gray-400' }}"></span>
            <span class="truncate">{{ $label }}</span>
        </div>

        <div class="stat-angka">{{ $jumlahPerStatus[$kunci] }}</div>
    </div>
@endforeach
