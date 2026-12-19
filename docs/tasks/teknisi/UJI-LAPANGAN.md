# Daftar Uji Lapangan Teknisi (TTK4)

Alamat uji: `http://43.173.19.98:8000`. Akun: `tkn001@edukom.test` (kata sandi dari `DEMO_TEKNISI_PASSWORD` di `.env`).
Data contoh: tambahkan `DEMO_TEKNISI_PASSWORD=` (min. 8 karakter) ke `.env`, lalu `php artisan db:seed --class=TeknisiDemoSeeder` (hanya `APP_ENV=local`, idempoten). Lima tiket dibuat:

| Tiket (urutan) | Kondisi | Dipakai untuk skenario |
|---|---|---|
| 1 | Terbuka, perangkat masih di sekolah | 2 |
| 2 | Terbuka, perangkat di kantor | 3 |
| 3 | Dikerjakan, 1 tindakan + 1 suku cadang | 4, 5 |
| 4 | Dikerjakan, siap diselesaikan (tindakan, tanggal selesai, biaya terisi) | 6 |
| 5 | Diajukan Tidak Dapat Diperbaiki | 7 |

Yang dicek di sini adalah tampilan dan sentuhan di ponsel; logika sudah dicakup tes otomatis (`tests/Feature/Teknisi`).

| # | Skenario | Hasil yang diharapkan | Lulus |
|---|---|---|---|
| 1 | Masuk sebagai Teknisi di lebar 360 px | Beranda Teknisi, tanpa scroll horizontal; menu bawah memuat Tiket dan Pindai | ☐ |
| 2 | Buka tiket 1 | Peringatan "menunggu dijemput Kurir"; tombol Mulai dikerjakan nonaktif | ☐ |
| 3 | Buka tiket 2, isi tanggal mulai, tekan Mulai dikerjakan | Status Dikerjakan; Admin menerima notifikasi | ☐ |
| 4 | Tiket 3: tambah tindakan, tambah suku cadang, hapus salah satunya | Daftar berubah, pesan sukses tampil, tombol hapus berukuran nyaman disentuh | ☐ |
| 5 | Tiket 3: isi biaya "350.000" lalu simpan | Tampil "Rp 350.000"; tanggal selesai di masa depan ditolak dengan pesan jelas | ☐ |
| 6 | Tiket 4: Selesaikan perbaikan → dialog → Selesaikan | Status Selesai Diperbaiki, tiket terkunci; di Admin perangkat Tersedia dan laporan Ditutup | ☐ |
| 7 | Tiket 5: buka | Tertulis menunggu konfirmasi Admin; tidak ada tombol aksi. Setelah Admin menyetujui, perangkat Nonaktif | ☐ |
| 8 | Tiket 3: Ajukan Tidak Dapat Diperbaiki dengan alasan kosong, lalu terisi | Pertama ditolak di dalam dialog (dialog tetap terbuka), kedua terkirim | ☐ |
| 9 | Pindai QR perangkat tiket di kamera | Profil perangkat dengan riwayat perbaikan | ☐ |
| 10 | Foto gejala dari laporan (bila ada) | Foto tampil di rincian tiket, tidak terbuka tanpa login | ☐ |
