@props(['current' => 1, 'interactive' => false])
{{--
    Booking step indicator. interactive: steps 1-2 follow focus inside the booking form
    (data-progress, see js/booking-form.js).
--}}
@php($steps = ['Ride and time', 'Your details', 'Payment'])
<ol class="progress-steps" aria-label="Booking steps">
    @foreach ($steps as $i => $label)
        <li @class(['is-done' => $i + 1 < $current])
            @if ($interactive && $i < 2) data-progress="{{ $i }}" @endif
            @if ($i + 1 === $current) aria-current="step" @endif><span>{{ $i + 1 }}</span>{{ $label }}</li>
    @endforeach
</ol>
