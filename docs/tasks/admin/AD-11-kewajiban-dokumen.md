# PRD AD-11 — Pengaturan Kewajiban Dokumen dan Status Kelengkapan Administrasi

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-11 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/kewajiban-dokumen` |
| Task | TA4.1 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-11 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mengatur jenis dokumen administrasi yang wajib diunggah tentor, yaitu Kalender Akademik, PROTA, Alokasi Waktu, PROSEM, Silabus, dan Modul Pembelajaran. Untuk setiap jenis dokumen, Admin mengatur periode (tahunan atau semesteran), cakupan, tenggat, daftar kriteria pemeriksaan, jenis berkas yang diterima, dan penanda syarat bonus. Kewajiban dokumen setiap tentor terbentuk otomatis dari penugasannya. Sistem menetapkan status kelengkapan administrasi tentor per sekolah dan per periode dari dokumen yang terverifikasi, dan Admin dapat mengoreksinya dengan alasan; status ini menjadi dasar uang bonus.

## 2. User story

**AD-11.1** Sebagai Admin, saya ingin mengatur setiap jenis dokumen beserta periode, cakupan, tenggat, kriteria pemeriksaan, jenis berkas, dan penanda syarat bonus agar kewajiban dokumen tentor memiliki aturan yang jelas.

**AD-11.2** Sebagai Admin, saya ingin kewajiban dokumen terbentuk otomatis dari penugasan tentor agar setiap tentor hanya memperoleh kewajiban sesuai sekolah dan program yang diampunya.

**AD-11.3** Sebagai Admin, saya ingin membatalkan kewajiban yang tidak berlaku lagi dengan alasan tanpa menghapusnya agar riwayat kewajiban tetap tersimpan.

**AD-11.4** Sebagai Admin, saya ingin status kelengkapan administrasi per sekolah ditetapkan dari dokumen terverifikasi dan dapat saya koreksi dengan alasan agar bonus diberikan dengan benar.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-11.1 | Setiap kewajiban memuat jenis dokumen, tentor, periode, cakupan sekolah atau program, tenggat, dan status Aktif atau Dibatalkan. | ✅ | Tabel `document_obligations` memuat jenis, tentor, periode, sekolah/program, tenggat, status. |
| AC-AD-11.2 | Kewajiban terbentuk otomatis saat tentor pertama kali memperoleh penugasan pada cakupan tersebut. Pembentukan berulang tidak menggandakan kewajiban. | ✅ | `DocumentObligations::sync` dipanggil saat jadwal terbit dan harian (`edukom:sync-obligations`); unik per jenis+tentor+cakupan+periode. |
| AC-AD-11.3 | Bila Pertemuan diajar dua tentor, setiap tentor memiliki kewajibannya sendiri. Tentor pengganti sementara tidak memperoleh kewajiban, sedangkan tentor pengganti tetap memperoleh kewajiban untuk cakupan yang diambil alih. | 🟡 | Tiap tentor penugasan sah punya kewajiban sendiri; pembedaan tentor pengganti sementara ⏸ menunggu modul izin/pengganti (AD-22). |
| AC-AD-11.4 | Perubahan pengaturan jenis dokumen hanya berlaku untuk kewajiban baru, kecuali Admin secara sengaja menerapkannya pada kewajiban yang sudah ada. | ✅ | `DocumentTypes::update`; `apply_to_existing` menerapkan tenggat ke kewajiban aktif. |
| AC-AD-11.5 | Kewajiban yang sudah memiliki unggahan tidak dapat dihapus dan hanya dapat dibatalkan dengan alasan. | ✅ | Hapus selalu 409 `OBLIGATION_NOT_DELETABLE`; batal dengan alasan wajib. |
| AC-AD-11.6 | Status kelengkapan administrasi bernilai Lengkap bila seluruh dokumen syarat bonus pada sekolah dan periode tersebut sudah terverifikasi, dan Belum Lengkap bila tidak. | ✅ | `AdministrationCompleteness::status`; tanpa dokumen syarat bonus = Belum Lengkap. |
| AC-AD-11.7 | Admin dapat mengoreksi status kelengkapan dengan alasan. Koreksi setelah periode ditutup diperhitungkan sebagai penyesuaian pada periode berjalan. | ✅ | Koreksi dengan alasan; semester lampau ditandai `is_adjustment`. |

## 4. Kondisi kode saat ini

TA4.1 (2026-12-13): `App\Domain\Administration\{DocumentTypes,DocumentObligations,AdministrationCompleteness}`, tabel `document_types` (6 jenis bawaan), `document_obligations`, `document_submissions` (diisi modul Tentor/AD-12), `administration_corrections`; API `/api/v1/document-types`, `/document-obligations`, `/administration-completeness`; halaman `/admin/kewajiban-dokumen`.

## 5. Ketergantungan

- AD-05, AD-08 (Penugasan Sah)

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
| 2026-12-13 | TA4.1: AC-11.1, 11.2, 11.4–11.7 ✅; 11.3 🟡 (pengganti sementara menunggu AD-22) |
