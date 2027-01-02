# PRD KR-02 — Serah Terima Pengantaran Perangkat

| Atribut | Nilai |
|---|---|
| Kode SRS | KR-02 (revisi 2026-12-07) |
| Peran | Kurir |
| Menu | `/kurir/tugas/{id}/serah-terima` |
| Task | TKR3 |
| Status | ✅ |
| Sumber | `docs/srs/SRS_Edukom_Revisi.md` § KR-02, § 5.4.2, § 5.4.3 |
| Diperbarui | 2026-12-11 |

## 1. Tujuan dan kebutuhan fungsional

Sistem harus menyediakan fasilitas bagi Kurir untuk mencatat serah terima setiap unit saat pengantaran dan pemasangan di sekolah mitra. Kurir memindai label QR setiap unit, atau mengetik kode aset bila label rusak, lalu sistem mencocokkannya dengan daftar tugas. Kurir mengunggah foto hasil pemasangan yang diambil langsung dari kamera saat berada di dalam area sekolah, dan mencatat penerima di sekolah. Data yang dicatat adalah unit, waktu, lokasi, foto, dan penerima; unit yang berhasil diserahkan menjadi Terdistribusi dan tugas selesai setelah seluruh unit diserahkan.

Berlaku untuk jenis kegiatan **Pengantaran** dan **Pengantaran Unit Cadangan**.

## 2. User story

**KR-02.1** Sebagai Kurir, saya ingin memindai label QR setiap unit atau mengetik kode aset bila label rusak agar unit yang saya serahkan tercatat dengan benar.

**KR-02.2** Sebagai Kurir, saya ingin mengetahui alasan bila unit ditolak karena tidak ada dalam daftar tugas agar saya tidak menyerahkan unit yang salah.

**KR-02.3** Sebagai Kurir, saya ingin mengunggah foto hasil pemasangan dari kamera saat berada di sekolah dan mencatat penerimanya agar serah terima memiliki bukti yang sah.

**KR-02.4** Sebagai Kurir, saya ingin tugas pengantaran selesai otomatis setelah seluruh unit diserahkan agar Admin langsung mengetahui perangkat sudah siap.

## 3. Acceptance criteria dan status

Status: ✅ terpenuhi · 🟡 sebagian / perlu disesuaikan · ⬜ belum · ⏸ ditunda (menunggu modul lain)

| Kode | Kriteria | Status | Catatan implementasi |
|---|---|---|---|
| AC-KR-02.1 | Kurir memindai label QR setiap unit satu per satu, hanya pada tugas pengantaran miliknya. | ✅ | `Handovers::checkScan`; layar `/kurir/tugas/{id}/serah-terima`; API `POST /courier/assignments/{id}/scans`. Test: `KurirHandoverTest`. |
| AC-KR-02.2 | Unit yang tidak ada dalam daftar tugas atau statusnya sudah tidak tersedia ditolak beserta alasannya, dan Admin menerima pemberitahuan. | ✅ | Alasan `NOT_IN_ASSIGNMENT`/`ALREADY_SCANNED`/`DEVICE_NOT_AVAILABLE`; dicatat di `handover_records`; notifikasi `handover.scan_rejected` ke Admin. |
| AC-KR-02.3 | Kurir mengunggah foto hasil pemasangan yang diambil langsung dari kamera. Foto yang diambil di luar area sekolah ditolak sebagai bukti. | ✅ | Foto dari input kamera (`capture=environment`); lokasi dibaca saat kirim lalu diperiksa `LocationCheck` (batas area sekolah). Server tidak dapat memastikan foto bukan dari galeri — pengamanan ada di lokasi + waktu server. |
| AC-KR-02.4 | Unit yang berhasil dipindai dan didukung foto yang sah berubah status menjadi Terdistribusi dengan lokasi sekolah tujuan. | ✅ | `Handovers::confirmDelivery` memanggil `DistributionAssignments::scan` → Terdistribusi di sekolah tujuan; bukti per unit di `handover_records`. |
| AC-KR-02.5 | Tugas pengantaran menjadi Selesai setelah seluruh unit dalam daftar berhasil diserahkan. | ✅ | Selesai otomatis saat tidak ada unit Pending; notifikasi `distribution.completed` ke Admin. |
| AC-KR-02.6 | Bila label QR rusak, Kurir dapat mengetik kode aset secara manual, dan pencatatan tersebut ditandai sebagai pemindaian manual. | ✅ | `scan_method = manual` untuk kode ketikan. |
| AC-KR-02.7 | Lokasi dibaca hanya saat foto bukti diambil dan hanya diterima bila ketelitiannya memenuhi batas yang ditetapkan Owner. Kurir wajib mengizinkan akses lokasi dan kamera; bila ditolak, sistem menampilkan petunjuk untuk mengaktifkannya. | ✅ | `max_location_accuracy_meters` dipakai `LocationCheck`; panduan izin Chrome Android dan Safari iOS tanpa jalur lewati. |

