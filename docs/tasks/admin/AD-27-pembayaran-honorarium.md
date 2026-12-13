# PRD AD-27 — Pencatatan Pembayaran Honorarium

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-27 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pembayaran` |
| Task | TA6.8 |
| Status | 🟡 selesai sisi Admin 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-27 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk mencatat pembayaran honorarium yang sudah disetujui Owner. Data pembayaran memuat tentor, periode, tanggal pembayaran, nominal, cara pembayaran (tunai atau transfer), rekening tujuan dari profil tentor, dan bukti pembayaran. Satu honorarium dapat dibayar beberapa kali tanpa melebihi nilai yang disetujui, pembayaran transfer dapat dicatat sekaligus untuk banyak tentor, dan kesalahan pencatatan dibetulkan dengan pembatalan beralasan. Data pembayaran dapat diekspor sebagai bahan pencatatan keuangan.

## 2. User story

**AD-27.1** Sebagai Admin, saya ingin mencatat pembayaran honorarium yang sudah disetujui beserta tanggal, nominal, cara, rekening, dan bukti agar status pembayaran selalu terkini.

**AD-27.2** Sebagai Admin, saya ingin mencatat pembayaran sebagian dan pembayaran transfer untuk banyak tentor sekaligus agar pencatatan pembayaran cepat dan sesuai kenyataan.

**AD-27.3** Sebagai Admin, saya ingin membatalkan catatan pembayaran yang keliru dengan alasan agar kesalahan diperbaiki tanpa menghapus jejaknya.

**AD-27.4** Sebagai Admin, saya ingin mengekspor data pembayaran agar dapat dipakai dalam pencatatan keuangan di luar sistem.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-27.1 | Pembayaran hanya dapat dicatat untuk honorarium yang sudah disetujui Owner. | ✅ | Pembayaran hanya untuk honorarium berstatus Disetujui; 409 `PAYROLL_NOT_APPROVED`. Persetujuan Owner ⏸ OW-07 (keputusan disediakan di domain). |
| AC-AD-27.2 | Status pembayaran adalah Belum Dibayar, Dibayar Sebagian, Dibayar, dan Tertunda. Satu honorarium dapat memiliki beberapa catatan pembayaran. | ✅ | Status Belum Dibayar, Dibayar Sebagian, Dibayar, Tertunda; beberapa catatan per honorarium. |
| AC-AD-27.3 | Total pembayaran tidak boleh melebihi nilai yang disetujui. | ✅ | Total pembayaran aktif tidak boleh melebihi total slip terbaru; 409 `PAYMENT_EXCEEDS_APPROVED`. |
| AC-AD-27.4 | Rekening tujuan diambil dari profil tentor. | ✅ | Transfer mengambil rekening dari profil tentor (disalin ke catatan); rekening tidak lengkap ditolak `BANK_ACCOUNT_MISSING`. |
| AC-AD-27.5 | Admin dapat mencatat pembayaran transfer untuk banyak tentor sekaligus. | ✅ | Transfer massal banyak tentor dalam satu transaksi dengan referensi batch; semua atau tidak sama sekali. |
| AC-AD-27.6 | Honorarium yang melewati tanggal rencana pembayaran dan belum dibayar ditandai Tertunda. | ✅ | Tanggal rencana pembayaran per periode; lewat tanggal dan belum lunas = Tertunda. |
| AC-AD-27.7 | Kesalahan pencatatan dibetulkan dengan membatalkan catatan pembayaran disertai alasan, bukan dengan menghapusnya. | ✅ | Pembatalan dengan alasan wajib; catatan tetap tersimpan dan tidak dihitung. Ekspor CSV tersedia. |

## 4. Kondisi kode saat ini

Migration `2026_12_16_000008` (`payroll_payments`, `payroll_periods.planned_pay_on`), `App\Domain\Payroll\PayrollPayments` (`record`, `bulkTransfer`, `void`, `plan`, `summary`, `export`), `/api/v1/payroll-payments*`, halaman `/admin/pembayaran`. 13 test baru; suite 1021 lulus.

## 5. Ketergantungan

- AD-25 (disetujui OW-07)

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
| 2026-12-13 | TA6.8 selesai sisi Admin |
