@extends('layouts.app')
@section('title', 'Guided ATV rides in Rinching')

@php($photo = 'https://images.unsplash.com/photo-1612118756064-5403ff7747de?auto=format&fit=crop&q=70')
@push('head')
    {{-- The hero photo is the largest paint: open the connection to Unsplash early. --}}
    <link rel="preconnect" href="https://images.unsplash.com">
@endpush

@section('content')
<section class="hero">
    <span class="hero-ghost" aria-hidden="true">Explore</span>
    <div class="container hero-inner hero-grid">
        <div class="hero-copy">
            <p class="hero-place"><x-icon name="pin" /> {{ config('atv.park.location') }}</p>
            <h1>Red mud. Jungle trails. <span class="accent">Four wheels.</span></h1>
            <p class="hero-lede">Guided ATV rides through rubber estates, river crossings and hill tracks, 45 minutes from KL. Pick a ride and a time, and you're booked in two minutes.</p>
            <div class="hero-actions">
                <a href="{{ route('booking.create') }}" class="btn btn-primary">Book a ride <x-icon name="arrow-right" /></a>
                <a href="#rides" class="btn btn-ghost-light">Compare rides</a>
            </div>
            <dl class="hero-stats">
                @foreach ([
                    'ATVs per departure' => config('atv.units_per_slot'),
                    'Departures a day' => count(config('atv.time_slots')),
                    'Rides to choose from' => $packages->count(),
                ] as $label => $number)
                    <div><dt>{{ $label }}</dt><dd><span data-count="{{ $number }}">{{ $number }}</span></dd></div>
                @endforeach
            </dl>
        </div>
        <figure class="hero-photo">
            <span class="hero-glow" aria-hidden="true"></span>
            <div class="hero-frame">
                <img src="{{ $photo }}&w=760&h=950"
                     srcset="{{ $photo }}&w=480&h=600 480w, {{ $photo }}&w=760&h=950 760w, {{ $photo }}&w=1140&h=1425 1140w"
                     sizes="(max-width: 860px) 100vw, 470px"
                     width="760" height="950" fetchpriority="high"
                     alt="A rider in a helmet driving a red ATV along a muddy dirt track">
            </div>
            <figcaption>Photo by <a href="https://unsplash.com/@mannydream?utm_source=atv_booking_system&utm_medium=referral">Manny Moreno</a> on <a href="https://unsplash.com/?utm_source=atv_booking_system&utm_medium=referral">Unsplash</a></figcaption>
        </figure>
    </div>
</section>

<section class="inclusions" aria-label="Included with every ride">
    <div class="container">
        <ul data-stagger>
            @foreach (['helmet' => 'Helmet, gloves and briefing', 'guide' => 'Trail guide on every ride', 'clock' => 'Practice lap before you start', 'shower' => 'Showers and free parking'] as $icon => $text)
                <li data-reveal><x-icon :name="$icon" />{{ $text }}</li>
            @endforeach
        </ul>
        <p class="inclusions-note">Riders must be 7 or older. Under-16s ride with a parent present.</p>
    </div>
</section>

<div class="marquee">
    <div class="marquee-track" aria-hidden="true">
        @for ($i = 0; $i < 2; $i++)
            @foreach (['Red mud', 'Jungle trails', 'River crossings', 'Rubber estates', 'Hill tracks', 'Rinching', 'Four wheels'] as $word)<span>{{ $word }}</span>@endforeach
        @endfor
    </div>
    {{-- Shown by js/app.js; one fixed label, aria-pressed carries the state --}}
    <button type="button" class="marquee-toggle" aria-pressed="false" aria-label="Pause scrolling words" hidden>
        <x-icon name="pause" class="i-pause" />
        <x-icon name="play" class="i-play" />
    </button>
</div>

<section class="section" id="rides">
    <div class="container">
        <div class="section-head" data-reveal>
            <div>
                <h2 class="bar">Choose your ride</h2>
                <p class="muted">Prices are per rider, and every rider gets their own ATV.</p>
            </div>
        </div>

        @if ($packages->isEmpty())
            <p class="muted">There are no rides open for booking right now. Call us on {{ config('atv.park.phone') }} for group bookings.</p>
        @else
            <div class="rides" data-stagger>
                @foreach ($packages as $package)
                    @php($level = ['Beginner' => 1, 'Intermediate' => 2, 'Advanced' => 3][$package->difficulty] ?? 1)
                    <article class="ride" data-reveal data-tilt>
                        <div>
                            <h3>{{ $package->name }}</h3>
                            <p>{{ $package->description }}</p>
                        </div>
                        <dl class="ride-facts">
                            <dt>Level</dt>
                            <dd class="level">
                                <span class="level-dots" aria-hidden="true">@for ($i = 1; $i <= 3; $i++)<i @class(['on' => $i <= $level])></i>@endfor</span>
                                {{ $package->difficulty }}
                            </dd>
                            <dt>Duration</dt><dd>{{ $package->durationLabel() }}</dd>
                            <dt>Group size</dt><dd>Up to {{ $package->max_riders }} riders</dd>
                        </dl>
                        <div class="ride-buy">
                            <div class="price">{{ config('atv.currency') }} {{ number_format($package->price, 0) }} <small>per rider</small></div>
                            <a href="{{ route('booking.create', ['package' => $package->slug]) }}" class="btn btn-primary"
                               aria-label="Book {{ $package->name }}">Book this ride</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <h2 class="bar" data-reveal>How booking works</h2>
        <ol class="steps" data-stagger>
            <li data-reveal><strong>Pick a ride and time</strong><p>Choose a ride, a date, a departure time and how many people are riding.</p></li>
            <li data-reveal><strong>Pay online</strong><p>Pay with FPX, card or e-wallet. We hold your ATVs for {{ config('atv.hold_minutes') }} minutes while you pay.</p></li>
            <li data-reveal><strong>Arrive and ride</strong><p>Show your booking reference at the counter 15 minutes before your departure.</p></li>
        </ol>
    </div>
</section>
@endsection
