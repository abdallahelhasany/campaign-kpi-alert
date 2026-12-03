@extends('layouts.app')
@section('title', 'Page not found')
@section('content')
<div class="error-page card">
    <div class="code">404</div>
    <h1>Page not found</h1>
    <p>That page does not exist, or the campaign was removed.</p>
    <a class="btn" href="{{ url('/') }}">Back to campaigns</a>
</div>
@endsection
