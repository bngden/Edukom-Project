# PRD OW-04 dan OW-05 — Izin Mendesak dan Kasus Tanpa Pengganti

| Atribut | Nilai |
|---|---|
| Kode SRS | OW-04, OW-05 (revisi 2026-12-07) |
| Peran | Owner |
| Menu | `/owner/eskalasi` (menu "Eskalasi & Izin Mendesak"; dua tab) |
| Task | TO3c |
| Status | ✅ selesai 2026-12-14 (branch `feat/TO3c-izin-mendesak`) |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § OW-04, OW-05; koreksi desain `TASK_OWNER.md` tabel 4.1 ("Batalkan Pertemuan", catatan wajib, tanpa tombol hubungi koordinator) |
| Pasangan | AD-16 (pengesahan Admin), AD-18 (izin tanpa pengganti), TN-10 (izin mendesak) |

## 1. Tujuan

OW-04: Owner memutuskan izin mendesak yang masuk di luar jam layanan Admin. OW-05: Owner memutuskan kasus tanpa pengganti yang sudah dieskalasi.

## 2. Acceptance criteria dan status

| Kode | Kriteria | Status | Implementasi |
|---|---|---|---|
| AC-OW-04.1 | Di luar jam layanan Admin, Owner melihat izin mendesak belum diputuskan beserta Pertemuan, tentor asal, alasan, bukti, calon yang sudah menerima. | ✅ | `urgentQueue()`; selama jam layanan (`admin_service_hours`) daftar kosong. Bukti diunduh lewat tautan lampiran. |
| AC-OW-04.2 | Mengesahkan pengganti atau menolak izin dengan alasan baku. | ✅ | `approve`, `reject` (alasan aktif OW-03). Dalam jam layanan → 409 `ADMIN_IN_SERVICE`. |
| AC-OW-04.3 | Pengesahan memakai pemeriksaan kelayakan yang sama dengan Admin. | ✅ | Memanggil `Replacements::approveMany`; gagal → 409 `CASE_NOT_APPROVABLE` beserta alasan. |
| AC-OW-04.4 | Keputusan diberitahukan kepada tentor asal, pengganti, Admin; tercatat pada riwayat perubahan. | ✅ | Notifikasi dari `Replacements` ke tentor asal dan pengganti; `replacement.owner_processed` ke Admin; audit memakai Owner sebagai pelaku. |
| AC-OW-05.1 | Daftar kasus Dieskalasi dengan sekolah, kelompok, jadwal, tentor asal, penyebab, riwayat permintaan, catatan koordinasi Admin. | ✅ | `escalatedQueue()` + `history()`. |
| AC-OW-05.2 | Memilih Tetapkan Pengganti, Jadwalkan Ulang, atau Batalkan, disertai catatan. | ✅ | `decide`; catatan wajib (422). Tetapkan Pengganti hanya calon layak. |
| AC-OW-05.3 | Keputusan diteruskan kepada Admin untuk dicatat pada jadwal dan disampaikan kepada sekolah; status kasus berubah sesuai keputusan. | ✅ | Tetapkan Pengganti: kasus langsung Disetujui. Jadwalkan Ulang/Batalkan: Admin diberi tahu, lalu status berubah saat Admin mencatat (AD-18). |
| AC-OW-05.4 | Dibatalkan tidak dibayar; dijadwalkan ulang dibayar bila terlaksana dan presensi sah. | ✅ | Ditangani `MeetingChanges` dan perhitungan honorarium yang sudah ada; tidak ada logika baru. |
| AC-OW-05.5 | Sistem tidak mengelola penalti atau kewajiban kepada sekolah. | ✅ | Tidak ada fitur tersebut. |

## 3. Rancangan

- **Tanpa migrasi.** Kolom `owner_decision` kini juga menyimpan `assign`.
- **API (`role:owner`):** lihat `API_OWNER.md`. Halaman Blade memakai domain yang sama.
- Tetapkan Pengganti hanya penggantian Sementara (penggantian Tetap tetap lewat pengesahan).

## 4. Asumsi (menunggu koreksi)

- Selama jam layanan Admin daftar izin mendesak kosong dan keputusan ditolak; izin yang belum diputuskan saat jam layanan mulai kembali ditangani Admin.
- Keputusan Jadwalkan Ulang/Batalkan dapat diganti Owner selama Admin belum mencatatnya.
- Catatan pada Tetapkan Pengganti juga menjadi catatan kesediaan pengganti.

## 5. Test wajib

Satu test per AC, jam layanan, kelayakan, notifikasi, matriks akses (Admin/Tentor/Kurir 403, tamu 401). Lihat `tests/Feature/Owner/UrgentLeaveEscalationTest.php`.

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-14 | Dibuat dan selesai di TO3c |
