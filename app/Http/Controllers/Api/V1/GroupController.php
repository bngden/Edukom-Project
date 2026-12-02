<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Grouping\GroupDivisions;
use App\Domain\Grouping\GroupMemberships;
use App\Domain\Grouping\SessionPlans;
use App\Enums\Semester;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CalculateSessionPlanRequest;
use App\Http\Requests\Api\V1\ChangeGroupMembershipRequest;
use App\Http\Requests\Api\V1\FinalizeGroupDivisionRequest;
use App\Http\Requests\Api\V1\RenameLearningGroupRequest;
use App\Http\Requests\Api\V1\SaveGroupDraftRequest;
use App\Http\Requests\Api\V1\StoreGroupDivisionRequest;
use App\Http\Requests\Api\V1\UpdateGroupDivisionRequest;
use App\Http\Resources\V1\GroupDivisionResource;
use App\Models\GroupDivision;
use App\Models\GroupMembership;
use App\Models\LearningGroup;
use App\Models\School;
use App\Models\SessionPlan;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Kelompok (Admin)
 *
 * Pembagian kelompok dan rencana sesi (AD-04 / ADM-04).
 */
class GroupController extends Controller
{
    public function index(Request $request, School $school): AnonymousResourceCollection
    {
        $request->validate(['academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/']]);

        $divisions = GroupDivision::query()
            ->where('school_id', $school->id)
            ->when($request->query('academic_year'), fn ($q, $y) => $q->where('academic_year', $y))
            ->with(['classes', 'groups'])
            ->orderBy('grade')
            ->orderBy('id')
            ->paginate(20);

