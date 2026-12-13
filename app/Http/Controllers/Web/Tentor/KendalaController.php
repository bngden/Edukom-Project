<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Inventory\TutorDevices;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KendalaController extends Controller
{
    public function index(Request $request): View
    {
        return view('tentor.kendala', ['reports' => TutorDevices::mine($request->user())]);
    }
}
