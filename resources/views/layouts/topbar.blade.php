@php
    $user = auth()->user();

    /*
     * Kotak pencarian mengarah ke halaman daftar yang SESUAI PERAN, bukan ke
     * satu route pencarian global. Dengan begitu pembatasan data di masing-
     * masing controller tetap berlaku apa adanya.
     *
     * Pimpinan tidak punya halaman daftar permintaan (Kelola Permintaan khusus
     * admin, dan perannya memang dibuat baca-saja), jadi kotak pencarian
     * disembunyikan untuknya.
     */
    $rutaCari = match (true) {
        $user?->isAdmin() => route('admin.kelola.index'),
        $user?->isEditor() => route('editor.tugas.index'),
        $user?->isPemohon() => route('permintaan.index'),
        default => null,
    };

    // Pimpinan hanya memantau; tidak ada antrean yang perlu ia tindaklanjuti.
    $pakaiLonceng = $user && ! $user->isPimpinan();
@endphp

<header class="tb-utama sticky top-0 z-20 bg-bps-kartu border-b border-bps-border">
    <div class="flex items-center gap-2 sm:gap-3 px-4 sm:px-6 py-3">
        {{-- Buka sidebar di layar sempit --}}
        <button type="button"
                @click="sidebarTerbuka = true"
                class="lg:hidden p-2 -ms-2 rounded-md text-bps-muted hover:bg-bps-bg hover:text-bps-text transition"
                aria-label="Buka menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>

        {{-- Ciutkan / lebarkan sidebar (hanya relevan di layar lebar) --}}
        <button type="button"
                @click="ciut = ! ciut"
                class="hidden lg:inline-flex p-2 -ms-2 rounded-md text-bps-muted hover:bg-bps-bg hover:text-bps-text transition"
                :title="ciut ? 'Lebarkan sidebar' : 'Ciutkan sidebar'"
                :aria-label="ciut ? 'Lebarkan sidebar' : 'Ciutkan sidebar'">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>

        <div class="flex-1 min-w-0">
            @isset($header)
                {{ $header }}
            @endisset
        </div>

        {{-- Pencarian --}}
        @if ($rutaCari)
            <form method="GET" action="{{ $rutaCari }}" class="hidden sm:block">
                <label class="sr-only" for="cari">Cari permintaan</label>

                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-bps-muted" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                        </svg>
                    </span>

                    <input type="search"
                           id="cari"
                           name="cari"
                           value="{{ request('cari') }}"
                           placeholder="Cari permintaan, pemohon…"
                           class="w-56 lg:w-72 ps-9 pe-3 py-2 text-sm rounded-md border-bps-border bg-bps-bg text-bps-text
                                  focus:bg-bps-kartu focus:border-bps-blue focus:ring-bps-blue">
                </div>
            </form>
        @endif

        {{-- Pengalih mode terang / gelap --}}
        <button type="button"
                @click="gantiTema()"
                class="p-2 rounded-md text-bps-muted hover:bg-bps-bg hover:text-bps-text transition"
                :title="tema === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
                :aria-label="tema === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'">
            {{-- Bulan: tampil saat mode terang (ajakan pindah ke gelap) --}}
            <svg x-show="tema !== 'dark'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
            </svg>

            {{-- Matahari: tampil saat mode gelap --}}
            <svg x-show="tema === 'dark'" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
            </svg>
        </button>

        {{-- Lonceng notifikasi --}}
        @if ($pakaiLonceng)
            <div class="relative" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape.window="buka = false">
                <button type="button"
                        @click="buka = ! buka"
                        class="relative p-2 rounded-md text-bps-muted hover:bg-bps-bg hover:text-bps-text transition"
                        :aria-expanded="buka"
                        aria-label="Notifikasi">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>

                    @if ($notifJumlah > 0)
                        <span class="absolute -top-0.5 -right-0.5 inline-flex items-center justify-center
                                     min-w-[1.15rem] h-[1.15rem] px-1 rounded-full bg-bps-orange
                                     text-white text-[10px] font-bold leading-none">
                            {{ $notifJumlah > 99 ? '99+' : $notifJumlah }}
                        </span>
                    @endif
                </button>

                <div x-show="buka"
                     x-cloak
                     x-transition.origin.top.right
                     class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-lg border border-bps-border bg-bps-kartu shadow-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-bps-border">
                        <p class="font-heading font-semibold text-sm text-bps-text">Perlu Ditindaklanjuti</p>
                    </div>

                    @forelse ($notifItem as $item)
                        <a href="{{ $item['tautan'] }}"
                           class="block px-4 py-3 border-b border-bps-border last:border-b-0 hover:bg-bps-bg transition">
                            <p class="text-sm font-medium text-bps-text truncate">{{ $item['judul'] }}</p>
                            <p class="mt-0.5 text-xs text-bps-muted">{{ $item['keterangan'] }}</p>
                        </a>
                    @empty
                        <p class="px-4 py-6 text-center text-sm text-bps-muted">
                            Tidak ada yang perlu ditindaklanjuti.
                        </p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</header>
