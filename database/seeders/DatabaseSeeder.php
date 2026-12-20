<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->seedDemoAdmin();

        $packages = [
            [
                'name' => 'Kampung Trail Explorer',
                'description' => 'A gentle ride for first-timers through rubber plantations and village paths. Includes a safety briefing and practice lap.',
                'duration_minutes' => 30, 'price' => 80, 'max_riders' => 6, 'difficulty' => 'Beginner',
            ],
            [
                'name' => 'Jungle Mud Run',
                'description' => 'Splash through muddy trails and shallow streams deep in the jungle. Expect to get dirty — that is the point.',
                'duration_minutes' => 60, 'price' => 150, 'max_riders' => 6, 'difficulty' => 'Intermediate',
            ],
            [
                'name' => 'Hilltop Adventure',
                'description' => 'Steep climbs, river crossings and a stop at the hilltop viewpoint. For riders who want the full adrenaline experience.',
                'duration_minutes' => 120, 'price' => 260, 'max_riders' => 4, 'difficulty' => 'Advanced',
            ],
            [
                'name' => 'Family Fun Ride',
                'description' => 'Short, slow and safe loop designed for families with children aged 7 and above (riding with a guide).',
                'duration_minutes' => 20, 'price' => 50, 'max_riders' => 8, 'difficulty' => 'Beginner',
            ],
        ];

        // Only seed packages into an empty table, so admin edits are never overwritten
        // (this seeder runs on every deploy).
        if (Package::count() === 0) {
            foreach ($packages as $p) {
                Package::create($p + ['slug' => Str::slug($p['name'])]);
            }
        }

        // Sample bookings only for local demos.
        if (app()->environment('local') && Booking::count() === 0) {
            $this->call(DemoBookingSeeder::class);
        }
    }

    private function seedAdmin(): void
    {
        $email = config('atv.admin.email');
        $password = config('atv.admin.password');

        if (app()->isProduction() && (blank($email) || blank($password) || $password === 'password' || strlen($password) < 10)) {
            $this->command?->warn('Admin account not created: set ADMIN_EMAIL and a strong ADMIN_PASSWORD (10+ characters).');

            return;
        }

        $admin = User::firstOrNew(['email' => $email ?: 'admin@atvbooking.test']);
        if (! $admin->exists) {
            $admin->name = 'Park Admin';
            $admin->password = $password ?: 'password';
            $admin->is_admin = true;
            $admin->save();
        }
    }

    /**
     * The public read-only demo admin. Its password is published on purpose, so it's exempt from
     * the strong-password rule; BlockDemoWrites and masked customer details keep it harmless.
     * Runs on every deploy: keeps the account in step with config, or removes it when disabled.
     */
    private function seedDemoAdmin(): void
    {
        $config = config('atv.demo_admin');

        if (! $config['enabled']) {
            User::where('is_demo', true)->delete();

            return;
        }

        $demo = User::firstOrNew(['email' => $config['email']]);
        if ($demo->exists && ! $demo->is_demo) {
            $this->command?->warn("Demo admin not created: {$config['email']} is already a real account.");

            return;
        }

        $demo->name = 'Demo viewer';
        $demo->password = $config['password'];
        $demo->is_admin = true;
        $demo->is_demo = true;
        $demo->save();
    }
}
