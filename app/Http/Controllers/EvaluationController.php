<?php

namespace App\Http\Controllers;

use App\Actions\EvaluateCampaigns;
use App\Models\Campaign;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class EvaluationController extends Controller
{
    /** Run the rules of one campaign now, the same way the scheduled command does. */
    public function store(Campaign $campaign, EvaluateCampaigns $evaluate): RedirectResponse
    {
        Gate::authorize('manageRules', $campaign);

        $summary = $evaluate->handle(CarbonImmutable::today(), $campaign);

        return redirect()->route('campaigns.show', $campaign)->with('status', sprintf(
            'Evaluated %d rule(s): %d new alert(s), %d recovered, %d held back by cooldown.',
            $summary->rules,
            $summary->counts['breach'] + $summary->counts['reminder'],
            $summary->counts['recovery'],
            $summary->counts['suppressed'],
        ));
    }
}
