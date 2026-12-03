@extends('layouts.app')
@section('title', $campaign->exists ? 'Edit campaign' : 'New campaign')
@section('content')
<div class="page-head">
    <div><h1>{{ $campaign->exists ? 'Edit campaign' : 'New campaign' }}</h1></div>
</div>
<div class="card" style="max-width:720px">
    <form method="post" action="{{ $campaign->exists ? route('campaigns.update', $campaign) : route('campaigns.store') }}">
        @csrf
        @if ($campaign->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', $campaign->name) }}" required maxlength="120">
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="code">Code</label>
                <input id="code" type="text" name="code" value="{{ old('code', $campaign->code) }}" required maxlength="40">
                <div class="hint">Used in CSV files and the API to match rows to this campaign.</div>
                @error('code')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="platform">Platform</label>
                <input id="platform" type="text" name="platform" value="{{ old('platform', $campaign->platform) }}" required maxlength="40">
                @error('platform')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="daily_budget">Planned daily spend ({{ config('kpi.currency') }})</label>
                <input id="daily_budget" type="number" step="0.01" min="0" name="daily_budget" value="{{ old('daily_budget', $campaign->daily_budget) }}" required>
                <div class="hint">The plan that pacing rules compare actual spend against.</div>
                @error('daily_budget')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    @foreach (App\Models\Campaign::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $campaign->status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <div class="hint">Paused campaigns are skipped by the evaluation.</div>
                @error('status')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="notify_email">Alert email</label>
                <input id="notify_email" type="email" name="notify_email" value="{{ old('notify_email', $campaign->notify_email) }}">
                <div class="hint">Optional. Falls back to the default recipients in the app settings.</div>
                @error('notify_email')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">{{ $campaign->exists ? 'Save changes' : 'Create campaign' }}</button>
            <a class="btn quiet" href="{{ $campaign->exists ? route('campaigns.show', $campaign) : route('campaigns.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection
