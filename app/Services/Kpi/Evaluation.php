<?php

namespace App\Services\Kpi;

use Carbon\CarbonImmutable;

final readonly class Evaluation
{
    public const BREACHED = 'breached';

    public const WITHIN_LIMIT = 'within_limit';

    public const NO_DATA = 'no_data';

    public const NOT_EVALUABLE = 'not_evaluable';

    /**
     * @param  array<string, float|int>  $totals
     */
    public function __construct(
        public string $status,
        public ?float $value,
        public float $threshold,
        public CarbonImmutable $windowStart,
        public CarbonImmutable $windowEnd,
        public array $totals,
    ) {}

    public function isBreached(): bool
    {
        return $this->status === self::BREACHED;
    }

    /** True when there is a value to compare, so the rule state may change. */
    public function isDecisive(): bool
    {
        return in_array($this->status, [self::BREACHED, self::WITHIN_LIMIT], true);
    }
}
