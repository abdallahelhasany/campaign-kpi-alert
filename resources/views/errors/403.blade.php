@extends('layouts.app')
@section('title', 'Not allowed')
@section('content')
<div class="error-page card">
    <div class="code">403</div>
    <h1>Not allowed</h1>
    <p>Your role does not allow this action. Ask an admin if you need access.</p>
    <a class="btn" href="{{ url('/') }}">Back to campaigns</a>
</div>
@endsection
