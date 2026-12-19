# PRD TK-03 — Penyelesaian Perbaikan

| Atribut | Nilai |
|---|---|
| Kode SRS | TK-03 (revisi 2026-12-07) |
| Peran | Teknisi |
| Menu | `/teknisi/tiket/{id}` |
| Task | TTK3 |
| Status | ✅ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § TK-03, Lampiran B, REL-08 |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Teknisi untuk menyelesaikan tiket perbaikan. Teknisi memilih hasil Selesai, yang mengubah status perangkat menjadi Tersedia, menutup laporan kendala terkait, dan memberi tahu Admin; atau mengajukan perangkat sebagai Tidak Dapat Diperbaiki dengan alasan untuk dikonfirmasi Admin. Tiket yang sudah selesai tidak dapat dibuka kembali, dan riwayat perbaikannya tersimpan permanen pada profil perangkat.

## 2. User story

**TK-03.1** Sebagai Teknisi, saya ingin menyelesaikan tiket dengan hasil Selesai agar status perangkat dipulihkan menjadi Tersedia dan Admin mengetahui perangkat siap dipakai.

**TK-03.2** Sebagai Teknisi, saya ingin mengajukan perangkat sebagai Tidak Dapat Diperbaiki dengan alasan agar Admin dapat menonaktifkannya secara sah.

**TK-03.3** Sebagai Teknisi, saya ingin riwayat perbaikan tersimpan permanen pada profil perangkat agar penanganan berikutnya dapat merujuk riwayat tersebut.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-TK-03.1 | Tiket yang diselesaikan mengubah status perangkat menjadi Tersedia, menutup laporan kendala terkait, dan memberi tahu Admin bahwa perangkat siap dipakai. | ✅ | `RepairTickets::complete`: tiket Selesai Diperbaiki, perangkat Tersedia, laporan Ditutup, notifikasi `repair_ticket.completed` ke Admin dan pelapor; lama penanganan disimpan; wajib ≥1 tindakan dan tanggal selesai. |
| AC-TK-03.2 | Penyelesaian ditolak bila perangkat tidak berada di kantor. | ✅ | Ditolak `DEVICE_NOT_AT_OFFICE` bila `devices.school_id` terisi. |
| AC-TK-03.3 | Teknisi dapat mengajukan perangkat sebagai Tidak Dapat Diperbaiki dengan alasan. Setelah dikonfirmasi Admin, perangkat menjadi Nonaktif. | ✅ | `RepairTickets::requestUnrepairable` (alasan wajib, hanya dari Dikerjakan) memakai `DeviceIssues::proposeUnrepairable`; konfirmasi Admin (`confirmUnrepairable`) menonaktifkan perangkat. |
| AC-TK-03.4 | Tiket yang sudah selesai tidak dapat dibuka kembali. Kerusakan baru pada perangkat yang sama dilaporkan sebagai laporan kendala baru. | ✅ | Tiket tutup terkunci (409), tidak ada rute buka kembali; kerusakan baru = laporan baru = tiket baru. |
| AC-TK-03.5 | Riwayat perbaikan tersimpan permanen pada profil perangkat dan tetap dapat ditelusuri walaupun Teknisi berganti. | ✅ | Tanpa `deleted_at`, FK `restrictOnDelete`; nama Teknisi tetap tampil saat akun nonaktif. |

## 4. Kondisi kode saat ini

Selesai di TTK2/TTK3 (2026-12-19): lihat tabel di atas. Alasan pengajuan disimpan di `technician_note` (kolom `unrepairable_reason` pada usulan tidak dibuat); `closed_at` dan `handling_days` ditambah di migrasi `2026_12_19_000003`.

## 5. Pekerjaan

