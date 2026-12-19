<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use App\Services\Availability;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Mock payment gateway: no real money moves. Simulates FPX / card / e-wallet.
 */
class PaymentController extends Controller
{
    public function __construct(private Availability $availability) {}

    public function show(Request $request, Booking $booking)
    {
        abort_unless(BookingController::canAccess($request, $booking), 404);

        if ($booking->payment_status === 'paid') {
            return redirect()->route('booking.show', $booking);
        }

        if (! $booking->isPayable()) {
            return redirect()->route('booking.show', $booking)
                ->with('error', 'This booking can no longer be paid. The payment window may have expired — please make a new booking.');
        }

        $booking->load('package');

        return view('booking.payment', compact('booking'));
    }

    public function process(Request $request, Booking $booking)
    {
        abort_unless(BookingController::canAccess($request, $booking), 404);

        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(config('atv.payment_methods')))],
        ]);

        $paid = $this->availability->withSlotLock($booking->booking_date, $booking->time_slot, function () use ($booking, $data) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->first();

            // isPayable() also checks the hold window and that the ride hasn't started.
            if (! $booking->isPayable()) {
                return false;
            }

            // Re-check capacity in case the hold lapsed and the ATVs were resold.
            if ($this->availability->unitsLeft($booking->booking_date, $booking->time_slot, $booking->id) < $booking->riders) {
                return false;
            }

            $booking->payments()->create([
                'method' => $data['method'],
                'amount' => $booking->total_amount,
                'transaction_ref' => 'TXN'.now()->format('ymd').strtoupper(Str::random(8)),
                'status' => 'success',
            ]);

            $booking->update(['status' => 'confirmed', 'payment_status' => 'paid']);

            return true;
        });

        if ($paid === Availability::BUSY) {
            return back()->with('error', 'The payment system is busy. Please try again in a moment.');
        }

        if (! $paid) {
            return redirect()->route('booking.show', $booking)
                ->with('error', 'Payment could not be completed. The payment window may have expired.');
        }

        // The booking page opens a "booking confirmed" popup once, right after payment.
        return redirect()->route('booking.show', $booking)->with('just_paid', true);
    }
}
