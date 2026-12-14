# PRD AD-14 — Verifikasi Laporan Pertemuan

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-14 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/verifikasi-laporan` |
| Task | TA4.4 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-14 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memeriksa laporan Pertemuan yang dikirim tentor. Admin melihat isi laporan sesuai keadaan saat dikirim, yaitu jadwal, tentor pemilik laporan, hasil pelaksanaan, absensi siswa, materi yang disampaikan, jurnal kegiatan, nilai atau portofolio bila diwajibkan, serta keterangan presensi tentor. Admin memberi hasil pada setiap kriteria lalu menetapkan Terverifikasi atau Perlu Perbaikan dengan catatan. Untuk laporan yang tidak dikirim sampai melewati tenggat, Admin mencatatnya sebagai Tidak Terlaksana dengan kategori dan alasan.

## 2. User story

**AD-14.1** Sebagai Admin, saya ingin melihat isi laporan Pertemuan sesuai keadaan saat dikirim beserta perbedaannya dengan data saat ini agar pemeriksaan saya adil terhadap tentor.

**AD-14.2** Sebagai Admin, saya ingin memeriksa laporan setiap tentor secara terpisah berdasarkan kriteria lalu menetapkan Terverifikasi atau Perlu Perbaikan dengan catatan agar laporan yang sesuai disahkan dan kekurangannya dikembalikan kepada tentor.

**AD-14.3** Sebagai Admin, saya ingin mencatat laporan yang tidak dikirim melewati tenggat sebagai Tidak Terlaksana dengan kategori dan alasan agar setiap Pertemuan memiliki kejelasan hasil.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-14.1 | Admin melihat isi laporan sesuai keadaan saat laporan dikirim. Bila data saat ini berbeda, perbedaannya ditampilkan sebagai informasi tanpa mengubah isi laporan. | ✅ | Detail menampilkan `snapshot` beku saat dikirim; `differences` informasi tanpa mengubah isi. |
| AC-AD-14.2 | Bila Pertemuan diajar dua tentor, Admin memeriksa laporan setiap tentor secara terpisah. | ✅ | Satu laporan per tentor per Pertemuan; antrean dan keputusan terpisah. |
| AC-AD-14.3 | Admin memberi hasil Terpenuhi atau Tidak Terpenuhi pada setiap kriteria. Keputusan Perlu Perbaikan wajib disertai catatan untuk tentor. | ✅ | Hasil tiap kriteria wajib; Perlu Perbaikan wajib catatan; tentor dinotifikasi. |
| AC-AD-14.4 | Laporan yang sudah terverifikasi tidak dapat diubah Admin. Pembukaan kembali hanya dapat dilakukan Owner (OW-06). | ✅ | Laporan Terverifikasi ditolak 409 `REPORT_LOCKED`; pembukaan kembali oleh Owner (OW-06) ✅ (TO3b); versi yang dibuka kembali berstatus Perlu Perbaikan dan tampil di antrean Admin. |
| AC-AD-14.5 | Untuk laporan yang belum dikirim setelah tenggat, Admin dapat mencatatnya sebagai Tidak Terlaksana dengan kategori dan alasan, misalnya tentor tidak hadir. | ✅ | `overdue()` + `markNotHeld` dengan kategori dan alasan, hanya setelah tenggat `meeting_report_deadline_hours`. |
| AC-AD-14.6 | Verifikasi laporan tidak mengesahkan presensi atau honorarium. | ✅ | Verifikasi hanya menulis tabel laporan; tidak menyentuh presensi/honorarium (dites). |
| AC-AD-14.7 | Bila dua pemeriksa memutuskan hampir bersamaan, keputusan yang pertama tersimpan yang berlaku dan pemeriksa berikutnya melihat keadaan terkini. | ✅ | `lockForUpdate`; keputusan pertama berlaku, berikutnya 409 `ALREADY_REVIEWED` dengan nama pemeriksa. |
| AC-AD-14.8 | Keputusan menyimpan pemeriksa, waktu, hasil setiap kriteria, serta versi laporan dan versi kriteria yang dipakai. | ✅ | Tabel `meeting_report_reviews`: pemeriksa, waktu, hasil kriteria, `report_version`, `criteria_version`. |

## 4. Kondisi kode saat ini

TA4.4 (2026-12-13): `App\Domain\Reporting\MeetingReportReviews`, tabel `meeting_reports`, `meeting_report_reviews`, `meeting_not_held`; API `/api/v1/meeting-reports`; halaman `/admin/verifikasi-laporan`. Pengiriman laporan oleh Tentor (TN-07) ⏸ — `submit()` siap.

## 5. Ketergantungan

- AD-08; ❌ TN-07 (laporan Pertemuan)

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
| 2026-12-13 | TA4.4: AC-14.1–14.8 ✅ sisi Admin |
