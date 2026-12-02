# TASK 2026-12-01 — Perbaikan ikon desktop_windows (Sekolah Mitra galat 500)

- **Status:** selesai (test pencegahan ditulis, belum dijalankan)
- **Tujuan:** Halaman Sekolah Mitra galat 500 karena berkas ikon `desktop_windows.svg` tidak ada.
- **Perubahan:** tambah `resources/svg/icons/desktop_windows.svg`; test di AdminPagesTest yang mewajibkan setiap ikon menu/grup/Buat Baru/DeviceSource punya berkas SVG.
- **File terkait:** resources/svg/icons/desktop_windows.svg, tests/Feature/Web/AdminPagesTest.php, docs/PROGRESS.md
- **Catatan lanjutan:** 20 halaman Admin diverifikasi 200 dengan data demo. Penyebab lolos test: factory memilih sumber perangkat acak.
