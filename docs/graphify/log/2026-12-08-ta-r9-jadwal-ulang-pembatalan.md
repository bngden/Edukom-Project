# TA-R9 — AD-09 Penjadwalan ulang dan pembatalan Pertemuan (2026-12-08)

Status: kode + test selesai (790 lulus, pint lulus); belum di-commit; DB online belum di-migrate.

## Tujuan

AC-AD-09.1–09.3, 09.7, 09.8 (bagian yang tidak menunggu presensi, laporan, atau Kurir): jadwalkan ulang satu Pertemuan Terbit dengan sepuluh pemeriksaan dan riwayat, batalkan dengan kategori, alasan, dan hasil koordinasi, serta beri tahu tentor.

## Perubahan

- `database/migrations/2026_12_08_000002_create_meeting_changes.php`: `meeting_reschedules`, kolom pembatalan dan `replaces_meeting_id` pada `meetings`.
- `app/Domain/Scheduling/MeetingChanges.php` (baru): `reschedule`, `cancel`.
- `app/Enums/MeetingCancelCategory.php`, `app/Models/MeetingReschedule.php`, `Meeting` (relasi `reschedules`, `isCancelled`), morph alias `meeting`.
- `app/Domain/FollowUp/FollowUps.php`: `resolveForMeeting`, `followMeetingDate`. `Schedules::subject` dibuat publik.
- API: `ScheduleController::rescheduleMeeting/cancelMeeting`, `RescheduleMeetingRequest`, `CancelMeetingRequest`, `MeetingResource` (kategori, riwayat), rute `.../meetings/{meeting}/reschedule|cancel`.
- Web: `JadwalController::rescheduleMeeting/cancelMeeting`, form request, rute `jadwal/.../pertemuan/{meeting}/jadwal-ulang|batalkan`, `jadwal.blade.php` dan partial `published-meetings.blade.php`.
- `tests/Feature/Admin/MeetingChangesTest.php` (33 kasus).
- Dokumen: `AD-09-jadwal-ulang-pembatalan.md`, `docs/tasks/admin/README.md`, `docs/PROGRESS.md`.

## File terkait

MeetingChanges, FollowUps, Schedules, ScheduleController, JadwalController, MeetingResource, published-meetings.blade.php.

## Catatan lanjutan

- Presensi, laporan, Pertemuan pengganti, Kasus Penggantian, dan Kurir menunggu modul lain (TN-14, TN-07, AD-17, AD-31).
- Pertemuan yang jam mulainya sudah lewat sengaja tidak dapat diubah sampai presensi dan laporan ada.
- Verifikasi visual Chrome headless 1440px/390px pada DB lokal sementara (dihapus).
- Test flaky lama: `CalendarTest` kelas `4A` ganda dari `SchoolClassFactory`.
