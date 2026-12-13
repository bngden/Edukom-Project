# PRD TN-13 — Riwayat Izin dan Penggantian

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-13 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/izin` |
| Task | TT3.4 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-19 (rekap izin) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-13 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan riwayat izin dan penggantian bagi Tentor, yaitu daftar izin yang pernah diajukan, Pertemuan yang digantikan tentor lain, dan Pertemuan yang ia gantikan. Riwayat menampilkan Pertemuan, alasan, status pengajuan, dan tentor pengganti atau tentor yang digantikan, dan Tentor menerima pemberitahuan pada setiap perubahan status pengajuannya.

## 2. User story

**TN-13.1** Sebagai Tentor, saya ingin melihat riwayat izin saya, Pertemuan yang digantikan, dan Pertemuan yang saya gantikan beserta statusnya agar saya mengetahui catatan izin dan penggantian saya.

**TN-13.2** Sebagai Tentor, saya ingin menerima pemberitahuan setiap kali status pengajuan izin saya berubah agar saya tidak perlu menanyakannya kepada Admin.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-13.1 | Tentor hanya melihat riwayat miliknya sendiri. | ✅ | `LeaveHistory::for(Tutor)` hanya membaca data tentor sendiri (diuji). |
| AC-TN-13.2 | Riwayat menampilkan Pertemuan, alasan, status pengajuan, dan tentor pengganti atau tentor yang digantikan. | ✅ | Tiga bagian: izin saya, digantikan, menggantikan; halaman `/tentor/izin/riwayat`. |
| AC-TN-13.3 | Tentor menerima pemberitahuan pada setiap perubahan status pengajuan izinnya. | ✅ | Pemohon diberi tahu: calon bersedia/menolak/kedaluwarsa, disahkan, ditolak, dibatalkan, diteruskan ke Owner, hasil keputusan Owner. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `LeaveRecap`, `replacement_cases`, `leave_requests`.

## 5. Pekerjaan

- [x] Riwayat tiga tab: izin saya, Pertemuan saya yang digantikan, Pertemuan yang saya gantikan.
- [x] Notifikasi setiap perubahan status pengajuan.

## 6. Rancangan data

Tidak ada tabel baru.

## 7. API dan halaman

- `GET /api/v1/tentor/leave-history` · halaman `/tentor/izin` (tab Riwayat)

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Hanya data sendiri.
- [x] Notifikasi pada setiap perubahan status.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT3.4 selesai |
