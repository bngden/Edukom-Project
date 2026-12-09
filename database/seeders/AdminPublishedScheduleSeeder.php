<?php

namespace Database\Seeders;

use App\Domain\Scheduling\Schedules;
use App\Enums\Role;
use App\Models\MeetingTutor;
use App\Models\Schedule;
use App\Models\ScheduleRow;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Melengkapi jadwal demo SD Negeri 2 Depok sampai Terbit, agar pemantauan target (AD-03) dan jadwal ulang atau
 * pembatalan Pertemuan (AD-09) langsung dapat dicoba. Hanya APP_ENV=local. Jalankan setelah AdminDemoSeeder:
 * php artisan db:seed --class=AdminPublishedScheduleSeeder. Dilewati bila jadwalnya sudah Terbit.
 *
 * Berjalan lewat Domain Actions yang sama dengan halaman Jadwal: setiap baris ditunjuk ulang dengan dasar koordinasi
 * (sekaligus membuang Pertemuan yang tanggalnya sudah lewat), penyusunan diselesaikan, lalu jadwal diterbitkan dengan
 * konfirmasi jumlah laptop.
 */
class AdminPublishedScheduleSeeder extends Seeder
{
    private const SCHOOL = 'SD Negeri 2 Depok (demo)';

    private const NOTE = 'Demo: dikonfirmasi lewat telepon.';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('AdminPublishedScheduleSeeder hanya untuk APP_ENV=local.');
        }

        $school = School::query()->where('name', self::SCHOOL)->first();
        $schedule = $school === null ? null : Schedule::query()->where('school_id', $school->id)->latest('id')->first();

        if ($schedule === null) {
            throw new RuntimeException('Jadwal demo belum ada. Jalankan php artisan db:seed --class=AdminDemoSeeder terlebih dahulu.');
        }

        if ($schedule->isPublished()) {
            $this->command?->info('Jadwal demo sudah Terbit, dilewati.');

            return;
        }

        $admin = User::query()->where('role', Role::Admin)->where('is_active', true)->first();

        if ($admin === null) {
            throw new RuntimeException('Belum ada akun Admin aktif. Jalankan php artisan db:seed terlebih dahulu.');
        }

        // Riwayat perubahan mencatat Admin sebagai pelaku, sama seperti input lewat halaman.
        Auth::setUser($admin);

        if ($schedule->isDraft()) {
            $this->assignAll($schedule);
            $schedule = Schedules::complete($schedule);
        }

        Schedules::publish($schedule, confirmLaptopCheck: true);

        $schedule->refresh();
        $this->command?->info("Jadwal demo {$schedule->periodLabel()} Terbit dengan {$schedule->meetings()->count()} Pertemuan.");
    }

    /**
     * Tunjuk ulang setiap baris dengan tentor yang sama dan dasar koordinasi terisi. Pertemuan dibentuk ulang, sehingga
     * tanggal yang sudah lewat hari ini tidak ikut (pemeriksaan 9).
     */
    private function assignAll(Schedule $schedule): void
    {
        $rows = ScheduleRow::query()->where('schedule_id', $schedule->id)->with('agreementRow')->get();

        foreach ($rows as $row) {
            $existing = MeetingTutor::query()
                ->whereIn('meeting_id', $row->meetings()->select('id'))
                ->whereNotNull('coordination_note')
                ->pluck('coordination_note', 'tutor_id');

            Schedules::assignRow($schedule, $row->agreementRow, [
                'tutor_id' => $row->tutor_id,
                'second_tutor_id' => $row->second_tutor_id,
                'coordination_notes' => collect($row->tutorIds())->mapWithKeys(fn (int $id) => [$id => $existing[$id] ?? self::NOTE])->all(),
            ]);
        }
    }
}
