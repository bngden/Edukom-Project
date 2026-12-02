# TASK 2026-11-28 — Layout Admin, Beranda, dan kerangka seluruh menu (dicatat ulang 2026-11-29)

- **Status:** sebagian (kerangka; Beranda masih statis)
- **Tujuan:** Membuat shell halaman Admin (Blade) meniru layout Owner: sidebar menu sesuai Stitch, Beranda, dan halaman kerangka untuk menu yang modulnya belum dibangun.
- **Perubahan:**
  - Layout `components/layouts/admin.blade.php`: sidebar 8 grup (dropdown `<details>` per grup, hanya grup halaman aktif terbuka), aksi utama "Buat Baru", top bar notifikasi, drawer HP, rail ikon tablet, navigasi bawah.
  - `AdminMenu` sebagai satu-satunya sumber menu: sidebar, rute, halaman kerangka (`PlaceholderController`), aksi Buat Baru, navigasi bawah.
  - Beranda `/admin`: Akses cepat 4 kartu; blok Pertemuan dan Status operasional masih penampung.
  - Admin di `/beranda` dialihkan ke `/admin`.
- **File terkait:** app/Domain/Admin/AdminMenu.php, app/Http/Controllers/Web/Admin/{BerandaController,PlaceholderController}.php, app/Http/Controllers/Web/BerandaController.php, resources/views/components/layouts/admin.blade.php, resources/views/admin/{beranda,placeholder}.blade.php, resources/css/app.css, resources/js/app.js, routes/web.php, tests/Feature/Web/AdminPagesTest.php, tests/Datasets/Roles.php, resources/svg/icons/*.svg
- **Catatan lanjutan:**
  - 12 test di AdminPagesTest ditulis, belum dijalankan (DB test = `db_edukom` bersama).
  - Beberapa file bersama diubah sebelum aturan batas wilayah ditetapkan (BerandaController Owner, app.js, app.css, test T0.1/T2.2) — menunggu persetujuan user.
  - Beranda berisi data nyata direncanakan di TA0.1 (`docs/TASK_ADMIN.md`, draf).
- **Catatan:** log ini dibuat menyusul pada 2026-11-29; sumber: `docs/PROGRESS.md`.
