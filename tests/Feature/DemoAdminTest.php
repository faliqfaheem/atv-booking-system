<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The public read-only demo admin: can look at everything, change nothing, sees no real customer data. */
class DemoAdminTest extends TestCase
{
    use RefreshDatabase;

    private function demo(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true, 'is_demo' => true])->save();

        return $user;
    }

    private function booking(): Booking
    {
        return Booking::factory()->create([
            'customer_name' => 'Priya Ramasamy',
            'customer_email' => 'priya.r@gmail.com',
            'customer_phone' => '+60 12-345 6789',
            'notes' => 'Allergic to bees',
            'status' => 'confirmed',
            'booking_date' => today()->addDays(3),
        ]);
    }

    public function test_seeder_creates_the_demo_login_shown_on_the_login_page_and_stays_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('is_demo', true)->count());

        $this->get('/admin/login')->assertOk()->assertSee(config('atv.demo_admin.email'));

        $this->post('/admin/login', [
            'email' => config('atv.demo_admin.email'),
            'password' => config('atv.demo_admin.password'),
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk()->assertSee('Read-only demo');
    }

    public function test_demo_can_view_admin_pages_with_customer_details_masked(): void
    {
        $booking = $this->booking();
        $demo = $this->demo();

        foreach (['/admin', '/admin/bookings', route('admin.bookings.show', $booking)] as $url) {
            $this->actingAs($demo)->get($url)->assertOk()
                ->assertSee('Priya R.')
                ->assertDontSee('Ramasamy')
                ->assertDontSee('priya.r@gmail.com')
                ->assertDontSee('345 6789')
                ->assertDontSee('Allergic to bees');
        }

        $this->actingAs($demo)->get(route('admin.bookings.show', $booking))
            ->assertSee('p•••@g•••.com')
            ->assertSee('+•• ••-••• ••89');
        $this->actingAs($demo)->get('/admin/packages')->assertOk();
        $this->actingAs($demo)->get('/admin/packages/create')->assertOk();
    }

    public function test_masked_names_use_a_letter_for_the_initial(): void
    {
        $cases = [
            'Priya Ramasamy' => 'Priya R.',
            'Test (demo booking)' => 'Test B.',
            'Ali (Abu)' => 'Ali A.',
            'Jason Tan 123' => 'Jason T.',
            'Madonna' => 'Madonna',
            '  Siti   nurhaliza ' => 'Siti N.',
        ];

        foreach ($cases as $name => $masked) {
            $this->assertSame($masked, (new Booking(['customer_name' => $name]))->maskedName(), $name);
        }
    }

    public function test_demo_can_only_search_by_reference(): void
    {
        $booking = $this->booking();
        $demo = $this->demo();

        // An email search must not reveal whether that person booked.
        $this->actingAs($demo)->get('/admin/bookings?q=priya.r@gmail.com')->assertOk()->assertDontSee($booking->reference);
        $this->actingAs($demo)->get('/admin/bookings?q='.$booking->reference)->assertOk()->assertSee($booking->reference);
    }

    public function test_demo_cannot_change_anything_but_can_log_out(): void
    {
        $booking = $this->booking();
        $package = Package::factory()->create(['name' => 'Original name']);
        $demo = $this->demo();

        $this->actingAs($demo)->from(route('admin.bookings.show', $booking))
            ->patch(route('admin.bookings.update', $booking), ['status' => 'cancelled', 'payment_status' => 'refunded'])
            ->assertRedirect(route('admin.bookings.show', $booking))
            ->assertSessionHas('error');
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs($demo)->post('/admin/packages', [
            'name' => 'Sneaky package', 'description' => 'x', 'duration_minutes' => 30,
            'price' => 10, 'max_riders' => 2, 'difficulty' => 'Beginner',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('packages', ['name' => 'Sneaky package']);

        $this->actingAs($demo)->put(route('admin.packages.update', $package), ['name' => 'Hacked'])->assertSessionHas('error');
        $this->actingAs($demo)->delete(route('admin.packages.destroy', $package))->assertSessionHas('error');
        $this->assertSame('Original name', $package->fresh()->name);

        $this->actingAs($demo)->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_real_admins_still_see_full_details(): void
    {
        $booking = $this->booking();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))->assertOk()
            ->assertSee('priya.r@gmail.com')
            ->assertSee('Allergic to bees')
            ->assertDontSee('Read-only demo');
    }

    public function test_disabling_the_demo_removes_the_account_and_the_login_hint(): void
    {
        $this->demo();
        config(['atv.demo_admin.enabled' => false]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::where('is_demo', true)->count());
        $this->get('/admin/login')->assertOk()->assertDontSee('read-only demo login');
    }
}
