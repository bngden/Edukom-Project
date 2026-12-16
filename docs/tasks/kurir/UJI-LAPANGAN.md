# Daftar Uji Lapangan Kurir (TKR6)

Alamat uji: `https://43.173.19.98` (sertifikat self-signed; terima peringatan peramban sekali). Akun: `krr001@edukom.test`.
Data contoh: `php artisan db:seed --class=KurirDemoSeeder` (idempoten) → tugas pengantaran `DST-000001` dan penjemputan `DST-000002`.
Hal di bawah **tidak dapat diuji otomatis** (butuh kamera, GPS, jaringan nyata); centang di ponsel Android (Chrome) dan iPhone (Safari).

| # | Skenario | Hasil yang diharapkan | Lulus |
|---|---|---|---|
| 1 | Masuk sebagai Kurir di lebar 360 px | Beranda Kurir tampil, tanpa scroll horizontal | ☐ |
| 2 | Buka `/kurir/pindai`, izinkan kamera, arahkan ke QR perangkat | Halaman profil perangkat terbuka (di Safari tanpa `BarcodeDetector`, ketik kode) | ☐ |
| 3 | Serah terima pengantaran: pindai 1 unit, ambil foto, kirim di dalam area sekolah | Unit Terdistribusi; layar kembali ke rincian tugas | ☐ |
| 4 | Kirim dari luar area sekolah / lokasi diblokir | Pesan penolakan jelas, unit tidak berubah, bantuan izin lokasi muncul | ☐ |
| 5 | Pemindaian kode unit di luar daftar | Penolakan beralasan; Admin menerima notifikasi | ☐ |
| 6 | Matikan sinyal, buat laporan kendala, nyalakan sinyal | Laporan masuk antrean luring lalu terkirim sendiri; tidak ganda | ☐ |
| 7 | Kirim ulang serah terima setelah sinyal putus di tengah | Tidak tercatat dua kali (token idempoten) | ☐ |
| 8 | Penjemputan: tekan Selesaikan dengan unit belum dipindai | Peringatan memuat daftar kode unit | ☐ |
| 9 | Penjemputan: Laporkan kendala dari satu unit, lalu jemput | Unit Rusak, tetap terhitung dijemput, pindah ke kantor | ☐ |
| 10 | Tandai unit Tidak Ditemukan tanpa alasan, lalu dengan alasan | Pertama ditolak, kedua tersimpan; tugas selesai bila unit lain beres | ☐ |
| 11 | Foto dari galeri (bukan kamera) | Dicatat sebagai batasan: server tidak dapat membedakan; pengaman = lokasi + jam server | ☐ |
