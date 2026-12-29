<?php

namespace App\Domain\ApiIndonesia;

use RuntimeException;

/** Layanan API Indonesia tidak bisa dipakai (belum dikonfigurasi, kuota habis, atau gangguan). Pesan aman ditampilkan ke pengguna. */
class ApiIndonesiaUnavailable extends RuntimeException {}
