# PRD TN-08 — Rekap Administrasi Pribadi

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-08 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/rekap` |
| Task | TT4.3 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-11 (kelengkapan), AD-14, AD-20 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-08 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan rekap administrasi pribadi bagi Tentor berdasarkan tahun ajaran, semester, atau bulan. Rekap memuat kewajiban dokumen, dokumen terkumpul, terverifikasi, dan perlu perbaikan, tenggat dan keterlambatan, status kelengkapan administrasi per sekolah, serta rekap penugasan, absensi, nilai, portofolio, dan laporan. Tentor dapat membuka kewajiban atau Pertemuan asal dari setiap angka.

## 2. User story

**TN-08.1** Sebagai Tentor, saya ingin melihat rekap dokumen saya yang terkumpul, terverifikasi, dan perlu perbaikan dibandingkan kewajiban aktif agar saya mengetahui administrasi yang belum selesai.

**TN-08.2** Sebagai Tentor, saya ingin melihat status kelengkapan administrasi per sekolah agar saya mengetahui sekolah mana yang sudah memenuhi syarat bonus.

**TN-08.3** Sebagai Tentor, saya ingin melihat rekap penugasan, absensi, nilai, portofolio, dan laporan serta membuka data asalnya agar saya dapat memeriksa pekerjaan saya per periode.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-08.1 | Tentor hanya melihat rekap miliknya sendiri. Pertemuan sebagai pengganti masuk rekap tentor pengganti, bukan rekap tentor asal. | ✅ | `TutorRecap::for` memakai `CurrentTutor::meetings` (Penugasan Sah); diuji pengganti vs tentor asal. |
| AC-TN-08.2 | Rekap dokumen menampilkan jumlah terkumpul dan terverifikasi dibandingkan jumlah kewajiban aktif, serta keterangan keterlambatan setiap kewajiban. | ✅ | Terkumpul, terverifikasi, dan terlambat per kewajiban dari `document_obligations/submissions`. |
| AC-TN-08.3 | Tentor melihat status kelengkapan administrasi Lengkap atau Belum Lengkap per sekolah beserta dokumen yang belum terverifikasi. | ✅ | Memanggil `AdministrationCompleteness::status`; diuji sama dengan hasil AD-11. |
| AC-TN-08.4 | Tentor dapat membuka kewajiban atau Pertemuan asal dari setiap angka pada rekap. | ✅ | Tiap angka bertaut ke `/tentor/dokumen#o{id}` atau `/tentor/jadwal/{id}`. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `AdministrationCompleteness` (AD-11), `document_*`, `meeting_reports`, `attendances`, `assessment_entries`.

## 5. Pekerjaan

- [x] Domain `TutorRecap::for(Tutor, filter tahun ajaran|semester|bulan)` — dokumen, kelengkapan per sekolah, penugasan, absensi siswa, nilai, portofolio, laporan.
- [x] Pertemuan sebagai pengganti dihitung untuk pengganti.
- [x] Setiap angka bertaut ke daftar asal.

## 6. Rancangan data

Tidak ada tabel baru.

## 7. API dan halaman

- `GET /api/v1/tentor/recap?academic_year=&semester=&month=` · halaman `/tentor/rekap`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Hanya data sendiri.
- [x] Pengganti dihitung di rekap pengganti.
- [x] Kelengkapan sama dengan AD-11.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT4.3 selesai |
