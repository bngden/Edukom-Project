<?php

use App\Domain\Calendar\SchoolHours;
use App\Domain\Grouping\GroupMath;
use App\Enums\EnrollmentStatus;
use App\Enums\Role;
use App\Enums\Semester;
use App\Models\AuditLog;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Carbon\CarbonImmutable;
use Database\Seeders\PolicyParameterSeeder;

beforeEach(function () {
    $this->travelTo('2026-11-25 10:00:00');
    $this->withHeaders(spaHeaders());
    // Hanya parameter yang dipakai (durasi sesi 70 menit); seluruh katalog terlalu lambat pada DB daring.
    (new PolicyParameterSeeder)->run(['session_duration_minutes']);

    // Tanpa kerja sama tahun ajaran ini, sekolah dianggap memakai laptop Edukom (jumlah laptop wajib diisi).
    $this->school = School::factory()->create();
    $this->c4a = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'grade' => 4, 'academic_year' => '2026/2027']);
});

/**
 * Daftarkan siswa Tervalidasi pada kelas; mengembalikan id siswa.
 *
 * @return list<int>
 */
function enrollStudents(SchoolClass $class, int $count, array $attributes = []): array
{
    return collect(range(1, $count))->map(fn (int $i) => StudentEnrollment::factory()
        ->for($class->school)->for($class, 'schoolClass')
        ->for(Student::factory()->named(sprintf('Siswa %s %03d', $class->name, $i)))
        ->create(['academic_year' => $class->academic_year, 'started_on' => '2026-07-13', 'status' => EnrollmentStatus::Validated, ...$attributes])
        ->student_id)->all();
}

function divisionPayload(array $classIds, array $overrides = []): array
{
    return ['academic_year' => '2026/2027', 'class_ids' => $classIds, 'laptops_per_group' => 8, 'students_per_laptop' => 2, 'max_members' => 15, ...$overrides];
}

// --- Rumus (contoh SRS) ---

it('menghitung kapasitas dan jumlah kelompok minimum sesuai contoh SRS', function () {
    // AC-ADM-04.2: L = 8, S = 2, B = 15.
    $c = GroupMath::capacity(8, 2, 15);

    expect($c)->toBe(15);
    expect([GroupMath::minimumGroups(30, $c), GroupMath::minimumGroups(31, $c), GroupMath::minimumGroups(0, $c)])->toBe([2, 3, 0]);
    // AC-ADM-04.3: 31 siswa, 3 kelompok.
    expect(GroupMath::evenSizes(31, 3))->toBe([11, 10, 10]);
});

it('menghitung rencana sesi sesuai contoh SRS AC-ADM-04.10', function () {
    $week = collect([1, 2, 3, 4, 5])->mapWithKeys(fn ($d) => [$d => [GroupMath::range('07.30', '11.30')]])->all();

    // a. Kelas 1–6 @14 siswa: K = 6, u = 7; T = 2, t = 1 → p = 2, Q = 3, H = 1.
    $a = GroupMath::sessionPlan(6, 14, 2, 2, 1, 40, false, 70, $week);
    expect([$a['laptop_need_largest'], $a['parallel'], $a['sessions'], $a['max_sessions_per_day'], $a['days']])->toBe([7, 2, 3, 3, 1]);

    // b. Kelas 1–6 @22 siswa, C = 15: K = 12 → Q = 6, H = 2.
    $b = GroupMath::sessionPlan(12, 11, 2, 2, 1, 40, false, 70, $week);
    expect([$b['sessions'], $b['days']])->toBe([6, 2]);

    // c. Jam 07.30–09.30 dan 10.00–12.00 → Qmaks = 2.
    expect(GroupMath::sessionsPerDay([GroupMath::range('07.30', '09.30'), GroupMath::range('10.00', '12.00')], 70))->toBe(2);
});

it('menolak rencana sesi bila p = 0 dan menampilkan sumber daya yang kurang', function () {
    $week = [1 => [GroupMath::range('07.30', '11.30')]];
    $plan = GroupMath::sessionPlan(4, 15, 1, 1, 2, 10, false, 70, $week);

    expect($plan['parallel'])->toBe(0);
    expect($plan['sessions'])->toBeNull();
    expect($plan['shortages'])->toContain('Tentor tersedia (1) kurang dari tentor per sesi (2).');
    expect($plan['shortages'])->toContain('Laptop layak pakai (10) kurang dari kebutuhan kelompok terbesar (15 laptop).');
});

// --- Pembagian kelompok ---