- [ ] `RepairTickets::complete(ticket)`: hanya dari `in_progress`; tolak `DEVICE_NOT_AT_OFFICE` bila perangkat tidak di kantor; wajib minimal satu tindakan perbaikan dan tanggal selesai terisi. Dalam satu transaksi + `lockForUpdate`: tiket → `completed`, `closed_at`, `handling_days`; perangkat Perbaikan → **Tersedia** (lokasi tetap kantor); laporan kendala → **Selesai**; `active_device_id = null`; notifikasi `repair_ticket.completed` ke Admin; notifikasi hasil ke pelapor bila diputuskan (lihat pertanyaan terbuka).
- [ ] `RepairTickets::requestUnrepairable(ticket, reason)`: hanya dari `in_progress`; alasan wajib; tiket → `awaiting_admin`; perangkat tetap Perbaikan; notifikasi `repair_ticket.unrepairable_requested` ke Admin.
- [ ] Sisi Admin (AD-33.5, dibangun di TA3.5) memanggil `RepairTickets::confirmUnrepairable` → tiket `unrepairable`, perangkat **Nonaktif**, laporan → Selesai; Teknisi menerima notifikasi hasil (TK-04.3). Siapkan tindakan Domain-nya di sini agar Admin cukup memanggil.
- [ ] Tiket `completed`/`unrepairable` **terkunci**: semua endpoint ubah → 409/422; tidak ada tindakan "buka kembali". Profil perangkat menampilkan ajakan membuat laporan kendala baru bila rusak lagi.
- [ ] Riwayat perbaikan permanen: tiket, tindakan, suku cadang tidak pernah dihapus (tanpa `delete` di Domain/API; `restrictOnDelete` di FK); nama Teknisi tetap tampil walau akunnya dinonaktifkan (AD-36.3).
- [ ] Audit: `repair_ticket.completed`, `repair_ticket.unrepairable_requested`, `device.status_changed`, `device_issue.closed`.

## 6. Rancangan data (usulan — difinalkan di rencana agent)

- `repair_tickets.unrepairable_reason` text null, `admin_decision_by`, `admin_decided_at` null.
- Tidak ada `deleted_at` pada `repair_tickets`, `repair_ticket_actions`, `repair_ticket_parts`.

## 7. API dan halaman

- `POST /api/v1/technician/tickets/{id}/complete`
- `POST /api/v1/technician/tickets/{id}/unrepairable` — `{reason}`
- Tombol "Selesaikan" dan "Ajukan Tidak Dapat Diperbaiki" pada `/teknisi/tiket/{id}` dengan dialog konfirmasi (pakai komponen dialog yang sudah diperbaiki di TA-R0).

## 8. Ditunda / ketergantungan

- TTK2; ❌ AD-33.5 (antarmuka konfirmasi Admin), ❌ AD-31 (Admin mengirim kembali unit — di luar lingkup Teknisi).

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Uji transisi lengkap (INT-10, REL-08): Selesai → perangkat Tersedia + laporan Selesai; Tidak Dapat Diperbaiki → Menunggu Konfirmasi Admin → (Admin) Nonaktif.
- Selesaikan saat perangkat tidak di kantor → ditolak.
- Selesaikan dari Dibuka / dari Menunggu Konfirmasi Admin → ditolak.
- Ubah tiket Selesai → ditolak; tidak ada rute buka kembali.
- Laporan kendala baru untuk perangkat yang sama setelah tiket Selesai → tiket baru dapat dibentuk.
- Riwayat tetap tampil setelah akun Teknisi dinonaktifkan.

## 10. Pertanyaan terbuka

- Bila Admin **tidak** menyetujui pengajuan Tidak Dapat Diperbaiki, tiket kembali ke Diproses? SRS dan Lampiran B tidak mengatur. Usulan: kembali ke `in_progress` dengan catatan Admin; perlu dikonfirmasi bersama pengerja AD-33.
- Apakah pelapor (Tentor/Kurir) menerima notifikasi saat tiket Selesai? KR-06/TN-18 menyebut "hasil verifikasi laporan"; usulan: ya, notifikasi "laporan selesai ditangani".

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § TK-03 |
