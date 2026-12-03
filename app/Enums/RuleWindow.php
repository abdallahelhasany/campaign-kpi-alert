<?php

namespace App\Enums;

enum RuleWindow: string
{
    case Yesterday = 'yesterday';
    case Rolling3 = 'rolling_3d';

    public function days(): int
    {
        return match ($this) {
            self::Yesterday => 1,
            self::Rolling3 => 3,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Yesterday => 'Yesterday',
            self::Rolling3 => 'Rolling 3 days',
        };
    }
}
