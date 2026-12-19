@extends('layouts.app')
@section('title', 'Booking '.$booking->reference)

@section('content')
<section class="section">
<div class="container" style="max-width:760px">
    <div class="card ticket-card">
        <div class="ticket-head">
            <div>
                <p class="small muted" style="margin:0 0 6px">Booking reference</p>
                <div class="ticket-ref">{{ $booking->reference }}</div>
            </div>
            <div>
                <span class="badge badge-{{ $booking->statusColor() }}">{{ $booking->isHoldExpired() ? 'expired' : $booking->status }}</span>
                <span class="badge badge-{{ $booking->payment_status === 'paid' ? 'green' : 'grey' }}">{{ $booking->payment_status }}</span>
            </div>
        </div>
        <div class="card-body">
        @if ($booking->status === 'confirmed')
            <div class="alert alert-success" style="margin-top:0">You're booked. Arrive 15 minutes before your departure and show this reference at the counter.</div>
        @elseif ($booking->isPayable())
            <div class="alert alert-error" style="margin-top:0">Not paid yet. Your ATVs are only held for {{ config('atv.hold_minutes') }} minutes after booking.</div>
        @elseif ($booking->status === 'expired' || $booking->isHoldExpired())
            <div class="alert alert-error" style="margin-top:0">This booking expired because payment wasn't completed within {{ config('atv.hold_minutes') }} minutes. Please make a new booking.</div>
        @elseif ($booking->status === 'pending' && $booking->startsAt()->isPast())
            <div class="alert alert-error" style="margin-top:0">This ride time has passed and the booking was not paid. Please make a new booking or call us.</div>
        @elseif ($booking->status === 'cancelled')
            <div class="alert alert-error" style="margin-top:0">This booking has been cancelled.@if ($booking->payment_status === 'refunded') Your refund is being processed.@endif</div>
        @endif

        <div class="ticket" style="margin-top:16px">
            <dl class="kv">
                <dt>Package</dt><dd>{{ $booking->package->name }} ({{ $booking->package->durationLabel() }})</dd>
                <dt>Date</dt><dd>{{ $booking->booking_date->format('l, j F Y') }}</dd>
                <dt>Time</dt><dd>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $booking->time_slot)->format('g:i A') }}</dd>
                <dt>Riders</dt><dd>{{ $booking->riders }}</dd>
                <dt>Name</dt><dd>{{ $booking->customer_name }}</dd>
                <dt>Email</dt><dd>{{ $booking->customer_email }}</dd>
                <dt>Phone</dt><dd>{{ $booking->customer_phone }}</dd>
                <dt>Total</dt><dd>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</dd>
                @foreach ($booking->payments as $payment)
                    <dt>Paid via</dt><dd>{{ $payment->methodLabel() }} · <span class="mono small">{{ $payment->transaction_ref }}</span></dd>
                @endforeach
            </dl>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px">
            @if ($booking->isPayable())
                <a href="{{ route('payment.show', $booking) }}" class="btn btn-primary">Pay now</a>
            @endif
            <button type="button" class="btn btn-outline" onclick="window.print()">Print</button>
            @if (in_array($booking->status, ['pending', 'confirmed']) && $booking->booking_date->gt(today()) && ! $booking->isHoldExpired())
                <form method="POST" action="{{ route('booking.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')">
                    @csrf
                    <button class="btn btn-danger">Cancel this booking</button>
                </form>
            @endif
        </div>
    </div></div>
</div>
</section>

@if (session('just_paid') && $booking->status === 'confirmed')
<dialog class="success-dialog" id="paid-dialog" aria-labelledby="paid-title" aria-describedby="paid-desc">
    <div class="success-mark" aria-hidden="true">
        <svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-16"/></svg>
    </div>
    <h2 id="paid-title">Booking confirmed</h2>
    <p id="paid-desc" class="muted">Payment received. See you on the trail!</p>
    <div class="success-ref">
        <span class="small muted">Your booking reference</span>
        <strong>{{ $booking->reference }}</strong>
    </div>
    <dl class="success-facts">
        <div><dt>Ride</dt><dd>{{ $booking->package->name }}</dd></div>
        <div><dt>When</dt><dd>{{ $booking->booking_date->format('D, j M') }}, {{ \Illuminate\Support\Carbon::createFromFormat('H:i', $booking->time_slot)->format('g:i A') }}</dd></div>
        <div><dt>Riders</dt><dd>{{ $booking->riders }}</dd></div>
        <div><dt>Paid</dt><dd>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</dd></div>
    </dl>
    <p class="small muted">Arrive 15 minutes early and show this reference at the counter.</p>
    <form method="dialog" class="success-actions">
        <button type="button" class="btn btn-outline" onclick="window.print()">Print ticket</button>
        <button class="btn btn-primary" autofocus>View my booking</button>
    </form>
</dialog>
<script>
    (() => {
        const d = document.getElementById('paid-dialog');
        if (!d) return;
        if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', '');
        d.addEventListener('click', e => { if (e.target === d) d.close(); });
    })();
</script>
@endif
@endsection
