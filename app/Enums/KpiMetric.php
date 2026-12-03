<?php

namespace App\Enums;

enum KpiMetric: string
{
    case Cpl = 'cpl';
    case Ctr = 'ctr';
    case Roas = 'roas';
    case PacingBehind = 'pacing_behind';
    case PacingAhead = 'pacing_ahead';
    case ZeroLeads = 'zero_leads';

    public function label(): string
    {
        return match ($this) {
            self::Cpl => 'Cost per lead',
            self::Ctr => 'Click-through rate',
            self::Roas => 'Return on ad spend',
            self::PacingBehind => 'Spend pacing behind plan',
            self::PacingAhead => 'Spend pacing ahead of plan',
            self::ZeroLeads => 'Zero-lead days',
        };
    }

    public function short(): string
    {
        return match ($this) {
            self::Cpl => 'CPL',
            self::Ctr => 'CTR',
            self::Roas => 'ROAS',
            self::PacingBehind => 'Pacing (behind)',
            self::PacingAhead => 'Pacing (ahead)',
            self::ZeroLeads => 'Leads',
        };
    }

    /** True when the alert fires above the threshold, false when it fires below. */
    public function firesAbove(): bool
    {
        return match ($this) {
            self::Cpl, self::PacingAhead => true,
            default => false,
        };
    }

    /** Zero-lead rules have no editable threshold: any window with fewer than 1 lead breaches. */
    public function fixedThreshold(): ?float
    {
        return $this === self::ZeroLeads ? 1.0 : null;
    }

    public function breaches(float $value, float $threshold): bool
    {
        return $this->firesAbove() ? $value > $threshold : $value < $threshold;
    }

    public function format(float $value): string
    {
        return match ($this) {
            self::Cpl => number_format($value, 2).' '.config('kpi.currency'),
            self::Ctr, self::PacingBehind, self::PacingAhead => number_format($value, 2).'%',
            self::Roas => number_format($value, 2).'x',
            self::ZeroLeads => number_format($value, 0).($value == 1 ? ' lead' : ' leads'),
        };
    }

    public function unitHint(): string
    {
        return match ($this) {
            self::Cpl => config('kpi.currency').' per lead',
            self::Ctr => 'percent',
            self::Roas => 'revenue per 1 spent',
            self::PacingBehind, self::PacingAhead => 'percent of planned spend',
            self::ZeroLeads => 'fixed at 1 lead',
        };
    }

    public function direction(): string
    {
        return $this->firesAbove() ? 'above' : 'below';
    }
}
