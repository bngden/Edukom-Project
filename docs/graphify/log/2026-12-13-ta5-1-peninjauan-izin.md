# TASK 2026-12-13 — TA5.1 peninjauan izin dan pengesahan pengganti (AD-16)

Status: 🟡 selesai sisi Admin 2026-12-13

## Tujuan
TA5.1 peninjauan izin dan pengesahan pengganti (AD-16)

## Perubahan
Tabel `leave_requests`, `replacement_cases`, `substitute_requests`, `substitute_request_items` (migration `2026_12_15_000001`). `App\Domain\Replacement\Replacements` (antrean, peringkat calon, pemeriksaan kelayakan, pengesahan massal Sementara/Tetap, tolak izin/calon, penetapan langsung, pembatalan, koreksi, pengingat). API `/api/v1/replacement-cases`, halaman `/admin/pengesahan-pengganti`. Ditunda (D8): pengajuan izin dan respons kesediaan oleh Tentor (TN-09–TN-12), pembentukan kasus dari pengajuan; parameter diatur Owner (OW-05). 14 test baru; suite 917 lulus.

## File terkait
docs/tasks/admin/AD-16-izin-pengganti.md

## Catatan lanjutan
Lihat PROGRESS.md.
