@extends('layouts.app')
@section('title', 'Import data')
@section('content')
<div class="page-head">
    <div>
        <h1>Import campaign data</h1>
        <p class="meta">Daily rows by CSV, or push them from your own tools with the ingest endpoint.</p>
    </div>
</div>

@if ($result = session('import_result'))
    <div class="card">
        <h2 style="margin-bottom:8px">Import finished</h2>
        <p>{{ $result['total'] }} row(s) read: <strong>{{ $result['created'] }}</strong> new, <strong>{{ $result['updated'] }}</strong> updated, <strong>{{ count($result['errors']) }}</strong> rejected.</p>
        @if ($result['errors'])
            <div class="table-wrap" style="margin-top:16px"><table>
                <thead><tr><th>Line</th><th>Problem</th></tr></thead>
                <tbody>
                @foreach ($result['errors'] as $line => $messages)
                    <tr><td class="nowrap">Line {{ $line }}</td><td>{{ implode(' ', $messages) }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
            <p class="hint" style="margin-top:12px">Rejected rows were skipped. Fix them in the file and import again: rows that already loaded are updated, never duplicated.</p>
        @endif
    </div>
@endif

<div class="split">
    <div class="card" style="margin:0">
        <h2 style="margin-bottom:16px">Upload a CSV</h2>
        <form method="post" action="{{ route('import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field">
                <label for="file">CSV file</label>
                <input id="file" type="file" name="file" accept=".csv,.txt" required>
                <div class="hint">Comma or semicolon separated, up to 2 MB and 5,000 rows. Rows are matched by campaign code and date, so re-uploading corrects earlier numbers.</div>
                @error('file')<div class="error">{{ $message }}</div>@enderror
            </div>
            <button class="btn" type="submit">Import</button>
        </form>
        <h3 style="margin:24px 0 8px">Expected columns</h3>
        <pre class="mono">{{ implode(',', $columns) }}
spring-sale,{{ now()->subDay()->toDateString() }},120.50,18400,310,12,980.00</pre>
    </div>
    <div class="card" style="margin:0">
        <h2 style="margin-bottom:16px">Ingest endpoint</h2>
        <p class="small muted" style="margin-bottom:10px">POST JSON with a bearer token. One bad row rejects the whole batch with a 422 that names the row.</p>
<pre class="mono">POST {{ url('/api/v1/metrics') }}
Authorization: Bearer &lt;KPI_INGEST_TOKEN&gt;

{"rows":[{"campaign":"spring-sale",
  "date":"{{ now()->subDay()->toDateString() }}","spend":120.5,
  "impressions":18400,"clicks":310,
  "leads":12,"revenue":980}]}</pre>
    </div>
</div>
@endsection
