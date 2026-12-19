<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Package $package, array $overrides = []): array
    {
        return array_merge([
            'package_id' => $package->id,
            'booking_date' => today()->addDays(2)->toDateString(),
            'time_slot' => '10:30',
            'riders' => 2,
            'customer_name' => 'Aiman Hakim',
            'customer_email' => 'Aiman@Example.com',
            'customer_phone' => '+60 12-345 6789',
            'agree' => '1',
        ], $overrides);
    }

    public function test_home_page_lists_active_packages_only(): void
    {
        Package::factory()->create(['name' => 'Jungle Run']);
        Package::factory()->create(['name' => 'Secret Trail', 'is_active' => false]);

        $this->get('/')->assertOk()->assertSee('Jungle Run')->assertDontSee('Secret Trail');
    }

    public function test_full_booking_and_payment_flow(): void
    {
        $package = Package::factory()->create(['price' => 150]);

        $response = $this->post('/book', $this->payload($package));
        $booking = Booking::first();

        $response->assertRedirect(route('payment.show', $booking));
        $this->assertSame('pending', $booking->status);
        $this->assertSame('aiman@example.com', $booking->customer_email);
        $this->assertEquals(300, $booking->total_amount);

        $this->get(route('payment.show', $booking))->assertOk()->assertSee('RM 300.00');

        $this->post(route('payment.process', $booking), ['method' => 'fpx'])
            ->assertRedirect(route('booking.show', $booking))
            ->assertSessionHas('just_paid', true);

        // The confirmation popup shows once, right after paying...
        $this->get(route('booking.show', $booking))->assertSee('Booking confirmed')->assertSee('paid-dialog', false);
        // ...and not on later visits.
        $this->get(route('booking.show', $booking))->assertDontSee('paid-dialog', false);

        $booking->refresh();
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('paid', $booking->payment_status);
        $this->assertCount(1, $booking->payments);

        // Paying twice must not create a second payment.
        $this->post(route('payment.process', $booking), ['method' => 'card']);
        $this->assertCount(1, $booking->fresh()->payments);
    }

    public function test_cannot_overbook_a_slot(): void
    {
        config(['atv.units_per_slot' => 5]);
        $package = Package::factory()->create();
        Booking::factory()->create([
            'package_id' => $package->id,
            'booking_date' => today()->addDays(2)->toDateString(),
            'time_slot' => '10:30', 'riders' => 4,
        ]);

        $this->post('/book', $this->payload($package, ['riders' => 2]))->assertSessionHasErrors('time_slot');
        $this->post('/book', $this->payload($package, ['riders' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(2, Booking::count());
    }

    public function test_cancelled_and_expired_bookings_free_their_atvs(): void
    {
        config(['atv.units_per_slot' => 5]);
        $package = Package::factory()->create();
        $date = today()->addDays(2)->toDateString();

        Booking::factory()->create(['package_id' => $package->id, 'booking_date' => $date, 'riders' => 5, 'status' => 'cancelled']);
        $expired = Booking::factory()->create(['package_id' => $package->id, 'booking_date' => $date, 'riders' => 5, 'status' => 'pending', 'payment_status' => 'unpaid']);
        $expired->forceFill(['created_at' => now()->subHour()])->save();

        $this->getJson('/availability?date='.$date)->assertOk()->assertJsonPath('slots.10:30', 5);
    }

    public function test_rider_count_cannot_exceed_package_limit(): void
    {
        $package = Package::factory()->create(['max_riders' => 3]);

        $this->post('/book', $this->payload($package, ['riders' => 4]))->assertSessionHasErrors('riders');
    }

    public function test_past_dates_and_hidden_packages_are_rejected(): void
    {
        $package = Package::factory()->create();
        $hidden = Package::factory()->create(['is_active' => false]);

        $this->post('/book', $this->payload($package, ['booking_date' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors('booking_date');
        $this->post('/book', $this->payload($hidden))->assertSessionHasErrors('package_id');
    }

    public function test_strangers_cannot_view_or_pay_someone_elses_booking(): void
    {
        $booking = Booking::factory()->create(['status' => 'pending', 'payment_status' => 'unpaid']);

        $this->get(route('booking.show', $booking))->assertNotFound();
        $this->get(route('payment.show', $booking))->assertNotFound();
        $this->post(route('payment.process', $booking), ['method' => 'fpx'])->assertNotFound();
    }

    public function test_lookup_requires_matching_email(): void
    {
        $booking = Booking::factory()->create(['customer_email' => 'owner@example.com']);

        $this->post('/my-booking', ['reference' => $booking->reference, 'email' => 'other@example.com'])
            ->assertSessionHasErrors('reference');

        $this->post('/my-booking', ['reference' => strtolower($booking->reference), 'email' => 'OWNER@example.com'])
            ->assertRedirect(route('booking.show', $booking));
        $this->get(route('booking.show', $booking))->assertOk()->assertSee($booking->reference);
    }

    public function test_expired_booking_cannot_be_paid(): void
    {
        $package = Package::factory()->create();
        $this->post('/book', $this->payload($package));
        $booking = Booking::first();
        $booking->forceFill(['created_at' => now()->subHour()])->save();

        $this->post(route('payment.process', $booking), ['method' => 'fpx']);
        $this->assertSame('unpaid', $booking->fresh()->payment_status);
    }

    public function test_customer_can_cancel_and_paid_booking_is_marked_refunded(): void
    {
        $package = Package::factory()->create();
        $this->post('/book', $this->payload($package));
        $booking = Booking::first();
        $this->post(route('payment.process', $booking), ['method' => 'card']);

        $this->post(route('booking.cancel', $booking))->assertSessionHas('success');
        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('refunded', $booking->payment_status);
    }

    public function test_non_numeric_package_id_is_a_validation_error_not_a_crash(): void
    {
        $package = Package::factory()->create();

        $this->post('/book', $this->payload($package, ['package_id' => 'abc']))->assertSessionHasErrors('package_id');
        $this->post('/book', $this->payload($package, ['package_id' => ['1']]))->assertSessionHasErrors('package_id');
    }

    public function test_departed_slots_are_closed_today(): void
    {
        $this->travelTo(today()->setTime(13, 0));
        $package = Package::factory()->create();

        $json = $this->getJson('/availability?date='.today()->toDateString())->assertOk()->json();
        $this->assertSame(['09:00', '10:30', '12:00'], $json['closed']);
        $this->assertSame(0, $json['slots']['12:00']);
        $this->assertSame(10, $json['slots']['14:00']);

        $this->post('/book', $this->payload($package, ['booking_date' => today()->toDateString(), 'time_slot' => '10:30']))
            ->assertSessionHasErrors('time_slot');
        $this->post('/book', $this->payload($package, ['booking_date' => today()->toDateString(), 'time_slot' => '14:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_booking_cannot_be_paid_after_the_ride_has_started(): void
    {
        $this->travelTo(today()->setTime(16, 50));
        $package = Package::factory()->create();
        $this->post('/book', $this->payload($package, ['booking_date' => today()->toDateString(), 'time_slot' => '17:00']));
        $booking = Booking::first();

        $this->travelTo(today()->setTime(17, 5));
        $this->post(route('payment.process', $booking), ['method' => 'fpx']);
        $this->assertSame('unpaid', $booking->fresh()->payment_status);
    }

    public function test_payment_rechecks_capacity_if_atvs_were_resold(): void
    {
        config(['atv.units_per_slot' => 4]);
        $package = Package::factory()->create();
        $this->post('/book', $this->payload($package, ['riders' => 3]));
        $mine = Booking::first();

        // Someone else books the whole slot (pretend my hold had lapsed at that moment).
        Booking::factory()->create([
            'package_id' => $package->id, 'booking_date' => $mine->booking_date->toDateString(),
            'time_slot' => '10:30', 'riders' => 2,
        ]);

        $this->post(route('payment.process', $booking = $mine), ['method' => 'fpx']);
        $this->assertSame('unpaid', $booking->fresh()->payment_status);
    }

    public function test_strangers_cannot_cancel_and_cannot_cancel_on_ride_day(): void
    {
        $booking = Booking::factory()->create(['booking_date' => today()->toDateString(), 'time_slot' => '17:00']);
        $this->post(route('booking.cancel', $booking))->assertNotFound();

        $this->post('/my-booking', ['reference' => $booking->reference, 'email' => $booking->customer_email]);
        $this->post(route('booking.cancel', $booking))->assertSessionHas('error');
        $this->assertSame('confirmed', $booking->fresh()->status);
    }

    public function test_expired_holds_are_marked_expired(): void
    {
        $booking = Booking::factory()->create(['status' => 'pending', 'payment_status' => 'unpaid']);
        $booking->forceFill(['created_at' => now()->subHour()])->save();

        $this->assertSame(1, Booking::expireStaleHolds());
        $this->assertSame('expired', $booking->fresh()->status);
    }

    public function test_invalid_package_still_reports_other_field_errors(): void
    {
        $this->post('/book', ['package_id' => 'abc'])
            ->assertSessionHasErrors(['package_id', 'customer_name', 'time_slot', 'agree']);
    }
}