## 4. Kondisi kode saat ini

Belum ada kode untuk kebutuhan ini. Sudah tersedia: titik lokasi + batas area per sekolah (AD-01), parameter
`max_location_accuracy_meters` (T1.1, bawaan 50 m), ketentuan berkas unggahan (T1.1), `Audit::record`, `Notifier`.

## 5. Pekerjaan

- [ ] Layar serah terima: daftar unit tugas dengan penanda Belum/Sudah dipindai, penghitung "x dari n unit".
- [ ] Pemindaian memakai komponen pemindai dari TKR1 (KR-05); unit dipindai **satu per satu**.
- [ ] Input kode aset manual → `scan_method = manual` (AC-KR-02.6).
- [ ] Domain `Handovers::scanForDelivery(assignment, code)`: tolak bila unit tidak ada di daftar, sudah dipindai, atau status perangkat bukan Tersedia — kembalikan kode alasan (`NOT_IN_ASSIGNMENT`, `ALREADY_SCANNED`, `DEVICE_NOT_AVAILABLE`) dan pesan Indonesia; kirim notifikasi `handover.scan_rejected` ke Admin.
- [ ] Layanan bersama `LocationCheck` (Haversine terhadap titik sekolah + batas area sekolah; tolak bila `accuracy > max_location_accuracy_meters`). Dipakai ulang oleh TN-14 dan KR-03 — tulis di `app/Domain/Shared` atau sejenis, bukan di modul Kurir.
- [ ] Ambil foto dari kamera (bukan galeri), kompres di klien, baca Geolocation `enableHighAccuracy: true` **hanya pada saat itu**; kirim koordinat + `accuracy` ke server. Hasil pemeriksaan (diterima/ditolak, jarak, ketelitian) disimpan untuk AD-32.
- [ ] Bila izin kamera/lokasi ditolak: tampilkan panduan per peramban (Chrome Android, Safari iOS), tidak ada jalur lewati (USA-04).
- [ ] Isian penerima di sekolah (nama, jabatan/peran opsional).
- [ ] Tindakan `Handovers::confirmDelivery` dalam satu transaksi dengan `lockForUpdate` perangkat: unit → Terdistribusi, `location = sekolah tujuan`; tugas Ditugaskan → Sedang Berjalan pada unit pertama; → Selesai saat seluruh unit (selain yang dikeluarkan Admin) berstatus selesai; notifikasi `assignment.completed` ke Admin.
- [ ] Token idempoten per kiriman (header/field `client_token`) — kirim ulang tidak menggandakan catatan (REL-04).
- [ ] Audit: `handover.unit_delivered`, `handover.scan_rejected`, `handover.photo_rejected_location`, `assignment.completed`.

## 6. Rancangan data (usulan — difinalkan di rencana agent)

`handover_records` (dibuat di task ini, dibaca AD-32):

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint | |
| `assignment_id`, `assignment_item_id`, `device_id` | FK | |
| `direction` | string | `delivery` / `pickup` |
| `scan_method` | string | `qr` / `manual` |
| `scanned_at` | `DATETIME(6)` | waktu server |
| `photo_file_id` | FK berkas | disk privat (AD-38) |
| `latitude`, `longitude` | decimal(10,7) | dibaca saat foto |
| `accuracy_m` | integer | |
| `distance_m` | integer | jarak ke titik sekolah |
| `location_ok` | bool | hasil `LocationCheck` |
| `recipient_name` | string null | pengantaran |
| `client_token` | uuid unik | idempotensi |
| `client_info` | json | user agent / identitas perangkat klien (SEC-10) |

