{{--
    Skrip anti-kedip.

    HARUS diletakkan di dalam <head> dan SEBELUM stylesheet dimuat. Skrip ini
    berjalan seketika (bukan defer/async), jadi atribut data-theme sudah
    terpasang di <html> sebelum satu piksel pun digambar. Kalau ditaruh di
    bawah atau ditunda, halaman sempat digambar dengan warna terang dulu lalu
    berubah gelap — itulah kilatan putih yang terlihat tiap pindah halaman.

    Urutan penentuan mode:
      1. Pilihan yang pernah disimpan pengguna (localStorage)
      2. Kalau belum pernah memilih: ikuti setelan sistem operasi
--}}
<script>
    (function () {
        try {
            var simpanan = localStorage.getItem('tema');
            var tema = simpanan
                || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

            document.documentElement.setAttribute('data-theme', tema);
        } catch (e) {
            // localStorage bisa diblokir (mis. mode privat). Kalau gagal,
            // biarkan mode terang sebagai bawaan — halaman tetap tampil normal.
            document.documentElement.setAttribute('data-theme', 'light');
        }
    })();
</script>
