# TASK 2026-12-15 — Halaman profil perusahaan (landing) di `/`
- **Status:** selesai (tampilan belum diuji di browser)
- **Tujuan:** pengunjung pertama melihat profil CV. Edukom Jaya Abadi; login dimulai dari tombol "Masuk Portal".
- **Perubahan:** `/` menampilkan landing (sebelumnya redirect ke `/beranda`); efek ketik "Yogyakarta", hitung mundur tahun 2026→2009, hover/bayangan kartu dan tombol, muncul saat digulir, menu ponsel; alamat kantor menuju Google Maps.
- **File terkait:** `routes/web.php`, `resources/views/landing.blade.php`, `resources/css/landing.css`, `resources/js/landing.js`, `vite.config.js`, `resources/svg/icons/{school,location_on}.svg`, `tests/Feature/Web/AuthPagesTest.php`
- **Catatan lanjutan:** foto belum ada; letakkan `public/images/landing/dokumentasi.jpg` dan `kantor.jpg`. Nama sekolah dan angka (37/22) berasal dari desain, belum diverifikasi ke data.

## Revisi 2026-12-16 — aset resmi
- Logo resmi (`public/favicon.svg`, simbol "e" + wordmark + JAYA ABADI) menggantikan teks wordmark di header; footer memakai pelat putih.
- Foto dari PDF pengguna (Google Maps) diekstrak, margin putih dipangkas, dikompres ke `public/images/landing/`: `kantor.jpg` (tampak depan), `dokumentasi-1..3.jpg` (slider hero, ganti otomatis 4,5 dtk, titik pilihan, jeda saat hover).

## Revisi 2 (2026-12-16) — samakan dengan desain mobile
- Hero memakai satu foto `dokumentasi-2.jpg` (slider dihapus; `dokumentasi-1/3` dibuang). Logo header/footer berupa SVG yang dipangkas rapat (`images/landing/logo.svg`, `logo-putih.svg`); footer biru memakai logo putih tanpa pelat.
- Mobile dicocokkan dengan `company_profile_mobile`: label statistik singkat, grid sekolah 2 kolom + chip Kulon Progo/Sleman, teks kontak, footer (Akses Internal, Navigasi/Kontak, © + EST. 2009).
- Diperiksa di browser headless 390 px dan 1280 px; titik di headline ikut bergerak bersama efek ketik.
