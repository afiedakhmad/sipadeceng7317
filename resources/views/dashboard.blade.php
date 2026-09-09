<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    @php
        $user = auth()->user();

        $warnaBadge = match ($user->peran) {
            'admin' => 'badge-merah',
            'pimpinan' => 'badge-ungu',
            'editor' => 'badge-hijau',
            default => 'badge-biru',
        };
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Sapaan --}}
        <div class="card">
            <div class="p-6">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="font-heading text-lg font-semibold text-bps-text">
                        Selamat datang, {{ $user->name }}
                    </h3>

                    <span class="badge {{ $warnaBadge }}">
                        {{ $user->labelPeran() }}
                    </span>

                    @if ($user->tim)
                        <span class="badge badge-netral">
                            {{ $user->tim }}
                        </span>
                    @endif
                </div>

                <p class="mt-2 text-sm text-bps-muted">
                    Sistem Pelayanan Permintaan Desain — BPS Kabupaten Luwu.
                </p>
            </div>
        </div>

        {{-- Isi dashboard berbeda per peran --}}
        @if ($user->isAdmin() || $user->isPimpinan())
            @include('dashboard.penyelia')
        @elseif ($user->isEditor())
            @include('dashboard.editor')
        @else
            @include('dashboard.pemohon')
        @endif
    </div>
</x-app-layout>
