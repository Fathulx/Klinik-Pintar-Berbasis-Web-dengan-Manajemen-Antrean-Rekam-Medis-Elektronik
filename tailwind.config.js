// Konfigurasi Tailwind. Membuat ulang assets/tailwind.css setelah mengubah
// kelas di PHP/JS (butuh Node.js, cukup dijalankan dari folder proyek):
//   npx tailwindcss@3.4.17 -c tailwind.config.js -o assets/tailwind.css --minify
//
// Warna memakai variabel CSS (assets/app.css, :root dan [data-tema="gelap"])
// sehingga tema gelap cukup mengganti nilai variabelnya.
const w = (nama) => `rgb(var(--w-${nama}) / <alpha-value>)`;

module.exports = {
  content: [
    './*.php',
    './{admin,auth,dokter,user,superadmin,includes}/**/*.php',
    './assets/*.js',
  ],
  theme: {
    extend: {
      // Palet "ruang tunggu klinik": dinding abu kebiruan, biru papan
      // petunjuk, kuning layar panggilan, dan satu warna per poli.
      colors: {
        paper: w('paper'), ink: w('ink'), klinik: w('klinik'),
        bata: w('bata'), garis: w('garis'), panggil: '#F2B705',
        layar: '#173A5E', mint: w('mint'),
        poli: { umum: '#1B6FB8', gigi: '#0E8C83', anak: '#E07A1F', dalam: '#7A4EB0' },
      },
      // Plus Jakarta Sans untuk teks dan judul; Barlow Semi Condensed hanya
      // untuk angka. "serif" dan "mono" dipetakan ulang agar halaman lama ikut.
      fontFamily: {
        serif: ['"Plus Jakarta Sans"', 'sans-serif'],
        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
        mono: ['"Barlow Semi Condensed"', 'sans-serif'],
      },
    },
  },
};
