@extends('layouts.app')
@section('title', 'ATV Rides & Trail Adventures')

@section('content')
<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="eyebrow">Rinching, Semenyih</span>
            <h1>Mud, jungle trails and hilltop views on four wheels.</h1>
            <p>Pick a ride, choose your time slot and pay online in under two minutes. Guided rides for beginners, families and thrill-seekers.</p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:24px">
                <a href="{{ route('booking.create') }}" class="btn btn-primary">Book a Ride</a>
                <a href="#packages" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.3)">View Packages</a>
            </div>
        </div>
        <div class="hero-card">
            <h3>Every ride includes</h3>
            <ul>
                <li>Helmet, gloves and safety briefing</li>
                <li>Experienced trail guide</li>
                <li>Practice lap before you hit the trail</li>
                <li>Free parking and shower facilities</li>
            </ul>
            <p class="small" style="margin:0">Minimum age 7 (with guide). Riders under 16 must have a parent present.</p>
        </div>
    </div>
</section>

<section class="section" id="packages">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Ride Packages</h2>
                <p class="muted" style="margin:0">Prices are per rider. Each rider gets their own ATV.</p>
            </div>
            <a href="{{ route('booking.create') }}" class="btn btn-dark">Start Booking</a>
        </div>

        <div class="grid grid-4">
            @forelse ($packages as $package)
                <article class="card package-card">
                    <div class="package-top {{ $package->difficulty }}"></div>
                    <div class="card-body">
                        <h3>{{ $package->name }}</h3>
                        <div class="meta">
                            <span class="chip">{{ $package->durationLabel() }}</span>
                            <span class="chip">{{ $package->difficulty }}</span>
                            <span class="chip">Up to {{ $package->max_riders }} riders</span>
                        </div>
                        <p class="muted small">{{ $package->description }}</p>
                        <div class="price">{{ config('atv.currency') }} {{ number_format($package->price, 0) }} <small>/ rider</small></div>
                        <a href="{{ route('booking.create', ['package' => $package->slug]) }}" class="btn btn-primary btn-block" style="margin-top:14px">Book this ride</a>
                    </div>
                </article>
            @empty
                <p class="muted">No packages available right now. Please check back soon.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <h2>How booking works</h2>
        <div class="grid grid-3 steps" style="margin-top:20px">
            <div class="step"><div><strong>Choose your ride</strong><p class="muted small">Pick a package, date, time slot and number of riders.</p></div></div>
            <div class="step"><div><strong>Pay securely</strong><p class="muted small">Pay with FPX, card or e-wallet. Your slot is held for {{ config('atv.hold_minutes') }} minutes.</p></div></div>
            <div class="step"><div><strong>Show up and ride</strong><p class="muted small">Show your booking reference at the counter 15 minutes before your slot.</p></div></div>
        </div>
    </div>
</section>
@endsection
