<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $role = $request->user()->role;

        if ($role === Role::Owner) {
            return redirect()->route('owner.beranda');
        }

        if ($role === Role::Admin) {
            return redirect()->route('admin.beranda');
        }

        if ($role === Role::Tentor) {
            return redirect()->route('tentor.beranda');
        }

        if ($role === Role::Kurir) {
            return redirect()->route('kurir.beranda');
        }

        if ($role === Role::Teknisi) {
            return redirect()->route('teknisi.beranda');
        }

        return view('beranda', ['roleLabel' => $role->label()]);
    }
}
