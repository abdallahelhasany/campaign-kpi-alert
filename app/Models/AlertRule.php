<?php

namespace App\Models;

use App\Enums\KpiMetric;
use App\Enums\RuleWindow;
use App\Enums\Severity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['campaign_id', 'metric', 'window', 'threshold', 'severity', 'cooldown_days', 'enabled'])]
class AlertRule extends Model
{
    protected function casts(): array
    {
        return [
            'metric' => KpiMetric::class,
            'window' => RuleWindow::class,
            'severity' => Severity::class,
            'threshold' => 'float',
            'cooldown_days' => 'integer',
            'enabled' => 'boolean',
            'breached_since' => 'date:Y-m-d',
            'last_alerted_on' => 'date:Y-m-d',
            'last_evaluated_on' => 'date:Y-m-d',
            'last_value' => 'float',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function isBreached(): bool
    {
        return $this->breached_since !== null;
    }

    public function describe(): string
    {
        return $this->metric->short().' '.$this->metric->direction().' '.$this->metric->format($this->threshold)
            .' ('.strtolower($this->window->label()).')';
    }
}
