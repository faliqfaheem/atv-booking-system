@extends('layouts.admin')
@section('title', 'Booking '.$booking->reference)

@section('content')
<a href="{{ route('admin.bookings.index') }}" class="small"><span aria-hidden="true">←</span> All bookings</a>
<h1 style="margin-top:8px"><span class="mono">{{ $booking->reference }}</span> <x-booking.status-badges :booking="$booking" /></h1>

<div class="layout-2 mt-2">
    <section class="card" aria-labelledby="details-title"><div class="card-body">
        <h2 class="h3" id="details-title">Booking details</h2>
        <dl class="kv">
            @if ($isDemo)
                <dt>Customer</dt><dd>{{ $booking->maskedName() }}</dd>
                <dt>Email</dt><dd>{{ $booking->maskedEmail() }}</dd>
                <dt>Phone</dt><dd>{{ $booking->maskedPhone() }}</dd>
            @else
                <dt>Customer</dt><dd>{{ $booking->customer_name }}</dd>
                <dt>Email</dt><dd><a href="mailto:{{ $booking->customer_email }}">{{ $booking->customer_email }}</a></dd>
                <dt>Phone</dt><dd>{{ $booking->customer_phone }}</dd>
            @endif
            <dt>Package</dt><dd>{{ $booking->package->name }} ({{ $booking->package->durationLabel() }})</dd>
            <dt>Ride date</dt><dd>{{ $booking->booking_date->format('l, j F Y') }}</dd>
            <dt>Time slot</dt><dd>{{ $booking->timeLabel() }}</dd>
            <dt>Riders</dt><dd>{{ $booking->riders }}</dd>
            <dt>Total</dt><dd>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</dd>
            <dt>Notes</dt><dd class="pre-line">@if ($isDemo && $booking->notes)<span class="muted">Hidden in the demo</span>@else{{ $booking->notes ?: '—' }}@endif</dd>
            <dt>Booked at</dt><dd>{{ $booking->created_at->format('j M Y, g:i A') }}</dd>
        </dl>

        <h2 class="h3" style="margin-top:24px">Payments</h2>
        @forelse ($booking->payments as $payment)
            <div class="summary-line"><span>{{ $payment->methodLabel() }} · <span class="mono small">{{ $payment->transaction_ref }}</span></span>
                <span>{{ config('atv.currency') }} {{ number_format($payment->amount, 2) }} · {{ $payment->created_at->format('j M, g:i A') }}</span></div>
        @empty
            <p class="muted">No payments recorded.</p>
        @endforelse
    </div></section>

    <aside class="card" aria-labelledby="status-title"><div class="card-body">
        <h2 class="h3" id="status-title">Update status</h2>
        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}">
            @csrf @method('PATCH')
            <div class="field">
                <label for="status">Booking status</label>
                <select name="status" id="status" @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                    @foreach ($booking->adminStatusOptions() as $s)
                        <option value="{{ $s }}" @selected($booking->status === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <x-form.error name="status" />
            </div>
            <div class="field">
                <label for="payment_status">Payment status</label>
                <select name="payment_status" id="payment_status" @error('payment_status') aria-invalid="true" aria-describedby="payment_status-error" @enderror>
                    @foreach (\App\Models\Booking::PAYMENT_STATUSES as $s)
                        <option value="{{ $s }}" @selected($booking->payment_status === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <x-form.error name="payment_status" />
            </div>
            <button type="submit" class="btn btn-dark btn-block">Save changes</button>
        </form>
        <p class="muted small">Mark rides as <strong>completed</strong> after the customer has ridden. Cancelled bookings free their ATVs immediately.</p>
    </div></aside>
</div>
@endsection
