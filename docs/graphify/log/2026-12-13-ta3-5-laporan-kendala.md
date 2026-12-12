# TASK 2026-12-13 — TA3.5 Laporan kendala perangkat (AD-33)

Status: selesai sisi Admin; sisi Tentor/Kurir/Teknisi ditunda.

## Tujuan
Admin memverifikasi laporan kendala dan menindaklanjuti.

## Perubahan
- Tabel `device_issue_reports`, `repair_tickets`, `device_issue_report_events`; enum `IssueReportStatus`, `RepairTicketStatus`.
- Domain `App\Domain\Inventory\DeviceIssues`; API `DeviceIssueReportController`; web `LaporanKendalaController` + view.
- `DistributionAssignments` menerima `source_issue_id` (AC-31.7).

## File terkait
tests/Feature/Admin/DeviceIssueTest.php, docs/tasks/admin/AD-33-*.md

## Catatan lanjutan
TA4.x seterusnya. Modul Tentor/Kurir/Teknisi memanggil `DeviceIssues::report/proposeUnrepairable`.
