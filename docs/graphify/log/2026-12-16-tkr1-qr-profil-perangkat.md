# TKR1 — QR profil perangkat dan pemindai

- Branch: feat/TKR1-qr-profil-perangkat
- Cakupan: Isi QR kini tautan `/p/{kode aset}` (dulu hanya kode). Halaman profil perangkat `/p/{kode}` (data aset, kendala terbuka, riwayat transaksi: serah terima, laporan kerusakan, tiket perbaikan) dengan cakupan per peran; pemindai `/kurir/pindai` (kamera BarcodeDetector + input kode). Tanpa migrasi.
- Test: 7 tes baru; suite 1366 lulus; Pint bersih.