it('membuat pembagian dengan usulan jumlah kelompok dan anggota merata', function () {
    actingAsRole(Role::Admin);
    enrollStudents($this->c4a, 31);

    $data = $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id]))
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.capacity', 15)
        ->json('data');

    expect(array_column($data['groups'], 'name'))->toBe(['Kelompok A', 'Kelompok B', 'Kelompok C']);
    expect(array_column($data['check']['groups'], 'members'))->toBe([11, 10, 10]);
    expect($data['check']['unplaced'])->toBe([]);
    expect(AuditLog::query()->where('action', 'group_division.created')->where('subject_id', $this->school->id)->exists())->toBeTrue();
});

it('hanya siswa Tervalidasi yang aktif yang dihitung', function () {
    actingAsRole(Role::Admin);
    enrollStudents($this->c4a, 3);
    enrollStudents($this->c4a, 1, ['status' => EnrollmentStatus::PendingValidation]);
    StudentEnrollment::query()->latest('id')->first()->replicate()->fill([
        'student_id' => Student::factory()->create()->id, 'status' => EnrollmentStatus::Withdrawn, 'withdrawn_on' => '2026-10-01',
    ])->save();

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id]))
        ->assertCreated()
        ->assertJsonPath('data.check.students', 3);
});

it('data dasar L, S, B wajib bilangan bulat minimal 1', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id], ['laptops_per_group' => 0, 'students_per_laptop' => null, 'max_members' => 'dua']))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['laptops_per_group', 'students_per_laptop', 'max_members']);
});

it('gabungan kelas harus bertingkat sama dan satu kelas hanya pada satu pembagian', function () {
    actingAsRole(Role::Admin);
    $c4b = SchoolClass::factory()->for($this->school)->create(['name' => '4B', 'grade' => 4, 'academic_year' => '2026/2027']);
    $c5a = SchoolClass::factory()->for($this->school)->create(['name' => '5A', 'grade' => 5, 'academic_year' => '2026/2027']);

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id, $c5a->id]))
        ->assertStatus(422)->assertJsonPath('message', 'Gabungan kelas harus bertingkat sama.');

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id, $c4b->id]))->assertCreated();

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$c4b->id]))
        ->assertStatus(409)->assertJsonPath('code', 'CLASS_ALREADY_GROUPED');
});

it('draf boleh menyimpan siswa belum ditempatkan, dan menandai kelompok yang melebihi kapasitas', function () {
    actingAsRole(Role::Admin);
    [$s1, $s2, $s3] = enrollStudents($this->c4a, 3);
    $division = GroupDivision::query()->findOrFail(
        $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id], ['laptops_per_group' => 1, 'students_per_laptop' => 1, 'max_members' => 2]))->json('data.id')
    );
    [$a, $b] = $division->groups->modelKeys();

    $check = $this->putJson("/api/v1/schools/{$this->school->id}/group-divisions/{$division->id}/draft", ['placements' => [
        ['student_id' => $s1, 'learning_group_id' => $a],
        ['student_id' => $s2, 'learning_group_id' => $a],
        ['student_id' => $s3, 'learning_group_id' => null],
    ]])->assertOk()->json('data.check');

    expect($check['unplaced'])->toBe([$s3]);

    $check = $this->putJson("/api/v1/schools/{$this->school->id}/group-divisions/{$division->id}/draft", ['placements' => [
        ['student_id' => $s1, 'learning_group_id' => $a], ['student_id' => $s2, 'learning_group_id' => $a], ['student_id' => $s3, 'learning_group_id' => $a],
    ]])->assertOk()->json('data.check');

    expect($check['over_capacity'])->toBe([$a]);
    expect($check['groups'][1]['members'])->toBe(0);
});

it('menetapkan Final hanya bila semua siswa ditempatkan tepat sekali dan tidak melebihi kapasitas', function () {
    actingAsRole(Role::Admin);
    [$s1, $s2] = enrollStudents($this->c4a, 2);
    $id = $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id]))->json('data.id');
    $group = GroupDivision::query()->findOrFail($id)->groups->first()->id;

    $this->putJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/draft", ['placements' => [
        ['student_id' => $s1, 'learning_group_id' => $group], ['student_id' => $s2, 'learning_group_id' => null],
    ]])->assertOk();

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/finalize", ['effective_from' => '2026-12-01'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'GROUP_DIVISION_INCOMPLETE')
        ->assertJsonPath('errors.status.0', '1 siswa belum ditempatkan.');

    $this->putJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/draft", ['placements' => [
        ['student_id' => $s1, 'learning_group_id' => $group], ['student_id' => $s2, 'learning_group_id' => $group],
    ]])->assertOk();

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/finalize", ['effective_from' => '2026-12-01'])
        ->assertOk()->assertJsonPath('data.status', 'final')->assertJsonPath('data.finalized_on', '2026-12-01');

    expect(GroupMembership::query()->whereNull('effective_from')->exists())->toBeFalse();
    // Setelah Final, draf dan usulan ulang ditolak.
    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/propose")->assertStatus(409)->assertJsonPath('code', 'GROUP_DIVISION_FINAL');
});

