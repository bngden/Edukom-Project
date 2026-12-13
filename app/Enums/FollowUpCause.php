<?php

namespace App\Enums;

/**
 * Penyebab butir tindak lanjut. checkKey(): pemeriksaan jadwal (ScheduleChecks) yang menentukan apakah penyebabnya
 * sudah diperbaiki; null = hanya diselesaikan Admin dengan catatan.
 */
enum FollowUpCause: string
{
    case Cooperation = 'cooperation';
    case TutorStatus = 'tutor_status';
    case GroupMembership = 'group_membership';
    case Enrollment = 'enrollment';
    case SchoolHours = 'school_hours';
    case Calendar = 'calendar';
    case Laptop = 'laptop';
    case Readiness = 'readiness';
    case Assessment = 'assessment';
    case Placement = 'placement';
    case Target = 'target';
    case Reminder = 'reminder';
    case Replacement = 'replacement';
    case TutorAvailability = 'tutor_availability';

    public function label(): string
    {
        return match ($this) {
            self::Cooperation => 'Masa kerja sama berubah',
            self::TutorStatus => 'Status tentor berubah',
            self::GroupMembership => 'Anggota kelompok berubah',
            self::Enrollment => 'Keikutsertaan siswa berubah',
            self::SchoolHours => 'Jam sekolah berubah',
            self::Calendar => 'Libur atau tanggal tidak efektif berubah',
            self::Laptop => 'Data laptop belum dicatat',
            self::Readiness => 'Perangkat belum siap',
            self::Assessment => 'Kegiatan penilaian berubah',
            self::Placement => 'Siswa belum masuk kelompok',
            self::Target => 'Jumlah Pertemuan terbit kurang dari target',
            self::Reminder => 'Tanggal tidak efektif mendekat',
            self::Replacement => 'Kasus Penggantian menunggu penanganan',
            self::TutorAvailability => 'Ketersediaan tentor berubah',
        };
    }

    public function checkKey(): ?string
    {
        return match ($this) {
            self::Cooperation => 'cooperation',
            self::TutorStatus => 'tutor_active',
            self::SchoolHours => 'school_hours',
            self::Calendar => 'calendar',
            self::TutorAvailability => 'availability',
            default => null,
        };
    }
}
