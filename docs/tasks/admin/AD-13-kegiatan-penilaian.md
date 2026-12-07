# PRD AD-13 — Pengelolaan Kegiatan Penilaian

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-13 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/kegiatan-penilaian` |
| Task | TA4.2 |
| Status | ⬜ |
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
| AC-AD-13.1 | Kegiatan penilaian hanya dapat dikaitkan dengan program pada kesepakatan jadwal berstatus Lengkap dan Pertemuan yang termasuk dalam program tersebut. | ⬜ |  |
| AC-AD-13.2 | Siswa sasaran adalah anggota kelompok yang aktif pada tanggal Pertemuan. | ⬜ |  |
| AC-AD-13.3 | Kegiatan berpenanda wajib mengharuskan tentor mengisi nilai atau portofolio sebelum laporan Pertemuan dikirim. | ⬜ |  |
| AC-AD-13.4 | Kegiatan yang sudah memiliki catatan nilai atau portofolio tidak dapat dihapus dan hanya dapat dinonaktifkan. | ⬜ |  |
| AC-AD-13.5 | Perubahan kegiatan penilaian tercatat dan memberi penanda Perlu Ditinjau pada Pertemuan terdampak pada Daftar Tindak Lanjut (AD-15). | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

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
