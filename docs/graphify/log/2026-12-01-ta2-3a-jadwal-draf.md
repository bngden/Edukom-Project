# TASK 2026-12-01 — TA2.3a Jadwal: draf, Pertemuan, pemeriksaan publikasi (AD-07 / ADM-08)

- **Status:** selesai (test lulus 26/26); penerbitan dan halaman di TA2.3b
- **Tujuan:** Tabel Pertemuan dan draf jadwal, pembentukan Pertemuan dari pola, dan 11 pemeriksaan publikasi per Pertemuan.
- **Perubahan:**
  - Migration schedule_drafts, meetings, meeting_tutors.
  - Domain `app/Domain/Scheduling`: ScheduleDrafts (pola, lewati libur/tanggal tidak efektif, bentuk ulang tanpa duplikat), ScheduleChecks (a–k, Lolos/Ditolak/Belum Diperiksa).
  - API 5 rute draf jadwal.
  - Ketersediaan tentor = Belum Mengisi (wajib dasar koordinasi); laptop = Belum Diperiksa; jeda antarsekolah = penolakan.
- **File terkait:** database/migrations/2026_12_01_000002_create_meeting_tables.php, app/Enums/{MeetingStatus,ScheduleCheckResult}.php, app/Models/{ScheduleDraft,Meeting,MeetingTutor}.php, app/Domain/Scheduling/{ScheduleDrafts,ScheduleChecks}.php, app/Http/Requests/Api/V1/StoreScheduleDraftRequest.php, app/Http/Resources/V1/{ScheduleDraft,Meeting}Resource.php, app/Http/Controllers/Api/V1/ScheduleController.php, routes/api.php, config/edukom.php, tests/Feature/Admin/ScheduleDraftTest.php, docs/{PROGRESS,TASK_ADMIN}.md
- **Catatan lanjutan:** TA2.3b — penerbitan transaksional + Penugasan Sah, halaman /admin/jadwal, penanda Perlu Ditinjau (KU-07).
- **Run test 2026-12-01 (izin user):** 26 lulus, 0 gagal (29 menit). Migration terpasang. Menunggu db:seed (izin).
- **db:seed (izin user):** 2 akun, 36 parameter, 4 komponen honor, 4 alasan; 0 migration Pending.
