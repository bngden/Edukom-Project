# TT4.3 — Rekap administrasi pribadi (2026-12-13)

- `App\Domain\Tutor\TutorRecap::for(Tutor, tahun ajaran, Semester, bulan?)` memakai `CurrentTutor::meetings`, `AdministrationCompleteness::status`, `document_obligations`, `meeting_reports`, `assessment_entries`.
- `Api\V1\TentorRecapController`, `Web\Tentor\RekapController`, `tentor/rekap.blade.php`; anchor `#o{id}` di `tentor/dokumen`.
- Test: `TentorRecapTest` (6).
