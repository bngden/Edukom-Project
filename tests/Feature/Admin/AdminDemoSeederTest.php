<?php

use App\Domain\Scheduling\ScheduleChecks;
use App\Enums\GroupDivisionStatus;
use App\Enums\Role;
use App\Enums\ScheduleStatus;
use App\Models\AuditLog;
use App\Models\GroupDivision;
use App\Models\Meeting;
use App\Models\Schedule;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleRow;
use App\Models\School;
use App\Models\SessionPlan;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use Database\Seeders\AdminDemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    // Kamis, 15 Okt 2026: semester Ganjil 2026/2027 berjalan.
    $this->travelTo('2026-10-15 09:00:00');
});

it('AdminDemoSeeder ditolak di luar APP_ENV=local dan butuh akun Admin', function () {
    expect(fn () => (new AdminDemoSeeder)->run())->toThrow(RuntimeException::class, 'AdminDemoSeeder hanya untuk APP_ENV=local.');

    app()->detectEnvironment(fn () => 'local');

    expect(fn () => (new AdminDemoSeeder)->run())->toThrow(RuntimeException::class, 'Belum ada akun Admin aktif.');
});

it('AdminDemoSeeder mengisi data contoh Admin lewat aturan bisnis dan idempoten', function () {
    actingAsRole(Role::Admin);
    auth()->forgetGuards();
    app()->detectEnvironment(fn () => 'local');
    Storage::fake();

    (new AdminDemoSeeder)->run();
    (new AdminDemoSeeder)->run();     // kedua kali dilewati

    // Sekolah: dua aktif (laptop Edukom, komputer sekolah), satu nonaktif.
    expect(School::query()->count())->toBe(3)
        ->and(School::query()->where('is_active', true)->count())->toBe(2);

    // Siswa: 3 kelas × 14 di Depok + 2 kelas × 10 di Kanisius.
    expect(StudentEnrollment::query()->count())->toBe(62);

    // Kesepakatan: Depok Lengkap (dengan blangko), Kanisius Belum Lengkap (blangko belum diunggah).
    $agreements = ScheduleAgreement::query()->with(['rows', 'school'])->get()->mapWithKeys(fn ($a) => [$a->school->name => $a->status()->value]);
    expect($agreements->all())->toBe(['SD Negeri 2 Depok (demo)' => 'complete', 'SD Kanisius Kalasan (demo)' => 'incomplete']);

    // Tentor: satu cuti dan satu keluar hari ini.
    $statuses = Tutor::with('statusChanges')->get()->map(fn (Tutor $t) => $t->statusOn()->value)->countBy()->all();
    expect($statuses)->toBe(['active' => 3, 'inactive' => 2]);

    // Kelompok: Depok 4A + 4B Final (28 siswa → 2 kelompok), 5A Draf; Kanisius 3A Final.
    $final = GroupDivision::query()->where('status', GroupDivisionStatus::Final)->orderBy('id')->firstOrFail();
    expect(GroupDivision::query()->where('status', GroupDivisionStatus::Final)->count())->toBe(2);
    expect($final->groups()->count())->toBe(2)
        ->and(GroupDivision::query()->where('status', GroupDivisionStatus::Draft)->count())->toBe(1);

    expect(SessionPlan::query()->sole()->result['groups'])->toBe(2);

    // Jadwal Draf Depok dari kesepakatan Lengkap: semua baris bertentor; baris terakhir Tidak Lolos (tanpa dasar koordinasi).
    $schedule = Schedule::query()->sole();
    $summary = ScheduleChecks::summary(ScheduleChecks::forSchedule($schedule));
    expect($schedule->status)->toBe(ScheduleStatus::Draft)
        ->and(ScheduleRow::query()->count())->toBe(4)
        ->and($schedule->meetings()->count())->toBeGreaterThan(0)
        ->and($summary['failed'])->not->toBeEmpty()
        ->and(count($summary['failed']))->toBeLessThan($schedule->meetings()->count());

    expect(Meeting::query()->where('status', 'published')->exists())->toBeFalse();

    // Semua dibuat lewat Domain Actions, jadi riwayat perubahan tercatat atas nama Admin.
    expect(AuditLog::query()->where('action', 'school.created')->count())->toBe(3)
        ->and(AuditLog::query()->where('action', 'school.created')->value('actor_role'))->toBe('admin');
});
