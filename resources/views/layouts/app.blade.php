<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Book an ATV Ride') · {{ config('app.name') }}</title>
    <meta name="description" content="Book guided ATV rides at our adventure park in {{ config('atv.park.location') }}.">
    <script>document.documentElement.classList.add('js')</script>
    @stack('head')
    @include('partials.stylesheets', ['sheets' => array_filter([
        'layout/footer', 'components/progress-steps', 'components/dialog',
        request()->routeIs('home') ? 'pages/home' : null,
    ])])
    @include('partials.scripts')
</head>
<body id="top">
<a href="#main" class="skip-link">Skip to content</a>
<div class="scroll-progress" aria-hidden="true"></div>
<header class="site-header">
    <div class="container">
        <a href="{{ route('home') }}" class="logo" aria-label="{{ config('app.name') }} home">@include('partials.logo-mark') <span><span class="logo-accent">ATV</span><span class="hide-xxs"> Booking</span><span class="hide-xs"> System</span></span></a>
        <nav class="nav" aria-label="Main">
            <a href="{{ route('home') }}#rides" @class(['hide-sm', 'active' => request()->routeIs('home')])>Rides</a>
            <a href="{{ route('booking.lookup') }}" @class(['active' => request()->routeIs('booking.lookup', 'booking.show')]) @if (request()->routeIs('booking.lookup', 'booking.show')) aria-current="page" @endif>My Booking</a>
            <a href="{{ route('booking.create') }}" class="btn btn-primary btn-sm" @if (request()->routeIs('booking.create')) aria-current="page" @endif>Book a ride</a>
        </nav>
    </div>
</header>

<main id="main" tabindex="-1">
    @if (session('success') || session('error'))
        <div class="container"><x-flash /></div>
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
<a href="#top" class="to-top" aria-label="Back to top"><x-icon name="arrow-up" /></a>
@stack('scripts')
</body>
</html>
