<?php

namespace App\Http\Controllers;

use App\Http\Requests\CampaignRequest;
use App\Models\Alert;
use App\Models\Campaign;
use App\Services\Kpi\CampaignSnapshot;
use App\Services\Kpi\TrendChartBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(): View
    {
        $campaigns = Campaign::query()
            ->withCount([
                'rules',
                'rules as breached_rules_count' => fn ($q) => $q->whereNotNull('breached_since'),
            ])
            ->withMax('metrics', 'date')
            ->orderBy('name')
            ->get();

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            'recentAlerts' => Alert::query()->with('campaign')->orderByDesc('fired_on')->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Campaign::class);

        return view('campaigns.form', ['campaign' => new Campaign(['status' => 'active', 'daily_budget' => 0])]);
    }

    public function store(CampaignRequest $request): RedirectResponse
    {
        $campaign = Campaign::create($request->validated());

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Campaign created. Add threshold rules to start monitoring it.');
    }

    public function show(Request $request, Campaign $campaign, CampaignSnapshot $snapshot, TrendChartBuilder $charts): View
    {
        $today = CarbonImmutable::today();
        $rules = $campaign->rules()->orderBy('id')->get();
        $selected = $rules->firstWhere('id', (int) $request->query('rule')) ?? $rules->first();

        return view('campaigns.show', [
            'campaign' => $campaign,
            'rules' => $rules,
            'selected' => $selected,
            'chart' => $selected ? $charts->build($selected->setRelation('campaign', $campaign), $today, config('kpi.chart_days')) : null,
            'snapshot' => $snapshot->for($campaign, $today),
            'alerts' => $campaign->alerts()->orderByDesc('fired_on')->orderByDesc('id')->limit(8)->get(),
            'lastDataDate' => $campaign->metrics()->max('date'),
        ]);
    }

    public function edit(Campaign $campaign): View
    {
        Gate::authorize('update', $campaign);

        return view('campaigns.form', ['campaign' => $campaign]);
    }

    public function update(CampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $campaign->update($request->validated());

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Campaign updated.');
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        Gate::authorize('delete', $campaign);
        $campaign->delete();

        return redirect()->route('campaigns.index')->with('status', 'Campaign deleted with its metrics, rules and alerts.');
    }
}
