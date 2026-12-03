@extends('layouts.app')
@section('title', 'Alert history')
@section('content')
<div class="page-head">
    <div>
        <h1>Alert history</h1>
        <p class="meta">Every breach, reminder and recovery, with the numbers that triggered it.</p>
    </div>
</div>

<div class="card">
    <form method="get" action="{{ route('alerts.index') }}" class="filters">
        <div class="field">
            <label for="campaign_id">Campaign</label>
            <select id="campaign_id" name="campaign_id">
                <option value="">All</option>
                @foreach ($campaigns as $campaign)
                    <option value="{{ $campaign->id }}" @selected(($filters['campaign_id'] ?? null) == $campaign->id)>{{ $campaign->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="metric">KPI</label>
            <select id="metric" name="metric">
                <option value="">All</option>
                @foreach ($metrics as $metric)
                    <option value="{{ $metric->value }}" @selected(($filters['metric'] ?? null) === $metric->value)>{{ $metric->short() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="">All</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="severity">Severity</label>
            <select id="severity" name="severity">
                <option value="">All</option>
                @foreach ($severities as $severity)
                    <option value="{{ $severity->value }}" @selected(($filters['severity'] ?? null) === $severity->value)>{{ $severity->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            @error('from')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            @error('to')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="actions">
            <button class="btn" type="submit">Filter</button>
            <a class="btn quiet" href="{{ route('alerts.index') }}">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    @if ($alerts->isEmpty())
        <div class="empty"><strong>No alerts match</strong>Change the filters, or wait for the next evaluation.</div>
    @else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Campaign</th><th>KPI</th><th>Type</th><th>Severity</th><th class="num">Value</th><th class="num">Limit</th><th>What happened</th></tr></thead>
            <tbody>
            @foreach ($alerts as $alert)
                <tr>
                    <td class="nowrap">{{ $alert->fired_on->format('M j, Y') }}</td>
                    <td><a href="{{ route('campaigns.show', $alert->campaign) }}">{{ $alert->campaign->name }}</a></td>
                    <td class="nowrap">{{ $alert->metric->short() }}<div class="muted small">{{ strtolower($alert->window->label()) }}</div></td>
                    <td><x-badge :tone="$alert->type->value === 'recovery' ? 'ok' : 'brand'">{{ $alert->type->label() }}</x-badge></td>
                    <td>@if($alert->type->value === 'recovery')<span class="muted">n/a</span>@else<x-badge :tone="$alert->severity->value === 'critical' ? 'danger' : 'warn'">{{ $alert->severity->label() }}</x-badge>@endif</td>
                    <td class="num nowrap">{{ $alert->metric->format($alert->value ?? 0) }}</td>
                    <td class="num nowrap">{{ $alert->metric->format($alert->threshold) }}</td>
                    <td class="small">{{ $alert->message }}
                        @if (! empty($alert->context['totals']))
                            <div class="muted">Spend {{ number_format($alert->context['totals']['spend'], 2) }}, clicks {{ number_format($alert->context['totals']['clicks']) }}, leads {{ number_format($alert->context['totals']['leads']) }}, revenue {{ number_format($alert->context['totals']['revenue'], 2) }}</div>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $alerts->links('pagination.themed') }}
    @endif
</div>
@endsection
