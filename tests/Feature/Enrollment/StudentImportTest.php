<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

/**
 * Unggah berkas CSV siswa sesuai templat (AC-AD-02.5).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->withHeaders(spaHeaders());
    $this->school = School::factory()->create();
    $this->c4a = SchoolClass::factory()->for($this->school)->create(['name' => '4A', 'academic_year' => '2026/2027']);
    $this->c4b = SchoolClass::factory()->for($this->school)->create(['name' => '4B', 'academic_year' => '2026/2027']);
});

function csvUpload(string $content, string $name = 'siswa.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

function importCsv(string $content): TestResponse
{
    return test()->post(
        '/api/v1/schools/'.test()->school->id.'/students/import',
        ['academic_year' => '2026/2027', 'file' => csvUpload($content)],
        spaHeaders(),
    );
}

it('menyimpan baris yang benar dan melaporkan baris yang ditolak dengan nomor baris dan alasannya', function () {
    actingAsRole(Role::Admin);
    Student::factory()->named('Siswa Lama')->create(['nisn' => '0099999999']);

    $csv = "\u{FEFF}nama;kelas;tanggal_mulai;nis;nisn\r\n"
        ."Rizky Pratama;4A;2026-07-13;1001;0011111111\r\n"   // baris 2: tersimpan
        .";4A;2026-07-13;;\r\n"                               // baris 3: nama kosong
        ."Dewi Lestari;5C;13/07/2026;;\r\n"                   // baris 4: kelas belum ada
        ."\r\n"                                               // baris 5: kosong, dilewati
        ."Bayu Saputra;4b;13/7/2026;1002;\r\n"                // baris 6: tersimpan, kelas tidak peka huruf
        ."Nadia Putri;4A;31-02-2026;;\r\n"                    // baris 7: tanggal tidak valid
        ."Siti Aminah;4A;2026-07-13;1001;\r\n"                // baris 8: NIS dipakai Rizky
        ."Budi Santoso;4A;2026-07-13;;0099999999\r\n";        // baris 9: NISN terdaftar

    $data = importCsv($csv)->assertOk()->json('data');

    expect($data['saved'])->toBe(2);
    expect($data['already'])->toBe(0);
    expect(array_column($data['rejected'], 'row'))->toBe([3, 4, 7, 8, 9]);
    expect($data['rejected'][0]['reasons'][0])->toContain('Nama siswa wajib');
    expect($data['rejected'][1]['reasons'][0])->toContain('Kelas "5C" belum ada');
    expect($data['rejected'][2]['reasons'][0])->toContain('tidak dikenali');
    expect($data['rejected'][3]['reasons'][0])->toContain('NIS Sudah Dipakai');
    expect($data['rejected'][4]['reasons'][0])->toContain('NISN Sudah Terdaftar')->toContain('Tambah siswa');

    expect(StudentEnrollment::query()->count())->toBe(2);
    expect(StudentEnrollment::query()->where('school_class_id', $this->c4b->id)->value('started_on')->toDateString())->toBe('2026-07-13');
    expect(AuditLog::query()->where('action', 'student_import.completed')->exists())->toBeTrue();
});

it('mengunggah ulang berkas yang sama tidak membuat siswa ganda', function () {
    actingAsRole(Role::Admin);
    $csv = "nama,kelas,tanggal_mulai,nis,nisn\nRizky Pratama,4A,2026-07-13,1001,0011111111\n";

    importCsv($csv)->assertOk()->assertJsonPath('data.saved', 1);
    importCsv($csv)->assertOk()->assertJsonPath('data.saved', 0)->assertJsonPath('data.already', 1)->assertJsonCount(0, 'data.rejected');

    expect(Student::query()->count())->toBe(1);
});

it('menolak berkas tanpa kolom wajib atau tanpa baris data', function () {
    actingAsRole(Role::Admin);

    importCsv("nama;nis\nRizky;1001\n")->assertStatus(422)->assertJsonValidationErrors('file');
    importCsv("nama;kelas;tanggal_mulai;nis;nisn\n")->assertStatus(422)->assertJsonValidationErrors('file');
});

it('menolak berkas yang bukan CSV', function () {
    actingAsRole(Role::Admin);

    $this->post(
        "/api/v1/schools/{$this->school->id}/students/import",
        ['academic_year' => '2026/2027', 'file' => UploadedFile::fake()->create('siswa.pdf', 10, 'application/pdf')],
        spaHeaders(),
    )->assertStatus(422)->assertJsonValidationErrors('file');
});

it('templat berisi baris judul kolom', function () {
    actingAsRole(Role::Admin);

    $content = $this->get('/api/v1/students/import-template')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->getContent();

    expect(trim($content, "\u{FEFF}\r\n"))->toBe('nama;kelas;tanggal_mulai;nis;nisn');
});

it('hanya admin yang dapat mengunggah berkas siswa', function (Role $role) {
    actingAsRole($role);

    importCsv("nama;kelas;tanggal_mulai\nRizky;4A;2026-07-13\n")->assertForbidden();
})->with('all_roles_except_admin');

it('halaman Peserta & Kelas menampilkan hasil unggah dan baris yang ditolak', function () {
    actingAsRole(Role::Admin);

    $this->post("/admin/peserta-kelas/{$this->school->id}/siswa/impor", [
        '_bag' => 'import',
        'academic_year' => '2026/2027',
        'file' => csvUpload("nama;kelas;tanggal_mulai\nRizky Pratama;4A;2026-07-13\nDewi;9Z;2026-07-13\n", 'kelas-4.csv'),
    ])->assertRedirect();

    $this->get("/admin/peserta-kelas?sekolah={$this->school->id}&tahun=2026/2027&tab=siswa")
        ->assertOk()
        ->assertSee('Hasil unggah kelas-4.csv')
        ->assertSee('1 siswa tersimpan.')
        ->assertSee('Kelas &quot;9Z&quot; belum ada', false);
});

it('dialog Tambah siswa membandingkan data yang diisi dengan siswa lama dan hanya menawarkan pilihan yang sah', function () {
    actingAsRole(Role::Admin);
    Student::factory()->named('Rizky Pratama')->create(['nisn' => '0012345678']);
    $url = "/admin/peserta-kelas/{$this->school->id}/siswa/{$this->c4a->id}";
    $page = "/admin/peserta-kelas?sekolah={$this->school->id}&tahun=2026/2027&tab=siswa";

    $this->post($url, ['_bag' => 'student', 'academic_year' => '2026/2027', 'school_class_id' => $this->c4a->id,
        'name' => 'Siti Nurhaliza', 'nisn' => '0012345678', 'started_on' => '2026-07-13'])->assertRedirect();

    $this->get($page)
        ->assertOk()
        ->assertSee('NISN Sudah Terdaftar')
        ->assertSee('Siswa yang sudah terdaftar')
        ->assertSee('Rizky Pratama')
        ->assertSee('Pakai data siswa yang ada')
        ->assertDontSee('Simpan sebagai siswa baru');
});

it('menerima kelas bernama angka saja seperti "1" dan campuran seperti "1A"', function () {
    actingAsRole(Role::Admin);
    $c1 = SchoolClass::factory()->for($this->school)->create(['name' => '1', 'academic_year' => '2026/2027']);
    $c1a = SchoolClass::factory()->for($this->school)->create(['name' => '1A', 'academic_year' => '2026/2027']);

    $csv = "nama;kelas;tanggal_mulai\r\n"
        ."Anak Satu;1;2026-07-13\r\n"
        ."Anak Satu A;1A;2026-07-13\r\n"
        ."Anak Dua;2;2026-07-13\r\n";

    $data = importCsv($csv)->assertOk()->json('data');

    expect($data['saved'])->toBe(2);
    expect(array_column($data['rejected'], 'row'))->toBe([4]);
    expect($data['rejected'][0]['reasons'][0])->toContain('Kelas "2" belum ada');
    expect(StudentEnrollment::query()->where('school_class_id', $c1->id)->count())->toBe(1);
    expect(StudentEnrollment::query()->where('school_class_id', $c1a->id)->count())->toBe(1);
});
