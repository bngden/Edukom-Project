<?php

use App\Enums\EnrollmentStatus;
use App\Enums\PayrollPeriodStatus;
use App\Enums\Role;
use App\Models\GroupDivision;
use App\Models\LearningGroup;
use App\Models\PayrollPeriod;
use App\Models\Program;
use App\Models\ScheduleAgreement;
use App\Models\ScheduleAgreementRow;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolCooperation;
use App\Models\StudentEnrollment;
use App\Models\Tutor;
use App\Models\TutorStatusChange;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
});

it('meringkas sekolah dan kerja sama yang berjalan hari ini', function () {
    actingAsRole(Role::Admin);

    $withCooperation = School::factory()->create(['name' => 'SD Negeri 1 Depok']);
    SchoolCooperation::factory()->for($withCooperation)->create(['start_date' => '2026-07-13', 'end_date' => '2026-12-18']);
    $soonest = School::factory()->create(['name' => 'SD Kanisius Sleman']);
    SchoolCooperation::factory()->for($soonest)->create(['start_date' => '2026-07-13', 'end_date' => '2026-11-30']);

    // Tidak dihitung berjalan: belum mulai, sudah berakhir.
    SchoolCooperation::factory()->for(School::factory())->create(['start_date' => '2027-01-04', 'end_date' => '2027-06-20']);
    SchoolCooperation::factory()->ended()->for(School::factory())->create();
    School::factory()->inactive()->create();

    $data = $this->getJson('/api/v1/admin/overview')->assertOk()->json('data');

    expect($data['schools'])->toBe(['active' => 4, 'inactive' => 1, 'without_active_cooperation' => 2]);
    expect($data['cooperations']['active'])->toBe(2);
    expect(array_column($data['cooperations']['ending_soon'], 'school_name'))->toBe(['SD Kanisius Sleman', 'SD Negeri 1 Depok']);
    expect($data['cooperations']['ending_soon'][0])->toMatchArray(['end_date' => '2026-11-30', 'days_left' => 5]);
});

it('menghitung siswa yang aktif hari ini, bukan yang sudah keluar atau belum mulai', function () {
    actingAsRole(Role::Admin);
    $class = SchoolClass::factory()->create(['academic_year' => '2026/2027']);
    $enroll = fn (array $attributes = []) => StudentEnrollment::factory()
        ->for($class->school)->for($class, 'schoolClass')
        ->create(['academic_year' => '2026/2027', 'started_on' => '2026-07-13', ...$attributes]);

    $enroll();
    $enroll(['status' => EnrollmentStatus::PendingValidation]);
    $enroll()->forceFill(['status' => EnrollmentStatus::Withdrawn, 'withdrawn_on' => '2026-10-01'])->save();
    $enroll(['started_on' => '2027-01-05']);

    $data = $this->getJson('/api/v1/admin/overview')->assertOk()->json('data');

    expect($data['students'])->toBe(['active' => 2, 'pending_validation' => 1]);
});

it('status tentor mengikuti perubahan terakhir yang berlaku, dan cuti berakhir pada tanggal kembali', function () {
    actingAsRole(Role::Admin);
    [$active, $resigned, $backFromLeave, $onLeave, $reactivated, $scheduled] = Tutor::factory()->count(6)->create();
    $change = fn (Tutor $t, string $status, string $from, ?string $returnOn = null) => TutorStatusChange::query()->forceCreate([
        'tutor_id' => $t->id, 'status' => $status, 'effective_from' => $from, 'return_on' => $returnOn,
        'reason_code' => $status === 'inactive' ? ($returnOn ? 'leave' : 'resign') : null,
    ]);

    $change($resigned, 'inactive', '2026-11-01');
    $change($backFromLeave, 'inactive', '2026-10-01', '2026-11-20');
    $change($onLeave, 'inactive', '2026-11-10', '2026-12-10');
    $change($reactivated, 'inactive', '2026-09-01');
    $change($reactivated, 'active', '2026-11-01');
    $change($scheduled, 'inactive', '2026-12-01');

    $data = $this->getJson('/api/v1/admin/overview')->assertOk()->json('data');

    // Sama dengan Tutor::statusOn untuk setiap tentor (AC-ADM-05.4, 05.5).
    $expected = Tutor::with('statusChanges')->get()->filter(fn (Tutor $t) => $t->statusOn()->value === 'inactive')->count();
    expect($data['tutors'])->toBe(['active' => 4, 'inactive' => 2]);
    expect($data['tutors']['inactive'])->toBe($expected);
});

it('memisahkan kesepakatan Lengkap dan Belum Lengkap (versi terbaru, sekolah aktif)', function () {
    actingAsRole(Role::Admin);
    $school = School::factory()->create();
    $group = LearningGroup::query()->create(['group_division_id' => GroupDivision::factory()->for($school)->create()->id, 'name' => 'Kelompok A']);
    $withRow = function (ScheduleAgreement $a) use ($group) {
        ScheduleAgreementRow::query()->create(['schedule_agreement_id' => $a->id, 'program_id' => Program::factory()->create()->id, 'learning_group_id' => $group->id, 'weekday' => 1, 'starts_at' => '07:30:00']);

        return $a;
    };

    $old = $withRow(ScheduleAgreement::factory()->for($school)->filled()->create());
    $withRow(ScheduleAgreement::factory()->for($school)->filled()->create(['supersedes_id' => $old->id]));  // Lengkap, terbaru
    ScheduleAgreement::factory()->for($school)->filled()->create();                                     // tanpa baris
    $withRow(ScheduleAgreement::factory()->for($school)->create());                                      // tanpa blangko
    $withRow(ScheduleAgreement::factory()->for(School::factory()->inactive())->filled()->create());      // sekolah nonaktif

    $data = $this->getJson('/api/v1/admin/overview')->assertOk()->json('data');

    expect($data['schedule_agreements'])->toBe(['complete' => 1, 'incomplete' => 2]);
});

it('bulan tanpa periode penggajian dianggap terbuka, periode yang ada memakai statusnya', function () {
    actingAsRole(Role::Admin);

    expect($this->getJson('/api/v1/admin/overview')->json('data.payroll_period'))
        ->toMatchArray(['year' => 2026, 'month' => 11, 'status' => 'open', 'status_label' => 'Terbuka', 'exists' => false]);

    PayrollPeriod::factory()->month(2026, 11)->create(['status' => PayrollPeriodStatus::Closed]);

    expect($this->getJson('/api/v1/admin/overview')->json('data.payroll_period'))
        ->toMatchArray(['status' => 'closed', 'status_label' => 'Ditutup', 'exists' => true]);
});

it('halaman Beranda Admin menampilkan angka yang sama dengan API', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);
    $school = School::factory()->create(['name' => 'SD Negeri 2 Depok']);
    SchoolCooperation::factory()->for($school)->create(['start_date' => '2026-07-13', 'end_date' => '2026-12-18']);
    Tutor::factory()->count(3)->create();

    $this->get('/admin')
        ->assertOk()
        ->assertSeeInOrder(['Sekolah mitra aktif', '1', 'Siswa aktif hari ini', '0', 'Tentor aktif', '3'])
        ->assertSee('SD Negeri 2 Depok')
        ->assertSee('23 hari lagi')
        ->assertSee('November 2026')
        ->assertSee('Terbuka');
});

it('peran selain admin tidak dapat membuka ringkasan Beranda Admin', function (Role $role) {
    actingAsRole($role);

    $this->getJson('/api/v1/admin/overview')->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
})->with('all_roles_except_admin');

it('tamu menerima 401', function () {
    $this->getJson('/api/v1/admin/overview')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});
