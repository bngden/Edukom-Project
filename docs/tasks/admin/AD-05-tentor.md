# PRD AD-05 — Pengelolaan Data dan Status Keaktifan Tentor

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-05 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/tentor` |
| Task | TA-R3 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-05 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin berupa daftar dan profil tentor, dengan pencarian berdasarkan nama, kode tentor, atau nomor kontak. Profil memuat kode tentor, nama, nomor kontak, surel, alamat dan titik lokasi domisili pada peta, serta data rekening (nama bank, nomor rekening, dan nama pemilik). Sistem menolak kode tentor yang sudah dipakai tentor lain. Alamat dan titik lokasi domisili hanya ditampilkan kepada Admin, sedangkan data rekening hanya ditampilkan kepada Admin dan Owner. Penyimpanan tentor baru membuat satu akun dan mengirim undangan aktivasi ke surel tentor. Penyimpanan ulang data tentor yang sama tidak membuat akun kedua.

Status tentor bernilai Aktif atau Nonaktif. Perubahan status menjadi Nonaktif wajib memuat tanggal berlaku dan alasan, yang dipilih dari tiga pilihan: Keluar, Cuti, atau Lainnya. Alasan Cuti wajib memuat tanggal kembali, dan sistem mengubah status tentor menjadi Aktif pada tanggal kembali tersebut. Penyimpanan status Nonaktif membentuk satu Kasus Penggantian untuk setiap Pertemuan berstatus Terbit milik tentor yang tanggalnya sama dengan atau setelah tanggal berlaku, dan sebelum tanggal kembali bila ada. Tentor Nonaktif tetap diizinkan masuk ke sistem selama jangka waktu yang ditetapkan Owner sebagai parameter, hanya untuk mengirim laporan Pertemuan yang tanggalnya sebelum tanggal berlaku status Nonaktif.

## 2. User story

**AD-05.1** Sebagai Admin, saya ingin mencari dan melihat daftar tentor serta mencatat profil tentor beserta kontak, domisili, dan rekening bank agar data tentor tersimpan di satu tempat.

**AD-05.2** Sebagai Admin, saya ingin penyimpanan tentor baru sekaligus membuat satu akun dan mengirim undangan aktivasi agar tentor dapat segera memakai sistem.

**AD-05.3** Sebagai Admin, saya ingin alamat, titik lokasi domisili, dan rekening bank tentor hanya dapat dilihat pihak yang berwenang agar data pribadi tentor terlindungi.

**AD-05.4** Sebagai Admin, saya ingin mengubah status tentor menjadi Nonaktif dengan tanggal berlaku dan alasan Keluar, Cuti, atau Lainnya agar tentor tersebut tidak ditugaskan selama masa nonaktif.

**AD-05.5** Sebagai Admin, saya ingin status tentor yang Cuti kembali Aktif otomatis pada tanggal kembali agar saya tidak perlu mengubahnya secara manual.

**AD-05.6** Sebagai Admin, saya ingin sistem membentuk Kasus Penggantian untuk Pertemuan berstatus Terbit milik tentor yang dinonaktifkan agar Pertemuan tersebut segera dicarikan pengganti.

**AD-05.7** Sebagai Admin, saya ingin tentor Nonaktif tetap dapat mengirim laporan Pertemuan sebelum masa nonaktif agar laporan yang tertunda tetap dapat diselesaikan.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-05.1 | Profil tentor wajib memuat kode tentor yang unik, nama, nomor kontak, surel, alamat domisili, titik lokasi domisili, dan data rekening (nama bank, nomor rekening, dan nama pemilik). Admin mencari tentor berdasarkan nama, kode tentor, atau nomor kontak. | ✅ | Surel wajib dan unik terhadap tentor lain dan `users.email`; koordinat wajib. Nomor telepon dan rekening tetap opsional seperti sebelumnya. |
| AC-AD-05.2 | Penyimpanan tentor baru membuat satu akun Tentor dan mengirim undangan aktivasi ke surel tentor. Penyimpanan ulang data tentor yang sama tidak membuat akun ganda. | ✅ | `TutorAccounts::ensureAccount` (transaksi sama, idempoten, nama/surel akun disamakan) + `sendInvitation` (broker `invitations`, berlaku 7 hari, surel dikirim setelah commit). Halaman `/aktivasi/{token}`; tombol "Kirim ulang undangan". |
| AC-AD-05.3 | Alamat dan titik lokasi domisili hanya dapat dilihat dan diubah Admin. Pengguna lain hanya melihat jarak. Data rekening hanya dapat dilihat dan diubah Admin dan Owner. | ✅ | Domisili hanya Admin; rekening Admin & Owner (audit `tutor.bank_account_changed`). |
| AC-AD-05.4 | Status tentor bernilai Aktif atau Nonaktif. Perubahan status menjadi Nonaktif wajib memuat tanggal berlaku dan alasan (Keluar, Cuti, atau Lainnya). | ✅ | `Tutors::changeStatus` + alasan Keluar/Cuti/Lainnya. |
| AC-AD-05.5 | Alasan Cuti wajib disertai tanggal kembali, dan sistem mengubah status tentor menjadi Aktif pada tanggal kembali tersebut. | ✅ | Cuti berakhir pada tanggal kembali (`Tutor::statusOn`). |
| AC-AD-05.6 | Tentor Nonaktif tidak dapat ditugaskan pada Pertemuan baru atau disahkan sebagai pengganti selama masa nonaktif. | 🟡 | Ditegakkan di pemeriksaan jadwal; pengesahan pengganti menunggu AD-16. |
| AC-AD-05.7 | Penyimpanan status Nonaktif membentuk satu Kasus Penggantian untuk setiap Pertemuan berstatus Terbit milik tentor tersebut yang tanggalnya sama dengan atau setelah tanggal berlaku, dan sebelum tanggal kembali bila ada. Kasus ditangani pada AD-17. | ✅ | Kasus dibentuk otomatis saat status disimpan dan oleh scheduler (TA5.2); sebelum tanggal kembali tidak dibentuk. |
| AC-AD-05.8 | Tentor Nonaktif tetap dapat masuk ke sistem selama jangka waktu yang ditetapkan Owner sebagai parameter, hanya untuk mengirim laporan Pertemuan yang tanggalnya sebelum tanggal berlaku status Nonaktif. | 🟡 | Parameter `inactive_tutor_access_days` (bawaan 30 hari, asumsi) + cek saat login (`TUTOR_ACCESS_ENDED`). Pembatasan "hanya kirim laporan" ⏸ menunggu modul laporan Tentor (TN-07). |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

- Tabel `tutors` (kolom `user_id` sudah ada), `tutor_status_changes`, `tutor_school_distances`.
- Domain `Tutors`, `TutorDistances`, `TutorAccounts`; halaman `/admin/tentor` (daftar + detail, status akun, kirim ulang undangan); halaman tamu `/aktivasi/{token}`.
- `tutors.email` wajib unik; kolom `invited_at`, `activated_at`.

## 5. Pekerjaan (celah terhadap revisi)

- [x] `email` wajib + unik terhadap `users.email`.
- [x] Simpan tentor baru → buat `User` peran tentor (kata sandi acak yang tidak diketahui siapa pun) dalam transaksi yang sama, idempoten (simpan ulang tidak membuat akun kedua).
- [x] Undangan aktivasi: tautan set kata sandi (Password broker Laravel) dikirim lewat Mail setelah commit; tombol "Kirim ulang undangan".
- [x] Parameter `inactive_tutor_access_days` (Owner) + cek saat login. Pembatasan rute laporan ⏸ (TN-07).

## 6. Rancangan data

`tutors.email` NOT NULL unik; `tutors.invited_at`, `tutors.activated_at` (baru).

## 7. API dan halaman

`POST /tutors` (membuat akun), `POST /tutors/{id}/invitation` (kirim ulang), halaman `/admin/tentor`. Halaman publik `/aktivasi/{token}` (set kata sandi).

## 8. Ditunda / ketergantungan

- ⏸ Kasus Penggantian saat nonaktif → AD-17.
- ⏸ Pembatasan rute laporan → TN-07.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

- [x] Simpan tentor membuat tepat satu akun; simpan ulang tidak ganda.
- [x] Undangan terkirim (Mail::fake) setelah commit; token aktivasi bekerja sekali.
- [x] Surel ganda ditolak.
- [x] Matriks akses; Owner melihat rekening, tidak melihat domisili.

## 10. Pertanyaan terbuka

- Pengiriman surel: SMTP apa yang dipakai (sementara `MAIL_MAILER=log`)?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-07 | TA-R3: surel wajib, akun + undangan aktivasi, batas akses tentor nonaktif saat login; menunggu uji |
