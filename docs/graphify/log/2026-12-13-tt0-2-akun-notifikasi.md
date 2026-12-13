# TASK 2026-12-13 — TT0.2 Akun, profil, dan notifikasi Tentor

Status: selesai

## Perubahan
Profil Tentor (`GET/PUT /api/v1/tentor/profile`, `/tentor/akun`): hanya telepon dan surel yang dapat diubah (surel perlu kata sandi saat ini; domisili, rekening, nama ditolak 422), tercatat di riwayat. Halaman `/tentor/notifikasi` dan `TentorNotificationLinks` memetakan kejadian ke rute `/tentor/...` bila rutenya ada. Middleware `tutor.scope` membatasi tentor nonaktif ke beranda, akun, notifikasi, laporan, slip. Layout Tentor disesuaikan skill responsive (target sentuh 48px, input 16px).

## File terkait
docs/tasks/tentor/README.md
