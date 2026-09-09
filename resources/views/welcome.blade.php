<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>SIPADECENG — BPS Kabupaten Luwu</title>

        <meta name="description"
              content="Sistem Integrasi Pelayanan Administrasi Desain Cermat, Efisien, dan Tepat Guna — BPS Kabupaten Luwu.">

        {{-- Wajib paling atas: memasang data-theme sebelum CSS dimuat --}}
        @include('layouts.tema-awal')


        <!-- Fonts: Inter (body) + Poppins (heading) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="font-sans antialiased text-bps-text bg-bps-kartu overflow-x-hidden">
        @php
            $logo = file_exists(public_path('images/logo-sipadeceng.png'))
                ? asset('images/logo-sipadeceng.png')
                : null;

            $alur = [
                ['Diajukan', 'Pemohon mengisi formulir kebutuhan desain.'],
                ['Diverifikasi', 'Admin memeriksa kelengkapan dan menugaskan editor.'],
                ['Dikerjakan', 'Editor menggarap desain sesuai permintaan.'],
                ['Menunggu Persetujuan', 'Hasil diunggah dan menunggu keputusan pemohon.'],
                ['Selesai', 'Desain disetujui dan siap dipakai.'],
            ];

            $peran = [
                ['P', 'Pemohon', 'Mengajukan permintaan desain, memantau progresnya, lalu menyetujui hasil atau meminta revisi.', 'badge-netral'],
                ['E', 'Editor', 'Menggarap tugas desain yang ditugaskan kepadanya dan mengunggah hasilnya sebagai versi baru.', 'badge-biru'],
                ['A', 'Admin', 'Memverifikasi permintaan masuk, menugaskan editor, serta mengelola pengguna dan repositori aset.', 'bg-bps-blue-dark text-white'],
                ['Pi', 'Pimpinan', 'Memantau kinerja layanan lewat laporan dan rekap capaian tanpa perlu ikut mengelola data.', 'badge-oranye'],
            ];

            $fitur = [
                ['Permintaan Satu Pintu', 'Semua kebutuhan desain diajukan lewat satu formulir terstandar, tidak lagi tercecer di pesan pribadi.'],
                ['Pemantauan Status Real-time', 'Pemohon bisa melihat posisi permintaannya kapan saja tanpa perlu bertanya-tanya.'],
                ['Kalender Konten Otomatis', 'Konten media sosial yang disetujui langsung masuk jadwal tayang tanpa dicatat ulang.'],
                ['Repositori Aset Terpusat', 'Logo, template, dan berkas desain tersimpan rapi di satu tempat dan mudah ditemukan lagi.'],
            ];
        @endphp

        {{-- ===== Hero ===== --}}
        <header class="bg-gradient-to-br from-bps-blue to-bps-blue-dark text-white">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-24 text-center">
                @if ($logo)
                    <img src="{{ $logo }}" alt="Logo SIPADECENG"
                         class="mx-auto h-20 sm:h-24 w-auto object-contain bg-white rounded-2xl p-3 shadow-lg">
                @else
                    <div class="mx-auto w-20 h-20 rounded-2xl bg-white shadow-lg flex items-center justify-center">
                        <span class="font-heading font-bold text-2xl text-bps-blue">SP</span>
                    </div>
                @endif

                <h1 class="mt-6 font-heading font-bold text-4xl sm:text-5xl tracking-tight">
                    SIPADECENG
                </h1>

                <p class="mt-3 text-base sm:text-lg text-white/90 max-w-3xl mx-auto leading-relaxed">
                    Sistem Integrasi Pelayanan Administrasi Desain Cermat, Efisien, dan Tepat Guna
                </p>

                <p class="mt-2 text-sm font-medium text-bps-orange">
                    BPS Kabupaten Luwu
                </p>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    @auth
                        {{-- Sudah login: langsung arahkan ke dashboard, jangan minta login ulang --}}
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">
                            Masuk ke Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">
                            Masuk
                        </a>

                        <a href="{{ route('register') }}" class="btn btn-outline-putih">
                            Daftar
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- ===== Alur Pelayanan ===== --}}
        <section class="bg-bps-kartu">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
                <div class="text-center">
                    <h2 class="font-heading font-bold text-2xl sm:text-3xl text-bps-text">Alur Pelayanan</h2>
                    <p class="mt-2 text-sm text-bps-muted max-w-2xl mx-auto">
                        Setiap permintaan desain melewati lima tahap yang statusnya bisa dipantau
                        dari awal sampai selesai.
                    </p>
                </div>

                <div class="alur mt-12">
                    @foreach ($alur as $i => [$judul, $penjelasan])
                        <div class="alur-item">
                            <span class="alur-bulat">{{ $i + 1 }}</span>
                            <h3 class="alur-judul">{{ $judul }}</h3>
                            <p class="alur-teks">{{ $penjelasan }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== Peran Pengguna ===== --}}
        <section class="bg-bps-bg">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
                <div class="text-center">
                    <h2 class="font-heading font-bold text-2xl sm:text-3xl text-bps-text">Peran Pengguna</h2>
                    <p class="mt-2 text-sm text-bps-muted max-w-2xl mx-auto">
                        Setiap pengguna melihat menu dan data sesuai perannya masing-masing.
                    </p>
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($peran as [$inisial, $nama, $keterangan, $warna])
                        <div class="card h-full">
                            <div class="p-6">
                                <span class="inline-flex items-center justify-center w-11 h-11 rounded-full font-heading font-bold {{ $warna }}">
                                    {{ $inisial }}
                                </span>

                                <h3 class="mt-4 font-heading font-semibold text-bps-text">{{ $nama }}</h3>

                                <p class="mt-2 text-sm text-bps-muted leading-relaxed">{{ $keterangan }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== Manfaat / Fitur ===== --}}
        <section class="bg-bps-kartu">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-16">
                <div class="text-center">
                    <h2 class="font-heading font-bold text-2xl sm:text-3xl text-bps-text">Manfaat</h2>
                    <p class="mt-2 text-sm text-bps-muted max-w-2xl mx-auto">
                        Menggantikan permintaan desain lewat pesan pribadi yang sulit dilacak.
                    </p>
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($fitur as [$judul, $keterangan])
                        <div class="card h-full border-t-4 border-t-bps-orange">
                            <div class="p-6">
                                <h3 class="font-heading font-semibold text-bps-text">{{ $judul }}</h3>
                                <p class="mt-2 text-sm text-bps-muted leading-relaxed">{{ $keterangan }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== Footer ===== --}}
        <footer class="bg-bps-blue-dark text-white/80">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 text-center">
                <p class="font-heading font-semibold text-white">BPS Kabupaten Luwu &copy; 2026</p>

                <p class="mt-2 text-xs">
                    SIPADECENG adalah sistem internal. Akses dibatasi untuk pegawai dan mitra
                    BPS Kabupaten Luwu yang telah terdaftar.
                </p>
            </div>
        </footer>
    </body>
</html>
