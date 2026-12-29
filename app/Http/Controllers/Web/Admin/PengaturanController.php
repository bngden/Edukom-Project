<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Reference\DeviceReferences;
use App\Enums\DeviceReferenceKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\Admin\StoreDeviceReferenceFormRequest;
use App\Http\Requests\Web\Admin\UpdateDeviceReferenceFormRequest;
use App\Models\DeviceReferenceItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Pengaturan (AD-34): daftar rujukan perangkat. Peninjauan komponen honor dan parameter (AD-28) menyusul di halaman ini.
 */
class PengaturanController extends Controller
{
    public function index(Request $request): View
    {
        $kind = DeviceReferenceKind::fromSlug((string) $request->query('daftar')) ?? DeviceReferenceKind::DeviceType;
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';
        $search = is_string($request->query('cari')) ? mb_substr($request->query('cari'), 0, 150) : null;

        return view('admin.pengaturan', [
            'kind' => $kind, 'kinds' => DeviceReferenceKind::cases(), 'status' => $status, 'search' => $search,
            'items' => DeviceReferences::listing($kind, $status, $search),
            'canReorder' => $status === 'all' && blank($search),
        ]);
    }

    public function store(StoreDeviceReferenceFormRequest $request, string $kind): RedirectResponse
    {
        $item = DeviceReferences::create($request->kind(), $request->validated('name'), $request->validated('code_prefix'));

        return to_route('admin.pengaturan', ['daftar' => $item->kind->slug()])->with('status', "\"{$item->name}\" ditambahkan.");
    }

    public function update(UpdateDeviceReferenceFormRequest $request, DeviceReferenceItem $item): RedirectResponse
    {
        DeviceReferences::rename($item, $request->validated('name'), $item->kind === DeviceReferenceKind::IssueCategory ? $request->boolean('is_damage') : null, $request->validated('code_prefix', ''));

        return back()->with('status', 'Nama disimpan.');
    }

    public function move(DeviceReferenceItem $item, string $arah): RedirectResponse
    {
        DeviceReferences::move($item, $arah === 'naik' ? -1 : 1);

        return back();
    }

    public function deactivate(DeviceReferenceItem $item): RedirectResponse
    {
        DeviceReferences::deactivate($item);

        return back()->with('status', "\"{$item->name}\" dinonaktifkan. Data lama tetap menampilkannya.");
    }

    public function activate(DeviceReferenceItem $item): RedirectResponse
    {
        DeviceReferences::activate($item);

        return back()->with('status', "\"{$item->name}\" diaktifkan kembali.");
    }

    public function destroy(DeviceReferenceItem $item): RedirectResponse
    {
        DeviceReferences::delete($item);

        return back()->with('status', "\"{$item->name}\" dihapus.");
    }
}
