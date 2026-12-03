<?php

namespace App\Services\Kpi;

use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Models\Campaign;
use App\Models\CampaignMetric;
use Carbon\CarbonImmutable;

/** KPI values of a campaign for the two standard windows, shown as the cards on its dashboard. */
class CampaignSnapshot
{
    public function __construct(private readonly KpiCalculator $calculator) {}

    /**
     * @return array<string, array{label: string, start: string, end: string, has_data: bool, totals: array<string, float|int>, values: array<string, float|null>}>
     */
    public function for(Campaign $campaign, CarbonImmutable $asOf): array
    {
        $end = $asOf->startOfDay()->subDay();
        $rows = CampaignMetric::query()
            ->where('campaign_id', $campaign->id)
            ->whereBetween('date', [$end->subDays(2)->toDateString(), $end->toDateString()])
            ->get();

        $snapshot = [];
        foreach (RuleWindow::cases() as $window) {
            $start = $end->subDays($window->days() - 1);
            $inWindow = $rows->filter(fn ($r) => $r->date->betweenIncluded($start, $end));
            $totals = $this->calculator->totals($inWindow);

            $snapshot[$window->value] = [
                'label' => $window->label(),
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'has_data' => $inWindow->isNotEmpty(),
                'totals' => $totals,
                'values' => [
                    'cpl' => $this->calculator->value(KpiMetric::Cpl, $totals, $window->days(), $campaign->daily_budget),
                    'ctr' => $this->calculator->value(KpiMetric::Ctr, $totals, $window->days(), $campaign->daily_budget),
                    'roas' => $this->calculator->value(KpiMetric::Roas, $totals, $window->days(), $campaign->daily_budget),
                    'pacing' => $this->calculator->value(KpiMetric::PacingBehind, $totals, $window->days(), $campaign->daily_budget),
                ],
            ];
        }

        return $snapshot;
    }
}
