@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<h1>Dashboard</h1>
<p class="muted">{{ today()->format('l, j F Y') }}</p>

<div class="grid grid-4" style="margin:20px 0 28px">
    <div class="card stat"><div class="muted small">Today's bookings</div><div class="num">{{ $stats['today_bookings'] }}</div></div>
    <div class="card stat"><div class="muted small">Riders today</div><div class="num">{{ $stats['today_riders'] }}</div></div>
    <div class="card stat"><div class="muted small">Upcoming confirmed</div><div class="num">{{ $stats['upcoming'] }}</div></div>
    <div class="card stat"><div class="muted small">Revenue this month</div><div class="num">{{ config('atv.currency') }} {{ number_format($stats['month_revenue'], 2) }}</div></div>
</div>

<div class="grid grid-2">
    <div class="card"><div class="card-body">
        <h3>Today's schedule</h3>
        @forelse ($todaySchedule->groupBy('time_slot') as $slot => $items)
            <div class="summary-line">
                <strong>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $slot)->format('g:i A') }}</strong>
                <span>{{ $items->sum('riders') }} / {{ config('atv.units_per_slot') }} ATVs · {{ $items->count() }} booking(s)</span>
            </div>
        @empty
            <p class="muted">No confirmed rides today.</p>
        @endforelse
    </div></div>

    <div class="card"><div class="card-body">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><h3 style="margin:0">Latest bookings</h3><a href="{{ route('admin.bookings.index') }}" class="small">View all</a></div>
        <div class="table-wrap"><table>
            <tbody>
            @forelse ($recent as $booking)
                <tr>
                    <td><a href="{{ route('admin.bookings.show', $booking) }}" class="mono">{{ $booking->reference }}</a></td>
                    <td>{{ $booking->customer_name }}</td>
                    <td>{{ $booking->booking_date->format('j M') }}</td>
                    <td>@include('admin._badges')</td>
                </tr>
            @empty
                <tr><td class="muted">No bookings yet.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
</div>
@endsection
