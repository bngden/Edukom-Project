# TT4.1 — Dokumen administrasi Tentor (2026-12-13)

- `App\Domain\Administration\TutorDocuments` (`list`, `own`, `resource`, `submit`) memakai `FileRules::reject` dan `DocumentReviews::submit`.
- `DocumentReviews::submit` menandai versi lama `submitted` → `superseded`.
- `TentorDocumentController`, `Web\Tentor\DokumenController`, `tentor/dokumen.blade.php`; tautan dari halaman Akun.
- Test: `TentorDocumentTest` (8). Pasangan Admin: AD-11/AD-12.
