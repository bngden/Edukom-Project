# PRD TN-17 — Slip dan Status Pembayaran Honorarium

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-17 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/honorarium` |
| Task | TT5.1 |
| Status | ✅ |
| Pasangan sisi Admin/Owner | AD-25 (slip), AD-27 (pembayaran), OW-15 (masa simpan) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-17 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk melihat dan mengunduh slip honorarium miliknya serta memantau status pembayarannya. Slip memuat identitas tentor, periode, rincian setiap komponen honorarium, penyesuaian beserta alasannya, dan total honorarium; slip yang direvisi diberi penanda dan versi sebelumnya tetap dapat dilihat. Status pembayaran yang ditampilkan adalah Belum Dibayar, Dibayar Sebagian, Dibayar, atau Tertunda, dan Tentor dapat mengonfirmasi penerimaan secara opsional.

## 2. User story

**TN-17.1** Sebagai Tentor, saya ingin menerima pemberitahuan lalu melihat dan mengunduh slip honorarium saya beserta rincian komponennya agar saya mengetahui rincian penghasilan setiap periode.

**TN-17.2** Sebagai Tentor, saya ingin melihat slip yang direvisi beserta versi sebelumnya agar saya mengetahui perubahan nilai honorarium saya.

**TN-17.3** Sebagai Tentor, saya ingin melihat status pembayaran honorarium saya dan dapat mengonfirmasi penerimaan bila saya mau agar saya mengetahui kapan honorarium dibayarkan.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-17.1 | Tentor hanya dapat melihat dan mengunduh slip miliknya. Tentor nonaktif tetap dapat mengunduh slip lamanya selama masa simpan. | ✅ | `TutorPayslips::own` (404 untuk milik orang lain); tentor nonaktif memakai pengecualian `tentor.honorarium*`/`api.v1.tentor.honorarium*` pada `EnsureTutorScope`. |
| AC-TN-17.2 | Tentor menerima pemberitahuan saat slip terbit atau direvisi, dan versi sebelumnya tetap dapat dilihat. | ✅ | Versi lama tetap dapat dibuka dari halaman slip; notifikasi `payroll.slip_issued/slip_revised` mengarah ke `/tentor/honorarium`. |
| AC-TN-17.3 | Tentor melihat status pembayaran Belum Dibayar, Dibayar Sebagian, Dibayar, atau Tertunda. | ✅ | Memakai `PayrollPayments::status`; menampilkan dibayar, sisa, rencana bayar, dan rincian pembayaran. |
| AC-TN-17.4 | Konfirmasi penerimaan oleh tentor bersifat opsional dan tidak mengubah status pembayaran. | ✅ | Kolom `payroll_slips.receipt_confirmed_at`; hanya slip terbaru dan setelah ada pembayaran; status pembayaran tidak berubah. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- `payroll_slips`, `payroll_payments`, `PayrollSlips`, `PayrollPayments`.

## 5. Pekerjaan

- [x] Daftar slip + unduh (cetak HTML/PDF browser) + versi sebelumnya.
- [x] Status pembayaran per periode.
- [x] Konfirmasi penerimaan opsional.

## 6. Rancangan data

`payroll_slips`: + `receipt_confirmed_at`.

## 7. API dan halaman

- halaman `/tentor/honorarium` (+ `/tentor/honorarium/{id}`) · `GET /api/v1/tentor/payroll-slips` · `GET …/{id}` · `GET …/{id}/download` · `POST …/{id}/confirm-receipt`

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [x] Slip tentor lain 404.
- [x] Tentor nonaktif dalam masa akses dapat mengunduh.
- [x] Konfirmasi tidak mengubah status pembayaran.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
| 2026-12-13 | TT5.1 selesai |
