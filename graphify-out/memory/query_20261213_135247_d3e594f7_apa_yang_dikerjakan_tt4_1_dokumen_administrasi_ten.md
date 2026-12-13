---
type: "query"
date: "2026-12-13T13:52:47.619781+00:00"
question: "Apa yang dikerjakan TT4.1 dokumen administrasi Tentor"
contributor: "graphify"
---

# Q: Apa yang dikerjakan TT4.1 dokumen administrasi Tentor

## Answer

# TT4.1 — Dokumen administrasi Tentor (2026-12-13)

- `App\Domain\Administration\TutorDocuments` (`list`, `own`, `resource`, `submit`) memakai `FileRules::reject` dan `DocumentReviews::submit`.
- `DocumentReviews::submit` menandai versi lama `submitted` → `superseded`.
- `TentorDocumentController`, `Web\Tentor\DokumenController`, `tentor/dokumen.blade.php`; tautan dari halaman Akun.
- Test: `TentorDocumentTest` (8). Pasangan Admin: AD-11/AD-12.