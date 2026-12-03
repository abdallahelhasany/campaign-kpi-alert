@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="auth-wrap">
    <div class="card">
        <h1>Sign in</h1>
        <p class="muted" style="margin-bottom:20px">Watch your campaign numbers and get told when they slip.</p>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field check">
                <input id="remember" type="checkbox" name="remember" value="1">
                <label for="remember">Keep me signed in</label>
            </div>
            <button class="btn" type="submit" style="width:100%">Sign in</button>
        </form>
    </div>
    <p class="demo-note">Demo accounts: <code>admin@kpi.test</code>, <code>analyst@kpi.test</code>, <code>viewer@kpi.test</code><br>Password: <code>password</code></p>
</div>
@endsection
