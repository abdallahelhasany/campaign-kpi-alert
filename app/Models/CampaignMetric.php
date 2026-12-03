<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['campaign_id', 'date', 'spend', 'impressions', 'clicks', 'leads', 'revenue'])]
class CampaignMetric extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'spend' => 'float',
            'revenue' => 'float',
            'impressions' => 'integer',
            'clicks' => 'integer',
            'leads' => 'integer',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
