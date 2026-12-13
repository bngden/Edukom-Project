---
type: "query"
date: "2026-12-13T14:16:47.149575+00:00"
question: "Apa yang dikerjakan TT4.3 rekap administrasi Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT4.3 rekap administrasi Tentor

## Answer

# TT4.3 — Rekap administrasi pribadi (2026-12-13)

- `App\Domain\Tutor\TutorRecap::for(Tutor, tahun ajaran, Semester, bulan?)` memakai `CurrentTutor::meetings`, `AdministrationCompleteness::status`, `document_obligations`, `meeting_reports`, `assessment_entries`.
- `Api\V1\TentorRecapController`, `Web\Tentor\RekapController`, `tentor/rekap.blade.php`; anchor `#o{id}` di `tentor/dokumen`.
- Test: `TentorRecapTest` (6).