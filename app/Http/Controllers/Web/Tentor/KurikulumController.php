<?php

namespace App\Http\Controllers\Web\Tentor;

use App\Domain\Administration\CurriculumAttachments;
use App\Domain\Tutor\CurrentTutor;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KurikulumController extends Controller
{
    public function index(Request $request): View
    {
        return view('tentor.kurikulum', ['items' => CurriculumAttachments::list(CurrentTutor::for($request->user()))]);
    }
}
