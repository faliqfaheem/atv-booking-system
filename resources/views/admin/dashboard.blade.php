@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<h1>Dashboard</h1>
<p class="muted">{{ today()->format('l, j F Y') }}</p>

<div class="grid grid-4 stats">
    <div class="card stat"><div class="muted small">Today's bookings</div><div class="num">{{ $stats['today_bookings'] }}</div></div>
    <div class="card stat"><div class="muted small">Riders today</div><div class="num">{{ $stats['today_riders'] }}</div></div>
    <div class="card stat"><div class="muted small">Upcoming confirmed</div><div class="num">{{ $stats['upcoming'] }}</div></div>
    <div class="card stat"><div class="muted small">Revenue this month</div><div class="num">{{ config('atv.currency') }} {{ number_format($stats['month_revenue'], 2) }}</div></div>
</div>

<div class="grid grid-2">
    <section class="card" aria-labelledby="schedule-title"><div class="card-body">
        <h2 class="h3" id="schedule-title">Today's schedule</h2>
        @forelse ($todaySchedule->groupBy('time_slot') as $slot => $items)
            <div class="summary-line">
                <strong>{{ \App\Models\Booking::slotLabel($slot) }}</strong>
                <span>{{ $items->sum('riders') }} / {{ config('atv.units_per_slot') }} ATVs · {{ $items->count() }} booking(s)</span>
            </div>
        @empty
            <p class="muted">No confirmed rides today.</p>
        @endforelse
    </div></section>

    <section class="card" aria-labelledby="latest-title"><div class="card-body">
        <div class="card-head"><h2 class="h3" id="latest-title">Latest bookings</h2><a href="{{ route('admin.bookings.index') }}" class="small">View all</a></div>
        <div class="table-wrap" tabindex="0" aria-labelledby="latest-title"><table>
            <tbody>
            @forelse ($recent as $booking)
                <tr>
                    <td><a href="{{ route('admin.bookings.show', $booking) }}" class="mono">{{ $booking->reference }}</a></td>
                    <td>{{ $isDemo ? $booking->maskedName() : $booking->customer_name }}</td>
                    <td>{{ $booking->booking_date->format('j M') }}</td>
                    <td><x-booking.status-badges :booking="$booking" /></td>
                </tr>
            @empty
                <tr><td class="muted">No bookings yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></section>
</div>
@endsection
