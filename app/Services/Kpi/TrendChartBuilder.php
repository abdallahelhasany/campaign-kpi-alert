<?php

namespace App\Services\Kpi;

use App\Models\AlertRule;
use App\Models\CampaignMetric;
use Carbon\CarbonImmutable;

/**
 * Builds the points of the dashboard chart: the KPI as the rule sees it on each day
 * (a single day or a trailing window), plus the threshold line.
 */
class TrendChartBuilder
{
    public const WIDTH = 760;

    public const HEIGHT = 260;

    private const PAD_LEFT = 56;

    private const PAD_RIGHT = 16;

    private const PAD_TOP = 16;

    private const PAD_BOTTOM = 32;

    public function __construct(private readonly KpiCalculator $calculator) {}

    /**
     * @return array{
     *   has_data: bool, width: int, height: int, path: string, threshold: float, threshold_y: float,
     *   ticks: list<array{y: float, label: string}>, x_labels: list<array{x: float, label: string}>,
     *   points: list<array{x: float, y: float, date: string, value: float, breached: bool, label: string}>,
     *   plot: array{left: int, right: int, top: int, bottom: int}
     * }
     */
    public function build(AlertRule $rule, CarbonImmutable $asOf, int $days): array
    {
        $asOf = $asOf->startOfDay();
        $windowDays = $rule->window->days();
        $metric = $rule->metric;
        $threshold = $metric->fixedThreshold() ?? $rule->threshold;
        $firstEnd = $asOf->subDays($days);
        $lastEnd = $asOf->subDay();

        $byDate = CampaignMetric::query()
            ->where('campaign_id', $rule->campaign_id)
            ->whereBetween('date', [$firstEnd->subDays($windowDays - 1)->toDateString(), $lastEnd->toDateString()])
            ->get()
            ->keyBy(fn ($row) => $row->date->toDateString());

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $end = $firstEnd->addDays($i);
            $rows = [];
            for ($d = 0; $d < $windowDays; $d++) {
                $row = $byDate->get($end->subDays($d)->toDateString());
                if ($row) {
                    $rows[] = $row;
                }
            }

            $value = $rows
                ? $this->calculator->value($metric, $this->calculator->totals($rows), $windowDays, $rule->campaign->daily_budget)
                : null;

            $series[] = ['date' => $end, 'value' => $value];
        }

        $values = array_filter(array_column($series, 'value'), fn ($v) => $v !== null);
        $max = max([$threshold, ...$values, 0.0001]) * 1.15;

        $left = self::PAD_LEFT;
        $right = self::WIDTH - self::PAD_RIGHT;
        $top = self::PAD_TOP;
        $bottom = self::HEIGHT - self::PAD_BOTTOM;
        $xFor = fn (int $i) => round($left + ($days > 1 ? $i * ($right - $left) / ($days - 1) : ($right - $left) / 2), 1);
        $yFor = fn (float $v) => round($bottom - ($v / $max) * ($bottom - $top), 1);

        $points = [];
        $path = '';
        $drawing = false;
        foreach ($series as $i => $point) {
            if ($point['value'] === null) {
                $drawing = false;

                continue;
            }

            $x = $xFor($i);
            $y = $yFor($point['value']);
            $path .= ($drawing ? 'L' : 'M')."{$x} {$y} ";
            $drawing = true;

            $points[] = [
                'x' => $x,
                'y' => $y,
                'date' => $point['date']->toDateString(),
                'value' => $point['value'],
                'breached' => $metric->breaches($point['value'], $threshold),
                'label' => $point['date']->format('M j').': '.$metric->format($point['value']),
            ];
        }

        $ticks = [];
        for ($t = 0; $t <= 4; $t++) {
            $v = $max * $t / 4;
            $ticks[] = ['y' => $yFor($v), 'label' => $this->plain($v)];
        }

        $xLabels = [];
        $step = max(1, (int) round($days / 6));
        for ($i = 0; $i < $days; $i += $step) {
            $xLabels[] = ['x' => $xFor($i), 'label' => $series[$i]['date']->format('M j')];
        }

        return [
            'has_data' => $points !== [],
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'path' => trim($path),
            'threshold' => $threshold,
            'threshold_y' => $yFor($threshold),
            'ticks' => $ticks,
            'x_labels' => $xLabels,
            'points' => $points,
            'plot' => ['left' => $left, 'right' => $right, 'top' => $top, 'bottom' => $bottom],
        ];
    }

    private function plain(float $v): string
    {
        return $v >= 100 ? number_format($v, 0, '.', '') : rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
