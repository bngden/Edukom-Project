# PRD AD-12 — Verifikasi Dokumen Administrasi Tentor

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-12 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/verifikasi-dokumen` |
| Task | TA4.3 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-12 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memeriksa dokumen administrasi yang diunggah tentor. Admin melihat daftar dokumen yang menunggu pemeriksaan, membuka versi terbaru, memberi hasil Terpenuhi atau Tidak Terpenuhi pada setiap kriteria jenis dokumen, lalu menetapkan Terverifikasi atau Perlu Perbaikan dengan catatan untuk tentor. Setiap versi hanya memiliki satu keputusan, dan keputusan menyimpan pemeriksa, waktu, hasil setiap kriteria, serta versi dokumen dan versi kriteria yang dipakai.

## 2. User story

**AD-12.1** Sebagai Admin, saya ingin melihat daftar dokumen yang menunggu pemeriksaan beserta tentor, jenis dokumen, periode, cakupan, dan waktu unggah agar saya dapat memeriksanya secara berurutan.

**AD-12.2** Sebagai Admin, saya ingin memberi hasil pada setiap kriteria pemeriksaan agar keputusan saya memiliki dasar yang jelas.

**AD-12.3** Sebagai Admin, saya ingin menetapkan Terverifikasi bila seluruh kriteria terpenuhi atau Perlu Perbaikan dengan catatan agar tentor mengetahui hasil dan perbaikan yang diperlukan.

**AD-12.4** Sebagai Admin, saya ingin setiap keputusan tersimpan bersama pemeriksa, waktu, dan versi dokumen agar riwayat pemeriksaan dapat ditelusuri.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-12.1 | Admin melihat daftar dokumen yang menunggu pemeriksaan beserta tentor, jenis dokumen, periode, cakupan, dan waktu unggah. | ✅ | `DocumentReviews::queue`: versi terbaru per kewajiban, terlama dahulu, filter status/jenis/sekolah. |
| AC-AD-12.2 | Admin memberi hasil Terpenuhi atau Tidak Terpenuhi pada setiap kriteria. Dokumen hanya dapat ditetapkan Terverifikasi bila seluruh kriteria terpenuhi. | ✅ | `decide` mewajibkan hasil untuk setiap kriteria; Terverifikasi hanya bila semua terpenuhi. |
| AC-AD-12.3 | Keputusan Perlu Perbaikan wajib disertai catatan yang dapat dilihat tentor. | ✅ | Catatan wajib bila ada kriteria tidak terpenuhi (Perlu Perbaikan); tentor diberi notifikasi. |
| AC-AD-12.4 | Hanya versi terbaru yang dapat diperiksa, dan keputusan atas satu versi tidak berlaku bagi versi lain. | ✅ | `NOT_LATEST_VERSION` 409 untuk versi lama; keputusan per versi. |
| AC-AD-12.5 | Setelah Kalender Akademik suatu sekolah terverifikasi, sistem mengingatkan Admin untuk mencatat tanggal tidak efektif sekolah tersebut. | ✅ | Notifikasi pengingat ke Admin setelah Kalender Akademik terverifikasi (tautan ke tanggal tidak efektif). |
| AC-AD-12.6 | Bila dua pemeriksa memutuskan hampir bersamaan, keputusan yang pertama tersimpan yang berlaku dan pemeriksa berikutnya melihat keadaan terkini. | ✅ | Kunci baris `lockForUpdate`; keputusan kedua ditolak 409 `ALREADY_REVIEWED` dengan nama pemeriksa. |
| AC-AD-12.7 | Keputusan menyimpan pemeriksa, waktu, hasil setiap kriteria, serta versi dokumen dan versi kriteria yang dipakai. | ✅ | Tabel `document_reviews`: pemeriksa, waktu, hasil tiap kriteria, versi dokumen, sidik jari kriteria. |

## 4. Kondisi kode saat ini

TA4.3 (2026-12-13): `App\Domain\Administration\DocumentReviews` (`queue`, `decide`, `submit` untuk TN-05), tabel `document_reviews`, kolom `version` pada `document_submissions`; API `/api/v1/document-reviews`; halaman `/admin/verifikasi-dokumen`. Unggahan oleh Tentor (TN-05) tersedia sejak TT4.1; versi lama yang belum diperiksa menjadi `superseded`.

## 5. Ketergantungan

- AD-11; ✅ TN-05 (unggah dokumen, TT4.1)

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
| 2026-12-13 | TA4.3: AC-12.1–12.7 ✅ sisi Admin |
