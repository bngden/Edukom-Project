# PRD TN-10 — Pengajuan Izin Mendesak

| Atribut | Nilai |
|---|---|
| Kode SRS | TN-10 (revisi 2026-12-07) |
| Peran | Tentor (termasuk Tentor Pengganti) |
| Halaman | `/tentor/izin` |
| Task | TT3.1 |
| Status | 🟡 |
| Pasangan sisi Admin/Owner | AD-16, AD-18 (eskalasi ke Owner), AD-38 (lampiran) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TN-10 |
| Diperbarui | 2026-12-13 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Tentor untuk mengajukan izin mendesak, yaitu izin yang diajukan setelah batas waktu izin terencana sampai sebelum Pertemuan dimulai. Tentor memilih satu atau beberapa Pertemuan, mengisi alasan, dan melampirkan bukti; untuk izin sakit, surat keterangan dokter wajib dilampirkan dan hanya dapat dilihat Admin dan Owner. Izin mendesak diberi penanda Mendadak dan diteruskan sebagai prioritas kepada Admin, atau kepada Owner di luar jam layanan Admin.

## 2. User story

**TN-10.1** Sebagai Tentor, saya ingin mengajukan izin mendesak untuk satu atau beberapa Pertemuan sebelum Pertemuan dimulai agar Pertemuan saya segera digantikan.

**TN-10.2** Sebagai Tentor, saya ingin melampirkan surat keterangan dokter untuk izin sakit yang hanya dapat dilihat Admin dan Owner agar bukti saya sah dan data kesehatan saya terlindungi.

**TN-10.3** Sebagai Tentor, saya ingin izin mendesak saya diteruskan sebagai prioritas kepada Admin atau Owner di luar jam layanan Admin agar keputusan diambil tepat waktu.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 fondasi/sebagian sudah ada · ⬜ belum · ⏸ ditunda

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TN-10.1 | Izin mendesak diajukan per Pertemuan dan dapat memuat beberapa Pertemuan sekaligus. | ⬜ |  |
| AC-TN-10.2 | Alasan wajib diisi. Izin sakit wajib disertai surat keterangan dokter, sedangkan bukti untuk alasan lain bersifat opsional. | ⬜ |  |
| AC-TN-10.3 | Pada hari pelaksanaan, izin hanya dapat diajukan sampai Pertemuan dimulai. Setelah itu, perubahan hanya dapat dilakukan melalui koreksi Admin. | ⬜ |  |
| AC-TN-10.4 | Izin mendesak diberi penanda Mendadak dan diteruskan sebagai prioritas kepada Admin, atau kepada Owner di luar jam layanan Admin. | 🟡 | `is_urgent` + parameter `admin_service_hours`; perutean ke Owner di luar jam layanan perlu dicek di `Replacements`/`NoSubstitute`. |
| AC-TN-10.5 | Lampiran izin sakit hanya dapat dilihat Admin dan Owner (AD-38). | 🟡 | Aturan akses berkas AD-38 tersedia; terapkan untuk lampiran izin sakit. |

## 4. Kondisi kode saat ini (branch `feat/TA7.4-akun-hak-akses`)

- Sama dengan TN-09; `replacement_cases.is_urgent`, parameter `admin_service_hours`, `admin_leave_decision_minutes`.

## 5. Pekerjaan

- [ ] Mode mendesak pada `LeaveRequests::submit` (hari H hanya sampai jam mulai).
- [ ] Alasan sakit → surat dokter wajib; lampiran hanya Admin & Owner.
- [ ] Penanda Mendadak + notifikasi prioritas ke Admin, atau Owner di luar jam layanan.

## 6. Rancangan data

`leave_requests.kind` = planned | urgent; `leave_requests.reason_type` (sakit/lainnya).

## 7. API dan halaman

Sama dengan TN-09.

## 8. Ditunda / ketergantungan

- Tidak ada; semua data sumber sudah dibangun di sisi Admin.

## 9. Test wajib

Setiap endpoint diuji dengan: tentor pemilik (200), tentor lain (404 — data milik orang lain tidak diungkap), peran lain (403), tamu (401).

- [ ] Setelah jam mulai ditolak.
- [ ] Sakit tanpa surat 422.
- [ ] Di luar jam layanan → notifikasi Owner.
- [ ] Tentor lain/Kurir tidak dapat membuka lampiran.

## 10. Pertanyaan terbuka

- Tidak ada.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-13 | Dibuat dari SRS revisi 2026-12-07 + analisis kode sisi Admin |
