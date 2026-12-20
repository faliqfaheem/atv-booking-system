<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Package;
use App\Services\Availability;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private Availability $availability) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Booking::STATUSES)],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'package' => ['nullable', 'integer'],
        ]);

        Booking::expireStaleHolds();

        $bookings = Booking::with('package')
            ->when($filters['q'] ?? null, function ($query, $q) use ($request) {
                $like = '%'.mb_strtolower($q).'%';
                // The demo viewer sees masked contact details, so it may only search by reference
                // (searching a full email or phone would reveal whether that person booked).
                if ($request->user()->is_demo) {
                    $query->whereRaw('LOWER(reference) LIKE ?', [$like]);

                    return;
                }
                $query->where(function ($w) use ($like) {
                    $w->whereRaw('LOWER(reference) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(customer_email) LIKE ?', [$like])
                        ->orWhere('customer_phone', 'like', $like);
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['date'] ?? null, fn ($q, $d) => $q->whereDate('booking_date', $d))
            ->when($filters['package'] ?? null, fn ($q, $p) => $q->where('package_id', $p))
            ->orderByDesc('booking_date')
            ->orderBy('time_slot')
            ->paginate(15)
            ->withQueryString();

        $packages = Package::orderBy('name')->get();

        return view('admin.bookings.index', compact('bookings', 'packages', 'filters'));
    }

    public function show(Booking $booking)
    {
        $booking->load('package', 'payments');

        return view('admin.bookings.show', compact('booking'));
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in($booking->adminStatusOptions())],
            'payment_status' => ['required', Rule::in(Booking::PAYMENT_STATUSES)],
        ]);

        $willHold = in_array($data['status'], ['confirmed', 'completed']);

        // Re-activating a cancelled/expired booking must not overfill its slot.
        if ($willHold && ! $booking->holdsUnits()) {
            $result = $this->availability->withSlotLock($booking->booking_date, $booking->time_slot, function () use ($booking, $data) {
                if ($this->availability->capacityLeft($booking->booking_date, $booking->time_slot, $booking->id) < $booking->riders) {
                    return false;
                }
                $booking->update($data);

                return true;
            });

            if ($result !== true) {
                return back()->with('error', $result === Availability::BUSY
                    ? 'The slot is busy, please try again.'
                    : 'Not enough ATVs left in that slot to re-activate this booking.');
            }
        } else {
            $booking->update($data);
        }

        return back()->with('success', 'Booking '.$booking->reference.' updated.');
    }
}
