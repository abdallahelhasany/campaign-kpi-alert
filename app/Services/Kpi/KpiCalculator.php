<?php

namespace App\Services\Kpi;

use App\Enums\KpiMetric;

/**
 * Pure maths for the KPIs. Takes sums over a window, never touches the database.
 */
class KpiCalculator
{
    /**
     * @param  iterable<object{spend: float|string, impressions: int|string, clicks: int|string, leads: int|string, revenue: float|string}>  $rows
     * @return array{spend: float, impressions: int, clicks: int, leads: int, revenue: float, days_with_data: int}
     */
    public function totals(iterable $rows): array
    {
        $totals = ['spend' => 0.0, 'impressions' => 0, 'clicks' => 0, 'leads' => 0, 'revenue' => 0.0, 'days_with_data' => 0];

        foreach ($rows as $row) {
            $totals['spend'] += (float) $row->spend;
            $totals['impressions'] += (int) $row->impressions;
            $totals['clicks'] += (int) $row->clicks;
            $totals['leads'] += (int) $row->leads;
            $totals['revenue'] += (float) $row->revenue;
            $totals['days_with_data']++;
        }

        $totals['spend'] = round($totals['spend'], 2);
        $totals['revenue'] = round($totals['revenue'], 2);

        return $totals;
    }

    /**
     * The KPI value for a window, or null when it cannot be computed (a ratio with a zero denominator).
     * Missing days inside the window count as zero spend for pacing.
     *
     * @param  array{spend: float, impressions: int, clicks: int, leads: int, revenue: float}  $totals
     */
    public function value(KpiMetric $metric, array $totals, int $windowDays, float $dailyBudget): ?float
    {
        return match ($metric) {
            KpiMetric::Cpl => $totals['leads'] > 0 ? round($totals['spend'] / $totals['leads'], 4) : null,
            KpiMetric::Ctr => $totals['impressions'] > 0 ? round($totals['clicks'] / $totals['impressions'] * 100, 4) : null,
            KpiMetric::Roas => $totals['spend'] > 0 ? round($totals['revenue'] / $totals['spend'], 4) : null,
            KpiMetric::PacingBehind, KpiMetric::PacingAhead => $dailyBudget > 0
                ? round($totals['spend'] / ($dailyBudget * $windowDays) * 100, 4)
                : null,
            KpiMetric::ZeroLeads => $totals['spend'] > 0 ? (float) $totals['leads'] : null,
        };
    }
}