        return GroupDivisionResource::collection($divisions);
    }

    /**
     * Detail pembagian beserta pemeriksaan (AC-ADM-04.4) dan anggota tiap kelompok
     *
     * `on` (YYYY-MM-DD) menampilkan keanggotaan yang berlaku pada tanggal itu untuk pembagian Final.
     */
    public function show(Request $request, School $school, GroupDivision $division): JsonResponse
    {
        abort_unless($division->school_id === $school->id, 404);
        $request->validate(['on' => ['nullable', 'date_format:Y-m-d']]);

        $date = $division->isFinal() ? CarbonImmutable::parse($request->query('on', today()->toDateString())) : null;
        $division->load(['classes', 'groups']);

        $members = GroupMembership::query()
            ->whereIn('learning_group_id', $division->groups->modelKeys())
            ->where(fn ($q) => GroupMembership::applyActiveOn($q, $date))
            ->with('student:id,name,nis,nisn')
            ->get();

        return (new GroupDivisionResource($division))
            ->withCheck(GroupDivisions::check($division, $date))
            ->additional(['members' => $members->map(fn (GroupMembership $m) => [
                'learning_group_id' => $m->learning_group_id,
                'student_id' => $m->student_id,
                'student_name' => $m->student?->name,
                'effective_from' => $m->effective_from?->toDateString(),
            ])->values()->all()])
            ->response();
    }

    /**
     * Buat pembagian kelompok
     *
     * Cakupan satu kelas atau gabungan kelas bertingkat sama. Sistem langsung mengusulkan jumlah kelompok
     * G = ceil(N ÷ C) dan penempatan merata (AC-ADM-04.2, 04.3). Status awal Draf.
     */
    public function store(StoreGroupDivisionRequest $request, School $school): JsonResponse
    {
        $division = GroupDivisions::create($school, $request->validated());

        return (new GroupDivisionResource($division->load(['classes', 'groups'])))
            ->withCheck(GroupDivisions::check($division, null))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateGroupDivisionRequest $request, School $school, GroupDivision $division): GroupDivisionResource
    {
        abort_unless($division->school_id === $school->id, 404);

        $data = $request->validated();
        $division = GroupDivisions::updateBasics($division, collect($data)->except('repropose')->all(), (bool) ($data['repropose'] ?? false));

        return (new GroupDivisionResource($division->load(['classes', 'groups'])))->withCheck(GroupDivisions::check($division, null));
    }

    public function repropose(School $school, GroupDivision $division): GroupDivisionResource
    {
        abort_unless($division->school_id === $school->id, 404);

        $division = GroupDivisions::repropose($division);

        return (new GroupDivisionResource($division->load(['classes', 'groups'])))->withCheck(GroupDivisions::check($division, null));
    }

    /**
     * Simpan Draf
     *
     * Penempatan lengkap: `placements` = daftar {student_id, learning_group_id}; learning_group_id null = belum
     * ditempatkan. Draf boleh menyimpan siswa yang belum ditempatkan (AC-ADM-04.5).
     */
    public function saveDraft(SaveGroupDraftRequest $request, School $school, GroupDivision $division): GroupDivisionResource
    {
        abort_unless($division->school_id === $school->id, 404);

        $placements = collect($request->validated('placements'))
            ->mapWithKeys(fn (array $p) => [(int) $p['student_id'] => $p['learning_group_id'] === null ? null : (int) $p['learning_group_id']])
            ->all();

        $division = GroupDivisions::saveDraft($division, $placements);

        return (new GroupDivisionResource($division->load(['classes', 'groups'])))->withCheck(GroupDivisions::check($division, null));
    }

    /**
     * Tetapkan Final
     *
     * Ditolak (409 GROUP_DIVISION_INCOMPLETE) bila ada siswa belum ditempatkan, siswa ganda, atau kelompok
     * melebihi kapasitas (AC-ADM-04.5).
     */
    public function finalize(FinalizeGroupDivisionRequest $request, School $school, GroupDivision $division): GroupDivisionResource
    {
        abort_unless($division->school_id === $school->id, 404);

        $division = GroupDivisions::finalize($division, $request->validated('effective_from'));

        return (new GroupDivisionResource($division->load(['classes', 'groups'])))
            ->withCheck(GroupDivisions::check($division, $division->finalized_on));
    }

    public function renameGroup(RenameLearningGroupRequest $request, School $school, GroupDivision $division, LearningGroup $group): JsonResponse
    {
        abort_unless($division->school_id === $school->id && $group->group_division_id === $division->id, 404);

        $group = GroupDivisions::renameGroup($group, $request->validated('name'));

        return response()->json(['data' => ['id' => $group->id, 'name' => $group->name]]);
    }

    /**
     * Ubah keanggotaan (setelah Final)
     *
     * Bertanggal berlaku, boleh mundur; `learning_group_id` null = keluarkan dari kelompok (AC-ADM-04.7).
     */
    public function changeMembership(ChangeGroupMembershipRequest $request, School $school, GroupDivision $division): JsonResponse
    {
        abort_unless($division->school_id === $school->id, 404);

        $data = $request->validated();
        $student = Student::query()->findOrFail($data['student_id']);
        $group = $data['learning_group_id'] === null ? null : LearningGroup::query()->findOrFail($data['learning_group_id']);

        GroupMemberships::change($division, $student, $group, $data['effective_from'], $data['reason']);

        $date = CarbonImmutable::parse($data['effective_from']);

        return (new GroupDivisionResource($division->load(['classes', 'groups'])))
            ->withCheck(GroupDivisions::check($division, $date))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Rencana sesi terakhir satu sekolah per semester
     */
    public function sessionPlan(Request $request, School $school): JsonResponse
    {
        $request->validate(['academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'], 'semester' => ['required', 'in:odd,even']]);

        $plan = SessionPlans::latest($school, $request->query('academic_year'), Semester::from($request->query('semester')));

        return response()->json(['data' => $plan === null ? null : self::planPayload($plan)]);
    }

    /**
     * Hitung rencana sesi
     *
     * Dari kelompok Final, jam sekolah, dan durasi sesi. A (laptop layak pakai) dan T (tentor per hari) diisi
     * Admin. Rencana disimpan dan tidak membentuk jadwal (AC-ADM-04.9–04.11).
     */
    public function calculateSessionPlan(CalculateSessionPlanRequest $request, School $school): JsonResponse
    {
        $plan = SessionPlans::calculate($school, $request->validated());

        return response()->json(['data' => self::planPayload($plan)], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private static function planPayload(SessionPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'academic_year' => $plan->academic_year,
            'semester' => $plan->semester->value,
            'inputs' => $plan->inputs,
            'result' => $plan->result,
            'calculated_at' => $plan->created_at?->toIso8601String(),
        ];
    }
}
