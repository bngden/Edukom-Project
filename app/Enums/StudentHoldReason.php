<?php

namespace App\Enums;

/**
 * Alasan baris siswa ditahan (AC-ADM-02.6, 02.11). Berbeda dari alasan penolakan izin (OW-03):
 * ini alasan teknis hasil pencocokan, bukan daftar yang dikelola Owner.
 */
enum StudentHoldReason: string
{
    case ConflictingIdentity = 'conflicting_identity';
    case PossibleDuplicate = 'possible_duplicate';
    case ClassMismatch = 'class_mismatch';

    public function label(): string
    {
        return match ($this) {
            self::ConflictingIdentity => 'Identitas Bertentangan',
            self::PossibleDuplicate => 'Kemungkinan Duplikasi',
            self::ClassMismatch => 'Kelas Tidak Sesuai',
        };
    }

    public function explanation(): string
    {
        return match ($this) {
            self::ConflictingIdentity => 'NIS atau NISN cocok dengan siswa lain, tetapi namanya berbeda.',
            self::PossibleDuplicate => 'Ada siswa di sekolah ini dengan nama yang hampir sama.',
            self::ClassMismatch => 'Siswa sudah terdaftar di kelas lain pada tahun ajaran yang sama.',
        };
    }
}
