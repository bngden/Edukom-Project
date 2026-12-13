# TASK 2026-12-13 — TA5.2 penggantian karena tentor nonaktif (AD-17)

Status: 🟡 selesai sisi Admin 2026-12-13

## Tujuan
TA5.2 penggantian karena tentor nonaktif (AD-17)

## Perubahan
`App\Domain\Replacement\SubstituteRequests` (`syncInactiveCases`, `candidatesFor`, `send`, `respond`, `expireOverdue`, `cancel`); hook di `Tutors::changeStatus`; scheduler tiap 5 menit. API `/api/v1/replacement-cases/{candidates,request}` dan `/api/v1/substitute-requests/{id}/cancel`; formulir pada `/admin/pengesahan-pengganti`. Ditunda (D8): halaman jawaban calon oleh Tentor (TN-10) dan ketersediaan tentor pada peringkat. 13 test baru; suite 930 lulus.

## File terkait
docs/tasks/admin/AD-17-penggantian-tentor-nonaktif.md

## Catatan lanjutan
Lihat PROGRESS.md.
