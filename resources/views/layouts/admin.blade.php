<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    @include('partials.fonts')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="logo">@include('partials.logo-mark') Park admin</a>
        <a href="{{ route('admin.dashboard') }}" @class(['link', 'active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
        <a href="{{ route('admin.bookings.index') }}" @class(['link', 'active' => request()->routeIs('admin.bookings.*')])>Bookings</a>
        <a href="{{ route('admin.packages.index') }}" @class(['link', 'active' => request()->routeIs('admin.packages.*')])>Packages</a>
        <a href="{{ route('home') }}" class="link" target="_blank" rel="noopener">View site ↗</a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">Log out ({{ auth()->user()->name }})</button>
        </form>
    </aside>
    <main class="admin-main">
        @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif
        @yield('content')
    </main>
</div>
</body>
</html>
