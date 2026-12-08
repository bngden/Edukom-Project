# PRD AD-08 — Penerbitan Jadwal

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-08 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/jadwal` |
| Task | TA-R6 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-08 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk meninjau dan menerbitkan jadwal yang seluruh Pertemuannya berstatus Siap Terbit. Pratinjau menampilkan empat hal: jumlah Pertemuan setiap kelompok dibandingkan target, jumlah Pertemuan setiap tentor per pekan, jumlah laptop yang dibutuhkan setiap tanggal dibandingkan jumlah laptop berstatus Tersedia, dan hasil pemeriksaan. Pemeriksaan laptop yang berstatus Belum Diperiksa karena data laptop belum dicatat wajib dikonfirmasi Admin sebelum penerbitan. Admin memilih salah satu dari dua tindakan: Kembalikan ke Draf disertai catatan, atau Terbitkan.

Saat Terbitkan dipilih, sistem memeriksa ulang seluruh Pertemuan dengan sepuluh hal yang sama seperti pada penyusunan jadwal. Jika satu Pertemuan saja tidak lolos, sistem membatalkan seluruh penerbitan, mengembalikan Pertemuan pada jadwal tersebut ke status Draf, dan menampilkan Pertemuan yang tidak lolos beserta hal yang tidak terpenuhi. Jika seluruh Pertemuan lolos, sistem mengubah status Pertemuan menjadi Terbit, lalu membentuk Penugasan Sah dan satu laporan kosong untuk setiap tentor pada setiap Pertemuan, mengirim pemberitahuan kepada tentor yang ditugaskan, dan membentuk kebutuhan distribusi perangkat yang memuat tanggal, sekolah, dan jumlah laptop untuk sekolah dengan sumber perangkat Laptop Edukom.

## 2. User story

**AD-08.1** Sebagai Admin, saya ingin meninjau pratinjau jadwal berstatus Siap Terbit berisi jumlah Pertemuan terhadap target, beban tentor per pekan, kebutuhan laptop, dan hasil pemeriksaan agar saya yakin jadwal layak diterbitkan.

**AD-08.2** Sebagai Admin, saya ingin mengonfirmasi pemeriksaan laptop yang berstatus Belum Diperiksa sebelum menerbitkan agar jadwal tidak terbit tanpa sepengetahuan saya atas data laptop yang belum tercatat.

**AD-08.3** Sebagai Admin, saya ingin mengembalikan jadwal ke Draf disertai catatan agar jadwal yang belum layak dapat diperbaiki.

**AD-08.4** Sebagai Admin, saya ingin sistem memeriksa ulang seluruh Pertemuan saat saya menerbitkan dan membatalkan seluruh penerbitan bila ada yang tidak lolos agar hanya jadwal yang layak yang terbit.

**AD-08.5** Sebagai Admin, saya ingin penerbitan membentuk Penugasan Sah, laporan kosong setiap tentor, pemberitahuan, dan kebutuhan distribusi perangkat agar tentor dan Kurir dapat langsung bekerja dengan jadwal resmi.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-08.1 | Pratinjau menampilkan jumlah Pertemuan setiap kelompok dibandingkan target, jumlah Pertemuan setiap tentor per pekan, jumlah laptop yang dibutuhkan setiap tanggal dibandingkan jumlah laptop berstatus Tersedia, dan hasil pemeriksaan. | ✅ | `ScheduleBoard::preview`: target = `planned_meetings` program (kurang dari target hanya ditandai, tidak menghalangi); beban tentor per pekan (Senin); laptop per tanggal = `ceil(anggota ÷ siswa per laptop)` (SRS lama), Pertemuan bertumpuk dijumlahkan, Tersedia "Belum dicatat" sampai AD-30; rekap 10 hal. Perangkat sekolah → tanpa hitungan laptop. |
| AC-AD-08.2 | Pemeriksaan laptop yang berstatus Belum Diperiksa wajib dikonfirmasi Admin sebelum penerbitan. | ✅ | `confirm-laptop-check` atau `confirm_laptop_check` bersama Terbitkan; tanpa konfirmasi 409 `LAPTOP_CHECK_UNCONFIRMED`. |
| AC-AD-08.3 | Admin memilih Kembalikan ke Draf disertai catatan, atau Terbitkan. Pengembalian ke Draf tanpa catatan ditolak. | ✅ | Hanya dari Siap Terbit; tanpa catatan 422; Pertemuan kembali Draf, konfirmasi laptop dihapus, catatan tampil di halaman. Jadwal Terbit diubah per Pertemuan (AD-09, D13). |
| AC-AD-08.4 | Saat Terbitkan dipilih, sistem memeriksa ulang seluruh Pertemuan dengan sepuluh hal yang sama seperti pada penyusunan jadwal (AD-07). | ✅ | `ScheduleChecks::forSchedule` diulang dalam transaksi + `lockForUpdate`. |
| AC-AD-08.5 | Jika satu Pertemuan saja tidak lolos, sistem membatalkan seluruh penerbitan, mengembalikan Pertemuan pada jadwal tersebut ke status Draf, dan menampilkan Pertemuan yang tidak lolos beserta hal yang tidak terpenuhi. | ✅ | Semua ke Draf (tersimpan, audit `schedule.publish_failed`), 409 `PUBLISH_FAILED` + `errors.meetings`; halaman menampilkan tabel Pertemuan Tidak Lolos. |
| AC-AD-08.6 | Jika seluruh Pertemuan lolos, sistem mengubah status Pertemuan menjadi Terbit dan membentuk Penugasan Sah serta satu laporan kosong untuk setiap tentor pada setiap Pertemuan. | 🟡 | Terbit + `published_at/by`, Penugasan Sah (`is_valid_assignment`); **laporan kosong ⏸** sampai tabel laporan TN-07. |
| AC-AD-08.7 | Sistem mengirim pemberitahuan kepada tentor yang ditugaskan. Pertemuan berstatus Terbit tampil pada dashboard tentor dan menjadi acuan presensi dan honorarium. | 🟡 | Satu pemberitahuan per tentor per jadwal (event `schedule.published`, akun aktif). Dashboard tentor ⏸ modul TN. |
| AC-AD-08.8 | Untuk sekolah dengan sumber perangkat Laptop Edukom, penerbitan membentuk kebutuhan distribusi perangkat yang memuat tanggal, sekolah, dan jumlah laptop. | ⏸ | Kebutuhan distribusi menunggu modul Aset (AD-31). |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

`Schedules::confirmLaptopCheck/returnToDraft/publish`, `ScheduleBoard::preview`, `ScheduleChecks::tally/uncheckedLaptops`; API `preview`, `confirm-laptop-check`, `return-to-draft`, `publish`; halaman `/admin/jadwal` (partial `publish-preview`). Test di `tests/Feature/Admin/ScheduleTest.php` bagian Penerbitan.

## 5. Pekerjaan (celah terhadap revisi)

- [x] Endpoint pratinjau (jumlah per kelompok vs target, beban tentor per pekan, laptop per tanggal vs tersedia, hasil pemeriksaan).
- [x] Konfirmasi laptop (`laptop_check_confirmed_at/by` pada `schedules`).
- [x] Kembalikan ke Draf + catatan wajib.
- [x] Terbitkan: `DB::transaction` + `lockForUpdate`, periksa ulang, gagal → semua ke Draf + daftar Tidak Lolos; sukses → Terbit, Penugasan Sah, notifikasi afterCommit, audit `schedule.published`.

## 6. Rancangan data

`schedules`: + `laptop_check_confirmed_at`, `laptop_check_confirmed_by`, `published_at`, `published_by`, `return_note`.

## 7. API dan halaman

`GET /schedules/{id}/preview`, `POST /schedules/{id}/confirm-laptop-check`, `POST /schedules/{id}/return-to-draft` {note}, `POST /schedules/{id}/publish`.

## 8. Ditunda / ketergantungan

- ⏸ Laporan kosong per tentor → saat modul laporan (TN-07) dibangun, buat dari Penugasan Sah yang sudah ada.
- ⏸ Kebutuhan distribusi → AD-31.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

- [ ] Tanpa konfirmasi laptop ditolak.
- [ ] Kembalikan tanpa catatan 422.
- [ ] Satu Tidak Lolos → semua Draf, tidak ada notifikasi.
- [ ] Sukses → Terbit, Penugasan Sah, notifikasi ke tentor.
- [ ] Matriks akses.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-08 | TA-R6: status AC, kondisi kode, pekerjaan, test |
