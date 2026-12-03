<?php

namespace App\Models;

use App\Enums\AlertType;
use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'campaign_id', 'alert_rule_id', 'type', 'severity', 'metric', 'window', 'value', 'threshold',
    'window_start', 'window_end', 'fired_on', 'message', 'context', 'notified_at',
])]
class Alert extends Model
{
    protected function casts(): array
    {
        return [
            'type' => AlertType::class,
            'severity' => Severity::class,
            'metric' => KpiMetric::class,
            'window' => RuleWindow::class,
            'value' => 'float',
            'threshold' => 'float',
            'window_start' => 'date:Y-m-d',
            'window_end' => 'date:Y-m-d',
            'fired_on' => 'date:Y-m-d',
            'context' => 'array',
            'notified_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AlertRule::class, 'alert_rule_id');
    }
}
