# TASK 2026-12-15 — Halaman profil perusahaan (landing) di `/`
- **Status:** selesai (tampilan belum diuji di browser)
- **Tujuan:** pengunjung pertama melihat profil CV. Edukom Jaya Abadi; login dimulai dari tombol "Masuk Portal".
- **Perubahan:** `/` menampilkan landing (sebelumnya redirect ke `/beranda`); efek ketik "Yogyakarta", hitung mundur tahun 2026→2009, hover/bayangan kartu dan tombol, muncul saat digulir, menu ponsel; alamat kantor menuju Google Maps.
- **File terkait:** `routes/web.php`, `resources/views/landing.blade.php`, `resources/css/landing.css`, `resources/js/landing.js`, `vite.config.js`, `resources/svg/icons/{school,location_on}.svg`, `tests/Feature/Web/AuthPagesTest.php`
- **Catatan lanjutan:** foto belum ada; letakkan `public/images/landing/dokumentasi.jpg` dan `kantor.jpg`. Nama sekolah dan angka (37/22) berasal dari desain, belum diverifikasi ke data.
