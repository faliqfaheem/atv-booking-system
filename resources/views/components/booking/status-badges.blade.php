@props(['booking'])
{{-- Booking status + payment status badges (customer ticket and admin tables). --}}
<span class="badge badge-{{ $booking->statusColor() }}">{{ $booking->displayStatus() }}</span>
<span class="badge badge-{{ $booking->paymentStatusColor() }}">{{ $booking->payment_status }}</span>
