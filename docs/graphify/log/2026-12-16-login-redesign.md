# Redesign halaman masuk (2026-12-16)
- Branch `feat/login-redesign`; sumber: `Design Edukom Login.zip` (desktop + mobile).
- `resources/views/auth/login.blade.php` ditulis ulang: kartu 2 panel (foto dokumentasi-2 + lapisan biru, kisi piksel, slogan) dan formulir; ponsel memakai header biru dengan logo putih.
- Kontrak backend tetap: `route('login.store')`, field `email`/`password`, pesan galat `auth`, `data-password-toggle`, `data-pending-label`.
- Animasi: efek ketik "Selamat Datang" (ketik, tahan, hapus, ulang; lebar dicadangkan), getar kartu + kedipan merah + pesan turun + fokus ke kata sandi saat gagal, hover/tekan tombol. Menghormati `prefers-reduced-motion`.
- Aset baru: `resources/css/login.css`, `resources/js/login.js` (input Vite).
- Tautan "Lupa kata sandi?" di desain tidak dipasang karena tidak ada rutenya.
