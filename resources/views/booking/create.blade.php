@extends('layouts.app')
@section('title', 'Book a Ride')

@section('content')
<section class="section">
<div class="container">
    <h1>Book a ride</h1>
    <p class="muted">Choose your ride and time, then add your details. You'll pay on the next page.</p>
    <x-progress-steps :current="1" interactive />

    @if ($packages->isEmpty())
        <x-alert type="error">No packages are available for booking right now.</x-alert>
    @else
    @php($current = $packages->firstWhere('id', old('package_id', $selected?->id)) ?? $selected)
    {{-- Live summary, rider stepper and slot availability: js/booking-form.js --}}
    <form method="POST" action="{{ route('booking.store') }}" id="booking-form" novalidate
          data-currency="{{ config('atv.currency') }}" data-availability-url="{{ route('booking.availability') }}">
        @csrf
        <div class="layout-2">
            <div class="card"><div class="card-body">
                <div class="form-step">
                    <h2 class="step-title"><span>1</span>Ride and time</h2>
                    <div class="field">
                        <label for="package_id">Package</label>
                        <select name="package_id" id="package_id" @error('package_id') aria-invalid="true" aria-describedby="package_id-error" @enderror @class(['is-invalid' => $errors->has('package_id')])>
                            @foreach ($packages as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->price }}" data-max="{{ $p->max_riders }}" data-name="{{ $p->name }}" data-duration="{{ $p->durationLabel() }}"
                                    @selected(old('package_id', $selected?->id) == $p->id)>
                                    {{ $p->name }} — {{ config('atv.currency') }} {{ number_format($p->price, 0) }}/rider ({{ $p->durationLabel() }})
                                </option>
                            @endforeach
                        </select>
                        <x-form.error name="package_id" />
                    </div>

                    <div class="form-row">
                        <x-form.field name="booking_date" label="Date" type="date" :value="$defaultDate" :min="$minDate" :max="$maxDate" required />
                        <div class="field">
                            <label for="riders">Riders</label>
                            <div class="stepper">
                                <button type="button" data-step="-1" aria-label="One rider fewer" aria-controls="riders">−</button>
                                <input type="number" name="riders" id="riders" min="1" max="{{ $current->max_riders }}" value="{{ old('riders', 1) }}" inputmode="numeric"
                                       aria-describedby="riders-hint{{ $errors->has('riders') ? ' riders-error' : '' }}"
                                       @class(['is-invalid' => $errors->has('riders')]) @error('riders') aria-invalid="true" @enderror required>
                                <button type="button" data-step="1" aria-label="One rider more" aria-controls="riders">+</button>
                            </div>
                            <div class="hint" id="riders-hint">One ATV per rider.</div>
                            <x-form.error name="riders" />
                        </div>
                    </div>

                    <fieldset class="field" @error('time_slot') aria-describedby="time_slot-error" @enderror>
                        <legend>Departure time</legend>
                        <div class="slots" id="slots">
                            @foreach (config('atv.time_slots') as $slot)
                                <label class="slot">
                                    <input type="radio" name="time_slot" value="{{ $slot }}" @checked(old('time_slot') === $slot) @error('time_slot') aria-invalid="true" @enderror>
                                    <span>{{ \App\Models\Booking::slotLabel($slot) }}<em data-left></em></span>
                                </label>
                            @endforeach
                        </div>
                        <p class="sr-only" aria-live="polite" id="slot-status"></p>
                        <x-form.error name="time_slot" />
                    </fieldset>
                </div>

                <div class="form-step">
                    <h2 class="step-title"><span>2</span>Your details</h2>
                    <x-form.field name="customer_name" label="Full name" autocomplete="name" required />
                    <div class="form-row">
                        <x-form.field name="customer_email" label="Email" type="email" autocomplete="email" required />
                        <x-form.field name="customer_phone" label="Phone" type="tel" placeholder="+60 12-345 6789" autocomplete="tel" required />
                    </div>
                    <x-form.field name="notes" label="Notes" type="textarea" optional rows="3" placeholder="e.g. first time riding, celebrating a birthday" />
                    <div class="field">
                        <label class="check"><input type="checkbox" name="agree" value="1" @checked(old('agree')) @error('agree') aria-invalid="true" aria-describedby="agree-error" @enderror>
                            <span>I'll follow the guide's safety instructions and wear the helmet and gloves provided.</span></label>
                        <x-form.error name="agree" />
                    </div>
                </div>
            </div></div>

            <aside class="card summary-card sticky" aria-label="Booking summary"><div class="card-body">
                <h3>Your booking</h3>
                <x-summary-line label="Package"><strong id="s-package">{{ $current->name }}</strong></x-summary-line>
                <x-summary-line label="Duration"><span id="s-duration">{{ $current->durationLabel() }}</span></x-summary-line>
                <x-summary-line label="Date"><span id="s-date">—</span></x-summary-line>
                <x-summary-line label="Time"><span id="s-time">Not chosen yet</span></x-summary-line>
                <x-summary-line label="Riders"><span id="s-riders">—</span></x-summary-line>
                <div class="summary-total"><span>Total</span><span id="s-total" aria-live="polite">—</span></div>
                <button type="submit" class="btn btn-primary btn-block mt-2">Continue to payment <x-icon name="arrow-right" /></button>
                <p class="small muted" style="margin:12px 0 0">We hold your ATVs for {{ config('atv.hold_minutes') }} minutes while you pay.</p>
            </div></aside>
        </div>
    </form>
    @endif
</div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/booking-form.js') }}?v={{ @filemtime(public_path('js/booking-form.js')) }}" defer></script>
@endpush
