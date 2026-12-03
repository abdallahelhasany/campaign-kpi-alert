@extends('layouts.app')
@section('title', 'Something went wrong')
@section('content')
<div class="error-page card">
    <div class="code">500</div>
    <h1>Something went wrong</h1>
    <p>The error was logged. Try again in a minute.</p>
    <a class="btn" href="{{ url('/') }}">Back to campaigns</a>
</div>
@endsection
