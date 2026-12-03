<?php

namespace App\Enums;

enum AlertType: string
{
    case Breach = 'breach';
    case Reminder = 'reminder';
    case Recovery = 'recovery';

    public function label(): string
    {
        return match ($this) {
            self::Breach => 'Breach',
            self::Reminder => 'Still breached',
            self::Recovery => 'Recovered',
        };
    }
}
