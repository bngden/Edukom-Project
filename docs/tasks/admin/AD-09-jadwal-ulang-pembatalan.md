# PRD AD-09 — Penjadwalan Ulang dan Pembatalan Pertemuan

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-09 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/jadwal` |
| Task | TA-R9 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-09 |
| Diperbarui | 2026-12-08 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk menjadwalkan ulang atau membatalkan Pertemuan berstatus Terbit. Apabila sekolah memberi tahu Edukom bahwa Pertemuan ditiadakan sebelum hari pelaksanaan, Admin menjadwalkan ulang Pertemuan tersebut ke tanggal pengganti. Tanggal dan jam baru harus lolos sepuluh pemeriksaan yang sama seperti pada penyusunan jadwal. Pertemuan yang dijadwalkan ulang tetap menjadi Pertemuan yang sama, sehingga jumlahnya terhadap target tidak berkurang, dan tanggal serta jam lama disimpan sebagai riwayat. Pertemuan yang sudah memiliki presensi atau laporan Pertemuan yang sudah dikirim tidak dapat dijadwalkan ulang.

Pembatalan dipakai apabila Pertemuan tidak diganti pada tanggal lain, atau apabila tentor sudah melakukan presensi masuk. Pembatalan wajib memuat kategori (Dibatalkan Sekolah, Libur, atau Dibatalkan Edukom), uraian alasan, dan hasil koordinasi dengan sekolah. Pertemuan yang laporannya sudah dikirim tidak dapat dibatalkan. Pertemuan yang tentornya sudah melakukan presensi masuk, karena sekolah meniadakan kegiatan pada hari pelaksanaan, hanya dibatalkan dengan kategori Dibatalkan Sekolah, dan presensinya tetap tersimpan. Untuk Pertemuan tersebut, Admin membuat satu Pertemuan pengganti berstatus Terbit pada tanggal lain yang lolos sepuluh pemeriksaan penyusunan jadwal, merujuk Pertemuan yang dibatalkan, dan dihitung terhadap target menggantikan Pertemuan yang dibatalkan. Sistem membentuk Penugasan Sah, laporan kosong, dan kebutuhan distribusi perangkat untuk Pertemuan pengganti dengan cara yang sama seperti pada penerbitan jadwal. Pertemuan berstatus Dibatalkan tidak dapat diterbitkan kembali, dan Kasus Penggantian pada Pertemuan tersebut yang belum diputuskan ditutup. Tentor yang ditugaskan dan Kurir yang memiliki tugas distribusi pada Pertemuan tersebut menerima pemberitahuan.

## 2. User story

**AD-09.1** Sebagai Admin, saya ingin menjadwalkan ulang Pertemuan berstatus Terbit ke tanggal dan jam baru yang lolos pemeriksaan agar perubahan kegiatan sekolah tertampung tanpa mengurangi jumlah Pertemuan terhadap target.

**AD-09.2** Sebagai Admin, saya ingin membatalkan Pertemuan yang laporannya belum dikirim dengan kategori, uraian alasan, dan hasil koordinasi dengan sekolah agar perlakuan presensi dan honorarium sesuai penyebab pembatalan.

**AD-09.3** Sebagai Admin, saya ingin membatalkan Pertemuan dengan kategori Dibatalkan Sekolah walaupun tentor sudah presensi tanpa menghapus presensinya agar kehadiran tentor tetap tercatat.

**AD-09.4** Sebagai Admin, saya ingin membuat Pertemuan pengganti bagi Pertemuan yang dibatalkan setelah presensi agar target Pertemuan kelompok tetap terpenuhi.

**AD-09.5** Sebagai Admin, saya ingin tentor yang ditugaskan dan Kurir terkait menerima pemberitahuan atas perubahan Pertemuan agar semua pihak bekerja dengan jadwal terbaru.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-09.1 | Penjadwalan ulang hanya memengaruhi Pertemuan yang dipilih. Tanggal dan jam baru wajib lolos sepuluh pemeriksaan yang sama seperti pada penyusunan jadwal (AD-07), dan tanggal serta jam lama disimpan sebagai riwayat. | ✅ | TA-R9: `MeetingChanges::reschedule`; 10 pemeriksaan dijalankan pada tanggal dan jam baru di dalam transaksi (gagal → 409 `RESCHEDULE_FAILED`, tidak ada yang berubah); tanggal baru wajib di dalam masa kesepakatan; riwayat di `meeting_reschedules`. |
| AC-AD-09.2 | Pertemuan yang dijadwalkan ulang tetap menjadi Pertemuan yang sama, sehingga jumlahnya terhadap target tidak berkurang. Pertemuan yang sudah memiliki presensi atau laporan Pertemuan yang sudah dikirim tidak dapat dijadwalkan ulang. | 🟡 | Tetap Pertemuan yang sama ✅ (id, tentor, Penugasan Sah tidak berubah; hitungan target tidak berkurang, diuji). Pertemuan yang jam mulainya sudah lewat ditolak (`MEETING_PAST`) sampai cek presensi (TN-14) dan laporan (TN-07) ada ⏸. |
| AC-AD-09.3 | Pembatalan wajib memuat kategori (Dibatalkan Sekolah, Libur, atau Dibatalkan Edukom), uraian alasan, dan hasil koordinasi dengan sekolah. Pertemuan yang laporannya sudah dikirim tidak dapat dibatalkan. | 🟡 | TA-R9: kategori, uraian alasan, dan hasil koordinasi wajib (422) ✅. Pembatalan Pertemuan yang laporannya sudah dikirim ⏸ (TN-07); yang sudah lewat ditolak `MEETING_PAST`. |
| AC-AD-09.4 | Pertemuan yang tentornya sudah melakukan presensi masuk hanya dapat dibatalkan dengan kategori Dibatalkan Sekolah, dan presensinya tetap tersimpan. | ⏸ | Butuh presensi (TN-14). |
| AC-AD-09.5 | Untuk Pertemuan yang dibatalkan setelah presensi, Admin membuat satu Pertemuan pengganti berstatus Terbit pada tanggal lain yang lolos sepuluh pemeriksaan, merujuk Pertemuan yang dibatalkan. Pertemuan pengganti dihitung terhadap target menggantikan Pertemuan yang dibatalkan. | ⏸ | Pertemuan pengganti setelah presensi (butuh presensi). |
| AC-AD-09.6 | Penerbitan Pertemuan pengganti membentuk Penugasan Sah, laporan kosong, dan kebutuhan distribusi perangkat dengan cara yang sama seperti pada penerbitan jadwal (AD-08). | 🟡 | Penugasan Sah ✅; laporan kosong & distribusi ⏸. |
| AC-AD-09.7 | Pertemuan berstatus Dibatalkan tidak dapat diterbitkan kembali atau dilaporkan. Kasus Penggantian pada Pertemuan tersebut yang belum diputuskan ditutup. | 🟡 | Dibatalkan tidak dapat dibatalkan, dijadwalkan ulang, atau diterbitkan kembali (409 `MEETING_CANCELLED`) ✅; butir Perlu Ditinjau pada Pertemuan itu selesai otomatis ✅. Tutup Kasus Penggantian ⏸ AD-17; "dilaporkan" ⏸ TN-07. |
| AC-AD-09.8 | Tentor yang ditugaskan dan Kurir yang memiliki tugas distribusi pada Pertemuan tersebut menerima pemberitahuan atas penjadwalan ulang atau pembatalan. | 🟡 | Notifikasi tentor yang ditugaskan ✅ (`meeting.rescheduled`, `meeting.cancelled`; akun aktif saja, tanpa data siswa); Kurir ⏸ (AD-31). |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

- Migration `2026_12_08_000002_create_meeting_changes`: tabel `meeting_reschedules`; kolom `meetings.cancel_category`, `cancel_reason`, `coordination_result`, `cancelled_at/by`, `replaces_meeting_id` (kerangka, belum dipakai).
- Enum `MeetingCancelCategory`; model `MeetingReschedule`; `Meeting::reschedules()`; morph alias `meeting`.
- `App\Domain\Scheduling\MeetingChanges` (`reschedule`, `cancel`); `FollowUps::resolveForMeeting` dan `followMeetingDate`.
- API (admin): `POST /schools/{school}/schedules/{schedule}/meetings/{meeting}/reschedule|cancel`.
- Halaman `/admin/jadwal` (jadwal Terbit): bagian Pertemuan dengan Jadwalkan ulang dan Batalkan per Pertemuan, riwayat "Semula", kategori dan koordinasi pada Pertemuan Dibatalkan.

## 5. Pekerjaan (celah terhadap revisi)

- [x] `meeting_reschedules` (meeting_id, old_date, old_starts_at, new_date, new_starts_at, reason, by).
- [x] Pembatalan: `meetings.cancel_category`, `cancel_reason`, `coordination_result`, `cancelled_at/by`.
- [x] Pertemuan pengganti (`replaces_meeting_id`): hanya kolom kerangka; logikanya dipakai setelah presensi ada (TN-14).
- [x] Aksi di halaman `/admin/jadwal` (per Pertemuan Terbit).

## 6. Rancangan data

Lihat celah.

## 7. API dan halaman

`POST /schools/{school}/schedules/{schedule}/meetings/{meeting}/reschedule` dan `.../cancel` (per sekolah dan jadwal agar kepemilikan diperiksa 404, mengikuti rute jadwal lain). `.../replacement` ⏸ sampai presensi ada.

## 8. Ditunda / ketergantungan

- ⏸ Cek presensi & Pertemuan pengganti → setelah TN-14.
- ⏸ Penutupan Kasus Penggantian → AD-17.
- ⏸ Pemberitahuan Kurir → AD-31.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

- [x] Jadwal ulang tidak lolos pemeriksaan ditolak; riwayat tersimpan (`tests/Feature/Admin/MeetingChangesTest.php`).
- [x] Kategori wajib; Dibatalkan tidak dapat diterbitkan ulang.
- [x] Notifikasi tentor.
- [x] Matriks akses dan 401.

## 10. Pertanyaan terbuka

- Tidak ada. Keputusan user 2026-12-08: tanggal baru di dalam masa kesepakatan; Pertemuan yang sudah dimulai/lewat tidak diubah sampai TN-14 dan TN-07; kategori Libur hanya label (honorarium di AD-23/24).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-08 | TA-R9: jadwal ulang dan pembatalan dikerjakan (AC-09.1, 09.2 sebagian, 09.3 sebagian, 09.7 sebagian, 09.8 sebagian); presensi, laporan, Pertemuan pengganti, Kasus Penggantian, Kurir ditunda |
