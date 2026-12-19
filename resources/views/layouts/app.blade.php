<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Book an ATV Ride') · {{ config('app.name') }}</title>
    <meta name="description" content="Book guided ATV rides at our adventure park in {{ config('atv.park.location') }}.">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a href="{{ route('home') }}" class="logo"><span class="logo-mark">ATV</span> <span>ATV Booking<span class="hide-xs"> System</span></span></a>
        <nav class="nav">
            <a href="{{ route('home') }}#packages" @class(['hide-sm', 'active' => request()->routeIs('home')])>Packages</a>
            <a href="{{ route('booking.lookup') }}" @class(['active' => request()->routeIs('booking.lookup', 'booking.show')])>My Booking</a>
            <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm">Book Now</a>
        </nav>
    </div>
</header>

<main>
    @if (session('success') || session('error'))
        <div class="container">
            @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="alert alert-error" role="alert">{{ session('error') }}</div>@endif
        </div>
    @endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <strong style="color:#fff">{{ config('app.name') }}</strong> · {{ config('atv.park.location') }} ·
        {{ config('atv.park.phone') }} · <a href="mailto:{{ config('atv.park.email') }}">{{ config('atv.park.email') }}</a>
        <div style="margin-top:6px">Open daily 9:00 AM – 6:00 PM · © {{ date('Y') }} · <a href="{{ route('admin.login') }}">Staff login</a></div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
