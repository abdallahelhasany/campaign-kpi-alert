<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
        <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Campaign KPI Alert') | Abdallah Elhasany</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="inner">
        <a class="brand" href="{{ url('/') }}">Abdallah Elhasany <small>Campaign KPI Alert</small></a>
        @auth
            <nav class="nav">
                <a href="{{ route('campaigns.index') }}" @class(['active' => request()->routeIs('campaigns.*')])>Campaigns</a>
                <a href="{{ route('alerts.index') }}" @class(['active' => request()->routeIs('alerts.*')])>Alert history</a>
                @can('import-metrics')
                    <a href="{{ route('import.create') }}" @class(['active' => request()->routeIs('import.*')])>Import data</a>
                @endcan
            </nav>
            <div class="userbox">
                <span>{{ auth()->user()->name }} <x-badge>{{ auth()->user()->role->value }}</x-badge></span>
                <form method="post" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button class="btn quiet small" type="submit">Sign out</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main>
    @if (session('status'))
        <div class="flash" role="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="inner">
        <span>Abdallah Elhasany | عبدالله الحسني</span>
        <span>Campaign KPI Alert</span>
    </div>
</footer>
</body>
</html>
