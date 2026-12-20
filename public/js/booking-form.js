/* Booking form (/book): live summary, rider stepper, per-slot availability, step indicator.
   Without JS the form still submits and the server validates everything. */
(() => {
    'use strict';
    const form = document.getElementById('booking-form');
    if (!form) return;

    const $ = id => document.getElementById(id);
    const currency = form.dataset.currency || '';
    const availabilityUrl = form.dataset.availabilityUrl;
    const pkg = $('package_id');
    const date = $('booking_date');
    const riders = $('riders');
    const total = $('s-total');
    const minus = form.querySelector('[data-step="-1"]');
    const plus = form.querySelector('[data-step="1"]');
    const slotInputs = [...form.querySelectorAll('input[name=time_slot]')];
    const reduceMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: true };

    let slotsLeft = {};
    let closed = [];
    let request = 0; // id of the latest availability request; older answers are ignored

    const bump = el => {
        if (reduceMotion.matches) return;
        el.classList.remove('bump');
        void el.offsetWidth; // restart the animation
        el.classList.add('bump');
    };
    const fmtDate = v => v ? new Date(v + 'T00:00:00').toLocaleDateString('en-MY', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) : '—';
    const fmtMoney = n => currency + ' ' + n.toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const ridersWanted = () => parseInt(riders.value || '1', 10) || 1;

    function refreshSummary() {
        const opt = pkg.selectedOptions[0];
        if (!opt) return;
        const max = parseInt(opt.dataset.max, 10);
        riders.max = max;
        const n = Math.max(1, Math.min(ridersWanted(), max));
        $('riders-hint').textContent = `One ATV per rider, up to ${max} riders on this ride.`;
        if (riders.value !== '' && +riders.value !== n) riders.value = n;
        minus.setAttribute('aria-disabled', String(n <= 1));
        plus.setAttribute('aria-disabled', String(n >= max));

        const checked = slotInputs.find(i => i.checked);
        $('s-package').textContent = opt.dataset.name;
        $('s-duration').textContent = opt.dataset.duration;
        $('s-date').textContent = fmtDate(date.value);
        $('s-time').textContent = checked ? checked.nextElementSibling.firstChild.textContent.trim() : 'Not chosen yet';
        $('s-riders').textContent = riders.value ? n : '—';

        const text = fmtMoney(parseFloat(opt.dataset.price) * n);
        if (total.textContent !== text) {
            const first = total.textContent === '—';
            total.textContent = text;
            if (!first) bump(total);
        }
        updateSlotStates();
    }

    function updateSlotStates() {
        const need = ridersWanted();
        slotInputs.forEach(input => {
            const left = slotsLeft[input.value];
            const note = input.nextElementSibling.querySelector('[data-left]');
            if (left === undefined) { note.textContent = ''; input.disabled = false; return; }
            note.textContent = closed.includes(input.value) ? 'Departed'
                : left === 0 ? 'Full' : `${left} ATV${left === 1 ? '' : 's'} left`;
            input.disabled = left < need;
            if (input.disabled && input.checked) input.checked = false;
        });
    }

    async function loadAvailability() {
        if (!date.value || !availabilityUrl) return;
        const mine = ++request;
        slotsLeft = {}; closed = [];
        updateSlotStates();
        try {
            const res = await fetch(availabilityUrl + '?date=' + encodeURIComponent(date.value), { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(String(res.status));
            const json = await res.json();
            if (mine !== request) return; // the date changed while this was loading
            slotsLeft = json.slots || {};
            closed = json.closed || [];
            const open = Object.entries(slotsLeft).filter(([k, v]) => v > 0 && !closed.includes(k)).length;
            $('slot-status').textContent = `${open} of ${Object.keys(slotsLeft).length} departure times available.`;
        } catch (e) {
            if (mine !== request) return;
            slotsLeft = {}; closed = [];
        }
        refreshSummary();
    }

    [minus, plus].forEach(btn => btn.addEventListener('click', () => {
        if (btn.getAttribute('aria-disabled') === 'true') return;
        riders.value = Math.max(1, Math.min(parseInt(riders.max, 10), ridersWanted() + parseInt(btn.dataset.step, 10)));
        bump(riders);
        refreshSummary();
    }));
    pkg.addEventListener('change', refreshSummary);
    riders.addEventListener('input', refreshSummary);
    slotInputs.forEach(i => i.addEventListener('change', refreshSummary));
    date.addEventListener('change', loadAvailability);

    // Step indicator follows focus: "Ride and time" -> "Your details"
    const progressSteps = document.querySelectorAll('.progress-steps [data-progress]');
    const formSteps = form.querySelectorAll('.form-step');
    if (progressSteps.length && formSteps.length) {
        const setStep = n => progressSteps.forEach((li, i) => {
            if (i === n) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
            li.classList.toggle('is-done', i < n);
        });
        formSteps.forEach((step, i) => step.addEventListener('focusin', () => setStep(i)));
    }

    refreshSummary();
    loadAvailability();
})();
