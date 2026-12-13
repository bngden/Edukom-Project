# PRD AD-24 — Perhitungan Honorarium

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-24 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/honorarium` |
| Task | TA6.5 |
| Status | ✅ selesai 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-24 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk menghitung honorarium seluruh tentor pada periode yang sudah ditutup. Perhitungan hanya memakai sesi yang sah dan komponen honorarium yang ditetapkan Owner (OW-01), yaitu uang kehadiran, honor mengajar, uang transportasi berdasarkan jarak, uang bonus kelengkapan administrasi, dan komponen lain yang aktif. Admin melihat rincian per tentor dan per komponen, menambahkan penyesuaian dengan alasan, melihat peringatan nilai tidak lazim, dan menghitung ulang selama honorarium belum diajukan kepada Owner. Setiap angka dapat ditelusuri sampai ke sesi, sekolah, besaran, dan jarak yang dipakai.

## 2. User story

**AD-24.1** Sebagai Admin, saya ingin sistem menghitung honorarium seluruh tentor secara otomatis dari sesi sah dan komponen yang berlaku agar tidak ada lagi perhitungan manual.

**AD-24.2** Sebagai Admin, saya ingin melihat rincian per tentor dan per komponen yang dapat ditelusuri sampai ke sesi, sekolah, besaran, dan jarak agar setiap angka dapat saya pertanggungjawabkan.

**AD-24.3** Sebagai Admin, saya ingin menambahkan penyesuaian pada tentor tertentu dengan alasan wajib agar kondisi khusus dapat diperhitungkan secara tercatat.

**AD-24.4** Sebagai Admin, saya ingin melihat peringatan bila honorarium bernilai nol atau berbeda jauh dari periode sebelumnya dan dapat menghitung ulang sebelum diajukan agar kekeliruan terdeteksi sebelum sampai ke Owner.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-24.1 | Perhitungan hanya dapat dijalankan pada periode yang sudah ditutup dan hanya menghitung sesi sah. | ✅ | `PayrollCalculation::calculate` hanya pada periode Ditutup (409 PERIOD_NOT_CLOSED) dan hanya sesi Sah. |
| AC-AD-24.2 | Setiap komponen dihitung sesuai dasar perhitungan dan besaran yang berlaku pada tanggal sesi. | ✅ | Komponen dihitung per dasar (per sesi, per kunjungan sekolah, per sekolah per periode) dengan tarif/tier pada tanggal sesi; teruji perubahan tarif sesudah tanggal sesi. |
| AC-AD-24.3 | Untuk tentor pengganti, uang transportasi memakai jarak domisili tentor pengganti. Bonus hanya diberikan untuk sekolah yang menjadi penugasan tentor tersebut. | ✅ | Transport memakai jarak domisili tentor presensi (pengganti memakai jaraknya sendiri); bonus melewati sesi pengganti. |
| AC-AD-24.4 | Bila jarak belum tersedia, perhitungan diberi penanda dan belum dapat difinalkan sampai Admin mengisi jarak dengan alasan. | ✅ | Jarak kosong menghasilkan baris bertanda `missing_distance`, `can_finalize=false`; Admin mengisi jarak dengan alasan wajib lalu perhitungan diulang. |
| AC-AD-24.5 | Admin dapat menambah penyesuaian pada tentor tertentu dengan alasan wajib. Total honorarium tidak boleh bernilai negatif. | ✅ | Penyesuaian bertanda dengan alasan wajib, nominal bukan nol, total tidak boleh negatif; dipertahankan saat hitung ulang. |
| AC-AD-24.6 | Sistem menampilkan peringatan bila honorarium tentor bernilai nol atau berbeda jauh dari periode sebelumnya. Peringatan tidak menghalangi pengajuan. | ✅ | Peringatan honorarium nol dan selisih melebihi `unusual_honorarium_threshold_percent` dari periode sebelumnya; tidak menghalangi. |
| AC-AD-24.7 | Admin dapat menghitung ulang selama honorarium belum diajukan kepada Owner. Setiap angka dapat ditelusuri sampai ke sesi, sekolah, besaran, dan jarak yang dipakai. | ✅ | Hitung ulang selama belum diajukan (409 PAYROLL_SUBMITTED); rincian tentor menelusuri sesi, sekolah, besaran, jarak. |

## 4. Kondisi kode saat ini

Migration `2026_12_16_000005` (payroll_runs, payroll_lines, payroll_adjustments), `App\Domain\Payroll\PayrollCalculation` (`calculate`, `fillDistance`, `adjust`, `summary`, `detail`), `/api/v1/payroll*`, halaman `/admin/honorarium`. 14 test baru; suite 998 lulus. Pengajuan ke Owner dan slip menyusul di TA6.6 (AD-25).

## 5. Ketergantungan

- AD-23, AD-11; ✅ T1.2–T1.3 HonorRates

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
| 2026-12-13 | TA6.5 selesai |
