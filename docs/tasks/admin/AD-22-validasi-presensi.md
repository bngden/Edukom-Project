# PRD AD-22 — Validasi Presensi

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-22 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/validasi-presensi` |
| Task | TA6.3 |
| Status | 🟡 selesai sisi Admin 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-22 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memvalidasi presensi per sesi dengan mencocokkannya terhadap jadwal, izin, penggantian, dan laporan Pertemuan. Sesi yang lengkap, sesuai jadwal, terlambat masih dalam toleransi, dan tidak bertentangan dengan izin disahkan otomatis. Sesi bermasalah, yaitu terlambat melebihi toleransi, tidak sesuai jadwal, atau sesi tentor pengganti, diputuskan Admin Sah atau Tidak Sah dengan catatan, dan sesi tanpa presensi serta tanpa izin ditandai Tidak Hadir. Admin dapat mengesahkan banyak sesi sekaligus melalui penyaring, dan hanya sesi Sah yang dihitung dalam honorarium.

## 2. User story

**AD-22.1** Sebagai Admin, saya ingin sesi yang sesuai disahkan otomatis agar saya hanya menangani sesi yang bermasalah.

**AD-22.2** Sebagai Admin, saya ingin melihat presensi per sesi bersama jadwal, penanda, dan hasil laporan Pertemuan sebagai pembanding agar keputusan saya akurat.

**AD-22.3** Sebagai Admin, saya ingin memutuskan sesi yang perlu klarifikasi, tidak sesuai jadwal, atau sesi pengganti sebagai Sah atau Tidak Sah dengan catatan agar hanya kehadiran yang benar yang dibayar.

**AD-22.4** Sebagai Admin, saya ingin mengesahkan banyak sesi sekaligus melalui penyaring agar validasi akhir periode tidak memakan waktu lama.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-22.1 | Admin melihat presensi per sesi beserta status, penanda, jadwal, tentor, sekolah, jam masuk, jam pulang, dan hasil laporan Pertemuan sebagai pembanding. | ✅ | Halaman detail memuat jam presensi, catatan percobaan, laporan Pertemuan terbaru, alasan terlambat, dan formulir keputusan. |
| AC-AD-22.2 | Sesi yang presensinya lengkap, sesuai jadwal, terlambat masih dalam toleransi, dan tidak bertentangan dengan izin disahkan otomatis. Sesi tentor pengganti diputuskan Admin. | ✅ | `AttendanceValidation::run` mengesahkan otomatis presensi lengkap, sesuai jadwal, terlambat dalam toleransi, bukan pengganti, tanpa pertentangan izin. |
| AC-AD-22.3 | Sesi yang terlambat melebihi toleransi berstatus Perlu Klarifikasi. Setelah tentor mengisi alasan, Admin menetapkan Sah atau Tidak Sah dengan catatan. | ✅ | Terlambat melebihi toleransi → Perlu Klarifikasi; keputusan Admin ditahan (409 CLARIFICATION_PENDING) sampai alasan dari tentor ada (TN-14 ditunda). |
| AC-AD-22.4 | Presensi yang tidak sesuai jadwal atau penugasan diberi penanda Tidak Sesuai Jadwal dan hanya dapat disahkan Admin dengan alasan. | ✅ | Tidak sesuai jadwal dan sesi pengganti tidak disahkan otomatis; Admin memutuskan manual dengan catatan wajib. |
| AC-AD-22.5 | Sesi tanpa presensi dan tanpa izin ditandai Tidak Hadir dan tidak dibayarkan, tanpa sanksi atau potongan. | ✅ | `markAbsent` (scheduler 15 menit) menandai Tidak Hadir setelah `absent_marking_time` bila tanpa presensi dan tanpa izin; tanpa sanksi. |
| AC-AD-22.6 | Admin hanya dapat mengubah status dan catatan, tidak dapat mengubah jam atau lokasi presensi, dan setiap perubahan wajib disertai catatan. | ✅ | Keputusan hanya mengubah status dan catatan; jam dan lokasi tidak disentuh; tercatat di audit `attendance.decided`. |
| AC-AD-22.7 | Admin dapat mengesahkan sekaligus seluruh sesi yang sesuai melalui penyaring, dan satu sesi tidak dapat divalidasi oleh dua pengguna bersamaan. | ✅ | Pengesahan massal (`bulk-decide`, penetapan massal di halaman) dengan penyaring; `expected_status` mencegah timpa keputusan (409). |

## 4. Kondisi kode saat ini

Migration `2026_12_16_000003` (late_reason, status_note, decided_via/by/at), `App\Domain\Attendance\AttendanceValidation` (`run`, `markAbsent`, `decide`, `isAutoEligible`, `reportFor`), endpoint `auto-validate`/`decide`/`bulk-decide`, halaman presensi (sahkan otomatis, massal, keputusan), scheduler `edukom:attendance-validation`. Ditunda (D8): pengisian alasan terlambat oleh Tentor (TN-14). 15 test baru; suite 980 lulus.

## 5. Ketergantungan

- AD-20, AD-16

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
| 2026-12-13 | TA6.3 selesai sisi Admin |
