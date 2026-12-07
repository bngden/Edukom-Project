# PRD AD-38 — Pengelolaan Berkas dan Lampiran

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-38 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | lintas halaman |
| Task | TA7.4 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-38 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk membuka dan menelusuri berkas yang diunggah seluruh peran, yaitu bukti presensi, lampiran izin, dokumen administrasi, foto serah terima, foto kendala, dan slip. Setiap berkas tersimpan bersama data asalnya dan versinya, sehingga unggahan ulang tidak menimpa berkas lama. Admin membuka berkas sesuai kewenangannya, sedangkan berkas berisi data kesehatan hanya dapat dibuka Admin dan Owner.

## 2. User story

**AD-38.1** Sebagai Admin, saya ingin membuka berkas dari data asalnya beserta seluruh versinya agar saya dapat memeriksa bukti dan dokumen yang diunggah.

**AD-38.2** Sebagai Admin, saya ingin unggahan ulang disimpan sebagai versi baru tanpa menimpa berkas lama agar riwayat bukti tidak hilang.

**AD-38.3** Sebagai Admin, saya ingin berkas hanya dapat dibuka pihak yang berwenang dan berkas kesehatan hanya oleh Admin dan Owner agar data pribadi tentor terlindungi.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-38.1 | Jenis dan ukuran berkas yang diterima mengikuti parameter kebijakan (OW-02) atau pengaturan jenis dokumen (AD-11). Berkas yang tidak sesuai ditolak beserta alasannya. | ⬜ |  |
| AC-AD-38.2 | Berkas hanya dapat dibuka oleh pengguna yang berwenang atas data terkait dan tidak dapat dibuka melalui tautan langsung tanpa masuk ke sistem. | ⬜ |  |
| AC-AD-38.3 | Berkas yang sudah diunggah tidak ditimpa. Unggahan ulang disimpan sebagai versi baru, dan versi lama tetap dapat dibuka pihak yang berwenang. | ⬜ |  |
| AC-AD-38.4 | Berkas yang berisi data kesehatan, seperti surat keterangan sakit, hanya dapat dilihat Admin dan Owner. | ⬜ |  |

## 4. Kondisi kode saat ini

Penyimpanan MoU/formulir + `retention_targets` sudah ada; aturan umum (jenis, ukuran, pratinjau) belum disatukan.

## 5. Ketergantungan

- ✅ T1.5 masa simpan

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
