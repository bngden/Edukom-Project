# PRD AD-23 — Rekap Presensi dan Penutupan Periode

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-23 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/periode-rekap` |
| Task | TA6.4 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-23 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk melihat rekap presensi per tentor dan menutup periode penggajian. Rekap memuat jumlah sesi terjadwal, sah, tidak sah, tidak hadir, dibatalkan, dan belum diputuskan, serta angka izin dan penggantian dari AD-19, dan dapat disaring serta diekspor. Penutupan periode hanya dapat dilakukan bila tidak ada lagi sesi, izin, atau koreksi yang belum diputuskan; setelah ditutup, data presensi periode tersebut terkunci. Admin dapat membuka kembali periode dengan alasan selama Owner belum menyetujui honorarium periode tersebut.

## 2. User story

**AD-23.1** Sebagai Admin, saya ingin melihat rekap presensi per tentor sepanjang periode dan mengekspornya agar saya dapat memantau kelengkapan validasi.

**AD-23.2** Sebagai Admin, saya ingin sistem menolak penutupan periode selama masih ada sesi, izin, atau koreksi yang belum diputuskan agar perhitungan honorarium memakai data yang final.

**AD-23.3** Sebagai Admin, saya ingin data presensi terkunci setelah periode ditutup agar hasil periode tidak berubah tanpa proses yang tercatat.

**AD-23.4** Sebagai Admin, saya ingin membuka kembali periode dengan alasan sebelum Owner menyetujui honorarium agar kekeliruan masih dapat diperbaiki.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-23.1 | Rekap dapat disaring berdasarkan tentor, sekolah, dan status, serta dapat diekspor dengan ketentuan ekspor yang sama seperti AD-35. | ⬜ |  |
| AC-AD-23.2 | Penutupan periode ditolak bila masih ada sesi yang perlu klarifikasi, izin yang belum diputuskan, atau koreksi presensi yang belum diputuskan. | ⬜ |  |
| AC-AD-23.3 | Sesi yang belum presensi pulang tanpa koreksi yang diterima menjadi tidak sah saat periode ditutup. | ⬜ |  |
| AC-AD-23.4 | Setelah ditutup, data presensi periode tersebut tidak dapat diubah. | ⬜ |  |
| AC-AD-23.5 | Admin dapat membuka kembali periode dengan alasan selama Owner belum menyetujui honorarium periode tersebut. | ⬜ |  |
| AC-AD-23.6 | Tentor nonaktif tetap tampil pada rekap bila memiliki sesi sah pada periode tersebut. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

## 5. Ketergantungan

- AD-22, AD-19; ✅ T0.5 PayrollPeriod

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
