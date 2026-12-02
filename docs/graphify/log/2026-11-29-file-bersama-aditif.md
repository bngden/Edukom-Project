# TASK 2026-11-29 — File bersama dibuat murni aditif

- **Status:** selesai
- **Tujuan:** Memenuhi keputusan user: file bersama boleh ditambah, isi yang sudah ada tidak boleh dihapus/diubah.
- **Perubahan:**
  - Dikembalikan ke HEAD: `app/Http/Controllers/Web/BerandaController.php` (pengalihan Admin dibatalkan), `tests/Feature/Web/AuthPagesTest.php`, `tests/Feature/Web/OwnerPagesTest.php`, `package-lock.json`.
  - `resources/js/app.js`: baris scroll sidebar Owner dikembalikan utuh; sidebar Admin memakai baris baru.
  - Seluruh file bersama yang tersisa kini `-0` baris (hanya tambahan).
- **File terkait:** app/Http/Controllers/Web/BerandaController.php, tests/Feature/Web/AuthPagesTest.php, tests/Feature/Web/OwnerPagesTest.php, package-lock.json, resources/js/app.js, docs/PROGRESS.md
- **Catatan lanjutan:** Admin yang membuka `/beranda` melihat "modul belum tersedia"; Beranda Admin di `/admin`. Pengalihan otomatis perlu persetujuan pemilik `BerandaController`.
