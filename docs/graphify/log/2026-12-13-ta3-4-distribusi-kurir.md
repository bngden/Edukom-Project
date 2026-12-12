# TASK 2026-12-13 — TA3.4 Distribusi dan serah terima (AD-31, AD-32)

Status: selesai sisi Admin; sisi Kurir dan AC-31.7 ditunda.

## Tujuan
Admin menugaskan Kurir dan memantau serah terima unit.

## Perubahan
- Tabel `distribution_assignments`, `_meetings`, `_units`; model; enum `DistributionKind/Status/UnitStatus`.
- Domain `App\Domain\Distribution\DistributionAssignments`, `InventoryDeviceCounts` (menggantikan `NullDeviceCounts`).
- API `DistributionAssignmentController`, Web `DistribusiController`, view `admin/distribusi*`.
- `MeetingChanges` memanggil `meetingChanged` saat jadwal ulang/batal.

## File terkait
tests/Feature/Admin/DistributionAssignmentTest.php, docs/tasks/admin/AD-31-distribusi-kurir.md, AD-32-serah-terima-unit-hilang.md

## Catatan lanjutan
AD-33 (TA3.5) membuat penugasan dari laporan kendala (`source_issue_id`). Modul Kurir memakai `start/scan/rejectScan/reportNotFound/complete`.
