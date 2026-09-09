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

    <body class="font-sans antialiased text-bps-text">
        {{--
            sidebarTerbuka : buka/tutup sidebar melayang di layar sempit (seperti sebelumnya).
            ciut           : mode ikon-saja di layar lebar; pilihannya diingat di localStorage
                             lewat $watch, jadi tidak kembali melebar setiap pindah halaman.
                             Efek visualnya ditangani class .sidebar-ciut di CSS, yang sengaja
                             dibatasi ke breakpoint lg supaya tampilan mobile tidak berubah.
        --}}
        <div x-data="{
                 sidebarTerbuka: false,
                 ciut: localStorage.getItem('sidebarCiut') === '1',

                 // Dibaca dari atribut yang sudah dipasang skrip di <head>,
                 // jadi ikonnya langsung benar tanpa berkedip.
                 tema: document.documentElement.getAttribute('data-theme') || 'light',

                 gantiTema() {
                     this.tema = this.tema === 'dark' ? 'light' : 'dark';
                     document.documentElement.setAttribute('data-theme', this.tema);
                     try { localStorage.setItem('tema', this.tema); } catch (e) {}
                 },
             }"
             x-init="$watch('ciut', nilai => localStorage.setItem('sidebarCiut', nilai ? '1' : '0'))"
             :class="ciut && 'sidebar-ciut'"
             class="min-h-screen bg-bps-bg">

            <!-- Latar gelap saat sidebar terbuka di layar kecil -->
            <div x-show="sidebarTerbuka"
                 x-cloak
                 x-transition.opacity
                 @click="sidebarTerbuka = false"
                 class="fixed inset-0 z-30 bg-black/40 lg:hidden"
                 aria-hidden="true"></div>

            @include('layouts.sidebar')

            <!-- Area kanan -->
            <div class="sb-main lg:pl-[250px] transition-all duration-200">
                @include('layouts.topbar')

                <!-- Konten halaman -->
                <main class="p-4 sm:p-6">
                    {{ $slot }}
                </main>
            </div>

            @include('layouts.toast')
        </div>
    </body>
</html>
