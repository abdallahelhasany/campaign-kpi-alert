@extends('layouts.app')
@section('title', 'Too many requests')
@section('content')
<div class="error-page card">
    <div class="code">429</div>
    <h1>Too many requests</h1>
    <p>Slow down for a moment, then try again.</p>
    <a class="btn" href="{{ url('/') }}">Back to campaigns</a>
</div>
@endsection
