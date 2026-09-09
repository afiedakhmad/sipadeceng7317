import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // Mode gelap diaktifkan lewat atribut data-theme="dark" di elemen <html>,
    // bukan lewat media query, supaya pengguna bisa memilih sendiri.
    darkMode: ['selector', '[data-theme="dark"]'],

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                // Inter untuk body & tabel, Poppins untuk heading/brand.
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                heading: ['Poppins', ...defaultTheme.fontFamily.sans],
            },

            /*
             * Palet SIPADECENG.
             *
             * Nilainya TIDAK ditulis di sini lagi, melainkan mengacu ke variabel
             * CSS yang didefinisikan di resources/css/app.css (:root untuk mode
             * terang, [data-theme="dark"] untuk mode gelap). Dengan begitu satu
             * kelas seperti bg-bps-kartu otomatis mengikuti mode yang aktif.
             *
             * Variabelnya disimpan sebagai angka kanal ("27 117 187"), bukan hex,
             * supaya modifier transparansi Tailwind (mis. bg-bps-blue/10) tetap
             * bisa dipakai lewat placeholder <alpha-value>.
             */
            colors: {
                bps: {
                    // Warna merek — sama di kedua mode.
                    blue: 'rgb(var(--bps-blue) / <alpha-value>)',
                    'blue-dark': 'rgb(var(--bps-blue-dark) / <alpha-value>)',
                    orange: 'rgb(var(--bps-orange) / <alpha-value>)',
                    green: 'rgb(var(--bps-green) / <alpha-value>)',

                    // Warna berdasarkan peran — berubah mengikuti mode.
                    bg: 'rgb(var(--bg-halaman) / <alpha-value>)',
                    kartu: 'rgb(var(--bg-kartu) / <alpha-value>)',
                    text: 'rgb(var(--teks-utama) / <alpha-value>)',
                    muted: 'rgb(var(--teks-redup) / <alpha-value>)',
                    border: 'rgb(var(--garis) / <alpha-value>)',
                },
            },
        },
    },

    plugins: [forms],
};
