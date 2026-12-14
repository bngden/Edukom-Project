# PRD OW-07, OW-08, OW-13 — Persetujuan Honorarium, Keputusan Penyesuaian, Pemantauan Pembayaran

| Atribut | Nilai |
|---|---|
| Kode SRS | OW-07, OW-08, OW-13 (revisi 2026-12-07) |
| Peran | Owner |
| Menu | `/owner/honorarium` (Honorarium), `/owner/penyesuaian` (Penyesuaian Honor), `/owner/pembayaran` (Pembayaran Honor) |
| Task | TO3d |
| Status | ✅ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § OW-07, OW-08, OW-13 |
| Pasangan | AD-24/25 (pengajuan Admin), AD-26 (sanggahan), AD-27 (pembayaran), TN-17 (slip Tentor) |

## 1. Tujuan

Owner mengesahkan honorarium satu periode sebelum slip terbit, memutuskan usulan penyesuaian hasil sanggahan, dan memantau pembayaran tanpa dapat mengubahnya.

## 2. Acceptance criteria dan status

| Kode | Kriteria | Status | Implementasi |
|---|---|---|---|
| AC-OW-07.1 | Pemberitahuan pengajuan, ringkasan, rincian per tentor, penyesuaian, peringatan, penelusuran ke presensi. | ✅ | Notifikasi `payroll.submitted` kini bertaut ke `/owner/honorarium/{Y-m}`. Halaman ringkasan memakai `PayrollCalculation::summary`; rincian tentor menampilkan baris, jarak, dan status/jam presensi pertemuan terkait. |
| AC-OW-07.2 | Setuju atau tolak; tolak wajib alasan dan mengembalikan ke Admin. | ✅ | `PayrollSubmission::decide` (sudah ada dari AD-25) dipanggil dari halaman Owner. |
| AC-OW-07.3 | Keputusan per tentor; sisanya tetap menunggu. | ✅ | Tabel `payroll_approvals`; `PayrollSubmission::approveTutors`; periode Disetujui Sebagian sampai semua tentor disetujui. |
| AC-OW-07.4 | Owner tidak mengubah nilai. | ✅ | Halaman Owner hanya baca; tidak ada form nilai. |
| AC-OW-07.5 | Slip terbit setelah setuju. | ✅ | `PayrollSlips::issueAll` dalam `decide`. |
| AC-OW-07.6 | Batalkan persetujuan selama belum ada pembayaran; slip ditarik. | ✅ | `PayrollSubmission::revokeTutor`; `payroll_slips.withdrawn_at/withdrawn_reason`; ditolak bila ada pembayaran aktif. |
| AC-OW-07.7 | Pengingat bila belum diputuskan melewati batas; tidak dapat didelegasikan. | ✅ | Parameter `owner_approval_reminder_days` (bawaan 2). `PayrollSubmission::sendReminders`, terjadwal tiap jam, satu kali per pengajuan (`payroll_runs.reminded_at`, direset saat diajukan ulang). Hanya peran Owner yang dapat memutuskan. |
| AC-OW-08.1 | Melihat usulan beserta sanggahan, bukti, tanggapan Admin, tentor, periode. | ✅ | `/owner/penyesuaian` (tab Menunggu keputusan / Sudah diputuskan) dan detail. |
| AC-OW-08.2 | Setuju atau tolak dengan alasan. | ✅ | `PayrollObjections::ownerDecide`; alasan wajib di halaman. |
| AC-OW-08.3 | Penambahan pada periode berjalan, pengurangan pada periode berikutnya. | ✅ (sudah ada) | `target_period_id` ditetapkan pada tanggapan Admin (AD-26). Halaman Owner menampilkan periode tujuan. |
| AC-OW-08.4 | Periode yang disetujui tidak dibuka kembali; penyesuaian tampil pada slip periode berjalan. | ✅ (sudah ada) | Penyesuaian tercatat di periode tujuan. |
| AC-OW-08.5 | Admin dan tentor menerima pemberitahuan. | ✅ | Admin sudah ada; ditambah pemberitahuan ke tentor terkait. |
| AC-OW-13 | Owner memantau status pembayaran per bulan: disetujui, dibayar, sisa, status, riwayat. | ✅ | `/owner/pembayaran?month=`, hanya baca, memakai `PayrollPayments::summary|history`. |

## 3. Rancangan

- **Migration (hanya menambah):** `payroll_runs.reminded_at`; tabel `payroll_approvals`; `payroll_slips.withdrawn_at`, `withdrawn_reason`.
- **Halaman Blade:** `owner.honorarium` (daftar, ringkasan, rincian tentor, setujui, tolak), `owner.penyesuaian` (daftar, detail, putuskan), `owner.pembayaran`.
- **Tidak ada API Owner baru** pada irisan ini; halaman memanggil domain yang sama dengan API Admin.
- **Audit:** memakai aksi yang sudah ada (`payroll.approved`, `payroll.rejected`, `payroll_objection.owner_decided`).

## 4. Test

`tests/Feature/Owner/PayrollDecisionTest.php`: satu test per AC yang selesai, ditambah akses Admin/Tentor 403.

## 5. Keputusan pemilik produk

Usulan skema per tentor dan pembatalan persetujuan disetujui pemilik produk (2026-12-14, "okey eksekusi").

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-14 | Dibuat pada TO3d |
| 2026-12-14 | AC-07.3 dan AC-07.6 dikerjakan setelah persetujuan |
