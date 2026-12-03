@extends('layouts.app')
@section('title', $campaign->name)
@section('content')
@php($cur = config('kpi.currency'))
<div class="page-head">
    <div>
        <h1>{{ $campaign->name }}</h1>
        <p class="meta">
            {{ $campaign->platform }} &middot; <span class="mono">{{ $campaign->code }}</span> &middot;
            Plan {{ number_format($campaign->daily_budget, 2) }} {{ $cur }} per day &middot;
            <x-badge :tone="$campaign->status === 'active' ? 'ok' : ''">{{ ucfirst($campaign->status) }}</x-badge>
        </p>
    </div>
    <div class="actions">
        <a class="btn secondary" href="{{ route('campaigns.rules.index', $campaign) }}">{{ auth()->user()->can('manageRules', $campaign) ? 'Edit rules' : 'View rules' }}</a>
        @can('manageRules', $campaign)
            <form method="post" action="{{ route('campaigns.evaluate', $campaign) }}" class="inline">@csrf<button class="btn secondary" type="submit">Evaluate now</button></form>
        @endcan
        @can('update', $campaign)
            <a class="btn quiet" href="{{ route('campaigns.edit', $campaign) }}">Edit</a>
        @endcan
    </div>
</div>

@foreach ($snapshot as $key => $window)
    <div class="card-head" style="margin-top:{{ $loop->first ? 0 : 24 }}px;margin-bottom:10px">
        <h2>{{ $window['label'] }}</h2>
        <span class="muted small">{{ \Carbon\Carbon::parse($window['start'])->format('M j') }}@if($window['start'] !== $window['end']) to {{ \Carbon\Carbon::parse($window['end'])->format('M j') }}@endif</span>
    </div>
    @if ($window['has_data'])
        <div class="grid cols-4">
            <div class="card stat"><div class="label">Cost per lead</div><div class="value">{{ $window['values']['cpl'] !== null ? number_format($window['values']['cpl'], 2) : 'n/a' }}</div><div class="sub">{{ number_format($window['totals']['spend'], 2) }} {{ $cur }} spend, {{ number_format($window['totals']['leads']) }} leads</div></div>
            <div class="card stat"><div class="label">Click-through rate</div><div class="value">{{ $window['values']['ctr'] !== null ? number_format($window['values']['ctr'], 2).'%' : 'n/a' }}</div><div class="sub">{{ number_format($window['totals']['clicks']) }} clicks, {{ number_format($window['totals']['impressions']) }} impressions</div></div>
            <div class="card stat"><div class="label">Return on ad spend</div><div class="value">{{ $window['values']['roas'] !== null ? number_format($window['values']['roas'], 2).'x' : 'n/a' }}</div><div class="sub">{{ number_format($window['totals']['revenue'], 2) }} {{ $cur }} revenue</div></div>
            <div class="card stat"><div class="label">Spend vs plan</div><div class="value">{{ $window['values']['pacing'] !== null ? number_format($window['values']['pacing'], 1).'%' : 'n/a' }}</div><div class="sub">of planned spend</div></div>
        </div>
    @else
        <div class="card"><div class="empty"><strong>No data for this window</strong>Import metrics for these days. Rules on this window stay silent until data arrives.</div></div>
    @endif
@endforeach

<div class="card" style="margin-top:24px">
    <div class="card-head">
        <h2>KPI trend against its limit</h2>
        <span class="muted small">Last {{ config('kpi.chart_days') }} days</span>
    </div>
    @if ($rules->isEmpty())
        <div class="empty"><strong>No rules yet</strong>Add a threshold rule to see its KPI plotted against the limit.</div>
    @else
        <div class="tabs">
            @foreach ($rules as $rule)
                <a class="tab {{ $selected->id === $rule->id ? 'active' : '' }}" href="{{ route('campaigns.show', [$campaign, 'rule' => $rule->id]) }}">{{ $rule->metric->short() }}, {{ strtolower($rule->window->label()) }}</a>
            @endforeach
        </div>
        @if ($chart['has_data'])
            @include('campaigns._chart')
        @else
            <div class="empty"><strong>No data in the last {{ config('kpi.chart_days') }} days</strong>The chart fills in once metrics are imported.</div>
        @endif
    @endif
</div>

<div class="split" style="margin-top:16px">
    <div class="card" style="margin:0">
        <div class="card-head"><h2>Rules</h2><a href="{{ route('campaigns.rules.index', $campaign) }}">Open editor</a></div>
        @if ($rules->isEmpty())
            <div class="empty"><strong>Nothing is being watched</strong>This campaign has no threshold rules.</div>
        @else
        <div class="table-wrap"><table>
            <thead><tr><th>Rule</th><th>State</th><th class="num">Last value</th></tr></thead>
            <tbody>
            @foreach ($rules as $rule)
                <tr>
                    <td>{{ $rule->describe() }}@unless($rule->enabled)<div class="muted small">Disabled</div>@endunless</td>
                    <td>
                        @if ($rule->isBreached())
                            <x-badge tone="danger">Breached since {{ $rule->breached_since->format('M j') }}</x-badge>
                        @elseif ($rule->last_evaluated_on)
                            <x-badge tone="ok">Within limit</x-badge>
                        @else
                            <x-badge>Not evaluated yet</x-badge>
                        @endif
                    </td>
                    <td class="num">{{ $rule->last_value !== null ? $rule->metric->format($rule->last_value) : 'n/a' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
    </div>
    <div class="card" style="margin:0">
        <div class="card-head"><h2>Recent alerts</h2><a href="{{ route('alerts.index', ['campaign_id' => $campaign->id]) }}">History</a></div>
        @forelse ($alerts as $alert)
            <div style="padding:10px 0;border-top:1px solid var(--line)">
                <div class="actions" style="margin-bottom:2px">
                    <x-badge :tone="$alert->type->value === 'recovery' ? 'ok' : ($alert->severity->value === 'critical' ? 'danger' : 'warn')">{{ $alert->type->label() }}</x-badge>
                    <span class="muted small">{{ $alert->fired_on->format('M j') }}</span>
                </div>
                <div class="small">{{ $alert->message }}</div>
            </div>
        @empty
            <div class="empty"><strong>No alerts</strong>Nothing has fired for this campaign.</div>
        @endforelse
    </div>
</div>
<p class="muted small" style="margin-top:12px">Latest data: {{ $lastDataDate ? \Carbon\Carbon::parse($lastDataDate)->format('M j, Y') : 'none yet' }}</p>
@endsection