it('siswa yang menjadi Tervalidasi setelah Final tampil Belum Ditempatkan', function () {
    actingAsRole(Role::Admin);
    enrollStudents($this->c4a, 2);
    $id = $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id]))->json('data.id');
    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/finalize", ['effective_from' => '2026-11-20'])->assertOk();

    [$late] = enrollStudents($this->c4a, 1, ['started_on' => '2026-11-22']);

    $this->getJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}")
        ->assertOk()
        ->assertJsonPath('data.status', 'final')
        ->assertJsonPath('data.check.unplaced', [$late]);
});

// --- Perubahan keanggotaan setelah Final (AC-ADM-04.7) ---

it('perubahan keanggotaan bertanggal berlaku tidak mengubah keanggotaan sebelum tanggal itu', function () {
    actingAsRole(Role::Admin);
    [$s1, $s2, $s3] = enrollStudents($this->c4a, 3);
    $id = $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id], ['laptops_per_group' => 1, 'students_per_laptop' => 2, 'max_members' => 2]))->json('data.id');
    $division = GroupDivision::query()->findOrFail($id);
    [$a, $b] = $division->groups->modelKeys();
    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/finalize", ['effective_from' => '2026-11-02'])->assertOk();
    $inA = GroupMembership::query()->where('learning_group_id', $a)->pluck('student_id')->first();

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/membership-changes", [
        'student_id' => $inA, 'learning_group_id' => $b, 'effective_from' => '2026-11-16', 'reason' => 'Permintaan wali kelas.',
    ])->assertCreated();

    $groupOn = fn (string $day) => GroupMembership::query()->where('student_id', $inA)
        ->where(fn ($q) => GroupMembership::applyActiveOn($q, CarbonImmutable::parse($day)))->value('learning_group_id');

    expect($groupOn('2026-11-10'))->toBe($a);
    expect($groupOn('2026-11-16'))->toBe($b);
    expect(AuditLog::query()->where('action', 'group_membership.changed')->value('reason'))->toBe('Permintaan wali kelas.');

    // Tanggal berlaku boleh mundur; dua perubahan dengan tanggal yang sama ditolak.
    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/membership-changes", [
        'student_id' => $inA, 'learning_group_id' => $a, 'effective_from' => '2026-11-16', 'reason' => 'Ulang.',
    ])->assertStatus(409)->assertJsonPath('code', 'GROUP_MEMBERSHIP_CHANGE_EXISTS');

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/membership-changes", [
        'student_id' => $inA, 'learning_group_id' => null, 'effective_from' => '2026-11-09', 'reason' => 'Koreksi mundur.',
    ])->assertCreated();

    expect($groupOn('2026-11-05'))->toBe($a);
    expect($groupOn('2026-11-10'))->toBeNull();
    expect($groupOn('2026-11-20'))->toBe($b);
});

it('perubahan keanggotaan hanya untuk pembagian Final dan tidak sebelum tanggal Final', function () {
    actingAsRole(Role::Admin);
    [$s1] = enrollStudents($this->c4a, 1);
    $id = $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id]))->json('data.id');
    $group = GroupDivision::query()->findOrFail($id)->groups->first()->id;
    $payload = ['student_id' => $s1, 'learning_group_id' => $group, 'effective_from' => '2026-11-10', 'reason' => 'Uji.'];

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/membership-changes", $payload)
        ->assertStatus(409)->assertJsonPath('code', 'GROUP_DIVISION_DRAFT');

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/finalize", ['effective_from' => '2026-11-20'])->assertOk();

    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/membership-changes", $payload)
        ->assertStatus(422)->assertJsonValidationErrors(['effective_from']);
});

it('nama kelompok dapat diubah dan unik dalam pembagian', function () {
    actingAsRole(Role::Admin);
    enrollStudents($this->c4a, 20);
    $id = $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id]))->json('data.id');
    [$a, $b] = GroupDivision::query()->findOrFail($id)->groups->modelKeys();

    $this->patchJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/groups/{$a}", ['name' => 'Kelompok Merah'])->assertOk()->assertJsonPath('data.name', 'Kelompok Merah');
    $this->patchJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/groups/{$b}", ['name' => 'Kelompok Merah'])
        ->assertStatus(409)->assertJsonPath('code', 'GROUP_NAME_TAKEN');
});

// --- Rencana sesi ---

