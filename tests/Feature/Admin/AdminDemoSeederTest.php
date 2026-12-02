<?php

use App\Domain\Scheduling\ScheduleChecks;
use App\Enums\GroupDivisionStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\GroupDivision;
use App\Models\Meeting;
use App\Models\ProgramAssignment;
use App\Models\ScheduleDraft;
use App\Models\School;
use App\Models\SessionPlan;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use Database\Seeders\AdminDemoSeeder;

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

    (new AdminDemoSeeder)->run();
    (new AdminDemoSeeder)->run();     // kedua kali dilewati

    // Sekolah: dua aktif (laptop Edukom, komputer sekolah), satu nonaktif.
    expect(School::query()->count())->toBe(3)
        ->and(School::query()->where('is_active', true)->count())->toBe(2);

    // Siswa: 3 kelas × 14 di Depok + 2 kelas × 10 di Kanisius.
    expect(StudentEnrollment::query()->count())->toBe(62);

    // Penetapan program: tiga Siap, satu Belum Lengkap.
    expect(ProgramAssignment::query()->count())->toBe(4);

    // Tentor: satu cuti dan satu keluar hari ini.
    $statuses = Tutor::with('statusChanges')->get()->map(fn (Tutor $t) => $t->statusOn()->value)->countBy()->all();
    expect($statuses)->toBe(['active' => 3, 'inactive' => 2]);

    // Kelompok: 4A + 4B Final (28 siswa → 2 kelompok), 5A Draf.
    $final = GroupDivision::query()->where('status', GroupDivisionStatus::Final)->sole();
    expect($final->groups()->count())->toBe(2)
        ->and(GroupDivision::query()->where('status', GroupDivisionStatus::Draft)->count())->toBe(1);

    expect(SessionPlan::query()->sole()->result['groups'])->toBe(2);

    // Dua draf jadwal mulai Senin depan: yang pertama bisa diterbitkan, yang kedua ditolak karena belum ada dasar koordinasi.
    [$ready, $missing] = ScheduleDraft::query()->with('meetings')->orderBy('id')->get()->all();
    expect($ready->meetings)->not->toBeEmpty()
        ->and(ScheduleChecks::summary(ScheduleChecks::forDraft($ready))['publishable'])->toBeTrue()
        ->and(ScheduleChecks::summary(ScheduleChecks::forDraft($missing))['publishable'])->toBeFalse();

    expect(Meeting::query()->where('status', 'published')->exists())->toBeFalse();

    // Semua dibuat lewat Domain Actions, jadi riwayat perubahan tercatat atas nama Admin.
    expect(AuditLog::query()->where('action', 'school.created')->count())->toBe(3)
        ->and(AuditLog::query()->where('action', 'school.created')->value('actor_role'))->toBe('admin');
});
