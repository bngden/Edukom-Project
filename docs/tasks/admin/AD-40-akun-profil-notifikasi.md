# PRD AD-40 — Akun, Profil, dan Notifikasi Admin

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-40 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | lintas halaman |
| Task | TA7.4 |
| Status | 🟡 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-40 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk masuk ke sistem, mengelola profil dan kata sandinya, serta menerima notifikasi atas pekerjaan yang memerlukan tindakannya. Notifikasi Admin meliputi izin dan calon pengganti yang perlu disahkan, koreksi presensi, sanggahan, laporan dan dokumen yang menunggu pemeriksaan, laporan kendala, serah terima bermasalah, keputusan Owner, dan pengingat batas waktu.

## 2. User story

**AD-40.1** Sebagai Admin, saya ingin masuk ke sistem dengan akun saya dan mengubah profil serta kata sandi agar akses saya terlindungi.

**AD-40.2** Sebagai Admin, saya ingin menerima notifikasi atas izin, koreksi, sanggahan, pemeriksaan, laporan kendala, serah terima, dan keputusan Owner beserta tautan ke halaman tindakannya agar tidak ada pekerjaan yang tertunda.

**AD-40.3** Sebagai Admin, saya ingin melihat notifikasi yang belum dan sudah dibaca agar saya mengetahui pekerjaan yang belum saya tindak lanjuti.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-40.1 | Admin masuk ke sistem dengan akun pribadinya dan dapat mengubah profil serta kata sandi. Saat ini terdapat satu akun Admin. | ⬜ |  |
| AC-AD-40.2 | Notifikasi disampaikan di dalam sistem dan memuat jenis kejadian, data terkait, waktu, serta tautan ke halaman tindakan. | ⬜ |  |
| AC-AD-40.3 | Setiap notifikasi memiliki keterangan Belum Dibaca atau Sudah Dibaca, dan Admin dapat menandai seluruhnya sudah dibaca. | ⬜ |  |
| AC-AD-40.4 | Notifikasi tidak memuat data kesehatan atau data pribadi yang tidak diperlukan, dan kegagalan penyampaiannya tidak membatalkan proses yang memicunya. | ⬜ |  |

## 4. Kondisi kode saat ini

Ganti kata sandi + panel notifikasi di layout Admin sudah ada; profil belum.

## 5. Ketergantungan

- ✅ T0.1, T0.4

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
