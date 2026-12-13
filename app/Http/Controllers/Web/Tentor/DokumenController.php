<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Administration\TutorDocuments;
use App\Domain\Tutor\CurrentTutor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DokumenController extends Controller
{
    public function index(Request $request): View
    {
        return view('tentor.dokumen', ['items' => TutorDocuments::list(CurrentTutor::for($request->user()))]);
    }
}
