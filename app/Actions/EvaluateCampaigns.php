<?php

namespace App\Actions;

use App\Models\AlertRule;
use App\Models\Campaign;
use App\Services\Kpi\RunSummary;
use Carbon\CarbonImmutable;

/** Runs every enabled rule of every active campaign (or one campaign) for a date. */
class EvaluateCampaigns
{
    public function __construct(private readonly EvaluateRule $evaluateRule) {}

    public function handle(CarbonImmutable $asOf, ?Campaign $campaign = null, bool $notify = true): RunSummary
    {
        $summary = new RunSummary;

        AlertRule::query()
            ->where('enabled', true)
            ->when($campaign, fn ($q) => $q->where('campaign_id', $campaign->id))
            ->whereHas('campaign', fn ($q) => $q->where('status', 'active'))
            ->orderBy('id')
            ->each(fn (AlertRule $rule) => $summary->add($this->evaluateRule->handle($rule, $asOf, $notify)));

        return $summary;
    }
}
