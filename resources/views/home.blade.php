@extends('layouts.app')
@section('title', 'Guided ATV rides in Rinching')

@section('content')
<section class="hero">
    <div class="container hero-inner hero-grid">
        <div>
        <p class="hero-place">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            {{ config('atv.park.location') }}
        </p>
        <h1>Red mud. Jungle trails. Four wheels.</h1>
        <p class="hero-lede">Guided ATV rides through rubber estates, river crossings and hill tracks, 45 minutes from KL. Pick a ride and a time, and you're booked in two minutes.</p>
        <div class="hero-actions">
            <a href="{{ route('booking.create') }}" class="btn btn-hivis">Book a ride</a>
            <a href="#rides" class="btn btn-ghost-light">Compare rides</a>
        </div>
        </div>
        @php($photo = 'https://images.unsplash.com/photo-1612118756064-5403ff7747de?auto=format&fit=crop&q=70')
        <figure class="hero-photo">
            <img src="{{ $photo }}&w=760&h=950"
                 srcset="{{ $photo }}&w=480&h=600 480w, {{ $photo }}&w=760&h=950 760w, {{ $photo }}&w=1140&h=1425 1140w"
                 sizes="(max-width: 860px) 100vw, 440px"
                 width="760" height="950" fetchpriority="high"
                 alt="A rider in a helmet driving a red ATV along a muddy dirt track">
            <figcaption>Photo by <a href="https://unsplash.com/@mannydream?utm_source=atv_booking_system&utm_medium=referral">Manny Moreno</a> on <a href="https://unsplash.com/?utm_source=atv_booking_system&utm_medium=referral">Unsplash</a></figcaption>
        </figure>
    </div>

    {{-- Layered hills with the trail winding through them --}}
    <svg class="hero-art" viewBox="0 0 1440 300" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="M0 150 C 160 90 300 120 430 95 S 720 30 880 80 S 1180 60 1300 40 L1440 30 V300 H0Z" fill="#1b3d2e"/>
        <path d="M0 210 C 200 160 340 190 520 150 S 860 120 1040 165 S 1300 140 1440 120 V300 H0Z" fill="#2f5d3a"/>
        <path class="trail" d="M-20 280 C 180 250 300 215 470 225 S 760 262 930 220 S 1200 170 1460 182" fill="none" stroke="#f2c230" stroke-width="5"/>
        <path d="M0 262 C 260 232 420 268 660 250 S 1080 226 1260 246 S 1400 252 1440 246 V300 H0Z" fill="#a83a17"/>
        <path d="M0 286 C 300 272 520 294 820 282 S 1260 270 1440 280 V300 H0Z" fill="#ffffff"/>
    </svg>
</section>

<section class="inclusions" aria-label="Included with every ride">
    <div class="container">
        <ul>
            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 15a8 8 0 0 1 16 0v2H4z"/><path d="M12 7V4M4 17h16"/></svg>Helmet, gloves and briefing</li>
            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="7" r="3.5"/><path d="M5 21c0-4 3-6.5 7-6.5s7 2.5 7 6.5"/></svg>Trail guide on every ride</li>
            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg>Practice lap before you start</li>
            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4v6a5 5 0 0 0 10 0V4"/><path d="M12 15v5M9 20h6"/></svg>Showers and free parking</li>
        </ul>
        <p class="inclusions-note">Riders must be 7 or older. Under-16s ride with a parent present.</p>
    </div>
</section>

<section class="section" id="rides">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Choose your ride</h2>
                <p class="muted">Prices are per rider, and every rider gets their own ATV.</p>
            </div>
        </div>

        @if ($packages->isEmpty())
            <p class="muted">There are no rides open for booking right now. Call us on {{ config('atv.park.phone') }} for group bookings.</p>
        @else
            <div class="rides">
                @foreach ($packages as $package)
                    @php($level = ['Beginner' => 1, 'Intermediate' => 2, 'Advanced' => 3][$package->difficulty] ?? 1)
                    <article class="ride">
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
        <h2>How booking works</h2>
        <ol class="steps" style="margin-top:24px">
            <li><strong>Pick a ride and time</strong><p>Choose a ride, a date, a departure time and how many people are riding.</p></li>
            <li><strong>Pay online</strong><p>Pay with FPX, card or e-wallet. We hold your ATVs for {{ config('atv.hold_minutes') }} minutes while you pay.</p></li>
            <li><strong>Arrive and ride</strong><p>Show your booking reference at the counter 15 minutes before your departure.</p></li>
        </ol>
    </div>
</section>
@endsection
