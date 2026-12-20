<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Markup, accessibility and hardening checks for the restructured front end. */
class FrontEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_public_pages_link_split_stylesheets_and_have_a_skip_link(): void
    {
        Package::factory()->create();

        $this->get('/')->assertOk()
            ->assertSee('css/base/tokens.css', false)
            ->assertSee('css/pages/home.css', false)
            ->assertSee('href="#main"', false)
            ->assertSee('id="main"', false)
            ->assertDontSee('css/app.css', false);

        // Page CSS only where it's needed.
        $this->get('/book')->assertOk()->assertDontSee('css/pages/home.css', false)->assertSee('js/booking-form.js', false);
    }

    public function test_views_have_no_inline_event_handlers(): void
    {
        $booking = Booking::factory()->create(['booking_date' => today()->addDays(3)]);

        $html = $this->withSession(['my_bookings' => [$booking->reference]])
            ->get(route('booking.show', $booking))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/\son(click|submit)=/', $html);
        $this->assertStringContainsString('data-confirm="Cancel this booking?"', $html);
        // The booking page has a real <h1> (the reference).
        $this->assertMatchesRegularExpression('/<h1 class="ticket-ref">.*'.$booking->reference.'<\/h1>/s', $html);
    }

    public function test_validation_errors_are_linked_to_their_fields(): void
    {
        $package = Package::factory()->create();

        $this->from('/book')->post('/book', ['package_id' => $package->id, 'customer_email' => 'not-an-email'])
            ->assertRedirect('/book');

        $this->get('/book')->assertOk()
            ->assertSee('id="customer_email-error"', false)
            ->assertSee('aria-describedby="customer_email-error"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_booking_form_summary_follows_the_previously_chosen_package(): void
    {
        Package::factory()->create(['name' => 'Cheap Loop', 'price' => 50, 'max_riders' => 8]);
        $chosen = Package::factory()->create(['name' => 'Hill Climb', 'price' => 200, 'max_riders' => 3]);

        $this->from('/book')->post('/book', ['package_id' => $chosen->id]);

        $this->get('/book')->assertOk()
            ->assertSee('<strong id="s-package">Hill Climb</strong>', false)
            ->assertSee('max="3"', false);
    }

    public function test_an_expired_hold_reads_and_looks_expired(): void
    {
        $booking = Booking::factory()->create(['status' => 'pending', 'payment_status' => 'unpaid']);
        $booking->forceFill(['created_at' => now()->subMinutes(config('atv.hold_minutes') + 5)])->save();

        $this->assertSame('expired', $booking->displayStatus());
        $this->assertSame('grey', $booking->statusColor());
        $this->assertFalse($booking->isCancellableByCustomer());
    }

    public function test_admin_login_is_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/admin/login', ['email' => "user{$i}@example.com", 'password' => 'wrong']);
        }

        $this->post('/admin/login', ['email' => 'another@example.com', 'password' => 'wrong'])->assertStatus(429);
    }
}
