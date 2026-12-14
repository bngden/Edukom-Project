# PRD AD-16 — Peninjauan Izin dan Pengesahan Tentor Pengganti

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-16 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pengesahan-pengganti` |
| Task | TA5.1 |
| Status | 🟡 selesai sisi Admin 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-16 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk meninjau pengajuan izin tentor dan mengesahkan tentor pengganti pada setiap Kasus Penggantian, baik yang berasal dari izin maupun dari tentor nonaktif. Fungsi ini adalah satu-satunya tempat pengesahan perubahan pelaksana Pertemuan. Admin meninjau Pertemuan, tentor asal, penyebab, alasan dan bukti izin, calon pengganti beserta peringkat rekomendasinya, dan status kasus, lalu menolak izin, menolak calon, atau mengesahkan pengganti dengan jenis penggantian Sementara atau Tetap. Sebelum pengesahan, sistem memeriksa kelayakan calon. Admin juga dapat menetapkan pengganti secara langsung dan membatalkan izin yang sudah disetujui sebelum Pertemuan dimulai.

## 2. User story

**AD-16.1** Sebagai Admin, saya ingin melihat antrean kasus dengan izin mendesak dan Pertemuan terdekat di urutan teratas agar kasus yang paling mendesak ditangani lebih dulu.

**AD-16.2** Sebagai Admin, saya ingin meninjau alasan, bukti, dan calon pengganti beserta peringkat rekomendasinya agar keputusan saya didasarkan pada informasi yang lengkap.

**AD-16.3** Sebagai Admin, saya ingin menolak izin atau menolak calon pengganti dengan alasan dari daftar baku agar penolakan tercatat seragam.

**AD-16.4** Sebagai Admin, saya ingin mengesahkan pengganti untuk satu atau banyak kasus sekaligus setelah sistem memeriksa kelayakan calon, dengan jenis penggantian Sementara atau Tetap, agar setiap Pertemuan kembali memiliki pelaksana yang sah.

**AD-16.5** Sebagai Admin, saya ingin dapat menetapkan pengganti secara langsung dan membatalkan izin yang sudah disetujui sebelum Pertemuan dimulai agar Pertemuan tidak kosong ketika keadaan berubah.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-16.1 | Admin melihat antrean kasus dengan izin mendesak dan Pertemuan yang paling dekat waktunya di urutan teratas. | ✅ | Antrean mengurutkan mendesak lalu Pertemuan terdekat; filter status/penyebab/sekolah. |
| AC-AD-16.2 | Admin dapat menolak izin atau menolak calon pengganti dengan alasan dari daftar baku (OW-03). Penolakan izin mengembalikan Pertemuan kepada tentor asal, sedangkan penolakan calon mengembalikan kasus untuk dicarikan pengganti lain. | ✅ | Tolak izin (kembali ke tentor asal) dan tolak calon (kembali dicarikan) dengan alasan baku aktif. |
| AC-AD-16.3 | Sebelum mengesahkan, sistem memeriksa bahwa calon aktif, sudah menyatakan bersedia, tidak bentrok jadwal, memenuhi jeda antarsekolah, dan belum ditugaskan pada Pertemuan yang sama. Kasus yang gagal pemeriksaan tidak dapat disahkan. | ✅ | Pemeriksaan aktif, bersedia, bentrok, jeda antarsekolah, penugasan ganda; gagal = tidak bisa disahkan. |
| AC-AD-16.4 | Admin dapat mengesahkan banyak kasus sekaligus, dan kasus yang gagal pemeriksaan tetap menunggu beserta alasannya. | ✅ | Pengesahan massal; kasus gagal tetap menunggu dengan alasannya. |
| AC-AD-16.5 | Admin memilih jenis penggantian Sementara atau Tetap. Penggantian Tetap hanya dapat dipilih bila mencakup seluruh Pertemuan tentor asal yang tersisa pada program dan kelompok yang sama. | ✅ | Sementara/Tetap; Tetap wajib mencakup seluruh Pertemuan tersisa pada program dan kelompok yang sama, gagal bersama. |
| AC-AD-16.6 | Pengesahan memindahkan Penugasan Sah dan laporan Pertemuan kepada pengganti, serta memberi tahu tentor asal, tentor pengganti, dan pengolahan presensi. | ✅ | Penugasan Sah dipindah, tentor asal/pengganti/Admin (presensi) diberi notifikasi; laporan mengikuti pelaksana. Penerimaan di sisi Tentor menunggu TN. |
| AC-AD-16.7 | Admin dapat menetapkan pengganti secara langsung dengan mencatat kesediaan pengganti beserta catatannya. | ✅ | Penetapan langsung dengan catatan kesediaan wajib (Sementara saja). |
| AC-AD-16.8 | Admin wajib memutuskan sebelum batas waktu keputusan yang ditetapkan Owner dan menerima pengingat bila batas tersebut mendekat. | ✅ | Batas keputusan dari parameter admin_leave_decision_minutes; pengingat tunggal per kasus via scheduler tiap 5 menit. |
| AC-AD-16.9 | Admin dapat membatalkan izin yang sudah disetujui sebelum Pertemuan dimulai, dan penugasan dikembalikan kepada tentor asal bila tentor tersebut masih aktif. | ✅ | Pembatalan izin disetujui; penugasan kembali ke tentor asal, kasus baru bila nonaktif. |
| AC-AD-16.10 | Pemrosesan setelah Pertemuan dimulai hanya dapat dilakukan sebagai koreksi Admin dengan alasan dalam batas waktu yang ditetapkan. | ✅ | Setelah dimulai wajib alasan koreksi dalam batas retroactive_leave_correction_days; ditandai Koreksi. |

## 4. Kondisi kode saat ini

Tabel `leave_requests`, `replacement_cases`, `substitute_requests`, `substitute_request_items` (migration `2026_12_15_000001`). `App\Domain\Replacement\Replacements` (antrean, peringkat calon, pemeriksaan kelayakan, pengesahan massal Sementara/Tetap, tolak izin/calon, penetapan langsung, pembatalan, koreksi, pengingat). API `/api/v1/replacement-cases`, halaman `/admin/pengesahan-pengganti`. Pengajuan izin oleh Tentor dan pembentukan kasus tersedia sejak TT3.1 (TN-09, TN-10, `LeaveRequests`). Respons kesediaan oleh Tentor (TN-12) tersedia sejak TT3.3; pemilihan calon oleh Tentor tersedia sejak TT3.2 (TN-11); parameter diatur Owner (OW-05). 14 test baru; suite 917 lulus.

Pemrosesan izin mendesak oleh Owner di luar jam layanan Admin (OW-04, TO3c) memakai pemeriksaan kelayakan dan penolakan yang sama (`OwnerLeaveDecisions`).

## 5. Ketergantungan

- AD-08; ✅ OW-03 alasan penolakan; ✅ TN-09–TN-12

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
| 2026-12-13 | TA5.1 selesai sisi Admin; status AC, kondisi kode diperbarui |
