# TASK 2026-12-13 — TT0.1 Layout Tentor dan beranda

Status: selesai

## Perubahan
Layout mobile-first `layouts.tentor` (header, navigasi bawah Beranda/Jadwal/Presensi/Izin/Akun), rute `role:tentor` `/tentor`, `CurrentTutor` (pembatas data milik sendiri, 404 bila bukan miliknya, hak mengikuti Penugasan Sah), `TutorHome` (Pertemuan hari ini + pekerjaan tertunda), `GET /api/v1/tentor/beranda`; `/beranda` mengalihkan Tentor ke `/tentor`.

## File terkait
docs/tasks/tentor/README.md
