@extends('layouts.admin')
@section('title', 'Bookings')

@section('content')
<h1>Bookings</h1>

<form method="GET" class="filters">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search reference, name, email, phone" aria-label="Search">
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
    <button class="btn btn-dark btn-sm">Filter</button>
    @if (array_filter($filters))<a href="{{ route('admin.bookings.index') }}" class="btn btn-outline btn-sm">Clear</a>@endif
</form>

<div class="card table-wrap">
    <table>
        <thead><tr><th>Reference</th><th>Customer</th><th>Package</th><th>Ride date</th><th>Riders</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($bookings as $booking)
            <tr>
                <td class="mono">{{ $booking->reference }}</td>
                <td>{{ $booking->customer_name }}<div class="muted small">{{ $booking->customer_phone }}</div></td>
                <td>{{ $booking->package->name }}</td>
                <td>{{ $booking->booking_date->format('j M Y') }}<div class="muted small">{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $booking->time_slot)->format('g:i A') }}</div></td>
                <td>{{ $booking->riders }}</td>
                <td>{{ config('atv.currency') }} {{ number_format($booking->total_amount, 2) }}</td>
                <td>@include('admin._badges')</td>
                <td><a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-outline btn-sm">View</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted" style="text-align:center;padding:32px">No bookings match these filters.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($bookings->hasPages())
<nav class="pagination" aria-label="Pagination">
    @if ($bookings->onFirstPage())<span class="disabled">‹ Prev</span>@else<a href="{{ $bookings->previousPageUrl() }}">‹ Prev</a>@endif
    <span class="current">Page {{ $bookings->currentPage() }} of {{ $bookings->lastPage() }}</span>
    @if ($bookings->hasMorePages())<a href="{{ $bookings->nextPageUrl() }}">Next ›</a>@else<span class="disabled">Next ›</span>@endif
</nav>
@endif
@endsection
