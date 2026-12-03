<?php

namespace App\Enums;

enum Severity: string
{
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
