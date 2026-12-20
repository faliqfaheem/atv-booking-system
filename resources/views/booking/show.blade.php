@extends('layouts.app')
@section('title', 'Booking '.$booking->reference)

@section('content')
@php($when = $booking->booking_date->format('l, j F Y'))
<section class="section">
<div class="container container-md">
    <div class="card ticket-card">
        <div class="ticket-head">
            <div>
                <p class="small muted" style="margin:0 0 6px" aria-hidden="true">Booking reference</p>
                <h1 class="ticket-ref"><span class="sr-only">Booking reference </span>{{ $booking->reference }}</h1>
            </div>
            <div><x-booking.status-badges :booking="$booking" /></div>
        </div>
        <div class="card-body">
        @if ($booking->status === 'confirmed')
            <x-alert type="success" class="mt-0">You're booked. Arrive 15 minutes before your departure and show this reference at the counter.</x-alert>
        @elseif ($booking->isPayable())
            <x-alert type="error" class="mt-0">Not paid yet. Your ATVs are only held for {{ config('atv.hold_minutes') }} minutes after booking.</x-alert>
        @elseif ($booking->status === 'expired' || $booking->isHoldExpired())
            <x-alert type="error" class="mt-0">This booking expired because payment wasn't completed within {{ config('atv.hold_minutes') }} minutes. Please make a new booking.</x-alert>
        @elseif ($booking->status === 'pending' && $booking->startsAt()->isPast())
            <x-alert type="error" class="mt-0">This ride time has passed and the booking was not paid. Please make a new booking or call us.</x-alert>
        @elseif ($booking->status === 'cancelled')
            <x-alert type="error" class="mt-0">This booking has been cancelled.@if ($booking->payment_status === 'refunded') Your refund is being processed.@endif</x-alert>
        @endif

        <div class="ticket">
            <dl class="kv">
                <dt>Package</dt><dd>{{ $booking->package->name }} ({{ $booking->package->durationLabel() }})</dd>
                <dt>Date</dt><dd>{{ $when }}</dd>
                <dt>Time</dt><dd>{{ $booking->timeLabel() }}</dd>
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

        <div class="btn-row mt-2">
            @if ($booking->isPayable())
                <a href="{{ route('payment.show', $booking) }}" class="btn btn-primary">Pay now</a>
            @endif
            <button type="button" class="btn btn-outline" data-print hidden>Print</button>
            @if ($booking->isCancellableByCustomer())
                <form method="POST" action="{{ route('booking.cancel', $booking) }}" data-confirm="Cancel this booking?">
                    @csrf
                    <button type="submit" class="btn btn-danger">Cancel this booking</button>
                </form>
            @endif
        </div>
    </div></div>
</div>
</section>

@if (session('just_paid') && $booking->status === 'confirmed')
{{-- One-time "Booking confirmed" popup right after payment; opened by js/app.js --}}
<dialog class="success-dialog" id="paid-dialog" data-open-on-load aria-labelledby="paid-title" aria-describedby="paid-desc">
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
        <div><dt>When</dt><dd>{{ $booking->booking_date->format('D, j M') }}, {{ $booking->timeLabel() }}</dd></div>
        <div><dt>Riders</dt><dd>{{ $booking->riders }}</dd></div>
        <div><dt>Paid</dt><dd>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</dd></div>
    </dl>
    <p class="small muted">Arrive 15 minutes early and show this reference at the counter.</p>
    <form method="dialog" class="success-actions">
        <button type="button" class="btn btn-outline" data-print hidden>Print ticket</button>
        <button class="btn btn-primary" autofocus>View my booking</button>
    </form>
</dialog>
@endif
@endsection
