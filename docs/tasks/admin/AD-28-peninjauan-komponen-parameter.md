# PRD AD-28 — Peninjauan Komponen Honorarium dan Parameter Kebijakan

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-28 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengaturan` |
| Task | TA7.1 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-28 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk melihat komponen honorarium dan parameter kebijakan yang ditetapkan Owner, beserta nilai yang berlaku, tanggal mulai berlaku, dan riwayat perubahannya. Admin hanya dapat melihat dan tidak dapat menambah, mengubah, atau menonaktifkan komponen maupun parameter.

## 2. User story

**AD-28.1** Sebagai Admin, saya ingin melihat komponen honorarium dan parameter kebijakan yang berlaku beserta tanggal mulai berlakunya agar saya memahami dasar perhitungan dan aturan yang sedang dipakai.

**AD-28.2** Sebagai Admin, saya ingin melihat riwayat perubahan komponen dan parameter agar saya dapat menjelaskan perbedaan hasil antarperiode.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-28.1 | Admin dapat melihat komponen honorarium, parameter kebijakan, nilai yang berlaku, tanggal mulai berlaku, dan riwayat perubahannya. | ⬜ |  |
| AC-AD-28.2 | Admin tidak dapat menambah, mengubah, atau menonaktifkan komponen honorarium maupun parameter kebijakan. | ⬜ |  |

## 4. Kondisi kode saat ini

API `GET /policy-parameters`, `/honor-components` sudah `role:owner,admin`; halaman baca-saja Admin belum ada.

## 5. Ketergantungan

- ✅ T1.1–T1.3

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
