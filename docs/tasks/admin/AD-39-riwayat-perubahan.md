# PRD AD-39 — Penelusuran Riwayat Perubahan Data Operasional

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-39 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | lintas halaman |
| Task | TA7.4 |
| Status | 🟡 Sebagian |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-39 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk melihat riwayat perubahan pada data operasional yang dikelolanya, yaitu data sekolah, peserta, jadwal, tentor, presensi, honorarium, dan perangkat. Riwayat ditampilkan pada setiap data dan memuat pelaku, waktu, keadaan sebelum, keadaan sesudah, dan alasan. Admin tidak dapat mengubah atau menghapus riwayat, dan riwayat kebijakan Owner hanya dapat dilihat Owner (OW-14).

## 2. User story

**AD-39.1** Sebagai Admin, saya ingin melihat riwayat perubahan pada setiap data operasional beserta pelaku, waktu, keadaan sebelum dan sesudah, serta alasannya agar saya dapat menjelaskan perubahan yang terjadi.

**AD-39.2** Sebagai Admin, saya ingin riwayat tersebut tidak dapat saya ubah atau hapus agar catatan perubahan tetap dapat dipercaya.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-39.1 | Riwayat perubahan tampil pada halaman detail data sekolah, peserta, jadwal, tentor, presensi, honorarium, dan perangkat. | 🟡 | Riwayat tampil di detail sekolah, tentor, presensi, honorarium, distribusi; peserta/jadwal/perangkat lewat halaman Riwayat. |
| AC-AD-39.2 | Setiap catatan memuat pelaku atau Sistem, waktu, keadaan sebelum, keadaan sesudah, dan alasan bila diwajibkan. | ✅ | Pelaku/Sistem, waktu, sebelum, sesudah, alasan. |
| AC-AD-39.3 | Admin tidak dapat mengubah atau menghapus riwayat. Riwayat menyeluruh, termasuk perubahan kebijakan dan akun Admin, hanya dapat dilihat Owner (OW-14). | ✅ | Admin hanya baca dan hanya data operasional; Owner melihat semua. |

## 4. Kondisi kode saat ini

Partial riwayat di detail; halaman `/admin/pengaturan/riwayat`; `AuditLogQuery::operationalOnly` untuk Admin.

## 5. Ketergantungan

- ✅ T0.3

## 6. Rancangan data, API, dan halaman

- Partial `admin/partials/history` dipasang pada detail sekolah, tentor, presensi, honorarium, dan distribusi. Halaman `/admin/pengaturan/riwayat`; `AuditLogQuery::operationalOnly` menyembunyikan kebijakan, akun, keamanan, dan pembersihan data dari Admin (hanya Owner). Tidak ada rute ubah atau hapus riwayat.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | Sisi Admin diimplementasikan pada TA7.4. |
