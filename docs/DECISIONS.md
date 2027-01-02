# Keputusan Proyek

Diisi oleh manusia (Owner/analis). Agent membaca file ini dan **mengutamakannya** di atas file task dan SRS.
Status: ⏳ Menunggu konfirmasi (default dipakai) · ✅ Dikonfirmasi · ✏️ Diubah

## Keputusan yang menunggu konfirmasi Owner

| No | Pertanyaan | Default yang dipakai | Status | Jawaban / tanggal |
|---|---|---|---|---|
| K1 | Nilai awal tarif honorarium (revisi SRS menghapus angkanya) | Uang kehadiran Rp10.000/sesi sah, honor mengajar Rp10.000/sesi sah, bonus kelengkapan Rp20.000/sekolah/periode, transport ≤10 km Rp10.000 dan >10 km Rp15.000 (SRS lama PAY-01) | ⏳ | |
| K2 | Tanggal mulai berlaku awal untuk semua nilai bawaan (seeder) | `EDUKOM_POLICY_BASE_DATE=2026-01-01` | ⏳ | |
| K3 | Boleh menetapkan tanggal berlaku mundur selama periodenya belum ditutup? | Boleh | ⏳ | |
| K4 | Komponen honorarium nonaktif boleh diaktifkan lagi? | Tidak; hanya membatalkan penonaktifan yang belum berlaku | ⏳ | |
| K5 | Tenggat materi rencana | H-1 pukul 23.59 WIB (SRS lama ADM-11) | ⏳ | |
| K6 | Jam layanan Admin, ambang frekuensi izin, batas ekspor, jendela peringatan kesiapan | Kosong → "Belum Dikonfigurasi" | ⏳ | |
| K7 | Siapa yang membuat akun Kurir dan Teknisi? | Ditunda; akun Owner/Admin lewat seeder/command | ⏳ | |

## Keputusan teknis yang sudah ditetapkan

| No | Keputusan | Sumber |
|---|---|---|
| D1 | Backend Laravel (sudah terpasang), API JSON `/api/v1`, Sanctum SPA | Permintaan user, BAB V |
| D2 | Frontend React + TypeScript + Vite + Tailwind di repo yang sama | BAB V (React SPA) |
| D3 | Desain dari Stitch "Owner Dashboard - Edukom ERP" (id 199635054751937416); SRS menang atas desain | Review Stitch, `docs/tasks/owner/TASK_OWNER.md` bagian 4 |
| D4 | MySQL 8 InnoDB, uang integer rupiah, zona waktu Asia/Jakarta | BAB V, INT-03, USA-10 |
| D5 | Notifikasi hanya di dalam sistem (web) | Lampiran E no. 5 |
| D6 | Satu akun Owner dan satu akun Admin, tanpa peran Keuangan | KU-09.2 |

## Keputusan baru

<!-- Tambahkan di sini: tanggal, keputusan, alasan, task yang terdampak. -->

