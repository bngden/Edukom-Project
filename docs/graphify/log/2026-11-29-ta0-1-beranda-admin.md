# TASK 2026-11-29 — TA0.1 Beranda Admin berisi data nyata

- **Status:** sebagian (kode selesai; test ditulis, belum dijalankan)
- **Tujuan:** Beranda Admin menampilkan ringkasan Data Induk dan periode penggajian dari data sungguhan, tanpa angka karangan untuk modul yang belum ada.
- **Perubahan:**
  - `AdminOverview::for()` — sekolah, kerja sama berjalan + 5 terdekat berakhir, siswa aktif hari ini, tentor aktif/nonaktif (status berlaku dihitung di DB), penetapan Siap/Belum Lengkap, periode bulan berjalan, notifikasi.
  - API `GET /api/v1/admin/overview` (role admin); halaman `/admin` memakai data yang sama.
  - `docs/TASK_ADMIN.md` ditandai disetujui.
- **File terkait:** app/Domain/Admin/AdminOverview.php, app/Http/Controllers/Api/V1/AdminOverviewController.php, app/Http/Controllers/Web/Admin/BerandaController.php, resources/views/admin/beranda.blade.php, routes/api.php, tests/Feature/Admin/AdminOverviewTest.php, docs/TASK_ADMIN.md, docs/PROGRESS.md
- **Catatan lanjutan:** 8 test belum dijalankan (mengosongkan `db_edukom`). Ambang "kerja sama akan berakhir" diganti daftar terdekat (tidak ada di SRS). Berikutnya menurut TASK_ADMIN: TA0.2, lalu TA7.1 (AD-27, baca saja).
