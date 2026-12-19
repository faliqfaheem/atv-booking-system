<span class="badge badge-{{ $booking->statusColor() }}">{{ $booking->isHoldExpired() ? 'expired' : $booking->status }}</span>
<span class="badge badge-{{ ['paid' => 'green', 'refunded' => 'blue'][$booking->payment_status] ?? 'grey' }}">{{ $booking->payment_status }}</span>
