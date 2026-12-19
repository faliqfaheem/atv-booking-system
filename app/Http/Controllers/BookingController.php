<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Package;
use App\Services\Availability;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private Availability $availability) {}

    public function create(Request $request)
    {
        $packages = Package::active()->orderBy('price')->get();
        $selected = $packages->firstWhere('slug', $request->query('package')) ?? $packages->first();

        return view('booking.create', [
            'packages' => $packages,
            'selected' => $selected,
            'minDate' => now()->toDateString(),
            'defaultDate' => $this->availability->firstBookableDate(),
            'maxDate' => now()->addDays(config('atv.max_days_ahead'))->toDateString(),
        ]);
    }

    /** JSON: free ATVs per slot for a date (used by the booking form). */
    public function availability(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today',
                'before_or_equal:'.now()->addDays(config('atv.max_days_ahead'))->toDateString()],
        ]);

        return response()->json([
            'date' => $data['date'],
            'capacity' => config('atv.units_per_slot'),
            'slots' => $this->availability->forDate($data['date']),
            'closed' => $this->availability->closedSlots($data['date']),
        ]);
    }

    public function store(Request $request)
    {
        // Look up the package without trusting the input (it may be junk or an array);
        // its rider limit feeds the rules below. Validation reports a bad package.
        $rawId = $request->input('package_id');
        $package = is_scalar($rawId) && ctype_digit((string) $rawId)
            ? Package::active()->find((int) $rawId)
            : null;

        $data = $request->validate([
            'package_id' => ['bail', 'required', 'integer', 'min:1', Rule::exists('packages', 'id')->where('is_active', true)],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today',
                'before_or_equal:'.now()->addDays(config('atv.max_days_ahead'))->toDateString()],
            'time_slot' => ['required', Rule::in(config('atv.time_slots'))],
            'riders' => ['required', 'integer', 'min:1', 'max:'.($package?->max_riders ?? config('atv.units_per_slot'))],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_email' => ['required', 'email', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'agree' => ['accepted'],
        ], [
            'agree.accepted' => 'Please accept the safety rules and booking terms.',
            'customer_phone.regex' => 'Please enter a valid phone number.',
            'time_slot.required' => 'Please choose a time slot.',
        ], [
            'customer_name' => 'name',
            'customer_email' => 'email',
            'customer_phone' => 'phone number',
            'booking_date' => 'date',
            'riders' => 'number of riders',
        ]);

        if ($this->availability->isClosed($data['booking_date'], $data['time_slot'])) {
            return back()->withInput()->withErrors([
                'time_slot' => 'That time slot has already departed. Please choose a later slot or another date.',
            ]);
        }

        // Lock per date+slot so two people can't grab the last ATVs at once.
        $booking = $this->availability->withSlotLock($data['booking_date'], $data['time_slot'], function () use ($data, $package) {
                $left = $this->availability->unitsLeft($data['booking_date'], $data['time_slot']);

                if ($data['riders'] > $left) {
                    return null;
                }

                return Booking::create([
                    'package_id' => $package->id,
                    'customer_name' => $data['customer_name'],
                    'customer_email' => strtolower($data['customer_email']),
                    'customer_phone' => $data['customer_phone'],
                    'booking_date' => $data['booking_date'],
                    'time_slot' => $data['time_slot'],
                    'riders' => $data['riders'],
                    'total_amount' => $package->price * $data['riders'],
                    'notes' => $data['notes'] ?? null,
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                ]);
        });

        if ($booking === Availability::BUSY) {
            return back()->withInput()->withErrors([
                'time_slot' => 'This slot is very busy right now. Please try again in a moment.',
            ]);
        }

        if (! $booking) {
            return back()->withInput()->withErrors([
                'time_slot' => 'Sorry, there are not enough ATVs left in that time slot. Please choose another slot.',
            ]);
        }

        // Only the browser that made the booking may pay for it.
        $request->session()->push('my_bookings', $booking->reference);

        return redirect()->route('payment.show', $booking);
    }

    public function show(Request $request, Booking $booking)
    {
        $this->authorizeAccess($request, $booking);
        Booking::expireStaleHolds();
        $booking->refresh()->load('package', 'payments');

        return view('booking.show', compact('booking'));
    }

    public function lookupForm()
    {
        return view('booking.lookup');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:12'],
            'email' => ['required', 'email'],
        ]);

        $booking = Booking::where('reference', strtoupper(trim($data['reference'])))
            ->where('customer_email', strtolower($data['email']))
            ->first();

        if (! $booking) {
            return back()->withInput()->withErrors(['reference' => 'No booking found with that reference and email.']);
        }

        $request->session()->push('my_bookings', $booking->reference);

        return redirect()->route('booking.show', $booking);
    }

    public function cancel(Request $request, Booking $booking)
    {
        $this->authorizeAccess($request, $booking);

        if (! in_array($booking->status, ['pending', 'confirmed']) || $booking->isHoldExpired()) {
            return back()->with('error', 'This booking can no longer be cancelled.');
        }

        if ($booking->booking_date->lte(today())) {
            return back()->with('error', 'Bookings can only be cancelled before the ride date. Please call us.');
        }

        $booking->update([
            'status' => 'cancelled',
            'payment_status' => $booking->payment_status === 'paid' ? 'refunded' : $booking->payment_status,
        ]);

        return back()->with('success', 'Your booking has been cancelled.'
            .($booking->payment_status === 'refunded' ? ' A refund will be processed within 7 working days.' : ''));
    }

    public static function canAccess(Request $request, Booking $booking): bool
    {
        return in_array($booking->reference, $request->session()->get('my_bookings', []), true);
    }

    private function authorizeAccess(Request $request, Booking $booking): void
    {
        abort_unless(self::canAccess($request, $booking), 404);
    }
}
