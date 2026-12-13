# TT4.2 — Lampiran kurikulum sekolah (2026-12-13)

- Migration `2026_12_18_000009` (`curriculum_attachments`), model `CurriculumAttachment`, domain `App\Domain\Administration\CurriculumAttachments` (`list`, `upload`, `latestFor`).
- `TentorCurriculumController`, `Web\Tentor\KurikulumController`, `tentor/kurikulum.blade.php`; Admin: `ProgramController::curriculumFile` + tautan di `admin/program.blade.php`.
- Test: `TentorCurriculumTest` (7). Pasangan Admin: AD-03.6, AD-38.
