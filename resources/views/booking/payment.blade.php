@extends('layouts.app')
@section('title', 'Payment')

@section('content')
<section class="section">
<div class="container">
    <h1>Payment</h1>
    <div class="layout-2">
        <div class="card"><div class="card-body">
            <div class="demo-note"><strong>Demo payment.</strong> This is a portfolio project. No real money is charged.</div>
            <form method="POST" action="{{ route('payment.process', $booking) }}">
                @csrf
                <h3>Choose a payment method</h3>
                @foreach (config('atv.payment_methods') as $key => $label)
                    <label class="pay-option">
                        <input type="radio" name="method" value="{{ $key }}" @checked(old('method', 'fpx') === $key)> {{ $label }}
                    </label>
                @endforeach
                @error('method')<div class="error">{{ $message }}</div>@enderror
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:12px">
                    Pay {{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}
                </button>
            </form>
            <p class="muted small">Complete payment within {{ config('atv.hold_minutes') }} minutes of booking or your slot will be released
                (by {{ $booking->created_at->copy()->addMinutes(config('atv.hold_minutes'))->timezone(config('app.timezone'))->format('g:i A') }}).</p>
        </div></div>

        <aside class="card"><div class="card-body">
            <h3>Order summary</h3>
            <div class="summary-line"><span class="muted">Reference</span><strong class="mono">{{ $booking->reference }}</strong></div>
            <div class="summary-line"><span class="muted">Package</span><span>{{ $booking->package->name }}</span></div>
            <div class="summary-line"><span class="muted">Date</span><span>{{ $booking->booking_date->format('D, j M Y') }}</span></div>
            <div class="summary-line"><span class="muted">Time</span><span>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $booking->time_slot)->format('g:i A') }}</span></div>
            <div class="summary-line"><span class="muted">Riders</span><span>{{ $booking->riders }} × {{ config('atv.currency') }} {{ number_format($booking->package->price, 2) }}</span></div>
            <div class="summary-total"><span>Total</span><span>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</span></div>
        </div></aside>
    </div>
</div>
</section>
@endsection