| No | Tanggal | Keputusan | Alasan | Terdampak |
|---|---|---|---|---|
| D7 | 2026-12-07 | SRS revisi dosen 2026-12-07 menjadi acuan Admin (AD-01–AD-40). `migrate:fresh` diizinkan untuk mengubah struktur tabel Admin (isi DB hanya data demo) | Revisi dosen; arahan user | TA-R1–TA-R9 |
| D8 | 2026-12-07 | Bagian kebutuhan yang butuh modul peran lain (laporan Pertemuan, distribusi, Kasus Penggantian, presensi) **ditunda** dan dicatat di PRD; fondasi dibangun bertahap | Arahan user | AD-05, AD-08, AD-09 dst. |
| D9 | 2026-12-07 | Baris kesepakatan di luar jam sekolah **ditolak** (menggantikan persetujuan 2026-11-30 "hanya peringatan") | AC-AD-06.7 revisi | TA-R4 |
| D10 | 2026-12-07 | Penetapan program (program_assignments) dihapus; program dipilih pada baris kesepakatan | AD-03/AD-06 revisi | TA-R4 |
| D11 | 2026-12-07 | Dokumen dipusatkan di `docs/tasks/<peran>/`; Admin memakai satu PRD per kode AD | Arahan user | semua |
| D12 | 2026-12-13 | Irisan Tentor memakai `docs/tasks/tentor/` (satu PRD per TN, task TT*), dibangun di atas domain Admin yang sudah ada; data tentor lain dijawab 404 | Arahan user | TT0.1–TT5.3 |
| D13 | 2026-12-16 | TKR3 membuat tabel `handover_records` (kolom minimum: unit, perangkat, Kurir, arah, hasil, alasan, foto, lokasi, jarak, penerima, metode pindai, `client_token`) mendahului task Admin AD-32; upaya ditolak juga dicatat | PRD KR-02; aturan kolom minimum | TKR3, TKR5, AD-32 |
| D14 | 2026-12-16 | Laporan kendala Kurir memakai domain `DeviceIssues` dan tabel `device_issue_reports` yang sudah ada; API Kurir di `/api/v1/courier/device-issues` (bukan `/api/v1/device-issues` yang khusus Admin). Kolom `client_token`, `client_created_at`, `distribution_assignment_unit_id` ditambahkan | Idempotensi REL-04; kaitan penjemputan | TKR4, TKR5, TN-18 |
| D15 | 2026-12-16 | Penjemputan: satu foto kondisi per kiriman (sama dengan KR-02), lokasi wajib dalam area sekolah; alasan Tidak Ditemukan teks bebas (min. 3 karakter) disimpan di `check_note`; notifikasi ke Admin memakai tipe `distribution.unit_not_found` yang sudah ada. Kolom `devices.arrived_at_office_at` dibuat TKR5 (mendahului TK-01/TK-02) dan hanya diisi untuk unit Rusak/Perbaikan | Pertanyaan terbuka PRD KR-03; aturan kolom minimum | TKR5, TK-01.3, TK-02.3 |
| D16 | 2026-12-16 | Keputusan Admin (2026-12-16) untuk irisan Teknisi: (1) QR tetap tautan `/p/{kode aset}`, tanpa `qr_token`; (2) nama status tiket mengikuti kode (`open`, `in_progress`, `repaired`, `unrepairable_proposed`, `unrepairable`), PRD TK-01–TK-03 dibaca dengan pemetaan `completed`→`repaired`, `awaiting_admin`→`unrepairable_proposed`; (3) kolom `cost` dibuat di TTK2. Notifikasi tiket baru tetap bernama `repair_ticket.created` (sudah dipakai Admin), bukan `opened` | Pertanyaan terbuka PRD Teknisi; menghindari migrasi data dan perubahan perilaku Admin | TTK0–TTK3 |
| D17 | 2026-12-19 | TTK2: (1) `arrived_at_office_at` disimpan pada tiket (bukan hanya perangkat): terisi saat tiket dibentuk bila perangkat di kantor, atau saat pemindaian penjemputan; (2) lokasi kantor = `devices.school_id` null; (3) satu tiket aktif per perangkat lewat kolom `active_device_id` unik yang disinkronkan otomatis dari status (aktif = Terbuka, Dikerjakan, Diajukan Tidak Dapat Diperbaiki); (4) tindakan dan suku cadang boleh dihapus hanya selama Dikerjakan (koreksi salah ketik, tercatat di audit dengan nilai lama), terkunci setelahnya; (5) lama penanganan = hari kalender dari tanggal tiba sampai tanggal selesai, dihitung (nilai akhir disimpan di TTK3); (6) suku cadang teks bebas + jumlah | Pertanyaan terbuka PRD TK-02 | TTK2, TTK3 |
| D18 | 2026-12-19 | TTK3: (1) alasan Tidak Dapat Diperbaiki disimpan di `repair_tickets.technician_note` (sudah ada), bukan kolom baru; (2) pengajuan hanya dari Dikerjakan (PRD), walau `DeviceIssues::proposeUnrepairable` dari sisi Admin masih menerima Dibuka; (3) pelapor menerima notifikasi `device_issue.decided` "Laporan selesai ditangani" saat tiket Selesai (usulan PRD dipakai); (4) pengajuan ditolak Admin: belum ada alur, tetap terbuka untuk AD-33; (5) nama notifikasi tetap `repair_ticket.unrepairable_proposed` mengikuti D16 | Pertanyaan terbuka PRD TK-03 | TTK3 |
| D20 | 2026-12-26 | Awalan kode aset (code_prefix): 2–5 huruf kapital, unik per jenis perangkat, EDK ditolak, jenis tanpa awalan pakai EDK fallback. Jenis perangkat bawaan: LAP (Laptop), CHG (Charger), MSE (Mouse), KBD (Keyboard Eksternal). Kategori kendala tidak punya awalan. Halaman pengaturan tampilkan awalan hanya untuk jenis, ubah/tambah form sertakan input awalan untuk jenis perangkat saja | REV-3 spesifikasi kode aset | AST-02, AST-04, KR-02, TKR3 |
| D21 | 2026-12-29 | Serah terima pengantaran Kurir tidak lagi mencatat nama dan jabatan penerima; bukti cukup foto hasil pemasangan dari kamera Kurir (plus lokasi). Kolom `handover_records.recipient_name` dan `recipient_role` dibiarkan agar riwayat lama utuh. Keputusan pemilik modul Kurir, berbeda dari narasi KR-02 dan user story KR-02.3 di SRS (SRS tidak diubah) | Penyederhanaan alur lapangan | KR-02, TKR3 |
