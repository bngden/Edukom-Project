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
| AC-AD-34.1 | Admin dapat menambah, mengubah nama, dan menonaktifkan jenis perangkat dan kategori kendala. | ⬜ |  |
| AC-AD-34.2 | Butir yang sudah dipakai tidak dapat dihapus dan hanya dapat dinonaktifkan. Butir nonaktif tidak muncul pada pilihan baru, tetapi tetap tampil pada data lama. | ⬜ |  |
| AC-AD-34.3 | Setiap perubahan tercatat pada riwayat perubahan data (OW-14). | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- pola T1.4 (LeaveRejectionReason)

## 6. Rancangan data, API, dan halaman

Disusun di awal task (rencana agent → persetujuan user), lalu ditulis di bagian ini sebelum kode dibuat:
- tabel dan kolom (ikuti konvensi `CLAUDE.md`: uang integer, `DATE`/`DATETIME(6)`, data induk tidak dihapus);
- endpoint `/api/v1/...` (`role:admin`, FormRequest, Resource) dan halaman Blade yang memanggil Domain yang sama;
- event notifikasi dan aksi audit (`<subjek>.<kejadian>`).

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
