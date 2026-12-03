<?php

namespace App\Services\Kpi;

use App\Models\AlertRule;
use App\Models\CampaignMetric;
use Carbon\CarbonImmutable;

class RuleEvaluator
{
    public function __construct(private readonly KpiCalculator $calculator) {}

    /**
     * Evaluate one rule as of a date. The window always ends the day before $asOf, so a
     * "yesterday" rule looks at one full day and a rolling rule at the last three full days.
     */
    public function evaluate(AlertRule $rule, CarbonImmutable $asOf): Evaluation
    {
        $end = $asOf->startOfDay()->subDay();
        $start = $end->subDays($rule->window->days() - 1);
        $threshold = $rule->metric->fixedThreshold() ?? $rule->threshold;

        $rows = CampaignMetric::query()
            ->where('campaign_id', $rule->campaign_id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $totals = $this->calculator->totals($rows);

        if ($rows->isEmpty()) {
            return new Evaluation(Evaluation::NO_DATA, null, $threshold, $start, $end, $totals);
        }

        $value = $this->calculator->value($rule->metric, $totals, $rule->window->days(), $rule->campaign->daily_budget);

        if ($value === null) {
            return new Evaluation(Evaluation::NOT_EVALUABLE, null, $threshold, $start, $end, $totals);
        }

        $status = $rule->metric->breaches($value, $threshold) ? Evaluation::BREACHED : Evaluation::WITHIN_LIMIT;

        return new Evaluation($status, $value, $threshold, $start, $end, $totals);
    }
}
