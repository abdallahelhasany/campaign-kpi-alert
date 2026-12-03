<?php

namespace Tests\Unit;

use App\Enums\KpiMetric;
use App\Services\Kpi\KpiCalculator;
use PHPUnit\Framework\TestCase;

class KpiCalculatorTest extends TestCase
{
    private function totals(array $rows): array
    {
        return (new KpiCalculator)->totals(array_map(fn ($r) => (object) $r, $rows));
    }

    public function test_rolling_window_sums_before_dividing(): void
    {
        $calc = new KpiCalculator;
        // Averaging daily CPL would give (10 + 50) / 2 = 30. The window CPL is 220 / 12.
        $totals = $this->totals([
            ['spend' => 100, 'impressions' => 1000, 'clicks' => 10, 'leads' => 10, 'revenue' => 0],
            ['spend' => 120, 'impressions' => 1000, 'clicks' => 10, 'leads' => 2, 'revenue' => 0],
        ]);

        $this->assertSame(18.3333, $calc->value(KpiMetric::Cpl, $totals, 2, 100));
    }

    public function test_ratios_without_a_denominator_are_not_computable(): void
    {
        $calc = new KpiCalculator;
        $totals = $this->totals([['spend' => 0, 'impressions' => 0, 'clicks' => 0, 'leads' => 0, 'revenue' => 0]]);

        $this->assertNull($calc->value(KpiMetric::Cpl, $totals, 1, 100));
        $this->assertNull($calc->value(KpiMetric::Ctr, $totals, 1, 100));
        $this->assertNull($calc->value(KpiMetric::Roas, $totals, 1, 100));
        $this->assertNull($calc->value(KpiMetric::ZeroLeads, $totals, 1, 100));
        $this->assertNull($calc->value(KpiMetric::PacingBehind, $totals, 1, 0.0));
    }

    public function test_ctr_roas_and_pacing(): void
    {
        $calc = new KpiCalculator;
        $totals = $this->totals([['spend' => 90, 'impressions' => 8000, 'clicks' => 200, 'leads' => 3, 'revenue' => 270]]);

        $this->assertSame(2.5, $calc->value(KpiMetric::Ctr, $totals, 1, 100));
        $this->assertSame(3.0, $calc->value(KpiMetric::Roas, $totals, 1, 100));
        $this->assertSame(90.0, $calc->value(KpiMetric::PacingBehind, $totals, 1, 100));
        // The same spend over a 3 day window is measured against 3 days of plan.
        $this->assertSame(30.0, $calc->value(KpiMetric::PacingAhead, $totals, 3, 100));
    }

    public function test_metric_direction(): void
    {
        $this->assertTrue(KpiMetric::Cpl->breaches(12.01, 12));
        $this->assertFalse(KpiMetric::Cpl->breaches(12, 12));
        $this->assertTrue(KpiMetric::Ctr->breaches(0.99, 1));
        $this->assertFalse(KpiMetric::Ctr->breaches(1, 1));
        $this->assertTrue(KpiMetric::ZeroLeads->breaches(0, 1));
    }
}
