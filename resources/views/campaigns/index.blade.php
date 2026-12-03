@extends('layouts.app')
@section('title', 'Campaigns')
@section('content')
@php($cur = config('kpi.currency'))
<div class="page-head">
    <div>
        <h1>Campaigns</h1>
        <p class="meta">{{ $campaigns->count() }} campaigns, {{ $campaigns->sum('breached_rules_count') }} rule(s) currently breached.</p>
    </div>
    <div class="actions">
        @can('create', App\Models\Campaign::class)
            <a class="btn" href="{{ route('campaigns.create') }}">New campaign</a>
        @endcan
    </div>
</div>

<div class="card">
    @if ($campaigns->isEmpty())
        <div class="empty"><strong>No campaigns yet</strong>Create one, then import its daily numbers by CSV or the API.</div>
    @else
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Campaign</th><th>Platform</th><th class="num">Daily plan</th><th>Status</th><th class="num">Rules</th><th>Health</th><th>Latest data</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($campaigns as $campaign)
                <tr>
                    <td><a href="{{ route('campaigns.show', $campaign) }}"><strong>{{ $campaign->name }}</strong></a><div class="muted small">{{ $campaign->code }}</div></td>
                    <td>{{ $campaign->platform }}</td>
                    <td class="num">{{ number_format($campaign->daily_budget, 2) }} {{ $cur }}</td>
                    <td><x-badge :tone="$campaign->status === 'active' ? 'ok' : ''">{{ ucfirst($campaign->status) }}</x-badge></td>
                    <td class="num">{{ $campaign->rules_count }}</td>
                    <td>
                        @if ($campaign->breached_rules_count > 0)
                            <x-badge tone="danger">{{ $campaign->breached_rules_count }} in breach</x-badge>
                        @elseif ($campaign->rules_count === 0)
                            <x-badge>No rules</x-badge>
                        @else
                            <x-badge tone="ok">Within limits</x-badge>
                        @endif
                    </td>
                    <td class="muted">{{ $campaign->metrics_max_date ? \Carbon\Carbon::parse($campaign->metrics_max_date)->format('M j, Y') : 'No data yet' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

<div class="card">
    <div class="card-head"><h2>Latest alerts</h2><a href="{{ route('alerts.index') }}">All alerts</a></div>
    @forelse ($recentAlerts as $alert)
        <div style="padding:10px 0;border-top:1px solid var(--line)">
            <div class="actions" style="margin-bottom:2px">
                <x-badge :tone="$alert->type->value === 'recovery' ? 'ok' : ($alert->severity->value === 'critical' ? 'danger' : 'warn')">{{ $alert->type->label() }}</x-badge>
                <a href="{{ route('campaigns.show', $alert->campaign) }}"><strong>{{ $alert->campaign->name }}</strong></a>
                <span class="muted small">{{ $alert->fired_on->format('M j') }}</span>
            </div>
            <div class="small">{{ $alert->message }}</div>
        </div>
    @empty
        <div class="empty"><strong>No alerts yet</strong>Alerts appear after the daily evaluation finds a breach.</div>
    @endforelse
</div>
@endsection
