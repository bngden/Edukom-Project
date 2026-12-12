# PRD AD-34 — Pengelolaan Daftar Rujukan Perangkat

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-34 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengaturan` |
| Task | TA3.1 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-34 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mengelola daftar rujukan yang dipakai sebagai pilihan baku pada pengelolaan perangkat, yaitu jenis perangkat dan kategori kendala perangkat. Admin dapat menambah, mengubah nama, dan menonaktifkan butir; butir yang sudah dipakai tidak dapat dihapus dan tetap tampil pada data lama.

## 2. User story

**AD-34.1** Sebagai Admin, saya ingin menambah dan mengubah nama jenis perangkat dan kategori kendala agar pengadaan, inventaris, dan pelaporan kendala memakai pilihan yang seragam.

**AD-34.2** Sebagai Admin, saya ingin menonaktifkan butir yang tidak dipakai lagi tanpa menghapusnya agar data lama tetap terbaca.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-34.1 | Admin dapat menambah, mengubah nama, dan menonaktifkan jenis perangkat dan kategori kendala. | ✅ | Halaman `/admin/pengaturan` (tab per jenis) dan API `/api/v1/device-references`. |
| AC-AD-34.2 | Butir yang sudah dipakai tidak dapat dihapus dan hanya dapat dinonaktifkan. Butir nonaktif tidak muncul pada pilihan baru, tetapi tetap tampil pada data lama. | ✅ | Hapus ditolak 409 `REFERENCE_IN_USE` bila terpakai (`edukom.reference_usage`); `DeviceReferences::options()` hanya butir aktif. Modul pemakai (AD-29/30/33) mendaftarkan tabelnya saat dibangun. |
| AC-AD-34.3 | Setiap perubahan tercatat pada riwayat perubahan data (OW-14). | ✅ | Aksi `device_reference.*` lewat `Audit::record`, berlabel di halaman riwayat. |

## 4. Kondisi kode saat ini

TA3.1 (2026-12-13): `App\Domain\Reference\DeviceReferences`, model `DeviceReferenceItem`, enum `DeviceReferenceKind`, API `/api/v1/device-references/{device-types|issue-categories}`, halaman `/admin/pengaturan`. Peninjauan komponen honor/parameter (AD-28) menyusul di halaman yang sama.

## 5. Ketergantungan

- pola T1.4 (LeaveRejectionReason)

## 6. Rancangan data, API, dan halaman

- **Tabel `device_reference_items`:** kind (`device_type`/`issue_category`), name (unik per kind, tidak peka huruf), is_active, sort_order, deactivated_at. Satu tabel untuk dua daftar, pola T1.4.
- **API (`role:admin`):** `GET|POST /device-references/{kind}`, `PATCH /device-references/items/{id}`, `POST .../deactivate|activate`, `DELETE ...`. Nama 3–150 karakter.
- **Halaman:** `/admin/pengaturan` (tab Jenis perangkat / Kategori kendala, saring status, cari, geser urutan).
- **Audit:** `device_reference.created|renamed|reordered|deactivated|activated|deleted`.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | TA3.1: AC-34.1–34.3 ✅; rancangan bagian 6 diisi |
