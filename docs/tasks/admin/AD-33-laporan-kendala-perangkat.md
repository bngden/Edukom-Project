# PRD AD-33 — Verifikasi Laporan Kendala Perangkat dan Tindak Lanjut

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-33 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/laporan-kendala` |
| Task | TA3.5 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-33 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memverifikasi laporan kendala perangkat dari Tentor, Kurir, atau Admin sendiri, lalu menindaklanjutinya. Data laporan memuat perangkat, pelapor, sekolah, waktu, kategori kendala, uraian, dan foto. Admin dapat menolak laporan yang tidak valid dengan alasan, mengonfirmasi kerusakan sehingga terbentuk tiket perbaikan untuk Teknisi, menutup laporan bukan kerusakan dengan catatan, serta mengirim unit cadangan atau menjemput unit. Admin juga mengonfirmasi tiket yang diajukan Teknisi sebagai Tidak Dapat Diperbaiki.

## 2. User story

**AD-33.1** Sebagai Admin, saya ingin melihat dan menyaring laporan kendala dengan laporan yang melewati batas verifikasi tampil sebagai prioritas agar laporan tidak tertunda.

**AD-33.2** Sebagai Admin, saya ingin membuat laporan kendala sendiri dengan cara yang sama seperti peran lain agar kendala yang saya temukan juga tercatat.

**AD-33.3** Sebagai Admin, saya ingin menolak laporan yang tidak valid dengan alasan atau mengonfirmasi kerusakan sehingga terbentuk tiket perbaikan agar perangkat rusak segera ditangani Teknisi.

**AD-33.4** Sebagai Admin, saya ingin mengirim unit cadangan atau menjemput unit dari laporan yang dikonfirmasi agar kegiatan belajar tidak terhambat.

**AD-33.5** Sebagai Admin, saya ingin mengonfirmasi tiket yang diajukan Teknisi sebagai Tidak Dapat Diperbaiki agar perangkat tersebut dinonaktifkan secara sah.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-33.1 | Admin melihat daftar laporan kendala dengan penyaring status, sekolah, dan tanggal. Laporan yang belum diverifikasi melewati batas waktu tampil sebagai prioritas. | ✅ | Daftar + filter status/sekolah/tanggal/`priority`; lewat batas = parameter `damage_report_verification_workdays` (hari kerja Sen–Jum; hari libur nasional belum dihitung). |
| AC-AD-33.2 | Admin dapat menolak laporan yang tidak valid dengan alasan, dan status unit dikembalikan ke status sebelumnya. Pelapor menerima pemberitahuan. | ✅ | `DeviceIssues::reject`; alasan wajib, status perangkat dipulihkan, pelapor diberi tahu. |
| AC-AD-33.3 | Konfirmasi laporan kerusakan mengubah status unit menjadi Perbaikan dan membentuk tiket perbaikan untuk Teknisi. | ✅ | `confirmDamage`: perangkat Perbaikan, tiket `RPR-` dibuat, Teknisi diberi tahu. |
| AC-AD-33.4 | Laporan kendala bukan kerusakan yang dikonfirmasi ditutup Admin dengan catatan tindak lanjut. | ✅ | `closeNonDamage` dengan catatan; status perangkat dipulihkan. |
| AC-AD-33.5 | Admin mengonfirmasi tiket yang diajukan Teknisi sebagai Tidak Dapat Diperbaiki, sehingga perangkat menjadi Nonaktif. | 🟡 | `confirmUnrepairable` setelah Teknisi mengajukan (`proposeUnrepairable`, dipanggil modul Teknisi kelak); perangkat Nonaktif. |
| AC-AD-33.6 | Detail laporan menampilkan keterkaitannya dengan penugasan unit cadangan, penjemputan, tiket perbaikan, dan riwayat status. | ✅ | Detail memuat riwayat, tiket, dan penugasan terkait (`source_issue_id`). |

## 4. Kondisi kode saat ini

TA3.5 (2026-12-13): domain `App\Domain\Inventory\DeviceIssues`, tabel `device_issue_reports`, `repair_tickets`, `device_issue_report_events`, halaman `/admin/laporan-kendala`, API `/api/v1/device-issues`. Pembuatan laporan oleh Tentor/Kurir (❌TN/KR) dan pengajuan Teknisi (❌TK) menunggu modulnya; `report()` dan `proposeUnrepairable()` siap dipakai.

## 5. Ketergantungan

- AD-30; ❌ TN-18, KR-04, TK-01–TK-03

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
| 2026-12-13 | TA3.5: AC-33.1–33.4, 33.6 ✅; 33.5 🟡 (pengajuan Teknisi menunggu modulnya) |
