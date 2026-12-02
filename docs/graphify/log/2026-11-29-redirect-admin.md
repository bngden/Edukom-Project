# TASK 2026-11-29 — Admin dialihkan ke /admin setelah masuk

- **Status:** selesai (test ditulis, belum dijalankan)
- **Tujuan:** Admin yang masuk langsung ke Beranda Admin (menu Data Induk dll), bukan halaman umum "modul belum tersedia".
- **Perubahan:**
  - `BerandaController` +4 baris: peran Admin → `route('admin.beranda')`.
  - `AuthPagesTest`: test Admin → redirect `/admin`; pesan "belum tersedia" diuji untuk Tentor, Kurir, Teknisi.
  - `OwnerPagesTest`: Admin → `/admin`, Tentor tetap 200.
- **File terkait:** app/Http/Controllers/Web/BerandaController.php, tests/Feature/Web/AuthPagesTest.php, tests/Feature/Web/OwnerPagesTest.php, docs/PROGRESS.md
- **Catatan lanjutan:** file milik teman (fondasi/Owner) — diubah atas persetujuan user, perlu dikabarkan. Test belum dijalankan (mengosongkan `db_edukom`).
