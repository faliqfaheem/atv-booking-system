<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Package;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoBookingSeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Aiman Hakim', 'Nur Aisyah', 'Jason Tan', 'Priya Ramasamy', 'Farid Ismail', 'Mei Ling', 'Daniel Wong', 'Siti Khadijah', 'Arjun Nair', 'Hafiz Rahman'];
        $packages = Package::all();
        $slots = config('atv.time_slots');

        foreach (range(-5, 10) as $i => $dayOffset) {
            $package = $packages[$i % $packages->count()];
            $riders = ($i % 4) + 1;
            $date = today()->addDays($dayOffset);
            $status = $dayOffset < 0 ? 'completed' : ($i % 5 === 0 ? 'pending' : 'confirmed');
            $name = $names[$i % count($names)];

            $booking = Booking::create([
                'package_id' => $package->id,
                'customer_name' => $name,
                'customer_email' => Str::slug($name, '.').'@example.com',
                'customer_phone' => '+60 1'.rand(1, 9).'-'.rand(100, 999).' '.rand(1000, 9999),
                'booking_date' => $date,
                'time_slot' => $slots[$i % count($slots)],
                'riders' => $riders,
                'total_amount' => $package->price * $riders,
                'status' => $status,
                'payment_status' => $status === 'pending' ? 'unpaid' : 'paid',
            ]);

            if ($booking->payment_status === 'paid') {
                $booking->payments()->create([
                    'method' => ['fpx', 'card', 'ewallet'][$i % 3],
                    'amount' => $booking->total_amount,
                    'transaction_ref' => 'TXN'.strtoupper(Str::random(10)),
                    'status' => 'success',
                ]);
            }
        }
    }
}
