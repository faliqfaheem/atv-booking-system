<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'package_id' => Package::factory(),
            'customer_name' => $this->faker->name(),
            'customer_email' => $this->faker->safeEmail(),
            'customer_phone' => '+60 12-345 6789',
            'booking_date' => today()->addDays(3)->toDateString(),
            'time_slot' => '10:30',
            'riders' => 2,
            'total_amount' => 200,
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ];
    }
}
