# TASK 2026-12-13 — TA3.2 Inventaris perangkat + label QR (AD-30)

Status: selesai; AC-30.4 ditunda (menunggu AD-29).

## Tujuan
Admin mendaftarkan dan mengelola perangkat dengan kode aset tetap dan label QR.

## Perubahan
- Tabel `devices`, model `Device`, enum `DeviceStatus`, `DeviceCondition`.
- Domain `App\Domain\Inventory`: `Devices`, `DeviceImport` (CSV), `DeviceLabels` (QR SVG, bacon/bacon-qr-code).
- API `DeviceController`, Web `InventarisController`, view `admin/inventaris`, `admin/inventaris-label`, partial `device-fields`.
- `reference_usage`: jenis perangkat dan sekolah (lokasi) terkunci hapus bila dipakai.

## File terkait
tests/Feature/Admin/DeviceInventoryTest.php, docs/tasks/admin/AD-30-inventaris-qr.md, composer.json

## Catatan lanjutan
TA3.3 menambah keterkaitan pengadaan (AC-30.4). TA3.4 menyediakan alokasi per Pertemuan untuk `DeviceCounts` (AD-10).
