# PRD AD-26 — Penanganan Sanggahan Honorarium

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-26 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/sanggahan` |
| Task | TA6.7 |
| Status | 🟡 selesai sisi Admin 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-26 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk menanggapi sanggahan honorarium yang diajukan tentor setelah slip terbit. Admin menerima pemberitahuan sanggahan baru dan meninjau periode, hal yang disanggah (jumlah sesi, besaran, jarak, bonus, atau penyesuaian), alasan, dan bukti. Admin dapat meminta informasi tambahan, menolak dengan catatan, atau menerima sanggahan; sanggahan yang diterima diajukan sebagai usulan penyesuaian kepada Owner (OW-08) dan dicatat pada periode berjalan.

## 2. User story

**AD-26.1** Sebagai Admin, saya ingin menerima pemberitahuan dan meninjau sanggahan beserta hal yang disanggah, alasan, dan bukti agar sanggahan ditanggapi dalam batas waktu.

**AD-26.2** Sebagai Admin, saya ingin meminta informasi tambahan atau menolak sanggahan dengan catatan agar tentor mengetahui tanggapan saya.

**AD-26.3** Sebagai Admin, saya ingin mengajukan sanggahan yang diterima sebagai usulan penyesuaian kepada Owner agar perubahan nilai honorarium diputuskan oleh pihak yang berwenang.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-26.1 | Admin menerima pemberitahuan sanggahan baru dan menanggapinya dalam batas waktu yang ditetapkan. | ✅ | Sanggahan baru memberi notifikasi Admin; batas tanggapan `objection_admin_response_workdays` hari kerja, ditandai lewat batas dan dapat difilter. Pengajuan oleh Tentor ⏸ TN-16 (fungsi `submit` tersedia). |
| AC-AD-26.2 | Admin dapat meminta informasi tambahan, menerima, atau menolak sanggahan dengan catatan. | ✅ | Admin meminta informasi tambahan, menolak, atau menerima; catatan wajib; tentor dinotifikasi. |
| AC-AD-26.3 | Sanggahan yang diterima diajukan sebagai usulan penyesuaian kepada Owner (OW-08). | ✅ | Sanggahan diterima menjadi usulan penyesuaian (nominal bertanda wajib) dan Owner dinotifikasi. Keputusan Owner ⏸ OW-08 (`ownerDecide` tersedia). |
| AC-AD-26.4 | Periode yang sudah disetujui tidak dibuka kembali, dan penyesuaian dicatat pada periode berjalan. | ✅ | Periode Disetujui tidak dibuka; penyesuaian dicatat pada periode berjalan yang belum disetujui setelah Owner menyetujui. |

## 4. Kondisi kode saat ini

Migration `2026_12_16_000007` (`payroll_objections`), `App\Domain\Payroll\PayrollObjections` (`submit`, `provideInfo`, `respond`, `ownerDecide`, `runningPeriod`), `/api/v1/payroll-objections*`, halaman `/admin/sanggahan`. 11 test baru; suite 1014 lulus.

## 5. Ketergantungan

- AD-25; ❌ TN-16, OW-08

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
| 2026-12-13 | TA6.7 selesai sisi Admin |
