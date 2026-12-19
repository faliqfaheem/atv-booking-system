@extends('layouts.app')
@section('title', 'Book a Ride')

@section('content')
<section class="section">
<div class="container">
    <h1>Book a ride</h1>
    <p class="muted">Choose your ride and time, then add your details. You'll pay on the next page.</p>

    @if ($packages->isEmpty())
        <div class="alert alert-error">No packages are available for booking right now.</div>
    @else
    <form method="POST" action="{{ route('booking.store') }}" id="booking-form" novalidate>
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
                    @error('package_id')<div class="error" id="package_id-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="booking_date">Date</label>
                        <input type="date" name="booking_date" id="booking_date" @error('booking_date') aria-invalid="true" aria-describedby="booking_date-error" @enderror min="{{ $minDate }}" max="{{ $maxDate }}"
                               value="{{ old('booking_date', $defaultDate) }}" @class(['is-invalid' => $errors->has('booking_date')]) required>
                        @error('booking_date')<div class="error" id="booking_date-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="riders">Riders</label>
                        <div class="stepper">
                            <button type="button" data-step="-1" aria-label="One rider fewer">−</button>
                            <input type="number" name="riders" id="riders" min="1" max="{{ $selected?->max_riders ?? 1 }}" value="{{ old('riders', 1) }}" inputmode="numeric"
                                   @class(['is-invalid' => $errors->has('riders')]) @error('riders') aria-invalid="true" aria-describedby="riders-error" @enderror required>
                            <button type="button" data-step="1" aria-label="One rider more">+</button>
                        </div>
                        <div class="hint" id="riders-hint">One ATV per rider.</div>
                        @error('riders')<div class="error" id="riders-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <fieldset class="field">
                    <legend>Departure time</legend>
                    <div class="slots" id="slots" @error('time_slot') aria-invalid="true" aria-describedby="time_slot-error" @enderror>
                        @foreach (config('atv.time_slots') as $slot)
                            <label class="slot">
                                <input type="radio" name="time_slot" value="{{ $slot }}" @checked(old('time_slot') === $slot)>
                                <span>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $slot)->format('g:i A') }}<em data-left></em></span>
                            </label>
                        @endforeach
                    </div>
                    <p class="sr-only" aria-live="polite" id="slot-status"></p>
                    @error('time_slot')<div class="error" id="time_slot-error">{{ $message }}</div>@enderror
                </fieldset>

                </div>
                <div class="form-step">
                <h2 class="step-title"><span>2</span>Your details</h2>
                <div class="field">
                    <label for="customer_name">Full name</label>
                    <input type="text" name="customer_name" id="customer_name" @error('customer_name') aria-invalid="true" aria-describedby="customer_name-error" @enderror value="{{ old('customer_name') }}" autocomplete="name"
                           @class(['is-invalid' => $errors->has('customer_name')]) required>
                    @error('customer_name')<div class="error" id="customer_name-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="customer_email">Email</label>
                        <input type="email" name="customer_email" id="customer_email" @error('customer_email') aria-invalid="true" aria-describedby="customer_email-error" @enderror value="{{ old('customer_email') }}" autocomplete="email"
                               @class(['is-invalid' => $errors->has('customer_email')]) required>
                        @error('customer_email')<div class="error" id="customer_email-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="customer_phone">Phone</label>
                        <input type="tel" name="customer_phone" id="customer_phone" @error('customer_phone') aria-invalid="true" aria-describedby="customer_phone-error" @enderror value="{{ old('customer_phone') }}" placeholder="+60 12-345 6789" autocomplete="tel"
                               @class(['is-invalid' => $errors->has('customer_phone')]) required>
                        @error('customer_phone')<div class="error" id="customer_phone-error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="field">
                    <label for="notes">Notes <span class="muted">(optional)</span></label>
                    <textarea name="notes" id="notes" @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror rows="3" placeholder="e.g. first time riding, celebrating a birthday">{{ old('notes') }}</textarea>
                    @error('notes')<div class="error" id="notes-error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label class="check"><input type="checkbox" name="agree" value="1" @checked(old('agree')) @error('agree') aria-invalid="true" aria-describedby="agree-error" @enderror>
                        <span>I'll follow the guide's safety instructions and wear the helmet and gloves provided.</span></label>
                    @error('agree')<div class="error" id="agree-error">{{ $message }}</div>@enderror
                </div>
                </div>
            </div></div>

            <aside class="card summary-card sticky"><div class="card-body">
                <h3>Your booking</h3>
                <div class="summary-line"><span class="muted">Package</span><strong id="s-package">—</strong></div>
                <div class="summary-line"><span class="muted">Duration</span><span id="s-duration">—</span></div>
                <div class="summary-line"><span class="muted">Date</span><span id="s-date">—</span></div>
                <div class="summary-line"><span class="muted">Time</span><span id="s-time">Not chosen yet</span></div>
                <div class="summary-line"><span class="muted">Riders</span><span id="s-riders">—</span></div>
                <div class="summary-total"><span>Total</span><span id="s-total">—</span></div>
                <button type="submit" class="btn btn-hivis btn-block" style="margin-top:20px">Continue to payment</button>
                <p class="small muted" style="margin:12px 0 0">We hold your ATVs for {{ config('atv.hold_minutes') }} minutes while you pay.</p>
            </div></aside>
        </div>
    </form>
    @endif
