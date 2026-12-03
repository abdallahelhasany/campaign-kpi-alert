<?php

namespace Tests\Support;

use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use App\Models\AlertRule;
use App\Models\Campaign;
use App\Models\CampaignMetric;
use Carbon\CarbonImmutable;

trait BuildsCampaigns
{
    protected CarbonImmutable $today;

    protected function setUpToday(): void
    {
        $this->today = CarbonImmutable::parse('2026-12-10');
        $this->travelTo($this->today->setTime(9, 0));
    }

    protected function campaign(array $attributes = []): Campaign
    {
        return Campaign::factory()->create($attributes + ['daily_budget' => 100, 'notify_email' => 'ads@example.test']);
    }

    /** Add a daily row. $daysAgo = 1 is yesterday relative to the frozen today. */
    protected function metric(Campaign $campaign, int $daysAgo, array $values = []): CampaignMetric
    {
        return CampaignMetric::create($values + [
            'campaign_id' => $campaign->id,
            'date' => $this->today->subDays($daysAgo)->toDateString(),
            'spend' => 100,
            'impressions' => 10000,
            'clicks' => 200,
            'leads' => 10,
            'revenue' => 300,
        ]);
    }

    protected function rule(Campaign $campaign, KpiMetric $metric, float $threshold, RuleWindow $window = RuleWindow::Yesterday, array $extra = []): AlertRule
    {
        return $campaign->rules()->create($extra + [
            'metric' => $metric,
            'window' => $window,
            'threshold' => $threshold,
            'severity' => Severity::Warning,
            'cooldown_days' => 3,
            'enabled' => true,
        ]);
    }
}
