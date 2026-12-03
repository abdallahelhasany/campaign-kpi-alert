@extends('layouts.app')
@section('title', 'Session expired')
@section('content')
<div class="error-page card">
    <div class="code">419</div>
    <h1>Session expired</h1>
    <p>Your session ran out. Go back, refresh the page and try again.</p>
    <a class="btn" href="{{ url('/') }}">Back to campaigns</a>
</div>
@endsection
