<?php

namespace App\Http\Controllers;

use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use App\Http\Requests\AlertRuleRequest;
use App\Models\AlertRule;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RuleController extends Controller
{
    public function index(Campaign $campaign): View
    {
        return view('rules.index', $this->viewData($campaign, new AlertRule([
            'metric' => KpiMetric::Cpl,
            'window' => RuleWindow::Rolling3,
            'severity' => Severity::Warning,
            'cooldown_days' => 3,
            'enabled' => true,
        ])));
    }

    public function edit(Campaign $campaign, AlertRule $rule): View
    {
        Gate::authorize('manageRules', $campaign);

        return view('rules.index', $this->viewData($campaign, $rule));
    }

    public function store(AlertRuleRequest $request, Campaign $campaign): RedirectResponse
    {
        $campaign->rules()->create($request->ruleData());

        return redirect()->route('campaigns.rules.index', $campaign)->with('status', 'Rule added.');
    }

    public function update(AlertRuleRequest $request, Campaign $campaign, AlertRule $rule): RedirectResponse
    {
        $rule->update($request->ruleData());

        return redirect()->route('campaigns.rules.index', $campaign)->with('status', 'Rule saved.');
    }

    public function destroy(Campaign $campaign, AlertRule $rule): RedirectResponse
    {
        Gate::authorize('manageRules', $campaign);
        $rule->delete();

        return redirect()->route('campaigns.rules.index', $campaign)->with('status', 'Rule deleted. Past alerts stay in the history.');
    }

    /** @return array<string, mixed> */
    private function viewData(Campaign $campaign, AlertRule $editing): array
    {
        return [
            'campaign' => $campaign,
            'rules' => $campaign->rules()->orderBy('id')->get(),
            'editing' => $editing,
        ];
    }
}
