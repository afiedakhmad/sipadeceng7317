@php
    $user = auth()->user();

    $logoIkon = file_exists(public_path('images/logo-icon.png'))
        ? asset('images/logo-icon.png')
        : (file_exists(public_path('images/logo-sipadeceng.png'))
            ? asset('images/logo-sipadeceng.png')
            : null);

    // Ikon SVG ditulis sebagai path (stroke currentColor) supaya ikut warna
    // teks menu dan tidak butuh pustaka ikon eksternal.
    $ikon = [
        'dashboard' => 'M3 12l9-9 9 9M5 10v10h14V10',
        'laporan' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'ajukan' => 'M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'punyaku' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z',
        'tugas' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z',
        'kelola' => 'M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z',
        'kalender' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5h18v7.5',
        'repositori' => 'M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z',
        'pengguna' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
    ];

    /*
     * Menu disusun sebagai data, bukan rangkaian @if yang berulang. Tiap item
     * punya 'tampil' berisi syarat perannya. Kelompok yang seluruh itemnya
     * tersaring habis tidak akan dirender sama sekali — termasuk label
     * kelompoknya — sesuai permintaan.
     */
    $kelompok = [
        'Pemantauan' => [
            [
                'label' => 'Dashboard',
                'href' => route('dashboard'),
                'aktif' => request()->routeIs('dashboard'),
                'ikon' => $ikon['dashboard'],
                'tampil' => true,
            ],
            [
                'label' => 'Laporan',
                'href' => route('laporan.index'),
                'aktif' => request()->routeIs('laporan.*'),
                'ikon' => $ikon['laporan'],
                'tampil' => $user?->isAdmin() || $user?->isPimpinan(),
            ],
        ],

        'Permintaan' => [
            [
                'label' => 'Ajukan Permintaan',
                'href' => route('permintaan.create'),
                'aktif' => request()->routeIs('permintaan.create'),
                'ikon' => $ikon['ajukan'],
                // Admin (Ketua Tim Humas) juga pegawai yang bisa mengajukan desain.
                'tampil' => $user?->isPemohon() || $user?->isAdmin(),
            ],
            [
                'label' => 'Permintaan Saya',
                'href' => route('permintaan.index'),
                'aktif' => request()->routeIs('permintaan.index') || request()->routeIs('permintaan.show'),
                'ikon' => $ikon['punyaku'],
                'tampil' => $user?->isPemohon() || $user?->isAdmin(),
            ],
            [
                'label' => 'Tugas Desain Saya',
                'href' => route('editor.tugas.index'),
                'aktif' => request()->routeIs('editor.tugas.*'),
                'ikon' => $ikon['tugas'],
                'badge' => $badgeTugas ?? 0,
                'tampil' => $user?->isEditor(),
            ],
            [
                'label' => 'Kelola Permintaan',
                'href' => route('admin.kelola.index'),
                'aktif' => request()->routeIs('admin.kelola.*'),
                'ikon' => $ikon['kelola'],
                'badge' => $badgeKelola ?? 0,
                'tampil' => $user?->isAdmin(),
            ],
        ],

        'Pengaturan' => [
            [
                'label' => 'Kalender Konten',
                'href' => route('kalender.index'),
                'aktif' => request()->routeIs('kalender.*'),
                'ikon' => $ikon['kalender'],
                'tampil' => $user?->isPemohon() || $user?->isAdmin() || $user?->isPimpinan(),
            ],
            [
                'label' => 'Repositori Aset',
                'href' => route('repositori.index'),
                'aktif' => request()->routeIs('repositori.*'),
                'ikon' => $ikon['repositori'],
                'tampil' => $user?->isAdmin() || $user?->isEditor(),
            ],
            [
                'label' => 'Manajemen Pengguna',
                'href' => route('admin.pengguna.index'),
                'aktif' => request()->routeIs('admin.pengguna.*'),
                'ikon' => $ikon['pengguna'],
                'tampil' => $user?->isAdmin(),
            ],
        ],
    ];
@endphp

<aside class="sb-aside fixed inset-y-0 left-0 z-40 w-[250px] flex flex-col sb-gradien transition-all duration-200 ease-in-out lg:translate-x-0"
       :class="sidebarTerbuka ? 'translate-x-0' : '-translate-x-full'">
    {{-- Brand --}}
    <div class="sb-brand flex items-center gap-3 px-4 py-5 border-b border-white/15">
        <div class="w-11 h-11 shrink-0 rounded-full bg-white flex items-center justify-center overflow-hidden shadow-sm">
            @if ($logoIkon)
                <img src="{{ $logoIkon }}" alt="Logo SIPADECENG" class="w-9 h-9 object-contain">
            @else
                <span class="font-heading font-bold text-bps-blue text-lg">SP</span>
            @endif
        </div>

        <div class="sb-brand-teks min-w-0">
            <div class="font-heading font-bold text-white leading-tight">SIPADECENG</div>
            <div class="text-[11px] text-white/70 leading-tight">BPS Kabupaten Luwu</div>
        </div>
    </div>

    {{-- Navigasi berkelompok --}}
    <nav class="flex-1 overflow-y-auto py-2">
        @foreach ($kelompok as $namaKelompok => $daftarMenu)
            @php
                $menuTampil = array_filter($daftarMenu, fn ($m) => $m['tampil']);
            @endphp

            {{-- Kelompok tanpa menu sama sekali dilewati, termasuk labelnya --}}
            @if (! empty($menuTampil))
                <div class="sb-group">
                    <div class="sb-group-label">{{ $namaKelompok }}</div>

                    <div class="space-y-1">
                        @foreach ($menuTampil as $menu)
                            <x-sidebar-link :href="$menu['href']"
                                            :active="$menu['aktif']"
                                            :icon="$menu['ikon']"
                                            :badge="$menu['badge'] ?? 0">
                                {{ $menu['label'] }}
                            </x-sidebar-link>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Identitas user + keluar --}}
    @auth
        <div class="border-t border-white/15 p-4">
            <a href="{{ route('profile.edit') }}"
               class="sb-akun block group"
               :title="ciut ? @js($user->name) : null">
                <div class="sb-akun-teks">
                    <div class="text-sm font-medium text-white truncate group-hover:underline">
                        {{ $user->name }}
                    </div>
                    <div class="text-[11px] text-white/70">
                        {{ $user->labelPeran() }}@if ($user->tim) &middot; {{ $user->tim }} @endif
                    </div>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf

                <button type="submit"
                        class="sb-keluar w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-md text-xs font-medium text-white bg-white/10 hover:bg-white/20 transition"
                        :title="ciut ? 'Log Out' : null">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M18 12H9m9 0l-3-3m3 3l-3 3" />
                    </svg>
                    <span class="sb-label">Log Out</span>
                </button>
            </form>
        </div>
    @endauth
</aside>
