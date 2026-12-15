# Rekonsiliasi Task Kurir & Teknisi dengan Kode yang Ada (2026-12-15)

Task Kurir dan Teknisi disusun 2026-12-11, saat modul Aset Admin belum dibangun. Sejak itu AD-29–AD-34 sudah ada di kode
(branch rantai Owner/Admin). Berkas ini mencatat selisih antara asumsi PRD dan kode, sebagai bahan konfirmasi sebelum TKR0.
PRD KR-xx/TK-xx **tidak diubah**; hanya dicatat di sini.

## Sudah ada (dipakai ulang, tidak dibangun ulang)

| Kebutuhan PRD | Kode yang ada |
|---|---|
| Tabel perangkat, penugasan, unit, laporan kendala, tiket | migration `2026_12_13_000003/5/6` (`devices`, `distribution_assignments`, `distribution_assignment_units`, `device_issue_reports`, `repair_tickets`, riwayat kejadian laporan) |
| Sisi Kurir: mulai, pindai, tolak, tidak ditemukan, selesai | `Domain\Distribution\DistributionAssignments::{start,scan,rejectScan,reportNotFound,complete}` |
| Laporan kendala (dipakai KR-04 dan TN-18) | `Domain\Inventory\DeviceIssues::report` + `TutorDevices` |
| Usul Tidak Dapat Diperbaiki dan konfirmasi Admin | `DeviceIssues::{proposeUnrepairable,confirmUnrepairable}` |
| Label QR | `Domain\Inventory\DeviceLabels` |
| Akun Kurir/Teknisi + undangan | `Domain\Access\UserAccounts` (CREATABLE = Kurir, Teknisi), `ActivationController` |
| Pemeriksaan jarak/ketelitian lokasi | `AttendanceCheckIns::distance` + parameter `max_location_accuracy_meters` |

## Selisih yang perlu keputusan (butuh konfirmasi sebelum dikerjakan)

1. **Token QR.** PRD menyebut `devices.qr_token` acak. Kode (AD-30.7) memuat **kode aset** di QR, dan itu keputusan lama
   ("cetak ulang tidak mengubah identitas"). Usulan: QR berisi URL `/p/{asset_code}`; tanpa kolom baru. Risiko: kode aset
   bisa ditebak, jadi halaman `/p/...` publik hanya boleh menampilkan data terbatas, data lengkap hanya untuk yang login.
2. **Tabel `handover_records`.** PRD mengusulkan tabel baru; kode sudah menyimpan bukti per unit (`scanned_at`, `photo_path`,
   `location_ok`, `check_note`) di `distribution_assignment_units`. Usulan: pakai tabel itu, tambah kolom hanya yang kurang
   (koordinat, ketelitian, penerima, token idempoten).
3. **Tabel baru Teknisi.** `repair_tickets` sudah ada tetapi minim kolom (`status`, `technician_note`, `proposed_at`,
   `decided_at`). TTK2 perlu menambah: waktu mulai/selesai, tanggal tiba di kantor, biaya, `repair_ticket_parts`,
   `repair_ticket_status_changes`. Ini penambahan kolom/tabel, bukan perubahan konsep.
4. **Kelas `RepairTickets`.** Mesin status tiket kini tersebar di `DeviceIssues`. Usulan: kelas baru `RepairTickets` untuk
   mulai/selesai/ajukan; `DeviceIssues` tetap dipakai Admin tanpa diubah perilakunya.
5. **Biaya perbaikan** sudah dibutuhkan OW-11.2 (Owner) dan belum punya kolom; kolom di TTK2 menjawab keduanya.
6. **Halaman riwayat perangkat via QR** (permintaan baru): `/p/{kode}` menampilkan detail perangkat + riwayat kerusakan dan
   perbaikan. Dikerjakan di TKR1, dipakai ulang Tentor, Teknisi, Admin. Tidak ada di PRD KR-05 secara penuh; ditambahkan.

## Urutan pengerjaan (satu task = satu branch = satu commit)

TKR0 → TKR1 → TKR2 → TKR3 → TKR4 → TKR5 → TKR6 → TTK0 → TTK1 → TTK2 → TTK3 → TTK4.
Irisan Kurir (TKR0, TKR1) menjadi dasar Teknisi (TTK0 memakai ulang layout, pemindai, `/p`). Setiap task berbasis rantai
branch sebelumnya, desain mengikuti redesain Tentor (layout mobile-first, token warna royal/jingga yang sama).
