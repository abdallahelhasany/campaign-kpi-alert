@extends('layouts.app')
@section('title', 'Rules for '.$campaign->name)
@section('content')
@php($canEdit = auth()->user()->can('manageRules', $campaign))
<div class="page-head">
    <div>
        <h1>Rules</h1>
        <p class="meta"><a href="{{ route('campaigns.show', $campaign) }}">{{ $campaign->name }}</a> &middot; a rule fires when its KPI crosses the limit over its window.</p>
    </div>
</div>

<div class="split wide">
    <div class="card" style="margin:0">
        <h2 style="margin-bottom:16px">Thresholds</h2>
        @if ($rules->isEmpty())
            <div class="empty"><strong>No rules yet</strong>Add the first one to start watching this campaign.</div>
        @else
        <div class="table-wrap"><table>
            <thead><tr><th>KPI</th><th>Window</th><th>Fires when</th><th>Severity</th><th class="num">Cooldown</th>@if($canEdit)<th></th>@endif</tr></thead>
            <tbody>
            @foreach ($rules as $rule)
                <tr>
                    <td>{{ $rule->metric->label() }}@unless($rule->enabled)<div class="muted small">Disabled</div>@endunless</td>
                    <td>{{ $rule->window->label() }}</td>
                    <td>{{ $rule->metric->direction() }} {{ $rule->metric->format($rule->metric->fixedThreshold() ?? $rule->threshold) }}</td>
                    <td><x-badge :tone="$rule->severity->value === 'critical' ? 'danger' : 'warn'">{{ $rule->severity->label() }}</x-badge></td>
                    <td class="num">{{ $rule->cooldown_days }} d</td>
                    @if ($canEdit)
                    <td class="nowrap">
                        <a class="btn secondary small" href="{{ route('campaigns.rules.edit', [$campaign, $rule]) }}">Edit</a>
                        <form method="post" action="{{ route('campaigns.rules.destroy', [$campaign, $rule]) }}" class="inline" onsubmit="return confirm('Delete this rule? Past alerts stay in the history.')">@csrf @method('DELETE')<button class="btn danger small" type="submit">Delete</button></form>
                    </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
        <p class="hint" style="margin-top:14px">Cooldown is the number of days a breach stays quiet before one reminder is sent. A recovery notice is sent once when the KPI comes back within the limit.</p>
    </div>

    @if ($canEdit)
    <div class="card" style="margin:0" id="rule-form">
        <h2 style="margin-bottom:16px">{{ $editing->exists ? 'Edit rule' : 'Add a rule' }}</h2>
        <form method="post" action="{{ $editing->exists ? route('campaigns.rules.update', [$campaign, $editing]) : route('campaigns.rules.store', $campaign) }}"
              data-units='@json(collect(App\Enums\KpiMetric::cases())->mapWithKeys(fn ($m) => [$m->value => ['hint' => $m->unitHint(), 'fixed' => $m->fixedThreshold() !== null]]))'>
            @csrf
            @if ($editing->exists) @method('PUT') @endif
            <div class="field">
                <label for="metric">KPI</label>
                <select id="metric" name="metric">
                    @foreach (App\Enums\KpiMetric::cases() as $metric)
                        <option value="{{ $metric->value }}" @selected(old('metric', $editing->metric->value) === $metric->value)>{{ $metric->label() }} ({{ $metric->direction() }} limit)</option>
                    @endforeach
                </select>
                @error('metric')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="window">Window</label>
                <select id="window" name="window">
                    @foreach (App\Enums\RuleWindow::cases() as $window)
                        <option value="{{ $window->value }}" @selected(old('window', $editing->window->value) === $window->value)>{{ $window->label() }}</option>
                    @endforeach
                </select>
                @error('window')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="threshold">Limit</label>
                <input id="threshold" type="number" step="0.01" min="0" name="threshold" value="{{ old('threshold', $editing->exists ? $editing->threshold : '') }}">
                <div class="hint" id="threshold-hint"></div>
                @error('threshold')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="severity">Base severity</label>
                    <select id="severity" name="severity">
                        @foreach (App\Enums\Severity::cases() as $severity)
                            <option value="{{ $severity->value }}" @selected(old('severity', $editing->severity->value) === $severity->value)>{{ $severity->label() }}</option>
                        @endforeach
                    </select>
                    <div class="hint">Raised to critical when a value is 50% or more past the limit.</div>
                    @error('severity')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="cooldown_days">Cooldown (days)</label>
                    <input id="cooldown_days" type="number" min="1" max="30" name="cooldown_days" value="{{ old('cooldown_days', $editing->cooldown_days) }}" required>
                    @error('cooldown_days')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="field check">
                <input id="enabled" type="checkbox" name="enabled" value="1" @checked(old('enabled', $editing->enabled))>
                <label for="enabled">Rule is enabled</label>
            </div>
            <div class="actions">
                <button class="btn" type="submit">{{ $editing->exists ? 'Save rule' : 'Add rule' }}</button>
                @if ($editing->exists)<a class="btn quiet" href="{{ route('campaigns.rules.index', $campaign) }}">Cancel</a>@endif
            </div>
        </form>
    </div>
    <script src="{{ asset('js/rules.js') }}"></script>
    @else
    <div class="card" style="margin:0"><div class="empty"><strong>View only</strong>Your role can read rules but not change them.</div></div>
    @endif
</div>
@endsection
