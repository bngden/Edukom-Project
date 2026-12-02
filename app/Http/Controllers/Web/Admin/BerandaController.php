<?php

namespace App\Http\Controllers\Web\Admin;

use App\Domain\Admin\AdminOverview;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('admin.beranda', ['overview' => AdminOverview::for($request->user(), today())]);
    }
}
