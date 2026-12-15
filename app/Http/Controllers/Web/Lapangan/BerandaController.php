<?php

namespace App\Http\Controllers\Web\Lapangan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('lapangan.beranda', ['user' => $user, 'p' => $user->role->value, 'unread' => $user->unreadNotifications()->count()]);
    }
}
