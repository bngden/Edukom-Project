<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\ParameterGroup;
use App\Enums\RateType;
use App\Http\Controllers\Controller;
use App\Models\HonorComponent;
use App\Models\PolicyParameter;
use Illuminate\View\View;

/**
 * Peninjauan komponen honorarium dan parameter kebijakan (AD-28). Hanya baca; perubahan hanya oleh Owner.
 */
class PengaturanKebijakanController extends Controller
{
    public function parameters(): View
    {
        $parameters = PolicyParameter::query()->with(['versions' => fn ($q) => $q->openOn(today())])->orderBy('sort_order')->get();

        return view('admin.kebijakan.parameter', ['groups' => $parameters->groupBy(fn (PolicyParameter $p) => $p->group->label())]);
    }

    public function parameter(PolicyParameter $policyParameter): View
    {
        $policyParameter->load(['versions' => fn ($q) => $q->history()]);

        return view('admin.kebijakan.parameter-detail', ['parameter' => $policyParameter, 'retention' => $policyParameter->group === ParameterGroup::Retention]);
    }

    public function components(): View
    {
        $components = HonorComponent::query()->with(['rates' => fn ($q) => $q->openOn(today()), 'tierSets' => fn ($q) => $q->openOn(today())->with('tiers')])->orderBy('sort_order')->get();

        return view('admin.kebijakan.komponen', ['components' => $components]);
    }

    public function component(HonorComponent $honorComponent): View
    {
        $honorComponent->load($honorComponent->rate_type === RateType::DistanceTiers
            ? ['tierSets' => fn ($q) => $q->history()->with('tiers')]
            : ['rates' => fn ($q) => $q->history()]);

        return view('admin.kebijakan.komponen-detail', ['honor' => $honorComponent]);
    }
}
