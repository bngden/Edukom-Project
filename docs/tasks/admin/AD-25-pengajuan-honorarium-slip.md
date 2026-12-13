# PRD AD-25 — Pengajuan Honorarium dan Pemantauan Slip

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-25 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/honorarium` |
| Task | TA6.6 |
| Status | 🟡 selesai sisi Admin 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-25 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mengajukan hasil perhitungan honorarium satu periode kepada Owner, menarik pengajuan selama belum diputuskan, dan menerima kembali honorarium yang ditolak beserta alasannya. Setelah disetujui, Admin memantau slip honorarium setiap tentor yang memuat identitas tentor, periode, rincian setiap komponen, penyesuaian beserta alasannya, dan total honorarium, termasuk keterangan apakah slip sudah dibuka tentor dan penanda revisi.

## 2. User story

**AD-25.1** Sebagai Admin, saya ingin mengajukan honorarium periode kepada Owner dan dapat menariknya sebelum diputuskan agar kekeliruan dapat diperbaiki sebelum disetujui.

**AD-25.2** Sebagai Admin, saya ingin menerima kembali honorarium yang ditolak Owner beserta alasannya agar saya mengetahui yang harus diperbaiki.

**AD-25.3** Sebagai Admin, saya ingin melihat dan mengunduh slip setiap tentor beserta keterangan sudah atau belum dibuka agar saya dapat memantau penyampaian slip.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-25.1 | Admin dapat mengajukan honorarium periode yang sudah dihitung, dan Owner menerima pemberitahuan. | ✅ | `PayrollSubmission::submit` pada periode yang sudah dihitung dan jaraknya lengkap; Owner dinotifikasi (`payroll.submitted`). |
| AC-AD-25.2 | Admin dapat menarik pengajuan selama Owner belum memutuskan. | ✅ | `withdraw` hanya saat Menunggu Persetujuan (409 PAYROLL_NOT_PENDING sesudahnya). |
| AC-AD-25.3 | Honorarium yang ditolak Owner kembali kepada Admin beserta alasan penolakan untuk diperbaiki. | ✅ | Penolakan menyimpan alasan, status Ditolak, Admin dinotifikasi; dapat diperbaiki, dihitung ulang, dan diajukan lagi. Antarmuka keputusan Owner ⏸ OW-07 (fungsi `decide` tersedia untuk uji). |
| AC-AD-25.4 | Admin dapat melihat dan mengunduh slip setiap tentor beserta keterangan Sudah Dibuka atau Belum Dibuka oleh tentor. | ✅ | Daftar slip terbaru per tentor, keterangan Sudah/Belum Dibuka, unduh CSV (`/api/v1/payroll/slips`, `/admin/honorarium/slip`). Pembukaan slip oleh tentor ⏸ TN-17. |
| AC-AD-25.5 | Slip yang direvisi mendapat penanda revisi, dan versi sebelumnya tetap tersimpan. | ✅ | `PayrollSlips::revise` membuat versi baru bertanda revisi dengan alasan; versi sebelumnya tetap tersimpan dan dapat dilihat lewat riwayat. |

## 4. Kondisi kode saat ini

Migration `2026_12_16_000006` (kolom pengajuan/keputusan pada `payroll_runs`, tabel `payroll_slips`), `PayrollSubmission` (`submit`, `withdraw`, `decide`), `PayrollSlips` (`issueAll`, `revise`, `current`, `export`), endpoint `/api/v1/payroll/{submit,withdraw,slips}`, halaman `/admin/honorarium/slip`. 11 test baru; suite 1009 lulus. Ditunda (D8): keputusan Owner OW-07, pembukaan slip TN-17, cetak PDF AD-35.

## 5. Ketergantungan

- AD-24; ❌ OW-07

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
| 2026-12-13 | TA6.6 selesai sisi Admin |
