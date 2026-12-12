# TASK 2026-12-13 — TA3.1 Daftar rujukan perangkat (AD-34)

Status: selesai.

## Tujuan
Admin mengelola jenis perangkat dan kategori kendala perangkat; butir terpakai hanya dapat dinonaktifkan.

## Perubahan
- Tabel `device_reference_items`, model `DeviceReferenceItem` (TracksUsage), enum `DeviceReferenceKind`.
- Domain `App\Domain\Reference\DeviceReferences` (listing, options, create, rename, (de)activate, delete, move) + audit `device_reference.*`.
- API `DeviceReferenceController`, Web `PengaturanController`, view `admin/pengaturan`; menu `pengaturan` ditandai terimplementasi.
- Config `edukom.reference_usage` memuat `DeviceReferenceItem`.

## File terkait
tests/Feature/Admin/DeviceReferenceTest.php, docs/tasks/admin/AD-34-rujukan-perangkat.md

## Catatan lanjutan
TA3.2 (AD-30) memakai `DeviceReferences::options(DeviceType)` dan mendaftarkan tabel inventaris di `reference_usage`.
