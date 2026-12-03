@extends('layouts.app')
@section('title', 'Back soon')
@section('content')
<div class="error-page card">
    <div class="code">503</div>
    <h1>Back soon</h1>
    <p>The app is in maintenance. Please check again shortly.</p>
    <a class="btn" href="{{ url('/') }}">Back to campaigns</a>
</div>
@endsection
