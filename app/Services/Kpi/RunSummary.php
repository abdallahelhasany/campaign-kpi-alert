<?php

namespace App\Services\Kpi;

final class RunSummary
{
    /** @var array<string, int> */
    public array $counts = [
        'breach' => 0,
        'reminder' => 0,
        'recovery' => 0,
        'suppressed' => 0,
        'ok' => 0,
        'no_data' => 0,
        'not_evaluable' => 0,
    ];

    public int $rules = 0;

    public function add(string $outcome): void
    {
        $this->rules++;
        $this->counts[$outcome]++;
    }

    public function alertsRaised(): int
    {
        return $this->counts['breach'] + $this->counts['reminder'] + $this->counts['recovery'];
    }
}
