<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_users_are_blocked(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_non_admin_cannot_log_in_to_admin(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_log_in_and_see_dashboard(): void
    {
        $admin = User::factory()->create(['password' => 'secret123']);
        $admin->forceFill(['is_admin' => true])->save();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'secret123'])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_admin_can_search_and_update_bookings(): void
    {
        $booking = Booking::factory()->create(['customer_name' => 'Priya Ramasamy', 'customer_email' => 'p@example.com']);
        Booking::factory()->create(['customer_name' => 'Jason Tan', 'customer_email' => 'j@example.com']);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/bookings?q=priya')->assertOk()->assertSee('Priya Ramasamy')->assertDontSee('Jason Tan');
        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))->assertOk();

        $this->actingAs($admin)->patch(route('admin.bookings.update', $booking), ['status' => 'completed', 'payment_status' => 'paid'])
            ->assertSessionHas('success');
        $this->assertSame('completed', $booking->fresh()->status);
    }

    public function test_admin_can_manage_packages(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/packages', [
            'name' => 'Sunset Ride', 'description' => 'Evening trail', 'duration_minutes' => 45,
            'price' => 120, 'max_riders' => 4, 'difficulty' => 'Beginner', 'is_active' => '1',
        ])->assertRedirect(route('admin.packages.index'));

        $package = Package::where('slug', 'sunset-ride')->firstOrFail();
        $this->assertTrue($package->is_active);

        $this->actingAs($admin)->get(route('admin.packages.edit', $package))->assertOk();

        // A package with bookings is hidden, not deleted.
        Booking::factory()->create(['package_id' => $package->id]);
        $this->actingAs($admin)->delete(route('admin.packages.destroy', $package));
        $this->assertFalse($package->fresh()->is_active);

        $empty = Package::factory()->create();
        $this->actingAs($admin)->delete(route('admin.packages.destroy', $empty));
        $this->assertModelMissing($empty);
    }

    public function test_admin_cannot_reactivate_a_booking_into_a_full_slot(): void
    {
        config(['atv.units_per_slot' => 4]);
        $package = Package::factory()->create();
        $cancelled = Booking::factory()->create(['package_id' => $package->id, 'riders' => 2, 'status' => 'cancelled']);
        Booking::factory()->create(['package_id' => $package->id, 'riders' => 3]);

        $this->actingAs($this->admin())
            ->patch(route('admin.bookings.update', $cancelled), ['status' => 'confirmed', 'payment_status' => 'paid'])
            ->assertSessionHas('error');
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }

    public function test_seeder_does_not_overwrite_admin_package_edits(): void
    {
        $this->seed();
        $package = Package::first();
        $package->update(['price' => 999]);

        $this->seed();
        $this->assertEquals(999, $package->fresh()->price);
        $this->assertSame(4, Package::count());
    }

    public function test_admin_can_confirm_a_walk_in_after_the_slot_has_started(): void
    {
        $this->travelTo(today()->setTime(15, 0));
        $booking = Booking::factory()->create([
            'booking_date' => today()->toDateString(), 'time_slot' => '14:00',
            'status' => 'expired', 'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.bookings.update', $booking), ['status' => 'completed', 'payment_status' => 'paid'])
            ->assertSessionHas('success');
        $this->assertSame('completed', $booking->fresh()->status);
    }

    public function test_admin_cannot_move_a_booking_back_to_pending(): void
    {
        $booking = Booking::factory()->create(['status' => 'cancelled']);

        $this->actingAs($this->admin())
            ->patch(route('admin.bookings.update', $booking), ['status' => 'pending', 'payment_status' => 'unpaid'])
            ->assertSessionHasErrors('status');
    }
}
