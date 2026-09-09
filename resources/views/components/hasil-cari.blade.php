@props(['cari' => null, 'jumlah' => 0, 'reset'])

@if ($cari)
    <div class="mb-4 flex flex-wrap items-center gap-2 rounded-lg border border-bps-border bg-bps-kartu px-4 py-3 text-sm">
        <svg class="w-4 h-4 shrink-0 text-bps-muted" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
        </svg>

        <span class="text-bps-text">
            Hasil pencarian untuk: <strong>{{ $cari }}</strong>
            <span class="text-bps-muted">({{ $jumlah }} permintaan)</span>
        </span>

        <a href="{{ $reset }}" class="ms-auto text-bps-blue hover:text-bps-blue-dark underline">
            Hapus pencarian
        </a>
    </div>
@endif
