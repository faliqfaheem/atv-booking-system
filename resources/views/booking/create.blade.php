@extends('layouts.app')
@section('title', 'Book a Ride')

@section('content')
<section class="section">
<div class="container">
    <h1>Book your ATV ride</h1>
    <p class="muted">Fill in the details below. You'll pay on the next step.</p>

    @if ($packages->isEmpty())
        <div class="alert alert-error">No packages are available for booking right now.</div>
    @else
    <form method="POST" action="{{ route('booking.store') }}" id="booking-form" novalidate>
        @csrf
        <div class="layout-2">
            <div class="card"><div class="card-body">
                <h3>1. Ride details</h3>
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
                        <label for="riders">Number of riders</label>
                        <input type="number" name="riders" id="riders" @error('riders') aria-invalid="true" aria-describedby="riders-error" @enderror min="1" max="{{ $selected?->max_riders ?? 1 }}" value="{{ old('riders', 1) }}"
                               @class(['is-invalid' => $errors->has('riders')]) required>
                        <div class="muted small" id="riders-hint">One ATV per rider.</div>
                        @error('riders')<div class="error" id="riders-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="field">
                    <label id="slot-label">Time slot</label>
                    <div class="slots" role="radiogroup" aria-labelledby="slot-label" id="slots" @error('time_slot') aria-invalid="true" aria-describedby="time_slot-error" @enderror>
                        @foreach (config('atv.time_slots') as $slot)
                            <label class="slot">
                                <input type="radio" name="time_slot" value="{{ $slot }}" @checked(old('time_slot') === $slot)>
                                <span>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', $slot)->format('g:i A') }}<em data-left aria-live="polite"></em></span>
                            </label>
                        @endforeach
                    </div>
                    @error('time_slot')<div class="error" id="time_slot-error">{{ $message }}</div>@enderror
                </div>

                <h3 style="margin-top:28px">2. Your details</h3>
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
                        I agree to follow the guide's safety instructions, wear the provided safety gear, and accept the booking terms.</label>
                    @error('agree')<div class="error" id="agree-error">{{ $message }}</div>@enderror
                </div>
            </div></div>

            <aside class="card sticky"><div class="card-body">
                <h3>Booking summary</h3>
                <div class="summary-line"><span class="muted">Package</span><strong id="s-package">—</strong></div>
                <div class="summary-line"><span class="muted">Duration</span><span id="s-duration">—</span></div>
                <div class="summary-line"><span class="muted">Date</span><span id="s-date">—</span></div>
                <div class="summary-line"><span class="muted">Time</span><span id="s-time">Choose a slot</span></div>
                <div class="summary-line"><span class="muted">Riders</span><span id="s-riders">—</span></div>
                <div class="summary-total"><span>Total</span><span id="s-total">—</span></div>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top:18px">Continue to payment</button>
                <p class="muted small" style="margin-bottom:0">Your slot is held for {{ config('atv.hold_minutes') }} minutes while you pay.</p>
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
        $('riders-hint').textContent = `One ATV per rider. Max ${max} riders for this package.`;
        const n = Math.max(1, Math.min(parseInt(riders.value || '1', 10), max));
        const checked = slotInputs.find(i => i.checked);
        $('s-package').textContent = opt.dataset.name;
        $('s-duration').textContent = opt.dataset.duration;
        $('s-date').textContent = fmtDate(date.value);
        $('s-time').textContent = checked ? checked.nextElementSibling.firstChild.textContent.trim() : 'Choose a slot';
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
        } catch (e) {
            slotsLeft = {}; closed = [];
        }
        refreshSummary();
    }

    pkg.addEventListener('change', refreshSummary);
    riders.addEventListener('input', refreshSummary);
    slotInputs.forEach(i => i.addEventListener('change', refreshSummary));
    date.addEventListener('change', loadAvailability);
    refreshSummary();
    loadAvailability();
})();
</script>
@endpush
