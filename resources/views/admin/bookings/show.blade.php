@extends('layouts.admin')
@section('title', 'Booking '.$booking->reference)

@section('content')
<a href="{{ route('admin.bookings.index') }}" class="small">← All bookings</a>
<h1 style="margin-top:8px"><span class="mono">{{ $booking->reference }}</span> @include('admin._badges')</h1>

<div class="layout-2" style="margin-top:20px">
    <div class="card"><div class="card-body">
        <h3>Booking details</h3>
        <dl class="kv">
            <dt>Customer</dt><dd>{{ $booking->customer_name }}</dd>
            <dt>Email</dt><dd><a href="mailto:{{ $booking->customer_email }}">{{ $booking->customer_email }}</a></dd>
            <dt>Phone</dt><dd>{{ $booking->customer_phone }}</dd>
            <dt>Package</dt><dd>{{ $booking->package->name }} ({{ $booking->package->durationLabel() }})</dd>
            <dt>Ride date</dt><dd>{{ $booking->booking_date->format('l, j F Y') }}</dd>
            <dt>Time slot</dt><dd>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $booking->time_slot)->format('g:i A') }}</dd>
            <dt>Riders</dt><dd>{{ $booking->riders }}</dd>
            <dt>Total</dt><dd>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</dd>
            <dt>Notes</dt><dd style="white-space:pre-line;font-weight:400">{{ $booking->notes ?: '—' }}</dd>
            <dt>Booked at</dt><dd>{{ $booking->created_at->format('j M Y, g:i A') }}</dd>
        </dl>

        <h3 style="margin-top:24px">Payments</h3>
        @forelse ($booking->payments as $payment)
            <div class="summary-line"><span>{{ $payment->methodLabel() }} · <span class="mono small">{{ $payment->transaction_ref }}</span></span>
                <span>{{ config('atv.currency') }} {{ number_format($payment->amount, 2) }} · {{ $payment->created_at->format('j M, g:i A') }}</span></div>
        @empty
            <p class="muted">No payments recorded.</p>
        @endforelse
    </div></div>

    <aside class="card"><div class="card-body">
        <h3>Update status</h3>
        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}">
            @csrf @method('PATCH')
            <div class="field">
                <label for="status">Booking status</label>
                <select name="status" id="status">
                    @foreach ($booking->adminStatusOptions() as $s)
                        <option value="{{ $s }}" @selected($booking->status === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                @error('status')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="payment_status">Payment status</label>
                <select name="payment_status" id="payment_status">
                    @foreach (\App\Models\Booking::PAYMENT_STATUSES as $s)
                        <option value="{{ $s }}" @selected($booking->payment_status === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                @error('payment_status')<div class="error">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-dark btn-block">Save changes</button>
        </form>
        <p class="muted small">Mark rides as <strong>completed</strong> after the customer has ridden. Cancelled bookings free their ATVs immediately.</p>
    </div></aside>
</div>
@endsection
