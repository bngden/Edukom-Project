# PRD AD-20 — Pemantauan Presensi Harian

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-20 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/presensi-harian` |
| Task | TA6.1 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-20 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memantau presensi tentor setiap hari. Admin melihat daftar presensi dengan penyaring tanggal, sekolah, tentor, status, dan penanda; setiap presensi menampilkan sesi, sekolah, tentor, jam masuk, jam pulang, status, dan penanda seperti Terlambat atau Belum Presensi Pulang. Admin juga dapat membuka catatan percobaan presensi setiap sesi, termasuk percobaan yang ditolak beserta alasannya.

## 2. User story

**AD-20.1** Sebagai Admin, saya ingin melihat presensi harian dengan penyaring tanggal, sekolah, tentor, status, dan penanda agar masalah kehadiran dapat segera saya temukan.

**AD-20.2** Sebagai Admin, saya ingin melihat jam masuk, jam pulang, dan penanda Terlambat atau Belum Presensi Pulang setiap sesi agar saya dapat mengingatkan tentor pada hari yang sama.

**AD-20.3** Sebagai Admin, saya ingin membuka catatan percobaan presensi termasuk yang ditolak beserta alasannya agar saya dapat membantu tentor yang gagal presensi.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-20.1 | Admin melihat daftar presensi dengan penyaring tanggal, sekolah, tentor, status, dan penanda. | ⬜ |  |
| AC-AD-20.2 | Setiap presensi menampilkan sesi, sekolah, tentor, jam masuk, jam pulang, status, dan penanda seperti Terlambat atau Belum Presensi Pulang. | ⬜ |  |
| AC-AD-20.3 | Admin dapat melihat catatan percobaan presensi pada setiap sesi, termasuk yang ditolak beserta alasannya. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-08; ❌ TN-14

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
