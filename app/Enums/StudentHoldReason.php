<?php

namespace App\Enums;

/**
 * Alasan baris siswa ditolak atau perlu keputusan Admin (AC-AD-02.3, AC-AD-02.4). Berbeda dari alasan
 * penolakan izin (OW-03): ini alasan teknis hasil pencocokan, bukan daftar yang dikelola Owner.
 */
enum StudentHoldReason: string
{
    case NisnRegistered = 'nisn_registered';
    case NisTaken = 'nis_taken';
    case PossibleDuplicate = 'possible_duplicate';
    case ClassMismatch = 'class_mismatch';

    public function label(): string
    {
        return match ($this) {
            self::NisnRegistered => 'NISN Sudah Terdaftar',
            self::NisTaken => 'NIS Sudah Dipakai',
            self::PossibleDuplicate => 'Kemungkinan Ganda',
            self::ClassMismatch => 'Kelas Tidak Sesuai',
        };
    }

    public function explanation(): string
    {
        return match ($this) {
            self::NisnRegistered => 'NISN ini sudah dimiliki siswa yang terdaftar, jadi tidak dapat dipakai siswa baru. Pakai data siswa yang ada bila orangnya sama, atau periksa ulang NISN-nya.',
            self::NisTaken => 'NIS ini sudah dipakai siswa lain di sekolah ini. Periksa ulang NIS-nya atau kosongkan.',
            self::PossibleDuplicate => 'Sudah ada siswa dengan nama yang sama di kelas ini. Pakai data yang ada bila orangnya sama, atau simpan sebagai siswa baru bila berbeda.',
            self::ClassMismatch => 'Siswa ini sudah terdaftar di kelas lain pada tahun ajaran yang sama. Catat pindah kelas di daftar siswa bila memang pindah.',
        };
    }

    /**
     * Error code API untuk alasan ini.
     */
    public function code(): string
    {
        return match ($this) {
            self::NisnRegistered => 'STUDENT_NISN_EXISTS',
            self::NisTaken => 'STUDENT_NIS_TAKEN',
            self::PossibleDuplicate => 'STUDENT_POSSIBLE_DUPLICATE',
            self::ClassMismatch => 'STUDENT_CLASS_MISMATCH',
        };
    }
}
