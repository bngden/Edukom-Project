<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Tutor\TutorAccounts;
use App\Domain\Tutor\TutorDistances;
use App\Domain\Tutor\Tutors;
use App\Enums\DistanceSource;
use App\Enums\TutorInactiveReason;
use App\Enums\TutorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\ChangeTutorStatusFormRequest;
use App\Http\Requests\Web\Admin\SetDistanceFormRequest;
use App\Http\Requests\Web\Admin\StoreTutorFormRequest;
use App\Http\Requests\Web\Admin\UpdateTutorFormRequest;
use App\Models\School;
use App\Models\Tutor;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Tentor (AD-05): profil, status keaktifan bertanggal berlaku, dan jarak ke sekolah.
 */
class TentorController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null;

        $tutors = Tutor::query()
            ->search($search)
            ->with('statusChanges')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Status dihitung dari riwayat perubahan, jadi disaring setelah data dimuat.
        if ($status !== null) {
            $tutors->setCollection(
                $tutors->getCollection()->filter(fn (Tutor $t) => $t->statusOn()->value === $status)->values(),
            );
        }

        return view('admin.tentor.index', [
            'tutors' => $tutors,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Tutor $tutor): View
    {
        // Sekolah tiap jarak diambil dari overviewFor(), jadi relasi distances.school tidak perlu dimuat.
        $tutor->load(['statusChanges.author', 'distances']);

        return view('admin.tentor.show', [
            'tutor' => $tutor,
            'status' => $tutor->statusOn(),
            'canDelete' => Tutors::canDelete($tutor),
            'account' => TutorAccounts::status($tutor),
            'distances' => TutorDistances::overviewFor($tutor),
            'statuses' => TutorStatus::cases(),
            'reasons' => TutorInactiveReason::cases(),
        ]);
    }

    public function store(StoreTutorFormRequest $request): RedirectResponse
    {
        $tutor = Tutors::create($request->validated());

        return to_route('admin.tentor.show', $tutor)->with('status', "Tentor \"{$tutor->name}\" ditambahkan.");
    }

    public function update(UpdateTutorFormRequest $request, Tutor $tutor): RedirectResponse
    {
        Tutors::update($tutor, $request->validated());

        return back()->with('status', 'Profil tentor disimpan.');
    }

    public function destroy(Tutor $tutor): RedirectResponse
    {
        Tutors::delete($tutor);

        return to_route('admin.tentor')->with('status', 'Tentor dihapus.');
    }

    public function changeStatus(ChangeTutorStatusFormRequest $request, Tutor $tutor): RedirectResponse
    {
        $change = Tutors::changeStatus($tutor, $request->validated());

        return back()->with('status', sprintf(
            'Status %s berlaku sejak %s dicatat.',
            $change->status->label(),
            Format::date($change->effective_from, short: true),
        ));
    }

    public function resendInvitation(Tutor $tutor): RedirectResponse
    {
        $tutor = Tutors::resendInvitation($tutor);

        return back()->with('status', "Undangan aktivasi dikirim ulang ke {$tutor->email}.");
    }

    public function setDistance(SetDistanceFormRequest $request, Tutor $tutor): RedirectResponse
    {
        $school = School::query()->findOrFail($request->validated('school_id'));

        TutorDistances::set(
            $tutor,
            $school,
            (float) $request->validated('km'),
            DistanceSource::Manual,
            $request->validated('note'),
        );

        return back()->with('status', "Jarak ke {$school->name} disimpan.");
    }
}
