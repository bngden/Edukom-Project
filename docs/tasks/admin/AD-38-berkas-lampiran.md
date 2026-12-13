# PRD AD-38 — Pengelolaan Berkas dan Lampiran

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-38 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | lintas halaman |
| Task | TA7.4 |
| Status | 🟡 Sebagian |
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
| AC-AD-38.1 | Jenis dan ukuran berkas yang diterima mengikuti parameter kebijakan (OW-02) atau pengaturan jenis dokumen (AD-11). Berkas yang tidak sesuai ditolak beserta alasannya. | 🟡 | Aturan dan alasan penolakan siap (`FileRules`); penerapan ke unggahan Tentor ⏸. |
| AC-AD-38.2 | Berkas hanya dapat dibuka oleh pengguna yang berwenang atas data terkait dan tidak dapat dibuka melalui tautan langsung tanpa masuk ke sistem. | ✅ | Semua unduhan di balik login; dites `FileAccessTest`. |
| AC-AD-38.3 | Berkas yang sudah diunggah tidak ditimpa. Unggahan ulang disimpan sebagai versi baru, dan versi lama tetap dapat dibuka pihak yang berwenang. | 🟡 | Dokumen tentor sudah berversi (AD-12); unggahan lain belum disatukan. |
| AC-AD-38.4 | Berkas yang berisi data kesehatan, seperti surat keterangan sakit, hanya dapat dilihat Admin dan Owner. | 🟡 | `canOpenHealthFile` Admin/Owner; surat sakit ⏸ modul Tentor. |

## 4. Kondisi kode saat ini

`FileRules` (jenis, ukuran, alasan penolakan, akses berkas kesehatan); tes akses unduhan tanpa login.

## 5. Ketergantungan

- ✅ T1.5 masa simpan

## 6. Rancangan data, API, dan halaman

- Domain `App\Domain\Files\FileRules`: aturan jenis dan ukuran dari parameter `evidence_file_rule` atau pengaturan jenis dokumen, alasan penolakan, dan `canOpenHealthFile` (Admin dan Owner). Berkas tersimpan di disk privat dan hanya diunduh lewat rute berotentikasi.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Belum ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | Sisi Admin diimplementasikan pada TA7.4. |
