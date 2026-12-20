@extends('layouts.admin')
@section('title', 'Bookings')

@section('content')
<h1>Bookings</h1>

<form method="GET" class="filters" role="search" aria-label="Filter bookings">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ $isDemo ? 'Search reference' : 'Search reference, name, email, phone' }}" aria-label="Search">
    <select name="status" aria-label="Status">
        <option value="">All statuses</option>
        @foreach (\App\Models\Booking::STATUSES as $s)
            <option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
    <select name="package" aria-label="Package">
        <option value="">All packages</option>
        @foreach ($packages as $p)
            <option value="{{ $p->id }}" @selected(($filters['package'] ?? '') == $p->id)>{{ $p->name }}</option>
        @endforeach
    </select>
    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" aria-label="Ride date">
    <button type="submit" class="btn btn-dark btn-sm">Filter</button>
    @if (array_filter($filters))<a href="{{ route('admin.bookings.index') }}" class="btn btn-outline btn-sm">Clear</a>@endif
</form>

<div class="card table-wrap" tabindex="0" role="region" aria-label="Bookings">
    <table>
        <thead><tr><th scope="col">Reference</th><th scope="col">Customer</th><th scope="col">Package</th><th scope="col">Ride date</th><th scope="col">Riders</th><th scope="col">Total</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        @forelse ($bookings as $booking)
            <tr>
                <td class="mono">{{ $booking->reference }}</td>
                <td>{{ $isDemo ? $booking->maskedName() : $booking->customer_name }}<div class="muted small">{{ $isDemo ? $booking->maskedPhone() : $booking->customer_phone }}</div></td>
                <td>{{ $booking->package->name }}</td>
                <td>{{ $booking->booking_date->format('j M Y') }}<div class="muted small">{{ $booking->timeLabel() }}</div></td>
                <td>{{ $booking->riders }}</td>
                <td>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</td>
                <td><x-booking.status-badges :booking="$booking" /></td>
                <td><a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-outline btn-sm" aria-label="View booking {{ $booking->reference }}">View</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted empty">No bookings match these filters.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($bookings->hasPages())
<nav class="pagination" aria-label="Pagination">
    @if ($bookings->onFirstPage())<span class="disabled">‹ Prev</span>@else<a href="{{ $bookings->previousPageUrl() }}" rel="prev">‹ Prev</a>@endif
    <span class="current" aria-current="page">Page {{ $bookings->currentPage() }} of {{ $bookings->lastPage() }}</span>
    @if ($bookings->hasMorePages())<a href="{{ $bookings->nextPageUrl() }}" rel="next">Next ›</a>@else<span class="disabled">Next ›</span>@endif
</nav>
@endif
@endsection
