@extends('layouts.app')
@section('title', 'Payment')

@section('content')
<section class="section">
<div class="container">
    <h1>Pay for your ride</h1>
    <x-progress-steps :current="3" />
    <div class="layout-2">
        <div class="card"><div class="card-body">
            <div class="demo-note"><strong>Demo payment:</strong> this is a portfolio project, so no money is charged.</div>
            <form method="POST" action="{{ route('payment.process', $booking) }}">
                @csrf
                <fieldset aria-labelledby="pay-method-title" @error('method') aria-describedby="method-error" @enderror style="margin:0">
                    <h2 class="step-title" id="pay-method-title" style="font-size:1.5rem">Payment method</h2>
                    @foreach (config('atv.payment_methods') as $key => $label)
                        <label class="pay-option">
                            <input type="radio" name="method" value="{{ $key }}" @checked(old('method', 'fpx') === $key)> {{ $label }}
                        </label>
                    @endforeach
                    <x-form.error name="method" />
                </fieldset>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:12px">
                    Pay {{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}
                </button>
            </form>
            <p class="muted small" style="margin:14px 0 0">Your ATVs are held until {{ $booking->created_at->copy()->addMinutes(config('atv.hold_minutes'))->timezone(config('app.timezone'))->format('g:i A') }}. After that, they're released to other riders.</p>
        </div></div>

        <aside class="card summary-card" aria-label="Booking summary"><div class="card-body">
            <h3>Your booking</h3>
            <x-summary-line label="Reference"><strong class="mono">{{ $booking->reference }}</strong></x-summary-line>
            <x-summary-line label="Package"><span>{{ $booking->package->name }}</span></x-summary-line>
            <x-summary-line label="Date"><span>{{ $booking->booking_date->format('D, j M Y') }}</span></x-summary-line>
            <x-summary-line label="Time"><span>{{ $booking->timeLabel() }}</span></x-summary-line>
            <x-summary-line label="Riders"><span>{{ $booking->riders }} × {{ config('atv.currency') }} {{ number_format($booking->package->price, 2) }}</span></x-summary-line>
            <div class="summary-total"><span>Total</span><span>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</span></div>
        </div></aside>
    </div>
</div>
</section>
@endsection
