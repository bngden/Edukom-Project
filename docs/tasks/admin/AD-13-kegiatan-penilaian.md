# PRD AD-13 — Pengelolaan Kegiatan Penilaian

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-13 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/kegiatan-penilaian` |
| Task | TA4.2 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-13 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk menetapkan kegiatan penilaian, yaitu kegiatan pembelajaran yang dinilai atau menghasilkan portofolio. Data kegiatan penilaian memuat nama kegiatan, program, jenis penilaian (nilai, portofolio, atau keduanya), Pertemuan atau rentang tanggal pelaksanaan, penanda wajib atau opsional, dan status. Siswa sasaran adalah anggota kelompok yang aktif pada tanggal Pertemuan, dan kegiatan wajib harus diisi tentor sebelum laporan dikirim.

## 2. User story

**AD-13.1** Sebagai Admin, saya ingin menetapkan kegiatan penilaian beserta program, jenis penilaian, dan Pertemuan pelaksanaannya agar tentor mencatat nilai dan portofolio berdasarkan acuan yang sama.

**AD-13.2** Sebagai Admin, saya ingin menandai kegiatan sebagai wajib atau opsional agar penilaian penting tidak terlewat saat tentor mengirim laporan.

**AD-13.3** Sebagai Admin, saya ingin menonaktifkan kegiatan yang sudah memiliki catatan nilai tanpa menghapusnya agar nilai siswa yang sudah tercatat tetap tersimpan.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-13.1 | Kegiatan penilaian hanya dapat dikaitkan dengan program pada kesepakatan jadwal berstatus Lengkap dan Pertemuan yang termasuk dalam program tersebut. | ✅ | `AssessmentActivities::create` memeriksa program ada pada kesepakatan Lengkap sekolah dan Pertemuan sesuai sekolah+program. |
| AC-AD-13.2 | Siswa sasaran adalah anggota kelompok yang aktif pada tanggal Pertemuan. | ✅ | `targetStudents`: anggota kelompok aktif pada tanggal Pertemuan (`GroupMembership::applyActiveOn`). |
| AC-AD-13.3 | Kegiatan berpenanda wajib mengharuskan tentor mengisi nilai atau portofolio sebelum laporan Pertemuan dikirim. | 🟡 | `missingRequired(Meeting)` siap dipakai pengiriman laporan; pemanggilan oleh tentor ⏸ TN-07. |
| AC-AD-13.4 | Kegiatan yang sudah memiliki catatan nilai atau portofolio tidak dapat dihapus dan hanya dapat dinonaktifkan. | ✅ | Hapus selalu 409 `ACTIVITY_NOT_DELETABLE`; hanya dinonaktifkan/diaktifkan. |
| AC-AD-13.5 | Perubahan kegiatan penilaian tercatat dan memberi penanda Perlu Ditinjau pada Pertemuan terdampak pada Daftar Tindak Lanjut (AD-15). | ✅ | Audit `assessment_activity.*` dan penanda Perlu Ditinjau (penyebab `assessment`) pada Pertemuan Terbit terdampak. |

## 4. Kondisi kode saat ini

TA4.2 (2026-12-13): `App\Domain\Administration\AssessmentActivities`, tabel `assessment_activities`, `assessment_activity_meetings`, `assessment_entries` (diisi tentor TN-07); API `/api/v1/assessment-activities`; halaman `/admin/kegiatan-penilaian`; penyebab tindak lanjut baru `assessment`.

## 5. Ketergantungan

- AD-04, AD-07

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
| 2026-12-13 | TA4.2: AC-13.1, 13.2, 13.4, 13.5 ✅; 13.3 🟡 (pemeriksaan sisi tentor menunggu TN-07) |
