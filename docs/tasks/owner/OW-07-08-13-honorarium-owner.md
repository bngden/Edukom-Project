# PRD OW-07, OW-08, OW-13 — Persetujuan Honorarium, Keputusan Penyesuaian, Pemantauan Pembayaran

| Atribut | Nilai |
|---|---|
| Kode SRS | OW-07, OW-08, OW-13 (revisi 2026-12-07) |
| Peran | Owner |
| Menu | `/owner/honorarium` (Honorarium), `/owner/penyesuaian` (Penyesuaian Honor), `/owner/pembayaran` (Pembayaran Honor) |
| Task | TO3d |
| Status | 🟡 sebagian (lihat § 3 dan § 5) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § OW-07, OW-08, OW-13 |
| Pasangan | AD-24/25 (pengajuan Admin), AD-26 (sanggahan), AD-27 (pembayaran), TN-17 (slip Tentor) |

## 1. Tujuan

Owner mengesahkan honorarium satu periode sebelum slip terbit, memutuskan usulan penyesuaian hasil sanggahan, dan memantau pembayaran tanpa dapat mengubahnya.

## 2. Acceptance criteria dan status

| Kode | Kriteria | Status | Implementasi |
|---|---|---|---|
| AC-OW-07.1 | Pemberitahuan pengajuan, ringkasan, rincian per tentor, penyesuaian, peringatan, penelusuran ke presensi. | ✅ | Notifikasi `payroll.submitted` kini bertaut ke `/owner/honorarium/{Y-m}`. Halaman ringkasan memakai `PayrollCalculation::summary`; rincian tentor menampilkan baris, jarak, dan status/jam presensi pertemuan terkait. |
| AC-OW-07.2 | Setuju atau tolak; tolak wajib alasan dan mengembalikan ke Admin. | ✅ | `PayrollSubmission::decide` (sudah ada dari AD-25) dipanggil dari halaman Owner. |
| AC-OW-07.3 | Keputusan per tentor; sisanya tetap menunggu. | ⬜ ditunda | Butuh status persetujuan per tentor (data baru). Menunggu konfirmasi pemilik produk, lihat § 5. |
| AC-OW-07.4 | Owner tidak mengubah nilai. | ✅ | Halaman Owner hanya baca; tidak ada form nilai. |
| AC-OW-07.5 | Slip terbit setelah setuju. | ✅ | `PayrollSlips::issueAll` dalam `decide`. |
| AC-OW-07.6 | Batalkan persetujuan selama belum ada pembayaran; slip ditarik. | ⬜ ditunda | Slip belum punya status ditarik; lihat § 5. |
| AC-OW-07.7 | Pengingat bila belum diputuskan melewati batas; tidak dapat didelegasikan. | ✅ | Parameter `owner_approval_reminder_days` (bawaan 2). `PayrollSubmission::sendReminders`, terjadwal tiap jam, satu kali per pengajuan (`payroll_runs.reminded_at`, direset saat diajukan ulang). Hanya peran Owner yang dapat memutuskan. |
| AC-OW-08.1 | Melihat usulan beserta sanggahan, bukti, tanggapan Admin, tentor, periode. | ✅ | `/owner/penyesuaian` (tab Menunggu keputusan / Sudah diputuskan) dan detail. |
| AC-OW-08.2 | Setuju atau tolak dengan alasan. | ✅ | `PayrollObjections::ownerDecide`; alasan wajib di halaman. |
| AC-OW-08.3 | Penambahan pada periode berjalan, pengurangan pada periode berikutnya. | ✅ (sudah ada) | `target_period_id` ditetapkan pada tanggapan Admin (AD-26). Halaman Owner menampilkan periode tujuan. |
| AC-OW-08.4 | Periode yang disetujui tidak dibuka kembali; penyesuaian tampil pada slip periode berjalan. | ✅ (sudah ada) | Penyesuaian tercatat di periode tujuan. |
| AC-OW-08.5 | Admin dan tentor menerima pemberitahuan. | ✅ | Admin sudah ada; ditambah pemberitahuan ke tentor terkait. |
| AC-OW-13 | Owner memantau status pembayaran per bulan: disetujui, dibayar, sisa, status, riwayat. | ✅ | `/owner/pembayaran?month=`, hanya baca, memakai `PayrollPayments::summary|history`. |

## 3. Rancangan

- **Migration (hanya menambah):** `payroll_runs.reminded_at`.
- **Halaman Blade:** `owner.honorarium` (daftar, ringkasan, rincian tentor, setujui, tolak), `owner.penyesuaian` (daftar, detail, putuskan), `owner.pembayaran`.
- **Tidak ada API Owner baru** pada irisan ini; halaman memanggil domain yang sama dengan API Admin.
- **Audit:** memakai aksi yang sudah ada (`payroll.approved`, `payroll.rejected`, `payroll_objection.owner_decided`).

## 4. Test

`tests/Feature/Owner/PayrollDecisionTest.php`: satu test per AC yang selesai, ditambah akses Admin/Tentor 403.

## 5. Menunggu keputusan pemilik produk

Dua kriteria mengubah model data yang sudah ada, sehingga tidak dikerjakan tanpa konfirmasi:

1. **Keputusan per tentor (AC-07.3):** status periode `PartiallyApproved` sudah ada, tetapi persetujuan dan penerbitan slip kini per periode. Usulan: tabel `payroll_approvals` (periode, tentor, status, alasan) dan `issueAll` hanya untuk tentor yang disetujui.
2. **Pembatalan persetujuan (AC-07.6):** usulan kolom `payroll_slips.withdrawn_at` dan penolakan bila ada pembayaran tercatat untuk tentor tersebut.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-14 | Dibuat pada TO3d |
