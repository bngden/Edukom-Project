# PRD AD-18 — Penanganan Izin tanpa Pengganti

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-18 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/tanpa-pengganti` |
| Task | TA5.3 |
| Status | 🟡 selesai sisi Admin 2026-12-13 |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-18 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memantau Kasus Penggantian yang tidak memperoleh pengganti, yaitu kasus tanpa calon, kasus yang seluruh calonnya menolak, atau kasus yang permintaannya kedaluwarsa. Kasus yang melewati batas eskalasi otomatis diteruskan kepada Owner, dan Admin dapat meneruskannya lebih awal dengan catatan koordinasi. Setelah Owner memutuskan, Admin mencatat penjadwalan ulang atau pembatalan pada jadwal dan menyampaikannya kepada sekolah mitra.

## 2. User story

**AD-18.1** Sebagai Admin, saya ingin melihat kasus yang tidak memperoleh pengganti beserta batas eskalasinya agar tindak lanjutnya tidak terlewat.

**AD-18.2** Sebagai Admin, saya ingin meneruskan kasus kepada Owner lebih awal dengan catatan koordinasi agar keputusan dapat diambil sebelum Pertemuan berlangsung.

**AD-18.3** Sebagai Admin, saya ingin mencatat keputusan Owner pada jadwal agar keputusan tersebut dijalankan dan dapat saya sampaikan kepada sekolah mitra.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-18.1 | Kasus berstatus Perlu Tindak Lanjut bila tidak ada calon, seluruh calon menolak, atau permintaan kedaluwarsa. | ✅ | Kasus tanpa calon layak (scheduler) atau yang semua calonnya menolak/kedaluwarsa berstatus Perlu Tindak Lanjut; ditampilkan di /admin/tanpa-pengganti beserta batas eskalasi. |
| AC-AD-18.2 | Kasus yang melewati batas eskalasi otomatis diteruskan kepada Owner. Admin dapat meneruskannya lebih awal dengan mencatat hasil koordinasi. | ✅ | Eskalasi otomatis melewati batas (parameter escalation_deadline) dan penerusan dini wajib catatan koordinasi; Owner dinotifikasi. Keputusan Owner di sisi Owner (OW-05) ditunda; `NoSubstitute::recordOwnerDecision` disediakan. |
| AC-AD-18.3 | Setelah Owner memutuskan, Admin mencatat penjadwalan ulang atau pembatalan pada jadwal dan menyampaikannya kepada sekolah mitra di luar sistem. | ✅ | Setelah keputusan Owner, Admin mencatat penjadwalan ulang (memakai MeetingChanges::reschedule) atau pembatalan (MeetingChanges::cancel, hasil koordinasi wajib); kasus ditutup dan dicatat di audit. |

## 4. Kondisi kode saat ini

`App\Domain\Replacement\NoSubstitute` (`queue`, `flagWithoutCandidates`, `autoEscalate`, `escalate`, `recordOwnerDecision`, `applyDecision`, `escalationDeadline`); migration `2026_12_15_000002` (kolom eskalasi, keputusan, hasil); API `escalate` dan `apply-decision`; halaman `/admin/tanpa-pengganti`; scheduler 5 menit. Ditunda (D8): antarmuka keputusan Owner (OW-05). 17 test baru; suite 941 lulus.

## 5. Ketergantungan

- AD-16; ✅ OW-05 (TO3c: antarmuka keputusan Owner di `/owner/eskalasi`)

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
| 2026-12-13 | TA5.3 selesai sisi Admin |
