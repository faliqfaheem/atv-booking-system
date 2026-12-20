<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    <script>document.documentElement.classList.add('js')</script>
    @include('partials.stylesheets', ['sheets' => ['components/tables', 'admin/admin']])
    @include('partials.scripts')
</head>
<body class="theme-light">
<a href="#main" class="skip-link">Skip to content</a>
<div class="admin-shell">
    <nav class="sidebar" aria-label="Admin">
        <a href="{{ route('admin.dashboard') }}" class="logo">@include('partials.logo-mark') Park admin</a>
        <a href="{{ route('admin.dashboard') }}" @class(['link', 'active' => request()->routeIs('admin.dashboard')]) @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
        <a href="{{ route('admin.bookings.index') }}" @class(['link', 'active' => request()->routeIs('admin.bookings.*')]) @if (request()->routeIs('admin.bookings.*')) aria-current="page" @endif>Bookings</a>
        <a href="{{ route('admin.packages.index') }}" @class(['link', 'active' => request()->routeIs('admin.packages.*')]) @if (request()->routeIs('admin.packages.*')) aria-current="page" @endif>Packages</a>
        <a href="{{ route('home') }}" class="link" target="_blank" rel="noopener"><span>View site <span aria-hidden="true">↗</span><span class="sr-only">(opens in a new tab)</span></span></a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">Log out ({{ auth()->user()->name }})</button>
        </form>
    </nav>
    <main class="admin-main" id="main" tabindex="-1">
        @if ($isDemo)
            <x-alert type="info"><strong>Read-only demo.</strong> Look around freely: changes aren't saved, and customer details are masked.</x-alert>
        @endif
        <x-flash />
        @yield('content')
    </main>
</div>
</body>
</html>
