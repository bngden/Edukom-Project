<x-mail::message>
# Halo, {{ $tutorName }}

Admin Edukom sudah mendaftarkan Anda sebagai tentor. Buat kata sandi untuk mulai memakai akun Anda.

<x-mail::button :url="$url">
Buat kata sandi
</x-mail::button>

Tautan ini hanya dapat dipakai sekali dan berlaku {{ $expiresInDays }} hari. Bila sudah tidak berlaku, minta Admin mengirim ulang undangan.

Salam,<br>
CV Edukom Jaya Abadi
</x-mail::message>