Upaya yang ditolak (unit salah, lokasi di luar area) juga dicatat — mis. tabel `handover_attempts` atau kolom `result` —
agar Admin dapat melihatnya di AD-32.

## 7. API dan halaman

- `POST /api/v1/courier/assignments/{id}/scans` — `{code, method}` → hasil cocok/tolak + alasan.
- `POST /api/v1/courier/assignments/{id}/deliveries` — multipart: foto, koordinat, ketelitian, penerima, `client_token`, daftar unit yang dipindai.
- Halaman `/kurir/tugas/{id}/serah-terima` (hanya bila tugas berjenis pengantaran/cadangan dan statusnya Ditugaskan/Sedang Berjalan).

## 8. Ditunda / ketergantungan

- TKR1 (pemindai), TKR2 (rincian tugas); ❌ AD-30 (status/lokasi perangkat), ❌ AD-31 (daftar unit), AD-32 (layar pemantauan Admin).
- Penanda lokasi tidak wajar (SEC-11) cukup disimpan datanya; tampilan tinjauan ada di AD-32.
- Mode luring penuh untuk serah terima **tidak** dalam lingkup (REL-04, Q14); hanya kirim ulang idempoten.

## 9. Test wajib

- Satu test per AC di bagian 3, ditambah matriks akses semua peran.
- Pindai unit di luar daftar / berstatus Rusak/Perbaikan/Hilang/Nonaktif → ditolak dengan alasan + notifikasi Admin.
- Foto dengan koordinat di luar batas area sekolah atau ketelitian > parameter → ditolak, status unit tidak berubah.
- Kirim ulang dengan `client_token` sama → satu catatan.
- Dua permintaan paralel untuk unit yang sama → satu berhasil (REL-03).
- Unit terakhir diserahkan → tugas Selesai + notifikasi Admin.
- Kurir lain / tugas penjemputan → 403/422.
- Waktu dari server walaupun klien mengirim waktu lain (SEC-10).

## 10. Pertanyaan terbuka

- Foto hasil pemasangan: **satu foto per tugas** (meliputi semua unit yang dipasang) atau satu foto per unit? SRS menyebut "unit yang dipindai dan didukung foto yang sah" tanpa jumlah. Usulan: satu foto per kelompok unit yang dikirim bersamaan, minimal satu per tugas.
- Apakah penerima di sekolah cukup nama, atau perlu tanda tangan/nomor kontak?
- Bila serah terima baru sebagian dan hari berganti, apakah tugas tetap Sedang Berjalan sampai Admin bertindak?

## Riwayat dokumen

| Tanggal | Perubahan |
|---|---|
| 2026-12-16 | TKR3: status implementasi diperbarui (Serah terima pengantaran) |
| 2026-12-11 | Dibuat dari SRS revisi dosen 2026-12-07 § KR-02 |

## Perubahan keputusan pemilik modul Kurir (2026-12-29)

Pemilik modul Kurir memutuskan menyederhanakan serah terima pengantaran. Keputusan ini berbeda dari narasi KR-02 dan user story KR-02.3 di SRS; berkas SRS tidak diubah.

- Isian nama dan jabatan penerima di sekolah dihapus dari layar, validasi, API `POST /api/v1/courier/assignments/{id}/deliveries`, catatan unit ("Penerima: ..."), dan audit `handover.unit_delivered`.
- Bukti serah terima cukup foto hasil pemasangan dari kamera Kurir. Judul langkah di layar: "2. Foto hasil pemasangan".
- Kolom `handover_records.recipient_name` dan `recipient_role` tetap ada (boleh kosong) agar riwayat lama tidak hilang. Tidak ada migrasi.
- Tetap berlaku: pindai satu per satu atau ketik kode, foto wajib, pemeriksaan area sekolah, `client_token` idempoten, tugas selesai otomatis.
- Butir "Isian penerima di sekolah" pada bagian 5 dan pertanyaan terbuka tentang penerima di bagian 10 tidak lagi berlaku.
