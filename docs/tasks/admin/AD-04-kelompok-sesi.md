# PRD AD-04 — Pembagian Kelompok dan Perencanaan Sesi

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-04 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/kelompok` |
| Task | TA-R4 (masukan), TA-R7 (penanda) |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-04 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk membentuk kelompok belajar satu sekolah pada satu tahun ajaran. Admin mengisi jumlah laptop per kelompok, jumlah siswa per laptop, batas jumlah siswa per kelompok, jumlah tentor yang bertugas di sekolah, dan jumlah tentor per sesi. Sistem mengizinkan penggabungan beberapa kelas menjadi satu kelompok dan pembagian satu kelas menjadi beberapa kelompok. Sistem mengusulkan pembagian anggota, jumlah sesi per pekan, dan jumlah hari pelaksanaan per pekan, lalu Admin menyesuaikan anggota setiap kelompok. Sistem menampilkan siswa yang belum ditempatkan, siswa yang berada di lebih dari satu kelompok, dan kelompok yang jumlah siswanya melebihi batas.

Kelompok berstatus Draf atau Final. Sistem menolak penetapan Final selama salah satu dari tiga kondisi tersebut masih ada. Jika jumlah sesi per pekan tidak dapat dipenuhi, sistem menampilkan jumlah tentor atau laptop yang kurang. Usulan sesi tidak membentuk jadwal. Perubahan anggota kelompok Final wajib memuat tanggal berlaku, tidak mengubah laporan Pertemuan yang sudah dikirim, dan memberi penanda Perlu Ditinjau pada Pertemuan kelompok tersebut yang tanggalnya sama dengan atau setelah tanggal berlaku.

## 2. User story

**AD-04.1** Sebagai Admin, saya ingin mengisi data dasar pembagian kelompok dan memperoleh usulan pembagian anggota agar kelompok tersusun merata sesuai jumlah laptop dan batas jumlah siswa.

**AD-04.2** Sebagai Admin, saya ingin menggabungkan beberapa kelas menjadi satu kelompok atau membagi satu kelas menjadi beberapa kelompok, lalu menyesuaikan anggota setiap kelompok, agar pembagian sesuai keadaan sekolah.

**AD-04.3** Sebagai Admin, saya ingin melihat siswa yang belum ditempatkan, siswa yang berada di lebih dari satu kelompok, dan kelompok yang melebihi batas jumlah siswa agar pembagian benar sebelum ditetapkan.

**AD-04.4** Sebagai Admin, saya ingin menyimpan pembagian sebagai Draf lalu menetapkannya Final bila sudah benar agar hanya kelompok berstatus Final yang dipakai pada kesepakatan jadwal.

**AD-04.5** Sebagai Admin, saya ingin memperoleh usulan jumlah sesi per pekan dan jumlah hari pelaksanaan per pekan beserta jumlah tentor atau laptop yang kurang agar kesepakatan jadwal dengan sekolah memiliki dasar yang jelas.

**AD-04.6** Sebagai Admin, saya ingin mengubah anggota kelompok Final dengan tanggal berlaku agar perubahan anggota tercatat tanpa mengubah laporan yang sudah dikirim.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-04.1 | Admin mengisi jumlah laptop per kelompok, jumlah siswa per laptop, batas jumlah siswa per kelompok, jumlah tentor yang bertugas di sekolah, dan jumlah tentor per sesi. Sistem mengusulkan pembagian anggota, jumlah sesi per pekan, dan jumlah hari pelaksanaan per pekan. | 🟡 | Masukan L, S, B ada; "jumlah tentor bertugas di sekolah" dan "tentor per sesi" ada di rencana sesi; jam sekolah tidak lagi masukan (diambil dari kalender). |
| AC-AD-04.2 | Sistem mengizinkan penggabungan beberapa kelas menjadi satu kelompok dan pembagian satu kelas menjadi beberapa kelompok. Admin menyesuaikan anggota setiap kelompok. | ✅ | Gabung/pecah kelas, sesuaikan anggota. |
| AC-AD-04.3 | Sistem menampilkan siswa yang belum ditempatkan, siswa yang berada di lebih dari satu kelompok, dan kelompok yang jumlah siswanya melebihi batas. | ✅ | Belum ditempatkan, ganda, melebihi batas. |
| AC-AD-04.4 | Kelompok berstatus Draf atau Final. Sistem menolak penetapan Final selama salah satu dari tiga kondisi pada AC-AD-04.3 masih ada. Kelompok berstatus Draf tidak dapat dipakai pada kesepakatan jadwal. | ✅ | Draf/Final + tolak Final bila masih ada masalah; baris kesepakatan menolak kelompok Draf (TA-R4). |
| AC-AD-04.5 | Jika jumlah sesi per pekan tidak dapat dipenuhi, sistem menampilkan jumlah tentor atau laptop yang kurang. | ✅ | `GroupMath::sessionPlan` + sumber daya kurang. |
| AC-AD-04.6 | Usulan sesi tidak membentuk jadwal. | ✅ | Rencana sesi tidak membentuk jadwal. |
| AC-AD-04.7 | Perubahan anggota kelompok Final wajib memuat tanggal berlaku, tidak mengubah laporan Pertemuan yang sudah dikirim, dan memberi penanda Perlu Ditinjau pada Pertemuan kelompok tersebut yang tanggalnya sama dengan atau setelah tanggal berlaku, pada Daftar Tindak Lanjut (AD-15). | ✅ | Tanggal berlaku ✅; `GroupMemberships::change` → Pertemuan kelompok asal dan tujuan sejak tanggal berlaku ditandai (cause `group_membership`). |

## 4. Kondisi kode saat ini (branch `feat/ui-admin`)

- Tabel `group_divisions`, `group_division_classes`, `learning_groups`, `group_memberships`, `session_plans`.
- Domain `app/Domain/Grouping/*`; halaman `/admin/kelompok`. Test `GroupTest` lulus 24/24 (2026-12-01).

## 5. Pekerjaan (celah terhadap revisi)

- [ ] Satukan masukan sesuai AC-AD-04.1 (jumlah tentor bertugas + tentor per sesi) di form pembagian; jam sekolah dibaca dari kalender (AD-06).
- [x] Kesepakatan hanya menerima kelompok Final (TA-R4).
- [ ] Perubahan anggota Final memberi penanda Perlu Ditinjau (TA-R7).

## 6. Rancangan data

Tetap. Tambah `group_divisions.tutors_on_duty`, `tutors_per_session` bila dipindah dari `session_plans`.

## 7. API dan halaman

Rute `/group-divisions…` dan `/session-plan` tetap. Halaman `/admin/kelompok`.

## 8. Ditunda / ketergantungan

- ⏸ Penanda Perlu Ditinjau → TA-R7.

## 9. Test wajib

Selain test per AC di bawah, setiap endpoint diuji dengan dataset peran (`all_roles_except_owner_admin` dsb.).

- [ ] Contoh SRS lama 04.2, 04.3, 04.10 tetap lulus.
- [x] Kelompok Draf ditolak pada kesepakatan.
- [ ] Matriks akses.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-07 | TA-R4: kesepakatan hanya menerima kelompok Final. Masukan AD-04.1 (tentor bertugas, tentor per sesi) tetap di rencana sesi; jam sekolah sudah dibaca dari kalender — tidak diubah |
| 2026-12-08 | TA-R7: penanda Perlu Ditinjau ke Daftar Tindak Lanjut |
