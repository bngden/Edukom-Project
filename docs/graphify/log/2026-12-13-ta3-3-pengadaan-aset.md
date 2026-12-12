# TASK 2026-12-13 — TA3.3 Pengajuan pengadaan aset (AD-29)

Status: selesai sisi Admin; keputusan Owner ditunda (OW-09).

## Tujuan
Admin mengajukan pengadaan perangkat ke Owner dengan peringatan stok dan pengajuan serupa.

## Perubahan
- Tabel `procurement_requests`, `_items`, `_attachments`; model; enum `ProcurementStatus`.
- Domain `App\Domain\Procurement\ProcurementRequests`; API `ProcurementRequestController`; Web `PengadaanController`; view `admin/pengadaan`.
- Parameter kebijakan `min_device_stock` (kosong = tanpa peringatan stok).

## File terkait
tests/Feature/Admin/ProcurementRequestTest.php, docs/tasks/admin/AD-29-pengadaan-aset.md

## Catatan lanjutan
OW-09 mengisi status Disetujui/Ditolak, jumlah disetujui, dan memicu pemberitahuan ke Admin.