it('menghitung dan menyimpan rencana sesi dari kelompok Final dan jam sekolah', function () {
    actingAsRole(Role::Admin);
    // 6 kelas × 14 siswa (contoh SRS 04.10a), jam 07.30–11.30 Senin–Jumat.
    foreach (range(1, 6) as $grade) {
        $class = $grade === 4 ? $this->c4a : SchoolClass::factory()->for($this->school)->create(['name' => $grade.'A', 'grade' => $grade, 'academic_year' => '2026/2027']);
        enrollStudents($class, 14);
        $id = $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$class->id]))->json('data.id');
        $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions/{$id}/finalize", ['effective_from' => '2026-11-02'])->assertOk();
    }
    SchoolHours::replace($this->school, '2026/2027', Semester::Odd, collect(range(1, 5))->map(fn ($d) => ['weekday' => $d, 'starts_at' => '07.30', 'ends_at' => '11.30'])->all());

    $data = $this->postJson("/api/v1/schools/{$this->school->id}/session-plan", [
        'academic_year' => '2026/2027', 'semester' => 'odd', 'tutors_per_day' => 2, 'tutors_per_session' => 1, 'laptops_available' => 40,
    ])->assertCreated()->json('data');

    expect([$data['result']['groups'], $data['result']['laptop_need_largest'], $data['result']['parallel'], $data['result']['sessions'], $data['result']['days']])->toBe([6, 7, 2, 3, 1]);
    expect($data['inputs']['session_minutes'])->toBe(70);

    $this->getJson("/api/v1/schools/{$this->school->id}/session-plan?academic_year=2026/2027&semester=odd")->assertOk()->assertJsonPath('data.id', $data['id']);
});

it('rencana sesi sekolah berlaptop Edukom wajib mengisi laptop layak pakai', function () {
    actingAsRole(Role::Admin);

    $this->postJson("/api/v1/schools/{$this->school->id}/session-plan", ['academic_year' => '2026/2027', 'semester' => 'odd', 'tutors_per_day' => 2, 'tutors_per_session' => 3])
        ->assertStatus(422)->assertJsonValidationErrors(['tutors_per_session']);

    $this->postJson("/api/v1/schools/{$this->school->id}/session-plan", ['academic_year' => '2026/2027', 'semester' => 'odd', 'tutors_per_day' => 2, 'tutors_per_session' => 1])
        ->assertStatus(422)->assertJsonValidationErrors(['laptops_available']);
});

// --- Pemakaian data induk ---

it('kelas yang sudah dibagi ke kelompok tidak dapat dihapus', function () {
    actingAsRole(Role::Admin);
    $this->postJson("/api/v1/schools/{$this->school->id}/group-divisions", divisionPayload([$this->c4a->id]))->assertCreated();

    $this->deleteJson("/api/v1/schools/{$this->school->id}/classes/{$this->c4a->id}")->assertStatus(409)->assertJsonPath('code', 'REFERENCE_IN_USE');
    expect($this->school->isUsed())->toBeTrue();
});

it('pembagian sekolah lain tidak dapat dibuka lewat sekolah ini', function () {
    actingAsRole(Role::Admin);
    $other = GroupDivision::factory()->create();

    $this->getJson("/api/v1/schools/{$this->school->id}/group-divisions/{$other->id}")->assertNotFound();
});

// --- Halaman ---

it('admin membuat pembagian lewat halaman lalu melihat penempatan dan rencana sesi', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);
    enrollStudents($this->c4a, 3);

    $this->post(route('admin.kelompok.store', $this->school), [
        'academic_year' => '2026/2027', 'class_ids' => [(string) $this->c4a->id],
        'laptops_per_group' => '8', 'students_per_laptop' => '2', 'max_members' => '15',
    ])->assertRedirect()->assertSessionHas('status');

    $this->get(route('admin.kelompok', ['sekolah' => $this->school->id, 'tahun' => '2026/2027', 'semester' => 'odd']))
        ->assertOk()
        ->assertSee('Kelompok A')
        ->assertSee('Kapasitas')
        ->assertSee('15 siswa')
        ->assertSee('Siswa 4A 001')
        ->assertSee('Tetapkan Final')
        ->assertSee('Belum ada rencana sesi untuk semester ini.');
});

it('menu Kelompok kini halaman sungguhan, bukan kerangka', function () {
    $this->withoutVite();
    actingAsRole(Role::Admin);

    $this->get('/admin/kelompok')->assertOk()->assertDontSee('Halaman ini belum tersedia');
});

// --- Hak akses ---

it('peran selain admin tidak dapat mengakses Kelompok', function (Role $role) {
    actingAsRole($role);

    $this->getJson("/api/v1/schools/{$this->school->id}/group-divisions")->assertForbidden();
    $this->postJson("/api/v1/schools/{$this->school->id}/session-plan", [])->assertForbidden();
    $this->get('/admin/kelompok')->assertForbidden();
})->with('all_roles_except_admin');

it('tamu menerima 401', function () {
    $this->getJson("/api/v1/schools/{$this->school->id}/group-divisions")->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
});
