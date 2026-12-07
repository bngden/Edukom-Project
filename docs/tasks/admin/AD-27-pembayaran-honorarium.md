# PRD AD-27 — Pencatatan Pembayaran Honorarium

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-27 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/pembayaran` |
| Task | TA6.8 |
| Status | ⬜ |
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
| AC-AD-27.1 | Pembayaran hanya dapat dicatat untuk honorarium yang sudah disetujui Owner. | ⬜ |  |
| AC-AD-27.2 | Status pembayaran adalah Belum Dibayar, Dibayar Sebagian, Dibayar, dan Tertunda. Satu honorarium dapat memiliki beberapa catatan pembayaran. | ⬜ |  |
| AC-AD-27.3 | Total pembayaran tidak boleh melebihi nilai yang disetujui. | ⬜ |  |
| AC-AD-27.4 | Rekening tujuan diambil dari profil tentor. | ⬜ |  |
| AC-AD-27.5 | Admin dapat mencatat pembayaran transfer untuk banyak tentor sekaligus. | ⬜ |  |
| AC-AD-27.6 | Honorarium yang melewati tanggal rencana pembayaran dan belum dibayar ditandai Tertunda. | ⬜ |  |
| AC-AD-27.7 | Kesalahan pencatatan dibetulkan dengan membatalkan catatan pembayaran disertai alasan, bukan dengan menghapusnya. | ⬜ |  |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini.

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
