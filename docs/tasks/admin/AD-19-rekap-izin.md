# PRD AD-19 — Pemantauan Rekap Izin dan Penggantian

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-19 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/rekap-izin` |
| Task | TA5.4 |
| Status | 🟡 selesai 2026-12-13; cetak/ekspor asinkron ⏸ AD-35 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-19 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan rekap izin dan penggantian seluruh tentor bagi Admin, yaitu jumlah izin, sesi yang digantikan, dan sesi yang menggantikan per tentor. Rekap dapat disaring berdasarkan periode, tentor, dan status, memberi penanda pada tentor yang melampaui ambang frekuensi izin tanpa sanksi, dapat diekspor, dan menjadi satu-satunya sumber angka izin dan penggantian pada rekap presensi.

## 2. User story

**AD-19.1** Sebagai Admin, saya ingin melihat jumlah izin, sesi digantikan, dan sesi menggantikan setiap tentor dengan penyaring periode, tentor, dan status agar saya dapat memantau frekuensi izin.

**AD-19.2** Sebagai Admin, saya ingin tentor yang melampaui ambang frekuensi izin diberi penanda agar saya dapat berkoordinasi dengan tentor tersebut.

**AD-19.3** Sebagai Admin, saya ingin angka rekap ini dipakai pada rekap presensi dan dapat diekspor agar angka izin dan penggantian tidak berbeda di tempat lain.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-19.1 | Admin melihat rekap per tentor dengan penyaring periode, tentor, dan status. | ✅ | Rekap per tentor (izin dihitung sekali, sesi digantikan, sesi menggantikan) dengan penyaring periode, tentor, status; API /api/v1/leave-recap dan halaman /admin/rekap-izin. |
| AC-AD-19.2 | Tentor yang melampaui ambang frekuensi izin diberi penanda tanpa sanksi. | ✅ | Penanda "Melampaui ambang" bila izin > leave_frequency_threshold; tanpa sanksi; ambang kosong = tanpa penanda. |
| AC-AD-19.3 | Rekap dapat diekspor dengan ketentuan ekspor yang sama seperti AD-35. | ✅ | Ekspor CSV memuat judul, penyaring, pengekspor, waktu; dibatasi export_row_limit (409 EXPORT_TOO_LARGE); tercatat audit. Dokumen siap cetak dan ekspor asinkron menunggu AD-35 (TA7.3). `LeaveRecap::rows` jadi sumber tunggal angka untuk rekap presensi. |

## 4. Kondisi kode saat ini

`App\Domain\Replacement\LeaveRecap` (`rows`, `threshold`, `export`), `LeaveRecapController` (API), `RekapIzinController` + `admin/rekap-izin.blade.php`. 11 test baru; suite 946 lulus. Ditunda: bentuk cetak/ekspor asinkron (AD-35).

## 5. Ketergantungan

- AD-16–AD-18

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
| 2026-12-13 | TA5.4 selesai |
