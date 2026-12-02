# TASK 2026-12-01 — Seeder data contoh Admin

- **Status:** seeder dijalankan dan berhasil; test belum dijalankan
- **Tujuan:** Data contoh modul Admin untuk uji manual dan test, dibuat lewat Domain Actions.
- **Perubahan:** `AdminDemoSeeder` (local saja, butuh akun Admin, idempoten): 3 sekolah, kerja sama, 5 kelas, 62 siswa, 3 program + 4 penetapan, 5 tentor (cuti/keluar), jam sekolah, libur, tanggal tidak efektif, kesepakatan, kelompok Final + Draf, rencana sesi, 2 draf jadwal. Baris perintah di CLAUDE.md.
- **File terkait:** database/seeders/AdminDemoSeeder.php, tests/Feature/Admin/AdminDemoSeederTest.php, CLAUDE.md, docs/PROGRESS.md
- **Catatan lanjutan:** jalankan `php artisan db:seed --class=AdminDemoSeeder` (perlu izin, menulis ke db_edukom) dan/atau test (mengosongkan db_edukom).
- **Dijalankan (izin user):** berhasil ke db_edukom (8,7 menit). 3 sekolah, 62 siswa, 5 tentor, 2 draf jadwal (8 Pertemuan; satu siap terbit, satu ditolak). 158 baris audit.
