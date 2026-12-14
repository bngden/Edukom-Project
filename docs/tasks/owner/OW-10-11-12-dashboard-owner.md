# PRD OW-10, OW-11, OW-12 — Dashboard Pembelajaran, Aset & Perangkat, Rekap Izin

| Atribut | Nilai |
|---|---|
| Kode SRS | OW-10, OW-11, OW-12 (revisi 2026-12-07) |
| Peran | Owner |
| Menu | `/owner/pembelajaran/ringkasan`, `/owner/aset`, `/owner/izin` |
| Task | TO3e |
| Status | ✅ (visual belum diuji di browser) |
| Migrasi | Tidak ada; hanya membaca data yang ada |

## 1. Tujuan
Owner memantau administrasi pembelajaran, aset, dan izin tanpa dapat mengubah data. Semua halaman menampilkan waktu pengambilan data.

## 2. Acceptance criteria
| Kode | Status | Implementasi |
|---|---|---|
| AC-OW-10.1 | ✅ | `Domain\Owner\LearningDashboard::build`; filter periode, sekolah, program, kelompok, tentor; waktu pengambilan data. |
| AC-OW-10.2 | ✅ | Pertemuan (tanpa yang dibatalkan) dan laporan (versi terbaru per Pertemuan dan tentor) dihitung terpisah. |
| AC-OW-10.3 | ✅ | Siswa dihitung unik. |
| AC-OW-10.4 | ✅ | Kelengkapan dokumen per sekolah dan daftar dokumen belum terverifikasi. |
| AC-OW-10.5 | ✅ | Daftar kasus penggantian Dieskalasi (`OwnerLeaveDecisions::escalatedQueue`). |
| AC-OW-10.6 | ✅ | Hanya GET. |
| AC-OW-11.1 | ✅ | `Domain\Owner\AssetDashboard::summary`: status, jenis, lokasi. |
| AC-OW-11.2 | ◐ | Laporan kendala dan tiket perbaikan belum selesai serta riwayat per unit. **Biaya perbaikan belum ada di skema**; halaman menyatakannya. |
| AC-OW-11.3 | ✅ | Pengajuan menunggu, disetujui belum lengkap diterima (via `devices.procurement_request_item_id`), total perkiraan anggaran disetujui. |
| AC-OW-11.4 | ✅ | Profil unit dan riwayat pergerakan (`/owner/aset/unit/{id}`), cari kode aset, pindai QR lewat `BarcodeDetector` bila peramban mendukung. |
| AC-OW-11.5 | ✅ | Ekspor CSV mengikuti filter, batas `export_row_limit`, jejak audit `asset.exported`. |
| AC-OW-12 | ✅ | `LeaveRecap` yang sama dengan AD-19; filter dan ekspor CSV; penanda ambang `leave_frequency_threshold` tanpa sanksi. |

## 3. Hal yang menunggu keputusan
- Biaya perbaikan per unit (AC-OW-11.2): menambah kolom biaya mengubah model data, perlu persetujuan pemilik produk.
