# PRD AD-10 — Pemantauan Kesiapan Operasional

| Atribut | Nilai |
|---|---|
| Kode SRS | AD-10 (revisi 2026-12-07) |
| Peran | Admin |
| Menu | `/admin/kesiapan-operasional` |
| Task | TA2.5 |
| Status | ⬜ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § AD-10 |
| Diperbarui | 2026-12-07 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Admin untuk memantau kesiapan perangkat setiap Pertemuan dan mencatat kendala nonperangkat. Kesiapan dihitung dari kebutuhan laptop setiap Pertemuan, unit yang dialokasikan, dan unit yang sudah terdistribusi, dan Pertemuan yang belum siap dalam jendela peringatan masuk ke Daftar Tindak Lanjut. Admin dapat mencatat koreksi status kesiapan dengan alasan. Kendala nonperangkat dicatat dengan Pertemuan terdampak, kategori (sekolah tutup, listrik atau jaringan, atau lainnya), uraian, pihak terkait, tindakan, dan status penanganan.

## 2. User story

**AD-10.1** Sebagai Admin, saya ingin melihat status kesiapan perangkat setiap Pertemuan yang dihitung dari data pengantaran agar Pertemuan yang belum siap terlihat sebelum hari pelaksanaan.

**AD-10.2** Sebagai Admin, saya ingin Pertemuan yang belum siap dalam jendela peringatan masuk ke Daftar Tindak Lanjut agar tidak ada Pertemuan yang terlewat.

**AD-10.3** Sebagai Admin, saya ingin mencatat koreksi status kesiapan dengan alasan tanpa menimpa status otomatis agar kondisi lapangan tercatat dengan jujur.

**AD-10.4** Sebagai Admin, saya ingin mencatat kendala nonperangkat beserta tindakan dan status penanganannya agar penyelesaian kendala dapat dipantau.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-AD-10.1 | Setiap Pertemuan menampilkan status kesiapan Belum Siap, Sebagian Siap, Siap, atau Tidak Diketahui berdasarkan data pengantaran perangkat. Pertemuan di sekolah yang memakai komputer sendiri ditampilkan sebagai Perangkat Sekolah. | 🟡 | Perhitungan, halaman, dan API selesai. Jumlah unit dialokasikan/terdistribusi lewat antarmuka `DeviceCounts` yang sementara mengembalikan Tidak Diketahui; tersambung saat AD-30/31 (TA3.2) ada. |
| AC-AD-10.2 | Pertemuan yang belum Siap dalam jendela peringatan yang ditetapkan Owner muncul pada Daftar Tindak Lanjut. | 🟡 | Butir `readiness` dibuka/ditutup otomatis oleh `edukom:sync-readiness` dan saat koreksi. Jendela kosong = Belum Dikonfigurasi (tanpa butir). Belum Siap nyata menunggu AD-30/31. |
| AC-AD-10.3 | Admin dapat mencatat koreksi status kesiapan dengan alasan. Koreksi ditampilkan berdampingan dengan status otomatis dan tidak menimpanya. | ✅ | Riwayat koreksi terpisah, status otomatis tetap; koreksi terbaru berlaku. |
| AC-AD-10.4 | Admin mencatat kendala nonperangkat dan perkembangannya dengan status Terbuka, Ditangani, atau Selesai. Status Selesai wajib disertai tindakan akhir. | ✅ | Kendala terkunci setelah Selesai; riwayat perkembangan tersimpan. |
| AC-AD-10.5 | Penyesuaian jadwal akibat kendala dilakukan melalui AD-09. | ✅ | Kendala tidak mengubah jadwal; tiap Pertemuan terdampak punya tautan ke halaman Jadwal. |

## 4. Kondisi kode saat ini

TA2.5 (2026-12-13): `App\Domain\Readiness` (`Readiness`, `ReadinessMonitor`, `ReadinessCorrections`, `NonDeviceIssues`, `DeviceCounts`/`NullDeviceCounts`), API `/api/v1/readiness` dan `/api/v1/non-device-issues`, halaman `/admin/kesiapan-operasional`, perintah `edukom:sync-readiness`. Belum tersambung: data inventaris/distribusi (AD-30/31).

## 5. Ketergantungan

- AD-08 (Terbit), AD-30/31 (inventaris & distribusi)

## 6. Rancangan data, API, dan halaman

- **Tabel:** koreksi kesiapan (hanya tambah; menyimpan status otomatis saat koreksi), kendala nonperangkat, tabel pivot Pertemuan terdampak, dan riwayat perkembangan kendala (status, catatan, penulis). Lihat migration `2026_12_13_000001_create_readiness_tables`.
- **Status otomatis:** komputer sekolah → Perangkat Sekolah; data unit tidak ada → Tidak Diketahui; terdistribusi ≥ kebutuhan → Siap; ada alokasi/distribusi tetapi kurang → Sebagian Siap; selainnya Belum Siap. Kebutuhan dari `ScheduleBoard::meetingNeeds()` (sama dengan papan jadwal).
- **API (`role:admin`):** `GET /readiness`, `POST /meetings/{id}/readiness-corrections`, `GET|POST /non-device-issues`, `GET /non-device-issues/{id}`, `POST /non-device-issues/{id}/updates`. Halaman Blade memakai Domain yang sama.
- **Audit:** `meeting.readiness_corrected`, `non_device_issue.created`, `non_device_issue.updated`.
- **Tindak Lanjut:** penyebab baru `readiness`, dibuka untuk Pertemuan Terbit dalam jendela `readiness_warning_window_days` yang Belum/Sebagian Siap, ditutup otomatis saat Siap atau Pertemuan lewat/dibatalkan.

## 7. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.

## 8. Pertanyaan terbuka

- Sambungan `DeviceCounts` ke inventaris AD-30/31 saat TA3.2.
- Nilai jendela peringatan belum ditetapkan Owner (default kosong).

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-07 | Dibuat dari SRS revisi dosen 2026-12-07 + analisis kode `feat/ui-admin` |
| 2026-12-13 | TA2.5: AC-10.3–10.5 ✅, 10.1–10.2 🟡 (menunggu AD-30/31); rancangan bagian 6 diisi |