</div>
</section>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('booking-form');
    if (!form) return;
    const currency = @json(config('atv.currency'));
    const pkg = form.querySelector('#package_id');
    const date = form.querySelector('#booking_date');
    const riders = form.querySelector('#riders');
    const slotInputs = [...form.querySelectorAll('input[name=time_slot]')];
    const $ = id => document.getElementById(id);
    let slotsLeft = {};
    let closed = [];

    const fmtDate = v => v ? new Date(v + 'T00:00:00').toLocaleDateString('en-MY', {weekday:'short', day:'numeric', month:'short', year:'numeric'}) : '—';

    function refreshSummary() {
        const opt = pkg.selectedOptions[0];
        const max = parseInt(opt.dataset.max, 10);
        riders.max = max;
        const n = Math.max(1, Math.min(parseInt(riders.value || '1', 10), max));
        $('riders-hint').textContent = `One ATV per rider, up to ${max} riders on this ride.`;
        if (riders.value !== '' && +riders.value !== n) riders.value = n;
        form.querySelector('[data-step="-1"]').setAttribute('aria-disabled', n <= 1);
        form.querySelector('[data-step="1"]').setAttribute('aria-disabled', n >= max);
        const checked = slotInputs.find(i => i.checked);
        $('s-package').textContent = opt.dataset.name;
        $('s-duration').textContent = opt.dataset.duration;
        $('s-date').textContent = fmtDate(date.value);
        $('s-time').textContent = checked ? checked.nextElementSibling.firstChild.textContent.trim() : 'Not chosen yet';
        $('s-riders').textContent = riders.value ? n : '—';
        $('s-total').textContent = currency + ' ' + (parseFloat(opt.dataset.price) * n).toLocaleString('en-MY', {minimumFractionDigits: 2});
        updateSlotStates();
    }

    function updateSlotStates() {
        const need = parseInt(riders.value || '1', 10);
        slotInputs.forEach(input => {
            const left = slotsLeft[input.value];
            const em = input.nextElementSibling.querySelector('[data-left]');
            if (left === undefined) { em.textContent = ''; input.disabled = false; return; }
            em.textContent = closed.includes(input.value) ? 'Departed'
                : left === 0 ? 'Full' : `${left} ATV${left === 1 ? '' : 's'} left`;
            input.disabled = left < need;
            if (input.disabled && input.checked) input.checked = false;
        });
    }

    async function loadAvailability() {
        if (!date.value) return;
        slotsLeft = {}; closed = [];
        updateSlotStates();
        try {
            const res = await fetch(@json(route('booking.availability')) + '?date=' + encodeURIComponent(date.value), {headers: {'Accept': 'application/json'}});
            if (!res.ok) throw new Error();
            const json = await res.json();
            slotsLeft = json.slots;
            closed = json.closed || [];
            const open = Object.entries(slotsLeft).filter(([k, v]) => v > 0 && !closed.includes(k)).length;
            $('slot-status').textContent = `${open} of ${Object.keys(slotsLeft).length} departure times available.`;
        } catch (e) {
            slotsLeft = {}; closed = [];
        }
        refreshSummary();
    }

    form.querySelectorAll('[data-step]').forEach(btn => btn.addEventListener('click', () => {
        if (btn.getAttribute('aria-disabled') === 'true') return;
        const max = parseInt(riders.max, 10);
        riders.value = Math.max(1, Math.min(max, parseInt(riders.value || '1', 10) + parseInt(btn.dataset.step, 10)));
        refreshSummary();
    }));
    pkg.addEventListener('change', refreshSummary);
    riders.addEventListener('input', refreshSummary);
    slotInputs.forEach(i => i.addEventListener('change', refreshSummary));
    date.addEventListener('change', loadAvailability);
    refreshSummary();
    loadAvailability();
})();
</script>
@endpush
