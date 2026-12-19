<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Book an ATV Ride') · {{ config('app.name') }}</title>
    <meta name="description" content="Book guided ATV rides at our adventure park in {{ config('atv.park.location') }}.">
    @include('partials.fonts')
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a href="{{ route('home') }}" class="logo">@include('partials.logo-mark') <span>ATV Booking<span class="hide-xs"> System</span></span></a>
        <nav class="nav">
            <a href="{{ route('home') }}#rides" class="hide-sm">Rides</a>
            <a href="{{ route('booking.lookup') }}" @class(['active' => request()->routeIs('booking.lookup', 'booking.show')])>My Booking</a>
            <a href="{{ route('booking.create') }}" class="btn btn-hivis btn-sm">Book a ride</a>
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
    <div class="container footer-grid">
        <div>
            <strong>{{ config('app.name') }}</strong>
            <p>Guided ATV rides in {{ config('atv.park.location') }}.</p>
            <p>Open daily, 9:00 AM to 6:00 PM.</p>
        </div>
        <div>
            <strong>Contact</strong>
            <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('atv.park.phone')) }}">{{ config('atv.park.phone') }}</a></p>
            <p><a href="mailto:{{ config('atv.park.email') }}">{{ config('atv.park.email') }}</a></p>
        </div>
        <div>
            <strong>Bookings</strong>
            <p><a href="{{ route('booking.lookup') }}">Find my booking</a></p>
            <p><a href="{{ route('admin.login') }}">Staff login</a></p>
        </div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
