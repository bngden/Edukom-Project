# TASK 2026-12-13 — TA2.5 Kesiapan operasional + kendala nonperangkat (AD-10)

Status: selesai di kode; AC-10.1/10.2 🟡 menunggu inventaris (TA3.2).

## Tujuan
Status kesiapan perangkat per Pertemuan Terbit, koreksi Admin, kendala nonperangkat, butir Daftar Tindak Lanjut.

## Perubahan
- Domain `App\Domain\Readiness`: `Readiness`, `ReadinessMonitor`, `ReadinessCorrections`, `NonDeviceIssues`, `DeviceCounts` (+ `NullDeviceCounts`).
- `ScheduleBoard::meetingNeeds()` diekstrak dari `laptops()` (satu sumber kebutuhan laptop).
- Enum `ReadinessStatus`, `NonDeviceIssueCategory/Status`; `FollowUpCause::Readiness` + `FollowUpLinks`.
- Model `MeetingReadinessCorrection`, `NonDeviceIssue`, `NonDeviceIssueUpdate`; migration `2026_12_13_000001`.
- API `ReadinessController`, Web `KesiapanController`, view `admin/kesiapan-operasional`, perintah `edukom:sync-readiness`.

## File terkait
tests/Feature/Admin/ReadinessTest.php, docs/tasks/admin/AD-10-kesiapan-operasional.md

## Catatan lanjutan
TA3.2: bind `DeviceCounts` ke inventaris/distribusi nyata. TA3.1 (AD-34) berikutnya.
