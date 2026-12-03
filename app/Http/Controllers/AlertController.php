<?php

namespace App\Http\Controllers;

use App\Enums\AlertType;
use App\Enums\KpiMetric;
use App\Enums\Severity;
use App\Http\Requests\AlertFilterRequest;
use App\Models\Alert;
use App\Models\Campaign;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(AlertFilterRequest $request): View
    {
        $filters = $request->validated();

        $alerts = Alert::query()
            ->with('campaign')
            ->when($filters['campaign_id'] ?? null, fn ($q, $v) => $q->where('campaign_id', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['severity'] ?? null, fn ($q, $v) => $q->where('severity', $v))
            ->when($filters['metric'] ?? null, fn ($q, $v) => $q->where('metric', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('fired_on', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('fired_on', '<=', $v))
            ->orderByDesc('fired_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('alerts.index', [
            'alerts' => $alerts,
            'filters' => $filters,
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
            'types' => AlertType::cases(),
            'severities' => Severity::cases(),
            'metrics' => KpiMetric::cases(),
        ]);
    }
}
