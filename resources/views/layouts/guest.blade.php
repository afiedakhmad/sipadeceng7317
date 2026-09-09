<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SIPADECENG') }}</title>

        {{-- Wajib paling atas: memasang data-theme sebelum CSS dimuat --}}
        @include('layouts.tema-awal')


        <!-- Fonts: Inter (body) + Poppins (heading) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="font-sans text-bps-text antialiased">
        @php
            $logoPenuh = file_exists(public_path('images/logo-sipadeceng.png'))
                ? asset('images/logo-sipadeceng.png')
                : (file_exists(public_path('images/logo-icon.png'))
                    ? asset('images/logo-icon.png')
                    : null);
        @endphp

        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-bps-bg">
            <a href="/" class="flex flex-col items-center gap-3">
                @if ($logoPenuh)
                    <img src="{{ $logoPenuh }}" alt="Logo SIPADECENG" class="h-16 object-contain">
                @else
                    <div class="w-16 h-16 rounded-full bg-gradient-to-b from-bps-blue to-bps-blue-dark flex items-center justify-center shadow-sm">
                        <span class="font-heading font-bold text-white text-xl">SP</span>
                    </div>
                @endif

                <div class="text-center">
                    <div class="font-heading font-bold text-xl text-bps-blue-dark">SIPADECENG</div>
                    <div class="text-xs text-bps-muted">BPS Kabupaten Luwu</div>
                </div>
            </a>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-bps-kartu shadow-md border border-bps-border overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
